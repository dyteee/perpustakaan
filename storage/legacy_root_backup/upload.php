<?php
session_start();
header('Content-Type: application/json');

// Hanya admin & guru yang boleh upload
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'guru'])) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

include 'koneksi.php';

$judul       = trim($_POST['judul']       ?? '');
$penulis     = trim($_POST['penulis']     ?? '');
$kategori    = trim($_POST['kategori']    ?? 'Umum');
$stok        = max(0, intval($_POST['stok'] ?? 1));
$isbn        = trim($_POST['isbn']        ?? '');
$tahun_terbit = intval($_POST['tahun_terbit'] ?? 0) ?: null;
$penerbit    = trim($_POST['penerbit']    ?? '');

if (!$judul || !$penulis) {
    echo json_encode(["status" => "error", "message" => "Judul & penulis wajib diisi!"]);
    exit;
}

if (empty($_FILES['pdfFile']['tmp_name'])) {
    echo json_encode(["status" => "error", "message" => "File PDF wajib diunggah!"]);
    exit;
}

$folder = "uploads/";
if (!is_dir($folder)) mkdir($folder, 0755, true);

// Validasi ukuran PDF (maks 100MB)
if ($_FILES['pdfFile']['size'] > 100 * 1024 * 1024) {
    echo json_encode(["status" => "error", "message" => "Ukuran file PDF maksimal 100 MB!"]);
    exit;
}

// Validasi & upload PDF
$pdfExt = strtolower(pathinfo($_FILES['pdfFile']['name'], PATHINFO_EXTENSION));
if ($pdfExt !== 'pdf') {
    echo json_encode(["status" => "error", "message" => "File harus berformat PDF!"]);
    exit;
}

// Verifikasi Magic Bytes PDF (%PDF-)
$handle = @fopen($_FILES['pdfFile']['tmp_name'], 'rb');
$header = $handle ? fread($handle, 5) : '';
if ($handle) fclose($handle);
if ($header !== '%PDF-') {
    echo json_encode(["status" => "error", "message" => "File bukan format PDF yang valid!"]);
    exit;
}

$newPdfName = uniqid('pdf_', true) . ".pdf";

if (!move_uploaded_file($_FILES['pdfFile']['tmp_name'], $folder . $newPdfName)) {
    echo json_encode(["status" => "error", "message" => "Gagal upload file PDF!"]);
    exit;
}

// Upload cover (opsional)
$newCoverName = '';
if (!empty($_FILES['coverFile']['tmp_name'])) {
    if ($_FILES['coverFile']['size'] > 5 * 1024 * 1024) {
        echo json_encode(["status" => "error", "message" => "Ukuran cover maksimal 5 MB!"]);
        exit;
    }
    $coverExt = strtolower(pathinfo($_FILES['coverFile']['name'], PATHINFO_EXTENSION));
    $allowed  = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $imgInfo  = @getimagesize($_FILES['coverFile']['tmp_name']);
    if (in_array($coverExt, $allowed) && $imgInfo !== false) {
        $newCoverName = uniqid('cover_', true) . "." . $coverExt;
        move_uploaded_file($_FILES['coverFile']['tmp_name'], $folder . $newCoverName);
    }
}

// Simpan ke database
$sql  = "INSERT INTO buku (judul, penulis, kategori, file_pdf, cover, jumlah_baca, stok, isbn, tahun_terbit, penerbit) VALUES (?, ?, ?, ?, ?, 0, ?, ?, ?, ?)";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "sssssiiss", $judul, $penulis, $kategori, $newPdfName, $newCoverName, $stok, $isbn, $tahun_terbit, $penerbit);

if (mysqli_stmt_execute($stmt)) {
    echo json_encode([
        "status"  => "success",
        "message" => "Buku \"$judul\" berhasil ditambahkan! Stok awal: $stok"
    ]);
} else {
    if (file_exists($folder . $newPdfName)) unlink($folder . $newPdfName);
    if ($newCoverName && file_exists($folder . $newCoverName)) unlink($folder . $newCoverName);
    error_log("Database error in upload.php: " . mysqli_error($conn));
    echo json_encode(["status" => "error", "message" => "Terjadi kesalahan saat menyimpan data buku."]);
}
mysqli_stmt_close($stmt);