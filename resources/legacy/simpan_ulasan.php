<?php
// simpan_ulasan.php — Simpan/update ulasan & rating buku
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['guru', 'siswa'])) {
    echo json_encode(["status" => "error", "message" => "Hanya guru dan siswa yang bisa memberi ulasan"]);
    return;
}

include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "Metode tidak valid"]);
    return;
}

$buku_id  = intval($_POST['buku_id'] ?? 0);
$rating   = intval($_POST['rating'] ?? 0);
$komentar = trim($_POST['komentar'] ?? '');
$user_id  = intval($_SESSION['user_id']);
$username = $_SESSION['username'];
$role     = $_SESSION['role'];

if ($buku_id <= 0 || $rating < 1 || $rating > 5) {
    echo json_encode(["status" => "error", "message" => "Data tidak valid. Rating harus 1–5."]);
    return;
}

// Pastikan tabel ada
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

$stmt = mysqli_prepare($conn,
    "INSERT INTO ulasan (buku_id, user_id, username, role, rating, komentar)
     VALUES (?, ?, ?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE rating = VALUES(rating), komentar = VALUES(komentar), created_at = NOW()"
);
mysqli_stmt_bind_param($stmt, "iiisss", $buku_id, $user_id, $username, $role, $rating, $komentar);

if (mysqli_stmt_execute($stmt)) {
    echo json_encode(["status" => "success", "message" => "Ulasan berhasil disimpan!"]);
} else {
    echo json_encode(["status" => "error", "message" => "Gagal menyimpan: " . mysqli_error($conn)]);
}
