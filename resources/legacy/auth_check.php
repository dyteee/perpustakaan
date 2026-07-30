<?php
// File ini di-include oleh semua file PHP yang butuh autentikasi.
// Jangan panggil langsung dari browser.

session_start();

if (!isset($_SESSION['role'])) {
    header('Content-Type: application/json');
    echo json_encode(["status" => "error", "message" => "Unauthorized. Silakan login terlebih dahulu."]);
    return;
}

// Helper: cek apakah role yang login adalah salah satu dari $roles yang diizinkan
// Contoh: requireRole('admin') atau requireRole('admin','guru')
function requireRole(...$roles) {
    if (!in_array($_SESSION['role'], $roles)) {
        header('Content-Type: application/json');
        echo json_encode(["status" => "error", "message" => "Akses ditolak. Hanya untuk: " . implode(', ', $roles)]);
        return;
    }
}
?>