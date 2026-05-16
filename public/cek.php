<?php
// File diagnostik - Upload ke public_html/backend/public/cek.php
// Akses lewat browser: https://koskita.online/backend/public/cek.php
// HAPUS FILE INI SETELAH SELESAI DEBUGGING!

echo "<h2>🔍 Diagnostik Server KosKita</h2>";
echo "<pre style='background:#f4f4f4;padding:10px;font-size:13px'>";

// 1. Cek versi PHP
echo "✅ PHP Version: " . phpversion() . "\n";

// 2. Cek ekstensi PHP yang dibutuhkan Laravel
$required_extensions = ['pdo', 'pdo_mysql', 'mbstring', 'openssl', 'tokenizer', 'json', 'xml', 'ctype', 'fileinfo', 'bcmath'];
echo "\n--- Ekstensi PHP ---\n";
foreach ($required_extensions as $ext) {
    $loaded = extension_loaded($ext);
    echo ($loaded ? "✅" : "❌") . " {$ext}\n";
}

// 3. Cek apakah file .env ada
echo "\n--- File Penting ---\n";
$envPath = __DIR__ . '/../.env';
echo (file_exists($envPath) ? "✅" : "❌") . " File .env ada\n";

// 4. Cek isi .env (APP_KEY saja)
if (file_exists($envPath)) {
    $envContent = file_get_contents($envPath);
    preg_match('/APP_KEY=(.*)/', $envContent, $matches);
    $appKey = trim($matches[1] ?? '');
    echo ($appKey ? "✅" : "❌") . " APP_KEY: " . ($appKey ? substr($appKey, 0, 20) . "..." : "KOSONG!") . "\n";

    preg_match('/APP_ENV=(.*)/', $envContent, $matches);
    echo "📌 APP_ENV: " . trim($matches[1] ?? 'tidak ada') . "\n";

    preg_match('/DB_CONNECTION=(.*)/', $envContent, $matches);
    echo "📌 DB_CONNECTION: " . trim($matches[1] ?? 'tidak ada') . "\n";

    preg_match('/DB_DATABASE=(.*)/', $envContent, $matches);
    echo "📌 DB_DATABASE: " . trim($matches[1] ?? 'tidak ada') . "\n";

    preg_match('/DB_USERNAME=(.*)/', $envContent, $matches);
    echo "📌 DB_USERNAME: " . trim($matches[1] ?? 'tidak ada') . "\n";
}

// 5. Cek koneksi database
echo "\n--- Koneksi Database ---\n";
if (file_exists($envPath)) {
    $envContent = file_get_contents($envPath);
    preg_match('/DB_HOST=(.*)/', $envContent, $m); $host = trim($m[1] ?? '127.0.0.1');
    preg_match('/DB_PORT=(.*)/', $envContent, $m); $port = trim($m[1] ?? '3306');
    preg_match('/DB_DATABASE=(.*)/', $envContent, $m); $db = trim($m[1] ?? '');
    preg_match('/DB_USERNAME=(.*)/', $envContent, $m); $user = trim($m[1] ?? '');
    preg_match('/DB_PASSWORD=(.*)/', $envContent, $m); $pass = trim($m[1] ?? '');

    try {
        $pdo = new PDO("mysql:host={$host};port={$port};dbname={$db}", $user, $pass);
        echo "✅ Koneksi database BERHASIL!\n";
    } catch (Exception $e) {
        echo "❌ Koneksi database GAGAL:\n   " . $e->getMessage() . "\n";
    }
}

// 6. Cek permission folder storage
echo "\n--- Permission Folder ---\n";
$folders = [
    __DIR__ . '/../storage/logs',
    __DIR__ . '/../storage/app/public',
    __DIR__ . '/../storage/framework/cache',
    __DIR__ . '/../storage/framework/sessions',
    __DIR__ . '/../storage/framework/views',
    __DIR__ . '/../bootstrap/cache',
];
foreach ($folders as $folder) {
    $name = str_replace(__DIR__ . '/../', '', $folder);
    if (!is_dir($folder)) {
        echo "❌ {$name}: FOLDER TIDAK ADA!\n";
    } elseif (!is_writable($folder)) {
        echo "❌ {$name}: TIDAK BISA DITULIS (chmod 755)\n";
    } else {
        echo "✅ {$name}: OK\n";
    }
}

// 7. Cek vendor
echo "\n--- Vendor ---\n";
echo (is_dir(__DIR__ . '/../vendor') ? "✅" : "❌") . " Folder vendor ada\n";
echo (file_exists(__DIR__ . '/../vendor/autoload.php') ? "✅" : "❌") . " vendor/autoload.php ada\n";

echo "</pre>";
echo "<p style='color:red'><b>⚠️ HAPUS FILE INI (cek.php) SETELAH SELESAI DEBUGGING!</b></p>";
