<?php
session_start();
include '../config/conn.php';

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'teacher') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

$teacher_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

if ($action === 'save_grades') {
    saveGrades();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}

function saveGrades() {
    global $conn, $teacher_id;
    
    $assignment_id = isset($_POST['assignment_id']) ? intval($_POST['assignment_id']) : 0;
    $marks = $_POST['marks'] ?? [];
    $feedback = $_POST['feedback'] ?? [];
    $grade_status = $_POST['grade_status'] ?? [];
    
    if (!$assignment_id) {
        echo json_encode(['success' => false, 'message' => 'Invalid assignment ID']);
        return;
    }
    
    // Verify assignment belongs to teacher
    $verify_query = "SELECT id FROM assignments WHERE id = $assignment_id AND teacher_id = $teacher_id";
    $verify_result = mysqli_query($conn, $verify_query);
    
    if (mysqli_num_rows($verify_result) == 0) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized to grade this assignment']);
        return;
    }
    
    // Begin transaction
    mysqli_begin_transaction($conn);
    
    try {
        $updated_count = 0;
        
        foreach ($marks as $submission_id => $mark_value) {
            $submission_id = intval($submission_id);
            $mark = !empty($mark_value) ? floatval($mark_value) : NULL;
            $fb = isset($feedback[$submission_id]) ? mysqli_real_escape_string($conn, $feedback[$submission_id]) : NULL;
            $status = isset($grade_status[$submission_id]) ? mysqli_real_escape_string($conn, $grade_status[$submission_id]) : 'pending';
            
            // Only update if mark is provided or status is changing
            if ($mark !== NULL || $fb !== NULL || $status !== 'pending') {
                $update_query = "UPDATE assignment_submissions 
                                SET marks = " . ($mark !== NULL ? "'$mark'" : "NULL") . ",
                                    feedback = " . ($fb !== NULL ? "'$fb'" : "NULL") . ",
                                    status = '$status',
                                    updated_at = NOW()
                                WHERE id = $submission_id 
                                AND assignment_id = $assignment_id";
                
                if (mysqli_query($conn, $update_query)) {
                    $updated_count++;
                } else {
                    throw new Exception("Error updating submission $submission_id: " . mysqli_error($conn));
                }
            }
        }
        
        mysqli_commit($conn);
        echo json_encode([
            'success' => true, 
            'message' => "Successfully updated $updated_count submission(s)."
        ]);
        
    } catch (Exception $e) {
        mysqli_rollback($conn);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}
?>