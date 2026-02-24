<?php
session_start();
include '../config/conn.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$student_id = $_POST['student_id'] ?? 0;

if (!$student_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid student ID']);
    exit();
}

try {
    // Start transaction
    mysqli_begin_transaction($conn);
    
    // Delete related records in the correct order (child tables first)
    $tables_to_delete = [
        'assignment_submissions',
        'quiz_results',
        'payments',
        'invoices',
        'attendance',
        'exam_results'
        // Add other tables with foreign keys referencing students.id
    ];
    
    foreach ($tables_to_delete as $table) {
        $delete_query = "DELETE FROM `$table` WHERE student_id = $student_id";
        mysqli_query($conn, $delete_query);
        
        // Check for errors
        if (mysqli_error($conn)) {
            throw new Exception("Error deleting from $table: " . mysqli_error($conn));
        }
    }
    
    // Also check and delete from other tables that might reference students
    $other_tables = [
        'events' => 'target_id', // If events can target specific students
        // Add any other tables here
    ];
    
    foreach ($other_tables as $table => $column) {
        $delete_query = "DELETE FROM `$table` WHERE $column = $student_id AND audience_type = 'student'";
        mysqli_query($conn, $delete_query);
    }
    
    // Now delete the student
    $delete_student_query = "DELETE FROM students WHERE id = $student_id";
    $result = mysqli_query($conn, $delete_student_query);
    
    if (!$result) {
        throw new Exception("Error deleting student: " . mysqli_error($conn));
    }
    
    $affected_rows = mysqli_affected_rows($conn);
    
    // Commit transaction
    mysqli_commit($conn);
    
    if ($affected_rows > 0) {
        echo json_encode(['success' => true, 'message' => 'Student and all related data deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Student not found or already deleted']);
    }
    
} catch (Exception $e) {
    // Rollback transaction on error
    mysqli_rollback($conn);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} finally {
    mysqli_close($conn);
}
?>