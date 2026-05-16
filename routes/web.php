<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;

Route::get('/', function () {
    return view('welcome');
});

// Rute untuk menjalankan perintah Artisan di hosting
Route::get('/setup-hosting', function () {
    $output = "";

    try {
        // 1. Run migrations FIRST
        Artisan::call('migrate', ['--force' => true]);
        $output .= "✅ Migrate: " . Artisan::output() . "<br>";
    } catch (\Exception $e) {
        $output .= "❌ Migrate Gagal: " . $e->getMessage() . "<br>";
    }

    try {
        // 2. Clear all cache AFTER migrations
        Artisan::call('config:clear');
        Artisan::call('cache:clear');
        Artisan::call('route:clear');
        Artisan::call('view:clear');
        $output .= "✅ Cache Cleared<br>";
    } catch (\Exception $e) {
        $output .= "❌ Clear Cache Gagal: " . $e->getMessage() . "<br>";
    }

    try {
        // 3. Storage link - pakai symlink() PHP native (tidak butuh exec())
        $target = storage_path('app/public');
        $link   = public_path('storage');

        if (is_link($link)) {
            $output .= "✅ Storage link sudah ada<br>";
        } else {
            if (symlink($target, $link)) {
                $output .= "✅ Storage link berhasil dibuat<br>";
            } else {
                $output .= "❌ Storage link gagal - buat manual di cPanel: Symlink dari 'public_html/backend/public/storage' ke 'public_html/backend/storage/app/public'<br>";
            }
        }
    } catch (\Exception $e) {
        $output .= "❌ Storage link error: " . $e->getMessage() . "<br>";
    }

    return "Setup Selesai!<br><br>Detail:<br>" . $output;
});
