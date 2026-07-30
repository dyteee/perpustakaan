<?php
include 'koneksi.php';
$res = mysqli_query($conn, 'SELECT * FROM log_baca LIMIT 5');
$rows = [];
while($row = mysqli_fetch_assoc($res)) {
    $rows[] = $row;
}
echo json_encode($rows, JSON_PRETTY_PRINT);
?>
