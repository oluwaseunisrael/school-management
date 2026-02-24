<?php
include '../config/conn.php';
session_start();

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'teacher') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$teacher_id = $_SESSION['user_id'];
$class_id = $_GET['class_id'] ?? 0;
$section_id = $_GET['section_id'] ?? 0;
$term_id = $_GET['term_id'] ?? 0;
$date = $_GET['date'] ?? date('Y-m-d');

// Verify teacher access
$access_verified = false;

// Check class assignments
$class_check = $conn->prepare("SELECT c.id, c.class_name FROM classes c WHERE c.id = ? AND (c.class_teacher_id = ? OR c.id IN (SELECT class_id FROM sections WHERE section_teacher_id = ?)) AND c.status = 'active'");
$class_check->bind_param("iii", $class_id, $teacher_id, $teacher_id);
$class_check->execute();
$class_result = $class_check->get_result();

if ($class_result->num_rows > 0) {
    $access_verified = true;
    $class_info = $class_result->fetch_assoc();
}
$class_check->close();

// Check section assignments if not verified
if (!$access_verified) {
    $section_check = $conn->prepare("SELECT s.id, s.section_name, c.class_name, c.id as class_id FROM sections s JOIN classes c ON s.class_id = c.id WHERE s.id = ? AND s.section_teacher_id = ? AND s.status = 'active'");
    $section_check->bind_param("ii", $section_id, $teacher_id);
    $section_check->execute();
    $section_result = $section_check->get_result();
    
    if ($section_result->num_rows > 0) {
        $access_verified = true;
        $section_info = $section_result->fetch_assoc();
        $class_info = ['id' => $section_info['class_id'], 'class_name' => $section_info['class_name']];
    }
    $section_check->close();
}

if (!$access_verified) {
    echo json_encode(['success' => false, 'message' => 'You do not have access to this section']);
    exit();
}

// Get term info
$term_name = '';
if ($term_id > 0) {
    $term_query = $conn->prepare("SELECT term_name FROM terms WHERE id = ?");
    $term_query->bind_param("i", $term_id);
    $term_query->execute();
    $term_result = $term_query->get_result();
    if ($term_result->num_rows > 0) {
        $term_info = $term_result->fetch_assoc();
        $term_name = $term_info['term_name'];
    }
    $term_query->close();
}

// Get section info
$section_query = $conn->prepare("SELECT section_name FROM sections WHERE id = ?");
$section_query->bind_param("i", $section_id);
$section_query->execute();
$section_result = $section_query->get_result();
$section_info = $section_result->fetch_assoc();
$section_query->close();

// Get students
$students = [];
$students_query = $conn->prepare("SELECT id, student_id, full_name, roll_number FROM students WHERE class = ? AND section = ? AND status = 'active' ORDER BY roll_number");
$students_query->bind_param("ii", $class_id, $section_id);
$students_query->execute();
$students_result = $students_query->get_result();

while ($student = $students_result->fetch_assoc()) {
    $students[] = $student;
}
$students_query->close();

// Check existing attendance
$existing_attendance = [];
$attendance_exists = false;

if ($term_id > 0) {
    $attendance_check = $conn->prepare("SELECT student_id, status FROM attendance WHERE class_id = ? AND section_id = ? AND term_id = ? AND attendance_date = ?");
    $attendance_check->bind_param("iiis", $class_id, $section_id, $term_id, $date);
} else {
    $attendance_check = $conn->prepare("SELECT student_id, status FROM attendance WHERE class_id = ? AND section_id = ? AND attendance_date = ?");
    $attendance_check->bind_param("iis", $class_id, $section_id, $date);
}

$attendance_check->execute();
$attendance_result = $attendance_check->get_result();

if ($attendance_result->num_rows > 0) {
    $attendance_exists = true;
    while ($row = $attendance_result->fetch_assoc()) {
        $existing_attendance[$row['student_id']] = $row['status'];
    }
}
$attendance_check->close();

// Prepare response
$response = [
    'success' => true,
    'class_name' => $class_info['class_name'],
    'section_name' => $section_info['section_name'],
    'term_name' => $term_name,
    'term_id' => $term_id,
    'attendance_exists' => $attendance_exists,
    'students' => []
];

foreach ($students as $student) {
    $response['students'][] = [
        'id' => $student['id'],
        'student_id' => $student['student_id'],
        'full_name' => $student['full_name'],
        'roll_number' => $student['roll_number'],
        'attendance_status' => $existing_attendance[$student['id']] ?? 'present'
    ];
}

echo json_encode($response);
?>