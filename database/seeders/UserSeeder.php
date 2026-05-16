<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(['email' => 'admin@koskita.com'], [
            'name'              => 'Admin KosKita',
            'password'          => Hash::make('password'),
            'phone'             => '081234567890',
            'occupation'        => 'lainnya',
            'gender'            => 'laki-laki',
            'role'              => 'admin',
            'email_verified_at' => now(),
        ]);

        // Update admin jika sudah ada tapi belum verified
        User::where('email', 'admin@koskita.com')
            ->whereNull('email_verified_at')
            ->update(['email_verified_at' => now()]);

        $users = [
            ['name' => 'Budi Santoso',    'email' => 'budi@example.com',    'phone' => '081234567891', 'occupation' => 'mahasiswa',  'gender' => 'laki-laki'],
            ['name' => 'Siti Rahayu',     'email' => 'siti@example.com',    'phone' => '081234567892', 'occupation' => 'karyawan',   'gender' => 'perempuan'],
            ['name' => 'Ahmad Fauzi',     'email' => 'ahmad@example.com',   'phone' => '081234567893', 'occupation' => 'mahasiswa',  'gender' => 'laki-laki'],
            ['name' => 'Dewi Permata',    'email' => 'dewi@example.com',    'phone' => '081234567894', 'occupation' => 'karyawan',   'gender' => 'perempuan'],
            ['name' => 'Rizky Pratama',   'email' => 'rizky@example.com',   'phone' => '081234567895', 'occupation' => 'wiraswasta', 'gender' => 'laki-laki'],
            ['name' => 'Nur Aini',        'email' => 'nuraini@example.com', 'phone' => '081234567896', 'occupation' => 'mahasiswa',  'gender' => 'perempuan'],
            ['name' => 'Eko Wijaya',      'email' => 'eko@example.com',     'phone' => '081234567897', 'occupation' => 'karyawan',   'gender' => 'laki-laki'],
            ['name' => 'Rina Kusuma',     'email' => 'rina@example.com',    'phone' => '081234567898', 'occupation' => 'mahasiswa',  'gender' => 'perempuan'],
            ['name' => 'Hendra Gunawan',  'email' => 'hendra@example.com',  'phone' => '081234567899', 'occupation' => 'wiraswasta', 'gender' => 'laki-laki'],
            ['name' => 'Fitri Handayani', 'email' => 'fitri@example.com',   'phone' => '081234567800', 'occupation' => 'karyawan',   'gender' => 'perempuan'],
        ];

        foreach ($users as $u) {
            User::firstOrCreate(
                ['email' => $u['email']],
                array_merge($u, [
                    'password'          => Hash::make('password'),
                    'role'              => 'user',
                    'email_verified_at' => now(),
                ])
            );
            // Update jika sudah ada tapi belum verified
            User::where('email', $u['email'])
                ->whereNull('email_verified_at')
                ->update(['email_verified_at' => now()]);
        }
    }
}
