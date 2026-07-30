<?php
session_start();
header('Content-Type: application/json');

// Hanya admin yang boleh hapus buku
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(["status" => "error", "message" => "Akses ditolak. Hanya admin."]);
    return;
}

include 'koneksi.php';

$id = intval($_POST['id'] ?? 0);
if ($id <= 0) {
    echo json_encode(["status" => "error", "message" => "ID tidak valid"]);
    return;
}

$stmt = mysqli_prepare($conn, "SELECT file_pdf, cover FROM buku WHERE id=?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$buku   = mysqli_fetch_assoc($result);

if (!$buku) {
    echo json_encode(["status" => "error", "message" => "Buku tidak ditemukan"]);
    return;
}

$del = mysqli_prepare($conn, "DELETE FROM buku WHERE id=?");
mysqli_stmt_bind_param($del, "i", $id);

if (mysqli_stmt_execute($del)) {
    if ($buku['file_pdf'] && file_exists("uploads/" . $buku['file_pdf']))
        unlink("uploads/" . $buku['file_pdf']);
    if ($buku['cover'] && file_exists("uploads/" . $buku['cover']))
        unlink("uploads/" . $buku['cover']);
    echo json_encode(["status" => "success", "message" => "Buku berhasil dihapus"]);
} else {
    echo json_encode(["status" => "error", "message" => "Gagal menghapus: " . mysqli_error($conn)]);
}