<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KosRule extends Model
{
    protected $fillable = ['kos_id', 'rule_text'];

    public function kos()
    {
        return $this->belongsTo(Kos::class);
    }
}
