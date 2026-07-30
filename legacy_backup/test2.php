<?php
include 'koneksi.php';
$res = mysqli_query($conn, "SHOW CREATE TABLE peminjaman");
$row = mysqli_fetch_assoc($res);
echo $row['Create Table'];
