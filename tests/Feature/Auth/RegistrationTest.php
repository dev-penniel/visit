<?php

use App\Enums\UserRole;
use App\Models\User;

test('registration screen redirects to the coming soon page before launch', function () {
    $this->get(route('register'))->assertRedirect(route('home'));
});

test('registration screen can be rendered after launch', function () {
    $this->launchPlatform();

    $this->get(route('register'))
        ->assertOk()
        ->assertSee('Create an account');
});

test('new users can register after launch', function () {
    $this->launchPlatform();

    $response = $this->post(route('register.store'), [
        'name' => 'John Doe',
        'email' => 'John@Example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();

    $user = User::query()->sole();

    expect($user->name)->toBe('John Doe')
        ->and($user->email)->toBe('john@example.com')
        ->and($user->role)->toBe(UserRole::Customer);
});
