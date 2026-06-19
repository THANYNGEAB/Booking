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
                'image_url' => 'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=600&q=80',
                'available' => true,
            ],
            [
                'name' => 'បន្ទប់ AC',
                'name_en' => 'AC Room',
                'icon' => '❄️',
                'price' => 45.00,
                'price_unit' => 'night',
                'description' => 'Air-con, private bathroom',
                'image_url' => 'https://images.unsplash.com/photo-1631049421450-348ccd7f8949?w=600&q=80',
                'available' => true,
            ],
            [
                'name' => 'Deluxe Room',
                'name_en' => 'Deluxe Room',
                'icon' => '🌟',
                'price' => 70.00,
                'price_unit' => 'night',
                'description' => 'AC, TV, mini-fridge',
                'image_url' => 'https://images.unsplash.com/photo-1618773928121-c32242e63f39?w=600&q=80',
                'available' => true,
            ],
            [
                'name' => 'Suite VIP',
                'name_en' => 'Suite VIP',
                'icon' => '👑',
                'price' => 120.00,
                'price_unit' => 'night',
                'description' => 'Full luxury suite',
                'image_url' => 'https://images.unsplash.com/photo-1578774296842-c45e472b3028?w=600&q=80',
                'available' => true,
            ],
        ];

        foreach ($rooms as $room) {
            Room::create($room);
        }
    }
}
