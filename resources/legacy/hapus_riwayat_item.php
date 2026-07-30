<?php
session_start();
header("Content-Type: application/json");
include 'koneksi.php';

if (!isset($_SESSION['role'])) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    return;
}

if (!isset($_POST['id'])) {
    echo json_encode(["status" => "error", "message" => "ID tidak valid"]);
    return;
}

$id = intval($_POST['id']);
$user_id = intval($_SESSION['user_id']);
$role = $_SESSION['role'];

if ($role === 'admin') {
    // Admin bisa hapus apa saja
    $sql = "DELETE FROM log_baca WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
} else {
    // User hanya bisa hapus miliknya sendiri
    $sql = "DELETE FROM log_baca WHERE id = ? AND user_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $id, $user_id);
}

if (mysqli_stmt_execute($stmt)) {
    echo json_encode(["status" => "success", "message" => "Riwayat berhasil dihapus."]);
} else {
    echo json_encode(["status" => "error", "message" => "Gagal menghapus riwayat: " . mysqli_error($conn)]);
}
?>
