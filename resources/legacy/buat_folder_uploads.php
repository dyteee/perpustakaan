<?php
// Script untuk membuat folder uploads & assets (bisa dijalankan langsung tanpa login)

$folders = ["uploads", "assets"];

foreach ($folders as $folder) {
    if (!is_dir($folder)) {
        if (mkdir($folder, 0755, true)) {
            echo "✅ Folder '$folder' berhasil dibuat!<br>";
        } else {
            echo "❌ Gagal membuat folder '$folder'. Buat manual di: " . __DIR__ . "/$folder/<br>";
        }
    } else {
        echo "✅ Folder '$folder' sudah ada!<br>";
    }
}

// Buat .htaccess di uploads
if (is_dir("uploads")) {
    file_put_contents("uploads/.htaccess", "php_flag engine off\nOptions -Indexes\n");
    echo "✅ File .htaccess dibuat di uploads.<br>";
}
echo "<br><a href='index.html'>Kembali ke aplikasi</a>";
?>