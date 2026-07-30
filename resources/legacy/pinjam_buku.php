<?php
// pinjam_buku.php — Proses peminjaman buku
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['guru','siswa'])) {
    echo json_encode(["status" => "error", "message" => "Akses ditolak. Hanya guru dan siswa."]);
    return;
}

include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "Metode tidak valid"]);
    return;
}

$buku_id = intval($_POST['buku_id'] ?? 0);
if ($buku_id <= 0) {
    echo json_encode(["status" => "error", "message" => "ID buku tidak valid"]);
    return;
}

$user_id  = intval($_SESSION['user_id']);
$username = $_SESSION['username'];
$role     = $_SESSION['role'];

// Cek apakah buku ada dan stok tersedia
$cekBuku = mysqli_prepare($conn, "SELECT id, judul, kategori, stok FROM buku WHERE id = ?");
mysqli_stmt_bind_param($cekBuku, "i", $buku_id);
mysqli_stmt_execute($cekBuku);
$resBuku = mysqli_stmt_get_result($cekBuku);
$buku    = mysqli_fetch_assoc($resBuku);

if (!$buku) {
    echo json_encode(["status" => "error", "message" => "Buku tidak ditemukan"]);
    return;
}

if (intval($buku['stok']) <= 0) {
    echo json_encode(["status" => "error", "message" => "Stok buku habis. Silakan tunggu hingga ada yang mengembalikan."]);
    return;
}

// Cek batas maks peminjaman (siswa: 2, guru: 3)
$batas = ($role === "siswa") ? 2 : 3;
$cekJml = mysqli_prepare($conn, "SELECT COUNT(*) as jumlah FROM peminjaman WHERE user_id = ? AND status IN ('dipinjam', 'menunggu_pinjam')");
mysqli_stmt_bind_param($cekJml, "i", $user_id);
mysqli_stmt_execute($cekJml);
$resJml = mysqli_stmt_get_result($cekJml);
$rowJml = mysqli_fetch_assoc($resJml);
if (intval($rowJml["jumlah"]) >= $batas) {
    echo json_encode(["status" => "error", "message" => "Batas peminjaman Anda sudah penuh ($batas buku). Kembalikan buku dulu sebelum meminjam lagi."]);
    return;
}

// Cek apakah user sudah pernah meminjam buku ini dan belum dikembalikan (termasuk yg menunggu)
$cekPinjam = mysqli_prepare($conn,
    "SELECT id FROM peminjaman WHERE user_id = ? AND buku_id = ? AND status IN ('dipinjam', 'menunggu_pinjam')"
);
mysqli_stmt_bind_param($cekPinjam, "ii", $user_id, $buku_id);
mysqli_stmt_execute($cekPinjam);
mysqli_stmt_store_result($cekPinjam);

if (mysqli_stmt_num_rows($cekPinjam) > 0) {
    echo json_encode(["status" => "error", "message" => "Anda sudah meminjam buku ini (atau sedang menunggu persetujuan) dan belum dikembalikan."]);
    return;
}
mysqli_stmt_close($cekPinjam);

// Batas kembali = 7 hari dari sekarang
$tgl_kembali  = date('Y-m-d', strtotime('+7 days'));
$judul_buku   = $buku['judul'];
$kategori_buku = $buku['kategori'] ?: 'Umum';

// Cek apakah kolom kategori_buku sudah ada di tabel peminjaman
$cekKol = mysqli_query($conn, "SHOW COLUMNS FROM peminjaman LIKE 'kategori_buku'");
$adaKol = ($cekKol !== false) ? (mysqli_num_rows($cekKol) > 0) : false;

if ($adaKol) {
    $stmt = mysqli_prepare($conn,
        "INSERT INTO peminjaman (user_id, username, role, buku_id, judul_buku, kategori_buku, tgl_kembali, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, 'menunggu_pinjam')"
    );
    mysqli_stmt_bind_param($stmt, "ississs", $user_id, $username, $role, $buku_id, $judul_buku, $kategori_buku, $tgl_kembali);
} else {
    // Kolom belum ada, pakai query lama
    $stmt = mysqli_prepare($conn,
        "INSERT INTO peminjaman (user_id, username, role, buku_id, judul_buku, tgl_kembali, status)
         VALUES (?, ?, ?, ?, ?, ?, 'menunggu_pinjam')"
    );
    mysqli_stmt_bind_param($stmt, "ississ", $user_id, $username, $role, $buku_id, $judul_buku, $tgl_kembali);
}

if (mysqli_stmt_execute($stmt)) {
    $pinjam_id_baru = mysqli_insert_id($conn);
    // Kurangi stok buku
    mysqli_query($conn, "UPDATE buku SET stok = stok - 1 WHERE id = $buku_id AND stok > 0");
    if (mysqli_affected_rows($conn) <= 0) {
        // Rollback peminjaman jika stok ternyata sudah habis (race condition)
        mysqli_query($conn, "DELETE FROM peminjaman WHERE id = $pinjam_id_baru");
        echo json_encode(["status" => "error", "message" => "Stok buku baru saja habis. Silakan coba lagi nanti."]);
        return;
    }

    // Log perubahan stok
    $ket = "Menunggu persetujuan pinjam oleh $username ($role)";
    mysqli_query($conn, "INSERT INTO log_stok (buku_id, judul_buku, perubahan, keterangan, oleh) VALUES ($buku_id, '".mysqli_real_escape_string($conn, $buku['judul'])."', -1, '".mysqli_real_escape_string($conn,$ket)."', '".mysqli_real_escape_string($conn,$username)."')");
    echo json_encode([
        "status"      => "success",
        "message"     => "Permintaan meminjam berhasil diajukan! Menunggu persetujuan Admin.",
        "tgl_kembali" => $tgl_kembali
    ]);
} else {
    echo json_encode(["status" => "error", "message" => "Gagal meminjam: " . mysqli_error($conn)]);
}
mysqli_stmt_close($stmt);