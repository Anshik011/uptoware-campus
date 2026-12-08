<?php

namespace App\Http\Middleware;

use App\Models\College;
use App\Support\TenantContext;
use App\Support\Terminology;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenantContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $context = app(TenantContext::class);
        $user = $request->user();
        $college = null;

        if ($user) {
            if ($user->isPlatformAdmin()) {
                $activeId = $request->session()->get('active_college_id') ?? $user->college_id;
                $college = $activeId ? College::find($activeId) : College::first();
            } else {
                $college = $user->college_id ? College::find($user->college_id) : null;
            }
        } else {
            $host = $request->getHost();
            if ($host && Schema::hasTable('colleges')) {
                $college = College::where('custom_domain', $host)->first();
            }
        }

        $context->setCollege($college);

        View::share('currentCollege', $college);
        View::share('terms', Terminology::forCollege($college));
        View::share('allPlatformColleges', ($user && $user->isPlatformAdmin()) ? College::orderBy('name')->get() : collect());

        if ($user && ! $user->isPlatformAdmin() && $college && $college->isSuspendedOrExpired()) {
            $allowedRoutes = [
                'subscription.expired',
                'logout',
                'password.change',
                'password.change.post',
            ];

            if (! $request->routeIs($allowedRoutes)) {
                if ($request->expectsJson()) {
                    abort(402, 'Institution subscription is suspended or expired.');
                }

                return redirect()->route('subscription.expired');
            }
        }

        return $next($request);
    }
}
