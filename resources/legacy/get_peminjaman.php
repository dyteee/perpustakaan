<?php
// get_peminjaman.php — Ambil data peminjaman
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['role'])) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    return;
}

include 'koneksi.php';

$role    = $_SESSION['role'];
$user_id = intval($_SESSION['user_id']);

// Update status 'terlambat' secara otomatis saat di-query
mysqli_query($conn,
    "UPDATE peminjaman SET status = 'terlambat'
     WHERE status = 'dipinjam' AND tgl_kembali < CURDATE()"
);

if ($role === 'admin') {
    // Admin: semua data peminjaman
    $filter = $_GET['filter'] ?? 'semua'; // semua | dipinjam | dikembalikan | terlambat
    if (in_array($filter, ['dipinjam','dikembalikan','terlambat'])) {
        $sql = "SELECT p.*, b.cover FROM peminjaman p
                LEFT JOIN buku b ON p.buku_id = b.id
                WHERE p.status = ?
                ORDER BY p.tgl_pinjam DESC";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "s", $filter);
    } elseif ($filter === 'menunggu') {
        $sql = "SELECT p.*, b.cover FROM peminjaman p
                LEFT JOIN buku b ON p.buku_id = b.id
                WHERE p.status IN ('menunggu_pinjam', 'menunggu_kembali')
                ORDER BY p.tgl_pinjam DESC";
        $stmt = mysqli_prepare($conn, $sql);
    } else {
        $sql = "SELECT p.*, b.cover FROM peminjaman p
                LEFT JOIN buku b ON p.buku_id = b.id
                ORDER BY p.tgl_pinjam DESC";
        $stmt = mysqli_prepare($conn, $sql);
    }
} else {
    // Guru / Siswa: hanya milik sendiri
    $sql = "SELECT p.*, b.cover FROM peminjaman p
            LEFT JOIN buku b ON p.buku_id = b.id
            WHERE p.user_id = ?
            ORDER BY p.tgl_pinjam DESC";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$rows = [];
while ($row = mysqli_fetch_assoc($result)) {
    $rows[] = $row;
}

echo json_encode($rows);