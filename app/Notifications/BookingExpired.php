<?php

namespace App\Notifications;

use App\Models\Booking;

class BookingExpired extends AppNotification
{
    public function __construct(public readonly Booking $booking) {}

    public function title(): string
    {
        return 'Booking '.$this->booking->reference.' expired';
    }

    public function message(): string
    {
        return sprintf(
            'We did not receive payment in time, so the hold on %s for %s to %s was released. You are welcome to book again.',
            $this->booking->room->name,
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
        return 'clock';
    }

    public function tone(): string
    {
        return 'neutral';
    }
}
