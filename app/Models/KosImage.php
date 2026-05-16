<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KosImage extends Model
{
    protected $fillable = ['kos_id', 'image_path', 'is_primary'];

    protected $casts = ['is_primary' => 'boolean'];

    public function kos()
    {
        return $this->belongsTo(Kos::class);
    }

    public function getImageUrlAttribute(): string
    {
        if (str_starts_with($this->image_path, 'http')) return $this->image_path;
        return asset('storage/' . $this->image_path);
    }
}
