<?php
// koneksi.php — koneksi database otomatis tersinkron dengan .env Laravel

$host = "127.0.0.1";
$user = "root";
$pass = "";
$db   = "perpustakaan";
$port = 3306;

// Auto-detect konfigurasi dari .env jika tersedia
$envFile = __DIR__ . '/.env';
if (!file_exists($envFile) && file_exists(dirname(__DIR__, 2) . '/.env')) {
    $envFile = dirname(__DIR__, 2) . '/.env';
} elseif (!file_exists($envFile) && file_exists(dirname(__DIR__) . '/.env')) {
    $envFile = dirname(__DIR__) . '/.env';
}

if (file_exists($envFile)) {
    $envContent = @file_get_contents($envFile);
    if ($envContent) {
        if (preg_match('/^\s*DB_HOST=(.*)$/m', $envContent, $m)) $host = trim(trim($m[1]), '"\'');
        if (preg_match('/^\s*DB_PORT=(.*)$/m', $envContent, $m)) $port = intval(trim(trim($m[1]), '"\''));
        if (preg_match('/^\s*DB_DATABASE=(.*)$/m', $envContent, $m)) $db = trim(trim($m[1]), '"\'');
        if (preg_match('/^\s*DB_USERNAME=(.*)$/m', $envContent, $m)) $user = trim(trim($m[1]), '"\'');
        if (preg_match('/^\s*DB_PASSWORD=(.*)$/m', $envContent, $m)) $pass = trim(trim($m[1]), '"\'');
    }
}

// Coba koneksi menggunakan parameter terdeteksi
$conn = @mysqli_connect($host, $user, $pass, $db, $port ?: 3306);

// Fallback jika 127.0.0.1 gagal coba localhost atau sebaliknya
if (!$conn) {
    $altHost = ($host === '127.0.0.1') ? 'localhost' : '127.0.0.1';
    $conn = @mysqli_connect($altHost, $user, $pass, $db);
}

if (!$conn) {
    error_log("Koneksi database gagal: " . mysqli_connect_error());
    if (php_sapi_name() !== 'cli') {
        header('Content-Type: application/json');
        http_response_code(500);
    }
    die(json_encode(["status" => "error", "message" => "Koneksi database gagal. Silakan periksa konfigurasi server."]));
}

mysqli_set_charset($conn, "utf8mb4");