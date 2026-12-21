<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

include 'koneksi.php';

$user_id = $_SESSION['user_id'];

if (!isset($_FILES['foto_profil']) || $_FILES['foto_profil']['error'] !== UPLOAD_ERR_OK) {
    $err = $_FILES['foto_profil']['error'] ?? 'No File';
    echo json_encode(['status' => 'error', 'message' => 'Gagal mengunggah gambar. Kode error: ' . $err]);
    exit;
}

// Batasi ukuran file maks 5MB
if ($file['size'] > 5 * 1024 * 1024) {
    echo json_encode(['status' => 'error', 'message' => 'Ukuran file foto maksimal 5 MB.']);
    exit;
}

$ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$allowed = ['jpg', 'jpeg', 'png', 'webp'];

if (!in_array($ext, $allowed)) {
    echo json_encode(['status' => 'error', 'message' => 'Format tidak didukung. Gunakan JPG, PNG, atau WEBP.']);
    exit;
}

// Verifikasi gambar asli menggunakan getimagesize untuk cegah polyglot/webshell berkedok ekstensi gambar
$imgInfo = @getimagesize($file['tmp_name']);
if ($imgInfo === false) {
    echo json_encode(['status' => 'error', 'message' => 'Berkas gambar tidak valid atau rusak.']);
    exit;
}

$filename = 'profil_' . uniqid('', true) . '.' . $ext;
$dest = 'uploads/' . $filename;

if (move_uploaded_file($file['tmp_name'], $dest)) {
    // Hapus foto profil lama jika ada
    $stmt = mysqli_prepare($conn, "SELECT foto_profil FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($res);
    
    if ($row && !empty($row['foto_profil']) && file_exists('uploads/' . $row['foto_profil'])) {
        unlink('uploads/' . $row['foto_profil']);
    }

    // Update foto_profil baru
    $stmt_update = mysqli_prepare($conn, "UPDATE users SET foto_profil = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt_update, "si", $filename, $user_id);
    
    if (mysqli_stmt_execute($stmt_update)) {
        // Update session
        $_SESSION['foto_profil'] = $filename;
        echo json_encode(['status' => 'success', 'message' => 'Foto profil berhasil diperbarui', 'foto' => $filename]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Database error']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Gagal menyimpan file']);
}
?>
