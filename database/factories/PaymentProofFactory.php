<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\PaymentProof;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentProof>
 */
class PaymentProofFactory extends Factory
{
    protected $model = PaymentProof::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'business_id' => fn (array $attributes) => Booking::query()->findOrFail($attributes['booking_id'])->business_id,
            'uploaded_by' => null,
            'path' => 'payment-proofs/1/proof.pdf',
            'original_name' => 'proof-of-payment.pdf',
            'mime_type' => 'application/pdf',
            'size' => 102400,
            'amount' => fn (array $attributes) => (float) Booking::query()->findOrFail($attributes['booking_id'])->total,
            'reference' => fake()->bothify('TRX-####??'),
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
            'rejection_reason' => 'The transfer amount did not match the booking total.',
            'reviewed_at' => now(),
        ]);
    }
}
