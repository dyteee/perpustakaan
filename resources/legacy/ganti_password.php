<?php
// ganti_password.php — Ubah password akun sendiri (terutama siswa saat pertama login)
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(["status" => "error", "message" => "Sesi Anda telah berakhir. Silakan login kembali."]);
    exit;
}

require_once __DIR__ . '/koneksi.php';

$userId          = (int)$_SESSION['user_id'];
$newPassword     = trim($_POST['new_password'] ?? '');
$confirmPassword = trim($_POST['confirm_password'] ?? '');

if (empty($newPassword) || empty($confirmPassword)) {
    echo json_encode(["status" => "error", "message" => "Semua field password wajib diisi!"]);
    exit;
}

if (strlen($newPassword) < 8) {
    echo json_encode(["status" => "error", "message" => "Password baru harus memiliki minimal 8 karakter!"]);
    exit;
}

if ($newPassword !== $confirmPassword) {
    echo json_encode(["status" => "error", "message" => "Konfirmasi password tidak cocok dengan password baru!"]);
    exit;
}

$hashed = password_hash($newPassword, PASSWORD_DEFAULT);

$stmt = mysqli_prepare($conn, "UPDATE users SET password = ?, is_first_login = 0 WHERE id = ?");
mysqli_stmt_bind_param($stmt, "si", $hashed, $userId);

if (mysqli_stmt_execute($stmt)) {
    echo json_encode([
        "status"  => "success",
        "message" => "Password Anda berhasil diperbarui! Akun Anda kini lebih aman."
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        "status"  => "error",
        "message" => "Gagal menyimpan password: " . mysqli_error($conn)
    ]);
}
mysqli_stmt_close($stmt);
