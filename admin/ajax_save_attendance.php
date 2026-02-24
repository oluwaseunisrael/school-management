<?php
// ajax_save_attendance.php
session_start();
include '../config/conn.php';

header('Content-Type: application/json');

// Log for debugging
error_log("Attendance save request received");

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authorized']);
    exit();
}

try {
    // Validate required parameters
    $required = ['class_id', 'section_id', 'term_id', 'attendance_date', 'attendance'];
    foreach ($required as $field) {
        if (!isset($_POST[$field]) || empty($_POST[$field])) {
            throw new Exception("Missing required field: $field");
        }
    }
    
    $class_id = intval($_POST['class_id']);
    $section_id = intval($_POST['section_id']);
    $term_id = intval($_POST['term_id']);
    $attendance_date = mysqli_real_escape_string($conn, $_POST['attendance_date']);
    $attendance_data = $_POST['attendance'];
    
    // Get admin ID
    $admin_id = $_SESSION['user_id'];
    
    // Validate date format
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $attendance_date)) {
        throw new Exception("Invalid date format");
    }
    
    // Check if attendance already exists for this date
    $check_query = "DELETE FROM attendance 
                    WHERE class_id = $class_id 
                    AND section_id = $section_id 
                    AND term_id = $term_id
                    AND attendance_date = '$attendance_date'";
    
    if (!mysqli_query($conn, $check_query)) {
        throw new Exception("Error clearing existing attendance: " . mysqli_error($conn));
    }
    
    // Insert new attendance records
    $count = 0;
    foreach ($attendance_data as $student_id => $status) {
        $student_id = intval($student_id);
        $status = mysqli_real_escape_string($conn, $status);
        
        $insert_query = "INSERT INTO attendance 
                        (student_id, class_id, section_id, term_id, attendance_date, status, recorded_at, recorded_by) 
                        VALUES 
                        ($student_id, $class_id, $section_id, $term_id, '$attendance_date', '$status', NOW(), $admin_id)";
        
        if (mysqli_query($conn, $insert_query)) {
            $count++;
        } else {
            error_log("Error inserting attendance: " . mysqli_error($conn));
        }
    }
    
    if ($count > 0) {
        echo json_encode([
            'success' => true,
            'message' => "✅ Attendance saved successfully for $count students",
            'count' => $count
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => "No attendance records were saved"
        ]);
    }
    
} catch (Exception $e) {
    error_log("Attendance save error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => '❌ Error: ' . $e->getMessage()
    ]);
}

mysqli_close($conn);
?>