<?php

namespace Database\Seeders;

use App\Models\Kos;
use App\Models\KosFacility;
use App\Models\KosRule;
use App\Models\KosImage;
use Illuminate\Database\Seeder;

class KosSeeder extends Seeder
{
    public function run(): void
    {
        $kosData = [
            [
                'name'        => 'Kos Putri Melati',
                'slug'        => 'kos-putri-melati-bandung',
                'description' => 'Kos putri nyaman di pusat Bandung, dekat kampus dan pusat perbelanjaan. Lingkungan aman, bersih, dan tenang. Cocok untuk mahasiswi dan karyawati.',
                'type'        => 'putri',
                'address'     => 'Jl. Melati No. 12',
                'rt_rw'       => '003/004',
                'village'     => 'Dago',
                'district'    => 'Coblong',
                'city'        => 'Bandung',
                'province'    => 'Jawa Barat',
                'postal_code' => '40135',
                'maps_url'    => 'https://maps.google.com/?q=Bandung',
                'thumbnail'   => 'https://picsum.photos/seed/kos1/800/600',
                'is_active'   => true,
            ],
            [
                'name'        => 'Kos Putra Semangat',
                'slug'        => 'kos-putra-semangat-yogyakarta',
                'description' => 'Kos putra strategis di Yogyakarta, dekat UGM dan UNY. Suasana belajar kondusif, fasilitas lengkap, harga terjangkau.',
                'type'        => 'putra',
                'address'     => 'Jl. Kaliurang Km. 5',
                'rt_rw'       => '001/002',
                'village'     => 'Caturtunggal',
                'district'    => 'Depok',
                'city'        => 'Yogyakarta',
                'province'    => 'DI Yogyakarta',
                'postal_code' => '55281',
                'maps_url'    => 'https://maps.google.com/?q=Yogyakarta',
                'thumbnail'   => 'https://picsum.photos/seed/kos2/800/600',
                'is_active'   => true,
            ],
            [
                'name'        => 'Kos Campur Green House',
                'slug'        => 'kos-campur-green-house-jakarta',
                'description' => 'Kos campur modern di Jakarta Selatan. Dekat MRT, mall, dan pusat bisnis. Desain modern dengan konsep green living.',
                'type'        => 'campur',
                'address'     => 'Jl. Fatmawati No. 88',
                'rt_rw'       => '005/003',
                'village'     => 'Cilandak Barat',
                'district'    => 'Cilandak',
                'city'        => 'Jakarta Selatan',
                'province'    => 'DKI Jakarta',
                'postal_code' => '12430',
                'maps_url'    => 'https://maps.google.com/?q=Jakarta+Selatan',
                'thumbnail'   => 'https://picsum.photos/seed/kos3/800/600',
                'is_active'   => true,
            ],
            [
                'name'        => 'Kos Putri An-Nisa',
                'slug'        => 'kos-putri-an-nisa-malang',
                'description' => 'Kos putri Islami di Malang, dekat Universitas Brawijaya dan UIN Malang. Lingkungan religius, aman, dan nyaman untuk mahasiswi.',
                'type'        => 'putri',
                'address'     => 'Jl. Soekarno Hatta No. 25',
                'rt_rw'       => '002/001',
                'village'     => 'Lowokwaru',
                'district'    => 'Lowokwaru',
                'city'        => 'Malang',
                'province'    => 'Jawa Timur',
                'postal_code' => '65141',
                'maps_url'    => 'https://maps.google.com/?q=Malang',
                'thumbnail'   => 'https://picsum.photos/seed/kos4/800/600',
                'is_active'   => true,
            ],
            [
                'name'        => 'Kos Putra Maju',
                'slug'        => 'kos-putra-maju-surabaya',
                'description' => 'Kos putra di Surabaya, dekat ITS dan UNAIR. Fasilitas modern, keamanan 24 jam, cocok untuk mahasiswa dan profesional muda.',
                'type'        => 'putra',
                'address'     => 'Jl. Keputih No. 15',
                'rt_rw'       => '004/002',
                'village'     => 'Keputih',
                'district'    => 'Sukolilo',
                'city'        => 'Surabaya',
                'province'    => 'Jawa Timur',
                'postal_code' => '60111',
                'maps_url'    => 'https://maps.google.com/?q=Surabaya',
                'thumbnail'   => 'https://picsum.photos/seed/kos5/800/600',
                'is_active'   => true,
            ],
        ];

        $facilities = ['WiFi', 'Dapur Bersama', 'Parkir Motor', 'Kamar Mandi Bersama', 'Ruang Tamu', 'Laundry'];
        $rules = [
            'Tidak boleh membawa pasangan ke dalam kamar',
            'Jam malam pukul 22:00 WIB',
            'Tidak boleh membawa hewan peliharaan',
            'Tamu hanya diperbolehkan sampai pukul 21:00 WIB',
        ];

        foreach ($kosData as $k) {
            $exists = Kos::where('slug', $k['slug'])->exists();
            $kos    = Kos::firstOrCreate(['slug' => $k['slug']], $k);

            // Hanya tambahkan relasi jika kos baru dibuat (belum ada sebelumnya)
            if (!$exists) {
                foreach ($facilities as $f) {
                    KosFacility::create(['kos_id' => $kos->id, 'facility_name' => $f]);
                }

                foreach ($rules as $r) {
                    KosRule::create(['kos_id' => $kos->id, 'rule_text' => $r]);
                }

                for ($i = 1; $i <= 3; $i++) {
                    KosImage::create([
                        'kos_id'     => $kos->id,
                        'image_path' => "https://picsum.photos/seed/kosimg{$kos->id}{$i}/800/600",
                        'is_primary' => $i === 1,
                    ]);
                }
            }
        }
    }
}
