<?php
include '../config/conn.php';
session_start();

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'teacher') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$teacher_id = $_SESSION['user_id'];

// Get parameters
$class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
$section_id = isset($_GET['section_id']) ? intval($_GET['section_id']) : 0;
$term_id = isset($_GET['term_id']) ? intval($_GET['term_id']) : 0;
$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

// Verify parameters
if ($class_id <= 0 || $section_id <= 0 || empty($date)) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit();
}

// Verify teacher access
$access_verified = false;

// Check class assignments
$class_check = $conn->prepare("SELECT id, class_name FROM classes WHERE id = ? AND (class_teacher_id = ? OR id IN (SELECT class_id FROM sections WHERE section_teacher_id = ?)) AND status = 'active'");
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

// Get section info
$section_query = $conn->prepare("SELECT section_name FROM sections WHERE id = ?");
$section_query->bind_param("i", $section_id);
$section_query->execute();
$section_result = $section_query->get_result();
$section_info = $section_result->fetch_assoc();
$section_query->close();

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

// Get attendance records
$attendance_records = [];
$attendance_stats = ['total' => 0, 'present' => 0, 'absent' => 0, 'late' => 0, 'half_day' => 0];

if ($term_id > 0) {
    $attendance_query = "SELECT a.*, s.full_name, s.student_id, s.roll_number, 
                         TIME(a.recorded_at) as recorded_time
                         FROM attendance a
                         JOIN students s ON a.student_id = s.id
                         WHERE a.class_id = ? 
                         AND a.section_id = ?
                         AND a.term_id = ?
                         AND a.attendance_date = ?
                         ORDER BY s.roll_number";
    $attendance_stmt = $conn->prepare($attendance_query);
    $attendance_stmt->bind_param("iiis", $class_id, $section_id, $term_id, $date);
} else {
    $attendance_query = "SELECT a.*, s.full_name, s.student_id, s.roll_number,
                         TIME(a.recorded_at) as recorded_time
                         FROM attendance a
                         JOIN students s ON a.student_id = s.id
                         WHERE a.class_id = ? 
                         AND a.section_id = ?
                         AND a.attendance_date = ?
                         ORDER BY s.roll_number";
    $attendance_stmt = $conn->prepare($attendance_query);
    $attendance_stmt->bind_param("iis", $class_id, $section_id, $date);
}

$attendance_stmt->execute();
$attendance_result = $attendance_stmt->get_result();

while ($record = $attendance_result->fetch_assoc()) {
    $attendance_records[] = $record;
    
    // Update stats
    $attendance_stats['total']++;
    switch ($record['status']) {
        case 'present':
            $attendance_stats['present']++;
            break;
        case 'absent':
            $attendance_stats['absent']++;
            break;
        case 'late':
            $attendance_stats['late']++;
            break;
        case 'half_day':
            $attendance_stats['half_day']++;
            break;
    }
}
$attendance_stmt->close();

// Prepare response
$response = [
    'success' => true,
    'class_name' => $class_info['class_name'],
    'section_name' => $section_info['section_name'],
    'term_name' => $term_name,
    'attendance_stats' => $attendance_stats,
    'attendance' => $attendance_records
];

echo json_encode($response);
?>