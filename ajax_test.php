<?php
header('Content-Type: application/json');

echo json_encode([
    "success" => true,
    "method" => $_SERVER['REQUEST_METHOD'],
    "data" => $_REQUEST
]);
?>
