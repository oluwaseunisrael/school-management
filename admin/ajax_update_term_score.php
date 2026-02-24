<?php
include '../config/conn.php';

$student_id = intval($_POST['student_id'] ?? 0);
$subject_id = intval($_POST['subject_id'] ?? 0);
$term_id = intval($_POST['term_id'] ?? 0);
$class_id = intval($_POST['class_id'] ?? 0);
$section_id = intval($_POST['section_id'] ?? 0);
$ca1_score = floatval($_POST['ca1_score'] ?? 0);
$ca2_score = floatval($_POST['ca2_score'] ?? 0);
$ca3_score = floatval($_POST['ca3_score'] ?? 0);
$ca4_score = floatval($_POST['ca4_score'] ?? 0);
$exam_score = floatval($_POST['exam_score'] ?? 0);
$remark = mysqli_real_escape_string($conn, $_POST['remark'] ?? '');

// Calculate total
$total_score = $ca1_score + $ca2_score + $ca3_score + $ca4_score + $exam_score;

// Calculate grade
function calculateGrade($percentage) {
    if ($percentage >= 90) return 'A+';
    elseif ($percentage >= 80) return 'A';
    elseif ($percentage >= 70) return 'B+';
    elseif ($percentage >= 60) return 'B';
    elseif ($percentage >= 50) return 'C';
    elseif ($percentage >= 40) return 'D';
    else return 'F';
}

$grade = calculateGrade($total_score);

// Check which columns exist
function columnExists($table, $column, $conn) {
    $query = "SHOW COLUMNS FROM $table LIKE '$column'";
    $result = mysqli_query($conn, $query);
    return mysqli_num_rows($result) > 0;
}

$has_ca_score_columns = columnExists('exam_results', 'ca_score1', $conn);

// Check if record exists
$check_query = "SELECT id FROM exam_results 
                WHERE student_id = $student_id 
                AND subject_id = $subject_id
                AND class_id = $class_id 
                AND section_id = $section_id 
                AND term_id = $term_id";

$check_result = mysqli_query($conn, $check_query);

if (mysqli_num_rows($check_result) > 0) {
    // Update existing record
    if ($has_ca_score_columns) {
        $update_query = "UPDATE exam_results SET 
                        ca_score1 = $ca1_score,
                        ca_score2 = $ca2_score,
                        ca_score3 = $ca3_score,
                        ca_score4 = $ca4_score,
                        exam_score = $exam_score,
                        total_score = $total_score,
                        grade = '$grade',
                        remark = '$remark'
                        WHERE student_id = $student_id 
                        AND subject_id = $subject_id
                        AND class_id = $class_id 
                        AND section_id = $section_id 
                        AND term_id = $term_id";
    } else {
        $update_query = "UPDATE exam_results SET 
                        ca1_score = $ca1_score,
                        ca2_score = $ca2_score,
                        ca3_score = $ca3_score,
                        ca4_score = $ca4_score,
                        exam_score = $exam_score,
                        total_score = $total_score,
                        grade = '$grade',
                        remark = '$remark'
                        WHERE student_id = $student_id 
                        AND subject_id = $subject_id
                        AND class_id = $class_id 
                        AND section_id = $section_id 
                        AND term_id = $term_id";
    }
} else {
    // Insert new record
    if ($has_ca_score_columns) {
        $insert_query = "INSERT INTO exam_results 
                        (student_id, subject_id, class_id, section_id, term_id,
                         ca_score1, ca_score2, ca_score3, ca_score4,
                         exam_score, total_score, grade, remark)
                        VALUES 
                        ($student_id, $subject_id, $class_id, $section_id, $term_id,
                         $ca1_score, $ca2_score, $ca3_score, $ca4_score,
                         $exam_score, $total_score, '$grade', '$remark')";
    } else {
        $insert_query = "INSERT INTO exam_results 
                        (student_id, subject_id, class_id, section_id, term_id,
                         ca1_score, ca2_score, ca3_score, ca4_score,
                         exam_score, total_score, grade, remark)
                        VALUES 
                        ($student_id, $subject_id, $class_id, $section_id, $term_id,
                         $ca1_score, $ca2_score, $ca3_score, $ca4_score,
                         $exam_score, $total_score, '$grade', '$remark')";
    }
}

$query = isset($update_query) ? $update_query : $insert_query;
$result = mysqli_query($conn, $query);

if ($result) {
    echo json_encode(['success' => true, 'message' => 'Score updated successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error: ' . mysqli_error($conn)]);
}
?>