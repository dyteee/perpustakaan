<?php
session_start();
header('Content-Type: application/json');
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    die(json_encode(["status" => "error", "message" => "Akses ditolak. Khusus admin."]));
}

include 'koneksi.php';
$res = mysqli_query($conn, 'SELECT * FROM log_baca LIMIT 5');
$rows = [];
while($row = mysqli_fetch_assoc($res)) {
    $rows[] = $row;
}
echo json_encode($rows, JSON_PRETTY_PRINT);
