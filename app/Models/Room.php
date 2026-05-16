<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Room extends Model
{
    use HasFactory;

    protected $fillable = [
        'kos_id', 'name', 'slug', 'type', 'description',
        'size_sqm', 'capacity', 'price_per_month', 'deposit',
        'min_stay_months', 'stock', 'thumbnail', 'is_available',
    ];

    protected $casts = [
        'is_available' => 'boolean',
        'size_sqm' => 'float',
        'price_per_month' => 'integer',
        'deposit' => 'integer',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($room) {
            if (empty($room->slug)) {
                $room->slug = Str::slug($room->name) . '-' . Str::random(5);
            }
        });
    }

    public function kos()
    {
        return $this->belongsTo(Kos::class);
    }

    public function images()
    {
        return $this->hasMany(RoomImage::class);
    }

    public function facilities()
    {
        return $this->hasMany(RoomFacility::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function units()
    {
        return $this->hasMany(RoomUnit::class);
    }

    public function getThumbnailUrlAttribute(): string
    {
        if (!$this->thumbnail) return 'https://images.unsplash.com/photo-1522771731535-64500ea1e45e?w=800&q=80';
        if (str_starts_with($this->thumbnail, 'http')) return $this->thumbnail;
        return asset('storage/' . $this->thumbnail);
    }
}
