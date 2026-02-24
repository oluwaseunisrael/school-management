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
$class_id = isset($_POST['class_id']) ? intval($_POST['class_id']) : 0;
$section_id = isset($_POST['section_id']) ? intval($_POST['section_id']) : 0;
$term_id = isset($_POST['term_id']) ? intval($_POST['term_id']) : 0;
$affective_trait = isset($_POST['affective_trait']) ? $_POST['affective_trait'] : '[]';
$psychomotor_skill = isset($_POST['psychomotor_skill']) ? $_POST['psychomotor_skill'] : '[]';
$teacher_comment = isset($_POST['teacher_comment']) ? mysqli_real_escape_string($conn, $_POST['teacher_comment']) : '';
$headmaster_comment = isset($_POST['headmaster_comment']) ? mysqli_real_escape_string($conn, $_POST['headmaster_comment']) : '';

// Validate required fields
if (!$student_id || !$class_id || !$section_id || !$term_id) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit();
}

// First, check if table exists
$table_check = mysqli_query($conn, "SHOW TABLES LIKE 'student_trait_comments'");
if (mysqli_num_rows($table_check) == 0) {
    // Create the table
    $create_sql = "CREATE TABLE student_trait_comments (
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
        UNIQUE KEY unique_student_traits (student_id, class_id, section_id, term_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    if (!mysqli_query($conn, $create_sql)) {
        echo json_encode(['success' => false, 'message' => 'Failed to create table: ' . mysqli_error($conn)]);
        exit();
    }
}

try {
    // Check if record exists
    $check_query = "SELECT id FROM student_trait_comments 
                   WHERE student_id = $student_id 
                   AND class_id = $class_id 
                   AND section_id = $section_id 
                   AND term_id = $term_id";
    
    $check_result = mysqli_query($conn, $check_query);
    
    if (mysqli_num_rows($check_result) > 0) {
        // Update existing record
        $query = "UPDATE student_trait_comments 
                 SET affective_trait = '$affective_trait',
                     psychomotor_skill = '$psychomotor_skill',
                     teacher_comment = '$teacher_comment',
                     headmaster_comment = '$headmaster_comment',
                     updated_at = CURRENT_TIMESTAMP
                 WHERE student_id = $student_id 
                 AND class_id = $class_id 
                 AND section_id = $section_id 
                 AND term_id = $term_id";
    } else {
        // Insert new record
        $query = "INSERT INTO student_trait_comments 
                 (student_id, class_id, section_id, term_id, affective_trait, psychomotor_skill, teacher_comment, headmaster_comment) 
                 VALUES ($student_id, $class_id, $section_id, $term_id, '$affective_trait', '$psychomotor_skill', '$teacher_comment', '$headmaster_comment')";
    }
    
    if (mysqli_query($conn, $query)) {
        echo json_encode(['success' => true, 'message' => 'Student traits saved successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . mysqli_error($conn)]);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

mysqli_close($conn);
?>