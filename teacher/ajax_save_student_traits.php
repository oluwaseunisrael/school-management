<?php
include '../config/conn.php';
session_start();
// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'teacher') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $student_id = intval($_POST['student_id']);
    $class_id = intval($_POST['class_id']);
    $section_id = intval($_POST['section_id']);
    $term_id = intval($_POST['term_id']);
    
    $affective_trait = $_POST['affective_trait'] ?? '{}';
    $psychomotor_skill = $_POST['psychomotor_skill'] ?? '{}';
    $teacher_comment = $_POST['teacher_comment'] ?? '';
    $headmaster_comment = $_POST['headmaster_comment'] ?? '';
    
    // Check if table exists
    $table_check = "SHOW TABLES LIKE 'student_trait_comments'";
    $table_result = mysqli_query($conn, $table_check);
    
    if ($table_result && mysqli_num_rows($table_result) > 0) {
        $check_query = "SELECT id FROM student_trait_comments 
                       WHERE student_id = ? AND class_id = ? 
                       AND section_id = ? AND term_id = ?";
        $stmt = mysqli_prepare($conn, $check_query);
        mysqli_stmt_bind_param($stmt, 'iiii', $student_id, $class_id, $section_id, $term_id);
        mysqli_stmt_execute($stmt);
        $check_result = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($check_result) > 0) {
            // Update
            $row = mysqli_fetch_assoc($check_result);
            $update_query = "UPDATE student_trait_comments SET 
                            affective_trait = ?, psychomotor_skill = ?, 
                            teacher_comment = ?, headmaster_comment = ?, updated_at = NOW() 
                            WHERE id = ?";
            $stmt = mysqli_prepare($conn, $update_query);
            mysqli_stmt_bind_param($stmt, 'ssssi', 
                $affective_trait, $psychomotor_skill,
                $teacher_comment, $headmaster_comment, $row['id']);
        } else {
            // Insert
            $insert_query = "INSERT INTO student_trait_comments 
                            (student_id, class_id, section_id, term_id,
                            affective_trait, psychomotor_skill, 
                            teacher_comment, headmaster_comment)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $insert_query);
            mysqli_stmt_bind_param($stmt, 'iiisssss', 
                $student_id, $class_id, $section_id, $term_id,
                $affective_trait, $psychomotor_skill,
                $teacher_comment, $headmaster_comment);
        }
        
        if (mysqli_stmt_execute($stmt)) {
            echo json_encode(['success' => true, 'message' => 'Traits saved successfully!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error: ' . mysqli_error($conn)]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Traits table not found']);
    }
}
?>