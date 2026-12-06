<?php

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Services\BookingService;
use Illuminate\Support\Facades\Schedule;

Schedule::call(fn () => app(BookingService::class)->releaseExpiredHolds())
    ->hourly()
    ->name('release-expired-booking-holds');

Schedule::call(function () {
    Subscription::query()
        ->where('status', SubscriptionStatus::Active)
        ->whereNotNull('ends_at')
        ->where('ends_at', '<', now())
        ->update(['status' => SubscriptionStatus::Expired]);
})->daily()->name('expire-subscriptions');
