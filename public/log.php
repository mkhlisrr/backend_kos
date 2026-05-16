<?php
// HAPUS FILE INI SETELAH SELESAI!
$logFile = __DIR__ . '/../storage/logs/laravel.log';

echo "<h2>📋 Laravel Error Log - Pesan Error Terakhir</h2>";

if (!file_exists($logFile)) {
    echo "<p style='color:orange'>⚠️ File log belum ada.</p>";
    exit;
}

$content = file_get_contents($logFile);

// Cari semua baris yang dimulai dengan "[2026-" (awal setiap log entry)
$entries = preg_split('/(?=\[\d{4}-\d{2}-\d{2})/', $content);
$entries = array_filter($entries); // buang yang kosong

// Ambil HANYA entry terakhir (error paling baru)
$lastEntry = end($entries);

// Ambil baris pertama saja (yang berisi pesan error utama)
$lines = explode("\n", $lastEntry);
$firstLine = $lines[0]; // Ini adalah pesan error utamanya

echo "<h3>🔴 Error Terbaru:</h3>";
echo "<div style='background:#fff3cd;padding:15px;border:2px solid #ffc107;border-radius:5px;word-break:break-all;font-size:13px'>";
echo htmlspecialchars($firstLine);
echo "</div>";

// Tampilkan juga 5 entry terakhir (ringkas)
echo "<h3>📜 5 Error Terakhir:</h3>";
$last5 = array_slice(array_values(array_filter($entries)), -5);
foreach ($last5 as $i => $entry) {
    $entryLines = explode("\n", $entry);
    echo "<div style='background:#f8f9fa;padding:10px;margin:5px 0;border-left:4px solid #dc3545;font-size:12px'>";
    echo "<b>Error #" . ($i + 1) . ":</b><br>";
    echo htmlspecialchars($entryLines[0]);
    echo "</div>";
}

echo "<p style='color:red;margin-top:20px'><b>⚠️ HAPUS FILE INI (log.php) SETELAH SELESAI!</b></p>";
