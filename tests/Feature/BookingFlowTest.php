<?php

use App\Enums\BookingStatus;
use App\Enums\BusinessStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Business;
use App\Models\PaymentProof;
use App\Models\Property;
use App\Models\Room;
use App\Models\User;
use App\Notifications\BookingCancelled;
use App\Notifications\BookingExpired;
use App\Notifications\BookingSubmitted;
use App\Notifications\NewBookingReceived;
use App\Notifications\PaymentProofSubmitted;
use App\Services\BookingService;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
});

/**
 * @return array{0: Business, 1: Property, 2: Room, 3: User}
 */
function bookingFlowFixture(): array
{
    $business = Business::factory()->create();
    $property = Property::factory()->create(['business_id' => $business->id]);

    $room = Room::factory()->create([
        'property_id' => $property->id,
        'business_id' => $business->id,
        'price_per_night' => 120,
        'max_adults' => 2,
        'max_children' => 1,
    ]);

    $customer = User::factory()->customer()->create(['phone' => '+27 82 000 0000']);

    return [$business, $property, $room, $customer];
}

/**
 * @return array<string, mixed>
 */
function bookingFlowPayload(Room $room, string $checkIn = '2026-12-10', string $checkOut = '2026-12-12'): array
{
    return [
        'room_id' => $room->id,
        'check_in' => $checkIn,
        'check_out' => $checkOut,
        'adults' => 1,
        'children' => 0,
        'guest_name' => 'Jordan Guest',
        'guest_email' => 'jordan.guest@example.com',
        'guest_phone' => '+27 82 111 2222',
    ];
}

test('a booking is created as a pending payment hold with server side pricing', function () {
    Notification::fake();

    [$business, , $room, $customer] = bookingFlowFixture();

    $booking = app(BookingService::class)->create(bookingFlowPayload($room), $customer);

    expect($booking->status)->toBe(BookingStatus::PendingPayment)
        ->and($booking->reference)->toStartWith('BK-')
        ->and($booking->nights)->toBe(2)
        ->and((float) $booking->total)->toBe(240.0)
        ->and($booking->hold_expires_at)->not->toBeNull()
        ->and($booking->business_id)->toBe($business->id)
        ->and($booking->customer_id)->toBe($customer->id);

    Notification::assertSentTo($customer, BookingSubmitted::class);
    Notification::assertSentTo($business->owner, NewBookingReceived::class);
});

test('an overlapping booking is rejected inside the transaction', function () {
    Notification::fake();

    [, , $room, $customer] = bookingFlowFixture();
    $service = app(BookingService::class);

    $service->create(bookingFlowPayload($room), $customer);

    expect(fn () => $service->create(bookingFlowPayload($room), $customer))
        ->toThrow(ValidationException::class);

    expect(Booking::query()->count())->toBe(1);
});

test('a new guest can arrive on the day another guest checks out', function () {
    Notification::fake();

    [, , $room, $customer] = bookingFlowFixture();
    $service = app(BookingService::class);

    $service->create(bookingFlowPayload($room, '2026-12-10', '2026-12-12'), $customer);
    $second = $service->create(bookingFlowPayload($room, '2026-12-12', '2026-12-14'), $customer);

    expect($second->check_in->toDateString())->toBe('2026-12-12')
        ->and(Booking::query()->count())->toBe(2);
});

test('bookings are refused for businesses that are not approved', function () {
    Notification::fake();

    [$business, , $room, $customer] = bookingFlowFixture();
    $business->update(['status' => BusinessStatus::Pending]);

    expect(fn () => app(BookingService::class)->create(bookingFlowPayload($room), $customer))
        ->toThrow(ValidationException::class);
});

test('bookings are refused when the party exceeds the room capacity', function () {
    Notification::fake();

    [, , $room, $customer] = bookingFlowFixture();

    $payload = bookingFlowPayload($room);
    $payload['adults'] = 3;

    expect(fn () => app(BookingService::class)->create($payload, $customer))
        ->toThrow(ValidationException::class);
});

test('attaching proof moves the booking into verification and extends the hold', function () {
    Notification::fake();

    [$business, , $room, $customer] = bookingFlowFixture();

    $booking = Booking::factory()->forRoom($room)->create([
        'customer_id' => $customer->id,
        'status' => BookingStatus::PendingPayment,
        'hold_expires_at' => now()->addMinutes(30),
    ]);

    $proof = PaymentProof::factory()->create([
        'booking_id' => $booking->id,
        'business_id' => $business->id,
        'status' => PaymentStatus::Pending,
    ]);

    app(BookingService::class)->attachProof($booking, $proof);

    $booking->refresh();

    expect($booking->status)->toBe(BookingStatus::AwaitingVerification)
        ->and($booking->hold_expires_at->gt(now()->addHours(23)))->toBeTrue();

    Notification::assertSentTo($business->owner, PaymentProofSubmitted::class);
});

test('cancelling a booking releases pending proofs and notifies the property', function () {
    Notification::fake();

    [$business, , $room, $customer] = bookingFlowFixture();

    $booking = Booking::factory()->forRoom($room)->create([
        'customer_id' => $customer->id,
        'check_in' => now()->addDays(10)->toDateString(),
        'check_out' => now()->addDays(13)->toDateString(),
        'status' => BookingStatus::Confirmed,
    ]);

    $proof = PaymentProof::factory()->create([
        'booking_id' => $booking->id,
        'business_id' => $business->id,
        'status' => PaymentStatus::Pending,
    ]);

    app(BookingService::class)->cancel($booking, $customer, 'Plans changed.');

    expect($booking->fresh()->status)->toBe(BookingStatus::Cancelled)
        ->and($proof->fresh()->status)->toBe(PaymentStatus::Rejected);

    Notification::assertSentTo($business->owner, BookingCancelled::class);
});

test('expired holds are released and the guest is notified', function () {
    Notification::fake();

    [, , $room, $customer] = bookingFlowFixture();

    $booking = Booking::factory()->forRoom($room)->create([
        'customer_id' => $customer->id,
        'status' => BookingStatus::PendingPayment,
        'hold_expires_at' => now()->subHour(),
    ]);

    $released = app(BookingService::class)->releaseExpiredHolds();

    expect($released)->toBe(1)
        ->and($booking->fresh()->status)->toBe(BookingStatus::Expired);

    Notification::assertSentTo($customer, BookingExpired::class);
});

test('the booking form creates a pending booking via livewire', function () {
    Notification::fake();

    [$business, $property, $room, $customer] = bookingFlowFixture();

    Livewire::actingAs($customer)
        ->test('pages::booking-form', ['property' => $property, 'room' => $room])
        ->set('check_in', now()->addDays(2)->toDateString())
        ->set('check_out', now()->addDays(4)->toDateString())
        ->set('guest_phone', '+27 82 333 4444')
        ->call('submit')
        ->assertHasNoErrors();

    $booking = Booking::query()->sole();

    expect($booking->customer_id)->toBe($customer->id)
        ->and($booking->business_id)->toBe($business->id)
        ->and($booking->status)->toBe(BookingStatus::PendingPayment);

    Notification::assertSentTo($business->owner, NewBookingReceived::class);
});
