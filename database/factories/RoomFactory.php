<?php

namespace Database\Factories;

use App\Models\Property;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    protected $model = Room::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'property_id' => Property::factory(),
            'business_id' => fn (array $attributes) => Property::query()->findOrFail($attributes['property_id'])->business_id,
            'name' => fake()->randomElement([
                'Deluxe King Room',
                'Superior Queen Room',
                'Garden View Suite',
                'Executive Suite',
                'Family Room',
                'Ocean View Room',
                'Standard Twin Room',
            ]),
            'room_number' => strtoupper(fake()->bothify('?###')),
            'description' => fake()->paragraph(2),
            'max_adults' => fake()->numberBetween(1, 3),
            'max_children' => fake()->numberBetween(0, 2),
            'beds' => fake()->numberBetween(1, 2),
            'price_per_night' => fake()->numberBetween(60, 480),
            'images' => [],
            'facilities' => ['Air conditioning', 'Private bathroom', 'Free WiFi', 'Flat-screen TV'],
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
