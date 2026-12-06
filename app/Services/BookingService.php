<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\PaymentProof;
use App\Models\Room;
use App\Models\User;
use App\Notifications\BookingCancelled;
use App\Notifications\BookingExpired;
use App\Notifications\BookingSubmitted;
use App\Notifications\NewBookingReceived;
use App\Notifications\PaymentProofSubmitted;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function __construct(private readonly AvailabilityService $availability) {}

    /**
     * Create a booking while guaranteeing the room is still free.
     *
     * @param  array{room_id: int, check_in: string, check_out: string, adults: int, children: int, guest_name: string, guest_email: string, guest_phone: string, special_requests?: string|null}  $data
     */
    public function create(array $data, User $customer): Booking
    {
        $checkIn = Carbon::parse($data['check_in'])->startOfDay();
        $checkOut = Carbon::parse($data['check_out'])->startOfDay();

        return DB::transaction(function () use ($data, $customer, $checkIn, $checkOut) {
            /** @var Room|null $room */
            $room = Room::query()->with('property.business')->lockForUpdate()->find($data['room_id']);

            if (! $room || ! $room->is_active || ! $room->property?->is_active) {
                throw ValidationException::withMessages(['room' => 'This room is no longer available.']);
            }

            $business = $room->property->business;

            if (! $business?->isApproved()) {
                throw ValidationException::withMessages(['room' => 'This property is not accepting bookings.']);
            }

            $nights = (int) $checkIn->diffInDays($checkOut);

            if ($nights < config('booking.min_nights', 1)) {
                throw ValidationException::withMessages(['check_out' => 'Your stay must be at least one night.']);
            }

            if ($nights > config('booking.max_nights', 30)) {
                throw ValidationException::withMessages(['check_out' => 'Stays longer than '.config('booking.max_nights', 30).' nights must be arranged with the property.']);
            }

            if ($room->max_adults < $data['adults'] || $room->max_children < $data['children']) {
                throw ValidationException::withMessages(['adults' => 'This room cannot host the selected number of guests.']);
            }

            if (! $this->availability->isRoomAvailable($room, $checkIn, $checkOut)) {
                throw ValidationException::withMessages(['room' => 'Sorry, this room was just booked for those dates. Please choose different dates or another room.']);
            }

            $price = $this->availability->priceStay($room, $checkIn, $checkOut);

            $booking = Booking::create([
                'business_id' => $business->id,
                'property_id' => $room->property_id,
                'room_id' => $room->id,
                'customer_id' => $customer->id,
                'guest_name' => $data['guest_name'],
                'guest_email' => $data['guest_email'],
                'guest_phone' => $data['guest_phone'],
                'adults' => $data['adults'],
                'children' => $data['children'],
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'nights' => $price['nights'],
                'nightly_rate' => $price['average'],
                'subtotal' => $price['subtotal'],
                'total' => $price['subtotal'],
                'status' => BookingStatus::PendingPayment,
                'special_requests' => $data['special_requests'] ?? null,
                'hold_expires_at' => now()->addMinutes((int) config('booking.hold_minutes', 60)),
            ]);

            ActivityLog::record('booking.created', 'Booking '.$booking->reference.' created for '.$room->name, $booking, [
                'total' => $booking->total,
            ], $business);

            Notification::send($business->users, new NewBookingReceived($booking));
            $customer->notify(new BookingSubmitted($booking));

            return $booking->load(['room', 'property.business']);
        });
    }

    public function attachProof(Booking $booking, PaymentProof $proof): void
    {
        $booking->update([
            'status' => BookingStatus::AwaitingVerification,
            'hold_expires_at' => now()->addHours((int) config('booking.proof_review_hours', 24)),
        ]);

        Notification::send($booking->business->users, new PaymentProofSubmitted($booking, $proof));
    }

    public function cancel(Booking $booking, User $actor, ?string $reason = null): void
    {
        DB::transaction(function () use ($booking, $actor, $reason) {
            $booking->update([
                'status' => BookingStatus::Cancelled,
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ]);

            $booking->paymentProofs()
                ->where('status', PaymentStatus::Pending)
                ->update(['status' => PaymentStatus::Rejected, 'rejection_reason' => 'Booking cancelled.']);

            ActivityLog::record('booking.cancelled', 'Booking '.$booking->reference.' cancelled', $booking, [
                'reason' => $reason,
            ], $booking->business);

            Notification::send($booking->business->users, new BookingCancelled($booking));
        });
    }

    /**
     * Release inventory held by unpaid bookings past their hold window.
     */
    public function releaseExpiredHolds(): int
    {
        $expired = Booking::query()->staleHolds()->get();

        foreach ($expired as $booking) {
            $booking->update([
                'status' => BookingStatus::Expired,
                'cancelled_at' => now(),
                'cancellation_reason' => 'Payment was not received within the hold window.',
            ]);

            ActivityLog::record('booking.expired', 'Booking '.$booking->reference.' expired', $booking, [], $booking->business);

            $booking->customer?->notify(new BookingExpired($booking));
        }

        return $expired->count();
    }
}
