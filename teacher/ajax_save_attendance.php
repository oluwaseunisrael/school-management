<?php
session_start();
include '../config/conn.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authorized']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($input['action'])) {
    
    if ($input['action'] === 'save_attendance') {
        $class_id = intval($input['class_id']);
        $section_id = intval($input['section_id']);
        $term_id = isset($input['term_id']) ? intval($input['term_id']) : 0;
        $attendance_date = $input['attendance_date'];
        $attendance_data = $input['attendance'];
        
        // Validate inputs
        if (empty($class_id) || empty($section_id) || empty($attendance_date)) {
            echo json_encode(['success' => false, 'error' => "Please select class, section, and date."]);
            exit();
        }
        
        // Validate date - cannot mark future attendance
        $today = date('Y-m-d');
        if ($attendance_date > $today) {
            echo json_encode(['success' => false, 'error' => "Cannot mark attendance for future dates!"]);
            exit();
        }
        
        // Validate date format
        if (!DateTime::createFromFormat('Y-m-d', $attendance_date)) {
            echo json_encode(['success' => false, 'error' => "Invalid date format!"]);
            exit();
        }
        
        // Verify teacher exists
        $teacher_id = $_SESSION['user_id'];
        $verify_teacher = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'teacher' AND status = 'active'");
        $verify_teacher->bind_param("i", $teacher_id);
        $verify_teacher->execute();
        
        if ($verify_teacher->get_result()->num_rows === 0) {
            echo json_encode(['success' => false, 'error' => "Invalid teacher account. Please contact administrator."]);
            exit();
        }
        
        // Verify teacher access
        $access_verified = false;
        
        // Check class assignments
        $class_check = $conn->prepare("SELECT id FROM classes WHERE id = ? AND class_teacher_id = ? AND status = 'active'");
        $class_check->bind_param("ii", $class_id, $teacher_id);
        $class_check->execute();
        if ($class_check->get_result()->num_rows > 0) {
            $access_verified = true;
        }
        $class_check->close();
        
        // Check section assignments if not verified
        if (!$access_verified) {
            $section_check = $conn->prepare("SELECT id FROM sections WHERE id = ? AND section_teacher_id = ? AND status = 'active'");
            $section_check->bind_param("ii", $section_id, $teacher_id);
            $section_check->execute();
            if ($section_check->get_result()->num_rows > 0) {
                $access_verified = true;
            }
            $section_check->close();
        }
        
        if (!$access_verified) {
            echo json_encode(['success' => false, 'error' => "You don't have permission to mark attendance for this class/section."]);
            exit();
        }
        
        // Verify term if provided
        if ($term_id > 0) {
            $term_check = $conn->prepare("SELECT id FROM terms WHERE id = ? AND status = 'active'");
            $term_check->bind_param("i", $term_id);
            $term_check->execute();
            $term_result = $term_check->get_result();
            
            if ($term_result->num_rows === 0) {
                echo json_encode(['success' => false, 'error' => "Invalid or inactive term selected."]);
                $term_check->close();
                exit();
            }
            $term_check->close();
        }
        
        // Begin transaction
        $conn->begin_transaction();
        
        try {
            foreach ($attendance_data as $student_id => $status) {
                $student_id = intval($student_id);
                $status = $conn->real_escape_string($status);
                
                // Validate status
                if (!in_array($status, ['present', 'absent', 'late', 'half_day'])) {
                    throw new Exception("Invalid status for student ID: $student_id");
                }
                
                // Check if student exists and is in this class/section
                $student_check = $conn->prepare("SELECT id FROM students WHERE id = ? AND class = ? AND section = ? AND status = 'active'");
                $student_check->bind_param("iii", $student_id, $class_id, $section_id);
                $student_check->execute();
                
                if ($student_check->get_result()->num_rows === 0) {
                    throw new Exception("Student not found or not in this class/section: $student_id");
                }
                $student_check->close();
                
                // Insert or update attendance
                if ($term_id > 0) {
                    $insert_query = "INSERT INTO attendance 
                                    (student_id, class_id, section_id, term_id, attendance_date, status, recorded_by, recorded_at) 
                                    VALUES ($student_id, $class_id, $section_id, $term_id, '$attendance_date', '$status', $teacher_id, NOW())
                                    ON DUPLICATE KEY UPDATE 
                                    status = '$status', 
                                    recorded_by = $teacher_id, 
                                    recorded_at = NOW()";
                } else {
                    $insert_query = "INSERT INTO attendance 
                                    (student_id, class_id, section_id, attendance_date, status, recorded_by, recorded_at) 
                                    VALUES ($student_id, $class_id, $section_id, '$attendance_date', '$status', $teacher_id, NOW())
                                    ON DUPLICATE KEY UPDATE 
                                    status = '$status', 
                                    recorded_by = $teacher_id, 
                                    recorded_at = NOW()";
                }
                
                if (!$conn->query($insert_query)) {
                    throw new Exception("Failed to update attendance for student ID: $student_id - " . $conn->error);
                }
            }
            
            // Commit transaction
            $conn->commit();
            echo json_encode(['success' => true, 'message' => "Attendance recorded successfully!"]);
            
        } catch (Exception $e) {
            // Rollback transaction on error
            $conn->rollback();
            error_log("Attendance Error: " . $e->getMessage());
            echo json_encode(['success' => false, 'error' => "Error recording attendance: " . $e->getMessage()]);
        }
    } else {
        echo json_encode(['success' => false, 'error' => "Invalid action."]);
    }
} else {
    echo json_encode(['success' => false, 'error' => "Invalid request method."]);
}
?>