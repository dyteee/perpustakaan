<?php
// get_ulasan.php — Ambil ulasan/rating buku
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['role'])) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    return;
}

include 'koneksi.php';

$buku_id = intval($_GET['buku_id'] ?? 0);
if ($buku_id <= 0) {
    echo json_encode(["status" => "error", "message" => "ID buku tidak valid"]);
    return;
}

// Pastikan tabel ulasan ada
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

$stmt = mysqli_prepare($conn, "SELECT u.*, AVG(u2.rating) OVER() as rata_rata, COUNT(u2.id) OVER() as total_ulasan FROM ulasan u JOIN ulasan u2 ON u2.buku_id = ? WHERE u.buku_id = ? ORDER BY u.created_at DESC");
// Simpler query
$stmt = mysqli_prepare($conn, "SELECT id, username, role, rating, komentar, created_at FROM ulasan WHERE buku_id = ? ORDER BY created_at DESC");
mysqli_stmt_bind_param($stmt, "i", $buku_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$ulasan = [];
while ($row = mysqli_fetch_assoc($res)) {
    $ulasan[] = $row;
}

// Hitung rata-rata
$avg_stmt = mysqli_prepare($conn, "SELECT AVG(rating) as avg_rating, COUNT(*) as total FROM ulasan WHERE buku_id = ?");
mysqli_stmt_bind_param($avg_stmt, "i", $buku_id);
mysqli_stmt_execute($avg_stmt);
$avg_res = mysqli_stmt_get_result($avg_stmt);
$avg_data = mysqli_fetch_assoc($avg_res);

// Cek apakah user sudah review
$user_id = intval($_SESSION['user_id']);
$cek_stmt = mysqli_prepare($conn, "SELECT id, rating, komentar FROM ulasan WHERE buku_id = ? AND user_id = ?");
mysqli_stmt_bind_param($cek_stmt, "ii", $buku_id, $user_id);
mysqli_stmt_execute($cek_stmt);
$cek_res = mysqli_stmt_get_result($cek_stmt);
$user_ulasan = mysqli_fetch_assoc($cek_res);

echo json_encode([
    "status" => "success",
    "ulasan" => $ulasan,
    "avg_rating" => round(floatval($avg_data['avg_rating'] ?? 0), 1),
    "total" => intval($avg_data['total'] ?? 0),
    "user_sudah_review" => !empty($user_ulasan),
    "user_rating" => $user_ulasan ? intval($user_ulasan['rating']) : 0,
    "user_komentar" => $user_ulasan ? $user_ulasan['komentar'] : ''
]);
