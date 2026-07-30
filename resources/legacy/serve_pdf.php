<?php
/**
 * serve_pdf.php — Proxy aman untuk membaca PDF tanpa bisa didownload.
 * 
 * - URL file PDF asli tidak pernah terekspos ke browser
 * - Semua request divalidasi via session (harus login)
 * - Header Content-Disposition: inline (bukan attachment)
 * - X-Frame-Options diizinkan hanya dari origin sendiri
 * - Tidak ada link langsung ke file
 */

session_start();

// ── 1. Cek autentikasi ──────────────────────────────────────────────────────
if (!isset($_SESSION['role'])) {
    http_response_code(403);
    exit('Akses ditolak. Silakan login terlebih dahulu.');
}

// ── 2. Ambil & validasi parameter id ───────────────────────────────────────
$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    exit('Parameter tidak valid.');
}

// ── 3. Ambil nama file dari database (jangan percaya input user) ────────────
include 'koneksi.php';

$stmt = mysqli_prepare($conn, "SELECT file_pdf FROM buku WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $filePdf);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

if (!$filePdf) {
    http_response_code(404);
    exit('Buku tidak ditemukan.');
}

// ── 4. Validasi path (cegah path traversal) ─────────────────────────────────
$filePdf  = basename($filePdf);               // hapus segala path traversal
$fullPath = __DIR__ . '/uploads/' . $filePdf;

if (!file_exists($fullPath) || pathinfo($fullPath, PATHINFO_EXTENSION) !== 'pdf') {
    http_response_code(404);
    exit('File PDF tidak ditemukan.');
}

// ── 5. Tambah jumlah_baca sekali per sesi per buku ──────────────────────────
$sessionKey = 'baca_' . $id;
if (!isset($_SESSION[$sessionKey])) {
    $_SESSION[$sessionKey] = true;
    $u = mysqli_prepare($conn, "UPDATE buku SET jumlah_baca = jumlah_baca + 1 WHERE id = ?");
    mysqli_stmt_bind_param($u, "i", $id);
    mysqli_stmt_execute($u);
    mysqli_stmt_close($u);
}

// ── 6. Kirim file dengan header anti-download ───────────────────────────────
$fileSize = filesize($fullPath);

header('Content-Type: application/pdf');

// inline = tampil di browser, bukan download
header('Content-Disposition: inline; filename="buku.pdf"');

// Blokir download via header (beberapa browser menghormati ini)
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

// Izinkan iframe hanya dari origin yang sama
header('X-Frame-Options: SAMEORIGIN');

// Content-Security-Policy: blokir download dari frame
header("Content-Security-Policy: default-src 'self'");

header('Content-Length: ' . $fileSize);

// Matikan output buffering agar file tidak disimpan di memori
if (ob_get_level()) ob_end_clean();

// Kirim file langsung
readfile($fullPath);
return;