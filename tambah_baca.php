<?php
session_start();
header("Content-Type: application/json");

if (!isset($_SESSION['role'])) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "Metode tidak valid"]);
    exit;
}

$id = intval($_POST['id'] ?? 0);
if ($id <= 0) {
    echo json_encode(["status" => "error", "message" => "ID buku tidak valid"]);
    exit;
}

$user_id = intval($_SESSION['user_id'] ?? 0);
$username = $_SESSION['username'] ?? '';

// Dapatkan judul buku
$judul = "";
$stmt_buku = mysqli_prepare($conn, "SELECT judul FROM buku WHERE id = ?");
mysqli_stmt_bind_param($stmt_buku, "i", $id);
mysqli_stmt_execute($stmt_buku);
$res_buku = mysqli_stmt_get_result($stmt_buku);
if ($row = mysqli_fetch_assoc($res_buku)) {
    $judul = $row['judul'];
}

$stmt = mysqli_prepare($conn, "UPDATE buku SET jumlah_baca = jumlah_baca + 1 WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);

if (mysqli_stmt_execute($stmt)) {
    // Insert log_baca
    if ($user_id > 0 && $judul !== "") {
        $stmt_log = mysqli_prepare($conn, "INSERT INTO log_baca (user_id, buku_id, judul_buku) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt_log, "iis", $user_id, $id, $judul);
        mysqli_stmt_execute($stmt_log);
    }
    echo json_encode(["status" => "success"]);
} else {
    echo json_encode(["status" => "error", "message" => mysqli_error($conn)]);
}
mysqli_stmt_close($stmt);