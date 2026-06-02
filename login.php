<?php
session_start();
header('Content-Type: application/json');

$conn = mysqli_connect("localhost", "root", "", "perpustakaan");
mysqli_set_charset($conn, "utf8");

if (!$conn) {
    echo json_encode(["status" => "error", "message" => "Koneksi database gagal!"]);
    exit;
}

$email = trim($_POST['email'] ?? '');
$pass = trim($_POST['password'] ?? '');
$role = trim($_POST['role'] ?? '');

if (!$email || !$pass || !$role) {
    echo json_encode(["status" => "error", "message" => "Semua field harus diisi!"]);
    exit;
}

// Ambil user berdasarkan email & role saja (password dicek manual dengan password_verify)
$stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE email = ? AND role = ?");
mysqli_stmt_bind_param($stmt, "ss", $email, $role);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$data   = mysqli_fetch_assoc($result);

if (!$data) {
    echo json_encode(["status" => "error", "message" => "Email, password, atau role salah!"]);
    exit;
}

$storedPass = $data['password'];
$passOk = false;

// Deteksi apakah password sudah di-hash atau masih plain text.
// Hash bcrypt selalu diawali '$2y$', argon2 diawali '$argon2'.
// Plain text seperti "admin123", "30", "77" tidak akan diawali '$'.
if (strlen($storedPass) > 20 && $storedPass[0] === '$') {
    // Sudah di-hash → pakai password_verify
    $passOk = password_verify($pass, $storedPass);
} else {
    // Plain text → bandingkan langsung
    $passOk = ($pass === $storedPass);
}

if ($passOk) {
    // Set session PHP
    $_SESSION['role']     = $data['role'];
    $_SESSION['username'] = $data['username'];
    $_SESSION['user_id']  = $data['id'];
    $_SESSION['foto_profil'] = $data['foto_profil'] ?? '';

    echo json_encode([
        "status"   => "success",
        "role"     => $data['role'],
        "username" => $data['username'],
        "jurusan"  => $data['jurusan'] ?? '',
        "kelas"    => $data['kelas'] ?? '',
        "foto_profil" => $data['foto_profil'] ?? ''
    ]);
} else {
    echo json_encode(["status" => "error", "message" => "Email, password, atau role salah!"]);
}
?>