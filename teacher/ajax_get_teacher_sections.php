<?php
include '../config/conn.php';

if (isset($_GET['class_id'])) {
    $class_id = intval($_GET['class_id']);
    
    // Get ALL sections for this class (NO teacher restriction)
    $query = "SELECT s.id, s.section_name 
              FROM sections s 
              WHERE s.class_id = ? 
              AND s.status = 'active' 
              ORDER BY s.section_name";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 'i', $class_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $sections = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $sections[] = $row;
    }
    
    echo json_encode($sections);
}
?>