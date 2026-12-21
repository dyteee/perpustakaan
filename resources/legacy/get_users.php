<?php
session_start();
header('Content-Type: application/json');
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode([]);
    exit;
}
include 'koneksi.php';
require_once __DIR__ . '/member_code_helper.php';
ensureKodeAnggotaColumn($conn);

$res = mysqli_query($conn, "SELECT id, kode_anggota, username, email, role, nisn, nis, jurusan, kelas, tempat_lahir, tanggal_lahir, foto_profil FROM users ORDER BY role, username");
$users = [];
while ($row = mysqli_fetch_assoc($res)) {
    $row['member_code'] = formatMemberCodeFromRow($row);
    $users[] = $row;
}
echo json_encode($users);
?>
