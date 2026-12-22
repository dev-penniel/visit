<?php

use App\Http\Controllers\AdminLoginController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\PreRegistrationController;
use App\Http\Controllers\SubscriptionPaymentProofController;
use App\Http\Middleware\RedirectLaunchedHomeToMarketplace;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public marketplace
|--------------------------------------------------------------------------
*/

Route::livewire('/', 'pages::home')
    ->name('home')
    ->middleware(RedirectLaunchedHomeToMarketplace::class);
Route::livewire('marketplace', 'pages::marketplace')->name('marketplace');

Route::middleware('guest')->group(function () {
    Route::get('register', [PreRegistrationController::class, 'create'])->name('register');
    Route::post('register', [PreRegistrationController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('register.store');

    Route::get('admin/login', [AdminLoginController::class, 'create'])->name('admin.login');
    Route::post('admin/login', [AdminLoginController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('admin.login.store');
});

Route::livewire('search', 'pages::search')->name('search');
Route::livewire('properties/{property:slug}', 'pages::property')->name('properties.show');

Route::livewire('partner/register', 'pages::partner-register')->name('partner.register')->middleware('guest');
Route::livewire('partner/pending', 'pages::partner-pending')->name('partner.pending')->middleware('auth');

/*
|--------------------------------------------------------------------------
| Authenticated customers
|--------------------------------------------------------------------------
*/

Route::middleware(['auth'])->group(function () {
    Route::livewire('properties/{property:slug}/book/{room}', 'pages::booking-form')->name('properties.book');

    Route::livewire('bookings/{booking:reference}', 'pages::booking-status')->name('bookings.show');
    Route::get('bookings/{booking:reference}/confirmation', [BookingController::class, 'confirmation'])
        ->name('bookings.confirmation');
    Route::get('bookings/{booking:reference}/proof/{paymentProof}', [BookingController::class, 'proof'])
        ->name('bookings.proof');

    Route::livewire('account', 'pages::account.dashboard')->name('account.dashboard');
    Route::livewire('account/bookings', 'pages::account.bookings')->name('account.bookings.index');
});

/*
|--------------------------------------------------------------------------
| Business workspace
|--------------------------------------------------------------------------
*/

Route::prefix('partner')->name('partner.')->middleware(['auth', 'business'])->group(function () {
    Route::livewire('/', 'pages::partner.dashboard')->name('dashboard');
    Route::livewire('bookings', 'pages::partner.bookings')->name('bookings.index');
    Route::livewire('bookings/{booking:reference}', 'pages::partner.booking-detail')->name('bookings.show');
    Route::livewire('calendar', 'pages::partner.calendar')->name('calendar');
    Route::livewire('payments', 'pages::partner.payments')->name('payments.index');
    Route::livewire('subscription', 'pages::partner.subscription')->name('subscription.index');
    Route::livewire('profile', 'pages::partner.business-profile')->name('profile.edit');
    Route::livewire('reports', 'pages::partner.reports')->name('reports');
    Route::get('subscription/payments/{subscriptionPayment}/proof', [SubscriptionPaymentProofController::class, 'show'])
        ->name('subscription.payments.proof');

    Route::middleware('subscription')->group(function () {
        Route::livewire('properties', 'pages::partner.properties')->name('properties.index');
        Route::livewire('properties/create', 'pages::partner.property-form')->name('properties.create');
        Route::livewire('properties/{property:slug}/edit', 'pages::partner.property-form')->name('properties.edit');
        Route::livewire('properties/{property:slug}/rooms', 'pages::partner.rooms')->name('properties.rooms');
        Route::livewire('staff', 'pages::partner.staff')->name('staff.index');
    });
});

/*
|--------------------------------------------------------------------------
| Platform administration
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:platform_admin'])->group(function () {
    Route::livewire('/', 'pages::admin.dashboard')->name('dashboard');
    Route::livewire('businesses', 'pages::admin.businesses')->name('businesses.index');
    Route::livewire('businesses/{business:slug}', 'pages::admin.business-detail')->name('businesses.show');
    Route::livewire('bookings', 'pages::admin.bookings')->name('bookings.index');
    Route::livewire('plans', 'pages::admin.plans')->name('plans.index');
    Route::livewire('plans/create', 'pages::admin.plan-form')->name('plans.create');
    Route::livewire('plans/{subscriptionPlan}/edit', 'pages::admin.plan-form')->name('plans.edit');
    Route::livewire('subscription-payments', 'pages::admin.subscription-payments')->name('subscription-payments.index');
    Route::get('subscription-payments/{subscriptionPayment}/proof', [SubscriptionPaymentProofController::class, 'show'])
        ->name('subscription-payments.proof');
    Route::livewire('customers', 'pages::admin.customers')->name('customers.index');
    Route::livewire('registrations', 'pages::admin.registrations')->name('registrations.index');
    Route::livewire('settings', 'pages::admin.settings')->name('settings.edit');
    Route::livewire('activity', 'pages::admin.activity')->name('activity.index');
});

/*
|--------------------------------------------------------------------------
| Role aware landing
|--------------------------------------------------------------------------
*/

Route::get('dashboard', function () {
    return redirect()->route(auth()->user()->role->dashboardRoute());
})->middleware(['auth', 'verified'])->name('dashboard');

require __DIR__.'/settings.php';
