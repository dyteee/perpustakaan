<?php
session_start();
header("Content-Type: application/json");

// Hanya admin yang boleh daftarkan akun baru
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(["status" => "error", "message" => "Akses ditolak. Hanya admin."]);
    exit;
}

include 'koneksi.php';
require_once __DIR__ . '/member_code_helper.php';
ensureKodeAnggotaColumn($conn);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "Metode tidak valid"]);
    exit;
}

$username = trim($_POST['username'] ?? '');
$email    = trim($_POST['email'] ?? '');
$password = trim($_POST['password'] ?? '');
$role     = trim($_POST['role']     ?? '');
$jurusan  = trim($_POST['jurusan']  ?? '');
$kelas    = trim($_POST['kelas']    ?? '');

if (empty($username) || empty($email) || empty($password) || empty($role)) {
    echo json_encode(["status" => "error", "message" => "Semua field harus diisi!"]);
    exit;
}

if (!in_array($role, ['guru', 'siswa'])) {
    echo json_encode(["status" => "error", "message" => "Role tidak valid!"]);
    exit;
}

if (empty($jurusan)) {
    $jurusan = ($role === 'guru') ? 'Guru' : 'Umum';
}

$check = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
mysqli_stmt_bind_param($check, "s", $email);
mysqli_stmt_execute($check);
mysqli_stmt_store_result($check);

if (mysqli_stmt_num_rows($check) > 0) {
    echo json_encode(["status" => "error", "message" => "Email sudah terdaftar!"]);
    mysqli_stmt_close($check);
    exit;
}
mysqli_stmt_close($check);

$hashedPassword = password_hash($password, PASSWORD_DEFAULT);
$kodeAnggota = generateNextKodeAnggota($conn);
$stmt = mysqli_prepare($conn, "INSERT INTO users (kode_anggota, username, email, password, role, jurusan, kelas) VALUES (?, ?, ?, ?, ?, ?, ?)");
mysqli_stmt_bind_param($stmt, "sssssss", $kodeAnggota, $username, $email, $hashedPassword, $role, $jurusan, $kelas);

if (mysqli_stmt_execute($stmt)) {
    $info = "Akun $role '$username' ($email) berhasil dibuat! Kode Anggota: $kodeAnggota";
    echo json_encode(["status" => "success", "message" => $info, "member_code" => $kodeAnggota]);
} else {
    echo json_encode(["status" => "error", "message" => "Gagal membuat akun: " . mysqli_error($conn)]);
}
mysqli_stmt_close($stmt);