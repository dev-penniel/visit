<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\PaymentProof;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Notifications\PaymentApproved;
use App\Notifications\PaymentRejected;
use App\Notifications\SubscriptionActivated;
use App\Notifications\SubscriptionPaymentRejected;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class PaymentVerificationService
{
    public function approveBookingPayment(PaymentProof $proof, User $reviewer): void
    {
        DB::transaction(function () use ($proof, $reviewer) {
            $booking = Booking::query()->lockForUpdate()->findOrFail($proof->booking_id);

            $proof->update([
                'status' => PaymentStatus::Approved,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ]);

            $booking->update([
                'status' => BookingStatus::Confirmed,
                'confirmed_at' => now(),
                'hold_expires_at' => null,
            ]);

            $booking->paymentProofs()
                ->whereKeyNot($proof->id)
                ->where('status', PaymentStatus::Pending)
                ->update([
                    'status' => PaymentStatus::Rejected,
                    'rejection_reason' => 'Another proof of payment was approved.',
                    'reviewed_by' => $reviewer->id,
                    'reviewed_at' => now(),
                ]);

            ActivityLog::record('payment.approved', 'Payment approved for booking '.$booking->reference, $booking, [
                'amount' => $proof->amount,
            ], $booking->business);

            $booking->customer?->notify(new PaymentApproved($booking));
        });
    }

    public function rejectBookingPayment(PaymentProof $proof, User $reviewer, string $reason): void
    {
        DB::transaction(function () use ($proof, $reviewer, $reason) {
            $booking = Booking::query()->lockForUpdate()->findOrFail($proof->booking_id);

            $proof->update([
                'status' => PaymentStatus::Rejected,
                'rejection_reason' => $reason,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ]);

            if ($booking->status !== BookingStatus::Confirmed) {
                $booking->update([
                    'status' => BookingStatus::Rejected,
                    'hold_expires_at' => now()->addHours((int) config('booking.proof_review_hours', 24)),
                ]);
            }

            ActivityLog::record('payment.rejected', 'Payment rejected for booking '.$booking->reference, $booking, [
                'reason' => $reason,
            ], $booking->business);

            $booking->customer?->notify(new PaymentRejected($booking, $reason));
        });
    }

    public function approveSubscriptionPayment(SubscriptionPayment $payment, User $reviewer): void
    {
        DB::transaction(function () use ($payment, $reviewer) {
            $payment->update([
                'status' => PaymentStatus::Approved,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ]);

            $subscription = $payment->subscription;
            $subscription->activate();

            ActivityLog::record(
                'subscription.approved',
                'Subscription payment approved for '.$payment->business->name,
                $payment,
                ['amount' => $payment->amount],
                $payment->business,
            );

            Notification::send($payment->business->users, new SubscriptionActivated($subscription, $payment));
        });
    }

    public function rejectSubscriptionPayment(SubscriptionPayment $payment, User $reviewer, string $reason): void
    {
        $payment->update([
            'status' => PaymentStatus::Rejected,
            'rejection_reason' => $reason,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
        ]);

        ActivityLog::record(
            'subscription.rejected',
            'Subscription payment rejected for '.$payment->business->name,
            $payment,
            ['reason' => $reason],
            $payment->business,
        );

        Notification::send($payment->business->users, new SubscriptionPaymentRejected($payment, $reason));
    }
}
