<?php
session_start();
$_SESSION['role'] = 'siswa';
$_SESSION['user_id'] = 82;
$_SESSION['username'] = 'dayat';
$_POST['buku_id'] = 17;

ob_start();
include 'pinjam_buku.php';
$output = ob_get_clean();

echo $output;
