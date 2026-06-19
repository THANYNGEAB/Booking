<?php

namespace Database\Factories;

use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => $this->faker->words(2, true),
            'name_en' => $this->faker->words(2, true),
            'icon' => '🛏️',
            'price' => $this->faker->randomElement([25, 45, 70, 120]),
            'price_unit' => 'night',
            'description' => $this->faker->sentence(),
            'image_url' => null,
            'available' => true,
        ];
    }
}
