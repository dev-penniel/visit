<?php

namespace App\Http\Middleware;

use App\Enums\BusinessStatus;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureBusinessApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $business = $request->user()?->currentBusiness();

        if (! $business) {
            return redirect()->route('partner.register');
        }

        if ($business->status === BusinessStatus::Pending) {
            return redirect()->route('partner.pending');
        }

        if ($business->status === BusinessStatus::Rejected) {
            abort(403, 'Your business application was not approved.');
        }

        if ($business->status === BusinessStatus::Suspended) {
            abort(403, 'This workspace has been suspended. Contact platform support.');
        }

        return $next($request);
    }
}
