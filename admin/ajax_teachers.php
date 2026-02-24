<?php
include '../config/conn.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'add_teacher':
        case 'update_teacher':
            $response = handleTeacher($conn, $_POST, $_FILES);
            echo json_encode($response);
            break;
            
        case 'check_username':
            $response = checkUsername($conn, $_POST['username'], $_POST['teacher_id'] ?? null);
            echo json_encode($response);
            break;
            
        case 'check_email':
            $response = checkEmail($conn, $_POST['email'], $_POST['teacher_id'] ?? null);
            echo json_encode($response);
            break;
            
        case 'delete_teacher':
            $response = deleteTeacher($conn, $_POST['teacher_id']);
            echo json_encode($response);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
}

function handleTeacher($conn, $data, $files) {
    try {
        // Required field validation
        $required_fields = ['full_name', 'username', 'email', 'phone', 'gender', 'dob', 'address', 'hire_date', 'salary'];
        
        foreach ($required_fields as $field) {
            if (empty($data[$field])) {
                return ['success' => false, 'message' => ucfirst(str_replace('_', ' ', $field)) . ' is required'];
            }
        }
        
        // Clean input data
        $teacher_id = isset($data['teacher_id']) ? intval($data['teacher_id']) : null;
        $full_name = mysqli_real_escape_string($conn, trim($data['full_name']));
        $username = mysqli_real_escape_string($conn, trim($data['username']));
        $email = mysqli_real_escape_string($conn, strtolower(trim($data['email'])));
        $phone = mysqli_real_escape_string($conn, trim($data['phone']));
        $gender = mysqli_real_escape_string($conn, $data['gender']);
        $dob = mysqli_real_escape_string($conn, $data['dob']);
        $address = mysqli_real_escape_string($conn, trim($data['address']));
        $subjects = mysqli_real_escape_string($conn, trim($data['subjects'] ?? ''));
        $hire_date = mysqli_real_escape_string($conn, $data['hire_date']);
        $salary = floatval($data['salary']);
        $status = mysqli_real_escape_string($conn, $data['status'] ?? 'active');
        
        // Optional fields
        $nationality = mysqli_real_escape_string($conn, trim($data['nationality'] ?? ''));
        $id_number = mysqli_real_escape_string($conn, trim($data['id_number'] ?? ''));
        $emergency_contact = mysqli_real_escape_string($conn, trim($data['emergency_contact'] ?? ''));
        $emergency_phone = mysqli_real_escape_string($conn, trim($data['emergency_phone'] ?? ''));
        $highest_degree = mysqli_real_escape_string($conn, trim($data['highest_degree'] ?? ''));
        $university = mysqli_real_escape_string($conn, trim($data['university'] ?? ''));
        $graduation_year = mysqli_real_escape_string($conn, trim($data['graduation_year'] ?? ''));
        $specialization = mysqli_real_escape_string($conn, trim($data['specialization'] ?? ''));
        $certifications = mysqli_real_escape_string($conn, trim($data['certifications'] ?? ''));
        $experience = intval($data['experience'] ?? 0);
        $previous_school = mysqli_real_escape_string($conn, trim($data['previous_school'] ?? ''));
        $skills = mysqli_real_escape_string($conn, trim($data['skills'] ?? ''));
        $languages = mysqli_real_escape_string($conn, trim($data['languages'] ?? ''));
        $references_info = mysqli_real_escape_string($conn, trim($data['references_info'] ?? ''));
        $bank_account = mysqli_real_escape_string($conn, trim($data['bank_account'] ?? ''));
        $bank_name = mysqli_real_escape_string($conn, trim($data['bank_name'] ?? ''));
        $medical_conditions = mysqli_real_escape_string($conn, trim($data['medical_conditions'] ?? ''));
        $allergies = mysqli_real_escape_string($conn, trim($data['allergies'] ?? ''));
        $blood_group = mysqli_real_escape_string($conn, $data['blood_group'] ?? '');
        
        // Validate email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Invalid email format'];
        }
        
        // Validate dates
        $today = date('Y-m-d');
        if ($dob > $today) {
            return ['success' => false, 'message' => 'Date of birth cannot be in the future'];
        }
        if ($hire_date > $today) {
            return ['success' => false, 'message' => 'Hire date cannot be in the future'];
        }
        
        // Check if username exists (excluding current teacher for update)
        $check_username = checkUsername($conn, $username, $teacher_id);
        if (!$check_username['available']) {
            return ['success' => false, 'message' => 'Username already exists'];
        }
        
        // Check if email exists (excluding current teacher for update)
        $check_email = checkEmail($conn, $email, $teacher_id);
        if (!$check_email['available']) {
            return ['success' => false, 'message' => 'Email already exists'];
        }
        
        // Handle photo upload
        $photo_name = '';
        if (isset($files['photo']) && $files['photo']['error'] == UPLOAD_ERR_OK) {
            $photo = $files['photo'];
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $max_size = 5 * 1024 * 1024; // 5MB
            
            if (!in_array($photo['type'], $allowed_types)) {
                return ['success' => false, 'message' => 'Invalid image format. Only JPG, PNG, GIF, and WebP are allowed'];
            }
            
            if ($photo['size'] > $max_size) {
                return ['success' => false, 'message' => 'Image size too large. Maximum 5MB allowed'];
            }
            
            $file_extension = pathinfo($photo['name'], PATHINFO_EXTENSION);
            $photo_name = time() . '_' . uniqid() . '.' . $file_extension;
            $upload_dir = '../uploads/teachers/';
            $upload_path = $upload_dir . $photo_name;
            
            // Create upload directory if it doesn't exist
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            if (!move_uploaded_file($photo['tmp_name'], $upload_path)) {
                return ['success' => false, 'message' => 'Failed to upload image'];
            }
        }
        
        if ($action === 'add_teacher') {
            // Handle password for new teacher
            $password = $data['password'] ?? '';
            
            if (empty($password)) {
                return ['success' => false, 'message' => 'Password is required for new teacher'];
            }
            if (strlen($password) < 6) {
                return ['success' => false, 'message' => 'Password must be at least 6 characters'];
            }
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert new teacher
            $query = "INSERT INTO users (
                full_name, username, email, phone, gender, dob, address,
                subjects, hire_date, salary, status, role, password,
                nationality, id_number, emergency_contact, emergency_phone,
                highest_degree, university, graduation_year, specialization,
                certifications, experience, previous_school, skills, languages,
                references_info, bank_account, bank_name, medical_conditions,
                allergies, blood_group";
            
            // Add photo column if photo is uploaded
            if (!empty($photo_name)) {
                $query .= ", photo";
            }
            
            $query .= ", created_at) VALUES (
                '$full_name', '$username', '$email', '$phone', '$gender', '$dob', '$address',
                '$subjects', '$hire_date', $salary, '$status', 'teacher', '$hashed_password',
                '$nationality', '$id_number', '$emergency_contact', '$emergency_phone',
                '$highest_degree', '$university', '$graduation_year', '$specialization',
                '$certifications', $experience, '$previous_school', '$skills', '$languages',
                '$references_info', '$bank_account', '$bank_name', '$medical_conditions',
                '$allergies', '$blood_group'";
            
            // Add photo value if photo is uploaded
            if (!empty($photo_name)) {
                $query .= ", '$photo_name'";
            }
            
            $query .= ", NOW())";
            
            if (mysqli_query($conn, $query)) {
                $teacher_id = mysqli_insert_id($conn);
                return [
                    'success' => true, 
                    'message' => 'Teacher added successfully',
                    'teacher_id' => $teacher_id,
                    'redirect' => 'teachers.php'
                ];
            } else {
                // Delete uploaded photo if insert failed
                if ($photo_name && file_exists($upload_path)) {
                    unlink($upload_path);
                }
                return ['success' => false, 'message' => 'Failed to add teacher: ' . mysqli_error($conn)];
            }
            
        } else {
            // Update existing teacher
            // Build SET clause array
            $set_clauses = [
                "full_name = '$full_name'",
                "username = '$username'",
                "email = '$email'",
                "phone = '$phone'",
                "gender = '$gender'",
                "dob = '$dob'",
                "address = '$address'",
                "subjects = '$subjects'",
                "hire_date = '$hire_date'",
                "salary = $salary",
                "status = '$status'",
                "nationality = '$nationality'",
                "id_number = '$id_number'",
                "emergency_contact = '$emergency_contact'",
                "emergency_phone = '$emergency_phone'",
                "highest_degree = '$highest_degree'",
                "university = '$university'",
                "graduation_year = '$graduation_year'",
                "specialization = '$specialization'",
                "certifications = '$certifications'",
                "experience = $experience",
                "previous_school = '$previous_school'",
                "skills = '$skills'",
                "languages = '$languages'",
                "references_info = '$references_info'",
                "bank_account = '$bank_account'",
                "bank_name = '$bank_name'",
                "medical_conditions = '$medical_conditions'",
                "allergies = '$allergies'",
                "blood_group = '$blood_group'"
            ];
            
            // Handle password update if provided
            $password = $data['password'] ?? '';
            if (!empty($password)) {
                if (strlen($password) < 6) {
                    return ['success' => false, 'message' => 'Password must be at least 6 characters'];
                }
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $set_clauses[] = "password = '$hashed_password'";
            }
            
            // Handle photo update if uploaded
            if (!empty($photo_name)) {
                $set_clauses[] = "photo = '$photo_name'";
            }
            
            // Add updated_at timestamp
            $set_clauses[] = "updated_at = NOW()";
            
            // Build the complete query
            $query = "UPDATE users SET " . implode(", ", $set_clauses) . 
                     " WHERE id = $teacher_id AND role = 'teacher'";
            
            if (mysqli_query($conn, $query)) {
                return [
                    'success' => true, 
                    'message' => 'Teacher updated successfully',
                    'redirect' => 'teachers.php'
                ];
            } else {
                return ['success' => false, 'message' => 'Failed to update teacher: ' . mysqli_error($conn)];
            }
        }
        
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
    }
}

function checkUsername($conn, $username, $exclude_id = null) {
    $username = mysqli_real_escape_string($conn, trim($username));
    $query = "SELECT id FROM users WHERE username = '$username' AND role = 'teacher'";
    
    if ($exclude_id) {
        $query .= " AND id != $exclude_id";
    }
    
    $result = mysqli_query($conn, $query);
    return ['available' => mysqli_num_rows($result) === 0];
}

function checkEmail($conn, $email, $exclude_id = null) {
    $email = mysqli_real_escape_string($conn, strtolower(trim($email)));
    $query = "SELECT id FROM users WHERE email = '$email' AND role = 'teacher'";
    
    if ($exclude_id) {
        $query .= " AND id != $exclude_id";
    }
    
    $result = mysqli_query($conn, $query);
    return ['available' => mysqli_num_rows($result) === 0];
}
function deleteTeacher($conn, $teacher_id) {
    $teacher_id = intval($teacher_id);
    
    try {
        // Start transaction
        mysqli_begin_transaction($conn);
        
        // 1. First, get the teacher info and photo
        $query = "SELECT photo FROM users WHERE id = $teacher_id AND role = 'teacher'";
        $result = mysqli_query($conn, $query);
        
        if (mysqli_num_rows($result) === 0) {
            throw new Exception('Teacher not found');
        }
        
        $teacher = mysqli_fetch_assoc($result);
        
        // 2. Get all classes where this teacher is the class teacher
        $classes_query = "SELECT id FROM classes WHERE class_teacher_id = $teacher_id";
        $classes_result = mysqli_query($conn, $classes_query);
        
        // 3. Set class_teacher_id to NULL for those classes
        if (mysqli_num_rows($classes_result) > 0) {
            $update_classes = "UPDATE classes SET class_teacher_id = NULL WHERE class_teacher_id = $teacher_id";
            if (!mysqli_query($conn, $update_classes)) {
                throw new Exception('Failed to update classes: ' . mysqli_error($conn));
            }
        }
        
        // 4. Get all sections where this teacher is the section teacher
        $sections_query = "SELECT id FROM sections WHERE section_teacher_id = $teacher_id";
        $sections_result = mysqli_query($conn, $sections_query);
        
        // 5. Set section_teacher_id to NULL for those sections
        if (mysqli_num_rows($sections_result) > 0) {
            $update_sections = "UPDATE sections SET section_teacher_id = NULL WHERE section_teacher_id = $teacher_id";
            if (!mysqli_query($conn, $update_sections)) {
                throw new Exception('Failed to update sections: ' . mysqli_error($conn));
            }
        }
        
        // 6. Delete related records in child tables (order matters)
        $tables_to_delete = [
            'leave_applications',      // teacher_id   // created_by (if teacher created it)
            'teacher_assignments',     // teacher_id
            'teacher_sections',        // teacher_id
            'subject_teachers',        // teacher_id
        ];
        
        foreach ($tables_to_delete as $table) {
            $delete_query = "DELETE FROM `$table` WHERE teacher_id = $teacher_id";
            mysqli_query($conn, $delete_query);
            
            // Check for errors
            if (mysqli_error($conn)) {
                throw new Exception("Error deleting from $table: " . mysqli_error($conn));
            }
        }
        
        // 7. Delete from class_schedules if teacher is assigned
        $delete_schedules = "DELETE FROM class_schedules WHERE teacher_id = $teacher_id";
        mysqli_query($conn, $delete_schedules);
        
        // 8. Check other tables that might reference teachers
        $other_tables = [
            'assignments' => 'teacher_id',
            'exam_results' => 'recorded_by', // if teacher recorded results
            'exam_results' => 'created_by',  // if teacher created results
            'exam_results' => 'updated_by',  // if teacher updated results
            'events' => 'created_by',        // if teacher created events
            'exams' => 'created_by',         // if teacher created exams
            'attendance' => 'recorded_by',   // if teacher recorded attendance
            'invoices' => 'created_by',      // if teacher created invoices
        ];
        
        // Update these tables to set the reference to NULL or another user
        foreach ($other_tables as $table => $column) {
            // Update instead of delete for these references
            $update_query = "UPDATE `$table` SET $column = NULL WHERE $column = $teacher_id";
            mysqli_query($conn, $update_query);
        }
        
        // 9. Now delete the teacher from users table
        $delete_teacher = "DELETE FROM users WHERE id = $teacher_id AND role = 'teacher'";
        if (!mysqli_query($conn, $delete_teacher)) {
            throw new Exception('Failed to delete teacher: ' . mysqli_error($conn));
        }
        
        $affected_rows = mysqli_affected_rows($conn);
        
        if ($affected_rows > 0) {
            // 10. Delete photo file if exists
            if (!empty($teacher['photo'])) {
                $photo_path = '../uploads/teachers/' . $teacher['photo'];
                if (file_exists($photo_path)) {
                    unlink($photo_path);
                }
            }
            
            // Commit transaction
            mysqli_commit($conn);
            
            return [
                'success' => true, 
                'message' => 'Teacher deleted successfully',
                'deleted_classes_count' => mysqli_num_rows($classes_result),
                'deleted_sections_count' => mysqli_num_rows($sections_result)
            ];
        } else {
            throw new Exception('Teacher not found or already deleted');
        }
        
    } catch (Exception $e) {
        // Rollback transaction on error
        mysqli_rollback($conn);
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

mysqli_close($conn);
?>