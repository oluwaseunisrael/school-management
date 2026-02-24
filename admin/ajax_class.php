<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include '../config/conn.php';

// Set JSON header first
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access. Please log in.']);
    exit();
}

// Only handle POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit();
}

// Get admin info
$admin_id = $_SESSION['user_id'];
$admin_name = $_SESSION['user_name'];

$response = ['success' => false, 'message' => '', 'data' => []];

try {
    if (!isset($_POST['action'])) {
        throw new Exception("No action specified");
    }

    $action = $_POST['action'];
    
    if ($action == 'add_class') {
        // Validate required fields
        if (empty($_POST['class_name'])) {
            throw new Exception("Class name is required");
        }
        
        $class_name = mysqli_real_escape_string($conn, $_POST['class_name']);
        
        // Check if class already exists
        $check_query = "SELECT id FROM classes WHERE class_name = '$class_name' AND status = 'active'";
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            throw new Exception("This class already exists");
        }
        
        // Insert into database
        $sql = "INSERT INTO classes (class_name, created_by) VALUES ('$class_name', '$admin_id')";
        
        if (mysqli_query($conn, $sql)) {
            $class_id = mysqli_insert_id($conn);
            $response['success'] = true;
            $response['message'] = "Class added successfully! (Added by " . $admin_name . " at " . date('Y-m-d H:i:s') . ")";
            $response['data']['class_id'] = $class_id;
            $response['data']['class_name'] = $class_name;
        } else {
            throw new Exception("Database error: " . mysqli_error($conn));
        }
    }
    elseif ($action == 'add_section') {
        // Validate required fields
        $required_fields = ['section_name', 'class_id', 'capacity'];
        $missing_fields = [];
        
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                $missing_fields[] = $field;
            }
        }
        
        if (!empty($missing_fields)) {
            throw new Exception("Please fill in all required fields: " . implode(', ', $missing_fields));
        }
        
        $section_name = mysqli_real_escape_string($conn, $_POST['section_name']);
        $class_id = mysqli_real_escape_string($conn, $_POST['class_id']);
        $capacity = mysqli_real_escape_string($conn, $_POST['capacity']);
        $room_number = mysqli_real_escape_string($conn, $_POST['room_number'] ?? '');
        $section_teacher_id = mysqli_real_escape_string($conn, $_POST['section_teacher_id'] ?? '');
        
        // Check if section already exists for this class
        $check_query = "SELECT id FROM sections WHERE section_name = '$section_name' AND class_id = '$class_id' AND status = 'active'";
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            throw new Exception("This section already exists for the selected class");
        }
        
        // Insert into database
        $sql = "INSERT INTO sections (section_name, class_id, capacity, room_number, section_teacher_id, created_by) 
                VALUES ('$section_name', '$class_id', '$capacity', '$room_number', '$section_teacher_id', '$admin_id')";
        
        if (mysqli_query($conn, $sql)) {
            $section_id = mysqli_insert_id($conn);
            $response['success'] = true;
            $response['message'] = "Section added successfully! (Added by " . $admin_name . " at " . date('Y-m-d H:i:s') . ")";
            $response['data']['section_id'] = $section_id;
            $response['data']['section_name'] = $section_name;
        } else {
            throw new Exception("Database error: " . mysqli_error($conn));
        }
    }
    elseif ($action == 'edit_class') {
        if (empty($_POST['class_id']) || empty($_POST['class_name'])) {
            throw new Exception("Class ID and name are required");
        }
        
        $class_id = mysqli_real_escape_string($conn, $_POST['class_id']);
        $class_name = mysqli_real_escape_string($conn, $_POST['class_name']);
        
        // Check if class name already exists (excluding current class)
        $check_query = "SELECT id FROM classes WHERE class_name = '$class_name' AND id != '$class_id' AND status = 'active'";
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            throw new Exception("This class name already exists");
        }
        
        // Update class
        $sql = "UPDATE classes SET class_name = '$class_name' WHERE id = '$class_id'";
        
        if (mysqli_query($conn, $sql)) {
            $response['success'] = true;
            $response['message'] = "Class updated successfully!";
            $response['data']['class_id'] = $class_id;
            $response['data']['class_name'] = $class_name;
        } else {
            throw new Exception("Database error: " . mysqli_error($conn));
        }
    }
    elseif ($action == 'edit_section') {
        $required_fields = ['section_id', 'section_name', 'class_id', 'capacity'];
        $missing_fields = [];
        
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                $missing_fields[] = $field;
            }
        }
        
        if (!empty($missing_fields)) {
            throw new Exception("Please fill in all required fields: " . implode(', ', $missing_fields));
        }
        
        $section_id = mysqli_real_escape_string($conn, $_POST['section_id']);
        $section_name = mysqli_real_escape_string($conn, $_POST['section_name']);
        $class_id = mysqli_real_escape_string($conn, $_POST['class_id']);
        $capacity = mysqli_real_escape_string($conn, $_POST['capacity']);
        $room_number = mysqli_real_escape_string($conn, $_POST['room_number'] ?? '');
        $section_teacher_id = mysqli_real_escape_string($conn, $_POST['section_teacher_id'] ?? '');
        
        // Check if section name already exists for this class (excluding current section)
        $check_query = "SELECT id FROM sections WHERE section_name = '$section_name' AND class_id = '$class_id' AND id != '$section_id' AND status = 'active'";
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            throw new Exception("This section already exists for the selected class");
        }
        
        // Update section
        $sql = "UPDATE sections 
                SET section_name = '$section_name', class_id = '$class_id', capacity = '$capacity', 
                    room_number = '$room_number', section_teacher_id = '$section_teacher_id' 
                WHERE id = '$section_id'";
        
        if (mysqli_query($conn, $sql)) {
            $response['success'] = true;
            $response['message'] = "Section updated successfully!";
            $response['data']['section_id'] = $section_id;
        } else {
            throw new Exception("Database error: " . mysqli_error($conn));
        }
    }
    elseif ($action == 'delete_class') {
        if (empty($_POST['class_id'])) {
            throw new Exception("Class ID is required");
        }
        
        $class_id = mysqli_real_escape_string($conn, $_POST['class_id']);
        
        // Check if class has sections
        $check_sections = "SELECT id FROM sections WHERE class_id = '$class_id' AND status = 'active'";
        $section_result = mysqli_query($conn, $check_sections);
        
        if (mysqli_num_rows($section_result) > 0) {
            throw new Exception("Cannot delete class. It has sections assigned to it.");
        }
        
        // Delete class (soft delete by setting status to inactive)
        $sql = "UPDATE classes SET status = 'inactive' WHERE id = '$class_id'";
        
        if (mysqli_query($conn, $sql)) {
            $response['success'] = true;
            $response['message'] = "Class deleted successfully!";
        } else {
            throw new Exception("Database error: " . mysqli_error($conn));
        }
    }
    elseif ($action == 'delete_section') {
        if (empty($_POST['section_id'])) {
            throw new Exception("Section ID is required");
        }
        
        $section_id = mysqli_real_escape_string($conn, $_POST['section_id']);
        
        // Delete section (soft delete by setting status to inactive)
        $sql = "UPDATE sections SET status = 'inactive' WHERE id = '$section_id'";
        
        if (mysqli_query($conn, $sql)) {
            $response['success'] = true;
            $response['message'] = "Section deleted successfully!";
        } else {
            throw new Exception("Database error: " . mysqli_error($conn));
        }
    }
    else {
        throw new Exception("Unknown action: " . $action);
    }
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    error_log("Class AJAX Error: " . $e->getMessage());
}

echo json_encode($response);
exit();
?>