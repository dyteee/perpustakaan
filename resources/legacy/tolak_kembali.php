<?php
// tolak_kembali.php — Admin menolak pengembalian buku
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

// Cek apakah data valid
$cek = mysqli_prepare($conn, "SELECT buku_id, judul_buku, username, tgl_kembali, tgl_kembali_aktual FROM peminjaman WHERE id = ? AND status = 'menunggu_kembali'");
mysqli_stmt_bind_param($cek, "i", $pinjam_id);
mysqli_stmt_execute($cek);
$res = mysqli_stmt_get_result($cek);
$data = mysqli_fetch_assoc($res);

if (!$data) {
    echo json_encode(["status" => "error", "message" => "Peminjaman tidak ditemukan atau status sudah berubah."]);
    return;
}

// Tentukan status kembalian (jika hari ini sudah lewat tgl_kembali, jadi terlambat)
$sekarang = date('Y-m-d');
$isTerlambat = ($sekarang > $data['tgl_kembali']);
$statusBaru = $isTerlambat ? 'terlambat' : 'dipinjam';

// Update status, hapus tgl_kembali_aktual agar denda berjalan lagi jika terlambat
$stmt = mysqli_prepare($conn, "UPDATE peminjaman SET status = ?, tgl_kembali_aktual = NULL WHERE id = ?");
mysqli_stmt_bind_param($stmt, "si", $statusBaru, $pinjam_id);

if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {
    // Note: stok tidak berubah karena saat ditolak kembali, buku dianggap masih di tangan user
    echo json_encode(["status" => "success", "message" => "Pengembalian ditolak. Status dikembalikan ke $statusBaru."]);
} else {
    echo json_encode(["status" => "error", "message" => "Gagal menolak: " . mysqli_error($conn)]);
}
mysqli_stmt_close($stmt);
