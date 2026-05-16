<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_code', 'user_id', 'room_id', 'room_unit_id', 'kos_id',
        'start_date', 'end_date', 'duration_months',
        'price_per_month', 'total_price', 'status',
        'notes', 'cancelled_at', 'cancellation_reason',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'cancelled_at' => 'datetime',
        'price_per_month' => 'integer',
        'total_price' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function roomUnit()
    {
        return $this->belongsTo(RoomUnit::class, 'room_unit_id');
    }

    public function kos()
    {
        return $this->belongsTo(Kos::class);
    }

    public function payment()
    {
        return $this->hasOne(Payment::class);
    }

    public function review()
    {
        return $this->hasOne(Review::class);
    }

    public function canBeCancelled(): bool
    {
        if ($this->status !== 'waiting_payment') return false;
        return $this->created_at->diffInMinutes(now()) < 60;
    }

    public function getMinutesUntilCancelDeadlineAttribute(): int
    {
        $elapsed = $this->created_at->diffInMinutes(now());
        return max(0, 60 - $elapsed);
    }
}
