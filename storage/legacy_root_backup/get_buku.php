<?php
session_start();
header("Content-Type: application/json");

if (!isset($_SESSION['role'])) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

include 'koneksi.php';

$where = [];
$params = [];
$types = "";

// Filter kategori
if (!empty($_GET['kategori']) && $_GET['kategori'] !== 'semua') {
    $where[] = "kategori = ?";
    $params[] = $_GET['kategori'];
    $types .= "s";
}

// Filter stok
if (!empty($_GET['stok']) && $_GET['stok'] === 'tersedia') {
    $where[] = "stok > 0";
}

// Search keyword
if (!empty($_GET['q'])) {
    $where[] = "(judul LIKE ? OR penulis LIKE ?)";
    $kw = '%'.$_GET['q'].'%';
    $params[] = $kw;
    $params[] = $kw;
    $types .= "ss";
}

$sql = "SELECT id, judul, penulis, kategori, file_pdf, cover, jumlah_baca, stok, created_at FROM buku";
if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY id DESC";

if (!empty($params)) {
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $result = mysqli_query($conn, $sql);
}

if (!$result) {
    echo json_encode(["status" => "error", "message" => mysqli_error($conn)]);
    exit;
}

$buku = [];
while ($row = mysqli_fetch_assoc($result)) {
    $buku[] = $row;
}

echo json_encode($buku);
