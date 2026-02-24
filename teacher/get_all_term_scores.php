<?php
session_start();
include '../config/conn.php';

header('Content-Type: application/json');

$student_id = isset($_GET['student_id']) ? intval($_GET['student_id']) : 0;
$subject_id = isset($_GET['subject_id']) ? intval($_GET['subject_id']) : 0;
$class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
$section_id = isset($_GET['section_id']) ? intval($_GET['section_id']) : 0;
$academic_year = isset($_GET['academic_year']) ? $_GET['academic_year'] : '';
$teacher_id = isset($_GET['teacher_id']) ? intval($_GET['teacher_id']) : 0;

$response = [
    'term1_score' => 0,
    'term2_score' => 0,
    'term3_score' => 0,
    'term1_exists' => false,
    'term2_exists' => false,
    'term3_exists' => false
];

// Verify teacher authorization first
if ($teacher_id > 0) {
    $auth_query = "SELECT COUNT(*) as count FROM class_schedules 
                  WHERE teacher_id = ? 
                  AND class_id = ? 
                  AND section_id = ? 
                  AND subject_id = ?";
    
    $stmt = mysqli_prepare($conn, $auth_query);
    mysqli_stmt_bind_param($stmt, 'iiii', $teacher_id, $class_id, $section_id, $subject_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $auth_count = mysqli_fetch_assoc($result)['count'];
    mysqli_stmt_close($stmt);
    
    if ($auth_count == 0) {
        echo json_encode($response);
        exit();
    }
}

if ($student_id > 0 && $subject_id > 0 && $class_id > 0 && $section_id > 0 && !empty($academic_year)) {
    // Get all terms in the same academic year
    $query = "SELECT id, term_name FROM terms WHERE academic_year = ? ORDER BY start_date";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 's', $academic_year);
    mysqli_stmt_execute($stmt);
    $terms_result = mysqli_stmt_get_result($stmt);
    
    $terms = [];
    while ($term = mysqli_fetch_assoc($terms_result)) {
        $terms[] = $term;
    }
    
    // Get scores for each term
    foreach ($terms as $term) {
        $term_name = strtolower(trim($term['term_name']));
        $term_id = $term['id'];
        
        $score_query = "SELECT total_score FROM exam_results 
                       WHERE student_id = ? AND subject_id = ? 
                       AND class_id = ? AND section_id = ? AND term_id = ?";
        $stmt = mysqli_prepare($conn, $score_query);
        mysqli_stmt_bind_param($stmt, 'iiiii', $student_id, $subject_id, $class_id, $section_id, $term_id);
        mysqli_stmt_execute($stmt);
        $score_result = mysqli_stmt_get_result($stmt);
        
        if ($score_result && mysqli_num_rows($score_result) > 0) {
            $row = mysqli_fetch_assoc($score_result);
            $score = floatval($row['total_score']);
            
            if (strpos($term_name, 'first') !== false || strpos($term_name, '1') !== false || strpos($term_name, 'one') !== false) {
                $response['term1_score'] = $score;
                $response['term1_exists'] = true;
            } elseif (strpos($term_name, 'second') !== false || strpos($term_name, '2') !== false || strpos($term_name, 'two') !== false) {
                $response['term2_score'] = $score;
                $response['term2_exists'] = true;
            } elseif (strpos($term_name, 'third') !== false || strpos($term_name, '3') !== false || strpos($term_name, 'three') !== false) {
                $response['term3_score'] = $score;
                $response['term3_exists'] = true;
            }
        }
    }
}

echo json_encode($response);
exit();
?>