<?php
session_start();
header('Content-Type: application/json');
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['status'=>'error','message'=>'Unauthorized']); exit;
}

$buku_id = intval($_POST['buku_id'] ?? 0);
if (!$buku_id) { echo json_encode(['status'=>'error','message'=>'ID buku tidak valid']); exit; }
if (empty($_FILES['coverFile']['name'])) { echo json_encode(['status'=>'error','message'=>'File cover tidak ditemukan']); exit; }

$allowed = ['jpg','jpeg','png','webp','gif'];
$ext = strtolower(pathinfo($_FILES['coverFile']['name'], PATHINFO_EXTENSION));
if (!in_array($ext, $allowed)) {
    echo json_encode(['status'=>'error','message'=>'Format file tidak didukung. Gunakan JPG, PNG, atau WEBP.']); exit;
}

include 'koneksi.php';

// Ambil nama cover lama
$stmt = mysqli_prepare($conn, "SELECT cover FROM buku WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $buku_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$row) { echo json_encode(['status'=>'error','message'=>'Buku tidak ditemukan']); exit; }

$namaLama = $row['cover'];
$uploadDir = 'uploads/';
$namaBaru = uniqid('cover_', true) . '.' . $ext;
$targetPath = $uploadDir . $namaBaru;

if (!move_uploaded_file($_FILES['coverFile']['tmp_name'], $targetPath)) {
    echo json_encode(['status'=>'error','message'=>'Gagal menyimpan file cover']); exit;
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