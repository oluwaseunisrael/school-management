<?php
include '../config/conn.php';

header('Content-Type: application/json');

if (isset($_GET['class_id'])) {
    $class_id = intval($_GET['class_id']);
    
    $query = "SELECT id, section_name FROM sections WHERE class_id = ? AND status = 'active' ORDER BY section_name";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 'i', $class_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $sections = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $sections[] = $row;
    }
    
    echo json_encode($sections);
} else {
    echo json_encode([]);
}
?>