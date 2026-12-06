<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\PaymentProof;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookingController extends Controller
{
    public function confirmation(Request $request, Booking $booking)
    {
        $this->authorize('view', $booking);

        return view('bookings.confirmation', [
            'booking' => $booking->load(['property.business', 'room', 'customer']),
        ]);
    }

    public function proof(Request $request, Booking $booking, PaymentProof $paymentProof): StreamedResponse
    {
        $this->authorize('view', $paymentProof);

        abort_unless($paymentProof->booking_id === $booking->id, 404);
        abort_unless($paymentProof->existsOnDisk(), 404);

        return Storage::disk('local')->download(
            $paymentProof->path,
            $paymentProof->original_name ?: 'proof-of-payment-'.$booking->reference,
        );
    }
}
