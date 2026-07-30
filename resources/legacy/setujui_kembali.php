<?php
// setujui_kembali.php — Admin menyetujui pengembalian buku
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

// Update status menjadi dikembalikan
$stmt = mysqli_prepare($conn, "UPDATE peminjaman SET status = 'dikembalikan' WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $pinjam_id);

if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {
    // Tambah stok buku
    $bid = intval($data['buku_id']);
    mysqli_query($conn, "UPDATE buku SET stok = stok + 1 WHERE id = $bid");
    
    // Log
    $username_log = $_SESSION['username'] ?? 'admin';
    
    $sekarang = date('Y-m-d');
    $isTerlambat = ($sekarang > $data['tgl_kembali']);
    $statusLog = $isTerlambat ? 'dikembalikan terlambat (disetujui admin)' : 'dikembalikan (disetujui admin)';
    
    $ket = "$statusLog (".$data['username'].")";
    mysqli_query($conn, "INSERT INTO log_stok (buku_id, judul_buku, perubahan, keterangan, oleh) 
        VALUES ($bid, '".mysqli_real_escape_string($conn, $data['judul_buku'])."', 1, '".mysqli_real_escape_string($conn, $ket)."', '".mysqli_real_escape_string($conn, $username_log)."')");

    echo json_encode(["status" => "success", "message" => "Pengembalian disetujui, stok bertambah."]);
} else {
    echo json_encode(["status" => "error", "message" => "Gagal menyetujui: " . mysqli_error($conn)]);
}
mysqli_stmt_close($stmt);
