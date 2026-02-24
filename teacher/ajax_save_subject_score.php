<?php
// Add at the very top
error_reporting(E_ALL);
ini_set('display_errors', 1);

include '../config/conn.php';
session_start();

// Debug: Log all POST data
error_log("=== AJAX SAVE REQUEST ===");
error_log("POST data: " . print_r($_POST, true));
error_log("SESSION data: " . print_r($_SESSION, true));

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id'])) {
    error_log("User not logged in");
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'teacher') {
    error_log("User is not a teacher");
    echo json_encode(['success' => false, 'message' => 'Unauthorized access - Not a teacher']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    error_log("Invalid request method: " . $_SERVER['REQUEST_METHOD']);
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

// Validate required fields
$required = ['student_id', 'subject_id', 'class_id', 'section_id', 'term_id'];
foreach ($required as $field) {
    if (empty($_POST[$field])) {
        error_log("Missing required field: $field");
        echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
        exit();
    }
}

// Get and sanitize data
$student_id = intval($_POST['student_id']);
$subject_id = intval($_POST['subject_id']);
$class_id = intval($_POST['class_id']);
$section_id = intval($_POST['section_id']);
$term_id = intval($_POST['term_id']);
$ca1_score = floatval($_POST['ca1_score'] ?? 0);
$ca2_score = floatval($_POST['ca2_score'] ?? 0);
$ca3_score = floatval($_POST['ca3_score'] ?? 0);
$ca4_score = floatval($_POST['ca4_score'] ?? 0);
$exam_score = floatval($_POST['exam_score'] ?? 0);

error_log("Processing scores for:");
error_log("- Student ID: $student_id");
error_log("- Subject ID: $subject_id");
error_log("- Class ID: $class_id");
error_log("- Section ID: $section_id");
error_log("- Term ID: $term_id");
error_log("- Scores: CA1=$ca1_score, CA2=$ca2_score, CA3=$ca3_score, CA4=$ca4_score, Exam=$exam_score");

// Calculate total and grade
$total_score = $ca1_score + $ca2_score + $ca3_score + $ca4_score + $exam_score;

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
error_log("Total: $total_score, Grade: $grade");

try {
    // Check database connection
    if (!$conn) {
        error_log("Database connection failed");
        echo json_encode(['success' => false, 'message' => 'Database connection failed']);
        exit();
    }
    
    // Check which column structure exists
    $check_query = "SHOW COLUMNS FROM exam_results";
    $cols_result = mysqli_query($conn, $check_query);
    $columns = [];
    while ($col = mysqli_fetch_assoc($cols_result)) {
        $columns[] = $col['Field'];
    }
    
    error_log("Database columns: " . implode(', ', $columns));
    
    // Determine which CA columns exist
    $has_ca1 = in_array('ca1_score', $columns);
    $has_ca_score1 = in_array('ca_score1', $columns);
    $has_ca_score = in_array('ca_score', $columns);
    
    // Get academic year
    $term_query = "SELECT academic_year FROM terms WHERE id = ?";
    $term_stmt = mysqli_prepare($conn, $term_query);
    mysqli_stmt_bind_param($term_stmt, 'i', $term_id);
    mysqli_stmt_execute($term_stmt);
    $term_result = mysqli_stmt_get_result($term_stmt);
    $term_data = mysqli_fetch_assoc($term_result);
    $academic_year = $term_data['academic_year'] ?? date('Y') . '-' . (date('Y') + 1);
    
    // Check if record exists
    $check_query = "SELECT id FROM exam_results 
                   WHERE student_id = ? 
                   AND subject_id = ? 
                   AND class_id = ? 
                   AND section_id = ? 
                   AND term_id = ?";
    
    $check_stmt = mysqli_prepare($conn, $check_query);
    mysqli_stmt_bind_param($check_stmt, 'iiiii', $student_id, $subject_id, $class_id, $section_id, $term_id);
    mysqli_stmt_execute($check_stmt);
    mysqli_stmt_store_result($check_stmt);
    
    if (mysqli_stmt_num_rows($check_stmt) > 0) {
        // UPDATE existing record
        mysqli_stmt_bind_result($check_stmt, $existing_id);
        mysqli_stmt_fetch($check_stmt);
        
        if ($has_ca1) {
            $query = "UPDATE exam_results SET 
                     ca1_score = ?, ca2_score = ?, ca3_score = ?, ca4_score = ?,
                     exam_score = ?, total_score = ?, grade = ?, updated_at = NOW()
                     WHERE id = ?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, 'ddddddsi', 
                $ca1_score, $ca2_score, $ca3_score, $ca4_score,
                $exam_score, $total_score, $grade, $existing_id);
        } elseif ($has_ca_score1) {
            $query = "UPDATE exam_results SET 
                     ca_score1 = ?, ca_score2 = ?, ca_score3 = ?, ca_score4 = ?,
                     exam_score = ?, total_score = ?, grade = ?, updated_at = NOW()
                     WHERE id = ?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, 'ddddddsi', 
                $ca1_score, $ca2_score, $ca3_score, $ca4_score,
                $exam_score, $total_score, $grade, $existing_id);
        } elseif ($has_ca_score) {
            $ca_total = $ca1_score + $ca2_score + $ca3_score + $ca4_score;
            $query = "UPDATE exam_results SET 
                     ca_score = ?, exam_score = ?, total_score = ?, grade = ?, updated_at = NOW()
                     WHERE id = ?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, 'ddddsi', 
                $ca_total, $exam_score, $total_score, $grade, $existing_id);
        }
        
        error_log("Updating existing record ID: $existing_id");
        
    } else {
        // INSERT new record
        if ($has_ca1) {
            $query = "INSERT INTO exam_results 
                     (student_id, subject_id, class_id, section_id, term_id,
                      ca1_score, ca2_score, ca3_score, ca4_score,
                      exam_score, total_score, grade, academic_year, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, 'iiiiiddddddss', 
                $student_id, $subject_id, $class_id, $section_id, $term_id,
                $ca1_score, $ca2_score, $ca3_score, $ca4_score,
                $exam_score, $total_score, $grade, $academic_year);
        } elseif ($has_ca_score1) {
            $query = "INSERT INTO exam_results 
                     (student_id, subject_id, class_id, section_id, term_id,
                      ca_score1, ca_score2, ca_score3, ca_score4,
                      exam_score, total_score, grade, academic_year, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, 'iiiiiddddddss', 
                $student_id, $subject_id, $class_id, $section_id, $term_id,
                $ca1_score, $ca2_score, $ca3_score, $ca4_score,
                $exam_score, $total_score, $grade, $academic_year);
        } elseif ($has_ca_score) {
            $ca_total = $ca1_score + $ca2_score + $ca3_score + $ca4_score;
            $query = "INSERT INTO exam_results 
                     (student_id, subject_id, class_id, section_id, term_id,
                      ca_score, exam_score, total_score, grade, academic_year, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, 'iiiiidddss', 
                $student_id, $subject_id, $class_id, $section_id, $term_id,
                $ca_total, $exam_score, $total_score, $grade, $academic_year);
        }
        
        error_log("Inserting new record");
    }
    
    if (isset($stmt) && mysqli_stmt_execute($stmt)) {
        $affected_rows = mysqli_stmt_affected_rows($stmt);
        error_log("Query executed successfully. Affected rows: $affected_rows");
        echo json_encode([
            'success' => true, 
            'message' => 'Score saved successfully!',
            'affected_rows' => $affected_rows
        ]);
    } else {
        $error = mysqli_error($conn);
        error_log("Query failed: " . $error);
        echo json_encode([
            'success' => false, 
            'message' => 'Database error: ' . $error,
            'query_error' => $error
        ]);
    }
    
} catch (Exception $e) {
    error_log("Exception: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Exception: ' . $e->getMessage()
    ]);
}

mysqli_close($conn);
?>