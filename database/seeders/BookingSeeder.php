<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\BankAccount;
use App\Models\Kos;
use App\Models\Payment;
use App\Models\Room;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class BookingSeeder extends Seeder
{
    public function run(): void
    {
        // Skip jika booking sudah ada (hindari duplikat booking_code)
        if (Booking::count() > 0) {
            $this->command->info('BookingSeeder: data sudah ada, dilewati.');
            return;
        }

        $users   = User::where('role', 'user')->get();
        $rooms   = Room::with('kos')->get();
        $admin   = User::where('role', 'admin')->first();

        $statuses = [
            'waiting_payment', 'waiting_payment', 'waiting_payment',
            'payment_uploaded', 'payment_uploaded', 'payment_uploaded',
            'payment_rejected', 'payment_rejected',
            'active', 'active', 'active', 'active', 'active',
            'completed', 'completed', 'completed', 'completed',
            'cancelled', 'cancelled', 'cancelled',
        ];

        foreach ($statuses as $idx => $status) {
            $user      = $users[$idx % $users->count()];
            $room      = $rooms[$idx % $rooms->count()];
            $duration  = [1, 3, 6][array_rand([0, 1, 2])];
            $startDate = Carbon::now()->subMonths(rand(1, 6))->addDays(rand(0, 30));
            $endDate   = $startDate->copy()->addMonths($duration);
            $total     = $room->price_per_month * $duration;

            $booking = Booking::create([
                'booking_code'    => 'KOS-' . now()->format('Ymd') . '-' . strtoupper(substr(md5($idx), 0, 4)),
                'user_id'         => $user->id,
                'room_id'         => $room->id,
                'kos_id'          => $room->kos_id,
                'start_date'      => $startDate->toDateString(),
                'end_date'        => $endDate->toDateString(),
                'duration_months' => $duration,
                'price_per_month' => $room->price_per_month,
                'total_price'     => $total,
                'status'          => $status,
                'notes'           => $idx % 3 === 0 ? 'Mohon info kunci kamar sebelum masuk.' : null,
                'cancelled_at'    => $status === 'cancelled' ? now() : null,
                'created_at'      => Carbon::now()->subDays(rand(1, 90)),
            ]);

            $bankAccount = BankAccount::where('kos_id', $room->kos_id)->first();

            if (in_array($status, ['payment_uploaded', 'payment_rejected', 'active', 'completed'])) {
                Payment::create([
                    'booking_id'      => $booking->id,
                    'bank_account_id' => $bankAccount?->id,
                    'sender_name'     => $user->name,
                    'transfer_date'   => Carbon::now()->subDays(rand(1, 10))->toDateString(),
                    'transfer_amount' => $total,
                    'transfer_proof'  => 'https://picsum.photos/seed/proof' . $idx . '/400/600',
                    'status'          => match($status) {
                        'payment_uploaded' => 'pending',
                        'payment_rejected' => 'rejected',
                        'active', 'completed' => 'approved',
                        default => 'pending',
                    },
                    'rejection_reason' => $status === 'payment_rejected' ? 'Jumlah transfer tidak sesuai atau foto tidak jelas.' : null,
                    'verified_by'     => in_array($status, ['active', 'completed']) ? $admin?->id : null,
                    'verified_at'     => in_array($status, ['active', 'completed']) ? now() : null,
                ]);
            }
        }
    }
}
