<?php
session_start();
header("Content-Type: application/json");

// Hanya admin yang boleh daftarkan akun baru
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(["status" => "error", "message" => "Akses ditolak. Hanya admin."]);
    return;
}

include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "Metode tidak valid"]);
    return;
}

$username = trim($_POST['username'] ?? '');
$email    = trim($_POST['email'] ?? '');
$password = trim($_POST['password'] ?? '');
$role     = trim($_POST['role']     ?? '');
$jurusan  = trim($_POST['jurusan']  ?? '');
$kelas    = trim($_POST['kelas']    ?? '');
$nisn     = trim($_POST['nisn']     ?? '');

if (empty($username) || empty($password) || empty($role)) {
    echo json_encode(["status" => "error", "message" => "Semua field harus diisi!"]);
    return;
}

if (!in_array($role, ['guru', 'siswa', 'pembaca'])) {
    echo json_encode(["status" => "error", "message" => "Role tidak valid!"]);
    return;
}

if (empty($jurusan)) {
    $jurusan = ($role === 'pembaca') ? 'Pembaca Umum' : (($role === 'guru') ? 'Guru' : 'Umum');
}

if (!empty($email)) {
    $check = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
    mysqli_stmt_bind_param($check, "s", $email);
    mysqli_stmt_execute($check);
    mysqli_stmt_store_result($check);
    if (mysqli_stmt_num_rows($check) > 0) {
        echo json_encode(["status" => "error", "message" => "Email sudah terdaftar!"]);
        mysqli_stmt_close($check);
        return;
    }
    mysqli_stmt_close($check);
}

if (!empty($nisn)) {
    $checkNisn = mysqli_prepare($conn, "SELECT id FROM users WHERE nisn = ?");
    mysqli_stmt_bind_param($checkNisn, "s", $nisn);
    mysqli_stmt_execute($checkNisn);
    mysqli_stmt_store_result($checkNisn);
    if (mysqli_stmt_num_rows($checkNisn) > 0) {
        echo json_encode(["status" => "error", "message" => "NISN sudah terdaftar!"]);
        mysqli_stmt_close($checkNisn);
        return;
    }
    mysqli_stmt_close($checkNisn);
}

$hashedPassword = password_hash($password, PASSWORD_DEFAULT);
$stmt = mysqli_prepare($conn, "INSERT INTO users (username, email, nisn, password, role, jurusan, kelas) VALUES (?, ?, ?, ?, ?, ?, ?)");
mysqli_stmt_bind_param($stmt, "sssssss", $username, $email, $nisn, $hashedPassword, $role, $jurusan, $kelas);

if (mysqli_stmt_execute($stmt)) {
    $info = "Akun $role '$username' ($email) berhasil dibuat!";
    echo json_encode(["status" => "success", "message" => $info]);
} else {
    echo json_encode(["status" => "error", "message" => "Gagal membuat akun: " . mysqli_error($conn)]);
}
mysqli_stmt_close($stmt);