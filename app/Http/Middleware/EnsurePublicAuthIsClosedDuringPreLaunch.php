<?php

namespace App\Http\Middleware;

use App\Models\PlatformSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePublicAuthIsClosedDuringPreLaunch
{
    /**
     * Block public sign-in and partner onboarding routes until the platform has officially launched.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (PlatformSetting::isLaunched()) {
            return $next($request);
        }

        if ($request->routeIs('admin.login', 'admin.login.store')) {
            return $next($request);
        }

        if ($request->routeIs(
            'login',
            'login.store',
            'passkey.login',
            'passkey.login-options',
        )) {
            if ($request->expectsJson()) {
                abort(403, 'Public sign-in opens when the platform launches.');
            }

            return redirect()
                ->route('home')
                ->with('error', 'Public sign-in is disabled until launch. Sign up to be notified when we go live.');
        }

        if ($request->routeIs('partner.register')) {
            if ($request->expectsJson()) {
                abort(403, 'Partner registration opens when the platform launches.');
            }

            return redirect()
                ->route('home')
                ->with('error', 'Partner registration opens when we officially launch. Sign up for launch updates.');
        }

        return $next($request);
    }
}
