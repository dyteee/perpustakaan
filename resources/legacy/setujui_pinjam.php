<?php
// setujui_pinjam.php — Admin menyetujui peminjaman buku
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

// Set tgl_kembali baru (7 hari dari saat disetujui)
$tgl_kembali = date('Y-m-d', strtotime('+7 days'));

$stmt = mysqli_prepare($conn, "UPDATE peminjaman SET status = 'dipinjam', tgl_kembali = ? WHERE id = ? AND status = 'menunggu_pinjam'");
mysqli_stmt_bind_param($stmt, "si", $tgl_kembali, $pinjam_id);

if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {
    echo json_encode(["status" => "success", "message" => "Peminjaman disetujui."]);
} else {
    echo json_encode(["status" => "error", "message" => "Gagal menyetujui atau status sudah berubah."]);
}
mysqli_stmt_close($stmt);
