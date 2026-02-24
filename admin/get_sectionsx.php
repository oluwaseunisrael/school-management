<?php
session_start();
include '../config/conn.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Check for POST or GET data
if (isset($_POST['class_id'])) {
    $class_id = intval($_POST['class_id']);
} elseif (isset($_GET['class_id'])) {
    $class_id = intval($_GET['class_id']);
} else {
    echo json_encode(['success' => false, 'message' => 'No class ID provided']);
    exit();
}

if ($class_id > 0) {
    $query = "SELECT id, section_name FROM sections WHERE class_id = ? AND status = 'active' ORDER BY section_name";
    $stmt = mysqli_prepare($conn, $query);
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $class_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        $sections = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $sections[] = [
                'id' => $row['id'],
                'section_name' => $row['section_name']
            ];
        }
        
        echo json_encode([
            'success' => true,
            'sections' => $sections
        ]);
        
        mysqli_stmt_close($stmt);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Database query failed'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid class ID'
    ]);
}

mysqli_close($conn);
?>