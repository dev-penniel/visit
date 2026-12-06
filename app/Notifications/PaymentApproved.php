<?php

namespace App\Notifications;

use App\Models\Booking;

class PaymentApproved extends AppNotification
{
    public function __construct(public readonly Booking $booking) {}

    public function title(): string
    {
        return 'Booking '.$this->booking->reference.' confirmed';
    }

    public function message(): string
    {
        return sprintf(
            'Your payment has been verified. %s is confirmed for %s to %s. We look forward to hosting you.',
            $this->booking->property->name,
            $this->booking->check_in->format('d M Y'),
            $this->booking->check_out->format('d M Y'),
        );
    }

    public function url(): string
    {
        return $this->booking->statusPageUrl();
    }

    public function icon(): string
    {
        return 'check-circle';
    }

    public function tone(): string
    {
        return 'success';
    }
}
