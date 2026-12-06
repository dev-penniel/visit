<?php

namespace App\Notifications;

use App\Models\Booking;

class NewBookingReceived extends AppNotification
{
    public function __construct(public readonly Booking $booking) {}

    public function title(): string
    {
        return 'New booking '.$this->booking->reference;
    }

    public function message(): string
    {
        return sprintf(
            '%s booked %s at %s for %s to %s. Total %s.',
            $this->booking->guest_name,
            $this->booking->room->name,
            $this->booking->property->name,
            $this->booking->check_in->format('d M Y'),
            $this->booking->check_out->format('d M Y'),
            money($this->booking->total, $this->booking->business),
        );
    }

    public function url(): string
    {
        return route('partner.bookings.show', $this->booking);
    }

    public function icon(): string
    {
        return 'calendar';
    }
}
