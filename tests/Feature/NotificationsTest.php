<?php

use App\Models\Booking;
use App\Models\Business;
use App\Models\Property;
use App\Models\Room;
use App\Models\User;
use App\Notifications\BookingSubmitted;
use App\Notifications\NewBookingReceived;
use App\Notifications\WelcomeNotification;
use App\Services\BookingService;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
});

/**
 * @return array{0: Business, 1: Room, 2: User}
 */
function notificationsFixture(): array
{
    $business = Business::factory()->create();
    $property = Property::factory()->create(['business_id' => $business->id]);

    $room = Room::factory()->create([
        'property_id' => $property->id,
        'business_id' => $business->id,
        'price_per_night' => 90,
    ]);

    $customer = User::factory()->customer()->create();

    return [$business, $room, $customer];
}

test('creating a booking writes database notifications for the guest and the property', function () {
    [$business, $room, $customer] = notificationsFixture();

    $booking = app(BookingService::class)->create([
        'room_id' => $room->id,
        'check_in' => '2026-12-10',
        'check_out' => '2026-12-12',
        'adults' => 1,
        'children' => 0,
        'guest_name' => 'Notify Guest',
        'guest_email' => 'notify@example.com',
        'guest_phone' => '+27 82 000 0000',
    ], $customer);

    $guestNotification = $customer->notifications()->sole();

    expect($guestNotification->data['title'])->toContain($booking->reference)
        ->and($guestNotification->data['url'])->toBe(route('bookings.show', $booking))
        ->and($guestNotification->read_at)->toBeNull()
        ->and($business->owner->unreadNotifications()->count())->toBe(1);

    $propertyNotification = $business->owner->notifications()->sole();

    expect($propertyNotification->data['title'])->toContain('New booking')
        ->and($propertyNotification->data['icon'])->toBe('calendar');
});

test('a notification can be marked as read individually', function () {
    [$business, $room, $customer] = notificationsFixture();

    $booking = Booking::factory()->forRoom($room)->create([
        'customer_id' => $customer->id,
        'business_id' => $business->id,
    ]);

    $customer->notify(new BookingSubmitted($booking));

    $notification = $customer->notifications()->sole();

    Livewire::actingAs($customer)
        ->test('pages::notifications-dropdown')
        ->call('openNotification', $notification->id)
        ->assertRedirect(route('bookings.show', $booking));

    expect($notification->fresh()->read_at)->not->toBeNull()
        ->and($customer->unreadNotifications()->count())->toBe(0);
});

test('mark all read clears every unread notification', function () {
    $user = User::factory()->customer()->create();

    $user->notify(new WelcomeNotification($user->name));
    $user->notify(new WelcomeNotification($user->name));

    expect($user->unreadNotifications()->count())->toBe(2);

    Livewire::actingAs($user)
        ->test('pages::notifications-dropdown')
        ->call('markAllAsRead')
        ->assertSee('Notifications');

    expect($user->fresh()->unreadNotifications()->count())->toBe(0)
        ->and($user->fresh()->notifications()->count())->toBe(2);
});

test('the dropdown only lists the current user notifications', function () {
    $user = User::factory()->customer()->create();
    $other = User::factory()->customer()->create();

    $business = Business::factory()->create();
    $property = Property::factory()->create(['business_id' => $business->id]);
    $room = Room::factory()->create([
        'property_id' => $property->id,
        'business_id' => $business->id,
    ]);

    $booking = Booking::factory()->forRoom($room)->create([
        'customer_id' => $user->id,
        'business_id' => $business->id,
    ]);

    $user->notify(new BookingSubmitted($booking));
    $other->notify(new WelcomeNotification($other->name));

    Livewire::actingAs($user)
        ->test('pages::notifications-dropdown')
        ->assertSee($booking->reference)
        ->assertDontSee('Your account is ready');
});

test('booking notifications are delivered to every workspace member', function () {
    [$business, $room, $customer] = notificationsFixture();

    $manager = User::factory()->businessAdmin()->create();
    $business->users()->attach($manager->id, ['role' => 'manager']);

    $booking = Booking::factory()->forRoom($room)->create([
        'customer_id' => $customer->id,
        'business_id' => $business->id,
    ]);

    $business->users->each->notify(new NewBookingReceived($booking));

    expect($business->owner->notifications()->count())->toBe(1)
        ->and($manager->notifications()->count())->toBe(1);
});
