<?php
// ajax_save_score.php
session_start();
include '../config/conn.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Get POST data
$student_id = $_POST['student_id'] ?? 0;
$class_id = $_POST['class_id'] ?? 0;
$section_id = $_POST['section_id'] ?? 0;
$term_id = $_POST['term_id'] ?? 0;
$subject_id = $_POST['subject_id'] ?? 0;
$ca_score = $_POST['ca_score'] ?? 0;
$exam_score = $_POST['exam_score'] ?? 0;
$cumulative_score = $_POST['cumulative_score'] ?? 0;
$affective_trait = $_POST['affective_trait'] ?? '{}';
$psychomotor_skill = $_POST['psychomotor_skill'] ?? '{}';
$teacher_comment = $_POST['teacher_comment'] ?? '';
$headmaster_comment = $_POST['headmaster_comment'] ?? '';

// Debug: Log received data
error_log("=== SAVE SCORE REQUEST ===");
error_log("Student ID: $student_id");
error_log("Affective Trait: " . substr($affective_trait, 0, 100) . "...");
error_log("Psychomotor Skill: " . substr($psychomotor_skill, 0, 100) . "...");

// Validate JSON data
$affective_json = json_decode($affective_trait, true);
$psychomotor_json = json_decode($psychomotor_skill, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    error_log("JSON Decode Error: " . json_last_error_msg());
    error_log("Affective raw: $affective_trait");
    error_log("Psychomotor raw: $psychomotor_skill");
    
    // Try to fix the JSON
    $affective_trait = stripslashes($affective_trait);
    $psychomotor_skill = stripslashes($psychomotor_skill);
    
    $affective_json = json_decode($affective_trait, true);
    $psychomotor_json = json_decode($psychomotor_skill, true);
}

// If still error, use empty array
if (json_last_error() !== JSON_ERROR_NONE) {
    $affective_trait = '{}';
    $psychomotor_skill = '{}';
    error_log("Using empty arrays after JSON decode failure");
}

// Calculate total score
$total_score = $ca_score + $exam_score;

// Check if record already exists
$check_query = "SELECT id FROM exam_results 
                WHERE student_id = ? 
                AND class_id = ? 
                AND section_id = ? 
                AND term_id = ? 
                AND subject_id = ?";
$stmt = mysqli_prepare($conn, $check_query);
mysqli_stmt_bind_param($stmt, 'iiiii', $student_id, $class_id, $section_id, $term_id, $subject_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) > 0) {
    // Update existing record
    $row = mysqli_fetch_assoc($result);
    $update_query = "UPDATE exam_results 
                    SET ca_score = ?, 
                        exam_score = ?, 
                        total_score = ?, 
                        cumulative_score = ?,
                        affective_trait = ?,
                        psychomotor_skill = ?,
                        teacher_comment = ?,
                        headmaster_comment = ?,
                        updated_at = NOW()
                    WHERE id = ?";
    $stmt = mysqli_prepare($conn, $update_query);
    mysqli_stmt_bind_param($stmt, 'ddddssssi', 
        $ca_score, 
        $exam_score, 
        $total_score, 
        $cumulative_score, 
        $affective_trait, 
        $psychomotor_skill, 
        $teacher_comment, 
        $headmaster_comment, 
        $row['id']
    );
    
    error_log("Updating existing record ID: " . $row['id']);
} else {
    // Insert new record
    $insert_query = "INSERT INTO exam_results 
                    (student_id, class_id, section_id, term_id, subject_id,
                     ca_score, exam_score, total_score, cumulative_score,
                     affective_trait, psychomotor_skill, teacher_comment, headmaster_comment,
                     created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
    $stmt = mysqli_prepare($conn, $insert_query);
    mysqli_stmt_bind_param($stmt, 'iiiiiddddssss', 
        $student_id, $class_id, $section_id, $term_id, $subject_id,
        $ca_score, $exam_score, $total_score, $cumulative_score,
        $affective_trait, $psychomotor_skill, $teacher_comment, $headmaster_comment
    );
    
    error_log("Inserting new record");
}

if (mysqli_stmt_execute($stmt)) {
    $affected_rows = mysqli_stmt_affected_rows($stmt);
    error_log("Save successful. Affected rows: $affected_rows");
    echo json_encode(['success' => true, 'message' => 'Score saved successfully', 'affected_rows' => $affected_rows]);
} else {
    $error = mysqli_error($conn);
    error_log("Save failed. Error: $error");
    echo json_encode(['success' => false, 'message' => 'Error saving score: ' . $error]);
}

mysqli_close($conn);
?>