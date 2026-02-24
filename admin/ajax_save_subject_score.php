<?php
session_start();
include '../config/conn.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Get POST data
$student_id = isset($_POST['student_id']) ? intval($_POST['student_id']) : 0;
$subject_id = isset($_POST['subject_id']) ? intval($_POST['subject_id']) : 0;
$class_id = isset($_POST['class_id']) ? intval($_POST['class_id']) : 0;
$section_id = isset($_POST['section_id']) ? intval($_POST['section_id']) : 0;
$term_id = isset($_POST['term_id']) ? intval($_POST['term_id']) : 0;
$ca1_score = isset($_POST['ca1_score']) ? floatval($_POST['ca1_score']) : 0;
$ca2_score = isset($_POST['ca2_score']) ? floatval($_POST['ca2_score']) : 0;
$ca3_score = isset($_POST['ca3_score']) ? floatval($_POST['ca3_score']) : 0;
$ca4_score = isset($_POST['ca4_score']) ? floatval($_POST['ca4_score']) : 0;
$exam_score = isset($_POST['exam_score']) ? floatval($_POST['exam_score']) : 0;
$total_score = isset($_POST['total_score']) ? floatval($_POST['total_score']) : 0;
$grade = isset($_POST['grade']) ? mysqli_real_escape_string($conn, $_POST['grade']) : '';
$remark = isset($_POST['remark']) ? mysqli_real_escape_string($conn, $_POST['remark']) : '';

// Validate required fields
if (!$student_id || !$subject_id || !$class_id || !$section_id || !$term_id) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit();
}

// Validate scores are within limits
if ($ca1_score < 0 || $ca1_score > 10) {
    echo json_encode(['success' => false, 'message' => 'CA1 score must be between 0 and 10']);
    exit();
}
if ($ca2_score < 0 || $ca2_score > 10) {
    echo json_encode(['success' => false, 'message' => 'CA2 score must be between 0 and 10']);
    exit();
}
if ($ca3_score < 0 || $ca3_score > 5) {
    echo json_encode(['success' => false, 'message' => 'CA3 score must be between 0 and 5']);
    exit();
}
if ($ca4_score < 0 || $ca4_score > 5) {
    echo json_encode(['success' => false, 'message' => 'CA4 score must be between 0 and 5']);
    exit();
}
if ($exam_score < 0 || $exam_score > 70) {
    echo json_encode(['success' => false, 'message' => 'Exam score must be between 0 and 70']);
    exit();
}

// Recalculate total to ensure accuracy
$calculated_total = $ca1_score + $ca2_score + $ca3_score + $ca4_score + $exam_score;
if (abs($total_score - $calculated_total) > 0.01) { // Allow small floating point differences
    $total_score = $calculated_total;
}

// Recalculate grade if needed
if (!$grade) {
    if ($total_score >= 90) $grade = 'A+';
    elseif ($total_score >= 80) $grade = 'A';
    elseif ($total_score >= 70) $grade = 'B+';
    elseif ($total_score >= 60) $grade = 'B';
    elseif ($total_score >= 50) $grade = 'C';
    elseif ($total_score >= 40) $grade = 'D';
    else $grade = 'F';
}

try {
    // Check if exam_results table has ca_score columns or ca1_score columns
    $check_columns_query = "SHOW COLUMNS FROM exam_results LIKE 'ca_score1'";
    $result = mysqli_query($conn, $check_columns_query);
    $has_ca_score_columns = mysqli_num_rows($result) > 0;
    
    // Check if remark column exists
    $check_remark_query = "SHOW COLUMNS FROM exam_results LIKE 'remark'";
    $remark_result = mysqli_query($conn, $check_remark_query);
    $has_remark_column = mysqli_num_rows($remark_result) > 0;
    
    // Check if cumulative_score column exists
    $check_cumulative_query = "SHOW COLUMNS FROM exam_results LIKE 'cumulative_score'";
    $cumulative_result = mysqli_query($conn, $check_cumulative_query);
    $has_cumulative_column = mysqli_num_rows($cumulative_result) > 0;
    
    // Check if record exists
    $check_query = "SELECT id FROM exam_results 
                   WHERE student_id = ? 
                   AND subject_id = ? 
                   AND class_id = ? 
                   AND section_id = ? 
                   AND term_id = ?";
    
    $stmt = mysqli_prepare($conn, $check_query);
    mysqli_stmt_bind_param($stmt, 'iiiii', $student_id, $subject_id, $class_id, $section_id, $term_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    
    if (mysqli_stmt_num_rows($stmt) > 0) {
        // Update existing record
        if ($has_ca_score_columns) {
            if ($has_remark_column && $has_cumulative_column) {
                $query = "UPDATE exam_results 
                         SET ca_score1 = ?, ca_score2 = ?, ca_score3 = ?, ca_score4 = ?,
                             exam_score = ?, total_score = ?, grade = ?, remark = ?, cumulative_score = ?
                         WHERE student_id = ? 
                         AND subject_id = ? 
                         AND class_id = ? 
                         AND section_id = ? 
                         AND term_id = ?";
                
                // Get current cumulative score
                $get_cumulative_query = "SELECT cumulative_score FROM exam_results 
                                        WHERE student_id = ? AND subject_id = ? 
                                        AND class_id = ? AND section_id = ? AND term_id = ?";
                $stmt_cum = mysqli_prepare($conn, $get_cumulative_query);
                mysqli_stmt_bind_param($stmt_cum, 'iiiii', $student_id, $subject_id, $class_id, $section_id, $term_id);
                mysqli_stmt_execute($stmt_cum);
                mysqli_stmt_bind_result($stmt_cum, $current_cumulative);
                mysqli_stmt_fetch($stmt_cum);
                mysqli_stmt_close($stmt_cum);
                
                $cumulative_score = $current_cumulative ?? $total_score;
                
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, 'ddddddsdsiiiii', 
                    $ca1_score, $ca2_score, $ca3_score, $ca4_score,
                    $exam_score, $total_score, $grade, $remark, $cumulative_score,
                    $student_id, $subject_id, $class_id, $section_id, $term_id);
            } elseif ($has_remark_column) {
                $query = "UPDATE exam_results 
                         SET ca_score1 = ?, ca_score2 = ?, ca_score3 = ?, ca_score4 = ?,
                             exam_score = ?, total_score = ?, grade = ?, remark = ?
                         WHERE student_id = ? 
                         AND subject_id = ? 
                         AND class_id = ? 
                         AND section_id = ? 
                         AND term_id = ?";
                
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, 'ddddddsiiiii', 
                    $ca1_score, $ca2_score, $ca3_score, $ca4_score,
                    $exam_score, $total_score, $grade, $remark,
                    $student_id, $subject_id, $class_id, $section_id, $term_id);
            } else {
                $query = "UPDATE exam_results 
                         SET ca_score1 = ?, ca_score2 = ?, ca_score3 = ?, ca_score4 = ?,
                             exam_score = ?, total_score = ?, grade = ?
                         WHERE student_id = ? 
                         AND subject_id = ? 
                         AND class_id = ? 
                         AND section_id = ? 
                         AND term_id = ?";
                
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, 'ddddddsiiiii', 
                    $ca1_score, $ca2_score, $ca3_score, $ca4_score,
                    $exam_score, $total_score, $grade,
                    $student_id, $subject_id, $class_id, $section_id, $term_id);
            }
        } else {
            if ($has_remark_column) {
                $query = "UPDATE exam_results 
                         SET ca1_score = ?, ca2_score = ?, ca3_score = ?, ca4_score = ?,
                             exam_score = ?, total_score = ?, grade = ?, remark = ?
                         WHERE student_id = ? 
                         AND subject_id = ? 
                         AND class_id = ? 
                         AND section_id = ? 
                         AND term_id = ?";
                
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, 'ddddddsiiiii', 
                    $ca1_score, $ca2_score, $ca3_score, $ca4_score,
                    $exam_score, $total_score, $grade, $remark,
                    $student_id, $subject_id, $class_id, $section_id, $term_id);
            } else {
                $query = "UPDATE exam_results 
                         SET ca1_score = ?, ca2_score = ?, ca3_score = ?, ca4_score = ?,
                             exam_score = ?, total_score = ?, grade = ?
                         WHERE student_id = ? 
                         AND subject_id = ? 
                         AND class_id = ? 
                         AND section_id = ? 
                         AND term_id = ?";
                
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, 'ddddddsiiiii', 
                    $ca1_score, $ca2_score, $ca3_score, $ca4_score,
                    $exam_score, $total_score, $grade,
                    $student_id, $subject_id, $class_id, $section_id, $term_id);
            }
        }
    } else {
        // Insert new record
        if ($has_ca_score_columns) {
            if ($has_remark_column && $has_cumulative_column) {
                $query = "INSERT INTO exam_results 
                         (student_id, subject_id, class_id, section_id, term_id,
                          ca_score1, ca_score2, ca_score3, ca_score4,
                          exam_score, total_score, grade, remark, cumulative_score) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, 'iiiiiddddddsds', 
                    $student_id, $subject_id, $class_id, $section_id, $term_id,
                    $ca1_score, $ca2_score, $ca3_score, $ca4_score,
                    $exam_score, $total_score, $grade, $remark, $total_score);
            } elseif ($has_remark_column) {
                $query = "INSERT INTO exam_results 
                         (student_id, subject_id, class_id, section_id, term_id,
                          ca_score1, ca_score2, ca_score3, ca_score4,
                          exam_score, total_score, grade, remark) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, 'iiiiiddddddsd', 
                    $student_id, $subject_id, $class_id, $section_id, $term_id,
                    $ca1_score, $ca2_score, $ca3_score, $ca4_score,
                    $exam_score, $total_score, $grade, $remark);
            } else {
                $query = "INSERT INTO exam_results 
                         (student_id, subject_id, class_id, section_id, term_id,
                          ca_score1, ca_score2, ca_score3, ca_score4,
                          exam_score, total_score, grade) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, 'iiiiidddddds', 
                    $student_id, $subject_id, $class_id, $section_id, $term_id,
                    $ca1_score, $ca2_score, $ca3_score, $ca4_score,
                    $exam_score, $total_score, $grade);
            }
        } else {
            if ($has_remark_column) {
                $query = "INSERT INTO exam_results 
                         (student_id, subject_id, class_id, section_id, term_id,
                          ca1_score, ca2_score, ca3_score, ca4_score,
                          exam_score, total_score, grade, remark) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, 'iiiiiddddddsd', 
                    $student_id, $subject_id, $class_id, $section_id, $term_id,
                    $ca1_score, $ca2_score, $ca3_score, $ca4_score,
                    $exam_score, $total_score, $grade, $remark);
            } else {
                $query = "INSERT INTO exam_results 
                         (student_id, subject_id, class_id, section_id, term_id,
                          ca1_score, ca2_score, ca3_score, ca4_score,
                          exam_score, total_score, grade) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, 'iiiiidddddds', 
                    $student_id, $subject_id, $class_id, $section_id, $term_id,
                    $ca1_score, $ca2_score, $ca3_score, $ca4_score,
                    $exam_score, $total_score, $grade);
            }
        }
    }
    
    // Execute the prepared statement
    if (mysqli_stmt_execute($stmt)) {
        $record_id = mysqli_insert_id($conn);
        
        // Update cumulative score if needed
        updateCumulativeScore($conn, $student_id, $subject_id, $class_id, $section_id, $term_id, $total_score);
        
        echo json_encode([
            'success' => true, 
            'message' => 'Score saved successfully',
            'record_id' => $record_id,
            'total_score' => $total_score,
            'grade' => $grade
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . mysqli_error($conn)]);
    }
    
    mysqli_stmt_close($stmt);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

// Function to update cumulative score
function updateCumulativeScore($conn, $student_id, $subject_id, $class_id, $section_id, $term_id, $current_score) {
    // Get academic year and term sequence
    $term_query = "SELECT t.academic_year, t.term_name FROM terms t WHERE t.id = ?";
    $stmt = mysqli_prepare($conn, $term_query);
    mysqli_stmt_bind_param($stmt, 'i', $term_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($result && $term = mysqli_fetch_assoc($result)) {
        $academic_year = $term['academic_year'];
        $term_name = strtolower($term['term_name']);
        
        // Determine term sequence
        $term_sequence = 0;
        if (strpos($term_name, 'first') !== false || strpos($term_name, '1') !== false) $term_sequence = 1;
        elseif (strpos($term_name, 'second') !== false || strpos($term_name, '2') !== false) $term_sequence = 2;
        elseif (strpos($term_name, 'third') !== false || strpos($term_name, '3') !== false) $term_sequence = 3;
        
        if ($term_sequence == 1) {
            // First term: cumulative = current score
            $cumulative_score = $current_score;
        } elseif ($term_sequence == 2) {
            // Check if student has first term
            $first_term_query = "SELECT id FROM terms WHERE academic_year = ? AND term_name LIKE '%first%' OR term_name LIKE '%1%'";
            $stmt = mysqli_prepare($conn, $first_term_query);
            mysqli_stmt_bind_param($stmt, 's', $academic_year);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            
            if ($result && $first_term = mysqli_fetch_assoc($result)) {
                $first_term_id = $first_term['id'];
                
                // Check if student has first term score
                $first_score_query = "SELECT total_score FROM exam_results 
                                    WHERE student_id = ? AND subject_id = ? 
                                    AND class_id = ? AND section_id = ? AND term_id = ?";
                $stmt = mysqli_prepare($conn, $first_score_query);
                mysqli_stmt_bind_param($stmt, 'iiiii', $student_id, $subject_id, $class_id, $section_id, $first_term_id);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                
                if ($result && $first_row = mysqli_fetch_assoc($result)) {
                    // Student joined in first term: (First + Second) ÷ 2
                    $cumulative_score = ($first_row['total_score'] + $current_score) / 2;
                } else {
                    // Student joined in second term: divide by 1
                    $cumulative_score = $current_score;
                }
            } else {
                $cumulative_score = $current_score;
            }
        } elseif ($term_sequence == 3) {
            // Get all terms in academic year
            $terms_query = "SELECT id FROM terms WHERE academic_year = ? ORDER BY start_date";
            $stmt = mysqli_prepare($conn, $terms_query);
            mysqli_stmt_bind_param($stmt, 's', $academic_year);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            
            $terms = [];
            while ($term_row = mysqli_fetch_assoc($result)) {
                $terms[] = $term_row['id'];
            }
            
            if (count($terms) >= 3) {
                $first_term_id = $terms[0];
                $second_term_id = $terms[1];
                
                // Check for first term score
                $first_score = 0;
                $has_first = false;
                $first_query = "SELECT total_score FROM exam_results 
                              WHERE student_id = ? AND subject_id = ? 
                              AND class_id = ? AND section_id = ? AND term_id = ?";
                $stmt = mysqli_prepare($conn, $first_query);
                mysqli_stmt_bind_param($stmt, 'iiiii', $student_id, $subject_id, $class_id, $section_id, $first_term_id);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                if ($result && $row = mysqli_fetch_assoc($result)) {
                    $first_score = $row['total_score'];
                    $has_first = true;
                }
                
                // Check for second term score
                $second_score = 0;
                $has_second = false;
                $stmt = mysqli_prepare($conn, $first_query);
                mysqli_stmt_bind_param($stmt, 'iiiii', $student_id, $subject_id, $class_id, $section_id, $second_term_id);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                if ($result && $row = mysqli_fetch_assoc($result)) {
                    $second_score = $row['total_score'];
                    $has_second = true;
                }
                
                if ($has_first && $has_second) {
                    // Has all three terms: (First + Second + Third) ÷ 3
                    $cumulative_score = ($first_score + $second_score + $current_score) / 3;
                } elseif ($has_second) {
                    // Joined in second term: (Second + Third) ÷ 2
                    $cumulative_score = ($second_score + $current_score) / 2;
                } else {
                    // Joined in third term: divide by 1
                    $cumulative_score = $current_score;
                }
            } else {
                $cumulative_score = $current_score;
            }
        } else {
            $cumulative_score = $current_score;
        }
        
        // Update cumulative score in exam_results if column exists
        $check_cumulative = "SHOW COLUMNS FROM exam_results LIKE 'cumulative_score'";
        $result = mysqli_query($conn, $check_cumulative);
        if (mysqli_num_rows($result) > 0) {
            $update_query = "UPDATE exam_results 
                           SET cumulative_score = ? 
                           WHERE student_id = ? AND subject_id = ? 
                           AND class_id = ? AND section_id = ? AND term_id = ?";
            $stmt = mysqli_prepare($conn, $update_query);
            mysqli_stmt_bind_param($stmt, 'diiiii', $cumulative_score, $student_id, $subject_id, $class_id, $section_id, $term_id);
            mysqli_stmt_execute($stmt);
        }
    }
}

mysqli_close($conn);
?>