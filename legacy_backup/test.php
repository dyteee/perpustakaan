<?php
include 'koneksi.php';
$res = mysqli_query($conn, "SELECT id, status FROM peminjaman ORDER BY id DESC LIMIT 5");
while ($row = mysqli_fetch_assoc($res)) {
    echo "ID " . $row['id'] . " status: '" . $row['status'] . "'\n";
}
