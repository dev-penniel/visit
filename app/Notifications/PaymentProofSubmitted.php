<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Models\PaymentProof;

class PaymentProofSubmitted extends AppNotification
{
    public function __construct(
        public readonly Booking $booking,
        public readonly PaymentProof $proof,
    ) {}

    public function title(): string
    {
        return 'Proof of payment uploaded';
    }

    public function message(): string
    {
        return sprintf(
            '%s uploaded proof of payment for booking %s (%s). Review and verify it.',
            $this->booking->guest_name,
            $this->booking->reference,
            money($this->proof->amount ?? $this->booking->total, $this->booking->business),
        );
    }

    public function url(): string
    {
        return route('partner.payments.index');
    }

    public function icon(): string
    {
        return 'receipt';
    }

    public function tone(): string
    {
        return 'warning';
    }
}
