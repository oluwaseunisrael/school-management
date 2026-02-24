<?php
session_start();
require_once '../config/conn.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized access'
    ]);
    exit();
}

$response = [
    'success' => false,
    'message' => '',
    'errors' => []
];

try {
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $student_id = isset($_POST['student_id']) ? intval($_POST['student_id']) : 0;
        
        if ($student_id <= 0) {
            $response['message'] = 'Invalid student ID';
            echo json_encode($response);
            exit();
        }
        
        // Get form data - use default values if not set
        $fullName = trim($_POST['fullName'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $dob = $_POST['dob'] ?? '';
        $gender = $_POST['gender'] ?? '';
        $nationality = trim($_POST['nationality'] ?? '');
        $idNumber = trim($_POST['idNumber'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $emergencyContact = trim($_POST['emergencyContact'] ?? '');
        $emergencyPhone = trim($_POST['emergencyPhone'] ?? '');
        $admissionDate = $_POST['admissionDate'] ?? '';
        $class = $_POST['class'] ?? '';
        $section = $_POST['section'] ?? '';
        $rollNumber = trim($_POST['rollNumber'] ?? '');
        $previousSchool = trim($_POST['previousSchool'] ?? '');
        $previousGrades = trim($_POST['previousGrades'] ?? '');
        $medicalConditions = trim($_POST['medicalConditions'] ?? '');
        $allergies = trim($_POST['allergies'] ?? '');
        $bloodGroup = $_POST['bloodGroup'] ?? '';
        $parent_id = $_POST['parent_id'] ?? '';
        $password = $_POST['password'] ?? '';
        
        // Debug: Log received data (remove in production)
        error_log("Updating student $student_id");
        
        // Handle file upload
        $photoPath = null;
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
            error_log("Photo upload detected");
            
            // Get current photo to delete later if needed
            $stmt = $conn->prepare("SELECT photo FROM students WHERE id = ?");
            $stmt->bind_param("i", $student_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $oldPhoto = $result->fetch_assoc()['photo'] ?? '';
            $stmt->close();
            
            $targetDir = "../uploads/students/";
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true);
            }
            
            $fileExtension = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $fileName = 'student_' . $student_id . '_' . time() . '.' . strtolower($fileExtension);
            $targetFilePath = $targetDir . $fileName;
            
            $allowTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            if (in_array(strtolower($fileExtension), $allowTypes)) {
                if ($_FILES['photo']['size'] <= 5 * 1024 * 1024) {
                    if (move_uploaded_file($_FILES['photo']['tmp_name'], $targetFilePath)) {
                        $photoPath = $targetFilePath;
                        
                        // Delete old photo if exists
                        if (!empty($oldPhoto) && file_exists($oldPhoto)) {
                            @unlink($oldPhoto);
                        }
                        error_log("Photo uploaded successfully: $targetFilePath");
                    } else {
                        error_log("Failed to move uploaded file");
                    }
                } else {
                    error_log("File too large: " . $_FILES['photo']['size']);
                }
            } else {
                error_log("Invalid file type: $fileExtension");
            }
        }
        
        // Prepare SQL query
        $sql = "UPDATE students SET
            username = ?, 
            full_name = ?, 
            dob = ?, 
            gender = ?, 
            nationality = ?, 
            id_number = ?, 
            address = ?, 
            phone = ?, 
            email = ?, 
            emergency_contact = ?, 
            emergency_phone = ?, 
            admission_date = ?, 
            class = ?, 
            section = ?, 
            roll_number = ?, 
            previous_school = ?, 
            previous_grades = ?, 
            medical_conditions = ?, 
            allergies = ?, 
            blood_group = ?, 
            parent_id = ?, 
            updated_at = NOW()";
        
        // Add photo if uploaded
        if ($photoPath) {
            $sql .= ", photo = ?";
        }
        
        // Add password if provided
        if (!empty($password)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $sql .= ", password = ?";
        }
        
        $sql .= " WHERE id = ?";
        
        $stmt = $conn->prepare($sql);
        
        if ($photoPath && !empty($password)) {
            $stmt->bind_param("ssssssssssssssssssssssi", 
                $username, $fullName, $dob, $gender, $nationality, $idNumber,
                $address, $phone, $email, $emergencyContact,
                $emergencyPhone, $admissionDate, $class, $section, $rollNumber,
                $previousSchool, $previousGrades, $medicalConditions, $allergies,
                $bloodGroup, $parent_id, $photoPath, $hashed_password, $student_id);
        } elseif ($photoPath) {
            $stmt->bind_param("sssssssssssssssssssssi", 
                $username, $fullName, $dob, $gender, $nationality, $idNumber,
                $address, $phone, $email, $emergencyContact,
                $emergencyPhone, $admissionDate, $class, $section, $rollNumber,
                $previousSchool, $previousGrades, $medicalConditions, $allergies,
                $bloodGroup, $parent_id, $photoPath, $student_id);
        } elseif (!empty($password)) {
            $stmt->bind_param("sssssssssssssssssssssi", 
                $username, $fullName, $dob, $gender, $nationality, $idNumber,
                $address, $phone, $email, $emergencyContact,
                $emergencyPhone, $admissionDate, $class, $section, $rollNumber,
                $previousSchool, $previousGrades, $medicalConditions, $allergies,
                $bloodGroup, $parent_id, $hashed_password, $student_id);
        } else {
            $stmt->bind_param("ssssssssssssssssssssi", 
                $username, $fullName, $dob, $gender, $nationality, $idNumber,
                $address, $phone, $email, $emergencyContact,
                $emergencyPhone, $admissionDate, $class, $section, $rollNumber,
                $previousSchool, $previousGrades, $medicalConditions, $allergies,
                $bloodGroup, $parent_id, $student_id);
        }
        
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Student updated successfully';
            $response['student_id'] = $student_id;
            if ($photoPath) {
                $response['photo'] = $photoPath;
            }
            error_log("Student $student_id updated successfully");
        } else {
            $response['message'] = 'Error updating student: ' . $stmt->error;
            error_log("SQL Error: " . $stmt->error);
        }
        
        $stmt->close();
    } else {
        $response['message'] = 'Invalid request method';
    }
} catch (Exception $e) {
    $response['message'] = 'Server error: ' . $e->getMessage();
    error_log("Exception: " . $e->getMessage());
}

echo json_encode($response);
?>