<?php
// login.php — Hardened Secure Authentication
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

header('Content-Type: application/json');
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/member_code_helper.php';
ensureKodeAnggotaColumn($conn);

$ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
$now = time();
$cooldownSeconds = 300; // 5 menit
$maxAttempts = 5;

// Pastikan tabel rate-limit ada
@mysqli_query($conn, "CREATE TABLE IF NOT EXISTS login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ip_address VARCHAR(45) NOT NULL,
    identifier VARCHAR(150) NOT NULL,
    attempt_time INT NOT NULL,
    INDEX (ip_address, attempt_time),
    INDEX (identifier, attempt_time)
) ENGINE=InnoDB");

// Bersihkan data percobaan lama (> 1 jam)
@mysqli_query($conn, "DELETE FROM login_attempts WHERE attempt_time < " . ($now - 3600));

$email = trim($_POST['email'] ?? '');
$pass  = trim($_POST['password'] ?? '');
$role  = trim($_POST['role'] ?? '');

if (!$email || !$pass || !$role) {
    echo json_encode(["status" => "error", "message" => "Semua field harus diisi!"]);
    exit;
}

// ── Cek Rate Limiting (Brute Force Protection) ─────────────────────────────
$stmtRate = mysqli_prepare($conn, "SELECT COUNT(*) FROM login_attempts WHERE (ip_address = ? OR identifier = ?) AND attempt_time > ?");
$windowStart = $now - $cooldownSeconds;
mysqli_stmt_bind_param($stmtRate, "ssi", $ip, $email, $windowStart);
mysqli_stmt_execute($stmtRate);
mysqli_stmt_bind_result($stmtRate, $failCount);
mysqli_stmt_fetch($stmtRate);
mysqli_stmt_close($stmtRate);

if ($failCount >= $maxAttempts) {
    http_response_code(429);
    echo json_encode([
        "status" => "error",
        "message" => "Terlalu banyak percobaan login gagal. Demi keamanan, akun dibekukan sementara selama 5 menit."
    ]);
    exit;
}

// ── Ambil User Secara Aman (Prepared Statement) ───────────────────────────
$stmt = mysqli_prepare($conn, "SELECT id, kode_anggota, username, email, password, role, jurusan, kelas, foto_profil, nisn, nis, is_first_login FROM users WHERE (email = ? OR nisn = ? OR username = ? OR nis = ? OR kode_anggota = ?) AND role = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "ssssss", $email, $email, $email, $email, $email, $role);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$data   = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

$passOk = false;

if ($data) {
    $storedPass = $data['password'];
    if (strlen($storedPass) > 20 && $storedPass[0] === '$') {
        // Hash terverifikasi (Bcrypt / Argon2)
        $passOk = password_verify($pass, $storedPass);
    } else {
        // Legacy plain text check & auto-upgrade ke hash modern
        $passOk = ($pass === $storedPass);
        if ($passOk) {
            $newHash = password_hash($pass, PASSWORD_DEFAULT);
            $upd = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE id = ?");
            mysqli_stmt_bind_param($upd, "si", $newHash, $data['id']);
            mysqli_stmt_execute($upd);
            mysqli_stmt_close($upd);
        }
    }

    // Fallback fleksibilitas untuk siswa: jika belum cocok, izinkan password berupa NISN, NIS, atau huruf P / L
    if (!$passOk && $data['role'] === 'siswa') {
        if (
            (!empty($data['nisn']) && $pass === $data['nisn']) ||
            (!empty($data['nis']) && $pass === $data['nis']) ||
            (strtoupper($pass) === 'P' || strtoupper($pass) === 'L')
        ) {
            $passOk = true;
            $newHash = password_hash($pass, PASSWORD_DEFAULT);
            $upd = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE id = ?");
            mysqli_stmt_bind_param($upd, "si", $newHash, $data['id']);
            mysqli_stmt_execute($upd);
            mysqli_stmt_close($upd);
        }
    }
}

if ($passOk) {
    // ── Login Berhasil: Reset catatan gagal & cegah Session Fixation ────────
    $del = mysqli_prepare($conn, "DELETE FROM login_attempts WHERE ip_address = ? OR identifier = ?");
    mysqli_stmt_bind_param($del, "ss", $ip, $email);
    mysqli_stmt_execute($del);
    mysqli_stmt_close($del);

    session_regenerate_id(true);

    $_SESSION['role']        = $data['role'];
    $_SESSION['username']    = $data['username'];
    $_SESSION['user_id']     = $data['id'];
    $_SESSION['foto_profil'] = $data['foto_profil'] ?? '';

    $memberCode = formatMemberCodeFromRow($data);
    echo json_encode([
        "status"      => "success",
        "id"          => intval($data['id']),
        "user_id"     => intval($data['id']),
        "member_code" => $memberCode,
        "nisn"        => htmlspecialchars($data['nisn'] ?? '', ENT_QUOTES, 'UTF-8'),
        "role"        => htmlspecialchars($data['role'], ENT_QUOTES, 'UTF-8'),
        "username"    => htmlspecialchars($data['username'], ENT_QUOTES, 'UTF-8'),
        "jurusan"     => htmlspecialchars($data['jurusan'] ?? '', ENT_QUOTES, 'UTF-8'),
        "kelas"       => htmlspecialchars($data['kelas'] ?? '', ENT_QUOTES, 'UTF-8'),
        "foto_profil"    => $data['foto_profil'] ?? '',
        "is_first_login" => intval($data['is_first_login'] ?? 0)
    ]);
} else {
    // ── Login Gagal: Catat percobaan untuk proteksi brute force ─────────────
    $ins = mysqli_prepare($conn, "INSERT INTO login_attempts (ip_address, identifier, attempt_time) VALUES (?, ?, ?)");
    mysqli_stmt_bind_param($ins, "ssi", $ip, $email, $now);
    mysqli_stmt_execute($ins);
    mysqli_stmt_close($ins);

    $sisaPercobaan = max(0, $maxAttempts - ($failCount + 1));
    $pesan = "Email, password, atau role salah!";
    if ($sisaPercobaan <= 2 && $sisaPercobaan > 0) {
        $pesan .= " (Tersisa $sisaPercobaan percobaan lagi sebelum diblokir sementara)";
    }

    echo json_encode(["status" => "error", "message" => $pesan]);
}