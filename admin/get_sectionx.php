<?php
// get_sectionx.php
include '../config/conn.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['class_id'])) {
    $class_id = intval($_POST['class_id']);
    
    $sections = [];
    
    // Check if sections table has status column
    $checkColumn = mysqli_query($conn, "SHOW COLUMNS FROM sections LIKE 'status'");
    $hasStatusColumn = mysqli_num_rows($checkColumn) > 0;
    
    if ($hasStatusColumn) {
        $query = "SELECT `id`, `section_name` FROM `sections` 
                  WHERE `class_id` = ? AND `status` = 'active' 
                  ORDER BY `section_name`";
    } else {
        $query = "SELECT `id`, `section_name` FROM `sections` 
                  WHERE `class_id` = ? 
                  ORDER BY `section_name`";
    }
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $class_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    while ($row = mysqli_fetch_assoc($result)) {
        $sections[] = $row;
    }
    
    if (count($sections) > 0) {
        echo json_encode([
            'success' => true,
            'sections' => $sections,
            'hasStatusColumn' => $hasStatusColumn
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'No sections found for this class',
            'hasStatusColumn' => $hasStatusColumn
        ]);
    }
    
    mysqli_stmt_close($stmt);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request'
    ]);
}

mysqli_close($conn);
?>