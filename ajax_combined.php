<?php
session_start();
include 'config/conn.php';

header('Content-Type: application/json');

// Function to generate custom student ID
function generateStudentID($conn) {
    // Format: ADINO + Year + Month + Day + Random 3 digits
    // Example: ADINO202658143
    // Where: ADINO (prefix) + 2026 (year) + 58 (day of year) + 143 (random)
    
    $prefix = "ADINO";
    $year = date('Y'); // Current year (2026)
    $day_of_year = date('z') + 1; // Day of year (1-366)
    $random = str_pad(rand(0, 999), 3, '0', STR_PAD_LEFT); // Random 3 digits
    
    // Format day of year as 3 digits
    $day_formatted = str_pad($day_of_year, 3, '0', STR_PAD_LEFT);
    
    // Generate the ID
    $student_id = $prefix . $year . $day_formatted . $random;
    
    // Check if this ID already exists
    $check_query = "SELECT id FROM students WHERE student_id = '$student_id'";
    $check_result = mysqli_query($conn, $check_query);
    
    // If it exists, generate a new one
    if (mysqli_num_rows($check_result) > 0) {
        return generateStudentID($conn); // Recursive call to generate new ID
    }
    
    return $student_id;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_student_with_parent') {
        $errors = [];
        $response = ['success' => false, 'message' => '', 'errors' => []];
        
        // Parent Data
        $parent_fullname = mysqli_real_escape_string($conn, $_POST['parent_fullname']);
        $parent_username = mysqli_real_escape_string($conn, $_POST['parent_username']);
        $parent_email = mysqli_real_escape_string($conn, $_POST['parent_email']);
        $parent_gender = mysqli_real_escape_string($conn, $_POST['parent_gender']);
        $parent_birth = !empty($_POST['parent_birth']) ? mysqli_real_escape_string($conn, $_POST['parent_birth']) : NULL;
        $parent_address = mysqli_real_escape_string($conn, $_POST['parent_address']);
        $parent_contact = mysqli_real_escape_string($conn, $_POST['parent_contact']);
        $parent_password = password_hash($_POST['parent_password'], PASSWORD_DEFAULT);
        
        // Student Data
        $student_fullname = mysqli_real_escape_string($conn, $_POST['student_fullname']);
        $student_username = mysqli_real_escape_string($conn, $_POST['student_username']);
        $student_email = mysqli_real_escape_string($conn, $_POST['student_email']);
        $student_password = password_hash($_POST['student_password'], PASSWORD_DEFAULT);
        $student_dob = mysqli_real_escape_string($conn, $_POST['student_dob']);
        $student_gender = mysqli_real_escape_string($conn, $_POST['student_gender']);
        $student_nationality = mysqli_real_escape_string($conn, $_POST['student_nationality'] ?? 'Nigerian');
        $student_id_number = mysqli_real_escape_string($conn, $_POST['student_id_number'] ?? '');
        $student_address = mysqli_real_escape_string($conn, $_POST['student_address']);
        $student_phone = mysqli_real_escape_string($conn, $_POST['student_phone']);
        $emergency_contact = mysqli_real_escape_string($conn, $_POST['emergency_contact'] ?? '');
        $emergency_phone = mysqli_real_escape_string($conn, $_POST['emergency_phone'] ?? '');
        $admission_date = mysqli_real_escape_string($conn, $_POST['admission_date']);
        $class_id = intval($_POST['class_id']);
        $section_id = intval($_POST['section_id']);
        $roll_number = mysqli_real_escape_string($conn, $_POST['roll_number']);
        $previous_school = mysqli_real_escape_string($conn, $_POST['previous_school'] ?? '');
        $previous_grades = mysqli_real_escape_string($conn, $_POST['previous_grades'] ?? '');
        $medical_conditions = mysqli_real_escape_string($conn, $_POST['medical_conditions'] ?? '');
        $allergies = mysqli_real_escape_string($conn, $_POST['allergies'] ?? '');
        $blood_group = mysqli_real_escape_string($conn, $_POST['blood_group'] ?? '');
        
        // Get admin user ID (created_by)
        $admin_check = "SELECT id FROM users WHERE role = 'admin' LIMIT 1";
        $admin_result = mysqli_query($conn, $admin_check);
        if (mysqli_num_rows($admin_result) > 0) {
            $admin = mysqli_fetch_assoc($admin_result);
            $created_by = $admin['id'];
        } else {
            // Try to get any user if admin not found
            $user_check = "SELECT id FROM users LIMIT 1";
            $user_result = mysqli_query($conn, $user_check);
            if (mysqli_num_rows($user_result) > 0) {
                $user = mysqli_fetch_assoc($user_result);
                $created_by = $user['id'];
            } else {
                $created_by = NULL;
            }
        }
        
        // Start transaction
        mysqli_begin_transaction($conn);
        
        try {
            // Check if parent email already exists
            $check_parent = "SELECT id FROM parents WHERE email = '$parent_email' OR username = '$parent_username'";
            $parent_result = mysqli_query($conn, $check_parent);
            
            if (mysqli_num_rows($parent_result) > 0) {
                $errors['parent_email'] = 'Parent email or username already exists';
            }
            
            // Check if student email already exists
            $check_student = "SELECT id FROM students WHERE email = '$student_email' OR username = '$student_username'";
            $student_result = mysqli_query($conn, $check_student);
            
            if (mysqli_num_rows($student_result) > 0) {
                $errors['student_email'] = 'Student email or username already exists';
            }
            
            // If there are errors, return them
            if (!empty($errors)) {
                $response['errors'] = $errors;
                echo json_encode($response);
                exit();
            }
            
            // Generate custom student ID
            $custom_student_id = generateStudentID($conn);
            
            // Insert Parent
            $parent_query = "INSERT INTO parents (
                fullname, username, email, gender, birth, address, contact, password, created_at
            ) VALUES (
                '$parent_fullname', '$parent_username', '$parent_email', '$parent_gender', 
                " . ($parent_birth ? "'$parent_birth'" : "NULL") . ", 
                '$parent_address', '$parent_contact', '$parent_password', NOW()
            )";
            
            $parent_insert = mysqli_query($conn, $parent_query);
            
            if (!$parent_insert) {
                throw new Exception('Failed to insert parent: ' . mysqli_error($conn));
            }
            
            $parent_id = mysqli_insert_id($conn);
            
            // Handle Student Photo Upload
            $student_photo = '';
            if (isset($_FILES['student_photo']) && $_FILES['student_photo']['error'] === UPLOAD_ERR_OK) {
                $photo_name = time() . '_' . basename($_FILES['student_photo']['name']);
                $photo_tmp = $_FILES['student_photo']['tmp_name'];
                $upload_dir = '../uploads/students/';
                
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $photo_path = $upload_dir . $photo_name;
                
                // Validate image file
                $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
                $file_type = mime_content_type($photo_tmp);
                
                if (in_array($file_type, $allowed_types)) {
                    if (move_uploaded_file($photo_tmp, $photo_path)) {
                        $student_photo = 'uploads/students/' . $photo_name;
                    }
                }
            }
            
            // Prepare created_by value for SQL
            $created_by_sql = $created_by !== NULL ? $created_by : 'NULL';
            
            // Insert Student with custom ID
            $student_query = "INSERT INTO students (
                student_id, parent_id, username, password, full_name, dob, gender, nationality, id_number,
                photo, address, phone, email, emergency_contact, emergency_phone, admission_date,
                class, section, roll_number, previous_school, previous_grades, medical_conditions,
                allergies, blood_group, created_by, created_at, status
            ) VALUES (
                '$custom_student_id', $parent_id, '$student_username', '$student_password', '$student_fullname', 
                '$student_dob', '$student_gender', '$student_nationality', '$student_id_number',
                '$student_photo', '$student_address', '$student_phone', '$student_email', 
                '$emergency_contact', '$emergency_phone', '$admission_date', $class_id, 
                $section_id, '$roll_number', '$previous_school', '$previous_grades', 
                '$medical_conditions', '$allergies', '$blood_group', $created_by_sql, NOW(), 'active'
            )";
            
            $student_insert = mysqli_query($conn, $student_query);
            
            if (!$student_insert) {
                throw new Exception('Failed to insert student: ' . mysqli_error($conn));
            }
            
            $student_db_id = mysqli_insert_id($conn);
            
            // Commit transaction
            mysqli_commit($conn);
            
            $response['success'] = true;
            $response['message'] = 'Student and parent added successfully!';
            $response['parent_id'] = $parent_id;
            $response['student_id'] = $student_db_id;
            $response['custom_student_id'] = $custom_student_id;
            
        } catch (Exception $e) {
            // Rollback transaction on error
            mysqli_rollback($conn);
            $response['message'] = 'Error: ' . $e->getMessage();
            error_log("Student/Parent Insert Error: " . $e->getMessage());
        }
        
        echo json_encode($response);
        exit();
    }
}

echo json_encode(['success' => false, 'message' => 'Invalid request']);
?>