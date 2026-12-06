<?php

namespace App\Notifications;

use App\Models\Booking;

class BookingCancelled extends AppNotification
{
    public function __construct(public readonly Booking $booking) {}

    public function title(): string
    {
        return 'Booking '.$this->booking->reference.' cancelled';
    }

    public function message(): string
    {
        return sprintf(
            '%s cancelled their booking for %s (%s to %s). The dates are now available again.',
            $this->booking->guest_name,
            $this->booking->room->name,
            $this->booking->check_in->format('d M Y'),
            $this->booking->check_out->format('d M Y'),
        );
    }

    public function url(): string
    {
        return route('partner.bookings.show', $this->booking);
    }

    public function icon(): string
    {
        return 'x-circle';
    }

    public function tone(): string
    {
        return 'danger';
    }
}
