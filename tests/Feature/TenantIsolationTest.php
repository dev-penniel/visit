<?php

use App\Models\Booking;
use App\Models\Business;
use App\Models\PaymentProof;
use App\Models\Property;
use App\Models\Room;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
});

/**
 * @return array{0: Business, 1: Property, 2: Room}
 */
function tenantIsolationFixture(): array
{
    $plan = SubscriptionPlan::factory()->create([
        'property_limit' => 5,
        'room_limit' => 20,
        'staff_limit' => 10,
    ]);

    $business = Business::factory()->create();

    Subscription::factory()->create([
        'business_id' => $business->id,
        'subscription_plan_id' => $plan->id,
    ]);

    $property = Property::factory()->create(['business_id' => $business->id]);

    $room = Room::factory()->create([
        'property_id' => $property->id,
        'business_id' => $business->id,
    ]);

    return [$business, $property, $room];
}

test('a business admin cannot edit another business property', function () {
    [, , $room] = tenantIsolationFixture();
    [$otherBusiness, $otherProperty] = tenantIsolationFixture();

    $owner = $otherBusiness->owner;

    expect(Gate::forUser($owner)->allows('update', $otherProperty))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('update', Property::query()->whereKeyNot($otherProperty->id)->firstOrFail()))->toBeFalse();

    $this->actingAs($owner)
        ->get(route('partner.properties.edit', $otherProperty))
        ->assertOk();

    $foreignProperty = Property::query()->where('business_id', '!=', $otherBusiness->id)->firstOrFail();

    $this->actingAs($owner)
        ->get(route('partner.properties.edit', $foreignProperty))
        ->assertForbidden();

    expect($room->business_id)->not->toBe($otherBusiness->id);
});

test('a customer cannot open another customer booking', function () {
    [, , $room] = tenantIsolationFixture();

    $owner = User::factory()->customer()->create();
    $otherCustomer = User::factory()->customer()->create();

    $booking = Booking::factory()->forRoom($room)->create([
        'customer_id' => $otherCustomer->id,
    ]);

    $this->actingAs($owner)
        ->get(route('bookings.show', $booking))
        ->assertForbidden();

    $this->actingAs($otherCustomer)
        ->get(route('bookings.show', $booking))
        ->assertOk();
});

test('a customer cannot download another customer proof of payment', function () {
    [, , $room] = tenantIsolationFixture();

    $intruder = User::factory()->customer()->create();
    $guest = User::factory()->customer()->create();

    $booking = Booking::factory()->forRoom($room)->create([
        'customer_id' => $guest->id,
    ]);

    $proof = PaymentProof::factory()->create([
        'booking_id' => $booking->id,
        'business_id' => $booking->business_id,
    ]);

    $this->actingAs($intruder)
        ->get(route('bookings.proof', [$booking, $proof]))
        ->assertForbidden();

    expect(Gate::forUser($guest)->allows('view', $proof))->toBeTrue();
    expect(Gate::forUser($intruder)->allows('view', $proof))->toBeFalse();
});

test('the partner booking board only lists the current business bookings', function () {
    [$business, , $room] = tenantIsolationFixture();
    [$otherBusiness, , $otherRoom] = tenantIsolationFixture();

    $ownBooking = Booking::factory()->forRoom($room)->create([
        'business_id' => $business->id,
    ]);

    $foreignBooking = Booking::factory()->forRoom($otherRoom)->create([
        'business_id' => $otherBusiness->id,
    ]);

    Livewire::actingAs($business->owner)
        ->test('pages::partner.bookings')
        ->assertSee($ownBooking->reference)
        ->assertDontSee($foreignBooking->reference);
});

test('a business admin cannot open another business booking detail', function () {
    [, , $room] = tenantIsolationFixture();
    [$otherBusiness, , $otherRoom] = tenantIsolationFixture();

    $foreignBooking = Booking::factory()->forRoom($otherRoom)->create([
        'business_id' => $otherBusiness->id,
    ]);

    $this->actingAs($owner = $room->business->owner)
        ->get(route('partner.bookings.show', $foreignBooking))
        ->assertForbidden();

    expect($owner->id)->not->toBe($otherBusiness->owner_id);
});

test('platform admins can inspect any business workspace', function () {
    [$business] = tenantIsolationFixture();

    $admin = User::factory()->platformAdmin()->create();

    $this->actingAs($admin)
        ->get(route('admin.businesses.show', $business))
        ->assertOk();

    expect(Gate::forUser($admin)->allows('view', $business))->toBeTrue();
});
