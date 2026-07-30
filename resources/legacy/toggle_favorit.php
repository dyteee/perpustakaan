<?php
// toggle_favorit.php — Tambah/hapus favorit
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['guru', 'siswa'])) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    return;
}

include 'koneksi.php';

$buku_id = intval($_POST['buku_id'] ?? 0);
$user_id = intval($_SESSION['user_id']);

if ($buku_id <= 0) {
    echo json_encode(["status" => "error", "message" => "ID tidak valid"]);
    return;
}

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS favorit (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    buku_id INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_fav (user_id, buku_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Cek apakah sudah ada
$cek = mysqli_prepare($conn, "SELECT id FROM favorit WHERE user_id = ? AND buku_id = ?");
mysqli_stmt_bind_param($cek, "ii", $user_id, $buku_id);
mysqli_stmt_execute($cek);
mysqli_stmt_store_result($cek);

if (mysqli_stmt_num_rows($cek) > 0) {
    // Hapus
    $del = mysqli_prepare($conn, "DELETE FROM favorit WHERE user_id = ? AND buku_id = ?");
    mysqli_stmt_bind_param($del, "ii", $user_id, $buku_id);
    mysqli_stmt_execute($del);
    echo json_encode(["status" => "success", "action" => "removed", "message" => "Dihapus dari favorit"]);
} else {
    // Tambah
    $ins = mysqli_prepare($conn, "INSERT INTO favorit (user_id, buku_id) VALUES (?, ?)");
    mysqli_stmt_bind_param($ins, "ii", $user_id, $buku_id);
    mysqli_stmt_execute($ins);
    echo json_encode(["status" => "success", "action" => "added", "message" => "Ditambahkan ke favorit ❤️"]);
}
