<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    return;
}

include 'koneksi.php';

$user_id = $_SESSION['user_id'];

if (!isset($_FILES['foto_profil']) || $_FILES['foto_profil']['error'] !== UPLOAD_ERR_OK) {
    $err = $_FILES['foto_profil']['error'] ?? 'No File';
    echo json_encode(['status' => 'error', 'message' => 'Gagal mengunggah gambar. Kode error: ' . $err]);
    return;
}

$file = $_FILES['foto_profil'];
$ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$allowed = ['jpg', 'jpeg', 'png', 'webp'];

if (!in_array($ext, $allowed)) {
    echo json_encode(['status' => 'error', 'message' => 'Format tidak didukung. Gunakan JPG, PNG, atau WEBP.']);
    return;
}

$filename = 'profil_' . uniqid() . '.' . $ext;
$upload_dir = __DIR__ . '/../../public/uploads/';

if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

$dest = $upload_dir . $filename;

if (move_uploaded_file($file['tmp_name'], $dest)) {
    // Hapus foto profil lama jika ada
    $stmt = mysqli_prepare($conn, "SELECT foto_profil FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($res);
    
    if ($row && !empty($row['foto_profil']) && file_exists($upload_dir . $row['foto_profil'])) {
        unlink($upload_dir . $row['foto_profil']);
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
