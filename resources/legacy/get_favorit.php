<?php
// get_favorit.php — Ambil daftar buku favorit user
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['role'])) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    return;
}

include 'koneksi.php';

// Pastikan tabel ada
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS favorit (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    buku_id INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_fav (user_id, buku_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$user_id = intval($_SESSION['user_id']);
$stmt = mysqli_prepare($conn,
    "SELECT b.id, b.judul, b.penulis, b.kategori, b.cover, b.stok, b.file_pdf, b.jumlah_baca
     FROM favorit f JOIN buku b ON b.id = f.buku_id
     WHERE f.user_id = ? ORDER BY f.created_at DESC"
);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$list = [];
while ($row = mysqli_fetch_assoc($res)) {
    $list[] = $row;
}
echo json_encode(["status" => "success", "favorit" => $list]);
