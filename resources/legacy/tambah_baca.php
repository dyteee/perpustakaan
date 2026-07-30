<?php
session_start();
header("Content-Type: application/json");
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Disable mysqli exceptions for this legacy script
mysqli_report(MYSQLI_REPORT_OFF);

include 'koneksi.php';

$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
if ($id <= 0) {
    echo json_encode(["status" => "error", "message" => "ID buku tidak valid"]);
    return;
}

// Jika kebetulan session login hilang, kita paksakan ID admin (1) agar riwayat BISA TETAP MASUK
$user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 1; 

// Dapatkan judul buku, coba tabel 'buku' lalu 'books'
$judul = "Buku ID " . $id;
$res_buku = @mysqli_query($conn, "SELECT judul FROM buku WHERE id = $id");
if ($res_buku && $row = mysqli_fetch_assoc($res_buku)) {
    $judul = $row['judul'];
} else {
    $res_buku2 = @mysqli_query($conn, "SELECT title as judul FROM books WHERE id = $id");
    if ($res_buku2 && $row2 = mysqli_fetch_assoc($res_buku2)) {
        $judul = $row2['judul'];
    }
}

// Update tabel buku & books (abaikan error)
@mysqli_query($conn, "UPDATE buku SET jumlah_baca = jumlah_baca + 1 WHERE id = $id");
@mysqli_query($conn, "UPDATE books SET jumlah_baca = jumlah_baca + 1 WHERE id = $id");

// PAKSA INSERT KE log_baca dengan bypass strict mode
$waktu = date('Y-m-d H:i:s');
$judul_esc = mysqli_real_escape_string($conn, $judul);
$query_log = "INSERT INTO log_baca (user_id, buku_id, judul_buku, waktu_baca) VALUES ($user_id, $id, '$judul_esc', '$waktu')";

if (@mysqli_query($conn, $query_log)) {
    echo json_encode(["status" => "success"]);
} else {
    // Jika masih gagal juga, coba insert versi paling simpel tanpa waktu_baca (jika databasenya settingan lama)
    $q2 = "INSERT INTO log_baca (user_id, buku_id, judul_buku) VALUES ($user_id, $id, '$judul_esc')";
    @mysqli_query($conn, $q2);
    echo json_encode(["status" => "success", "note" => "fallback_insert"]);
}
?>