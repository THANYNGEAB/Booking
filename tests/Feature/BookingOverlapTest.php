<?php

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// Helper: check if two date ranges overlap (same logic as JS isRoomBooked)
// newIn < existOut (strict): checkout day of existing booking is FREE for a new check-in
// This matches real hotel policy: checkout in morning, new check-in in afternoon
function hasOverlap(string $newIn, string $newOut, string $existIn, string $existOut): bool
{
    return $newIn < $existOut && $newOut > $existIn;
}

// Helper: create a confirmed booking for a room
function bookRoom(Room $room, User $user, string $checkin, string $checkout, string $status = 'confirmed'): Booking
{
    static $counter = 2000;
    $nights = (int) ((strtotime($checkout) - strtotime($checkin)) / 86400);

    return Booking::create([
        'id' => 'BK-' . $counter++,
        'user_id' => $user->id,
        'room_id' => $room->id,
        'guest_name' => $user->name,
        'guest_email' => $user->email,
        'guests_count' => 1,
        'room_name' => $room->name,
        'room_icon' => $room->icon,
        'checkin_date' => $checkin,
        'checkout_date' => $checkout,
        'nights' => $nights,
        'price_per_night' => $room->price,
        'amount' => $room->price * $nights,
        'status' => $status,
    ]);
}

// Helper: check if a new booking would overlap existing active bookings for a room
function isRoomDoubleBooked(Room $room, string $newIn, string $newOut): bool
{
    return Booking::where('room_id', $room->id)
        ->where('status', '!=', 'cancelled')
        ->get()
        ->contains(function (Booking $b) use ($newIn, $newOut) {
            $bIn  = $b->checkin_date->format('Y-m-d');
            $bOut = $b->checkout_date->format('Y-m-d');
            return hasOverlap($newIn, $newOut, $bIn, $bOut);
        });
}

// ── OVERLAP FORMULA UNIT TESTS ─────────────────────────────────────────────

test('exact same dates overlap', function () {
    // New: Jun 10–13, Existing: Jun 10–13 → BLOCKED
    expect(hasOverlap('2026-06-10', '2026-06-13', '2026-06-10', '2026-06-13'))->toBeTrue();
});

test('new booking fully inside existing booking overlaps', function () {
    // New: Jun 11–12, Existing: Jun 10–13 → BLOCKED
    expect(hasOverlap('2026-06-11', '2026-06-12', '2026-06-10', '2026-06-13'))->toBeTrue();
});

test('new booking wraps existing booking overlaps', function () {
    // New: Jun 09–15, Existing: Jun 10–13 → BLOCKED
    expect(hasOverlap('2026-06-09', '2026-06-15', '2026-06-10', '2026-06-13'))->toBeTrue();
});

test('new booking starts before existing and ends inside overlaps', function () {
    // New: Jun 09–11, Existing: Jun 10–13 → BLOCKED
    expect(hasOverlap('2026-06-09', '2026-06-11', '2026-06-10', '2026-06-13'))->toBeTrue();
});

test('new booking starts inside existing and ends after overlaps', function () {
    // New: Jun 12–15, Existing: Jun 10–13 → BLOCKED
    expect(hasOverlap('2026-06-12', '2026-06-15', '2026-06-10', '2026-06-13'))->toBeTrue();
});

test('checkout same day as existing checkin does NOT overlap', function () {
    // New: Jun 07–10, Existing: Jun 10–13 → OK (checkout day = new checkin is allowed)
    expect(hasOverlap('2026-06-07', '2026-06-10', '2026-06-10', '2026-06-13'))->toBeFalse();
});

test('checkin same day as existing checkout is NOT blocked', function () {
    // New: Jun 13–15, Existing: Jun 10–13 → OK (checkout morning, new check-in afternoon same day)
    expect(hasOverlap('2026-06-13', '2026-06-15', '2026-06-10', '2026-06-13'))->toBeFalse();
});

test('completely before existing does NOT overlap', function () {
    // New: Jun 01–05, Existing: Jun 10–13 → OK
    expect(hasOverlap('2026-06-01', '2026-06-05', '2026-06-10', '2026-06-13'))->toBeFalse();
});

test('completely after existing does NOT overlap', function () {
    // New: Jun 20–25, Existing: Jun 10–13 → OK
    expect(hasOverlap('2026-06-20', '2026-06-25', '2026-06-10', '2026-06-13'))->toBeFalse();
});

// ── DATABASE-LEVEL DOUBLE BOOKING TESTS ────────────────────────────────────

test('cannot double-book a confirmed room for overlapping dates', function () {
    $room = Room::factory()->create();
    $user = User::factory()->create();

    bookRoom($room, $user, '2026-07-10', '2026-07-13', 'confirmed');

    // Try to book same room Jul 11–14 (overlaps)
    expect(isRoomDoubleBooked($room, '2026-07-11', '2026-07-14'))->toBeTrue();
});

test('cannot double-book a pending room for overlapping dates', function () {
    $room = Room::factory()->create();
    $user = User::factory()->create();

    bookRoom($room, $user, '2026-07-10', '2026-07-13', 'pending');

    expect(isRoomDoubleBooked($room, '2026-07-10', '2026-07-13'))->toBeTrue();
});

test('cancelled booking does NOT block the room', function () {
    $room = Room::factory()->create();
    $user = User::factory()->create();

    bookRoom($room, $user, '2026-07-10', '2026-07-13', 'cancelled');

    // Same dates should now be free
    expect(isRoomDoubleBooked($room, '2026-07-10', '2026-07-13'))->toBeFalse();
});

test('can book same room FROM the checkout date itself', function () {
    $room = Room::factory()->create();
    $user = User::factory()->create();

    bookRoom($room, $user, '2026-07-10', '2026-07-13', 'confirmed');

    // Jul 13 (checkout date) is FREE — new guest can check in same day (real hotel policy)
    expect(isRoomDoubleBooked($room, '2026-07-13', '2026-07-15'))->toBeFalse();
    expect(isRoomDoubleBooked($room, '2026-07-14', '2026-07-16'))->toBeFalse();
    // Jul 12 still blocked (overlaps with existing stay)
    expect(isRoomDoubleBooked($room, '2026-07-12', '2026-07-15'))->toBeTrue();
});

test('can book same room before checkin date (checkout before existing checkin)', function () {
    $room = Room::factory()->create();
    $user = User::factory()->create();

    bookRoom($room, $user, '2026-07-10', '2026-07-13', 'confirmed');

    // Jul 07–09 is free (checkout before existing checkin)
    expect(isRoomDoubleBooked($room, '2026-07-07', '2026-07-09'))->toBeFalse();
    // Jul 07–10 overlaps: new checkout=Jul10 means guest stays Jul09 night
    // but existing checkin=Jul10 means new guest arrives same day → allowed (newOut=Jul10 > bIn=Jul10 is FALSE)
    expect(isRoomDoubleBooked($room, '2026-07-07', '2026-07-10'))->toBeFalse();
});

test('different rooms can be booked for same dates', function () {
    $room1 = Room::factory()->create();
    $room2 = Room::factory()->create();
    $user  = User::factory()->create();

    bookRoom($room1, $user, '2026-07-10', '2026-07-13', 'confirmed');

    // room2 is completely free
    expect(isRoomDoubleBooked($room2, '2026-07-10', '2026-07-13'))->toBeFalse();
});

test('one night booking: checkout date is free for new check-in', function () {
    $room = Room::factory()->create();
    $user = User::factory()->create();

    bookRoom($room, $user, '2026-07-10', '2026-07-11', 'confirmed');

    expect(isRoomDoubleBooked($room, '2026-07-10', '2026-07-11'))->toBeTrue();   // same dates blocked
    expect(isRoomDoubleBooked($room, '2026-07-09', '2026-07-11'))->toBeTrue();   // overlaps blocked
    expect(isRoomDoubleBooked($room, '2026-07-11', '2026-07-12'))->toBeFalse();  // checkout day FREE
    expect(isRoomDoubleBooked($room, '2026-07-12', '2026-07-13'))->toBeFalse();  // next day also free
});

// ── BOOKING.COM STANDARD TESTS ─────────────────────────────────────────────

test('booking.com standard: 2-night stay blocks only sleep nights, checkout day free (10AM)', function () {
    $room = Room::factory()->create();
    $user = User::factory()->create();

    // User1: Jun 18 → Jun 20 (2 nights — sleeps Jun18 & Jun19, checks out Jun20 at 10AM)
    bookRoom($room, $user, '2026-06-18', '2026-06-20', 'confirmed');

    // Jun 18 = BLOCKED (Night 1 — guest sleeping)
    expect(isRoomDoubleBooked($room, '2026-06-18', '2026-06-19'))->toBeTrue();
    // Jun 19 = BLOCKED (Night 2 — guest sleeping)
    expect(isRoomDoubleBooked($room, '2026-06-19', '2026-06-20'))->toBeTrue();
    // Jun 20 = FREE (checkout 10AM — new guest can check in 10AM same day)
    expect(isRoomDoubleBooked($room, '2026-06-20', '2026-06-21'))->toBeFalse();
    expect(isRoomDoubleBooked($room, '2026-06-20', '2026-06-22'))->toBeFalse();
});

test('user2 can book from checkout day after user1 2-night stay (Jun20→21 succeeds)', function () {
    $room  = Room::factory()->create();
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    // User1: Jun 18 → Jun 20
    bookRoom($room, $user1, '2026-06-18', '2026-06-20', 'confirmed');

    // User2: Jun 20 → 21 — NOT double-booked (checkout day is free)
    expect(isRoomDoubleBooked($room, '2026-06-20', '2026-06-21'))->toBeFalse();

    // User2 creates the booking successfully
    $b2 = bookRoom($room, $user2, '2026-06-20', '2026-06-21', 'confirmed');
    expect($b2->checkin_date->format('Y-m-d'))->toBe('2026-06-20');
    expect($b2->checkout_date->format('Y-m-d'))->toBe('2026-06-21');
    expect($b2->nights)->toBe(1);
    expect($b2->status)->toBe('confirmed');
});

test('user2 blocked from overlapping dates after user1 jun18-20 booking', function () {
    $room  = Room::factory()->create();
    $user1 = User::factory()->create();

    // User1: Jun 18 → Jun 20
    bookRoom($room, $user1, '2026-06-18', '2026-06-20', 'confirmed');

    // Jun 19 → 21 — BLOCKED (Jun 19 is occupied)
    expect(isRoomDoubleBooked($room, '2026-06-19', '2026-06-21'))->toBeTrue();
    // Jun 18 → 20 — BLOCKED (exact same dates)
    expect(isRoomDoubleBooked($room, '2026-06-18', '2026-06-20'))->toBeTrue();
    // Jun 17 → 19 — BLOCKED (overlaps Jun 18)
    expect(isRoomDoubleBooked($room, '2026-06-17', '2026-06-19'))->toBeTrue();
    // Jun 21 → 22 — FREE (completely after checkout)
    expect(isRoomDoubleBooked($room, '2026-06-21', '2026-06-22'))->toBeFalse();
});

test('invoice nights and amount are consistent: pricePerNight × nights = amount', function () {
    $room = Room::factory()->create(['price' => 120]);
    $user = User::factory()->create();

    // Jun 18 → Jun 20 = 2 nights at $120/night = $240
    $booking = bookRoom($room, $user, '2026-06-18', '2026-06-20', 'confirmed');

    expect($booking->nights)->toBe(2);
    expect((float) $booking->price_per_night)->toBe(120.0);
    expect((float) $booking->amount)->toBe(240.0);
    expect((float) $booking->price_per_night * $booking->nights)->toBe((float) $booking->amount);
});

test('booking.com standard: 3-night stay blocks 3 sleep nights, 4th day free', function () {
    $room = Room::factory()->create();
    $user = User::factory()->create();

    // Jun 18 → Jun 21 (3 nights)
    bookRoom($room, $user, '2026-06-18', '2026-06-21', 'confirmed');

    // All sleep nights BLOCKED
    expect(isRoomDoubleBooked($room, '2026-06-18', '2026-06-19'))->toBeTrue();
    expect(isRoomDoubleBooked($room, '2026-06-19', '2026-06-20'))->toBeTrue();
    expect(isRoomDoubleBooked($room, '2026-06-20', '2026-06-21'))->toBeTrue();
    // Jun 21 = checkout day — FREE ✅
    expect(isRoomDoubleBooked($room, '2026-06-21', '2026-06-22'))->toBeFalse();
    expect(isRoomDoubleBooked($room, '2026-06-21', '2026-06-24'))->toBeFalse();
});
