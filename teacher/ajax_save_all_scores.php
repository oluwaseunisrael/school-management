<?php
session_start();
include '../config/conn.php';

// Enable error reporting for debugging (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set JSON header
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please log in to continue']);
    exit();
}

$teacher_id = $_SESSION['user_id'];

// Get POST data
$student_id = isset($_POST['student_id']) ? intval($_POST['student_id']) : 0;
$class_id = isset($_POST['class_id']) ? intval($_POST['class_id']) : 0;
$section_id = isset($_POST['section_id']) ? intval($_POST['section_id']) : 0;
$term_id = isset($_POST['term_id']) ? intval($_POST['term_id']) : 0;
$subjects_data = isset($_POST['subjects_data']) ? $_POST['subjects_data'] : '';

// Validate required fields
if (!$student_id || !$class_id || !$section_id || !$term_id || empty($subjects_data)) {
    echo json_encode([
        'success' => false, 
        'message' => 'Missing required fields',
        'debug' => [
            'student_id' => $student_id,
            'class_id' => $class_id,
            'section_id' => $section_id,
            'term_id' => $term_id,
            'subjects_data_empty' => empty($subjects_data)
        ]
    ]);
    exit();
}

// FIXED: Check if teacher has ANY subjects in this class/section/term
$subject_check_query = "SELECT COUNT(*) as subject_count 
                        FROM class_schedules 
                        WHERE teacher_id = $teacher_id 
                        AND class_id = $class_id 
                        AND section_id = $section_id 
                        AND term_id = $term_id";

$subject_check_result = mysqli_query($conn, $subject_check_query);
$subject_check_row = mysqli_fetch_assoc($subject_check_result);
$has_subjects = $subject_check_row['subject_count'] > 0;

if (!$has_subjects) {
    // If no subjects found, check if teacher is class teacher or section teacher as fallback
    $class_check = "SELECT id FROM classes WHERE id = $class_id AND class_teacher_id = $teacher_id";
    $class_result = mysqli_query($conn, $class_check);
    $is_class_teacher = mysqli_num_rows($class_result) > 0;
    
    $section_check = "SELECT id FROM sections WHERE id = $section_id AND section_teacher_id = $teacher_id";
    $section_result = mysqli_query($conn, $section_check);
    $is_section_teacher = mysqli_num_rows($section_result) > 0;
    
    if (!$is_class_teacher && !$is_section_teacher) {
        echo json_encode([
            'success' => false, 
            'message' => 'You do not have permission to save scores for this student. No subjects allocated to you in this class/section/term.'
        ]);
        exit();
    }
}

// Decode subjects data
$subjects = json_decode($subjects_data, true);

if (!is_array($subjects) || empty($subjects)) {
    echo json_encode(['success' => false, 'message' => 'Invalid subjects data format']);
    exit();
}

// Begin transaction
mysqli_begin_transaction($conn);

try {
    $saved_count = 0;
    $failed_count = 0;
    $failed_subjects = [];
    
    foreach ($subjects as $subject) {
        $subject_id = isset($subject['subject_id']) ? intval($subject['subject_id']) : 0;
        
        if (!$subject_id) {
            $failed_count++;
            continue;
        }
        
        // FIXED: Verify teacher actually teaches this specific subject
        $verify_query = "SELECT id FROM class_schedules 
                        WHERE teacher_id = $teacher_id 
                        AND class_id = $class_id 
                        AND section_id = $section_id 
                        AND subject_id = $subject_id 
                        AND term_id = $term_id 
                        LIMIT 1";
        $verify_result = mysqli_query($conn, $verify_query);
        
        if (mysqli_num_rows($verify_result) == 0) {
            // If not found, check if teacher is class teacher or section teacher as fallback
            $class_check = "SELECT id FROM classes WHERE id = $class_id AND class_teacher_id = $teacher_id";
            $class_result = mysqli_query($conn, $class_check);
            $is_class_teacher = mysqli_num_rows($class_result) > 0;
            
            $section_check = "SELECT id FROM sections WHERE id = $section_id AND section_teacher_id = $teacher_id";
            $section_result = mysqli_query($conn, $section_check);
            $is_section_teacher = mysqli_num_rows($section_result) > 0;
            
            if (!$is_class_teacher && !$is_section_teacher) {
                $failed_count++;
                $failed_subjects[] = "Subject ID $subject_id (you don't teach this subject)";
                continue;
            }
        }
        
        // Get score values with proper field names
        $ca1_score = isset($subject['ca1_score']) ? floatval($subject['ca1_score']) : 0;
        $ca2_score = isset($subject['ca2_score']) ? floatval($subject['ca2_score']) : 0;
        $ca3_score = isset($subject['ca3_score']) ? floatval($subject['ca3_score']) : 0;
        $ca4_score = isset($subject['ca4_score']) ? floatval($subject['ca4_score']) : 0;
        $exam_score = isset($subject['exam_score']) ? floatval($subject['exam_score']) : 0;
        $total_score = isset($subject['total_score']) ? floatval($subject['total_score']) : 0;
        $grade = isset($subject['grade']) ? mysqli_real_escape_string($conn, $subject['grade']) : '';
        
        // If total_score not provided, calculate it
        if ($total_score == 0 && ($ca1_score > 0 || $ca2_score > 0 || $ca3_score > 0 || $ca4_score > 0 || $exam_score > 0)) {
            $total_score = $ca1_score + $ca2_score + $ca3_score + $ca4_score + $exam_score;
        }
        
        // If grade not provided, calculate it
        if (empty($grade) && $total_score > 0) {
            if ($total_score >= 90) $grade = 'A+';
            elseif ($total_score >= 80) $grade = 'A';
            elseif ($total_score >= 70) $grade = 'B+';
            elseif ($total_score >= 60) $grade = 'B';
            elseif ($total_score >= 50) $grade = 'C';
            elseif ($total_score >= 40) $grade = 'D';
            else $grade = 'F';
        }
        
        // Check if record exists
        $check_query = "SELECT id FROM exam_results 
                       WHERE student_id = ? 
                       AND subject_id = ? 
                       AND class_id = ? 
                       AND section_id = ? 
                       AND term_id = ?";
        
        $check_stmt = mysqli_prepare($conn, $check_query);
        if (!$check_stmt) {
            $failed_count++;
            $failed_subjects[] = "Subject ID $subject_id (prepare error)";
            continue;
        }
        
        mysqli_stmt_bind_param($check_stmt, 'iiiii', $student_id, $subject_id, $class_id, $section_id, $term_id);
        mysqli_stmt_execute($check_stmt);
        $check_result = mysqli_stmt_get_result($check_stmt);
        $exists = mysqli_num_rows($check_result) > 0;
        mysqli_stmt_close($check_stmt);
        
        if ($exists) {
            // Update existing record
            $update_query = "UPDATE exam_results 
                            SET ca_score1 = ?, ca_score2 = ?, ca_score3 = ?, ca_score4 = ?, 
                                exam_score = ?, total_score = ?, grade = ?, updated_at = NOW() 
                            WHERE student_id = ? 
                            AND subject_id = ? 
                            AND class_id = ? 
                            AND section_id = ? 
                            AND term_id = ?";
            
            $update_stmt = mysqli_prepare($conn, $update_query);
            if ($update_stmt) {
                mysqli_stmt_bind_param($update_stmt, 'ddddddsiiiii', 
                    $ca1_score, $ca2_score, $ca3_score, $ca4_score, 
                    $exam_score, $total_score, $grade, 
                    $student_id, $subject_id, $class_id, $section_id, $term_id);
                
                if (mysqli_stmt_execute($update_stmt)) {
                    $saved_count++;
                } else {
                    $failed_count++;
                    $failed_subjects[] = "Subject ID $subject_id (update failed)";
                }
                mysqli_stmt_close($update_stmt);
            } else {
                $failed_count++;
                $failed_subjects[] = "Subject ID $subject_id (prepare update failed)";
            }
        } else {
            // Insert new record
            $insert_query = "INSERT INTO exam_results 
                            (student_id, subject_id, class_id, section_id, term_id,
                             ca_score1, ca_score2, ca_score3, ca_score4, 
                             exam_score, total_score, grade, created_at, updated_at) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
            
            $insert_stmt = mysqli_prepare($conn, $insert_query);
            if ($insert_stmt) {
                mysqli_stmt_bind_param($insert_stmt, 'iiiiidddddds', 
                    $student_id, $subject_id, $class_id, $section_id, $term_id,
                    $ca1_score, $ca2_score, $ca3_score, $ca4_score, 
                    $exam_score, $total_score, $grade);
                
                if (mysqli_stmt_execute($insert_stmt)) {
                    $saved_count++;
                } else {
                    $failed_count++;
                    $failed_subjects[] = "Subject ID $subject_id (insert failed: " . mysqli_stmt_error($insert_stmt) . ")";
                }
                mysqli_stmt_close($insert_stmt);
            } else {
                $failed_count++;
                $failed_subjects[] = "Subject ID $subject_id (prepare insert failed)";
            }
        }
    }
    
    // Commit transaction
    mysqli_commit($conn);
    
    // Return success response
    echo json_encode([
        'success' => true,
        'saved_count' => $saved_count,
        'failed_count' => $failed_count,
        'message' => "Successfully saved $saved_count subjects" . ($failed_count > 0 ? ", $failed_count failed" : "")
    ]);
    
} catch (Exception $e) {
    mysqli_rollback($conn);
    echo json_encode([
        'success' => false, 
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>