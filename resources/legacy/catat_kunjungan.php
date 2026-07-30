<?php
// catat_kunjungan.php — Dipanggil saat user login atau buka halaman
// Hanya catat 1x per hari per user
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['role'])) {
    echo json_encode(["status" => "skip", "reason" => "not logged in"]);
    return;
}

include 'koneksi.php';

$user_id  = intval($_SESSION['user_id']);
$username = $_SESSION['username'];
$role     = $_SESSION['role'];

// Ambil jurusan dan kelas dari tabel users
$stmtU = mysqli_prepare($conn, "SELECT jurusan, kelas FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmtU, "i", $user_id);
mysqli_stmt_execute($stmtU);
$resU    = mysqli_stmt_get_result($stmtU);
$dataU   = mysqli_fetch_assoc($resU);
$jurusan = $dataU['jurusan'] ?? ($role === 'guru' ? 'Guru' : 'Umum');
$kelas   = $dataU['kelas']   ?? '';
mysqli_stmt_close($stmtU);

$today = date('Y-m-d');

// Cek apakah sudah ada kunjungan hari ini
$cek = mysqli_prepare($conn,
    "SELECT id FROM kunjungan WHERE user_id = ? AND tgl_kunjung = ?"
);
mysqli_stmt_bind_param($cek, "is", $user_id, $today);
mysqli_stmt_execute($cek);
mysqli_stmt_store_result($cek);

if (mysqli_stmt_num_rows($cek) > 0) {
    echo json_encode(["status" => "skip", "reason" => "already recorded today"]);
    return;
}
mysqli_stmt_close($cek);

// Insert kunjungan baru
$ins = mysqli_prepare($conn,
    "INSERT INTO kunjungan (user_id, username, jurusan, kelas, role, tgl_kunjung) VALUES (?, ?, ?, ?, ?, ?)"
);
mysqli_stmt_bind_param($ins, "isssss", $user_id, $username, $jurusan, $kelas, $role, $today);

if (mysqli_stmt_execute($ins)) {
    echo json_encode(["status" => "success"]);
} else {
    echo json_encode(["status" => "error", "message" => mysqli_error($conn)]);
}
mysqli_stmt_close($ins);