<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Booking $booking): bool
    {
        return $user->isPlatformAdmin()
            || $booking->customer_id === $user->id
            || $this->isBusinessMember($user, $booking);
    }

    public function update(User $user, Booking $booking): bool
    {
        return $this->isBusinessMember($user, $booking);
    }

    public function cancel(User $user, Booking $booking): bool
    {
        if (! $booking->canBeCancelled()) {
            return false;
        }

        if ($booking->customer_id === $user->id) {
            return true;
        }

        return $this->isBusinessMember($user, $booking);
    }

    public function uploadProof(User $user, Booking $booking): bool
    {
        return $booking->customer_id === $user->id && $booking->canUploadProof();
    }

    private function isBusinessMember(User $user, Booking $booking): bool
    {
        return $user->isBusinessAdmin()
            && $user->businesses()->whereKey($booking->business_id)->exists();
    }
}
