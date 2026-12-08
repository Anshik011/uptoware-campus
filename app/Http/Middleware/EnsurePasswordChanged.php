<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->must_change_password) {
            $allowedRoutes = [
                'password.change',
                'password.change.post',
                'logout',
            ];

            if (! $request->routeIs($allowedRoutes)) {
                return redirect()->route('password.change')
                    ->with('warning', 'You must change your temporary password before continuing.');
            }
        }

        return $next($request);
    }
}
