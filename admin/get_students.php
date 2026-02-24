<?php
// get_students.php
session_start();
include '../config/conn.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode([]);
    exit();
}

$class_id = $_GET['class_id'] ?? 0;
$section_id = $_GET['section_id'] ?? 0;

$students = [];

if ($class_id > 0 && $section_id > 0) {
    $query = "SELECT id, roll_number, full_name FROM students 
              WHERE class = ? AND section = ? AND status = 'active' 
              ORDER BY roll_number";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 'ii', $class_id, $section_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    while ($row = mysqli_fetch_assoc($result)) {
        $students[] = $row;
    }
}

echo json_encode($students);
?>