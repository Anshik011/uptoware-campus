@extends('layouts.app')
@section('title', 'Security & Password')
@section('header', 'Account Security & Password')

@section('content')
<div class="max-w-xl space-y-6">
    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h2 class="text-base font-bold text-slate-900 mb-1">Update Password</h2>
        <p class="text-xs text-slate-500 mb-4">
            @if(auth()->user()->must_change_password)
                You signed in with a temporary password. Please set a new personal password to continue.
            @else
                Keep your account secure with a strong password (minimum 8 characters).
            @endif
        </p>

        <form method="POST" action="{{ route('password.change.post') }}" class="space-y-4 text-sm">
            @csrf
            @if(! auth()->user()->must_change_password)
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Current Password</label>
                    <input type="password" name="current_password" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            @endif
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">New Password</label>
                <input type="password" name="password" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Confirm New Password</label>
                <input type="password" name="password_confirmation" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button type="submit" class="rounded-lg bg-indigo-600 text-white px-4 py-2 text-sm font-semibold hover:bg-indigo-700">Save Password</button>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-6 flex items-center justify-between gap-4">
        <div>
            <h3 class="text-sm font-bold text-slate-900">Email-OTP Two-Factor Authentication</h3>
            <p class="text-xs text-slate-500 mt-1">
                Status: <strong>{{ auth()->user()->two_factor_enabled ? 'Enabled' : 'Disabled' }}</strong>
            </p>
        </div>
        <form method="POST" action="{{ route('2fa.toggle') }}">
            @csrf
            <button type="submit" class="rounded-lg px-4 py-2 text-xs font-semibold {{ auth()->user()->two_factor_enabled ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-emerald-600 text-white' }}">
                {{ auth()->user()->two_factor_enabled ? 'Disable 2FA' : 'Enable Email 2FA' }}
            </button>
        </form>
    </div>
</div>
@endsection
