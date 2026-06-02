<?php
// koneksi.php — hanya koneksi database, TANPA cek session
// Cek session dilakukan di masing-masing file yang membutuhkan

$host = "localhost";
$user = "root";
$pass = "";
$db   = "perpustakaan";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    header('Content-Type: application/json');
    die(json_encode(["status" => "error", "message" => "Koneksi gagal: " . mysqli_connect_error()]));
}

mysqli_set_charset($conn, "utf8");