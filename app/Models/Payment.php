<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'booking_id', 'bank_account_id', 'transfer_proof', 'sender_name',
        'transfer_date', 'transfer_amount', 'status',
        'rejection_reason', 'verified_by', 'verified_at',
    ];

    protected $casts = [
        'transfer_date' => 'date',
        'verified_at' => 'datetime',
        'transfer_amount' => 'integer',
    ];

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function bankAccount()
    {
        return $this->belongsTo(BankAccount::class);
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function getTransferProofUrlAttribute(): ?string
    {
        if (!$this->transfer_proof) return null;
        if (str_starts_with($this->transfer_proof, 'http')) return $this->transfer_proof;
        return asset('storage/' . $this->transfer_proof);
    }
}
