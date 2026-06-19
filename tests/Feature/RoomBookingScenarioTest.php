<?php

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// Check if a room is blocked for given dates (excludes cancelled)
// checkin <= existingCheckout: checkout date of existing booking is also blocked
function roomIsBlocked(Room $room, string $checkin, string $checkout): bool
{
    return Booking::where('room_id', $room->id)
        ->where('status', '!=', 'cancelled')
        ->get()
        ->contains(fn (Booking $b) =>
            $checkin  < $b->checkout_date->format('Y-m-d') &&
            $checkout > $b->checkin_date->format('Y-m-d')
        );
}

test('user1 books room1, user2 cannot book same room same dates, admin cancels, user2 can now book', function () {

    // Setup
    $room1 = Room::factory()->create(['name' => 'Room 1']);
    $user1 = User::factory()->create(['name' => 'User 1']);
    $user2 = User::factory()->create(['name' => 'User 2']);
    $admin = User::factory()->create(['name' => 'Admin', 'role' => 'admin']);

    $checkin  = '2026-02-10';
    $checkout = '2026-02-11';

    // ── STEP 1: User1 books Room1 ──────────────────────────────────────────
    $booking = Booking::create([
        'id'             => 'BK-TEST-01',
        'user_id'        => $user1->id,
        'room_id'        => $room1->id,
        'guest_name'     => $user1->name,
        'guest_email'    => $user1->email,
        'guests_count'   => 1,
        'room_name'      => $room1->name,
        'room_icon'      => $room1->icon,
        'checkin_date'   => $checkin,
        'checkout_date'  => $checkout,
        'nights'         => 1,
        'price_per_night' => $room1->price,
        'amount'         => $room1->price,
        'status'         => 'confirmed',
    ]);

    expect($booking->status)->toBe('confirmed');

    // ── STEP 2: User2 tries to book same room, same dates — MUST BE BLOCKED ─
    $blockedBeforeCancel = roomIsBlocked($room1, $checkin, $checkout);
    expect($blockedBeforeCancel)->toBeTrue(); // 🚫 User2 cannot book

    // ── STEP 3: Admin cancels User1's booking ─────────────────────────────
    $booking->update([
        'status'      => 'cancelled',
        'decided_by'  => $admin->id,
        'decided_at'  => now(),
        'admin_note'  => 'Cancelled by admin',
    ]);

    expect($booking->fresh()->status)->toBe('cancelled');

    // ── STEP 4: User2 can NOW book same room, same dates ──────────────────
    $blockedAfterCancel = roomIsBlocked($room1, $checkin, $checkout);
    expect($blockedAfterCancel)->toBeFalse(); // ✅ User2 can book now

    // ── STEP 5: User2 actually creates the booking ────────────────────────
    $user2Booking = Booking::create([
        'id'             => 'BK-TEST-02',
        'user_id'        => $user2->id,
        'room_id'        => $room1->id,
        'guest_name'     => $user2->name,
        'guest_email'    => $user2->email,
        'guests_count'   => 1,
        'room_name'      => $room1->name,
        'room_icon'      => $room1->icon,
        'checkin_date'   => $checkin,
        'checkout_date'  => $checkout,
        'nights'         => 1,
        'price_per_night' => $room1->price,
        'amount'         => $room1->price,
        'status'         => 'confirmed',
    ]);

    expect($user2Booking->status)->toBe('confirmed');
    expect($user2Booking->user_id)->toBe($user2->id);
    expect($user2Booking->checkin_date->format('Y-m-d'))->toBe($checkin);
    expect($user2Booking->checkout_date->format('Y-m-d'))->toBe($checkout);

    // ── FINAL: Confirm DB has exactly 2 bookings for Room1 ────────────────
    expect(Booking::where('room_id', $room1->id)->count())->toBe(2);
    expect(Booking::where('room_id', $room1->id)->where('status', 'cancelled')->count())->toBe(1);
    expect(Booking::where('room_id', $room1->id)->where('status', 'confirmed')->count())->toBe(1);
});
