<?php
session_start();
header('Content-Type: application/json');
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode([]);
    return;
}
include 'koneksi.php';
$res = mysqli_query($conn, "SELECT username, role, jurusan, kelas, tgl_kunjung, created_at FROM kunjungan WHERE role != 'admin' ORDER BY created_at DESC LIMIT 100");
$data = [];
while ($row = mysqli_fetch_assoc($res)) {
    $row['created_at'] = date('d M Y', strtotime($row['created_at']));
    $data[] = $row;
}
echo json_encode($data);
?>
