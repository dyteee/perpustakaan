<?php
// tambah_stok.php — Admin menambah/mengubah stok buku
session_start();
header('Content-Type: application/json');

// Hanya admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(["status" => "error", "message" => "Akses ditolak. Hanya admin."]);
    return;
}

include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "Metode tidak valid"]);
    return;
}

$buku_id   = intval($_POST['buku_id']   ?? 0);
$jumlah    = intval($_POST['jumlah']    ?? 0);
$mode      = trim($_POST['mode']        ?? 'tambah'); // tambah | set

if ($buku_id <= 0) {
    echo json_encode(["status" => "error", "message" => "ID buku tidak valid"]);
    return;
}

if ($jumlah < 0) {
    echo json_encode(["status" => "error", "message" => "Jumlah tidak boleh negatif"]);
    return;
}

// Ambil data buku
$cek = mysqli_prepare($conn, "SELECT id, judul, stok FROM buku WHERE id = ?");
mysqli_stmt_bind_param($cek, "i", $buku_id);
mysqli_stmt_execute($cek);
$res  = mysqli_stmt_get_result($cek);
$buku = mysqli_fetch_assoc($res);

if (!$buku) {
    echo json_encode(["status" => "error", "message" => "Buku tidak ditemukan"]);
    return;
}

$stok_lama = intval($buku['stok']);
$admin     = $_SESSION['username'];

if ($mode === 'set') {
    // Set stok ke nilai tertentu
    $stok_baru  = $jumlah;
    $perubahan  = $stok_baru - $stok_lama;
    $keterangan = "Stok diset ke $stok_baru oleh admin";
} else {
    // Tambah stok
    if ($jumlah === 0) {
        echo json_encode(["status" => "error", "message" => "Jumlah tambahan harus lebih dari 0"]);
        return;
    }
    $stok_baru  = $stok_lama + $jumlah;
    $perubahan  = $jumlah;
    $keterangan = "Penambahan stok +$jumlah";
}

// Update stok
$upd = mysqli_prepare($conn, "UPDATE buku SET stok = ? WHERE id = ?");
mysqli_stmt_bind_param($upd, "ii", $stok_baru, $buku_id);

if (mysqli_stmt_execute($upd)) {
    // Catat log
    $judulEsc = mysqli_real_escape_string($conn, $buku['judul']);
    $ketEsc   = mysqli_real_escape_string($conn, $keterangan);
    $admEsc   = mysqli_real_escape_string($conn, $admin);
    mysqli_query($conn,
        "INSERT INTO log_stok (buku_id, judul_buku, perubahan, keterangan, oleh)
         VALUES ($buku_id, '$judulEsc', $perubahan, '$ketEsc', '$admEsc')"
    );
    echo json_encode([
        "status"    => "success",
        "message"   => "Stok berhasil diperbarui! ($stok_lama → $stok_baru)",
        "stok_baru" => $stok_baru
    ]);
} else {
    echo json_encode(["status" => "error", "message" => "Gagal update stok: " . mysqli_error($conn)]);
}