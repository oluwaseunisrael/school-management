<?php
include '../config/conn.php';

if (isset($_GET['class_id']) && isset($_GET['teacher_id'])) {
    $class_id = intval($_GET['class_id']);
    $teacher_id = intval($_GET['teacher_id']);
    
    // Only return sections that this teacher teaches for the selected class
    $query = "SELECT DISTINCT s.id, s.section_name 
              FROM sections s 
              JOIN class_schedules cs ON s.id = cs.section_id 
              WHERE s.class_id = $class_id 
              AND cs.teacher_id = $teacher_id 
              AND s.status = 'active' 
              ORDER BY s.section_name";
    
    $result = mysqli_query($conn, $query);
    $sections = [];
    
    while ($row = mysqli_fetch_assoc($result)) {
        $sections[] = $row;
    }
    
    header('Content-Type: application/json');
    echo json_encode($sections);
}
?>