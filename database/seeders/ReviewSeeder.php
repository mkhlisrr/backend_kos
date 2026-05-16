<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Review;
use Illuminate\Database\Seeder;

class ReviewSeeder extends Seeder
{
    public function run(): void
    {
        $comments = [
            'Kos sangat nyaman dan bersih. Pemiliknya ramah dan responsif. Sangat direkomendasikan!',
            'Lokasi strategis, dekat kampus dan angkutan umum. Fasilitas lengkap sesuai harga.',
            'Kamarnya cukup luas dan bersih. WiFi lumayan stabil. Parkir aman. Puas.',
            'Lingkungan tenang dan aman. Cocok untuk belajar. Tetangga juga sopan-sopan.',
            'Harga terjangkau dengan fasilitas yang memadai. Ibu kos baik dan pengertian.',
            'Cukup puas dengan keseluruhan fasilitas. Air panas tersedia 24 jam. Recommended!',
            'Kamar bersih, ventilasi bagus, tidak pengap. AC dingin. Worth the price!',
        ];

        $bookings = Booking::where('status', 'completed')->get();
        foreach ($bookings as $idx => $booking) {
            // Skip jika review untuk booking ini sudah ada
            if (Review::where('booking_id', $booking->id)->exists()) continue;

            Review::create([
                'user_id'    => $booking->user_id,
                'kos_id'     => $booking->kos_id,
                'booking_id' => $booking->id,
                'rating'     => rand(3, 5),
                'comment'    => $comments[$idx % count($comments)],
            ]);
        }
    }
}
