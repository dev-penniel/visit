<?php

namespace App\Notifications;

use App\Models\Booking;

class BookingSubmitted extends AppNotification
{
    public function __construct(public readonly Booking $booking) {}

    public function title(): string
    {
        return 'Booking '.$this->booking->reference.' received';
    }

    public function message(): string
    {
        return sprintf(
            'We have reserved %s at %s from %s to %s. Complete your bank transfer and upload proof of payment to confirm.',
            $this->booking->room->name,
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
        return 'calendar';
    }
}
