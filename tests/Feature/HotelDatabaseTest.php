<?php

use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('users table has role and phone columns', function () {
    $admin = User::create([
        'name' => 'Admin',
        'email' => 'admin@demo.com',
        'password' => bcrypt('admin'),
        'role' => 'admin',
    ]);

    $user = User::create([
        'name' => 'Test User',
        'email' => 'user@demo.com',
        'password' => bcrypt('1234'),
        'role' => 'user',
        'phone' => '012-345-678',
    ]);

    expect($admin->role)->toBe('admin')
        ->and($admin->isAdmin())->toBeTrue()
        ->and($user->role)->toBe('user')
        ->and($user->isAdmin())->toBeFalse()
        ->and($user->phone)->toBe('012-345-678');
});

test('user soft delete keeps record in database', function () {
    $user = User::factory()->create();
    $user->delete();

    expect(User::count())->toBe(0)
        ->and(User::withTrashed()->count())->toBe(1);
});

test('rooms can be created with all fields', function () {
    $room = Room::create([
        'name' => 'Suite VIP',
        'name_en' => 'VIP Suite',
        'icon' => '👑',
        'price' => 120.00,
        'price_unit' => 'night',
        'description' => 'Full luxury suite',
        'image_url' => 'https://example.com/image.jpg',
        'available' => true,
    ]);

    expect($room->name)->toBe('Suite VIP')
        ->and($room->price)->toBe('120.00')
        ->and($room->available)->toBeTrue();
});

test('booking belongs to user and room', function () {
    $user = User::factory()->create();
    $room = Room::factory()->create();

    $booking = Booking::create([
        'id' => 'BK-1001',
        'user_id' => $user->id,
        'room_id' => $room->id,
        'guest_name' => $user->name,
        'guest_email' => $user->email,
        'guests_count' => 2,
        'room_name' => $room->name,
        'room_icon' => $room->icon,
        'checkin_date' => '2026-07-01',
        'checkout_date' => '2026-07-03',
        'nights' => 2,
        'price_per_night' => 120.00,
        'amount' => 240.00,
        'status' => 'pending',
    ]);

    expect($booking->user->id)->toBe($user->id)
        ->and($booking->room->id)->toBe($room->id)
        ->and($booking->status)->toBe('pending');
});

test('booking status flows from pending to paid to confirmed', function () {
    $booking = Booking::factory()->create(['status' => 'pending']);

    $booking->update(['status' => 'paid']);
    expect($booking->fresh()->status)->toBe('paid');

    $booking->update(['status' => 'confirmed']);
    expect($booking->fresh()->status)->toBe('confirmed');
});

test('payment belongs to booking', function () {
    $booking = Booking::factory()->create();

    $payment = Payment::create([
        'booking_id' => $booking->id,
        'amount' => $booking->amount,
        'method' => 'KHQR-Demo',
        'status' => 'success',
        'paid_at' => now(),
    ]);

    expect($payment->booking->id)->toBe($booking->id)
        ->and($booking->payment->status)->toBe('success');
});

test('invoice is created on booking confirmation', function () {
    $booking = Booking::factory()->create(['status' => 'confirmed']);

    $invoice = Invoice::create([
        'id' => 'INV-1001',
        'booking_id' => $booking->id,
        'client_name' => $booking->guest_name,
        'room_name' => $booking->room_name,
        'checkin_date' => $booking->checkin_date,
        'checkout_date' => $booking->checkout_date,
        'nights' => $booking->nights,
        'price_per_night' => $booking->price_per_night,
        'amount' => $booking->amount,
        'status' => 'paid',
        'issued_at' => now(),
    ]);

    expect($invoice->booking->id)->toBe($booking->id)
        ->and($booking->invoice->status)->toBe('paid');
});

test('notification belongs to booking and admin', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $booking = Booking::factory()->create();

    $notification = Notification::create([
        'id' => 'N'.time(),
        'admin_id' => $admin->id,
        'booking_id' => $booking->id,
        'type' => 'new_booking',
        'message' => '🆕 New booking '.$booking->id,
        'is_read' => false,
        'created_at' => now(),
    ]);

    expect($notification->booking->id)->toBe($booking->id)
        ->and($notification->admin->id)->toBe($admin->id)
        ->and($notification->is_read)->toBeFalse();
});

test('room has many bookings', function () {
    $room = Room::factory()->create();
    Booking::factory(3)->create(['room_id' => $room->id]);

    expect($room->bookings)->toHaveCount(3);
});

test('user has many bookings', function () {
    $user = User::factory()->create();
    Booking::factory(2)->create(['user_id' => $user->id]);

    expect($user->bookings)->toHaveCount(2);
});
