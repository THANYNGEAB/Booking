<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@demo.com',
            'password' => Hash::make('admin'),
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $user = User::create([
            'name' => 'សុខ ដារ៉ា',
            'email' => 'user@demo.com',
            'password' => Hash::make('1234'),
            'role' => 'user',
            'email_verified_at' => now(),
        ]);

        User::create([
            'name' => 'ចាន់ សុភា',
            'email' => 'sopha@demo.com',
            'password' => Hash::make('1234'),
            'role' => 'user',
            'email_verified_at' => now(),
        ]);

        $this->call(RoomSeeder::class);

        // Sample confirmed booking with invoice
        $booking = Booking::create([
            'id' => 'BK-1001',
            'user_id' => $user->id,
            'room_id' => 4,
            'guest_name' => $user->name,
            'guest_email' => $user->email,
            'guest_phone' => '012-345-678',
            'guests_count' => 2,
            'room_name' => 'Suite VIP',
            'room_icon' => '👑',
            'checkin_date' => '2026-06-25',
            'checkout_date' => '2026-06-28',
            'nights' => 3,
            'price_per_night' => 120.00,
            'amount' => 360.00,
            'status' => 'confirmed',
            'decided_by' => $admin->id,
            'decided_at' => now(),
        ]);

        Payment::create([
            'booking_id' => $booking->id,
            'amount' => 360.00,
            'method' => 'KHQR-Demo',
            'status' => 'success',
            'paid_at' => now(),
        ]);

        Invoice::create([
            'id' => 'INV-1001',
            'booking_id' => $booking->id,
            'client_name' => $user->name,
            'room_name' => 'Suite VIP 👑',
            'amount' => 360.00,
            'price_per_night' => 120.00,
            'checkin_date' => '2026-06-25',
            'checkout_date' => '2026-06-28',
            'nights' => 3,
            'status' => 'paid',
            'issued_at' => now(),
        ]);
    }
}
