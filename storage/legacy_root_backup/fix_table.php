<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    die("Akses ditolak. Khusus admin.");
}
include 'koneksi.php';

// Cek apakah tabel log_baca ada
$check = mysqli_query($conn, "SHOW TABLES LIKE 'log_baca'");
if (mysqli_num_rows($check) == 0) {
    // Buat tabel jika belum ada
    $sql = "CREATE TABLE `log_baca` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `user_id` int(11) NOT NULL,
      `buku_id` int(11) NOT NULL,
      `judul_buku` varchar(255) DEFAULT NULL,
      `waktu_baca` datetime DEFAULT current_timestamp(),
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
    mysqli_query($conn, $sql);
    echo "Tabel log_baca berhasil dibuat.";
} else {
    // Cek apakah ada kolom id
    $columns = mysqli_query($conn, "SHOW COLUMNS FROM `log_baca` LIKE 'id'");
    if (mysqli_num_rows($columns) == 0) {
        // Tambahkan kolom id jika belum ada
        mysqli_query($conn, "ALTER TABLE `log_baca` ADD `id` INT(11) NOT NULL AUTO_INCREMENT FIRST, ADD PRIMARY KEY (`id`) ");
        echo "Kolom id berhasil ditambahkan ke log_baca.";
    } else {
        echo "Tabel log_baca sudah benar.";
    }
}
?>
