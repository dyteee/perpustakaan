<?php
// koneksi.php — hanya koneksi database, TANPA cek session
// Cek session dilakukan di masing-masing file yang membutuhkan

// Baca config dari .env Laravel jika env() tidak tersedia (legacy PHP context)
if (!function_exists('env')) {
    function env($key, $default = null) {
        // Coba baca dari $_ENV / getenv dulu
        $val = getenv($key);
        if ($val !== false) return $val;
        if (isset($_ENV[$key])) return $_ENV[$key];

        // Fallback: parse file .env manual
        static $envParsed = false;
        static $envVars   = [];
        if (!$envParsed) {
            $envParsed = true;
            // Cari .env dari posisi file ini naik ke root project
            $dir = __DIR__;
            for ($i = 0; $i < 6; $i++) {
                $envFile = $dir . DIRECTORY_SEPARATOR . '.env';
                if (file_exists($envFile)) {
                    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                    foreach ($lines as $line) {
                        $line = trim($line);
                        if ($line === '' || $line[0] === '#') continue;
                        if (strpos($line, '=') === false) continue;
                        [$k, $v] = explode('=', $line, 2);
                        $k = trim($k);
                        $v = trim($v, " \t\"'");
                        $envVars[$k] = $v;
                    }
                    break;
                }
                $parent = dirname($dir);
                if ($parent === $dir) break;
                $dir = $parent;
            }
        }
        return $envVars[$key] ?? $default;
    }
}

$host = env('DB_HOST',     '127.0.0.1');
$user = env('DB_USERNAME', 'root');
$pass = env('DB_PASSWORD', '');
$db   = env('DB_DATABASE', 'perpustakaan');

$conn = false;
try {
    $conn = @mysqli_connect($host, $user, $pass, $db);
} catch (Exception $e) {
    $conn = false;
}
if (!$conn && ($host === 'localhost' || $host === '127.0.0.1')) {
    try {
        $conn = @mysqli_connect('127.0.0.1', 'root', '', 'perpustakaan');
    } catch (Exception $e) {
        $conn = false;
    }
}

if (!$conn) {
    header('Content-Type: application/json');
    echo json_encode(["status" => "error", "message" => "Koneksi gagal: " . mysqli_connect_error()]);
    exit;
}

mysqli_set_charset($conn, "utf8");