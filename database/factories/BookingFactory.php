<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    private static int $counter = 1001;

    public function definition(): array
    {
        $checkin = $this->faker->dateTimeBetween('now', '+30 days');
        $checkout = (clone $checkin)->modify('+' . $this->faker->numberBetween(1, 5) . ' days');
        $nights = $checkin->diff($checkout)->days;
        $pricePerNight = $this->faker->randomElement([25, 45, 70, 120]);

        return [
            'id' => 'BK-' . self::$counter++,
            'user_id' => User::factory(),
            'room_id' => Room::factory(),
            'guest_name' => $this->faker->name(),
            'guest_email' => $this->faker->safeEmail(),
            'guest_phone' => $this->faker->phoneNumber(),
            'guests_count' => $this->faker->numberBetween(1, 4),
            'room_name' => 'Test Room',
            'room_icon' => '🛏️',
            'checkin_date' => $checkin->format('Y-m-d'),
            'checkout_date' => $checkout->format('Y-m-d'),
            'nights' => $nights,
            'price_per_night' => $pricePerNight,
            'amount' => $pricePerNight * $nights,
            'status' => $this->faker->randomElement(['pending', 'paid', 'confirmed']),
        ];
    }
}
