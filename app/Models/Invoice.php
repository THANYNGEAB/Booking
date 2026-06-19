<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id', 'booking_id', 'client_name', 'room_name',
        'checkin_date', 'checkout_date', 'checkin_time', 'checkout_time',
        'nights', 'price_per_night', 'amount', 'status', 'issued_at',
    ];

    protected function casts(): array
    {
        return [
            'price_per_night' => 'decimal:2',
            'amount' => 'decimal:2',
            'checkin_date' => 'date',
            'checkout_date' => 'date',
            'issued_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }
}
