<?php
session_start();
include '../config/conn.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Set JSON header
header('Content-Type: application/json');

// Initialize response
$response = ['success' => false, 'message' => '', 'errors' => []];

try {
    // Get action
    $action = $_POST['action'] ?? '';
    $admin_id = $_SESSION['user_id'];
    
    switch ($action) {
        case 'add_class':
            $class_name = mysqli_real_escape_string($conn, trim($_POST['class_name'] ?? ''));
            
            // Validate
            if (empty($class_name)) {
                $response['errors']['class_name'] = "Class name is required";
            } else {
                // Check if class already exists
                $check_query = "SELECT id FROM classes WHERE class_name = '$class_name' AND status = 'active'";
                $check_result = mysqli_query($conn, $check_query);
                
                if (mysqli_num_rows($check_result) > 0) {
                    $response['errors']['class_name'] = "This class already exists";
                }
            }
            
            // If no errors, insert
            if (empty($response['errors'])) {
                $insert_query = "INSERT INTO classes (class_name, created_by) VALUES ('$class_name', '$admin_id')";
                
                if (mysqli_query($conn, $insert_query)) {
                    $class_id = mysqli_insert_id($conn);
                    $response['success'] = true;
                    $response['message'] = "Class added successfully!";
                    $response['class'] = [
                        'id' => $class_id,
                        'class_name' => $class_name,
                        'status' => 'active'
                    ];
                } else {
                    throw new Exception("Database error: " . mysqli_error($conn));
                }
            } else {
                $response['message'] = "Please correct the errors below";
            }
            break;
            
        case 'add_section':
            $section_name = mysqli_real_escape_string($conn, trim($_POST['section_name'] ?? ''));
            $class_id = mysqli_real_escape_string($conn, $_POST['class_id'] ?? '');
            $capacity = mysqli_real_escape_string($conn, $_POST['capacity'] ?? '');
            $room_number = mysqli_real_escape_string($conn, trim($_POST['room_number'] ?? ''));
            $section_teacher_id = mysqli_real_escape_string($conn, $_POST['section_teacher_id'] ?? '');
            
            // Validate
            if (empty($section_name)) $response['errors']['section_name'] = "Section name is required";
            if (empty($class_id)) $response['errors']['class_id'] = "Class is required";
            if (empty($capacity)) $response['errors']['capacity'] = "Capacity is required";
            
            if (empty($response['errors'])) {
                // Check if section already exists for this class
                $check_query = "SELECT id FROM sections WHERE section_name = '$section_name' AND class_id = '$class_id'";
                $check_result = mysqli_query($conn, $check_query);
                
                if (mysqli_num_rows($check_result) > 0) {
                    $response['errors']['section_name'] = "This section already exists for the selected class";
                }
            }
            
            // If no errors, insert
            if (empty($response['errors'])) {
                $insert_query = "INSERT INTO sections (section_name, class_id, capacity, room_number, section_teacher_id, created_by) 
                                VALUES ('$section_name', '$class_id', '$capacity', '$room_number', " . 
                                ($section_teacher_id ? "'$section_teacher_id'" : "NULL") . ", '$admin_id')";
                
                if (mysqli_query($conn, $insert_query)) {
                    $section_id = mysqli_insert_id($conn);
                    
                    // Get section details with class name and teacher name
                    $section_query = "SELECT s.*, c.class_name, u.full_name as teacher_name 
                                     FROM sections s 
                                     LEFT JOIN classes c ON s.class_id = c.id 
                                     LEFT JOIN users u ON s.section_teacher_id = u.id 
                                     WHERE s.id = '$section_id'";
                    $section_result = mysqli_query($conn, $section_query);
                    $section = mysqli_fetch_assoc($section_result);
                    
                    $response['success'] = true;
                    $response['message'] = "Section added successfully!";
                    $response['section'] = $section;
                } else {
                    throw new Exception("Database error: " . mysqli_error($conn));
                }
            } else {
                $response['message'] = "Please correct the errors below";
            }
            break;
            
        case 'assign_section_teacher':
            $section_id = mysqli_real_escape_string($conn, $_POST['section_id'] ?? '');
            $teacher_id = mysqli_real_escape_string($conn, $_POST['teacher_id'] ?? '');
            
            // Validate
            if (empty($section_id)) $response['errors']['section_id'] = "Section is required";
            if (empty($teacher_id)) $response['errors']['teacher_id'] = "Teacher is required";
            
            if (empty($response['errors'])) {
                // Verify teacher exists and is actually a teacher
                $teacher_check = mysqli_query($conn, "SELECT id FROM users WHERE id = '$teacher_id' AND role = 'teacher'");
                if (mysqli_num_rows($teacher_check) == 0) {
                    $response['errors']['teacher_id'] = "Invalid teacher selected";
                }
            }
            
            // If no errors, update
            if (empty($response['errors'])) {
                $update_query = "UPDATE sections SET section_teacher_id = '$teacher_id' WHERE id = '$section_id'";
                
                if (mysqli_query($conn, $update_query)) {
                    // Get updated section details
                    $section_query = "SELECT s.*, c.class_name, u.full_name as teacher_name 
                                     FROM sections s 
                                     LEFT JOIN classes c ON s.class_id = c.id 
                                     LEFT JOIN users u ON s.section_teacher_id = u.id 
                                     WHERE s.id = '$section_id'";
                    $section_result = mysqli_query($conn, $section_query);
                    $section = mysqli_fetch_assoc($section_result);
                    
                    $response['success'] = true;
                    $response['message'] = "Section teacher assigned successfully!";
                    $response['section'] = $section;
                } else {
                    throw new Exception("Database error: " . mysqli_error($conn));
                }
            } else {
                $response['message'] = "Please correct the errors below";
            }
            break;
            
        case 'edit_class':
            $class_id = mysqli_real_escape_string($conn, $_POST['class_id'] ?? '');
            $class_name = mysqli_real_escape_string($conn, trim($_POST['class_name'] ?? ''));
            
            // Validate
            if (empty($class_name)) {
                $response['errors']['class_name'] = "Class name is required";
            } else {
                // Check if class name already exists (excluding current class)
                $check_query = "SELECT id FROM classes WHERE class_name = '$class_name' AND id != '$class_id' AND status = 'active'";
                $check_result = mysqli_query($conn, $check_query);
                
                if (mysqli_num_rows($check_result) > 0) {
                    $response['errors']['class_name'] = "This class name already exists";
                }
            }
            
            // If no errors, update
            if (empty($response['errors'])) {
                $update_query = "UPDATE classes SET class_name = '$class_name' WHERE id = '$class_id'";
                
                if (mysqli_query($conn, $update_query)) {
                    $response['success'] = true;
                    $response['message'] = "Class updated successfully!";
                    $response['class'] = [
                        'id' => $class_id,
                        'class_name' => $class_name
                    ];
                } else {
                    throw new Exception("Database error: " . mysqli_error($conn));
                }
            } else {
                $response['message'] = "Please correct the errors below";
            }
            break;
            
        case 'edit_section':
            $section_id = mysqli_real_escape_string($conn, $_POST['section_id'] ?? '');
            $section_name = mysqli_real_escape_string($conn, trim($_POST['section_name'] ?? ''));
            $class_id = mysqli_real_escape_string($conn, $_POST['class_id'] ?? '');
            $capacity = mysqli_real_escape_string($conn, $_POST['capacity'] ?? '');
            $room_number = mysqli_real_escape_string($conn, trim($_POST['room_number'] ?? ''));
            $section_teacher_id = mysqli_real_escape_string($conn, $_POST['section_teacher_id'] ?? '');
            
            // Validate
            if (empty($section_name)) $response['errors']['section_name'] = "Section name is required";
            if (empty($class_id)) $response['errors']['class_id'] = "Class is required";
            if (empty($capacity)) $response['errors']['capacity'] = "Capacity is required";
            
            if (empty($response['errors'])) {
                // Check if section name already exists for this class (excluding current section)
                $check_query = "SELECT id FROM sections WHERE section_name = '$section_name' AND class_id = '$class_id' AND id != '$section_id'";
                $check_result = mysqli_query($conn, $check_query);
                
                if (mysqli_num_rows($check_result) > 0) {
                    $response['errors']['section_name'] = "This section already exists for the selected class";
                }
            }
            
            // If no errors, update
            if (empty($response['errors'])) {
                $update_query = "UPDATE sections 
                                SET section_name = '$section_name', 
                                    class_id = '$class_id', 
                                    capacity = '$capacity', 
                                    room_number = '$room_number', 
                                    section_teacher_id = " . ($section_teacher_id ? "'$section_teacher_id'" : "NULL") . "
                                WHERE id = '$section_id'";
                
                if (mysqli_query($conn, $update_query)) {
                    // Get updated section details
                    $section_query = "SELECT s.*, c.class_name, u.full_name as teacher_name 
                                     FROM sections s 
                                     LEFT JOIN classes c ON s.class_id = c.id 
                                     LEFT JOIN users u ON s.section_teacher_id = u.id 
                                     WHERE s.id = '$section_id'";
                    $section_result = mysqli_query($conn, $section_query);
                    $section = mysqli_fetch_assoc($section_result);
                    
                    $response['success'] = true;
                    $response['message'] = "Section updated successfully!";
                    $response['section'] = $section;
                } else {
                    throw new Exception("Database error: " . mysqli_error($conn));
                }
            } else {
                $response['message'] = "Please correct the errors below";
            }
            break;
            
        case 'delete':
            $type = $_POST['type'] ?? '';
            $id = $_POST['id'] ?? '';
            
            if ($type === 'class') {
                // Check if class has sections before deleting
                $check_sections = "SELECT id FROM sections WHERE class_id = '$id'";
                $section_result = mysqli_query($conn, $check_sections);
                
                if (mysqli_num_rows($section_result) > 0) {
                    $response['message'] = "Cannot delete class. It has sections assigned to it.";
                } else {
                    $delete_query = "DELETE FROM classes WHERE id = '$id'";
                    if (mysqli_query($conn, $delete_query)) {
                        $response['success'] = true;
                        $response['message'] = "Class deleted successfully!";
                    } else {
                        throw new Exception("Database error: " . mysqli_error($conn));
                    }
                }
            } elseif ($type === 'section') {
                $delete_query = "DELETE FROM sections WHERE id = '$id'";
                if (mysqli_query($conn, $delete_query)) {
                    $response['success'] = true;
                    $response['message'] = "Section deleted successfully!";
                } else {
                    throw new Exception("Database error: " . mysqli_error($conn));
                }
            } else {
                $response['message'] = "Invalid delete type";
            }
            break;
            
        default:
            $response['message'] = "Invalid action";
    }
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
mysqli_close($conn);
?>