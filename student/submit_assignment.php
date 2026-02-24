<?php
session_start();
include '../config/conn.php';

// Check if user is logged in and is a student
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'student') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

$student_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $assignment_id = intval($_POST['assignment_id']);
    $submission_text = mysqli_real_escape_string($conn, $_POST['submission_text'] ?? '');
    
    // Validate assignment exists and is for student's class
    $assignment_query = "SELECT a.*, s.class, s.section 
                        FROM assignments a 
                        JOIN students s ON a.class_id = s.class AND a.section_id = s.section 
                        WHERE a.id = $assignment_id AND s.id = $student_id";
    $assignment_result = mysqli_query($conn, $assignment_query);
    
    if (!$assignment_result || mysqli_num_rows($assignment_result) === 0) {
        echo json_encode(['success' => false, 'message' => 'Assignment not found or not assigned to you']);
        exit();
    }
    
    $assignment = mysqli_fetch_assoc($assignment_result);
    $is_overdue = strtotime($assignment['due_date']) < time();
    
    // Check if overdue and no submission exists
    $existing_query = "SELECT * FROM assignment_submissions 
                      WHERE assignment_id = $assignment_id AND student_id = $student_id";
    $existing_result = mysqli_query($conn, $existing_query);
    $has_existing = mysqli_num_rows($existing_result) > 0;
    
    if ($is_overdue && !$has_existing) {
        echo json_encode(['success' => false, 'message' => 'Cannot submit: assignment is overdue']);
        exit();
    }
    
    // Handle file upload
    $submission_file = '';
    if (isset($_FILES['submission_file']) && $_FILES['submission_file']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['submission_file'];
        $allowed_types = ['pdf', 'doc', 'docx', 'txt', 'jpg', 'jpeg', 'png', 'zip', 'rar'];
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (!in_array($file_ext, $allowed_types)) {
            echo json_encode(['success' => false, 'message' => 'Invalid file type. Allowed: ' . implode(', ', $allowed_types)]);
            exit();
        }
        
        if ($file['size'] > 10 * 1024 * 1024) { // 10MB
            echo json_encode(['success' => false, 'message' => 'File too large. Maximum size: 10MB']);
            exit();
        }
        
        $filename = 'submission_' . $student_id . '_' . $assignment_id . '_' . time() . '.' . $file_ext;
        $upload_path = '../uploads/assignment_answers/' . $filename;
        
        if (move_uploaded_file($file['tmp_name'], $upload_path)) {
            $submission_file = $filename;
        }
    }
    
    if ($has_existing) {
        // Update existing submission
        $update_query = "UPDATE assignment_submissions SET 
                        submission_text = '$submission_text',
                        submitted_at = NOW()";
        
        if ($submission_file) {
            // Get old file to delete it
            $old_submission = mysqli_fetch_assoc($existing_result);
            if ($old_submission['submission_file']) {
                $old_file_path = '../uploads/assignment_answers/' . $old_submission['submission_file'];
                if (file_exists($old_file_path)) {
                    unlink($old_file_path);
                }
            }
            $update_query .= ", submission_file = '$submission_file'";
        }
        
        $update_query .= " WHERE assignment_id = $assignment_id AND student_id = $student_id";
        
        if (mysqli_query($conn, $update_query)) {
            echo json_encode([
                'success' => true, 
                'message' => 'Submission updated successfully',
                'submission' => [
                    'submitted_at' => date('M j, Y g:i A'),
                    'submission_text' => $submission_text,
                    'submission_file' => $submission_file ?: $old_submission['submission_file']
                ]
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error updating submission: ' . mysqli_error($conn)]);
        }
    } else {
        // Insert new submission
        $insert_query = "INSERT INTO assignment_submissions 
                        (assignment_id, student_id, submission_text, submission_file, submitted_at) 
                        VALUES ($assignment_id, $student_id, '$submission_text', '$submission_file', NOW())";
        
        if (mysqli_query($conn, $insert_query)) {
            echo json_encode([
                'success' => true, 
                'message' => 'Assignment submitted successfully',
                'submission' => [
                    'submitted_at' => date('M j, Y g:i A'),
                    'submission_text' => $submission_text,
                    'submission_file' => $submission_file
                ]
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error submitting assignment: ' . mysqli_error($conn)]);
        }
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>