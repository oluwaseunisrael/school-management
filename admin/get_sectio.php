<?php
include '../config/conn.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header('HTTP/1.1 401 Unauthorized');
    exit();
}

$class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
$sections = [];

if ($class_id > 0) {
    $query = "SELECT id, section_name FROM sections WHERE class_id = ? AND status = 'active' ORDER BY section_name";
    $stmt = mysqli_prepare($conn, $query);
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $class_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        while ($section = mysqli_fetch_assoc($result)) {
            $sections[] = $section;
        }
        mysqli_stmt_close($stmt);
    }
}

header('Content-Type: application/json');
echo json_encode($sections);
?>