<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['role'])) {
    echo json_encode(["status" => "error", "message" => "Not logged in"]);
    return;
}

include 'koneksi.php';

$user_id = intval($_SESSION['user_id']);
$today = date('Y-m-d');

$cek = mysqli_prepare($conn, "SELECT id FROM kunjungan WHERE user_id = ? AND tgl_kunjung = ?");
mysqli_stmt_bind_param($cek, "is", $user_id, $today);
mysqli_stmt_execute($cek);
mysqli_stmt_store_result($cek);

if (mysqli_stmt_num_rows($cek) > 0) {
    echo json_encode(["status" => "success", "checked_in" => true]);
} else {
    echo json_encode(["status" => "success", "checked_in" => false]);
}
mysqli_stmt_close($cek);
?>
