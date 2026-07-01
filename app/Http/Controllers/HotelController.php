<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\CancelRequest;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Room;
use App\Models\RoomDate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class HotelController extends Controller
{
    /* ── Public ── */

    public function rooms(): JsonResponse
    {
        return response()->json(Room::all()->map(fn (Room $r) => $this->formatRoom($r)));
    }

    /** Returns blocked date ranges per room for all active (non-cancelled) bookings. */
    public function roomDates(): JsonResponse
    {
        $bookings = Booking::whereNotIn('status', ['cancelled'])
            ->get(['room_id', 'checkin_date', 'checkout_date', 'status']);

        $result = [];
        foreach ($bookings as $b) {
            $roomId = 'r'.$b->room_id;
            $result[$roomId][] = [
                'from' => $b->checkin_date?->format('Y-m-d'),
                'to' => $b->checkout_date?->format('Y-m-d'),
                'status' => $b->status,
            ];
        }

        return response()->json($result);
    }

    /* ── Auth user ── */

    public function me(): JsonResponse
    {
        $u = Auth::user();

        return response()->json([
            'id' => 'u'.$u->id,
            '_dbId' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'role' => $u->role,
        ]);
    }

    public function myBookings(): JsonResponse
    {
        $bookings = Booking::where('user_id', Auth::id())
            ->orderByDesc('created_at')
            ->get();

        return response()->json($bookings->map(fn (Booking $b) => $this->formatBooking($b)));
    }

    public function createBooking(Request $request): JsonResponse
    {
        $data = $request->validate([
            'roomId' => 'required|string',
            'guestName' => 'required|string|max:255',
            'guestEmail' => 'required|email|max:255',
            'guestPhone' => 'nullable|string|max:50',
            'guests' => 'required|integer|min:1|max:20',
            'checkin' => 'required|date|after_or_equal:today',
            'checkout' => 'required|date|after:checkin',
        ]);

        $roomDbId = ltrim($data['roomId'], 'r');
        $room = Room::findOrFail($roomDbId);

        $checkin = $data['checkin'];
        $checkout = $data['checkout'];
        $nights = (int) (new \DateTime($checkin))->diff(new \DateTime($checkout))->days;
        $amount = $room->price * $nights;

        $conflict = Booking::where('room_id', $room->id)
            ->whereNotIn('status', ['cancelled'])
            ->where('checkin_date', '<', $checkout)
            ->where('checkout_date', '>', $checkin)
            ->exists();

        if ($conflict) {
            return response()->json(['message' => 'Room already booked for those dates.'], 422);
        }

        $count = Booking::count();
        $bid = 'BK-'.(1001 + $count);
        while (Booking::find($bid)) {
            $count++;
            $bid = 'BK-'.(1001 + $count);
        }

        $booking = Booking::create([
            'id' => $bid,
            'user_id' => Auth::id(),
            'room_id' => $room->id,
            'guest_name' => $data['guestName'],
            'guest_email' => $data['guestEmail'],
            'guest_phone' => $data['guestPhone'] ?? '',
            'guests_count' => $data['guests'],
            'room_name' => $room->name,
            'room_icon' => $room->icon,
            'checkin_date' => $checkin,
            'checkout_date' => $checkout,
            'nights' => $nights,
            'price_per_night' => $room->price,
            'amount' => $amount,
            'status' => 'pending',
        ]);

        $this->markRoomDatesSoldOut($room->id, $checkin, $checkout, $booking->id);

        return response()->json($this->formatBooking($booking->fresh()), 201);
    }

    public function myInvoices(): JsonResponse
    {
        $invoices = Invoice::whereHas('booking', fn ($q) => $q->where('user_id', Auth::id()))
            ->orderByDesc('created_at')
            ->get();

        return response()->json($invoices->map(fn (Invoice $inv) => $this->formatInvoice($inv)));
    }

    public function createPayment(Request $request): JsonResponse
    {
        $data = $request->validate([
            'bookingId' => 'required|string',
            'method' => 'required|string|max:50',
        ]);

        $booking = Booking::where('id', $data['bookingId'])
            ->where('user_id', Auth::id())
            ->firstOrFail();

        if ($booking->status !== 'pending') {
            return response()->json(['message' => 'Booking is not in pending status.'], 422);
        }

        Payment::create([
            'booking_id' => $booking->id,
            'amount' => $booking->amount,
            'method' => $data['method'],
            'reference_no' => 'QR-'.strtoupper(substr(md5(uniqid()), 0, 8)),
            'status' => 'success',
            'paid_at' => now(),
        ]);

        $booking->update(['status' => 'paid']);

        $this->notifyAdmins($booking->fresh());

        return response()->json(['bookingId' => $booking->id, 'status' => 'paid'], 201);
    }

    public function requestCancel(Request $request): JsonResponse
    {
        $data = $request->validate([
            'bookingId' => 'required|string',
            'reason' => 'required|string|min:5|max:1000',
        ]);

        $booking = Booking::where('id', $data['bookingId'])
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $existing = CancelRequest::where('booking_id', $booking->id)
            ->where('status', 'pending')
            ->first();

        if ($existing) {
            return response()->json(['message' => 'A cancel request is already pending.'], 422);
        }

        CancelRequest::create([
            'booking_id' => $booking->id,
            'user_id' => Auth::id(),
            'user_reason' => $data['reason'],
            'status' => 'pending',
        ]);

        return response()->json(['message' => 'Cancel request submitted.'], 201);
    }

    /* ── Admin ── */

    public function adminBookings(): JsonResponse
    {
        $bookings = Booking::with('room')->orderByDesc('created_at')->get();

        return response()->json($bookings->map(fn (Booking $b) => $this->formatBooking($b)));
    }

    public function adminUpdateBooking(Request $request, string $id): JsonResponse
    {
        $booking = Booking::findOrFail($id);

        $data = $request->validate([
            'action' => 'required|in:accept,reject,cancel',
            'reason' => 'nullable|string|max:500',
        ]);

        if ($data['action'] === 'accept' && $booking->status === 'paid') {
            $booking->update([
                'status' => 'confirmed',
                'decided_by' => Auth::id(),
                'decided_at' => now(),
            ]);

            $invNum = Invoice::count() + 1001;
            $invId = 'INV-'.$invNum;
            while (Invoice::find($invId)) {
                $invNum++;
                $invId = 'INV-'.$invNum;
            }

            Invoice::create([
                'id' => $invId,
                'booking_id' => $booking->id,
                'client_name' => $booking->guest_name,
                'room_name' => $booking->room_name,
                'checkin_date' => $booking->checkin_date,
                'checkout_date' => $booking->checkout_date,
                'checkin_time' => '10:00 AM',
                'checkout_time' => '10:00 AM',
                'nights' => $booking->nights,
                'price_per_night' => $booking->price_per_night,
                'amount' => $booking->amount,
                'status' => 'paid',
                'issued_at' => now(),
            ]);
        } elseif (in_array($data['action'], ['reject', 'cancel'])) {
            $booking->update([
                'status' => 'cancelled',
                'decided_by' => Auth::id(),
                'decided_at' => now(),
                'admin_note' => $data['reason'] ?? null,
            ]);
            $this->freeRoomDates($booking->id);
        }

        return response()->json($this->formatBooking($booking->fresh('room')));
    }

    public function adminCancelRequests(): JsonResponse
    {
        $requests = CancelRequest::with('booking')->orderByDesc('created_at')->get();

        return response()->json($requests->map(fn (CancelRequest $cr) => $this->formatCancelRequest($cr)));
    }

    public function adminHandleCancelRequest(Request $request, CancelRequest $cancelRequest): JsonResponse
    {
        $data = $request->validate([
            'action' => 'required|in:approved,refused',
            'reason' => 'nullable|string|max:500',
        ]);

        $cancelRequest->update([
            'status' => $data['action'],
            'admin_reason' => $data['reason'] ?? null,
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        if ($data['action'] === 'approved') {
            Booking::where('id', $cancelRequest->booking_id)->update(['status' => 'cancelled']);
            $this->freeRoomDates($cancelRequest->booking_id);
        }

        return response()->json($this->formatCancelRequest($cancelRequest->fresh('booking')));
    }

    public function adminStats(): JsonResponse
    {
        $bookings = Booking::all();

        return response()->json([
            'total' => $bookings->count(),
            'pending' => $bookings->where('status', 'pending')->count(),
            'paid' => $bookings->where('status', 'paid')->count(),
            'confirmed' => $bookings->where('status', 'confirmed')->count(),
            'cancelled' => $bookings->where('status', 'cancelled')->count(),
            'revenue' => (float) $bookings->whereIn('status', ['paid', 'confirmed'])->sum('amount'),
        ]);
    }

    public function adminCreateRoom(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'nameEn' => 'required|string|max:255',
            'icon' => 'nullable|string|max:10',
            'price' => 'required|numeric|min:1',
            'desc' => 'nullable|string|max:500',
            'img' => 'nullable|string',
            'available' => 'required|boolean',
        ]);

        $room = Room::create([
            'name' => $data['name'],
            'name_en' => $data['nameEn'],
            'icon' => $data['icon'] ?? '🛏️',
            'price' => $data['price'],
            'price_unit' => 'night',
            'description' => $data['desc'] ?? '',
            'image_url' => $this->resolveImageUrl($data['img'] ?? ''),
            'available' => $data['available'],
        ]);

        return response()->json($this->formatRoom($room), 201);
    }

    public function adminUpdateRoom(Request $request, Room $room): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'nameEn' => 'required|string|max:255',
            'icon' => 'nullable|string|max:10',
            'price' => 'required|numeric|min:1',
            'desc' => 'nullable|string|max:500',
            'img' => 'nullable|string',
            'available' => 'required|boolean',
        ]);

        $room->update([
            'name' => $data['name'],
            'name_en' => $data['nameEn'],
            'icon' => $data['icon'] ?? $room->icon,
            'price' => $data['price'],
            'description' => $data['desc'] ?? '',
            'image_url' => $this->resolveImageUrl($data['img'] ?? '', $room->image_url),
            'available' => $data['available'],
        ]);

        return response()->json($this->formatRoom($room->fresh()));
    }

    public function uploadRoomImage(Request $request): JsonResponse
    {
        $request->validate([
            'image' => 'required|file|image|max:51200',
        ]);

        $file = $request->file('image');
        $filename = 'rooms/'.uniqid('room_', true).'.'.$file->getClientOriginalExtension();
        Storage::disk('public')->putFileAs('', $file, $filename);

        return response()->json(['url' => Storage::disk('public')->url($filename)], 201);
    }

    public function adminDeleteRoom(Room $room): JsonResponse
    {
        $hasActive = Booking::where('room_id', $room->id)
            ->whereNotIn('status', ['cancelled'])
            ->exists();

        if ($hasActive) {
            return response()->json(['message' => 'Cannot delete room with active bookings.'], 422);
        }

        $room->delete();

        return response()->json(null, 204);
    }

    /* ── Private helpers ── */

    private function notifyAdmins(Booking $booking): void
    {
        $admins = DB::table('users')->where('role', 'admin')->pluck('id');
        $now = now();

        foreach ($admins as $adminId) {
            DB::table('notifications')->insert([
                'id' => 'NOTIF-'.uniqid(),
                'admin_id' => $adminId,
                'booking_id' => $booking->id,
                'type' => 'payment_received',
                'message' => "Payment received for {$booking->id} — {$booking->guest_name} ({$booking->room_name})",
                'is_read' => 0,
                'read_at' => null,
                'created_at' => $now,
            ]);
        }
    }

    private function markRoomDatesSoldOut(int $roomId, string $checkin, string $checkout, string $bookingId): void
    {
        $current = new \DateTime($checkin);
        $end = new \DateTime($checkout);

        while ($current < $end) {
            RoomDate::updateOrCreate(
                ['room_id' => $roomId, 'date' => $current->format('Y-m-d')],
                ['booking_id' => $bookingId, 'status' => 'sold_out'],
            );
            $current->modify('+1 day');
        }
    }

    private function freeRoomDates(string $bookingId): void
    {
        RoomDate::where('booking_id', $bookingId)
            ->update(['status' => 'free', 'booking_id' => null]);
    }

    /**
     * If $img is a base64 data URL, save it to public storage and return the URL.
     * Otherwise return the string as-is (it's already a URL) or fall back to $current.
     */
    private function resolveImageUrl(?string $img, ?string $current = null): string
    {
        if (empty($img)) {
            return $current ?? '';
        }

        if (str_starts_with($img, 'data:')) {
            $parts = explode(',', $img, 2);
            $imageData = base64_decode($parts[1] ?? '');
            if ($imageData === false || strlen($imageData) < 100) {
                return $current ?? '';
            }
            $filename = 'rooms/'.uniqid('room_', true).'.jpg';
            Storage::disk('public')->put($filename, $imageData);

            return Storage::disk('public')->url($filename);
        }

        return $img;
    }

    /* ── Private formatters ── */

    private function formatRoom(Room $r): array
    {
        return [
            'id' => 'r'.$r->id,
            '_dbId' => $r->id,
            'name' => $r->name,
            'nameEn' => $r->name_en,
            'icon' => $r->icon,
            'price' => (float) $r->price,
            'unit' => $r->price_unit,
            'available' => (bool) $r->available,
            'desc' => $r->description,
            'img' => $r->image_url,
        ];
    }

    private function formatBooking(Booking $b): array
    {
        return [
            'id' => $b->id,
            'userId' => 'u'.$b->user_id,
            'roomId' => 'r'.$b->room_id,
            'roomName' => $b->room_name,
            'roomIcon' => $b->room_icon,
            'roomImg' => $b->room?->image_url ?? '',
            'userName' => $b->guest_name,
            'guestName' => $b->guest_name,
            'guestEmail' => $b->guest_email,
            'guestPhone' => $b->guest_phone ?? '',
            'guests' => $b->guests_count,
            'checkin' => $b->checkin_date?->format('Y-m-d'),
            'checkout' => $b->checkout_date?->format('Y-m-d'),
            'nights' => $b->nights,
            'pricePerNight' => (float) $b->price_per_night,
            'amount' => (float) $b->amount,
            'status' => $b->status,
            'note' => $b->note ?? '',
            'adminNote' => $b->admin_note ?? '',
            'checkinTime' => '10:00 AM',
            'checkoutTime' => '10:00 AM',
            'createdAt' => $b->created_at?->toDateString(),
        ];
    }

    private function formatInvoice(Invoice $inv): array
    {
        return [
            'id' => $inv->id,
            'bookingId' => $inv->booking_id,
            'clientName' => $inv->client_name,
            'roomName' => $inv->room_name,
            'checkin' => $inv->checkin_date?->format('Y-m-d'),
            'checkout' => $inv->checkout_date?->format('Y-m-d'),
            'checkinTime' => $inv->checkin_time ?? '10:00 AM',
            'checkoutTime' => $inv->checkout_time ?? '10:00 AM',
            'nights' => $inv->nights,
            'pricePerNight' => (float) $inv->price_per_night,
            'amount' => (float) $inv->amount,
            'date' => $inv->issued_at?->format('Y-m-d'),
            'status' => $inv->status,
        ];
    }

    private function formatCancelRequest(CancelRequest $cr): array
    {
        return [
            'id' => 'CR-'.$cr->id,
            '_dbId' => $cr->id,
            'bookingId' => $cr->booking_id,
            'userId' => 'u'.$cr->user_id,
            'userReason' => $cr->user_reason,
            'status' => $cr->status,
            'adminReason' => $cr->admin_reason ?? '',
            'requestedAt' => $cr->created_at?->toISOString(),
            'userName' => $cr->booking?->guest_name ?? '',
            'roomName' => $cr->booking?->room_name ?? '',
            'amount' => (float) ($cr->booking?->amount ?? 0),
        ];
    }
}
