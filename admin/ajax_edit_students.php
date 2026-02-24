<?php
// Start output buffering to catch any unwanted output
ob_start();

session_start();

// Set headers first to prevent any other output
header('Content-Type: application/json; charset=utf-8');

// Initialize response array
$response = [
    'success' => false, 
    'message' => 'An unknown error occurred',
    'debug' => []
];

try {
    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        throw new Exception('Unauthorized access. Please log in.');
    }

    // Check if it's an AJAX request
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method. Only POST requests are allowed.');
    }

    // Check if action is set
    if (!isset($_POST['action']) || $_POST['action'] !== 'edit_student') {
        throw new Exception('Invalid action parameter.');
    }

    // Include database connection
    if (!@include '../config/conn.php') {
        throw new Exception('Database configuration not found.');
    }

    // Check database connection
    if (!$conn || $conn->connect_error) {
        throw new Exception('Database connection failed: ' . ($conn->connect_error ?? 'Unknown error'));
    }

    // Get and validate student_id first
    $student_id = isset($_POST['student_id']) ? intval($_POST['student_id']) : 0;
    if ($student_id <= 0) {
        throw new Exception('Invalid student ID.');
    }

    // Get form data with proper validation
    $required_fields = [
        'username' => 'Username',
        'parent_id' => 'Parent',
        'fullName' => 'Full Name',
        'dob' => 'Date of Birth',
        'gender' => 'Gender',
        'address' => 'Address',
        'phone' => 'Phone Number',
        'email' => 'Email Address',
        'admissionDate' => 'Admission Date',
        'class' => 'Class',
        'section' => 'Section',
        'rollNumber' => 'Roll Number'
    ];

    $form_data = [];
    $errors = [];

    foreach ($required_fields as $field => $label) {
        if (!isset($_POST[$field]) || empty(trim($_POST[$field]))) {
            $errors[] = "$label is required";
        } else {
            $form_data[$field] = trim($_POST[$field]);
        }
    }

    // Get optional fields
    $optional_fields = [
        'password', 'nationality', 'idNumber', 'emergencyContact', 
        'emergencyPhone', 'previousSchool', 'previousGrades', 
        'medicalConditions', 'allergies', 'bloodGroup'
    ];

    foreach ($optional_fields as $field) {
        $form_data[$field] = isset($_POST[$field]) ? trim($_POST[$field]) : '';
    }

    if (!empty($errors)) {
        throw new Exception(implode(', ', $errors));
    }

    // Validate specific field formats
    if (!filter_var($form_data['email'], FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Please enter a valid email address.');
    }

    if (!preg_match('/^[0-9+\-\s()]{10,15}$/', $form_data['phone'])) {
        throw new Exception('Please enter a valid phone number.');
    }

    // Validate dates
    $dob_date = DateTime::createFromFormat('Y-m-d', $form_data['dob']);
    $admission_date = DateTime::createFromFormat('Y-m-d', $form_data['admissionDate']);
    
    if (!$dob_date || $dob_date->format('Y-m-d') !== $form_data['dob']) {
        throw new Exception('Invalid date of birth format.');
    }
    
    if (!$admission_date || $admission_date->format('Y-m-d') !== $form_data['admissionDate']) {
        throw new Exception('Invalid admission date format.');
    }

    // Check if student exists
    $check_stmt = $conn->prepare("SELECT id, username, email, photo FROM students WHERE id = ?");
    if (!$check_stmt) {
        throw new Exception('Database prepare error: ' . $conn->error);
    }
    
    $check_stmt->bind_param("i", $student_id);
    if (!$check_stmt->execute()) {
        throw new Exception('Database execute error: ' . $check_stmt->error);
    }
    
    $check_result = $check_stmt->get_result();
    if ($check_result->num_rows === 0) {
        $check_stmt->close();
        throw new Exception('Student not found.');
    }

    $existing_student = $check_result->fetch_assoc();
    $check_stmt->close();

    // Check for duplicate username
    $username_stmt = $conn->prepare("SELECT id FROM students WHERE username = ? AND id != ?");
    $username_stmt->bind_param("si", $form_data['username'], $student_id);
    $username_stmt->execute();
    $username_result = $username_stmt->get_result();
    
    if ($username_result->num_rows > 0) {
        $username_stmt->close();
        throw new Exception('Username already exists. Please choose a different username.');
    }
    $username_stmt->close();

    // Check for duplicate email
    $email_stmt = $conn->prepare("SELECT id FROM students WHERE email = ? AND id != ?");
    $email_stmt->bind_param("si", $form_data['email'], $student_id);
    $email_stmt->execute();
    $email_result = $email_stmt->get_result();
    
    if ($email_result->num_rows > 0) {
        $email_stmt->close();
        throw new Exception('Email already exists. Please use a different email address.');
    }
    $email_stmt->close();

    // Check for duplicate roll number in same class and section
    $roll_stmt = $conn->prepare("SELECT id FROM students WHERE roll_number = ? AND class = ? AND section = ? AND id != ?");
    $roll_stmt->bind_param("siii", $form_data['rollNumber'], $form_data['class'], $form_data['section'], $student_id);
    $roll_stmt->execute();
    $roll_result = $roll_stmt->get_result();
    
    if ($roll_result->num_rows > 0) {
        $roll_stmt->close();
        throw new Exception('Roll number already exists in this class and section.');
    }
    $roll_stmt->close();

    // Validate parent exists
    $parent_stmt = $conn->prepare("SELECT id FROM parents WHERE id = ?");
    $parent_stmt->bind_param("i", $form_data['parent_id']);
    $parent_stmt->execute();
    $parent_result = $parent_stmt->get_result();
    
    if ($parent_result->num_rows === 0) {
        $parent_stmt->close();
        throw new Exception('Selected parent does not exist.');
    }
    $parent_stmt->close();

    // Handle file upload
    $photo_path = null;
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['photo'];
        
        // Validate file type
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        $file_type = mime_content_type($file['tmp_name']);
        
        if (!in_array($file_type, $allowed_types)) {
            throw new Exception('Invalid file type. Only JPG, PNG, and GIF images are allowed.');
        }
        
        // Validate file size (max 2MB)
        if ($file['size'] > 2 * 1024 * 1024) {
            throw new Exception('File size too large. Maximum size is 2MB.');
        }
        
        // Create uploads directory if it doesn't exist
        $upload_dir = '../uploads/students/';
        if (!is_dir($upload_dir)) {
            if (!mkdir($upload_dir, 0755, true)) {
                throw new Exception('Failed to create upload directory.');
            }
        }
        
        // Generate unique filename
        $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $filename = 'student_' . $student_id . '_' . time() . '.' . $file_extension;
        $photo_path = $upload_dir . $filename;
        
        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $photo_path)) {
            throw new Exception('Failed to upload photo. Please try again.');
        }
        
        // Update photo path for database (relative path)
        $photo_path = 'uploads/students/' . $filename;
        
        // Delete old photo if exists
        if (!empty($existing_student['photo']) && file_exists('../' . $existing_student['photo'])) {
            // Don't delete default placeholder images
            if (!str_contains($existing_student['photo'], 'default') && !str_contains($existing_student['photo'], 'placeholder')) {
                @unlink('../' . $existing_student['photo']);
            }
        }
    }

    // Prepare update query
    $update_fields = [
        "username = ?",
        "parent_id = ?",
        "full_name = ?",
        "dob = ?",
        "gender = ?",
        "nationality = ?",
        "id_number = ?",
        "address = ?",
        "phone = ?",
        "email = ?",
        "emergency_contact = ?",
        "emergency_phone = ?",
        "admission_date = ?",
        "class = ?",
        "section = ?",
        "roll_number = ?",
        "previous_school = ?",
        "previous_grades = ?",
        "medical_conditions = ?",
        "allergies = ?",
        "blood_group = ?",
        "updated_at = NOW()"
    ];

    $update_params = [
        $form_data['username'],
        $form_data['parent_id'],
        $form_data['fullName'],
        $form_data['dob'],
        $form_data['gender'],
        $form_data['nationality'],
        $form_data['idNumber'],
        $form_data['address'],
        $form_data['phone'],
        $form_data['email'],
        $form_data['emergencyContact'],
        $form_data['emergencyPhone'],
        $form_data['admissionDate'],
        $form_data['class'],
        $form_data['section'],
        $form_data['rollNumber'],
        $form_data['previousSchool'],
        $form_data['previousGrades'],
        $form_data['medicalConditions'],
        $form_data['allergies'],
        $form_data['bloodGroup']
    ];

    $param_types = "sisssssssssssiisssssss";

    // Add password to update if provided
    if (!empty($form_data['password'])) {
        $update_fields[] = "password = ?";
        $hashed_password = password_hash($form_data['password'], PASSWORD_DEFAULT);
        $update_params[] = $hashed_password;
        $param_types .= "s";
    }

    // Add photo to update if uploaded
    if ($photo_path) {
        $update_fields[] = "photo = ?";
        $update_params[] = $photo_path;
        $param_types .= "s";
    }

    // Add student_id to parameters
    $update_params[] = $student_id;
    $param_types .= "i";

    // Build and execute update query
    $update_sql = "UPDATE students SET " . implode(", ", $update_fields) . " WHERE id = ?";
    
    $update_stmt = $conn->prepare($update_sql);
    if (!$update_stmt) {
        throw new Exception('Database prepare error: ' . $conn->error);
    }
    
    $update_stmt->bind_param($param_types, ...$update_params);
    
    if ($update_stmt->execute()) {
        $response['success'] = true;
        $response['message'] = 'Student updated successfully!';
        
        if ($photo_path) {
            $response['data'] = ['photo_path' => $photo_path];
        }
    } else {
        throw new Exception('Failed to update student: ' . $update_stmt->error);
    }

    $update_stmt->close();
    $conn->close();

} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    
    // Add debug info in development
    if (isset($student_id)) {
        $response['debug']['student_id'] = $student_id;
    }
    if (isset($form_data['username'])) {
        $response['debug']['username'] = $form_data['username'];
    }
}

// Clear any output buffers and send JSON
while (ob_get_level()) {
    ob_end_clean();
}

echo json_encode($response);
exit();
?>