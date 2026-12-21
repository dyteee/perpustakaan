<?php
// get_denda.php — Ambil data denda
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['role'])) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

include 'koneksi.php';

// Pastikan kolom denda ada di tabel peminjaman
$cekDenda = mysqli_query($conn, "SHOW COLUMNS FROM peminjaman LIKE 'denda'");
if (mysqli_num_rows($cekDenda) === 0) {
    mysqli_query($conn, "ALTER TABLE peminjaman ADD COLUMN denda INT DEFAULT 0, ADD COLUMN denda_lunas TINYINT DEFAULT 0");
}

$role    = $_SESSION['role'];
$user_id = intval($_SESSION['user_id']);

// Ambil tarif denda yang diatur admin dari database
$resTarif = mysqli_query($conn, "SELECT nilai FROM pengaturan WHERE kunci = 'tarif_denda' LIMIT 1");
$rowTarif = $resTarif ? mysqli_fetch_assoc($resTarif) : null;
$tarifDenda = ($rowTarif && is_numeric($rowTarif['nilai'])) ? intval($rowTarif['nilai']) : 1000;

// Update status terlambat dan hitung denda otomatis sesuai tarif admin
$today = date('Y-m-d');
mysqli_query($conn, "UPDATE peminjaman SET status = 'terlambat',
    denda = GREATEST(0, DATEDIFF('$today', tgl_kembali)) * $tarifDenda
    WHERE (status = 'dipinjam' OR status = 'terlambat') AND tgl_kembali < '$today' AND denda_lunas = 0");

if ($role === 'admin') {
    // Admin lihat semua
    $filter = $_GET['filter'] ?? 'semua';
    if ($filter === 'belum_lunas') {
        $sql = "SELECT p.*, u.jurusan FROM peminjaman p LEFT JOIN users u ON u.id = p.user_id WHERE p.denda > 0 AND p.denda_lunas = 0 ORDER BY p.tgl_pinjam DESC";
    } elseif ($filter === 'lunas') {
        $sql = "SELECT p.*, u.jurusan FROM peminjaman p LEFT JOIN users u ON u.id = p.user_id WHERE p.denda > 0 AND p.denda_lunas = 1 ORDER BY p.tgl_pinjam DESC";
    } else {
        $sql = "SELECT p.*, u.jurusan FROM peminjaman p LEFT JOIN users u ON u.id = p.user_id WHERE p.denda > 0 ORDER BY p.tgl_pinjam DESC";
    }
    $res = mysqli_query($conn, $sql);
} else {
    $stmt = mysqli_prepare($conn, "SELECT * FROM peminjaman WHERE user_id = ? AND denda > 0 ORDER BY tgl_pinjam DESC");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
}

$data = [];
$total_denda = 0;
$total_belum_lunas = 0;
while ($row = mysqli_fetch_assoc($res)) {
    $data[] = $row;
    $total_denda += intval($row['denda']);
    if (!intval($row['denda_lunas'])) $total_belum_lunas += intval($row['denda']);
}

echo json_encode([
    "status" => "success",
    "data" => $data,
    "total_denda" => $total_denda,
    "total_belum_lunas" => $total_belum_lunas,
    "tarif_denda" => $tarifDenda
]);
