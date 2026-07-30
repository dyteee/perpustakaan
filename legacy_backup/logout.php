<?php
// logout.php — hancurkan session di sisi server
session_start();
session_unset();
session_destroy();

header('Content-Type: application/json');
echo json_encode(["status" => "success"]);
?>