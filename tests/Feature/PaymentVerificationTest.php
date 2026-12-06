<?php

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Booking;
use App\Models\Business;
use App\Models\PaymentProof;
use App\Models\Property;
use App\Models\Room;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Notifications\PaymentApproved;
use App\Notifications\PaymentRejected;
use App\Notifications\SubscriptionActivated;
use App\Notifications\SubscriptionPaymentRejected;
use App\Services\PaymentVerificationService;
use Illuminate\Support\Facades\Notification;

function paymentVerificationBooking(): array
{
    $business = Business::factory()->create();
    $property = Property::factory()->create(['business_id' => $business->id]);
    $room = Room::factory()->create([
        'property_id' => $property->id,
        'business_id' => $business->id,
    ]);

    $customer = User::factory()->customer()->create();

    $booking = Booking::factory()->forRoom($room)->create([
        'customer_id' => $customer->id,
        'status' => BookingStatus::AwaitingVerification,
        'confirmed_at' => null,
        'hold_expires_at' => now()->addHours(20),
    ]);

    $proof = PaymentProof::factory()->create([
        'booking_id' => $booking->id,
        'business_id' => $business->id,
        'status' => PaymentStatus::Pending,
    ]);

    return [$business, $booking, $proof, $customer];
}

test('approving a booking payment confirms the booking and records the reviewer', function () {
    Notification::fake();

    [$business, $booking, $proof, $customer] = paymentVerificationBooking();

    $reviewer = $business->owner;

    app(PaymentVerificationService::class)->approveBookingPayment($proof, $reviewer);

    $proof->refresh();
    $booking->refresh();

    expect($proof->status)->toBe(PaymentStatus::Approved)
        ->and($proof->reviewed_by)->toBe($reviewer->id)
        ->and($proof->reviewed_at)->not->toBeNull()
        ->and($booking->status)->toBe(BookingStatus::Confirmed)
        ->and($booking->confirmed_at)->not->toBeNull()
        ->and($booking->hold_expires_at)->toBeNull();

    Notification::assertSentTo($customer, PaymentApproved::class);
});

test('approving one proof automatically rejects the other pending proofs', function () {
    Notification::fake();

    [$business, $booking, $proof] = paymentVerificationBooking();

    $duplicate = PaymentProof::factory()->create([
        'booking_id' => $booking->id,
        'business_id' => $business->id,
        'status' => PaymentStatus::Pending,
    ]);

    app(PaymentVerificationService::class)->approveBookingPayment($proof, $business->owner);

    expect($duplicate->fresh()->status)->toBe(PaymentStatus::Rejected)
        ->and($duplicate->fresh()->rejection_reason)->toBe('Another proof of payment was approved.');
});

test('rejecting a payment reopens the verification window for the guest', function () {
    Notification::fake();

    [$business, $booking, $proof, $customer] = paymentVerificationBooking();

    app(PaymentVerificationService::class)->rejectBookingPayment($proof, $business->owner, 'The amount did not match.');

    $proof->refresh();
    $booking->refresh();

    expect($proof->status)->toBe(PaymentStatus::Rejected)
        ->and($proof->rejection_reason)->toBe('The amount did not match.')
        ->and($booking->status)->toBe(BookingStatus::Rejected)
        ->and($booking->hold_expires_at->gt(now()->addHours(23)))->toBeTrue();

    Notification::assertSentTo($customer, PaymentRejected::class);
});

test('rejecting a proof never downgrades an already confirmed booking', function () {
    Notification::fake();

    [$business, $booking, $proof] = paymentVerificationBooking();

    $booking->update(['status' => BookingStatus::Confirmed]);

    app(PaymentVerificationService::class)->rejectBookingPayment($proof, $business->owner, 'Duplicate submission.');

    expect($booking->fresh()->status)->toBe(BookingStatus::Confirmed);
});

test('approving a subscription payment activates the plan and notifies the business', function () {
    Notification::fake();

    $plan = SubscriptionPlan::factory()->create(['monthly_price' => 79]);
    $business = Business::factory()->create();

    $subscription = Subscription::factory()->pending()->create([
        'business_id' => $business->id,
        'subscription_plan_id' => $plan->id,
        'amount' => 79,
    ]);

    $payment = SubscriptionPayment::factory()->create([
        'subscription_id' => $subscription->id,
        'business_id' => $business->id,
        'status' => PaymentStatus::Pending,
        'amount' => 79,
    ]);

    $admin = User::factory()->platformAdmin()->create();

    app(PaymentVerificationService::class)->approveSubscriptionPayment($payment, $admin);

    $subscription->refresh();
    $payment->refresh();

    expect($payment->status)->toBe(PaymentStatus::Approved)
        ->and($payment->reviewed_by)->toBe($admin->id)
        ->and($subscription->status)->toBe(SubscriptionStatus::Active)
        ->and($subscription->starts_at)->not->toBeNull()
        ->and($subscription->ends_at->isFuture())->toBeTrue()
        ->and($business->activeSubscription()?->id)->toBe($subscription->id);

    Notification::assertSentTo($business->owner, SubscriptionActivated::class);
});

test('rejecting a subscription payment keeps the plan pending and notifies the business', function () {
    Notification::fake();

    $plan = SubscriptionPlan::factory()->create();
    $business = Business::factory()->create();

    $subscription = Subscription::factory()->pending()->create([
        'business_id' => $business->id,
        'subscription_plan_id' => $plan->id,
    ]);

    $payment = SubscriptionPayment::factory()->create([
        'subscription_id' => $subscription->id,
        'business_id' => $business->id,
        'status' => PaymentStatus::Pending,
    ]);

    app(PaymentVerificationService::class)->rejectSubscriptionPayment(
        $payment,
        User::factory()->platformAdmin()->create(),
        'The proof was unreadable.',
    );

    expect($payment->fresh()->status)->toBe(PaymentStatus::Rejected)
        ->and($payment->fresh()->rejection_reason)->toBe('The proof was unreadable.')
        ->and($subscription->fresh()->status)->toBe(SubscriptionStatus::Pending)
        ->and($business->activeSubscription())->toBeNull();

    Notification::assertSentTo($business->owner, SubscriptionPaymentRejected::class);
});
