<?php
session_start();
header('Content-Type: application/json');
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    return;
}
include 'koneksi.php';
$id = intval($_POST['id'] ?? 0);

if ($id === 1 || $id === intval($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Tidak dapat menghapus akun admin utama atau akun Anda sendiri.']);
    return;
}

$stmt = mysqli_prepare($conn, "DELETE FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
if (mysqli_stmt_execute($stmt)) {
    echo json_encode(['status' => 'success', 'message' => 'Akun berhasil dihapus.']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Gagal menghapus akun.']);
}
?>
