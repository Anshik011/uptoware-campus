<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
            'status' => 'Active',
        ], $request->boolean('remember'))) {
            /** @var User $user */
            $user = Auth::user();

            if ($user->two_factor_enabled) {
                $otp = (string) random_int(100000, 999999);
                $user->forceFill([
                    'two_factor_code' => Hash::make($otp),
                    'two_factor_expires_at' => now()->addMinutes(10),
                ])->save();

                Mail::raw(
                    "Your Uptoware Campus verification code is: {$otp}. It expires in 10 minutes.",
                    fn ($message) => $message->to($user->email)->subject('Uptoware Campus — Verification Code')
                );

                $remember = $request->boolean('remember');
                Auth::logout();
                $request->session()->put('2fa_pending_user_id', $user->id);
                $request->session()->put('2fa_remember', $remember);

                return redirect()->route('2fa.show')
                    ->with('success', 'A 6-digit verification code has been sent to your email.');
            }

            $request->session()->regenerate();

            AuditLog::create([
                'user_id' => $user->id,
                'college_id' => $user->college_id,
                'action' => 'LOGIN',
                'module' => 'Auth',
                'description' => 'User signed in: ' . $user->email,
                'ip_address' => $request->ip(),
            ]);

            if ($user->must_change_password) {
                return redirect()->route('password.change')
                    ->with('warning', 'Please update your temporary password to continue.');
            }

            return redirect()->intended($this->homeRouteForRole($user));
        }

        return back()
            ->withErrors(['email' => 'Invalid email, password, or inactive account.'])
            ->onlyInput('email');
    }

    public function showTwoFactor(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('2fa_pending_user_id')) {
            return redirect()->route('login');
        }

        return view('auth.two_factor');
    }

    public function verifyTwoFactor(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $userId = $request->session()->get('2fa_pending_user_id');
        $user = $userId ? User::find($userId) : null;

        if (! $user || ! $user->two_factor_code || ! $user->two_factor_expires_at || $user->two_factor_expires_at->isPast()) {
            $request->session()->forget(['2fa_pending_user_id', '2fa_remember']);

            return redirect()->route('login')->withErrors(['email' => 'Verification code expired. Please sign in again.']);
        }

        if (! Hash::check($request->input('code'), $user->two_factor_code)) {
            return back()->withErrors(['code' => 'Invalid verification code.']);
        }

        $user->forceFill([
            'two_factor_code' => null,
            'two_factor_expires_at' => null,
        ])->save();

        $remember = (bool) $request->session()->pull('2fa_remember', false);
        $request->session()->forget('2fa_pending_user_id');

        Auth::login($user, $remember);
        $request->session()->regenerate();

        AuditLog::create([
            'user_id' => $user->id,
            'college_id' => $user->college_id,
            'action' => 'LOGIN_2FA',
            'module' => 'Auth',
            'description' => 'User verified 2FA and signed in: ' . $user->email,
            'ip_address' => $request->ip(),
        ]);

        if ($user->must_change_password) {
            return redirect()->route('password.change')
                ->with('warning', 'Please update your temporary password to continue.');
        }

        return redirect()->intended($this->homeRouteForRole($user));
    }

    public function toggleTwoFactor(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $user->forceFill([
            'two_factor_enabled' => ! $user->two_factor_enabled,
            'two_factor_code' => null,
            'two_factor_expires_at' => null,
        ])->save();

        $state = $user->two_factor_enabled ? 'enabled' : 'disabled';

        return back()->with('success', "Email-OTP Two-Factor Authentication {$state}.");
    }

    public function showChangePassword(): View
    {
        return view('auth.change_password');
    }

    public function changePassword(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $rules = [
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ];

        if (! $user->must_change_password) {
            $rules['current_password'] = ['required', 'current_password'];
        }

        $data = $request->validate($rules);

        $user->forceFill([
            'password' => Hash::make($data['password']),
            'must_change_password' => false,
        ])->save();

        AuditLog::create([
            'user_id' => $user->id,
            'college_id' => $user->college_id,
            'action' => 'PASSWORD_CHANGED',
            'module' => 'Auth',
            'description' => 'User updated password.',
            'ip_address' => $request->ip(),
        ]);

        return redirect()->to($this->homeRouteForRole($user))
            ->with('success', 'Password updated successfully.');
    }

    public function showForgotPassword(): View
    {
        return view('auth.forgot_password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        $status = Password::sendResetLink($request->only('email'));

        return back()->with('success', __($status));
    }

    public function showResetPassword(Request $request, string $token): View
    {
        return view('auth.reset_password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'must_change_password' => false,
                ])->setRememberToken(Str::random(60));
                $user->save();
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('success', __($status))
            : back()->withErrors(['email' => [__($status)]]);
    }

    public function logout(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            AuditLog::create([
                'user_id' => Auth::id(),
                'college_id' => Auth::user()->college_id,
                'action' => 'LOGOUT',
                'module' => 'Auth',
                'description' => 'User signed out: ' . Auth::user()->email,
                'ip_address' => $request->ip(),
            ]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'You have been signed out securely.');
    }

    public function homeRouteForRole(User $user): string
    {
        return match ($user->role?->slug) {
            'student' => route('portal.student'),
            'faculty' => route('portal.faculty'),
            'parent' => route('portal.parent'),
            'accountant' => route('fees.index'),
            'librarian' => route('library.index'),
            default => route('dashboard'),
        };
    }

    protected function redirectByRole(User $user): RedirectResponse
    {
        return redirect()->to($this->homeRouteForRole($user));
    }
}
