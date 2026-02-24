<?php
session_start();
include '../config/conn.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized access']);
    exit();
}

// Set JSON header
header('Content-Type: application/json');

if (isset($_GET['class_id']) && !empty($_GET['class_id'])) {
    $class_id = mysqli_real_escape_string($conn, $_GET['class_id']);
    
    $query = "SELECT id, section_name FROM sections WHERE class_id = '$class_id' AND status = 'active' ORDER BY section_name";
    $result = mysqli_query($conn, $query);
    
    $sections = [];
    while ($section = mysqli_fetch_assoc($result)) {
        $sections[] = $section;
    }
    
    echo json_encode($sections);
} else {
    echo json_encode([]);
}

mysqli_close($conn);
?>