<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KosFacility extends Model
{
    protected $fillable = ['kos_id', 'facility_name', 'icon'];

    public function kos()
    {
        return $this->belongsTo(Kos::class);
    }
}
