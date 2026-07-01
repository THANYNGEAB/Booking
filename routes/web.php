<?php

use App\Http\Controllers\HotelController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'hotel')->name('home');
Route::view('/welcome', 'welcome')->name('welcome');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

/* ── Hotel public API ── */
Route::get('/api/rooms', [HotelController::class, 'rooms']);
Route::get('/api/room-dates', [HotelController::class, 'roomDates']);

/* ── Hotel auth API ── */
Route::middleware('auth')->group(function () {
    Route::get('/api/me', [HotelController::class, 'me']);
    Route::get('/api/bookings', [HotelController::class, 'myBookings']);
    Route::post('/api/bookings', [HotelController::class, 'createBooking']);
    Route::get('/api/invoices', [HotelController::class, 'myInvoices']);
    Route::post('/api/payments', [HotelController::class, 'createPayment']);
    Route::post('/api/cancel-requests', [HotelController::class, 'requestCancel']);
});

/* ── Hotel admin API ── */
Route::middleware(['auth'])->prefix('api/admin')->group(function () {
    Route::get('/bookings', [HotelController::class, 'adminBookings']);
    Route::patch('/bookings/{id}', [HotelController::class, 'adminUpdateBooking']);
    Route::get('/cancel-requests', [HotelController::class, 'adminCancelRequests']);
    Route::patch('/cancel-requests/{cancelRequest}', [HotelController::class, 'adminHandleCancelRequest']);
    Route::get('/stats', [HotelController::class, 'adminStats']);
    Route::post('/upload-image', [HotelController::class, 'uploadRoomImage']);
    Route::post('/rooms', [HotelController::class, 'adminCreateRoom']);
    Route::put('/rooms/{room}', [HotelController::class, 'adminUpdateRoom']);
    Route::delete('/rooms/{room}', [HotelController::class, 'adminDeleteRoom']);
});

require __DIR__.'/settings.php';
