<?php

namespace Database\Factories;

use App\Enums\BusinessStatus;
use App\Models\Business;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Business>
 */
class BusinessFactory extends Factory
{
    protected $model = Business::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->company();

        return [
            'owner_id' => User::factory()->businessAdmin(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1000, 99999),
            'type' => fake()->randomElement(['hotel', 'guesthouse', 'lodge', 'bed_and_breakfast', 'resort', 'apartment']),
            'description' => fake()->paragraph(3),
            'email' => fake()->companyEmail(),
            'phone' => fake()->phoneNumber(),
            'address' => fake()->streetAddress(),
            'city' => fake()->city(),
            'country' => fake()->country(),
            'website' => fake()->url(),
            'amenities' => ['Free WiFi', 'Breakfast', 'Free parking'],
            'bank_name' => 'First National Bank',
            'bank_account_name' => $name,
            'bank_account_number' => fake()->numerify('##########'),
            'payment_instructions' => 'Use your booking reference when transferring. Upload proof of payment afterwards.',
            'currency' => 'USD',
            'check_in_time' => '14:00',
            'check_out_time' => '10:00',
            'status' => BusinessStatus::Approved,
            'approved_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BusinessStatus::Pending,
            'approved_at' => null,
            'approved_by' => null,
        ]);
    }

    public function suspended(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BusinessStatus::Suspended,
        ]);
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Business $business) {
            if ($business->owner_id && ! $business->users()->whereKey($business->owner_id)->exists()) {
                $business->users()->attach($business->owner_id, ['role' => 'owner']);
            }
        });
    }
}
