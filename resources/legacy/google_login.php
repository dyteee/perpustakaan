<?php
session_start();
include 'koneksi.php';
require_once __DIR__ . '/member_code_helper.php';
ensureKodeAnggotaColumn($conn);

header('Content-Type: application/json');

$credential = $_POST['credential'] ?? '';
$mockup_email = $_POST['mockup_email'] ?? '';

if (empty($credential)) {
    echo json_encode(["status" => "error", "message" => "Token Google tidak ditemukan."]);
    exit;
}

$email = "";
$nama_google = "";

if (!empty($mockup_email)) {
    // Mode Mockup (Tanpa verifikasi sungguhan)
    $email = trim($mockup_email);
    $nama_google = "User Mockup";
} else {
    // Mode Asli (Membaca JWT Payload)
    // Catatan: Di aplikasi production, Anda WAJIB memverifikasi signature JWT ini 
    // menggunakan Google API Client Library for PHP.
    
    $token_parts = explode(".", $credential);
    if (count($token_parts) == 3) {
        $payload = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $token_parts[1])), true);
        if (isset($payload['email'])) {
            $email = $payload['email'];
            $nama_google = $payload['name'] ?? 'User';
        }
    }
}

if (empty($email)) {
    echo json_encode(["status" => "error", "message" => "Gagal mendapatkan email dari Google."]);
    exit;
}

// Cek apakah email terdaftar di database
$stmt = $conn->prepare("SELECT id, kode_anggota, username, role, nisn, jurusan, kelas, foto_profil FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // Login berhasil
    $user = $result->fetch_assoc();
    
    $_SESSION['role'] = $user['role'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['jurusan'] = $user['jurusan'] ?? '';
    $_SESSION['kelas'] = $user['kelas'] ?? '';
    $_SESSION['foto_profil'] = $user['foto_profil'] ?? '';
    
    $memberCode = formatMemberCodeFromRow($user);
    echo json_encode([
        "status" => "success",
        "message" => "Login berhasil.",
        "user_id" => intval($user['id']),
        "nisn" => $user['nisn'] ?? '',
        "member_code" => $memberCode,
        "role" => $user['role'],
        "username" => $user['username'],
        "jurusan" => $user['jurusan'],
        "kelas" => $user['kelas'],
        "foto_profil" => $user['foto_profil']
    ]);
} else {
    // Email tidak ditemukan
    echo json_encode([
        "status" => "error_not_registered", 
        "message" => "Email Anda belum terdaftar. Silakan daftar terlebih dahulu di perpustakaan atau hubungi Admin Perpustakaan via WhatsApp: 089696379493"
    ]);
}
?>
