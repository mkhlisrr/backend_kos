<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Kos extends Model
{
    use HasFactory;

    protected $table = 'kos';

    protected $fillable = [
        'name', 'slug', 'description', 'type',
        'address', 'rt_rw', 'village', 'district', 'city', 'province', 'postal_code',
        'maps_url', 'thumbnail', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($kos) {
            if (empty($kos->slug)) {
                $kos->slug = Str::slug($kos->name) . '-' . Str::random(5);
            }
        });
    }

    public function images()
    {
        return $this->hasMany(KosImage::class);
    }

    public function facilities()
    {
        return $this->hasMany(KosFacility::class);
    }

    public function rules()
    {
        return $this->hasMany(KosRule::class);
    }

    public function bankAccounts()
    {
        return $this->hasMany(BankAccount::class);
    }

    public function rooms()
    {
        return $this->hasMany(Room::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function getThumbnailUrlAttribute(): string
    {
        if (!$this->thumbnail) return 'https://images.unsplash.com/photo-1518780664697-55e3ad937233?w=800&q=80';
        if (str_starts_with($this->thumbnail, 'http')) return $this->thumbnail;
        return asset('storage/' . $this->thumbnail);
    }

    public function getAverageRatingAttribute(): float
    {
        return $this->reviews()->avg('rating') ?? 0;
    }
}
