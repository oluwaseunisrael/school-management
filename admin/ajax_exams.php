<?php
session_start();
include '../config/conn.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access. Please log in.']);
    exit();
}

// Set JSON header
header('Content-Type: application/json');

// Only handle POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit();
}

// Get admin info
$admin_id = $_SESSION['user_id'];

// Get a default subject ID to use (first active subject)
$default_subject_query = "SELECT id FROM subjects WHERE status='active' LIMIT 1";
$default_subject_result = mysqli_query($conn, $default_subject_query);
$default_subject = mysqli_fetch_assoc($default_subject_result);
$default_subject_id = $default_subject ? $default_subject['id'] : null;

$response = ['success' => false, 'message' => '', 'data' => []];

try {
    if (!isset($_POST['action'])) {
        $response['message'] = "No action specified";
        echo json_encode($response);
        exit();
    }

    $action = $_POST['action'];
    
    if ($action == 'add_exam') {
        $exam_name = mysqli_real_escape_string($conn, $_POST['exam_name']);
        $date = mysqli_real_escape_string($conn, $_POST['date']);
        
        if (empty($exam_name) || empty($date)) {
            $response['message'] = "Required fields are missing";
        } else if (!$default_subject_id) {
            $response['message'] = "No active subjects available. Please add a subject first.";
        } else {
            // Check if exam with same name already exists
            $check_query = "SELECT * FROM exams WHERE exam_name='$exam_name' AND subject_id='$default_subject_id'";
            $check_result = mysqli_query($conn, $check_query);
            
            if (mysqli_num_rows($check_result) > 0) {
                $response['message'] = "Exam with this name already exists";
            } else {
                // Use default values for removed fields
                $start_time = '00:00:00';
                $end_time = '23:59:59';
                $total_marks = 100;
                
                $insert_query = "INSERT INTO exams (exam_name, subject_id, exam_date, start_time, end_time, total_marks, created_by) 
                                VALUES ('$exam_name', '$default_subject_id', '$date', '$start_time', '$end_time', '$total_marks', '$admin_id')";
                
                if (mysqli_query($conn, $insert_query)) {
                    $response['success'] = true;
                    $response['message'] = "Exam added successfully!";
                    $response['data']['exam_id'] = mysqli_insert_id($conn);
                } else {
                    $response['message'] = "Error: " . mysqli_error($conn);
                }
            }
        }
    }
    elseif ($action == 'edit_exam') {
        $exam_id = mysqli_real_escape_string($conn, $_POST['exam_id']);
        $exam_name = mysqli_real_escape_string($conn, $_POST['exam_name']);
        $date = mysqli_real_escape_string($conn, $_POST['date']);
        
        if (empty($exam_name) || empty($date)) {
            $response['message'] = "Required fields are required";
        } else {
            // Check if another exam with same name exists
            $check_query = "SELECT * FROM exams WHERE exam_name='$exam_name' AND subject_id='$default_subject_id' AND id != '$exam_id'";
            $check_result = mysqli_query($conn, $check_query);
            
            if (mysqli_num_rows($check_result) > 0) {
                $response['message'] = "Exam with this name already exists";
            } else {
                $update_query = "UPDATE exams SET exam_name='$exam_name', exam_date='$date' WHERE id='$exam_id'";
                
                if (mysqli_query($conn, $update_query)) {
                    $response['success'] = true;
                    $response['message'] = "Exam updated successfully!";
                } else {
                    $response['message'] = "Error: " . mysqli_error($conn);
                }
            }
        }
    }
    elseif ($action == 'delete_exam') {
        $exam_id = mysqli_real_escape_string($conn, $_POST['exam_id']);
        
        // Check if exam has any results before deleting
        $check_results = "SELECT * FROM exam_results WHERE exam_id='$exam_id'";
        $result_check = mysqli_query($conn, $check_results);
        
        if (mysqli_num_rows($result_check) > 0) {
            $response['message'] = "Cannot delete exam. It has results recorded.";
        } else {
            $delete_query = "DELETE FROM exams WHERE id='$exam_id'";
            if (mysqli_query($conn, $delete_query)) {
                $response['success'] = true;
                $response['message'] = "Exam deleted successfully!";
            } else {
                $response['message'] = "Error: " . mysqli_error($conn);
            }
        }
    }
    elseif ($action == 'get_exams') {
        $exam_query = "SELECT e.*, s.subject_name 
                       FROM exams e 
                       JOIN subjects s ON e.subject_id = s.id 
                       ORDER BY e.exam_date DESC, e.exam_name";
        $exam_result = mysqli_query($conn, $exam_query);
        
        $exams = [];
        while($exam = mysqli_fetch_assoc($exam_result)) {
            $exams[] = $exam;
        }
        
        $response['success'] = true;
        $response['data']['exams'] = $exams;
    }
    else {
        $response['message'] = "Unknown action: " . $action;
    }
} catch (Exception $e) {
    $response['message'] = "Server error: " . $e->getMessage();
}

echo json_encode($response);
exit();
?>