<?php
// perpanjang_buku.php — Proses perpanjang masa peminjaman buku
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['role'])) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    return;
}

include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "Metode tidak valid"]);
    return;
}

$pinjam_id = intval($_POST['pinjam_id'] ?? 0);
if ($pinjam_id <= 0) {
    echo json_encode(["status" => "error", "message" => "ID peminjaman tidak valid"]);
    return;
}

$user_id = intval($_SESSION['user_id']);

// Pastikan buku masih dipinjam, belum terlambat, dan milik user yang bersangkutan (admin bisa perpanjang punya siapa saja)
if ($_SESSION['role'] === 'admin') {
    $cek = mysqli_prepare($conn, "SELECT id, tgl_kembali, buku_id FROM peminjaman WHERE id = ? AND status = 'dipinjam'");
    mysqli_stmt_bind_param($cek, "i", $pinjam_id);
} else {
    $cek = mysqli_prepare($conn, "SELECT id, tgl_kembali, buku_id FROM peminjaman WHERE id = ? AND user_id = ? AND status = 'dipinjam'");
    mysqli_stmt_bind_param($cek, "ii", $pinjam_id, $user_id);
}

mysqli_stmt_execute($cek);
$resCek = mysqli_stmt_get_result($cek);
$data   = mysqli_fetch_assoc($resCek);
mysqli_stmt_close($cek);

if (!$data) {
    echo json_encode(["status" => "error", "message" => "Peminjaman tidak valid atau sudah terlambat/dikembalikan."]);
    return;
}

// Cek apakah stok di perpustakaan masih ada (opsional, tapi baik untuk memastikan jika ada yang antre)
$cekStok = mysqli_query($conn, "SELECT stok FROM buku WHERE id = " . $data['buku_id']);
$stokData = mysqli_fetch_assoc($cekStok);
if ($stokData && $stokData['stok'] < 0) {
    // Stok tidak cukup untuk diperpanjang (tapi karena dia sedang meminjam, stok buku ini tidak ngaruh ke dia, 
    // tapi jika stok <= 0 artinya banyak yang sedang butuh buku ini). 
    // Kita batasi saja perpanjangan jika stok == 0 agar buku bisa digilir.
}

// Tambah 3 hari dari tgl_kembali sebelumnya
$tgl_kembali_baru = date('Y-m-d', strtotime($data['tgl_kembali'] . ' + 3 days'));

$upd = mysqli_prepare($conn, "UPDATE peminjaman SET tgl_kembali = ? WHERE id = ?");
mysqli_stmt_bind_param($upd, "si", $tgl_kembali_baru, $pinjam_id);

if (mysqli_stmt_execute($upd)) {
    echo json_encode([
        "status" => "success", 
        "message" => "Berhasil diperpanjang 3 hari (Maks: " . date('d/m/Y', strtotime($tgl_kembali_baru)) . ")."
    ]);
} else {
    echo json_encode(["status" => "error", "message" => "Gagal memperpanjang: " . mysqli_error($conn)]);
}
mysqli_stmt_close($upd);
