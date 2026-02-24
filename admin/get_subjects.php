<?php
// get_subjects.php
session_start();
include '../config/conn.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode([]);
    exit();
}

$class_id = $_GET['class_id'] ?? 0;
$section_id = $_GET['section_id'] ?? 0;
$term_id = $_GET['term_id'] ?? 0;

// Get academic year from term
$academic_year = '';
if ($term_id > 0) {
    $term_query = "SELECT academic_year FROM terms WHERE id = ?";
    $stmt = mysqli_prepare($conn, $term_query);
    mysqli_stmt_bind_param($stmt, 'i', $term_id);
    mysqli_stmt_execute($stmt);
    $term_result = mysqli_stmt_get_result($stmt);
    if ($term_row = mysqli_fetch_assoc($term_result)) {
        $academic_year = $term_row['academic_year'];
    }
}

$subjects = [];

if ($class_id > 0 && $section_id > 0 && !empty($academic_year)) {
    // First try to get subjects from timetable
    $query = "SELECT DISTINCT s.id, s.subject_name 
              FROM subjects s 
              INNER JOIN class_schedules cs ON s.id = cs.subject_id 
              WHERE cs.class_id = ? 
              AND cs.section_id = ? 
              AND cs.academic_year = ?
              AND s.status = 'active' 
              ORDER BY s.subject_name";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 'iis', $class_id, $section_id, $academic_year);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            $subjects[] = $row;
        }
    } else {
        // If no subjects in timetable, check class_subjects table
        $fallback_query = "SELECT DISTINCT s.id, s.subject_name 
                          FROM subjects s 
                          INNER JOIN class_subjects cs ON s.id = cs.subject_id 
                          WHERE cs.class_id = ? 
                          AND s.status = 'active' 
                          ORDER BY s.subject_name";
        
        $stmt = mysqli_prepare($conn, $fallback_query);
        mysqli_stmt_bind_param($stmt, 'i', $class_id);
        mysqli_stmt_execute($stmt);
        $fallback_result = mysqli_stmt_get_result($stmt);
        
        while ($row = mysqli_fetch_assoc($fallback_result)) {
            $subjects[] = $row;
        }
    }
}

echo json_encode($subjects);
?>