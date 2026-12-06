<?php

namespace App\Notifications;

use App\Models\Booking;

class WelcomeNotification extends AppNotification
{
    public function __construct(public readonly string $name) {}

    public function title(): string
    {
        return 'Welcome to '.config('app.name');
    }

    public function message(): string
    {
        return 'Your account is ready. Discover handpicked stays, book instantly and manage everything from your dashboard.';
    }

    public function url(): string
    {
        return route('home');
    }

    public function icon(): string
    {
        return 'sparkles';
    }

    public function tone(): string
    {
        return 'success';
    }
}
