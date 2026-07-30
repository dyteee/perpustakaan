<?php
session_start();
header('Content-Type: application/json');
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['status'=>'error','message'=>'Unauthorized']); return;
}

$buku_id = intval($_POST['buku_id'] ?? 0);
if (!$buku_id) { echo json_encode(['status'=>'error','message'=>'ID buku tidak valid']); return; }
if (empty($_FILES['coverFile']['name'])) { echo json_encode(['status'=>'error','message'=>'File cover tidak ditemukan']); return; }

$allowed = ['jpg','jpeg','png','webp','gif'];
$ext = strtolower(pathinfo($_FILES['coverFile']['name'], PATHINFO_EXTENSION));
if (!in_array($ext, $allowed)) {
    echo json_encode(['status'=>'error','message'=>'Format file tidak didukung. Gunakan JPG, PNG, atau WEBP.']); return;
}

include 'koneksi.php';

// Ambil nama cover lama
$stmt = mysqli_prepare($conn, "SELECT cover FROM buku WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $buku_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$row) { echo json_encode(['status'=>'error','message'=>'Buku tidak ditemukan']); return; }

$namaLama = $row['cover'];
// Path absolut ke public/uploads/ agar file bisa diakses dari web
$uploadDir = rtrim(str_replace('resources/legacy', 'public/uploads', str_replace('\\', '/', __DIR__)), '/') . '/';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
$namaBaru   = uniqid('cover_', true) . '.' . $ext;
$targetPath = $uploadDir . $namaBaru;

if (!move_uploaded_file($_FILES['coverFile']['tmp_name'], $targetPath)) {
    echo json_encode(['status'=>'error','message'=>'Gagal menyimpan file cover']); return;
}

// Hapus cover lama jika ada
if ($namaLama && trim($namaLama) !== '' && file_exists($uploadDir . $namaLama)) {
    @unlink($uploadDir . $namaLama);
}

$stmt2 = mysqli_prepare($conn, "UPDATE buku SET cover = ? WHERE id = ?");
mysqli_stmt_bind_param($stmt2, "si", $namaBaru, $buku_id);

if (mysqli_stmt_execute($stmt2)) {
    echo json_encode(['status'=>'success','message'=>'Cover buku berhasil diperbarui']);
} else {
    // Rollback: hapus file baru yang sudah terupload
    @unlink($targetPath);
    echo json_encode(['status'=>'error','message'=>'Database error: ' . mysqli_error($conn)]);
}
mysqli_stmt_close($stmt2);