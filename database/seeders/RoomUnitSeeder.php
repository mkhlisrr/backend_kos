<?php

namespace Database\Seeders;

use App\Models\Room;
use App\Models\RoomUnit;
use Illuminate\Database\Seeder;

class RoomUnitSeeder extends Seeder
{
    public function run(): void
    {
        $rooms = Room::all();

        foreach ($rooms as $room) {
            // Hapus unit lama (kalau ada)
            $room->units()->delete();

            // Tentukan jumlah & pola unit berdasarkan stock kamar
            $count = $room->stock;

            for ($i = 1; $i <= $count; $i++) {
                $unitNumber = $this->generateUnitNumber($room->type, $i);
                $floor      = $this->assignFloor($room->type, $i);

                RoomUnit::create([
                    'room_id'     => $room->id,
                    'unit_number' => $unitNumber,
                    'name'        => "Unit $unitNumber",
                    'floor'       => $floor,
                    'status'      => 'available',
                    'notes'       => null,
                ]);
            }

            // Sinkronkan stock = jumlah unit
            $room->update(['stock' => $room->units()->count()]);
        }
    }

    private function generateUnitNumber(string $type, int $index): string
    {
        return match ($type) {
            'standar' => (string)(100 + $index),   // 101, 102, 103...
            'deluxe'  => 'D' . $index,             // D1, D2...
            'vip'     => 'VIP-' . $index,          // VIP-1, VIP-2...
            default   => (string)$index,
        };
    }

    private function assignFloor(string $type, int $index): string
    {
        return match ($type) {
            'standar' => 'Lantai 1',
            'deluxe'  => 'Lantai 2',
            'vip'     => 'Lantai 3',
            default   => 'Lantai 1',
        };
    }
}
