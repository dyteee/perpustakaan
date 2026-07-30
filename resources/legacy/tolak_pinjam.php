<?php
// tolak_pinjam.php — Admin menolak peminjaman buku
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

// Ambil data buku untuk mengembalikan stok
$cek = mysqli_prepare($conn, "SELECT buku_id, judul_buku, username FROM peminjaman WHERE id = ? AND status = 'menunggu_pinjam'");
mysqli_stmt_bind_param($cek, "i", $pinjam_id);
mysqli_stmt_execute($cek);
$res = mysqli_stmt_get_result($cek);
$data = mysqli_fetch_assoc($res);

if (!$data) {
    echo json_encode(["status" => "error", "message" => "Peminjaman tidak ditemukan atau status sudah berubah."]);
    return;
}

$stmt = mysqli_prepare($conn, "UPDATE peminjaman SET status = 'ditolak_pinjam' WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $pinjam_id);

if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {
    // Kembalikan stok buku
    $bid = intval($data['buku_id']);
    mysqli_query($conn, "UPDATE buku SET stok = stok + 1 WHERE id = $bid");
    
    // Log
    $username_log = $_SESSION['username'] ?? 'admin';
    $ket = "Peminjaman ditolak oleh admin (".$data['username'].")";
    mysqli_query($conn, "INSERT INTO log_stok (buku_id, judul_buku, perubahan, keterangan, oleh) 
        VALUES ($bid, '".mysqli_real_escape_string($conn, $data['judul_buku'])."', 1, '".mysqli_real_escape_string($conn, $ket)."', '".mysqli_real_escape_string($conn, $username_log)."')");

    echo json_encode(["status" => "success", "message" => "Peminjaman ditolak dan stok dikembalikan."]);
} else {
    echo json_encode(["status" => "error", "message" => "Gagal menolak: " . mysqli_error($conn)]);
}
mysqli_stmt_close($stmt);
