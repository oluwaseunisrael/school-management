<?php
session_start();
include '../config/conn.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

if ($_POST['action'] == 'add_student') {
    try {
        // Generate unique student ID
        $student_id = 'ADINO' . date('Y') . str_pad(mt_rand(1, 99999), 5, '0', STR_PAD_LEFT);
        
        // Handle file upload
        $photoPath = '';
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
            $targetDir = "../uploads/";
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true);
            }
            
            $fileName = time() . '_' . basename($_FILES['photo']['name']);
            $targetFilePath = $targetDir . $fileName;
            $fileType = pathinfo($targetFilePath, PATHINFO_EXTENSION);
            
            // Allow certain file formats
            $allowTypes = array('jpg', 'png', 'jpeg', 'gif');
            if (in_array($fileType, $allowTypes)) {
                if (move_uploaded_file($_FILES['photo']['tmp_name'], $targetFilePath)) {
                    $photoPath = $targetFilePath;
                }
            }
        }

        // Check if username already exists
        $check_username = "SELECT id FROM students WHERE username = ?";
        $check_stmt = mysqli_prepare($conn, $check_username);
        mysqli_stmt_bind_param($check_stmt, "s", $_POST['username']);
        mysqli_stmt_execute($check_stmt);
        mysqli_stmt_store_result($check_stmt);
        
        if (mysqli_stmt_num_rows($check_stmt) > 0) {
            throw new Exception('Username already exists. Please choose a different username.');
        }

        // Check if roll number already exists in the same class and section
        $check_roll = "SELECT id FROM students WHERE class = ? AND section = ? AND roll_number = ?";
        $check_roll_stmt = mysqli_prepare($conn, $check_roll);
        mysqli_stmt_bind_param($check_roll_stmt, "iis", $_POST['class'], $_POST['section'], $_POST['rollNumber']);
        mysqli_stmt_execute($check_roll_stmt);
        mysqli_stmt_store_result($check_roll_stmt);
        
        if (mysqli_stmt_num_rows($check_roll_stmt) > 0) {
            throw new Exception('Roll number already exists in this class and section. Please choose a different roll number.');
        }

        // Prepare student data
        $username = $_POST['username'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $fullName = $_POST['fullName'];
        $dob = $_POST['dob'];
        $gender = $_POST['gender'];
        $nationality = $_POST['nationality'];
        $idNumber = $_POST['idNumber'];
        $address = $_POST['address'];
        $phone = $_POST['phone'];
        $email = $_POST['email'];
        $emergencyContact = $_POST['emergencyContact'];
        $emergencyPhone = $_POST['emergencyPhone'];
        $admissionDate = $_POST['admissionDate'];
        $class = intval($_POST['class']);
        $section = intval($_POST['section']);
        $rollNumber = $_POST['rollNumber'];
        $previousSchool = $_POST['previousSchool'];
        $previousGrades = $_POST['previousGrades'];
        $medicalConditions = $_POST['medicalConditions'];
        $allergies = $_POST['allergies'];
        $bloodGroup = $_POST['bloodGroup'];
        $parent_id = intval($_POST['parent_id']);
        $created_by = $_SESSION['user_id'];
        $created_at = date('Y-m-d H:i:s');
        $status = 'active';
        
        // Insert into students table
        $student_query = "INSERT INTO students SET 
            student_id = ?,
            username = ?,
            password = ?,
            full_name = ?,
            dob = ?,
            gender = ?,
            nationality = ?,
            id_number = ?,
            photo = ?,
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
            created_by = ?,
            created_at = ?,
            status = ?";
        
        $student_stmt = mysqli_prepare($conn, $student_query);
        
        if ($student_stmt) {
            // Bind parameters - include photoPath
            mysqli_stmt_bind_param(
                $student_stmt, 
                "sssssssssssssssiissssssiiss",
                $student_id,
                $username,
                $password,
                $fullName,
                $dob,
                $gender,
                $nationality,
                $idNumber,
                $photoPath,
                $address,
                $phone,
                $email,
                $emergencyContact,
                $emergencyPhone,
                $admissionDate,
                $class,
                $section,
                $rollNumber,
                $previousSchool,
                $previousGrades,
                $medicalConditions,
                $allergies,
                $bloodGroup,
                $parent_id,
                $created_by,
                $created_at,
                $status
            );
            
            if (!mysqli_stmt_execute($student_stmt)) {
                throw new Exception('Failed to add student: ' . mysqli_error($conn));
            }
            
            echo json_encode([
                'success' => true, 
                'message' => 'Student added successfully! Student ID: ' . $student_id
            ]);
            
        } else {
            throw new Exception('Failed to prepare student statement: ' . mysqli_error($conn));
        }
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false, 
            'message' => $e->getMessage()
        ]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}

mysqli_close($conn);
?>