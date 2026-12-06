<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    protected $model = Booking::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'room_id' => Room::factory(),
            'property_id' => fn (array $attributes) => Room::query()->findOrFail($attributes['room_id'])->property_id,
            'business_id' => fn (array $attributes) => Room::query()->findOrFail($attributes['room_id'])->business_id,
            'customer_id' => User::factory()->customer(),
            'guest_name' => fake()->name(),
            'guest_email' => fake()->safeEmail(),
            'guest_phone' => fake()->phoneNumber(),
            'adults' => fake()->numberBetween(1, 2),
            'children' => 0,
            'check_in' => now()->addDays(7)->toDateString(),
            'check_out' => now()->addDays(10)->toDateString(),
            'nights' => 3,
            'nightly_rate' => fn (array $attributes) => (float) Room::query()->findOrFail($attributes['room_id'])->price_per_night,
            'subtotal' => fn (array $attributes) => (float) Room::query()->findOrFail($attributes['room_id'])->price_per_night * $attributes['nights'],
            'total' => fn (array $attributes) => (float) Room::query()->findOrFail($attributes['room_id'])->price_per_night * $attributes['nights'],
            'status' => BookingStatus::Confirmed,
            'hold_expires_at' => null,
            'confirmed_at' => now(),
        ];
    }

    public function forRoom(Room $room): static
    {
        return $this->state(fn (array $attributes) => [
            'room_id' => $room->id,
            'property_id' => $room->property_id,
            'business_id' => $room->business_id,
            'nightly_rate' => (float) $room->price_per_night,
            'subtotal' => (float) $room->price_per_night * ($attributes['nights'] ?? 3),
            'total' => (float) $room->price_per_night * ($attributes['nights'] ?? 3),
        ]);
    }

    public function pendingPayment(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BookingStatus::PendingPayment,
            'confirmed_at' => null,
            'hold_expires_at' => now()->addHour(),
        ]);
    }

    public function awaitingVerification(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BookingStatus::AwaitingVerification,
            'confirmed_at' => null,
            'hold_expires_at' => now()->addDay(),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'check_in' => now()->subDays(10)->toDateString(),
            'check_out' => now()->subDays(7)->toDateString(),
            'status' => BookingStatus::Completed,
            'confirmed_at' => now()->subDays(12),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BookingStatus::Cancelled,
            'cancelled_at' => now(),
            'cancellation_reason' => 'Guest changed plans.',
        ]);
    }
}
