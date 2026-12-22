<?php

namespace App\Http\Middleware;

use App\Models\PlatformSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectLaunchedHomeToMarketplace
{
    /**
     * Send visitors to the live marketplace once the platform has launched.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (PlatformSetting::isLaunched()) {
            return redirect()->route('marketplace');
        }

        return $next($request);
    }
}
