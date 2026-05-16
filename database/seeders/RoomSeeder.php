<?php

namespace Database\Seeders;

use App\Models\Kos;
use App\Models\Room;
use App\Models\RoomFacility;
use App\Models\RoomImage;
use Illuminate\Database\Seeder;

class RoomSeeder extends Seeder
{
    public function run(): void
    {
        $roomTypes = [
            [
                'name'            => 'Kamar Standar',
                'type'            => 'standar',
                'description'     => 'Kamar standar nyaman dengan fasilitas lengkap, cocok untuk mahasiswa.',
                'size_sqm'        => 9.00,
                'capacity'        => 1,
                'price_per_month' => 800000,
                'deposit'         => 800000,
                'min_stay_months' => 1,
                'stock'           => 4,
                'is_available'    => true,
            ],
            [
                'name'            => 'Kamar Deluxe',
                'type'            => 'deluxe',
                'description'     => 'Kamar deluxe lebih luas dengan AC dan kamar mandi dalam.',
                'size_sqm'        => 12.00,
                'capacity'        => 1,
                'price_per_month' => 1200000,
                'deposit'         => 1200000,
                'min_stay_months' => 3,
                'stock'           => 2,
                'is_available'    => true,
            ],
            [
                'name'            => 'Kamar VIP',
                'type'            => 'vip',
                'description'     => 'Kamar VIP premium dengan fasilitas lengkap, balkon, dan pemandangan indah.',
                'size_sqm'        => 16.00,
                'capacity'        => 1,
                'price_per_month' => 1800000,
                'deposit'         => 1800000,
                'min_stay_months' => 6,
                'stock'           => 1,
                'is_available'    => true,
            ],
        ];

        $facilities = ['Kasur', 'Lemari', 'Meja Belajar', 'AC', 'WiFi'];
        $kos = Kos::all();

        foreach ($kos as $k) {
            foreach ($roomTypes as $idx => $roomData) {
                $roomData['kos_id']    = $k->id;
                $roomData['slug']      = \Illuminate\Support\Str::slug($roomData['name']) . '-' . $k->id . '-' . ($idx + 1);
                $roomData['thumbnail'] = "https://picsum.photos/seed/room{$k->id}{$idx}/800/600";

                $exists = Room::where('slug', $roomData['slug'])->exists();
                $room   = Room::firstOrCreate(['slug' => $roomData['slug']], $roomData);

                // Hanya tambahkan relasi jika room baru dibuat
                if (!$exists) {
                    foreach ($facilities as $f) {
                        RoomFacility::create(['room_id' => $room->id, 'facility_name' => $f]);
                    }

                    for ($i = 1; $i <= 2; $i++) {
                        RoomImage::create([
                            'room_id'    => $room->id,
                            'image_path' => "https://picsum.photos/seed/roomimg{$room->id}{$i}/800/600",
                        ]);
                    }
                }
            }
        }
    }
}
