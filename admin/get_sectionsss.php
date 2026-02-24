<?php
// get_sectionss.php
include '../config/conn.php';

header('Content-Type: application/json');

if (isset($_GET['class_id'])) {
    $class_id = intval($_GET['class_id']);
    
    $query = "SELECT id, section_name FROM sections 
              WHERE class_id = $class_id AND status = 'active' 
              ORDER BY section_name";
    $result = mysqli_query($conn, $query);
    
    $sections = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $sections[] = $row;
    }
    
    echo json_encode($sections);
} else {
    echo json_encode([]);
}
?>