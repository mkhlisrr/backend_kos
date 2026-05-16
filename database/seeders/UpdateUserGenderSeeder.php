<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UpdateUserGenderSeeder extends Seeder
{
    /**
     * Isi kolom gender untuk user yang sudah ada di database.
     * Hanya mengupdate user yang gender-nya masih NULL.
     *
     * Mapping berdasarkan email user seeder:
     * - Nama perempuan → 'perempuan'
     * - Nama laki-laki → 'laki-laki'
     *
     * Jalankan: php artisan db:seed --class=UpdateUserGenderSeeder
     */
    public function run(): void
    {
        $genderMap = [
            'admin@koskita.com'  => 'laki-laki',
            'budi@example.com'   => 'laki-laki',
            'siti@example.com'   => 'perempuan',
            'ahmad@example.com'  => 'laki-laki',
            'dewi@example.com'   => 'perempuan',
            'rizky@example.com'  => 'laki-laki',
            'nuraini@example.com'=> 'perempuan',
            'eko@example.com'    => 'laki-laki',
            'rina@example.com'   => 'perempuan',
            'hendra@example.com' => 'laki-laki',
            'fitri@example.com'  => 'perempuan',
        ];

        $updatedCount = 0;
        $skippedCount = 0;

        foreach ($genderMap as $email => $gender) {
            $affected = User::where('email', $email)
                ->whereNull('gender')   // hanya update yang belum punya gender
                ->update(['gender' => $gender]);

            if ($affected > 0) {
                $updatedCount++;
                $this->command->line("  ✓ {$email} → {$gender}");
            } else {
                $skippedCount++;
                $this->command->line("  - {$email} (sudah ada / tidak ditemukan)");
            }
        }

        // Update sisa user yang masih NULL dengan default laki-laki
        // (opsional — hapus bagian ini jika tidak ingin default otomatis)
        $remaining = User::whereNull('gender')->count();
        if ($remaining > 0) {
            $this->command->warn("\n  ⚠ {$remaining} user lain masih tanpa gender (tidak diupdate otomatis).");
            $this->command->warn("  Mereka perlu update manual atau lewat halaman profil mereka.");
        }

        $this->command->info("\n  Selesai: {$updatedCount} diupdate, {$skippedCount} dilewati.");
    }
}
