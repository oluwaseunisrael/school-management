<?php
include '../config/conn.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');

// Add CORS headers if needed
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

// Check if all required fields are present
$required_fields = ['student_id', 'class_id', 'section_id', 'term_id', 'subject_id', 'ca_score', 'exam_score'];
foreach ($required_fields as $field) {
    if (!isset($_POST[$field]) || $_POST[$field] === '') {
        echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
        exit();
    }
}

// Get and sanitize POST data
$student_id = intval($_POST['student_id']);
$class_id = intval($_POST['class_id']);
$section_id = intval($_POST['section_id']);
$term_id = intval($_POST['term_id']);
$subject_id = intval($_POST['subject_id']);
$ca_score = floatval($_POST['ca_score']);
$exam_score = floatval($_POST['exam_score']);

// Validate score ranges
if ($ca_score < 0 || $ca_score > 40) {
    echo json_encode(['success' => false, 'message' => "CA score must be between 0 and 40"]);
    exit();
}

if ($exam_score < 0 || $exam_score > 60) {
    echo json_encode(['success' => false, 'message' => "Exam score must be between 0 and 60"]);
    exit();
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

try {
    // Check database connection
    if (!$conn) {
        throw new Exception("Database connection failed: " . mysqli_connect_error());
    }

    // Check if record already exists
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

    if ($record_exists) {
        // Update existing record
        $update_query = "UPDATE exam_results 
                        SET ca_score = ?, exam_score = ?, total_score = ?, percentage = ?, grade = ?, updated_at = NOW()
                        WHERE student_id = ? 
                        AND term_id = ? 
                        AND subject_id = ? 
                        AND class_id = ? 
                        AND section_id = ?";
        
        $stmt = mysqli_prepare($conn, $update_query);
        if (!$stmt) {
            throw new Exception("Prepare failed: " . mysqli_error($conn));
        }
        
        mysqli_stmt_bind_param($stmt, 'ddddsiiiii', $ca_score, $exam_score, $total_score, $percentage, $grade, 
                              $student_id, $term_id, $subject_id, $class_id, $section_id);
    } else {
        // Insert new record
        $insert_query = "INSERT INTO exam_results 
                        (student_id, term_id, subject_id, class_id, section_id, ca_score, exam_score, total_score, percentage, grade, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $stmt = mysqli_prepare($conn, $insert_query);
        if (!$stmt) {
            throw new Exception("Prepare failed: " . mysqli_error($conn));
        }
        
        mysqli_stmt_bind_param($stmt, 'iiiiidddds', $student_id, $term_id, $subject_id, $class_id, $section_id, 
                              $ca_score, $exam_score, $total_score, $percentage, $grade);
    }
    
    if (mysqli_stmt_execute($stmt)) {
        $affected_rows = mysqli_stmt_affected_rows($stmt);
        echo json_encode(['success' => true, 'message' => 'Score saved successfully', 'affected_rows' => $affected_rows]);
    } else {
        $error = mysqli_stmt_error($stmt);
        throw new Exception("Database execute error: " . $error);
    }
    
    mysqli_stmt_close($stmt);
    
} catch (Exception $e) {
    error_log("Score save error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

// Close connection
mysqli_close($conn);
?>