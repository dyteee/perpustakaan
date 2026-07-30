<?php
// ============================================================
// test_db.php — Script diagnostik koneksi database di hosting
// Akses via: https://perpus.digital.smkn1ktg.net/test_db.php
// HAPUS file ini setelah selesai testing!
// ============================================================
header('Content-Type: text/html; charset=utf-8');

echo "<h2>🔍 Diagnostik Database Perpustakaan</h2>";

// Step 1: Cek env()
echo "<h3>1. Cek fungsi env()</h3>";
if (function_exists('env')) {
    echo "✅ env() tersedia (Laravel context)<br>";
} else {
    echo "⚠️ env() tidak tersedia — akan parse .env manual<br>";
}

// Step 2: Parse .env manual
$envVars = [];
$dir = __DIR__;
$envFound = false;
for ($i = 0; $i < 6; $i++) {
    $envFile = $dir . DIRECTORY_SEPARATOR . '.env';
    if (file_exists($envFile)) {
        echo "<br>✅ File .env ditemukan di: <code>{$envFile}</code><br>";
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
        $envFound = true;
        break;
    }
    $parent = dirname($dir);
    if ($parent === $dir) break;
    $dir = $parent;
}

if (!$envFound) {
    echo "❌ File .env TIDAK ditemukan! Dicari dari: <code>" . __DIR__ . "</code><br>";
}

// Step 3: Tampilkan kredensial DB (sensor password)
echo "<h3>2. Kredensial Database dari .env</h3>";
$dbHost = $envVars['DB_HOST']     ?? getenv('DB_HOST')     ?? '127.0.0.1';
$dbUser = $envVars['DB_USERNAME'] ?? getenv('DB_USERNAME') ?? 'root';
$dbPass = $envVars['DB_PASSWORD'] ?? getenv('DB_PASSWORD') ?? '';
$dbName = $envVars['DB_DATABASE'] ?? getenv('DB_DATABASE') ?? 'perpustakaan';

echo "<table border='1' cellpadding='6' style='border-collapse:collapse'>";
echo "<tr><th>Key</th><th>Value</th></tr>";
echo "<tr><td>DB_HOST</td><td><code>{$dbHost}</code></td></tr>";
echo "<tr><td>DB_USERNAME</td><td><code>{$dbUser}</code></td></tr>";
echo "<tr><td>DB_PASSWORD</td><td><code>" . (strlen($dbPass) > 0 ? str_repeat('*', strlen($dbPass)) : '(kosong)') . "</code></td></tr>";
echo "<tr><td>DB_DATABASE</td><td><code>{$dbName}</code></td></tr>";
echo "</table>";

// Step 4: Test koneksi
echo "<h3>3. Test Koneksi MySQL</h3>";
$conn = @mysqli_connect($dbHost, $dbUser, $dbPass, $dbName);
if ($conn) {
    echo "✅ Koneksi berhasil ke database: <strong>{$dbName}</strong><br>";

    // Step 5: Hitung jumlah buku
    echo "<h3>4. Jumlah Data di Tabel buku</h3>";
    $result = mysqli_query($conn, "SELECT COUNT(*) as total FROM buku");
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        echo "📚 Total buku di MySQL: <strong style='font-size:24px;color:green'>" . $row['total'] . "</strong><br><br>";
    } else {
        echo "❌ Tabel buku tidak ditemukan: " . mysqli_error($conn) . "<br>";
    }

    // Step 6: Tampilkan 5 buku terakhir
    $result2 = mysqli_query($conn, "SELECT id, judul, penulis, kategori, created_at FROM buku ORDER BY id DESC LIMIT 5");
    if ($result2 && mysqli_num_rows($result2) > 0) {
        echo "<table border='1' cellpadding='6' style='border-collapse:collapse'>";
        echo "<tr><th>ID</th><th>Judul</th><th>Penulis</th><th>Kategori</th><th>Dibuat</th></tr>";
        while ($b = mysqli_fetch_assoc($result2)) {
            echo "<tr><td>{$b['id']}</td><td>{$b['judul']}</td><td>{$b['penulis']}</td><td>{$b['kategori']}</td><td>{$b['created_at']}</td></tr>";
        }
        echo "</table>";
    }

    // Step 7: Cek folder uploads
    echo "<h3>5. Cek Folder Uploads</h3>";
    $uploadsPath = rtrim(str_replace('resources/legacy', 'public/uploads', str_replace('\\', '/', __DIR__)), '/') . '/';
    $uploadsPath2 = rtrim(str_replace(basename(__DIR__), 'public/uploads', str_replace('\\', '/', __DIR__)), '/') . '/';
    echo "Path upload (via legacy replace): <code>{$uploadsPath}</code> → " . (is_dir($uploadsPath) ? "✅ Ada" : "❌ Tidak ada") . "<br>";

    mysqli_close($conn);
} else {
    echo "❌ Koneksi GAGAL: " . mysqli_connect_error() . "<br>";
    echo "<br>Coba periksa kredensial .env di hosting Anda.";
}

echo "<br><hr><p style='color:red;font-weight:bold'>⚠️ HAPUS file test_db.php setelah selesai testing!</p>";
