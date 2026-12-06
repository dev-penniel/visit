<?php

use App\Enums\BusinessStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Business;
use App\Models\Property;
use App\Models\Room;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
});

/**
 * @param  array<string, mixed>  $planAttributes
 * @return array{0: Business, 1: SubscriptionPlan}
 */
function subscriptionLimitsFixture(array $planAttributes = []): array
{
    $plan = SubscriptionPlan::factory()->create(array_merge([
        'property_limit' => 2,
        'room_limit' => 5,
        'staff_limit' => 3,
    ], $planAttributes));

    $business = Business::factory()->create();

    Subscription::factory()->create([
        'business_id' => $business->id,
        'subscription_plan_id' => $plan->id,
    ]);

    return [$business, $plan];
}

test('the property limit blocks new properties when the plan is full', function () {
    [$business] = subscriptionLimitsFixture(['property_limit' => 1]);

    Property::factory()->create(['business_id' => $business->id]);

    expect($business->hasReachedLimit('properties'))->toBeTrue()
        ->and($business->owner->can('create', Property::class))->toBeFalse();
});

test('a business below its property limit can create another property', function () {
    [$business] = subscriptionLimitsFixture(['property_limit' => 3]);

    Property::factory()->create(['business_id' => $business->id]);

    expect($business->hasReachedLimit('properties'))->toBeFalse()
        ->and($business->owner->can('create', Property::class))->toBeTrue();
});

test('the room limit blocks new rooms when the plan is full', function () {
    [$business] = subscriptionLimitsFixture(['room_limit' => 1]);

    $property = Property::factory()->create(['business_id' => $business->id]);

    Room::factory()->create([
        'property_id' => $property->id,
        'business_id' => $business->id,
    ]);

    expect($business->hasReachedLimit('rooms'))->toBeTrue()
        ->and($business->owner->can('create', Room::class))->toBeFalse();
});

test('null plan limits mean unlimited resources', function () {
    [$business] = subscriptionLimitsFixture([
        'property_limit' => null,
        'room_limit' => null,
        'staff_limit' => null,
    ]);

    $property = Property::factory()->create(['business_id' => $business->id]);

    Room::factory()->count(3)->create([
        'property_id' => $property->id,
        'business_id' => $business->id,
    ]);

    expect($business->hasReachedLimit('properties'))->toBeFalse()
        ->and($business->hasReachedLimit('rooms'))->toBeFalse()
        ->and($business->hasReachedLimit('staff'))->toBeFalse()
        ->and($business->owner->can('create', Property::class))->toBeTrue();
});

test('a business without an active subscription cannot create resources', function () {
    $business = Business::factory()->create();

    expect($business->activeSubscription())->toBeNull()
        ->and($business->hasReachedLimit('properties'))->toBeTrue()
        ->and($business->owner->can('create', Property::class))->toBeFalse()
        ->and($business->owner->can('create', Room::class))->toBeFalse();
});

test('an expired subscription stops counting as active', function () {
    [$business] = subscriptionLimitsFixture();

    $business->subscriptions()->update([
        'status' => SubscriptionStatus::Active,
        'starts_at' => now()->subMonths(2),
        'ends_at' => now()->subMonth(),
    ]);

    expect($business->activeSubscription())->toBeNull()
        ->and($business->owner->can('create', Property::class))->toBeFalse();
});

test('the staff limit blocks inviting another teammate', function () {
    [$business] = subscriptionLimitsFixture(['staff_limit' => 1]);

    $teammate = User::factory()->customer()->create(['email' => 'teammate@example.com']);

    Livewire::actingAs($business->owner)
        ->test('pages::partner.staff')
        ->set('email', $teammate->email)
        ->set('staff_role', 'staff')
        ->call('invite')
        ->assertHasErrors(['email']);

    expect($business->users()->whereKey($teammate->id)->exists())->toBeFalse();
});

test('a teammate can be invited while the plan has staff seats left', function () {
    [$business] = subscriptionLimitsFixture(['staff_limit' => 3]);

    $teammate = User::factory()->customer()->create(['email' => 'newhire@example.com']);

    Livewire::actingAs($business->owner)
        ->test('pages::partner.staff')
        ->set('email', $teammate->email)
        ->set('staff_role', 'manager')
        ->call('invite')
        ->assertHasNoErrors();

    expect($business->users()->whereKey($teammate->id)->exists())->toBeTrue();
});

test('an expired subscription redirects partners to the renewal page', function () {
    [$business] = subscriptionLimitsFixture();

    $business->subscriptions()->update([
        'starts_at' => now()->subMonths(2),
        'ends_at' => now()->subMonth(),
    ]);

    $this->actingAs($business->owner)
        ->get(route('partner.properties.index'))
        ->assertRedirect(route('partner.subscription.index'));
});

test('a suspended workspace is refused access entirely', function () {
    [$business] = subscriptionLimitsFixture();

    $business->update(['status' => BusinessStatus::Suspended]);

    $this->actingAs($business->owner)
        ->get(route('partner.dashboard'))
        ->assertForbidden();
});
