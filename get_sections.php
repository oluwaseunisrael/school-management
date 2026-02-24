<?php
session_start();
include 'config/conn.php';

$class_id = $_GET['class_id'] ?? 0;
$sections = [];

if ($class_id > 0) {
    // Check if the class exists
    $class_check = "SELECT id FROM classes WHERE id = $class_id AND status = 'active'";
    $class_result = mysqli_query($conn, $class_check);
    
    if (mysqli_num_rows($class_result) > 0) {
        $query = "SELECT id, section_name FROM sections WHERE class_id = $class_id AND status = 'active' ORDER BY section_name";
        $result = mysqli_query($conn, $query);
        
        while ($row = mysqli_fetch_assoc($result)) {
            $sections[] = [
                'id' => $row['id'],
                'section_name' => $row['section_name']
            ];
        }
    }
}

header('Content-Type: application/json');
echo json_encode(['sections' => $sections]);
?>