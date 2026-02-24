<?php
// ajax_save_traits.php
session_start();
include '../config/conn.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

// Get POST data
$student_id = intval($_POST['student_id'] ?? 0);
$class_id = intval($_POST['class_id'] ?? 0);
$section_id = intval($_POST['section_id'] ?? 0);
$term_id = intval($_POST['term_id'] ?? 0);
$affective_traits = $_POST['affective_traits'] ?? '{}';
$psychomotor_skills = $_POST['psychomotor_skills'] ?? '{}';
$teacher_comment = mysqli_real_escape_string($conn, $_POST['teacher_comment'] ?? '');
$headmaster_comment = mysqli_real_escape_string($conn, $_POST['headmaster_comment'] ?? '');
$action = $_POST['action'] ?? '';

if ($action !== 'save_traits') {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
    exit();
}

// Validate data
if (!$student_id || !$class_id || !$section_id || !$term_id) {
    echo json_encode(['success' => false, 'message' => 'Missing required data']);
    exit();
}

// Check if student_trait_comments table exists
$table_check = "SHOW TABLES LIKE 'student_trait_comments'";
$table_result = mysqli_query($conn, $table_check);

if (!$table_result || mysqli_num_rows($table_result) == 0) {
    // Create table if it doesn't exist
    $create_table = "CREATE TABLE IF NOT EXISTS student_trait_comments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        class_id INT NOT NULL,
        section_id INT NOT NULL,
        term_id INT NOT NULL,
        affective_trait TEXT,
        psychomotor_skill TEXT,
        teacher_comment TEXT,
        headmaster_comment TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_trait_record (student_id, class_id, section_id, term_id)
    )";
    
    if (!mysqli_query($conn, $create_table)) {
        echo json_encode(['success' => false, 'message' => 'Failed to create traits table: ' . mysqli_error($conn)]);
        exit();
    }
}

// Check if record exists
$check_query = "SELECT id FROM student_trait_comments 
                WHERE student_id = ? 
                AND class_id = ? 
                AND section_id = ? 
                AND term_id = ?";
$check_stmt = mysqli_prepare($conn, $check_query);
mysqli_stmt_bind_param($check_stmt, 'iiii', $student_id, $class_id, $section_id, $term_id);
mysqli_stmt_execute($check_stmt);
$check_result = mysqli_stmt_get_result($check_stmt);

if (mysqli_num_rows($check_result) > 0) {
    // UPDATE
    $row = mysqli_fetch_assoc($check_result);
    $update_query = "UPDATE student_trait_comments 
                    SET affective_trait = ?, 
                        psychomotor_skill = ?, 
                        teacher_comment = ?, 
                        headmaster_comment = ?,
                        updated_at = NOW()
                    WHERE id = ?";
    $stmt = mysqli_prepare($conn, $update_query);
    mysqli_stmt_bind_param($stmt, 'ssssi', 
        $affective_traits, 
        $psychomotor_skills, 
        $teacher_comment, 
        $headmaster_comment, 
        $row['id']
    );
} else {
    // INSERT
    $insert_query = "INSERT INTO student_trait_comments 
                    (student_id, class_id, section_id, term_id,
                     affective_trait, psychomotor_skill, teacher_comment, headmaster_comment)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $insert_query);
    mysqli_stmt_bind_param($stmt, 'iiiissss', 
        $student_id, $class_id, $section_id, $term_id,
        $affective_traits, $psychomotor_skills, $teacher_comment, $headmaster_comment
    );
}

if (mysqli_stmt_execute($stmt)) {
    echo json_encode(['success' => true, 'message' => 'Traits saved successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error saving traits: ' . mysqli_error($conn)]);
}

mysqli_close($conn);
?>