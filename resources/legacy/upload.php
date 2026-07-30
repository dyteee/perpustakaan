<?php
session_start();
header('Content-Type: application/json');

// Hanya admin & guru yang boleh upload
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'guru'])) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    return;
}

include 'koneksi.php';
include 'google_books_helper.php';

$judul       = trim($_POST['judul']       ?? '');
$penulis     = trim($_POST['penulis']     ?? '');
$kategori    = trim($_POST['kategori']    ?? 'Umum');
$stok        = max(0, intval($_POST['stok'] ?? 1));
$isbn        = trim($_POST['isbn']        ?? '');
$penerbit    = trim($_POST['penerbit']    ?? '');
$call_number = trim($_POST['call_number'] ?? '');

if (!$judul || !$penulis) {
    echo json_encode(["status" => "error", "message" => "Judul & penulis wajib diisi!"]);
    return;
}

if (empty($_FILES['pdfFile']['tmp_name'])) {
    echo json_encode(["status" => "error", "message" => "File PDF wajib diunggah!"]);
    return;
}

// Path absolut ke public/uploads/ agar file bisa diakses dari web
$folder = rtrim(str_replace('resources/legacy', 'public/uploads', str_replace('\\', '/', __DIR__)), '/') . '/';
if (!is_dir($folder)) mkdir($folder, 0755, true);

// Validasi & upload PDF
$pdfExt = strtolower(pathinfo($_FILES['pdfFile']['name'], PATHINFO_EXTENSION));
if ($pdfExt !== 'pdf') {
    echo json_encode(["status" => "error", "message" => "File harus berformat PDF!"]);
    return;
}
$newPdfName = uniqid('pdf_', true) . ".pdf";

if (!move_uploaded_file($_FILES['pdfFile']['tmp_name'], $folder . $newPdfName)) {
    echo json_encode(["status" => "error", "message" => "Gagal upload file PDF!"]);
    return;
}

// Upload cover (opsional)
$newCoverName = '';
if (!empty($_FILES['coverFile']['tmp_name'])) {
    $coverExt = strtolower(pathinfo($_FILES['coverFile']['name'], PATHINFO_EXTENSION));
    $allowed  = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    if (in_array($coverExt, $allowed)) {
        $newCoverName = uniqid('cover_', true) . "." . $coverExt;
        move_uploaded_file($_FILES['coverFile']['tmp_name'], $folder . $newCoverName);
    }
}

// Fetch dari Google Books API jika tidak ada cover yang diunggah
if (empty($newCoverName)) {
    $newCoverName = fetchGoogleBooksCover($judul, $isbn, $folder);
}

// Simpan ke database
// Pastikan kolom baru ada
$cekKolom = mysqli_query($conn, "SHOW COLUMNS FROM buku LIKE 'isbn'");
if (mysqli_num_rows($cekKolom) === 0) {
    mysqli_query($conn, "ALTER TABLE buku ADD COLUMN isbn VARCHAR(20) DEFAULT ''");
    mysqli_query($conn, "ALTER TABLE buku ADD COLUMN penerbit VARCHAR(200) DEFAULT ''");
}
$cekKolom2 = mysqli_query($conn, "SHOW COLUMNS FROM buku LIKE 'call_number'");
if (mysqli_num_rows($cekKolom2) === 0) {
    mysqli_query($conn, "ALTER TABLE buku ADD COLUMN call_number VARCHAR(100) DEFAULT '' AFTER id");
}

$sql  = "INSERT INTO buku (call_number, judul, penulis, kategori, file_pdf, cover, jumlah_baca, stok, isbn, penerbit) VALUES (?, ?, ?, ?, ?, ?, 0, ?, ?, ?)";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ssssssiss", $call_number, $judul, $penulis, $kategori, $newPdfName, $newCoverName, $stok, $isbn, $penerbit);

if (mysqli_stmt_execute($stmt)) {
    echo json_encode([
        "status"  => "success",
        "message" => "Buku \"$judul\" berhasil ditambahkan! Stok awal: $stok"
    ]);
} else {
    if (file_exists($folder . $newPdfName)) unlink($folder . $newPdfName);
    if ($newCoverName && file_exists($folder . $newCoverName)) unlink($folder . $newCoverName);
    echo json_encode(["status" => "error", "message" => "Database error: " . mysqli_error($conn)]);
}
mysqli_stmt_close($stmt);