<?php

use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Notifications\LaunchAnnouncement;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

test('the coming soon page displays the landing content and signup form', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Something Amazing Is Coming Soon!')
        ->assertSee('Sign up to our newsletter and be the first to know when we launch. Get updates and the best travel deals.')
        ->assertSee('Full Name')
        ->assertSee('Email Address')
        ->assertSee('Sign Up')
        ->assertSee('Your logo')
        ->assertDontSee(route('login'));
});

test('visitors can sign up for launch updates without being logged in', function () {
    $response = $this->from(route('home'))->post(route('register.store'), [
        'name' => '  Jane Doe  ',
        'email' => '  JANE@Example.com ',
    ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('home'))
        ->assertSessionHas('success');

    $user = User::query()->sole();

    expect($user->name)->toBe('Jane Doe')
        ->and($user->email)->toBe('jane@example.com')
        ->and($user->password)->toBeNull()
        ->and($user->role)->toBe(UserRole::Customer);

    $this->assertGuest();
});

test('registration validates name and email', function () {
    $this->post(route('register.store'), [])
        ->assertSessionHasErrors(['name', 'email']);

    $this->post(route('register.store'), [
        'name' => 'Jane Doe',
        'email' => 'not-an-email',
    ])->assertSessionHasErrors(['email']);

    expect(User::query()->count())->toBe(0);
});

test('duplicate email registrations are rejected case-insensitively', function () {
    User::factory()->create(['email' => 'jane@example.com']);

    $this->post(route('register.store'), [
        'name' => 'Jane Doe',
        'email' => 'JANE@example.com',
    ])->assertSessionHasErrors(['email']);

    expect(User::query()->count())->toBe(1);
});

test('emails from removed accounts remain reserved', function () {
    $user = User::factory()->create(['email' => 'jane@example.com']);
    $user->delete();

    $this->post(route('register.store'), [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
    ])->assertSessionHasErrors(['email']);

    expect(User::query()->count())->toBe(0);
});

test('partner registration is paused during pre-launch', function () {
    $this->get(route('partner.register'))
        ->assertRedirect(route('home'))
        ->assertSessionHas('error');
});

test('platform admins can sign in through the dedicated admin login during pre-launch', function () {
    $admin = User::factory()->platformAdmin()->create();

    $this->get(route('admin.login'))
        ->assertOk()
        ->assertSee('Administrator sign in');

    $response = $this->post(route('admin.login.store'), [
        'email' => $admin->email,
        'password' => 'password',
    ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs($admin);
});

test('non-admin accounts cannot use the admin login', function () {
    $customer = User::factory()->customer()->create();

    $this->post(route('admin.login.store'), [
        'email' => $customer->email,
        'password' => 'password',
    ])->assertSessionHasErrors(['email']);

    $this->assertGuest();
});

test('platform admins can manage registered users', function () {
    $admin = User::factory()->platformAdmin()->create();
    $registered = User::factory()->customer()->create([
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'password' => null,
    ]);
    $other = User::factory()->customer()->create([
        'name' => 'John Smith',
        'email' => 'john@example.com',
        'password' => null,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.registrations.index'))
        ->assertOk()
        ->assertSee('Jane Doe')
        ->assertSee('jane@example.com')
        ->assertSee('Awaiting launch');

    Livewire::actingAs($admin)
        ->test('pages::admin.registrations')
        ->set('search', 'Jane')
        ->assertSee('Jane Doe')
        ->assertDontSee('John Smith')
        ->call('startEdit', $registered->id)
        ->set('edit_name', 'Jane Updated')
        ->set('edit_email', 'jane.updated@example.com')
        ->call('updateUser')
        ->assertHasNoErrors();

    expect($registered->fresh()->name)->toBe('Jane Updated')
        ->and($registered->fresh()->email)->toBe('jane.updated@example.com');

    Livewire::actingAs($admin)
        ->test('pages::admin.registrations')
        ->call('delete', $other->id);

    expect(User::withTrashed()->find($other->id)->trashed())->toBeTrue()
        ->and(ActivityLog::query()->where('action', 'user.updated')->exists())->toBeTrue()
        ->and(ActivityLog::query()->where('action', 'user.deleted')->exists())->toBeTrue();
});

test('admins can send the launch announcement to registered users and enable sign-in', function () {
    Notification::fake();

    $admin = User::factory()->platformAdmin()->create();
    $registered = User::factory()->customer()->create(['password' => null]);
    $otherCustomer = User::factory()->customer()->create();
    $businessAdmin = User::factory()->businessAdmin()->create();

    Livewire::actingAs($admin)
        ->test('pages::admin.registrations')
        ->call('sendLaunchAnnouncement')
        ->assertHasNoErrors();

    Notification::assertSentTo($registered, LaunchAnnouncement::class);
    Notification::assertSentTo($otherCustomer, LaunchAnnouncement::class);
    Notification::assertNotSentTo($businessAdmin, LaunchAnnouncement::class);

    expect(PlatformSetting::isLaunched())->toBeTrue()
        ->and(PlatformSetting::launchedAt())->not->toBeNull()
        ->and(PlatformSetting::launchAnnouncementSentAt())->not->toBeNull()
        ->and(ActivityLog::query()->where('action', 'launch.announced')->exists())->toBeTrue();

    Auth::logout();
    $this->flushSession();

    $this->post(route('login.store'), [
        'email' => $otherCustomer->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($otherCustomer);
});

test('the launch announcement email contains sign-in instructions', function () {
    $user = User::factory()->customer()->create(['name' => 'Jane Doe']);

    $message = (new LaunchAnnouncement)->toMail($user);

    expect($message->subject)->toContain('officially launched')
        ->and($message->greeting)->toContain('Jane Doe')
        ->and($message->actionText)->toContain('Sign in')
        ->and($message->actionUrl)->toBe(route('login'))
        ->and(implode(' ', $message->introLines))->toContain('Forgot your password?');
});

test('sending the launch announcement with no registered users does not launch the platform', function () {
    Notification::fake();

    $admin = User::factory()->platformAdmin()->create();

    Livewire::actingAs($admin)
        ->test('pages::admin.registrations')
        ->call('sendLaunchAnnouncement');

    Notification::assertNothingSent();

    expect(PlatformSetting::isLaunched())->toBeFalse();
});
