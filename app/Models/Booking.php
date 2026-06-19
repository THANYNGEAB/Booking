<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    /** @use HasFactory<\Database\Factories\BookingFactory> */
    use HasFactory;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id', 'user_id', 'room_id', 'guest_name', 'guest_email', 'guest_phone',
        'guests_count', 'room_name', 'room_icon', 'checkin_date', 'checkout_date',
        'nights', 'price_per_night', 'amount', 'status', 'decided_by', 'decided_at',
        'admin_note', 'cancel_request_reason', 'cancel_request_status',
        'cancel_refuse_reason', 'refund_amount', 'refund_status', 'note',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'price_per_night' => 'decimal:2',
            'refund_amount' => 'decimal:2',
            'decided_at' => 'datetime',
            'checkin_date' => 'date',
            'checkout_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class, 'booking_id');
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class, 'booking_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'booking_id');
    }
}
