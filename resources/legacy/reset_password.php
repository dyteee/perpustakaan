<?php
// reset_password.php — Hanya admin yang boleh mereset password pengguna
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(["status" => "error", "message" => "Akses ditolak. Hanya administrator yang dapat mereset password."]);
    return;
}

include 'koneksi.php';

$email        = trim($_POST['email']        ?? '');
$new_password = trim($_POST['new_password'] ?? '');

if (!$email || !$new_password) {
    echo json_encode(["status" => "error", "message" => "Email dan password baru wajib diisi!"]);
    return;
}

if (strlen($new_password) < 4) {
    echo json_encode(["status" => "error", "message" => "Password baru minimal 4 karakter!"]);
    return;
}

// Cek apakah user tersebut ada dan bukan admin
$cek = mysqli_prepare($conn, "SELECT id, role, username FROM users WHERE email = ?");
mysqli_stmt_bind_param($cek, "s", $email);
mysqli_stmt_execute($cek);
$res  = mysqli_stmt_get_result($cek);
$user = mysqli_fetch_assoc($res);
mysqli_stmt_close($cek);

if (!$user) {
    echo json_encode(["status" => "error", "message" => "Pengguna dengan email \"$email\" tidak ditemukan!"]);
    return;
}

if ($user['role'] === 'admin') {
    echo json_encode(["status" => "error", "message" => "Password akun admin tidak dapat direset melalui fitur ini."]);
    return;
}

// Hash password baru
$hashed = password_hash($new_password, PASSWORD_DEFAULT);

$upd = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE email = ?");
mysqli_stmt_bind_param($upd, "ss", $hashed, $email);

if (mysqli_stmt_execute($upd)) {
    echo json_encode(["status" => "success", "message" => "Password pengguna \"$email\" berhasil direset!"]);
} else {
    echo json_encode(["status" => "error", "message" => "Gagal mereset password: " . mysqli_error($conn)]);
}
mysqli_stmt_close($upd);