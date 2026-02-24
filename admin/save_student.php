<?php
include '../config/conn.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

$admin_id = $_SESSION['user_id'];
$admin_name = $_SESSION['user_name'];
$response = ['success' => false, 'message' => ''];

// Function to safely get values
function getValue($key, $input) {
    global $conn;
    return isset($input[$key]) ? mysqli_real_escape_string($conn, trim($input[$key])) : '';
}

// Function to check if email already exists
function emailExists($email, $conn, $exclude_id = null) {
    $email = mysqli_real_escape_string($conn, $email);
    $sql = "SELECT student_id FROM students WHERE email = '$email'";
    if ($exclude_id) {
        $sql .= " AND student_id != '$exclude_id'";
    }
    $result = mysqli_query($conn, $sql);
    return mysqli_num_rows($result) > 0;
}

// Function to check if username already exists
function usernameExists($username, $conn, $exclude_id = null) {
    $username = mysqli_real_escape_string($conn, $username);
    $sql = "SELECT student_id FROM students WHERE username = '$username'";
    if ($exclude_id) {
        $sql .= " AND student_id != '$exclude_id'";
    }
    $result = mysqli_query($conn, $sql);
    return mysqli_num_rows($result) > 0;
}

try {
    // Check if it's a form data submission (with file upload)
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['fullName'])) {
        // Handle form data with file upload
        $fullName = getValue('fullName', $_POST);
        $username = getValue('username', $_POST);
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $dob = getValue('dob', $_POST);
        $gender = getValue('gender', $_POST);
        $nationality = getValue('nationality', $_POST);
        $idNumber = getValue('idNumber', $_POST);
        $address = getValue('address', $_POST);
        $phone = getValue('phone', $_POST);
        $email = getValue('email', $_POST);
        $emergencyContact = getValue('emergencyContact', $_POST);
        $emergencyPhone = getValue('emergencyPhone', $_POST);
        $admissionDate = getValue('admissionDate', $_POST);
        $class = getValue('class', $_POST);
        $section = getValue('section', $_POST);
        $rollNumber = getValue('rollNumber', $_POST);
        $previousSchool = getValue('previousSchool', $_POST);
        $previousGrades = getValue('previousGrades', $_POST);
        $medicalConditions = getValue('medicalConditions', $_POST);
        $allergies = getValue('allergies', $_POST);
        $bloodGroup = getValue('bloodGroup', $_POST);
        $parent_id = getValue('parent_id', $_POST);
        
        // Validate required fields
        $required_fields = [
            'fullName' => 'Full Name',
            'username' => 'Username',
            'password' => 'Password',
            'confirm_password' => 'Confirm Password',
            'dob' => 'Date of Birth',
            'gender' => 'Gender',
            'address' => 'Address',
            'phone' => 'Phone Number',
            'email' => 'Email Address',
            'admissionDate' => 'Admission Date',
            'class' => 'Class',
            'section' => 'Section',
            'rollNumber' => 'Roll Number',
            'parent_id' => 'Parent'
        ];

        $missing_fields = [];
        foreach ($required_fields as $field => $label) {
            if (empty($_POST[$field])) {
                $missing_fields[] = $label;
            }
        }

        if (!empty($missing_fields)) {
            throw new Exception("Please fill in all required fields: " . implode(', ', $missing_fields));
        }

        // Check if passwords match
        if ($password !== $confirm_password) {
            throw new Exception("Passwords do not match.");
        }

        // Check password strength
        if (strlen($password) < 6) {
            throw new Exception("Password must be at least 6 characters long.");
        }

        // Check if email already exists
        if (emailExists($email, $conn)) {
            throw new Exception("A student with this email address already exists. Please use a different email.");
        }

        // Check if username already exists
        if (usernameExists($username, $conn)) {
            throw new Exception("Username already exists. Please choose a different username.");
        }

        // Handle file upload
        $photoPath = '';
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
            $targetDir = "../uploads/students/";
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true);
            }
            
            $fileName = time() . '_' . uniqid() . '_' . basename($_FILES['photo']['name']);
            $targetFilePath = $targetDir . $fileName;
            $fileType = strtolower(pathinfo($targetFilePath, PATHINFO_EXTENSION));
            
            // Allow certain file formats
            $allowTypes = array('jpg', 'png', 'jpeg', 'gif');
            if (in_array($fileType, $allowTypes)) {
                // Check file size (max 2MB)
                if ($_FILES['photo']['size'] > 2097152) {
                    throw new Exception("Sorry, your file is too large. Maximum size is 2MB.");
                }
                
                if (move_uploaded_file($_FILES['photo']['tmp_name'], $targetFilePath)) {
                    $photoPath = $targetFilePath;
                } else {
                    throw new Exception("Sorry, there was an error uploading your file.");
                }
            } else {
                throw new Exception("Sorry, only JPG, JPEG, PNG & GIF files are allowed.");
            }
        }

        // Generate a unique student ID
        $studentId = 'STU' . date('Y') . rand(1000, 9999);
        
        // Hash the password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert into database with admin info
        $sql = "INSERT INTO students (
            student_id, username, password, full_name, dob, gender, nationality, id_number, photo, 
            address, phone, email, emergency_contact, emergency_phone, 
            admission_date, class, section, roll_number, previous_school, previous_grades,
            medical_conditions, allergies, blood_group, parent_id, created_by, created_at
        ) VALUES (
            '$studentId', '$username', '$hashed_password', '$fullName', '$dob', '$gender', '$nationality', '$idNumber', '$photoPath',
            '$address', '$phone', '$email', '$emergencyContact', '$emergencyPhone',
            '$admissionDate', '$class', '$section', '$rollNumber', '$previousSchool', '$previousGrades',
            '$medicalConditions', '$allergies', '$bloodGroup', '$parent_id', '$admin_id', NOW()
        )";
        
        if (mysqli_query($conn, $sql)) {
            $response['success'] = true;
            $response['message'] = "Student registered successfully! Student ID: " . $studentId . 
                                 " (Added by " . $admin_name . " at " . date('Y-m-d H:i:s') . ")";
            $response['student_id'] = $studentId;
        } else {
            throw new Exception("Database error: " . mysqli_error($conn));
        }

    } else {
        throw new Exception("Invalid request method or empty data");
    }

} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>