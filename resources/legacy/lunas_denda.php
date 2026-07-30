<?php
// lunas_denda.php — Tandai denda sebagai lunas (admin only)
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(["status" => "error", "message" => "Hanya admin"]);
    return;
}

include 'koneksi.php';

$pinjam_id = intval($_POST['pinjam_id'] ?? 0);
if ($pinjam_id <= 0) {
    echo json_encode(["status" => "error", "message" => "ID tidak valid"]);
    return;
}

$stmt = mysqli_prepare($conn, "UPDATE peminjaman SET denda_lunas = 1 WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $pinjam_id);
if (mysqli_stmt_execute($stmt)) {
    echo json_encode(["status" => "success", "message" => "Denda ditandai lunas"]);
} else {
    echo json_encode(["status" => "error", "message" => mysqli_error($conn)]);
}
