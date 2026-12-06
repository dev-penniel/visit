<?php

namespace Database\Factories;

use App\Models\SubscriptionPlan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<SubscriptionPlan>
 */
class SubscriptionPlanFactory extends Factory
{
    protected $model = SubscriptionPlan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->randomElement(['Starter', 'Growth', 'Professional', 'Enterprise', 'Scale']);
        $monthly = fake()->randomElement([19, 39, 79, 149, 299]);

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(10, 999),
            'description' => fake()->sentence(),
            'monthly_price' => $monthly,
            'annual_price' => $monthly * 10,
            'property_limit' => fake()->randomElement([1, 3, 10, null]),
            'room_limit' => fake()->randomElement([5, 25, 100, null]),
            'staff_limit' => fake()->randomElement([1, 5, 20, null]),
            'features' => ['Unlimited bookings', 'Payment verification', 'Calendar and reports'],
            'is_active' => true,
            'is_featured' => false,
            'sort_order' => fake()->numberBetween(0, 10),
        ];
    }

    public function featured(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_featured' => true,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
