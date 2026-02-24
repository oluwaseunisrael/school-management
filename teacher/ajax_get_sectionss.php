<?php
session_start();
require_once '../config/conn.php';

$class_id = intval($_GET['class_id']);
$teacher_id = intval($_GET['teacher_id']);

// Get sections where teacher is section teacher
$query = "SELECT s.id, s.section_name 
          FROM sections s 
          WHERE s.class_id = ? AND s.section_teacher_id = ? AND s.status = 'active'";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $class_id, $teacher_id);
$stmt->execute();
$result = $stmt->get_result();

$sections = [];
while ($row = $result->fetch_assoc()) {
    $sections[] = $row;
}

echo json_encode(['success' => true, 'sections' => $sections]);
?>