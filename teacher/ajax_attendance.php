<?php
session_start();
include '../config/conn.php';

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'teacher') {
    header('HTTP/1.1 403 Forbidden');
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

$teacher_id = $_SESSION['user_id'];
$response = ['success' => false, 'error' => ''];

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($input['action'])) {
    
    if ($input['action'] === 'save_attendance') {
        $class_id = intval($input['class_id']);
        $section_id = intval($input['section_id']);
        $term_id = intval($input['term_id']); // ADDED THIS LINE
        $attendance_date = $input['attendance_date'];
        $attendance_data = $input['attendance'];
        
        // Validate inputs - ADDED TERM_ID VALIDATION
        if (empty($class_id) || empty($section_id) || empty($term_id) || empty($attendance_date)) {
            $response['error'] = "Please select class, section, term, and date.";
        } else {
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
                $response['error'] = "You don't have permission to mark attendance for this class/section.";
            } else {
                // Verify term exists and is active
                $term_check = $conn->prepare("SELECT id FROM terms WHERE id = ? AND status = 'active'");
                $term_check->bind_param("i", $term_id);
                $term_check->execute();
                $term_result = $term_check->get_result();
                
                if ($term_result->num_rows === 0) {
                    $response['error'] = "Invalid or inactive term selected.";
                    $term_check->close();
                    echo json_encode($response);
                    exit();
                }
                $term_check->close();
                
                // Verify teacher exists
                $verify_teacher = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'teacher' AND status = 'active'");
                $verify_teacher->bind_param("i", $teacher_id);
                $verify_teacher->execute();
                
                if ($verify_teacher->get_result()->num_rows === 0) {
                    $response['error'] = "Invalid teacher account. Please contact administrator.";
                } else {
                    // Begin transaction
                    $conn->begin_transaction();
                    
                    try {
                        foreach ($attendance_data as $student_id => $status) {
                            $student_id = intval($student_id);
                            $status = $conn->real_escape_string($status);
                            
                            // UPDATED QUERY TO INCLUDE TERM_ID IN BOTH INSERT AND UPDATE
                            $insert_query = "INSERT INTO attendance 
                                            (student_id, class_id, section_id, term_id, attendance_date, status, recorded_by, recorded_at) 
                                            VALUES ($student_id, $class_id, $section_id, $term_id, '$attendance_date', '$status', $teacher_id, NOW())
                                            ON DUPLICATE KEY UPDATE 
                                            status = '$status', 
                                            recorded_by = $teacher_id, 
                                            recorded_at = NOW()";
                            
                            if (!$conn->query($insert_query)) {
                                throw new Exception("Failed to update attendance for student ID: $student_id - " . $conn->error);
                            }
                        }
                        
                        // Commit transaction
                        $conn->commit();
                        $response['success'] = true;
                        $response['message'] = "Attendance recorded successfully for term!";
                        
                    } catch (Exception $e) {
                        // Rollback transaction on error
                        $conn->rollback();
                        $response['error'] = "Error recording attendance: " . $e->getMessage();
                    }
                }
                $verify_teacher->close();
            }
        }
    }
} else {
    $response['error'] = "Invalid request method.";
}

// Return JSON response
header('Content-Type: application/json');
echo json_encode($response);
?>