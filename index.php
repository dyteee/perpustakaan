<?php
/**
 * Perpustakaan Digital SMKN 1 Ketapang
 *
 * Redirect root requests to the public/ directory.
 * Standar Laravel untuk deployment di subfolder web server (seperti XAMPP htdocs).
 */

$uri = urldecode(
    parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/'
);

// Jika diakses langsung via direktori perpustakaan di browser
header('Location: public/', true, 302);
exit;

