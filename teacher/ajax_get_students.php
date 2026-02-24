<?php
include '../config/conn.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$teacher_id = $_SESSION['user_id'];
$class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
$section_id = isset($_GET['section_id']) ? intval($_GET['section_id']) : 0;
$term_id = isset($_GET['term_id']) ? intval($_GET['term_id']) : 0;

if ($class_id <= 0 || $section_id <= 0 || $term_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit;
}

// Verify teacher has access to this class/section
$access_query = "SELECT c.id, c.class_name, s.section_name 
                FROM classes c 
                LEFT JOIN sections s ON c.id = s.class_id 
                WHERE (c.class_teacher_id = ? OR s.section_teacher_id = ?) 
                AND c.id = ? AND s.id = ? AND c.status = 'active' AND s.status = 'active' 
                LIMIT 1";
$access_stmt = $conn->prepare($access_query);
$access_stmt->bind_param("iiii", $teacher_id, $teacher_id, $class_id, $section_id);
$access_stmt->execute();
$access_result = $access_stmt->get_result();

if ($access_result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'No access to this class/section']);
    exit;
}

$access_data = $access_result->fetch_assoc();
$class_name = $access_data['class_name'];
$section_name = $access_data['section_name'];

// Get term name
$term_query = "SELECT term_name FROM terms WHERE id = ?";
$term_stmt = $conn->prepare($term_query);
$term_stmt->bind_param("i", $term_id);
$term_stmt->execute();
$term_result = $term_stmt->get_result();
$term_data = $term_result->fetch_assoc();
$term_name = $term_data ? $term_data['term_name'] : 'Unknown Term';

// Get students
$students_query = "SELECT id, student_id, full_name, roll_number 
                   FROM students 
                   WHERE class = ? AND section = ? AND status = 'active' 
                   ORDER BY roll_number";
$students_stmt = $conn->prepare($students_query);
$students_stmt->bind_param("ii", $class_id, $section_id);
$students_stmt->execute();
$students_result = $students_stmt->get_result();

$students = [];
while ($student = $students_result->fetch_assoc()) {
    // Check if student has released results for this term
    $results_query = "SELECT COUNT(*) as result_count 
                     FROM exam_results 
                     WHERE student_id = ? AND term_id = ? AND is_released = 1";
    $results_stmt = $conn->prepare($results_query);
    $results_stmt->bind_param("ii", $student['id'], $term_id);
    $results_stmt->execute();
    $results_result = $results_stmt->get_result();
    $results_data = $results_result->fetch_assoc();
    
    $student['has_results'] = $results_data['result_count'] > 0;
    $students[] = $student;
}

echo json_encode([
    'success' => true,
    'students' => $students,
    'class_name' => $class_name,
    'section_name' => $section_name,
    'term_name' => $term_name
]);
?>