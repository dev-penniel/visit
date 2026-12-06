<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Room;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class AvailabilityService
{
    /**
     * Determine whether a room can be reserved for the given night range.
     */
    public function isRoomAvailable(
        Room $room,
        Carbon $checkIn,
        Carbon $checkOut,
        ?int $ignoreBookingId = null,
    ): bool {
        if (! $checkOut->gt($checkIn)) {
            return false;
        }

        if ($this->hasBlockingBooking($room, $checkIn, $checkOut, $ignoreBookingId)) {
            return false;
        }

        if ($this->isBlockedForMaintenance($room, $checkIn, $checkOut)) {
            return false;
        }

        return true;
    }

    public function hasBlockingBooking(Room $room, Carbon $checkIn, Carbon $checkOut, ?int $ignoreBookingId = null): bool
    {
        return Booking::query()
            ->forRoom($room->id)
            ->blocking()
            ->overlapping($checkIn, $checkOut)
            ->where(function ($query) {
                $query->whereNotIn('status', [
                    BookingStatus::PendingPayment->value,
                    BookingStatus::AwaitingVerification->value,
                ])->orWhere(function ($query) {
                    $query->whereNull('hold_expires_at')->orWhere('hold_expires_at', '>', now());
                });
            })
            ->when($ignoreBookingId, fn ($query) => $query->whereKeyNot($ignoreBookingId))
            ->exists();
    }

    public function isBlockedForMaintenance(Room $room, Carbon $checkIn, Carbon $checkOut): bool
    {
        return $room->blocks()
            ->where('starts_on', '<', $checkOut->toDateString())
            ->where('ends_on', '>=', $checkIn->toDateString())
            ->exists();
    }

    /**
     * Nights that cannot be booked in the supplied window.
     *
     * @return array<int, string> Y-m-d dates
     */
    public function unavailableNights(Room $room, Carbon $windowStart, Carbon $windowEnd): array
    {
        $dates = [];

        $bookings = Booking::query()
            ->forRoom($room->id)
            ->blocking()
            ->overlapping($windowStart, $windowEnd)
            ->where(function ($query) {
                $query->whereNotIn('status', [
                    BookingStatus::PendingPayment->value,
                    BookingStatus::AwaitingVerification->value,
                ])->orWhere(function ($query) {
                    $query->whereNull('hold_expires_at')->orWhere('hold_expires_at', '>', now());
                });
            })
            ->get(['check_in', 'check_out']);

        $blocks = $room->blocks()
            ->where('starts_on', '<', $windowEnd->toDateString())
            ->where('ends_on', '>=', $windowStart->toDateString())
            ->get(['starts_on', 'ends_on']);

        $ranges = [];

        foreach ($bookings as $booking) {
            $ranges[] = [$booking->check_in, $booking->check_out, false];
        }

        foreach ($blocks as $block) {
            // A block's end date is inclusive, unlike a booking's check-out date.
            $ranges[] = [$block->starts_on, $block->ends_on, true];
        }

        foreach ($ranges as [$start, $end, $inclusiveEnd]) {
            // A check-out date is free for arriving guests.
            $lastNight = $inclusiveEnd ? Carbon::parse($end) : Carbon::parse($end)->subDay();

            for ($date = Carbon::parse($start); $date->lte($lastNight); $date->addDay()) {
                if ($date->gte($windowStart) && $date->lt($windowEnd)) {
                    $dates[$date->toDateString()] = true;
                }
            }
        }

        return array_keys($dates);
    }

    /**
     * Rooms of a property that can host the party for the requested range.
     *
     * @return Collection<int, Room>
     */
    public function availableRooms(
        int $propertyId,
        Carbon $checkIn,
        Carbon $checkOut,
        int $adults,
        int $children = 0,
        ?int $ignoreBookingId = null,
    ): Collection {
        return Room::query()
            ->where('property_id', $propertyId)
            ->where('is_active', true)
            ->with('rates')
            ->get()
            ->filter(fn (Room $room) => $room->max_adults >= $adults
                && $room->max_children >= $children
                && $this->isRoomAvailable($room, $checkIn, $checkOut, $ignoreBookingId))
            ->values();
    }

    /**
     * Nightly pricing for the stay, honouring seasonal rates.
     *
     * @return array{nights: int, breakdown: array<string, float>, subtotal: float, average: float}
     */
    public function priceStay(Room $room, Carbon $checkIn, Carbon $checkOut): array
    {
        $room->loadMissing('rates');

        $checkIn = Carbon::parse($checkIn);
        $checkOut = Carbon::parse($checkOut);
        $nights = (int) $checkIn->diffInDays($checkOut);
        $breakdown = [];
        $subtotal = 0.0;

        for ($date = $checkIn->copy(); $date->lt($checkOut); $date->addDay()) {
            $rate = $room->priceForDate($date);
            $breakdown[$date->toDateString()] = $rate;
            $subtotal += $rate;
        }

        return [
            'nights' => $nights,
            'breakdown' => $breakdown,
            'subtotal' => round($subtotal, 2),
            'average' => $nights > 0 ? round($subtotal / $nights, 2) : (float) $room->price_per_night,
        ];
    }

    public function lowestRate(Room $room, Carbon $checkIn, Carbon $checkOut): float
    {
        $prices = $this->priceStay($room, $checkIn, $checkOut)['breakdown'];

        return $prices === [] ? (float) $room->price_per_night : min($prices);
    }
}
