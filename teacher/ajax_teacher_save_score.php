<?php
session_start();
include '../config/conn.php';

header('Content-Type: application/json');

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Add CORS headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

try {
    // Check database connection
    if (!$conn) {
        throw new Exception("Database connection failed: " . mysqli_connect_error());
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception("Invalid request method. Expected POST.");
    }

    // Check if all required fields are present
    $required_fields = ['student_id', 'class_id', 'section_id', 'term_id', 'subject_id', 'teacher_id', 'ca_score', 'exam_score'];
    foreach ($required_fields as $field) {
        if (!isset($_POST[$field])) {
            throw new Exception("Missing required field: $field");
        }
    }

    // Get and sanitize POST data
    $student_id = intval($_POST['student_id']);
    $class_id = intval($_POST['class_id']);
    $section_id = intval($_POST['section_id']);
    $term_id = intval($_POST['term_id']);
    $subject_id = intval($_POST['subject_id']);
    $teacher_id = intval($_POST['teacher_id']);
    $ca_score = floatval($_POST['ca_score']);
    $exam_score = floatval($_POST['exam_score']);
    
    // Get optional cumulative score
    $cumulative_score = isset($_POST['cumulative_score']) ? floatval($_POST['cumulative_score']) : null;
    $term_sequence = isset($_POST['term_sequence']) ? intval($_POST['term_sequence']) : 0;
    $academic_year = isset($_POST['academic_year']) ? $_POST['academic_year'] : '';

    // Verify teacher authorization
    $auth_query = "SELECT COUNT(*) as count FROM class_schedules 
                  WHERE teacher_id = ? 
                  AND class_id = ? 
                  AND section_id = ? 
                  AND subject_id = ?";
    
    $stmt = mysqli_prepare($conn, $auth_query);
    if (!$stmt) {
        throw new Exception("Prepare failed: " . mysqli_error($conn));
    }
    
    mysqli_stmt_bind_param($stmt, 'iiii', $teacher_id, $class_id, $section_id, $subject_id);
    
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Execute failed: " . mysqli_stmt_error($stmt));
    }
    
    $result = mysqli_stmt_get_result($stmt);
    $auth_count = mysqli_fetch_assoc($result)['count'];
    mysqli_stmt_close($stmt);
    
    if ($auth_count == 0) {
        throw new Exception("You are not authorized to enter scores for this class/subject combination.");
    }

    // Calculate total and percentage
    $total_score = $ca_score + $exam_score;
    $percentage = $total_score; // Since total marks is 100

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

    $grade = calculateGrade($percentage);
    
    // Calculate cumulative grade if cumulative score is provided
    $cumulative_grade = '';
    if ($cumulative_score !== null) {
        $cumulative_grade = calculateGrade($cumulative_score);
    }

    // Check if record exists
    $check_query = "SELECT id FROM exam_results 
                   WHERE student_id = ? 
                   AND term_id = ? 
                   AND subject_id = ? 
                   AND class_id = ? 
                   AND section_id = ?";
    
    $stmt = mysqli_prepare($conn, $check_query);
    if (!$stmt) {
        throw new Exception("Prepare failed: " . mysqli_error($conn));
    }
    
    mysqli_stmt_bind_param($stmt, 'iiiii', $student_id, $term_id, $subject_id, $class_id, $section_id);
    
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Execute failed: " . mysqli_stmt_error($stmt));
    }
    
    $result = mysqli_stmt_get_result($stmt);
    $record_exists = mysqli_num_rows($result) > 0;
    mysqli_stmt_close($stmt);
    
    // Check if cumulative_score column exists
    $check_column_query = "SHOW COLUMNS FROM exam_results LIKE 'cumulative_score'";
    $column_result = mysqli_query($conn, $check_column_query);
    $has_cumulative_column = mysqli_num_rows($column_result) > 0;

    if ($record_exists) {
        if ($has_cumulative_column && $cumulative_score !== null) {
            // Update existing record with cumulative fields
            $update_query = "UPDATE exam_results 
                            SET ca_score = ?, exam_score = ?, total_score = ?, 
                                percentage = ?, grade = ?, cumulative_score = ?, 
                                cumulative_grade = ?, updated_at = NOW()
                            WHERE student_id = ? 
                            AND term_id = ? 
                            AND subject_id = ? 
                            AND class_id = ? 
                            AND section_id = ?";
            
            $stmt = mysqli_prepare($conn, $update_query);
            if (!$stmt) {
                throw new Exception("Prepare failed: " . mysqli_error($conn));
            }
            
            mysqli_stmt_bind_param($stmt, 'ddddsdsiiiii', 
                                  $ca_score, $exam_score, $total_score, 
                                  $percentage, $grade, $cumulative_score,
                                  $cumulative_grade, $student_id, $term_id, 
                                  $subject_id, $class_id, $section_id);
        } else {
            // Update existing record without cumulative fields
            $update_query = "UPDATE exam_results 
                            SET ca_score = ?, exam_score = ?, total_score = ?, 
                                percentage = ?, grade = ?, updated_at = NOW()
                            WHERE student_id = ? 
                            AND term_id = ? 
                            AND subject_id = ? 
                            AND class_id = ? 
                            AND section_id = ?";
            
            $stmt = mysqli_prepare($conn, $update_query);
            if (!$stmt) {
                throw new Exception("Prepare failed: " . mysqli_error($conn));
            }
            
            mysqli_stmt_bind_param($stmt, 'ddddsiiiii', 
                                  $ca_score, $exam_score, $total_score, 
                                  $percentage, $grade, $student_id, $term_id, 
                                  $subject_id, $class_id, $section_id);
        }
    } else {
        if ($has_cumulative_column && $cumulative_score !== null) {
            // Insert new record with cumulative fields
            $insert_query = "INSERT INTO exam_results 
                            (student_id, term_id, subject_id, class_id, section_id, 
                             ca_score, exam_score, total_score, percentage, grade, 
                             cumulative_score, cumulative_grade, created_at)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            
            $stmt = mysqli_prepare($conn, $insert_query);
            if (!$stmt) {
                throw new Exception("Prepare failed: " . mysqli_error($conn));
            }
            
            mysqli_stmt_bind_param($stmt, 'iiiiiddddsss', 
                                  $student_id, $term_id, $subject_id, $class_id, $section_id, 
                                  $ca_score, $exam_score, $total_score, $percentage, $grade,
                                  $cumulative_score, $cumulative_grade);
        } else {
            // Insert new record without cumulative fields
            $insert_query = "INSERT INTO exam_results 
                            (student_id, term_id, subject_id, class_id, section_id, 
                             ca_score, exam_score, total_score, percentage, grade, created_at)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            
            $stmt = mysqli_prepare($conn, $insert_query);
            if (!$stmt) {
                throw new Exception("Prepare failed: " . mysqli_error($conn));
            }
            
            mysqli_stmt_bind_param($stmt, 'iiiiidddds', 
                                  $student_id, $term_id, $subject_id, $class_id, $section_id, 
                                  $ca_score, $exam_score, $total_score, $percentage, $grade);
        }
    }
    
    if (mysqli_stmt_execute($stmt)) {
        $affected_rows = mysqli_stmt_affected_rows($stmt);
        $response = [
            'success' => true, 
            'message' => 'Score saved successfully', 
            'affected_rows' => $affected_rows,
            'total_score' => $total_score,
            'grade' => $grade,
            'cumulative_score' => $cumulative_score,
            'cumulative_grade' => $cumulative_grade
        ];
        echo json_encode($response);
    } else {
        throw new Exception("Database execute error: " . mysqli_stmt_error($stmt));
    }
    
    mysqli_stmt_close($stmt);
    
} catch (Exception $e) {
    error_log("Error in ajax_teacher_save_score.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

// Close connection
if (isset($conn)) {
    mysqli_close($conn);
}
?>