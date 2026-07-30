<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    return;
}

$denda = intval($_POST['denda_per_hari'] ?? 500);
if ($denda < 0) {
    echo json_encode(["status" => "error", "message" => "Harga tidak valid"]);
    return;
}

$settingsFile = __DIR__ . '/settings.json';
$set = [];
if (file_exists($settingsFile)) {
    $set = json_decode(file_get_contents($settingsFile), true);
}
$set['denda_per_hari'] = $denda;
file_put_contents($settingsFile, json_encode($set, JSON_PRETTY_PRINT));

echo json_encode(["status" => "success", "message" => "Harga denda berhasil diupdate"]);
