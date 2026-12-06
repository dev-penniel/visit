<?php

namespace Database\Factories;

use App\Enums\PropertyType;
use App\Models\Business;
use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Property>
 */
class PropertyFactory extends Factory
{
    protected $model = Property::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'business_id' => Business::factory(),
            'name' => Str::title(fake()->unique()->words(2, true)).' '.fake()->randomElement(['Resort', 'Suites', 'Lodge', 'House', 'Hotel']),
            'type' => PropertyType::Hotel,
            'description' => fake()->paragraph(4),
            'address' => fake()->streetAddress(),
            'city' => fake()->city(),
            'country' => fake()->country(),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->companyEmail(),
            'amenities' => ['Free WiFi', 'Breakfast included', 'Swimming pool', 'Free parking'],
            'images' => [],
            'house_rules' => 'No smoking indoors. Quiet hours after 22:00.',
            'cancellation_policy' => 'Free cancellation up to 3 days before check-in.',
            'check_in_time' => '14:00',
            'check_out_time' => '10:00',
            'free_cancellation_days' => 3,
            'rating' => fake()->randomFloat(1, 3.8, 5.0),
            'reviews_count' => fake()->numberBetween(5, 600),
            'is_active' => true,
            'is_featured' => fake()->boolean(25),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
