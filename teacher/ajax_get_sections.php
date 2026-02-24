<?php
include '../config/conn.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$teacher_id = $_SESSION['user_id'];
$class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;

if ($class_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid class ID']);
    exit;
}

// Verify teacher has access to this class
$access_query = "SELECT c.id 
                FROM classes c 
                LEFT JOIN sections s ON c.id = s.class_id 
                WHERE (c.class_teacher_id = ? OR s.section_teacher_id = ?) 
                AND c.id = ? AND c.status = 'active' 
                LIMIT 1";
$access_stmt = $conn->prepare($access_query);
$access_stmt->bind_param("iii", $teacher_id, $teacher_id, $class_id);
$access_stmt->execute();
$access_result = $access_stmt->get_result();

if ($access_result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'No access to this class']);
    exit;
}

// Get sections for this class that the teacher has access to
$sections_query = "SELECT s.id, s.section_name 
                  FROM sections s 
                  WHERE s.class_id = ? AND s.status = 'active' 
                  ORDER BY s.section_name";
$sections_stmt = $conn->prepare($sections_query);
$sections_stmt->bind_param("i", $class_id);
$sections_stmt->execute();
$sections_result = $sections_stmt->get_result();

$sections = [];
while ($section = $sections_result->fetch_assoc()) {
    $sections[] = $section;
}

echo json_encode(['success' => true, 'sections' => $sections]);
?>