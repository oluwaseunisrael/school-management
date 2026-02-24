<?php
include '../config/conn.php';

if (isset($_GET['student_id']) && isset($_GET['subject_id']) && 
    isset($_GET['class_id']) && isset($_GET['section_id']) && isset($_GET['term_id'])) {
    
    $student_id = $_GET['student_id'];
    $subject_id = $_GET['subject_id'];
    $class_id = $_GET['class_id'];
    $section_id = $_GET['section_id'];
    $term_id = $_GET['term_id'];
    
    $query = "SELECT ca1_score, ca2_score, ca3_score, ca4_score, exam_score 
              FROM exam_results 
              WHERE student_id = ? 
              AND subject_id = ? 
              AND class_id = ? 
              AND section_id = ? 
              AND term_id = ? 
              LIMIT 1";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 'iiiii', $student_id, $subject_id, $class_id, $section_id, $term_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        echo json_encode([
            'success' => true,
            'scores' => [
                'ca1_score' => $row['ca1_score'] ?? 0,
                'ca2_score' => $row['ca2_score'] ?? 0,
                'ca3_score' => $row['ca3_score'] ?? 0,
                'ca4_score' => $row['ca4_score'] ?? 0,
                'exam_score' => $row['exam_score'] ?? 0
            ]
        ]);
    } else {
        echo json_encode([
            'success' => true,
            'scores' => [
                'ca1_score' => 0,
                'ca2_score' => 0,
                'ca3_score' => 0,
                'ca4_score' => 0,
                'exam_score' => 0
            ]
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Missing parameters'
    ]);
}
?>