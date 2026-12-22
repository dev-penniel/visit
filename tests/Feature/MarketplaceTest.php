<?php

use App\Enums\BusinessStatus;
use App\Models\Business;
use App\Models\Property;
use App\Models\Room;
use App\Models\User;

beforeEach(function () {
    $this->withoutVite();
});

/**
 * @return array{0: Business, 1: Property, 2: Room}
 */
function marketplaceFixture(array $propertyAttributes = []): array
{
    $business = Business::factory()->create();

    $property = Property::factory()->create(array_merge([
        'business_id' => $business->id,
    ], $propertyAttributes));

    $room = Room::factory()->create([
        'property_id' => $property->id,
        'business_id' => $business->id,
        'price_per_night' => 120,
        'max_adults' => 2,
        'max_children' => 1,
    ]);

    return [$business, $property, $room];
}

test('the home page redirects to the marketplace and renders featured properties after launch', function () {
    $this->launchPlatform();

    [, $property] = marketplaceFixture(['is_featured' => true]);

    $this->get(route('home'))->assertRedirect(route('marketplace'));

    $this->get(route('marketplace'))
        ->assertOk()
        ->assertSee($property->name);
});

test('the search page lists properties that have an available room', function () {
    [, $property] = marketplaceFixture();

    $this->get(route('search'))
        ->assertOk()
        ->assertSee($property->name)
        ->assertSee('available for 2 guests');
});

test('the search page filters by destination', function () {
    [, $capeTown] = marketplaceFixture(['city' => 'Cape Town', 'country' => 'South Africa']);
    [, $nairobi] = marketplaceFixture(['city' => 'Nairobi', 'country' => 'Kenya']);

    $response = $this->get(route('search', ['destination' => 'Cape Town']))
        ->assertOk()
        ->assertSee($capeTown->name);

    expect($response->getContent())->not->toContain($nairobi->name);
});

test('inactive properties are hidden from the marketplace', function () {
    [, $property] = marketplaceFixture(['is_active' => false]);

    $this->get(route('search'))
        ->assertOk()
        ->assertDontSee($property->name);

    $this->get(route('properties.show', $property))->assertNotFound();
});

test('a property from a business that is not approved cannot be viewed', function () {
    [$business, $property] = marketplaceFixture();

    $business->update(['status' => BusinessStatus::Pending]);

    $this->get(route('properties.show', $property))->assertNotFound();
});

test('the property page renders its active rooms', function () {
    [, $property, $room] = marketplaceFixture();

    $this->get(route('properties.show', $property))
        ->assertOk()
        ->assertSee($property->name)
        ->assertSee($room->name);
});

test('guests can open the login and registration pages after launch', function () {
    $this->launchPlatform();

    $this->get(route('login'))->assertOk();

    $this->get(route('register'))->assertOk();
});

test('the partner registration page is reachable by guests after launch', function () {
    $this->launchPlatform();

    $this->get(route('partner.register'))
        ->assertOk()
        ->assertSee('List your property');

    expect(User::query()->count())->toBe(0);
});
