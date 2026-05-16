<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use App\Mail\PaymentUploadedMail;
use App\Mail\PaymentConfirmedMail;
use App\Mail\PaymentRejectedMail;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class PaymentService
{
    public function uploadProof(Booking $booking, array $data, UploadedFile $file): Payment
    {
        if (!in_array($booking->status, ['waiting_payment', 'payment_rejected'])) {
            throw new \Exception('Status sewaan tidak memungkinkan upload bukti pembayaran.');
        }

        $path = $file->store('transfer-proofs/' . $booking->booking_code, 'public');

        $payment = Payment::updateOrCreate(
            ['booking_id' => $booking->id],
            [
                'bank_account_id' => $data['bank_account_id'],
                'transfer_proof'  => $path,
                'sender_name'     => $data['sender_name'],
                'transfer_date'   => $data['transfer_date'],
                'transfer_amount' => $data['transfer_amount'],
                'status'          => 'pending',
                'rejection_reason' => null,
            ]
        );

        $booking->update(['status' => 'payment_uploaded']);

        try {
            $admins = \App\Models\User::where('role', 'admin')->get();
            foreach ($admins as $admin) {
                Mail::to($admin->email)->queue(new PaymentUploadedMail($booking->load('user')));
            }
        } catch (\Exception $e) {
            \Log::warning('Failed to queue payment uploaded email: ' . $e->getMessage());
        }

        return $payment;
    }

    public function confirmPayment(Booking $booking, User $admin): void
    {
        if ($booking->status !== 'payment_uploaded') {
            throw new \Exception('Status sewaan tidak memungkinkan konfirmasi pembayaran.');
        }

        $booking->payment()->update([
            'status'      => 'approved',
            'verified_by' => $admin->id,
            'verified_at' => now(),
        ]);

        $booking->update(['status' => 'active']);

        try {
            Mail::to($booking->user->email)->queue(new PaymentConfirmedMail($booking->load('room.kos')));
        } catch (\Exception $e) {
            \Log::warning('Failed to queue payment confirmed email: ' . $e->getMessage());
        }
    }

    public function rejectPayment(Booking $booking, User $admin, string $reason): void
    {
        if ($booking->status !== 'payment_uploaded') {
            throw new \Exception('Status sewaan tidak memungkinkan penolakan pembayaran.');
        }

        $booking->payment()->update([
            'status'           => 'rejected',
            'rejection_reason' => $reason,
            'verified_by'      => $admin->id,
            'verified_at'      => now(),
        ]);

        $booking->update(['status' => 'payment_rejected']);

        try {
            Mail::to($booking->user->email)->queue(new PaymentRejectedMail($booking->load('room.kos'), $reason));
        } catch (\Exception $e) {
            \Log::warning('Failed to queue payment rejected email: ' . $e->getMessage());
        }
    }
}
