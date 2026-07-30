<?php
// update_db.php — Jalankan sekali untuk update struktur DB
// Panggil dari browser: http://localhost/perpustakaan/update_db.php
session_start();
if (php_sapi_name() !== 'cli' && (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin')) {
    echo json_encode(["status"=>"error","message"=>"Hanya admin"]); return;
}
header('Content-Type: application/json');
include 'koneksi.php';

$results = [];

// 1. Tambah kolom isbn, call_number, penerbit ke tabel buku
$cols_buku = [
    "ALTER TABLE buku ADD COLUMN IF NOT EXISTS isbn VARCHAR(20) DEFAULT ''",
    "ALTER TABLE buku ADD COLUMN IF NOT EXISTS call_number VARCHAR(100) DEFAULT '' AFTER id",
    "ALTER TABLE buku ADD COLUMN IF NOT EXISTS penerbit VARCHAR(200) DEFAULT ''"
];
foreach ($cols_buku as $sql) {
    mysqli_query($conn, $sql);
    $results[] = $sql;
}

// 2. Tambah kolom denda ke peminjaman
$cols_pinjam = [
    "ALTER TABLE peminjaman ADD COLUMN IF NOT EXISTS denda INT DEFAULT 0",
    "ALTER TABLE peminjaman ADD COLUMN IF NOT EXISTS denda_lunas TINYINT DEFAULT 0"
];
foreach ($cols_pinjam as $sql) {
    mysqli_query($conn, $sql);
    $results[] = $sql;
}

// 3. Buat tabel ulasan
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS ulasan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    buku_id INT NOT NULL,
    user_id INT NOT NULL,
    username VARCHAR(100) NOT NULL,
    role VARCHAR(20) NOT NULL,
    rating TINYINT NOT NULL DEFAULT 5,
    komentar TEXT DEFAULT '',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_user_buku (buku_id, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$results[] = "CREATE TABLE ulasan ✓";

// 4. Buat tabel favorit
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS favorit (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    buku_id INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_fav (user_id, buku_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$results[] = "CREATE TABLE favorit ✓";

// 5. Hash password admin jika masih plain text
$res = mysqli_query($conn, "SELECT id, password FROM users WHERE role = 'admin'");
while ($row = mysqli_fetch_assoc($res)) {
    if (strlen($row['password']) < 30) { // plain text
        $hashed = password_hash($row['password'], PASSWORD_BCRYPT);
        mysqli_query($conn, "UPDATE users SET password = '".mysqli_real_escape_string($conn,$hashed)."' WHERE id = ".$row['id']);
        $results[] = "Password admin (id={$row['id']}) di-hash ✓";
    }
}

echo json_encode(["status"=>"success","message"=>"Update selesai","detail"=>$results]);
