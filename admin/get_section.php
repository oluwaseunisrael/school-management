<?php
include '../config/conn.php';

if (isset($_GET['class_id'])) {
    $class_id = mysqli_real_escape_string($conn, $_GET['class_id']);
    
    $sections_query = "SELECT id, section_name FROM sections 
                       WHERE class_id = $class_id AND status = 'active' 
                       ORDER BY section_name";
    $sections_result = mysqli_query($conn, $sections_query);
    
    $sections = [];
    while ($section = mysqli_fetch_assoc($sections_result)) {
        $sections[] = $section;
    }
    
    header('Content-Type: application/json');
    echo json_encode($sections);
}
?>