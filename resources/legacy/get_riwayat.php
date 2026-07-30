<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['role'])) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    return;
}

include 'koneksi.php';

$role = $_SESSION['role'];
$user_id = intval($_SESSION['user_id']);
$rows = [];

if ($role === 'admin') {
    // Ambil riwayat semua user untuk dashboard admin
    $sql = "SELECT l.*, u.username as user, COALESCE(b.judul, l.judul_buku) as buku, l.waktu_baca as waktu 
            FROM log_baca l
            LEFT JOIN users u ON l.user_id = u.id
            LEFT JOIN buku b ON l.buku_id = b.id
            ORDER BY l.waktu_baca DESC LIMIT 100";
    $result = mysqli_query($conn, $sql);
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $row['waktu'] = date('d/m/Y H:i:s', strtotime($row['waktu']));
            $rows[] = $row;
        }
    }
} else {
    // Ambil riwayat milik user sendiri
    $sql = "SELECT l.*, COALESCE(b.judul, l.judul_buku) as buku, l.waktu_baca as waktu 
            FROM log_baca l
            LEFT JOIN buku b ON l.buku_id = b.id
            WHERE l.user_id = ?
            ORDER BY l.waktu_baca DESC LIMIT 50";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $row['user'] = $_SESSION['username'];
            $row['waktu'] = date('d/m/Y H:i:s', strtotime($row['waktu']));
            $rows[] = $row;
        }
    }
}

echo json_encode($rows);
?>
