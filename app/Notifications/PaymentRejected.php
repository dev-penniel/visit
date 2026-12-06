<?php

namespace App\Notifications;

use App\Models\Booking;

class PaymentRejected extends AppNotification
{
    public function __construct(
        public readonly Booking $booking,
        public readonly string $reason,
    ) {}

    public function title(): string
    {
        return 'Payment could not be verified';
    }

    public function message(): string
    {
        return sprintf(
            'Proof of payment for booking %s was rejected: %s. Upload a new proof of payment to keep your reservation.',
            $this->booking->reference,
            $this->reason,
        );
    }

    public function url(): string
    {
        return $this->booking->statusPageUrl();
    }

    public function icon(): string
    {
        return 'alert';
    }

    public function tone(): string
    {
        return 'danger';
    }
}
