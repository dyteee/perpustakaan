<?php
session_start();
header('Content-Type: application/json');
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode([]);
    exit;
}
include 'koneksi.php';
$res = mysqli_query($conn, "SELECT id, username, email, role, nisn, nis, jurusan, kelas, foto_profil FROM users ORDER BY role, username");
$users = [];
while ($row = mysqli_fetch_assoc($res)) {
    $users[] = $row;
}
echo json_encode($users);
?>
