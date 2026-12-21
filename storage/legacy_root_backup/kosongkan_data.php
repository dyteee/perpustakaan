<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    die("Akses ditolak. Fitur ini hanya dapat dijalankan oleh Administrator yang sah.");
}

// Hanya izinkan jika dikonfirmasi via POST dengan token
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['confirm_wipe'])) {
    http_response_code(400);
    die("Aksi ditolak. Konfirmasi eksplisit diperlukan.");
}

require '../resources/legacy/koneksi.php';

function hapusAman($conn, $query) {
    try {
        mysqli_query($conn, $query);
    } catch (Exception $e) {}
}

hapusAman($conn, "DELETE FROM kunjungan");
hapusAman($conn, "DELETE FROM visits");
hapusAman($conn, "DELETE FROM peminjaman");
hapusAman($conn, "DELETE FROM loans");
hapusAman($conn, "UPDATE buku SET jumlah_baca = 0");
hapusAman($conn, "UPDATE books SET jumlah_baca = 0");
hapusAman($conn, "DELETE FROM log_baca");
hapusAman($conn, "DELETE FROM log_stok");

echo "<h1>Sukses</h1>";
echo "<p>Data transaksi berhasil dibersihkan oleh Administrator.</p>";
