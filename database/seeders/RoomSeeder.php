<?php

namespace Database\Seeders;

use App\Models\Room;
use Illuminate\Database\Seeder;

class RoomSeeder extends Seeder
{
    public function run(): void
    {
        $rooms = [
            [
                'name' => 'បន្ទប់ធម្មតា',
                'name_en' => 'Normal Room',
                'icon' => '🛏️',
                'price' => 25.00,
                'price_unit' => 'night',
                'description' => 'Fan, shared bathroom',
                'image_url' => 'https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?w=600&q=80',
                'available' => true,
            ],
            [
                'name' => 'បន្ទប់ AC',
                'name_en' => 'AC Room',
                'icon' => '❄️',
                'price' => 45.00,
                'price_unit' => 'night',
                'description' => 'Air-con, private bathroom',
                'image_url' => 'https://images.unsplash.com/photo-1501117716987-66b2f85e8e50?w=600&q=80',
                'available' => true,
            ],
            [
                'name' => 'Deluxe Room',
                'name_en' => 'Deluxe Room',
                'icon' => '🌟',
                'price' => 70.00,
                'price_unit' => 'night',
                'description' => 'AC, TV, mini-fridge',
                'image_url' => 'https://images.unsplash.com/photo-1566665797739-167e4b9bfcf9?w=600&q=80',
                'available' => true,
            ],
            [
                'name' => 'Suite VIP',
                'name_en' => 'Suite VIP',
                'icon' => '👑',
                'price' => 120.00,
                'price_unit' => 'night',
                'description' => 'Full luxury suite',
                'image_url' => 'https://images.unsplash.com/photo-1571003123771-bd6a098f5042?w=600&q=80',
                'available' => true,
            ],
        ];

        foreach ($rooms as $room) {
            Room::create($room);
        }
    }
}
