<?php
include 'koneksi.php';
$sql = "ALTER TABLE peminjaman MODIFY COLUMN status ENUM('dipinjam', 'dikembalikan', 'terlambat', 'menunggu_pinjam', 'menunggu_kembali', 'ditolak_pinjam', 'ditolak_kembali') DEFAULT 'dipinjam'";
if (mysqli_query($conn, $sql)) {
    echo "Success altering table.\n";
} else {
    echo "Error: " . mysqli_error($conn) . "\n";
}

// Update the existing empty statuses back to 'menunggu_pinjam' for testing
$sql_update = "UPDATE peminjaman SET status = 'menunggu_pinjam' WHERE status = '' OR status IS NULL";
mysqli_query($conn, $sql_update);
echo "Updated empty statuses.\n";
