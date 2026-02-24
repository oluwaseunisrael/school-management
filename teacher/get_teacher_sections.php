<?php
include '../config/conn.php';

$class_id = intval($_GET['class_id']);
$teacher_id = intval($_GET['teacher_id']);

// Get sections that this teacher teaches for the selected class
$query = "SELECT DISTINCT s.id, s.section_name 
          FROM sections s 
          JOIN class_schedules cs ON s.id = cs.section_id 
          WHERE cs.teacher_id = ? 
          AND cs.class_id = ? 
          AND s.status = 'active' 
          ORDER BY s.section_name";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, 'ii', $teacher_id, $class_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$sections = [];
while ($row = mysqli_fetch_assoc($result)) {
    $sections[] = $row;
}

header('Content-Type: application/json');
echo json_encode($sections);

mysqli_close($conn);
?>