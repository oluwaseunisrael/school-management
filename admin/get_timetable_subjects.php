<?php
include '../config/conn.php';

$class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
$section_id = isset($_GET['section_id']) ? intval($_GET['section_id']) : 0;

// Get current active term from database
$term_query = "SELECT * FROM terms WHERE status = 'active' LIMIT 1";
$term_result = mysqli_query($conn, $term_query);

if (!$term_result || mysqli_num_rows($term_result) == 0) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'No active term found. Please set an active term first.'
    ]);
    exit();
}

$current_term = mysqli_fetch_assoc($term_result);
$current_term_id = $current_term['id'];
$academic_year = $current_term['academic_year'];
$current_term_name = $current_term['term_name'];

// Build query to get subjects for this class/section in current term and year
$query = "SELECT DISTINCT s.id, s.subject_name 
          FROM class_schedules cs 
          JOIN subjects s ON cs.subject_id = s.id 
          WHERE cs.class_id = ? 
          AND cs.section_id = ?
          AND cs.term_id = ?
          AND cs.academic_year = ?
          AND s.status = 'active'
          AND cs.status = 'active'
          ORDER BY s.subject_name";

$params = [$class_id, $section_id, $current_term_id, $academic_year];
$types = "iiis";

$stmt = mysqli_prepare($conn, $query);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $subjects = [];
    
    while ($row = mysqli_fetch_assoc($result)) {
        $subjects[] = [
            'id' => $row['id'],
            'subject_name' => $row['subject_name']
        ];
    }
    
    mysqli_stmt_close($stmt);
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'subjects' => $subjects,
        'term_name' => $current_term_name,
        'academic_year' => $academic_year,
        'count' => count($subjects)
    ]);
} else {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . mysqli_error($conn)
    ]);
}
?>