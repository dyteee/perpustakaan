<?php
// kembalikan_buku.php — Proses pengembalian buku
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

$role    = $_SESSION['role'];
$user_id = intval($_SESSION['user_id']);

// Admin bisa kembalikan semua, user hanya miliknya sendiri
if ($role === 'admin') {
    $cek = mysqli_prepare($conn, "SELECT id, buku_id, tgl_kembali FROM peminjaman WHERE id = ? AND (status = 'dipinjam' OR (status = 'terlambat' AND tgl_kembali_aktual IS NULL))");
    mysqli_stmt_bind_param($cek, "i", $pinjam_id);
} else {
    $cek = mysqli_prepare($conn, "SELECT id, buku_id, tgl_kembali FROM peminjaman WHERE id = ? AND user_id = ? AND (status = 'dipinjam' OR (status = 'terlambat' AND tgl_kembali_aktual IS NULL))");
    mysqli_stmt_bind_param($cek, "ii", $pinjam_id, $user_id);
}

mysqli_stmt_execute($cek);
$resCek = mysqli_stmt_get_result($cek);
$data   = mysqli_fetch_assoc($resCek);

if (!$data) {
    echo json_encode(["status" => "error", "message" => "Peminjaman tidak ditemukan atau sudah dikembalikan."]);
    return;
}

// Tentukan status: terlambat atau dikembalikan (untuk pesan log saja, status di DB tetap dikembalikan)
$sekarang   = date('Y-m-d');
$isTerlambat = ($sekarang > $data['tgl_kembali']);
$statusBaru = ($role === 'admin') ? 'dikembalikan' : 'menunggu_kembali';

$upd = mysqli_prepare($conn,
    "UPDATE peminjaman SET status = ?, tgl_kembali_aktual = NOW() WHERE id = ? AND tgl_kembali_aktual IS NULL"
);
mysqli_stmt_bind_param($upd, "si", $statusBaru, $pinjam_id);

if (mysqli_stmt_execute($upd) && mysqli_stmt_affected_rows($upd) > 0) {
    $dendaAngka = 0;
    if ($isTerlambat) {
        $hariTerlambat = max(1, floor((strtotime($sekarang) - strtotime($data['tgl_kembali'])) / (60 * 60 * 24)));
        $settingsFile = __DIR__ . '/settings.json';
        $dendaPerHari = 500;
        if (file_exists($settingsFile)) {
            $set = json_decode(file_get_contents($settingsFile), true);
            if (isset($set['denda_per_hari'])) $dendaPerHari = intval($set['denda_per_hari']);
        }

        $dendaAngka = $hariTerlambat * $dendaPerHari;
        $cekDenda = mysqli_query($conn, "SHOW COLUMNS FROM peminjaman LIKE 'denda'");
        if (mysqli_num_rows($cekDenda) === 0) {
            mysqli_query($conn, "ALTER TABLE peminjaman ADD COLUMN denda INT DEFAULT 0, ADD COLUMN denda_lunas TINYINT DEFAULT 0");
        }
        mysqli_query($conn, "UPDATE peminjaman SET denda = $dendaAngka, denda_lunas = 0 WHERE id = $pinjam_id");
    }

    if ($role === 'admin') {
        // Admin: Tambah stok buku kembali
        $bid = intval($data['buku_id']);
        mysqli_query($conn, "UPDATE buku SET stok = stok + 1 WHERE id = $bid");
        // Log perubahan stok
        $username_log = $_SESSION['username'] ?? 'sistem';
        $statusLog = $isTerlambat ? 'dikembalikan terlambat' : 'dikembalikan';
        mysqli_query($conn, "INSERT INTO log_stok (buku_id, judul_buku, perubahan, keterangan, oleh)
            SELECT $bid, judul, 1, 'Dikembalikan ($statusLog)', '".mysqli_real_escape_string($conn,$username_log)."'
            FROM buku WHERE id = $bid");
        
        $pesan = "Buku berhasil dikembalikan. " . ($isTerlambat ? "Denda: Rp " . number_format($dendaAngka, 0, ',', '.') : "");
    } else {
        // Non-admin: Menunggu persetujuan, stok tidak bertambah dulu
        $pesan = "Permintaan pengembalian buku diajukan! Menunggu persetujuan Admin. " . ($isTerlambat ? "Denda Anda: Rp " . number_format($dendaAngka, 0, ',', '.') : "");
    }

    echo json_encode(["status" => "success", "message" => $pesan, "status_kembali" => $statusBaru, "denda" => $dendaAngka]);
} else {
    echo json_encode(["status" => "error", "message" => "Gagal mengembalikan: " . mysqli_error($conn)]);
}
mysqli_stmt_close($upd);