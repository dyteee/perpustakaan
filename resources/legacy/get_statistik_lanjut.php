<?php
// get_statistik_lanjut.php — Statistik lanjutan untuk admin
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(["status" => "error", "message" => "Akses ditolak"]);
    return;
}

include 'koneksi.php';

// 1. Buku paling banyak dipinjam
$res1 = mysqli_query($conn, "SELECT judul_buku, COUNT(*) as total FROM peminjaman GROUP BY judul_buku ORDER BY total DESC LIMIT 5");
$buku_populer = [];
while ($r = mysqli_fetch_assoc($res1)) $buku_populer[] = $r;

// 2. Jurusan paling aktif meminjam
$res2 = mysqli_query($conn, "SELECT p.role, u.jurusan, COUNT(*) as total FROM peminjaman p LEFT JOIN users u ON u.id = p.user_id WHERE p.role != 'admin' GROUP BY u.jurusan ORDER BY total DESC LIMIT 5");
$jurusan_aktif = [];
while ($r = mysqli_fetch_assoc($res2)) $jurusan_aktif[] = $r;

// 3. Tren kunjungan 7 hari terakhir
$res3 = mysqli_query($conn, "SELECT tgl_kunjung, COUNT(*) as total FROM kunjungan WHERE tgl_kunjung >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY tgl_kunjung ORDER BY tgl_kunjung ASC");
$tren_kunjungan = [];
while ($r = mysqli_fetch_assoc($res3)) $tren_kunjungan[] = $r;

// 4. Buku paling banyak dibaca
$res4 = mysqli_query($conn, "SELECT judul, jumlah_baca FROM buku ORDER BY jumlah_baca DESC LIMIT 5");
$buku_dibaca = [];
while ($r = mysqli_fetch_assoc($res4)) $buku_dibaca[] = $r;

// 5. Total denda belum lunas
$res5 = mysqli_query($conn, "SHOW COLUMNS FROM peminjaman LIKE 'denda'");
$total_denda_belum_lunas = 0;
if (mysqli_num_rows($res5) > 0) {
    $r = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(denda),0) as total FROM peminjaman WHERE denda > 0 AND denda_lunas = 0"));
    $total_denda_belum_lunas = intval($r['total']);
}

echo json_encode([
    "status" => "success",
    "buku_populer" => $buku_populer,
    "jurusan_aktif" => $jurusan_aktif,
    "tren_kunjungan" => $tren_kunjungan,
    "buku_dibaca" => $buku_dibaca,
    "total_denda_belum_lunas" => $total_denda_belum_lunas
]);
