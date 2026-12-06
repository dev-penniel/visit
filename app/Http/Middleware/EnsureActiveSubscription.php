<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveSubscription
{
    public function handle(Request $request, Closure $next): Response
    {
        $business = $request->user()?->currentBusiness();

        abort_unless($business, 403);
        abort_unless($business->isApproved(), 403);

        if (! $business->activeSubscription()) {
            return redirect()
                ->route('partner.subscription.index')
                ->with('error', 'Renew your subscription to manage properties, rooms and staff.');
        }

        return $next($request);
    }
}
