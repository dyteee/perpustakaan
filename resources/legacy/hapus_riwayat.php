<?php
session_start();
header("Content-Type: application/json");
include 'koneksi.php';

if (!isset($_SESSION['role'])) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    return;
}

$role = $_SESSION['role'];
$user_id = intval($_SESSION['user_id']);

if ($role === 'admin') {
    $sql = "DELETE FROM log_baca";
    $result = mysqli_query($conn, $sql);
} else {
    $sql = "DELETE FROM log_baca WHERE user_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    $result = mysqli_stmt_execute($stmt);
}

if ($result) {
    echo json_encode(["status" => "success", "message" => "Semua riwayat bacaan telah dihapus."]);
} else {
    echo json_encode(["status" => "error", "message" => "Gagal menghapus riwayat: " . mysqli_error($conn)]);
}
?>
