<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Property;
use App\Models\Room;
use App\Models\RoomBlock;
use App\Models\RoomRate;
use App\Services\AvailabilityService;
use Illuminate\Support\Carbon;

function availabilityFixture(): Room
{
    $property = Property::factory()->create();

    return Room::factory()->create([
        'property_id' => $property->id,
        'business_id' => $property->business_id,
        'price_per_night' => 100,
        'max_adults' => 2,
        'max_children' => 1,
    ]);
}

test('a room with no reservations is available for any free range', function () {
    $room = availabilityFixture();

    $available = app(AvailabilityService::class)->isRoomAvailable(
        $room,
        Carbon::parse('2026-12-10'),
        Carbon::parse('2026-12-13'),
    );

    expect($available)->toBeTrue();
});

test('a confirmed booking blocks every overlapping arrival', function () {
    $room = availabilityFixture();

    Booking::factory()->forRoom($room)->create([
        'check_in' => '2026-12-10',
        'check_out' => '2026-12-13',
        'status' => BookingStatus::Confirmed,
    ]);

    $service = app(AvailabilityService::class);

    expect($service->isRoomAvailable($room, Carbon::parse('2026-12-11'), Carbon::parse('2026-12-12')))->toBeFalse()
        ->and($service->isRoomAvailable($room, Carbon::parse('2026-12-09'), Carbon::parse('2026-12-11')))->toBeFalse()
        ->and($service->isRoomAvailable($room, Carbon::parse('2026-12-10'), Carbon::parse('2026-12-13')))->toBeFalse();
});

test('the checkout date is not counted as an occupied night', function () {
    $room = availabilityFixture();

    Booking::factory()->forRoom($room)->create([
        'check_in' => '2026-12-10',
        'check_out' => '2026-12-13',
        'status' => BookingStatus::Confirmed,
    ]);

    $service = app(AvailabilityService::class);

    // A guest can arrive on the day the previous guest checks out.
    expect($service->isRoomAvailable($room, Carbon::parse('2026-12-13'), Carbon::parse('2026-12-15')))->toBeTrue();

    $nights = $service->unavailableNights(
        $room,
        Carbon::parse('2026-12-01'),
        Carbon::parse('2026-12-20'),
    );

    expect($nights)->toEqualCanonicalizing(['2026-12-10', '2026-12-11', '2026-12-12'])
        ->and($nights)->not->toContain('2026-12-13');
});

test('pending payments stop blocking inventory once the hold expires', function () {
    $room = availabilityFixture();

    Booking::factory()->forRoom($room)->create([
        'check_in' => '2026-12-10',
        'check_out' => '2026-12-13',
        'status' => BookingStatus::PendingPayment,
        'hold_expires_at' => now()->subMinutes(5),
    ]);

    $service = app(AvailabilityService::class);

    expect($service->isRoomAvailable($room, Carbon::parse('2026-12-11'), Carbon::parse('2026-12-12')))->toBeTrue()
        ->and($service->unavailableNights($room, Carbon::parse('2026-12-01'), Carbon::parse('2026-12-20')))->toBe([]);
});

test('a pending payment with a live hold still reserves the room', function () {
    $room = availabilityFixture();

    Booking::factory()->forRoom($room)->create([
        'check_in' => '2026-12-10',
        'check_out' => '2026-12-13',
        'status' => BookingStatus::PendingPayment,
        'hold_expires_at' => now()->addMinutes(30),
    ]);

    expect(app(AvailabilityService::class)->isRoomAvailable(
        $room,
        Carbon::parse('2026-12-11'),
        Carbon::parse('2026-12-12'),
    ))->toBeFalse();
});

test('maintenance blocks make the covered nights unavailable', function () {
    $room = availabilityFixture();

    RoomBlock::create([
        'business_id' => $room->business_id,
        'room_id' => $room->id,
        'starts_on' => '2026-12-11',
        'ends_on' => '2026-12-12',
        'reason' => 'Bathroom renovation',
    ]);

    $service = app(AvailabilityService::class);

    expect($service->isRoomAvailable($room, Carbon::parse('2026-12-11'), Carbon::parse('2026-12-12')))->toBeFalse()
        ->and($service->unavailableNights($room, Carbon::parse('2026-12-01'), Carbon::parse('2026-12-20')))
        ->toEqualCanonicalizing(['2026-12-11', '2026-12-12']);
});

test('seasonal rates override the base nightly price', function () {
    $room = availabilityFixture();

    RoomRate::create([
        'room_id' => $room->id,
        'name' => 'Peak season',
        'starts_on' => '2026-12-11',
        'ends_on' => '2026-12-11',
        'price_per_night' => 150,
        'min_nights' => 1,
    ]);

    $pricing = app(AvailabilityService::class)->priceStay(
        $room,
        Carbon::parse('2026-12-10'),
        Carbon::parse('2026-12-12'),
    );

    expect($pricing['nights'])->toBe(2)
        ->and($pricing['breakdown'])->toBe([
            '2026-12-10' => 100.0,
            '2026-12-11' => 150.0,
        ])
        ->and($pricing['subtotal'])->toBe(250.0)
        ->and($pricing['average'])->toBe(125.0);
});
