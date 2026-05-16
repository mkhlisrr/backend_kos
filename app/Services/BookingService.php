<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use App\Mail\BookingCreatedMail;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class BookingService
{
    public function generateBookingCode(): string
    {
        do {
            $code = 'KOS-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4));
        } while (Booking::where('booking_code', $code)->exists());

        return $code;
    }

    public function checkRoomAvailability(int $roomId, string $startDate, int $durationMonths, ?int $roomUnitId = null): bool
    {
        $start = Carbon::parse($startDate);
        $end   = $start->copy()->addMonths($durationMonths);

        // Jika room_unit_id diberikan, cek ketersediaan unit spesifik
        if ($roomUnitId) {
            $overlappingUnitBooking = Booking::where('room_unit_id', $roomUnitId)
                ->whereIn('status', ['active', 'payment_uploaded', 'payment_rejected'])
                ->where(function ($q) use ($start, $end) {
                    $q->where('start_date', '<', $end)
                      ->where('end_date', '>', $start);
                })
                ->exists();

            if ($overlappingUnitBooking) return false;
            
            // Cek status unit apakah available
            $unit = \App\Models\RoomUnit::find($roomUnitId);
            if (!$unit || $unit->status !== 'available') return false;

            return true;
        }

        // Fallback ke pengecekan berdasarkan stock jika tidak ada room_unit_id
        $overlappingBookingsCount = Booking::where('room_id', $roomId)
            ->whereIn('status', ['active', 'payment_uploaded', 'payment_rejected'])
            ->where(function ($q) use ($start, $end) {
                $q->where('start_date', '<', $end)
                  ->where('end_date', '>', $start);
            })
            ->count();

        $room = Room::find($roomId);
        if (!$room || !$room->is_available || $room->stock <= 0) return false;

        if ($overlappingBookingsCount >= $room->stock) return false;

        return true;
    }

    public function createBooking(User $user, array $data): Booking
    {
        $room = Room::with('kos')->findOrFail($data['room_id']);

        // Validasi gender vs tipe kos
        $kosType = $room->kos?->type; // 'putra', 'putri', 'campur'
        $userGender = $user->gender;  // 'laki-laki', 'perempuan', null

        if ($userGender && $kosType !== 'campur') {
            if ($kosType === 'putra' && $userGender === 'perempuan') {
                throw new \Exception('Kos putra hanya bisa dipesan oleh penyewa laki-laki.');
            }
            if ($kosType === 'putri' && $userGender === 'laki-laki') {
                throw new \Exception('Kos putri hanya bisa dipesan oleh penyewa perempuan.');
            }
        }

        // Validasi room_unit_id: harus milik room yang sama
        if (!empty($data['room_unit_id'])) {
            $unit = \App\Models\RoomUnit::find($data['room_unit_id']);
            if (!$unit || (int)$unit->room_id !== (int)$room->id) {
                throw new \Exception('Unit kamar tidak valid atau bukan bagian dari tipe kamar ini.');
            }
            if ($unit->status !== 'available') {
                throw new \Exception('Unit kamar ini sedang tidak tersedia (maintenance/terisi).');
            }
        }

        if (!$this->checkRoomAvailability($room->id, $data['start_date'], $data['duration_months'], $data['room_unit_id'] ?? null)) {
            throw new \Exception('Kamar atau unit tidak tersedia untuk tanggal yang dipilih.');
        }

        $startDate = Carbon::parse($data['start_date']);
        $endDate   = $startDate->copy()->addMonths($data['duration_months']);
        $total     = $room->price_per_month * $data['duration_months'];

        $booking = Booking::create([
            'booking_code'    => $this->generateBookingCode(),
            'user_id'         => $user->id,
            'room_id'         => $room->id,
            'room_unit_id'    => $data['room_unit_id'] ?? null,
            'kos_id'          => $room->kos_id,
            'start_date'      => $startDate->toDateString(),
            'end_date'        => $endDate->toDateString(),
            'duration_months' => $data['duration_months'],
            'price_per_month' => $room->price_per_month,
            'total_price'     => $total,
            'notes'           => $data['notes'] ?? null,
            'status'          => 'waiting_payment',
        ]);

        if (!empty($data['room_unit_id'])) {
            \App\Models\RoomUnit::where('id', $data['room_unit_id'])->update(['status' => 'occupied']);
        }

        try {
            Mail::to($user->email)->queue(new BookingCreatedMail($booking->load(['room.kos', 'kos.bankAccounts'])));
        } catch (\Exception $e) {
            \Log::warning('Failed to queue booking email: ' . $e->getMessage());
        }

        return $booking->load(['room.kos', 'kos.bankAccounts']);
    }

    public function cancelBooking(Booking $booking, User $user): void
    {
        if ($booking->user_id !== $user->id) {
            throw new \Exception('Anda tidak berhak membatalkan sewaan ini.');
        }
        if ($booking->status !== 'waiting_payment') {
            throw new \Exception('Hanya sewaan dengan status menunggu pembayaran yang bisa dibatalkan.');
        }
        if (!$booking->canBeCancelled()) {
            throw new \Exception('Batas waktu pembatalan telah lewat (maksimal 1 jam setelah pemesanan).');
        }

        $booking->update([
            'status'       => 'cancelled',
            'cancelled_at' => now(),
        ]);

        if ($booking->room_unit_id) {
            \App\Models\RoomUnit::where('id', $booking->room_unit_id)->update(['status' => 'available']);
        }
    }
}
