<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    return;
}

$buku_id = intval($_POST['buku_id'] ?? 0);
if (!$buku_id) {
    echo json_encode(['status' => 'error', 'message' => 'ID buku tidak valid']);
    return;
}

if (empty($_FILES['pdfFile']['name'])) {
    echo json_encode(['status' => 'error', 'message' => 'File PDF tidak ditemukan']);
    return;
}

$ext = strtolower(pathinfo($_FILES['pdfFile']['name'], PATHINFO_EXTENSION));
if ($ext !== 'pdf') {
    echo json_encode(['status' => 'error', 'message' => 'File harus berformat PDF']);
    return;
}

// Gunakan koneksi.php dengan mysqli (sama seperti file lain)
include 'koneksi.php';

// Ambil nama file PDF lama
$stmt = mysqli_prepare($conn, "SELECT file_pdf FROM buku WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $buku_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$row) {
    echo json_encode(['status' => 'error', 'message' => 'Buku tidak ditemukan']);
    return;
}

$namaFileLama = $row['file_pdf'];
// Path absolut ke public/uploads/ agar file bisa diakses dari web
$uploadDir = rtrim(str_replace('resources/legacy', 'public/uploads', str_replace('\\', '/', __DIR__)), '/') . '/';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

$namaFileBaru = uniqid('pdf_') . '.pdf';
$targetPath   = $uploadDir . $namaFileBaru;

if (!move_uploaded_file($_FILES['pdfFile']['tmp_name'], $targetPath)) {
    echo json_encode(['status' => 'error', 'message' => 'Gagal menyimpan file PDF']);
    return;
}

// Hapus file lama jika ada
if ($namaFileLama && file_exists($uploadDir . $namaFileLama)) {
    @unlink($uploadDir . $namaFileLama);
}

// Update database
$stmt2 = mysqli_prepare($conn, "UPDATE buku SET file_pdf = ? WHERE id = ?");
mysqli_stmt_bind_param($stmt2, "si", $namaFileBaru, $buku_id);

if (mysqli_stmt_execute($stmt2)) {
    echo json_encode(['status' => 'success', 'message' => 'File PDF berhasil diperbarui']);
} else {
    // Rollback: hapus file baru yang sudah terupload
    @unlink($targetPath);
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . mysqli_error($conn)]);
}
mysqli_stmt_close($stmt2);