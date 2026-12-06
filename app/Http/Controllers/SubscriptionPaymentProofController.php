<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionPayment;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubscriptionPaymentProofController extends Controller
{
    public function show(SubscriptionPayment $subscriptionPayment): StreamedResponse
    {
        $user = auth()->user();

        abort_unless(
            $user->isPlatformAdmin()
            || ($user->isBusinessAdmin() && $user->businesses()->whereKey($subscriptionPayment->business_id)->exists()),
            403,
        );

        abort_unless(Storage::disk('local')->exists($subscriptionPayment->proof_path), 404);

        return Storage::disk('local')->download(
            $subscriptionPayment->proof_path,
            $subscriptionPayment->original_name ?: 'subscription-proof-'.$subscriptionPayment->reference,
        );
    }
}
