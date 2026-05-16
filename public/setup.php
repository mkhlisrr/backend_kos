<?php
// Script setup mandiri - tidak butuh Laravel boot
// Upload ke: public_html/backend/public/setup.php
// Akses: https://koskita.online/backend/public/setup.php
// HAPUS FILE INI SETELAH SELESAI!

define('LARAVEL_START', microtime(true));

echo "<!DOCTYPE html><html><head><meta charset='utf-8'>
<title>KosKita Setup</title>
<style>
  body { font-family: monospace; background: #1a1a2e; color: #eee; padding: 20px; }
  h2 { color: #00d4ff; }
  .ok  { color: #00ff88; }
  .err { color: #ff4444; }
  .box { background: #16213e; padding: 15px; border-radius: 8px; margin: 10px 0; }
</style></head><body>";

echo "<h2>⚙️ KosKita Setup Hosting</h2>";

// ============================================================
// STEP 1: Load environment variables dari .env
// ============================================================
$envFile = __DIR__ . '/../.env';
$env = [];
if (file_exists($envFile)) {
    foreach (file($envFile) as $line) {
        $line = trim($line);
        if (!$line || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
        [$key, $val] = explode('=', $line, 2);
        $env[trim($key)] = trim($val, " \t\n\r\0\x0B\"'");
    }
    echo "<div class='box'><span class='ok'>✅ .env terbaca</span></div>";
} else {
    echo "<div class='box'><span class='err'>❌ File .env tidak ditemukan!</span></div>";
    exit;
}

// ============================================================
// STEP 2: Koneksi Database langsung via PDO
// ============================================================
$dbHost = $env['DB_HOST'] ?? '127.0.0.1';
$dbPort = $env['DB_PORT'] ?? '3306';
$dbName = $env['DB_DATABASE'] ?? '';
$dbUser = $env['DB_USERNAME'] ?? '';
$dbPass = $env['DB_PASSWORD'] ?? '';

try {
    $pdo = new PDO("mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    echo "<div class='box'><span class='ok'>✅ Koneksi database berhasil</span></div>";
} catch (Exception $e) {
    echo "<div class='box'><span class='err'>❌ Koneksi database gagal: " . $e->getMessage() . "</span></div>";
    exit;
}

// ============================================================
// STEP 3: Bootstrap Laravel (untuk jalankan Migration)
// ============================================================
echo "<div class='box'>";
echo "<b>🚀 Menjalankan Migrasi...</b><br><br>";

try {
    require __DIR__ . '/../vendor/autoload.php';

    $app = require_once __DIR__ . '/../bootstrap/app.php';
    $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

    // Jalankan migrate
    \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
    $migrateOutput = \Illuminate\Support\Facades\Artisan::output();
    echo "<span class='ok'>✅ Migrate selesai:</span><br>";
    echo nl2br(htmlspecialchars($migrateOutput));

    // Jalankan db:seed
    \Illuminate\Support\Facades\Artisan::call('db:seed', ['--force' => true]);
    $seedOutput = \Illuminate\Support\Facades\Artisan::output();
    echo "<span class='ok'>✅ Seeder selesai:</span><br>";
    echo nl2br(htmlspecialchars($seedOutput));

    // Pastikan admin sudah terverifikasi
    \App\Models\User::where('email', 'admin@koskita.com')
        ->whereNull('email_verified_at')
        ->update(['email_verified_at' => now()]);
    echo "<span class='ok'>✅ Admin email diverifikasi</span><br>";

    // Fix gambar picsum.photos/placehold.co menjadi gambar Unsplash asli yang estetik dan anti-error
    \Illuminate\Support\Facades\DB::statement("UPDATE kos SET thumbnail = 'https://images.unsplash.com/photo-1518780664697-55e3ad937233?w=800&q=80' WHERE thumbnail LIKE '%picsum.photos%' OR thumbnail LIKE '%dummyimage.com%' OR thumbnail LIKE '%placehold.co%'");
    \Illuminate\Support\Facades\DB::statement("UPDATE rooms SET thumbnail = 'https://images.unsplash.com/photo-1522771731535-64500ea1e45e?w=800&q=80' WHERE thumbnail LIKE '%picsum.photos%' OR thumbnail LIKE '%dummyimage.com%' OR thumbnail LIKE '%placehold.co%'");
    \Illuminate\Support\Facades\DB::statement("UPDATE kos_images SET image_path = 'https://images.unsplash.com/photo-1564013799919-ab600027ffc6?w=800&q=80' WHERE image_path LIKE '%picsum.photos%' OR image_path LIKE '%dummyimage.com%' OR image_path LIKE '%placehold.co%'");
    \Illuminate\Support\Facades\DB::statement("UPDATE room_images SET image_path = 'https://images.unsplash.com/photo-1505691938895-1758d7bef511?w=800&q=80' WHERE image_path LIKE '%picsum.photos%' OR image_path LIKE '%dummyimage.com%' OR image_path LIKE '%placehold.co%'");
    \Illuminate\Support\Facades\DB::statement("UPDATE payments SET transfer_proof = 'https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?w=400&q=80' WHERE transfer_proof LIKE '%picsum.photos%' OR transfer_proof LIKE '%dummyimage.com%' OR transfer_proof LIKE '%placehold.co%'");

    
    // Beri avatar otomatis (UI-Avatars) untuk user yang belum punya foto profil
    \Illuminate\Support\Facades\DB::statement("UPDATE users SET avatar = CONCAT('https://ui-avatars.com/api/?name=', REPLACE(name, ' ', '+'), '&background=059669&color=fff') WHERE avatar IS NULL OR avatar = ''");
    
    echo "<span class='ok'>✅ Link gambar dummy & avatar diperbaiki</span><br>";

} catch (\Throwable $e) {
    echo "<span class='err'>❌ Error saat bootstrap/migrate: " . htmlspecialchars($e->getMessage()) . "</span><br>";
    echo "<small>Di: " . $e->getFile() . " baris " . $e->getLine() . "</small><br>";
}

// Jalankan cache:clear secara terpisah
try {
    \Illuminate\Support\Facades\Artisan::call('config:clear');
    \Illuminate\Support\Facades\Artisan::call('route:clear');
    \Illuminate\Support\Facades\Artisan::call('view:clear');
    echo "<span class='ok'>✅ Cache cleared</span><br>";
} catch (\Throwable $e) {
    echo "<span class='err'>⚠️ Clear cache gagal (tidak masalah): " . $e->getMessage() . "</span><br>";
}

echo "</div>";

// ============================================================
// STEP 4: Buat Storage Link dengan PHP native symlink()
// ============================================================
echo "<div class='box'>";
echo "<b>🔗 Menyiapkan Folder Storage...</b><br><br>";

$publicStorage = __DIR__ . '/storage';

// Subfolder yang dibutuhkan aplikasi
$subfolders = [
    '',                  // root storage
    '/kos',
    '/kos/thumbnails',
    '/kos/gallery',
    '/rooms',
    '/rooms/thumbnails',
    '/rooms/gallery',
    '/room-units',
    '/avatars',
    '/transfer-proofs',
];

$allCreated = true;
foreach ($subfolders as $sub) {
    $dir = $publicStorage . $sub;
    if (!is_dir($dir)) {
        if (mkdir($dir, 0755, true)) {
            echo "<span class='ok'>✅ Dibuat: public/storage{$sub}</span><br>";
        } else {
            echo "<span class='err'>❌ Gagal buat: public/storage{$sub}</span><br>";
            $allCreated = false;
        }
    } else {
        echo "<span style='color:#aaa'>⏭️ Sudah ada: public/storage{$sub}</span><br>";
    }
}

// ============================================================
// MIGRASI FILE LAMA (Jika ada file di storage/app/public)
// ============================================================
$oldStorage = __DIR__ . '/../storage/app/public';
if (is_dir($oldStorage)) {
    echo "<b>📦 Migrasi File Lama...</b><br>";
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($oldStorage, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );

    $copiedCount = 0;
    foreach ($iterator as $item) {
        $subPath = $iterator->getSubPathName();
        $targetPath = $publicStorage . '/' . $subPath;

        if ($item->isDir()) {
            if (!is_dir($targetPath)) mkdir($targetPath, 0755, true);
        } else {
            if (!file_exists($targetPath)) {
                copy($item->getPathname(), $targetPath);
                $copiedCount++;
            }
        }
    }
    echo "<span class='ok'>✅ Berhasil memigrasi $copiedCount file lama ke public/storage</span><br>";
}

if ($allCreated) {
    echo "<br><span class='ok'><b>✅ Folder storage siap! File upload akan disimpan di public/storage/</b></span><br>";
}

// DIAGNOSTIK URL
echo "<br><b>🔍 Diagnostik URL:</b><br>";
$admin = \App\Models\User::where('role', 'admin')->first();
echo "Admin Avatar URL: " . ($admin ? $admin->avatar_url : 'Tidak ada admin') . "<br>";
$kos1 = \App\Models\Kos::first();
echo "Kos 1 Thumbnail URL: " . ($kos1 ? $kos1->thumbnail_url : 'Tidak ada kos') . "<br>";

echo "</div>";

// ============================================================
// SELESAI
// ============================================================
echo "<div class='box' style='border: 2px solid #00d4ff;'>
  <span class='ok'><b>🎉 Setup Selesai!</b></span><br><br>
  <span style='color:#ffd700'>⚠️ PENTING: Hapus file <b>setup.php</b> dan <b>cek.php</b> dan <b>log.php</b> dari hosting setelah ini!</span>
</div>";

echo "</body></html>";
