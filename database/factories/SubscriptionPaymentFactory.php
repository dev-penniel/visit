<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubscriptionPayment>
 */
class SubscriptionPaymentFactory extends Factory
{
    protected $model = SubscriptionPayment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'subscription_id' => Subscription::factory(),
            'business_id' => fn (array $attributes) => Subscription::query()->findOrFail($attributes['subscription_id'])->business_id,
            'reference' => SubscriptionPayment::generateReference(),
            'amount' => fn (array $attributes) => (float) Subscription::query()->findOrFail($attributes['subscription_id'])->amount,
            'method' => 'bank_transfer',
            'proof_path' => 'subscription-proofs/1/proof.pdf',
            'original_name' => 'subscription-proof.pdf',
            'mime_type' => 'application/pdf',
            'size' => 102400,
            'status' => PaymentStatus::Pending,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PaymentStatus::Approved,
            'reviewed_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PaymentStatus::Rejected,
            'rejection_reason' => 'Proof was unreadable.',
            'reviewed_at' => now(),
        ]);
    }
}
