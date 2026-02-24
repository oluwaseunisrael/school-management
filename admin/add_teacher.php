<?php
ob_start();
include 'include/header.php';
include '../config/conn.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$admin_id = $_SESSION['user_id'];
$admin_name = $_SESSION['user_name'];

// Helper function
function safe_html($value) {
    if ($value === null || $value === '') {
        return '';
    }
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// Function to generate random teacher ID
function generateTeacherId($conn) {
    $current_year = date('Y'); // Get current year (e.g., 2024, 2025, 2026)
    
    // Keep trying until we find a unique ID
    $max_attempts = 10;
    $attempt = 0;
    
    while ($attempt < $max_attempts) {
        // Generate random 4-digit number (0000-9999)
        $random_number = str_pad(mt_rand(0, 9999), 4, '0', STR_PAD_LEFT);
        
        // Format: TCH + Year + Random 4-digit number
        $teacher_id = 'TCH' . $current_year . $random_number;
        
        // Check if ID already exists in database
        $check_query = "SELECT id FROM users WHERE teacher_id = '$teacher_id'";
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) === 0) {
            return $teacher_id;
        }
        
        $attempt++;
    }
    
    // If we can't find a unique ID after max attempts, add timestamp
    $timestamp = time() % 10000; // Last 4 digits of timestamp
    return 'TCH' . $current_year . str_pad($timestamp, 4, '0', STR_PAD_LEFT);
}

// Initialize form variables
$edit_mode = false;
$teacher_id = '';
$teacher_custom_id = '';
$full_name = $username = $email = $phone = $gender = $dob = $address = '';
$subjects = $hire_date = $salary = $status = 'active';
$nationality = $id_number = $emergency_contact = $emergency_phone = '';
$highest_degree = $university = $graduation_year = $specialization = '';
$certifications = $experience = $previous_school = '';
$skills = $languages = $references_info = '';
$bank_account = $bank_name = '';
$medical_conditions = $allergies = $blood_group = '';
$photo = '';

$error_message = '';
$success_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_teacher' || $action === 'update_teacher') {
        // Get form data
        $full_name = mysqli_real_escape_string($conn, trim($_POST['full_name'] ?? ''));
        $username = mysqli_real_escape_string($conn, trim($_POST['username'] ?? ''));
        $email = mysqli_real_escape_string($conn, strtolower(trim($_POST['email'] ?? '')));
        $phone = mysqli_real_escape_string($conn, trim($_POST['phone'] ?? ''));
        $gender = mysqli_real_escape_string($conn, $_POST['gender'] ?? '');
        $dob = mysqli_real_escape_string($conn, $_POST['dob'] ?? '');
        $address = mysqli_real_escape_string($conn, trim($_POST['address'] ?? ''));
        $subjects = mysqli_real_escape_string($conn, trim($_POST['subjects'] ?? ''));
        $hire_date = mysqli_real_escape_string($conn, $_POST['hire_date'] ?? '');
        $salary = floatval($_POST['salary'] ?? 0);
        $status = mysqli_real_escape_string($conn, $_POST['status'] ?? 'active');
        $nationality = mysqli_real_escape_string($conn, trim($_POST['nationality'] ?? ''));
        // Removed id_number from form data
        $emergency_contact = mysqli_real_escape_string($conn, trim($_POST['emergency_contact'] ?? ''));
        $emergency_phone = mysqli_real_escape_string($conn, trim($_POST['emergency_phone'] ?? ''));
        $highest_degree = mysqli_real_escape_string($conn, trim($_POST['highest_degree'] ?? ''));
        $university = mysqli_real_escape_string($conn, trim($_POST['university'] ?? ''));
        $graduation_year = mysqli_real_escape_string($conn, trim($_POST['graduation_year'] ?? ''));
        $specialization = mysqli_real_escape_string($conn, trim($_POST['specialization'] ?? ''));
        $certifications = mysqli_real_escape_string($conn, trim($_POST['certifications'] ?? ''));
        $experience = intval($_POST['experience'] ?? 0);
        $previous_school = mysqli_real_escape_string($conn, trim($_POST['previous_school'] ?? ''));
        $skills = mysqli_real_escape_string($conn, trim($_POST['skills'] ?? ''));
        $languages = mysqli_real_escape_string($conn, trim($_POST['languages'] ?? ''));
        $references_info = mysqli_real_escape_string($conn, trim($_POST['references_info'] ?? ''));
        $bank_account = mysqli_real_escape_string($conn, trim($_POST['bank_account'] ?? ''));
        $bank_name = mysqli_real_escape_string($conn, trim($_POST['bank_name'] ?? ''));
        $medical_conditions = mysqli_real_escape_string($conn, trim($_POST['medical_conditions'] ?? ''));
        $allergies = mysqli_real_escape_string($conn, trim($_POST['allergies'] ?? ''));
        $blood_group = mysqli_real_escape_string($conn, $_POST['blood_group'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        // Validation
        $errors = [];
        
        // Required fields
        $required_fields = [
            'full_name' => 'Full Name',
            'username' => 'Username',
            'email' => 'Email',
            'phone' => 'Phone Number',
            'gender' => 'Gender',
            'dob' => 'Date of Birth',
            'address' => 'Address',
            'hire_date' => 'Hire Date',
            'salary' => 'Salary'
        ];
        
        foreach ($required_fields as $field => $label) {
            if (empty($$field)) {
                $errors[] = "$label is required";
            }
        }
        
        // Email validation
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Invalid email format";
        }
        
        // Password validation for new teacher
        if ($action === 'add_teacher') {
            if (empty($password)) {
                $errors[] = "Password is required";
            } elseif (strlen($password) < 6) {
                $errors[] = "Password must be at least 6 characters";
            } elseif ($password !== $confirm_password) {
                $errors[] = "Passwords do not match";
            }
        } elseif ($action === 'update_teacher' && !empty($password)) {
            if (strlen($password) < 6) {
                $errors[] = "Password must be at least 6 characters";
            } elseif ($password !== $confirm_password) {
                $errors[] = "Passwords do not match";
            }
        }
        
        // Check if username exists
        $check_username_query = "SELECT id FROM users WHERE username = '$username'";
        if ($action === 'update_teacher' && isset($_POST['teacher_id'])) {
            $teacher_id = intval($_POST['teacher_id']);
            $check_username_query .= " AND id != $teacher_id";
        }
        $check_username_result = mysqli_query($conn, $check_username_query);
        if (mysqli_num_rows($check_username_result) > 0) {
            $errors[] = "Username already exists";
        }
        
        // Check if email exists
        $check_email_query = "SELECT id FROM users WHERE email = '$email'";
        if ($action === 'update_teacher' && isset($_POST['teacher_id'])) {
            $check_email_query .= " AND id != $teacher_id";
        }
        $check_email_result = mysqli_query($conn, $check_email_query);
        if (mysqli_num_rows($check_email_result) > 0) {
            $errors[] = "Email already exists";
        }
        
        // Handle photo upload
        $photo_name = '';
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] == UPLOAD_ERR_OK) {
            $photo = $_FILES['photo'];
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $max_size = 5 * 1024 * 1024; // 5MB
            
            if (!in_array($photo['type'], $allowed_types)) {
                $errors[] = "Invalid image format. Only JPG, PNG, GIF, and WebP are allowed";
            } elseif ($photo['size'] > $max_size) {
                $errors[] = "Image size too large. Maximum 5MB allowed";
            } else {
                $file_extension = pathinfo($photo['name'], PATHINFO_EXTENSION);
                $photo_name = time() . '_' . uniqid() . '.' . $file_extension;
                $upload_dir = '../uploads/teachers/';
                $upload_path = $upload_dir . $photo_name;
                
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                if (!move_uploaded_file($photo['tmp_name'], $upload_path)) {
                    $errors[] = "Failed to upload image";
                }
            }
        }
        
        // If no errors, proceed with database operation
        if (empty($errors)) {
            if ($action === 'add_teacher') {
                // Hash password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Get admin name from session
                $admin_name = mysqli_real_escape_string($conn, $_SESSION['user_name'] ?? 'System Admin');
                $admin_id = mysqli_real_escape_string($conn, $_SESSION['user_id'] ?? 0);
                
                // Generate custom teacher ID
                $teacher_custom_id = generateTeacherId($conn);
                
                // Insert new teacher
                $query = "INSERT INTO users (
                    teacher_id, full_name, username, email, phone, gender, dob, address,
                    subjects, hire_date, salary, status, role, password,
                    nationality, emergency_contact, emergency_phone,
                    highest_degree, university, graduation_year, specialization,
                    certifications, experience, previous_school, skills, languages,
                    references_info, bank_account, bank_name, medical_conditions,
                    allergies, blood_group, created_by, registration_date, created_at";
                
                if (!empty($photo_name)) {
                    $query .= ", photo";
                }
                
                $query .= ") VALUES (
                    '$teacher_custom_id', '$full_name', '$username', '$email', '$phone', '$gender', '$dob', '$address',
                    '$subjects', '$hire_date', $salary, '$status', 'teacher', '$hashed_password',
                    '$nationality', '$emergency_contact', '$emergency_phone',
                    '$highest_degree', '$university', '$graduation_year', '$specialization',
                    '$certifications', $experience, '$previous_school', '$skills', '$languages',
                    '$references_info', '$bank_account', '$bank_name', '$medical_conditions',
                    '$allergies', '$blood_group', '$admin_name', NOW(), NOW()";
                
                if (!empty($photo_name)) {
                    $query .= ", '$photo_name'";
                }
                
                $query .= ")";
                
                if (mysqli_query($conn, $query)) {
                    $success_message = "Teacher added successfully with ID: $teacher_custom_id";
                    // Redirect to teachers list after 2 seconds
                    header("refresh:2;url=teachers.php");
                    // Clear form for new entry
                    $full_name = $username = $email = $phone = $gender = $dob = $address = '';
                    $subjects = $hire_date = $salary = $status = 'active';
                    $nationality = $emergency_contact = $emergency_phone = '';
                    $highest_degree = $university = $graduation_year = $specialization = '';
                    $certifications = $experience = $previous_school = '';
                    $skills = $languages = $references_info = '';
                    $bank_account = $bank_name = '';
                    $medical_conditions = $allergies = $blood_group = '';
                } else {
                    $error_message = "Failed to add teacher: " . mysqli_error($conn);
                    // Delete uploaded photo if insert failed
                    if (!empty($photo_name) && file_exists($upload_path)) {
                        unlink($upload_path);
                    }
                }
                
            } elseif ($action === 'update_teacher' && isset($_POST['teacher_id'])) {
                $teacher_id = intval($_POST['teacher_id']);
                
                // Build SET clause for update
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
                if (!empty($password)) {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $set_clauses[] = "password = '$hashed_password'";
                }
                
                // Handle photo update if uploaded
                if (!empty($photo_name)) {
                    $set_clauses[] = "photo = '$photo_name'";
                }
                
                // Add updated_by and updated_at
                $admin_name = mysqli_real_escape_string($conn, $_SESSION['user_name'] ?? 'System Admin');
                $set_clauses[] = "updated_by = '$admin_name'";
                $set_clauses[] = "updated_at = NOW()";
                
                // Build the complete query
                $query = "UPDATE users SET " . implode(", ", $set_clauses) . 
                         " WHERE id = $teacher_id AND role = 'teacher'";
                
                if (mysqli_query($conn, $query)) {
                    $success_message = "Teacher updated successfully";
                    // Redirect to teachers list after 2 seconds
                    header("refresh:2;url=teachers.php");
                } else {
                    $error_message = "Failed to update teacher: " . mysqli_error($conn);
                }
            }
        } else {
            $error_message = implode("<br>", $errors);
        }
    }
}

// Check if we're editing an existing teacher (only if not submitting)
elseif (isset($_GET['edit_id']) && !isset($_POST['action'])) {
    $edit_mode = true;
    $teacher_id = intval($_GET['edit_id']);
    
    $query = "SELECT * FROM users WHERE id = $teacher_id AND role = 'teacher'";
    $result = mysqli_query($conn, $query);
    
    if ($result && mysqli_num_rows($result) == 1) {
        $teacher = mysqli_fetch_assoc($result);
        $teacher_custom_id = safe_html($teacher['teacher_id'] ?? '');
        $full_name = safe_html($teacher['full_name']);
        $username = safe_html($teacher['username']);
        $email = safe_html($teacher['email']);
        $phone = safe_html($teacher['phone']);
        $gender = safe_html($teacher['gender']);
        $dob = safe_html($teacher['dob']);
        $address = safe_html($teacher['address']);
        $subjects = safe_html($teacher['subjects']);
        $hire_date = safe_html($teacher['hire_date']);
        $salary = safe_html($teacher['salary']);
        $status = safe_html($teacher['status']);
        $nationality = safe_html($teacher['nationality']);
        // Removed id_number
        $emergency_contact = safe_html($teacher['emergency_contact']);
        $emergency_phone = safe_html($teacher['emergency_phone']);
        $highest_degree = safe_html($teacher['highest_degree']);
        $university = safe_html($teacher['university']);
        $graduation_year = safe_html($teacher['graduation_year']);
        $specialization = safe_html($teacher['specialization']);
        $certifications = safe_html($teacher['certifications']);
        $experience = safe_html($teacher['experience']);
        $previous_school = safe_html($teacher['previous_school']);
        $skills = safe_html($teacher['skills']);
        $languages = safe_html($teacher['languages']);
        $references_info = safe_html($teacher['references_info']);
        $bank_account = safe_html($teacher['bank_account']);
        $bank_name = safe_html($teacher['bank_name']);
        $medical_conditions = safe_html($teacher['medical_conditions']);
        $allergies = safe_html($teacher['allergies']);
        $blood_group = safe_html($teacher['blood_group']);
        $photo = safe_html($teacher['photo']);
    } else {
        $_SESSION['message'] = "Teacher not found";
        $_SESSION['message_type'] = "error";
        header('Location: teachers.php');
        exit();
    }
}

// Generate teacher ID for display in form (for new teacher)
if (!$edit_mode) {
    $teacher_custom_id = generateTeacherId($conn);
}
ob_end_flush();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $edit_mode ? 'Edit Teacher' : 'Add New Teacher'; ?> </title>
    
    <style>
        /* Keep all your existing CSS styles */
        .dashboard-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            transition: all 0.3s ease;
        }
        
        .form-section {
            background: white;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            
        }
        
       
        
        .section-header {
            display: flex;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid #f3f4f6;
        }
        
        .section-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            margin-right: 12px;
        }
        
        .section-icon.personal { background: rgba(59, 130, 246, 0.1); color: #3b82f6; }
        .section-icon.contact { background: rgba(16, 185, 129, 0.1); color: #10b981; }
        .section-icon.professional { background: rgba(139, 92, 246, 0.1); color: #8b5cf6; }
        .section-icon.education { background: rgba(245, 158, 11, 0.1); color: #f59e0b; }
        .section-icon.medical { background: rgba(239, 68, 68, 0.1); color: #ef4444; }
        .section-icon.account { background: rgba(99, 102, 241, 0.1); color: #6366f1; }
        
        .form-label {
            display: block;
            color: #374151;
            font-size: 0.875rem;
            font-weight: 500;
            margin-bottom: 0.5rem;
        }
        
        .form-label.required::after {
            content: " *";
            color: #ef4444;
        }
        
        .form-input {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 0.875rem;
            transition: all 0.3s ease;
            background: #f9fafb;
        }
        
        .form-input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
            background: white;
        }
        
        .action-btn {
            transition: all 0.3s ease;
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            border: none;
            cursor: pointer;
        }
        
        .action-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 6px rgba(37, 99, 235, 0.3);
        }
        
        .action-btn.secondary {
            background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%);
        }
        
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            border-radius: 12px;
            color: white;
            font-weight: 600;
            z-index: 1000;
            animation: slideIn 0.3s ease;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .notification.success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border-left: 4px solid #059669;
        }
        
        .notification.error {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            border-left: 4px solid #dc2626;
        }
        
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        .info-note {
            background: #f0f9ff;
            border-left: 4px solid #3b82f6;
            border-radius: 8px;
            padding: 1rem;
            margin: 1rem 0;
        }
        
        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        @media (max-width: 768px) {
            .grid-2 {
                grid-template-columns: 1fr;
            }
        }
        
        .teacher-badge {
            background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
            margin-left: 1rem;
            font-size: 0.875rem;
        }
        
        .teacher-id-badge {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
            margin-left: 1rem;
            font-size: 0.875rem;
            font-family: monospace;
        }
        
        .photo-preview {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #3b82f6;
            display: none;
        }
        
        .current-photo {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #10b981;
        }
        
        .alert {
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 8px;
            font-weight: 500;
        }
        
        .alert-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            border-left: 4px solid #059669;
        }
        
        .alert-error {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
            border-left: 4px solid #dc2626;
        }
        
        .admin-info {
            background: #f3f4f6;
            border-radius: 8px;
            padding: 1rem;
            margin-top: 1rem;
            border-left: 4px solid #3b82f6;
        }
        
        .admin-info p {
            margin: 0.25rem 0;
            font-size: 0.875rem;
            color: #4b5563;
        }
        
        .admin-info strong {
            color: #374151;
        }
        
        .id-display {
            background: #fef3c7;
            border: 2px dashed #f59e0b;
            border-radius: 8px;
            padding: 1rem;
            margin: 1rem 0;
            text-align: center;
        }
        
        .id-display h3 {
            color: #92400e;
            margin: 0 0 0.5rem 0;
            font-size: 1rem;
        }
        
        .id-display .teacher-id {
            font-size: 1.5rem;
            font-weight: bold;
            color: #92400e;
            font-family: monospace;
            letter-spacing: 1px;
        }
        
        .generate-id-btn {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.875rem;
            margin-left: 1rem;
            transition: all 0.3s ease;
        }
        
        .generate-id-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 6px rgba(16, 185, 129, 0.3);
        }
        
        .id-actions {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-top: 0.5rem;
        }
    </style>
</head>
<body class="bg-gray-50">
    <main class="main">
        <div class="container mx-auto px-2 py-2">
            <!-- Header -->
            <div class="mb-8">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                    <div>
                        <h1 class="text-2xl md:text-3xl font-bold text-gray-800">
                            <?php echo $edit_mode ? 'Edit Teacher' : 'Add New Teacher'; ?>
                            <?php if ($edit_mode && $teacher_id): ?>
                                <span class="teacher-badge">System ID: <?php echo $teacher_id; ?></span>
                                <?php if ($teacher_custom_id): ?>
                                    <span class="teacher-id-badge">Teacher ID: <?php echo $teacher_custom_id; ?></span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </h1>
                        <p class="text-gray-600 mt-1">
                            <?php echo $edit_mode ? 'Update teacher information' : 'Register new teaching staff'; ?>
                        </p>
                        
                        <!-- Teacher ID Display -->
                        <?php if (!$edit_mode): ?>
                            <div class="id-display">
                                <h3>Generated Teacher ID:</h3>
                                <div class="teacher-id"><?php echo $teacher_custom_id; ?></div>
                                <div class="id-actions">
                                    <button type="button" onclick="generateNewId()" class="generate-id-btn">
                                        <i class="fas fa-sync-alt mr-1"></i> Generate New ID
                                    </button>
                                </div>
                                <p class="text-sm text-gray-600 mt-1">Format: TCH + Year + Random 4-digit number</p>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Admin Information -->
                        <div class="admin-info mt-2">
                            <p><strong>Registration Date:</strong> <?php echo date('F j, Y'); ?></p>
                            <p><strong>Registered By:</strong> <?php echo htmlspecialchars($admin_name); ?> (Admin)</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Display Messages -->
            <?php if (!empty($success_message)): ?>
                <div class="alert alert-success mb-4">
                    <i class="fas fa-check-circle mr-2"></i> <?php echo $success_message; ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($error_message)): ?>
                <div class="alert alert-error mb-4">
                    <i class="fas fa-exclamation-circle mr-2"></i> <?php echo $error_message; ?>
                </div>
            <?php endif; ?>

            <!-- Teacher Form -->
            <form id="teacherForm" method="POST" enctype="multipart/form-data" class="space-y-2">
                <input type="hidden" name="MAX_FILE_SIZE" value="5242880">
                <input type="hidden" name="action" value="<?php echo $edit_mode ? 'update_teacher' : 'add_teacher'; ?>">
                <input type="hidden" name="role" value="teacher">
                <input type="hidden" id="generated_teacher_id" name="generated_teacher_id" value="<?php echo $teacher_custom_id; ?>">
                <?php if ($edit_mode && $teacher_id): ?>
                    <input type="hidden" name="teacher_id" value="<?php echo $teacher_id; ?>">
                <?php endif; ?>

                <!-- Personal Information -->
                <div class="form-section personal">
                    <div class="section-header">
                        <div class="section-icon personal">
                            <i class="fas fa-user"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800">Personal Information</h3>
                            <p class="text-sm text-gray-600">Basic personal details</p>
                        </div>
                    </div>
                    <div class="grid-2">
                        <div class="md:col-span-2">
                            <div class="flex flex-col items-center mb-4">
                                <?php if ($edit_mode && !empty($photo)): ?>
                                    <img src="../uploads/teachers/<?php echo $photo; ?>" 
                                         alt="Current Photo" class="current-photo mb-2">
                                    <p class="text-sm text-gray-600">Current Photo</p>
                                <?php else: ?>
                                    <img id="photoPreview" class="photo-preview mb-2" alt="Photo Preview">
                                <?php endif; ?>
                            </div>
                            <label for="photo" class="form-label">Profile Photo</label>
                            <input type="file" id="photo" name="photo" accept="image/*" class="form-input">
                            <p class="text-xs text-gray-500 mt-1">Max size: 5MB (JPG, PNG, GIF, WebP)</p>
                        </div>
                        <div>
                            <label for="full_name" class="form-label required">Full Name</label>
                            <input type="text" id="full_name" name="full_name" value="<?php echo $full_name; ?>" class="form-input" required>
                        </div>
                        <div>
                            <label for="username" class="form-label required">Username</label>
                            <input type="text" id="username" name="username" value="<?php echo $username; ?>" class="form-input" required>
                        </div>
                        <div>
                            <label for="email" class="form-label required">Email Address</label>
                            <input type="email" id="email" name="email" value="<?php echo $email; ?>" class="form-input" required>
                        </div>
                        <div>
                            <label for="phone" class="form-label required">Phone Number</label>
                            <input type="tel" id="phone" name="phone" value="<?php echo $phone; ?>" class="form-input" required>
                        </div>
                        <div>
                            <label for="gender" class="form-label required">Gender</label>
                            <select id="gender" name="gender" class="form-input" required>
                                <option value="">Select Gender</option>
                                <option value="Male" <?php echo $gender == 'Male' ? 'selected' : ''; ?>>Male</option>
                                <option value="Female" <?php echo $gender == 'Female' ? 'selected' : ''; ?>>Female</option>
                                <option value="Other" <?php echo $gender == 'Other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        <div>
                            <label for="dob" class="form-label required">Date of Birth</label>
                            <input type="date" id="dob" name="dob" value="<?php echo $dob; ?>" class="form-input" required>
                        </div>
                        <div>
                            <label for="nationality" class="form-label">Nationality</label>
                            <input type="text" id="nationality" name="nationality" value="<?php echo $nationality; ?>" class="form-input">
                        </div>
                        <!-- Removed ID Number field -->
                        <div class="md:col-span-2">
                            <label for="address" class="form-label required">Address</label>
                            <textarea id="address" name="address" rows="3" class="form-input" required><?php echo $address; ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- Contact Information -->
                <div class="form-section contact">
                    <div class="section-header">
                        <div class="section-icon contact">
                            <i class="fas fa-address-book"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800">Emergency Contact</h3>
                            <p class="text-sm text-gray-600">Emergency contact details</p>
                        </div>
                    </div>
                    <div class="grid-2">
                        <div>
                            <label for="emergency_contact" class="form-label">Emergency Contact Person</label>
                            <input type="text" id="emergency_contact" name="emergency_contact" value="<?php echo $emergency_contact; ?>" class="form-input">
                        </div>
                        <div>
                            <label for="emergency_phone" class="form-label">Emergency Phone Number</label>
                            <input type="tel" id="emergency_phone" name="emergency_phone" value="<?php echo $emergency_phone; ?>" class="form-input">
                        </div>
                    </div>
                </div>

                <!-- Professional Information -->
                <div class="form-section professional">
                    <div class="section-header">
                        <div class="section-icon professional">
                            <i class="fas fa-briefcase"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800">Professional Information</h3>
                            <p class="text-sm text-gray-600">Teaching and employment details</p>
                        </div>
                    </div>
                    <div class="grid-2">
                        <div>
                            <label for="subjects" class="form-label">Subjects</label>
                            <input type="text" id="subjects" name="subjects" value="<?php echo $subjects; ?>" class="form-input" placeholder="e.g., Mathematics, Physics">
                        </div>
                        <div>
                            <label for="hire_date" class="form-label required">Hire Date</label>
                            <input type="date" id="hire_date" name="hire_date" value="<?php echo $hire_date; ?>" class="form-input" required>
                        </div>
                        <div>
                            <label for="salary" class="form-label required">Salary (₦)</label>
                            <input type="number" id="salary" name="salary" value="<?php echo $salary; ?>" class="form-input" required min="0" step="0.01">
                        </div>
                        <div>
                            <label for="status" class="form-label required">Status</label>
                            <select id="status" name="status" class="form-input" required>
                                <option value="active" <?php echo $status == 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo $status == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                <option value="on_leave" <?php echo $status == 'on_leave' ? 'selected' : ''; ?>>On Leave</option>
                            </select>
                        </div>
                        <div>
                            <label for="experience" class="form-label">Years of Experience</label>
                            <input type="number" id="experience" name="experience" value="<?php echo $experience; ?>" class="form-input" min="0">
                        </div>
                        <div>
                            <label for="previous_school" class="form-label">Previous School</label>
                            <input type="text" id="previous_school" name="previous_school" value="<?php echo $previous_school; ?>" class="form-input">
                        </div>
                    </div>
                </div>

                <!-- Education Information -->
                <div class="form-section education">
                    <div class="section-header">
                        <div class="section-icon education">
                            <i class="fas fa-graduation-cap"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800">Education Background</h3>
                            <p class="text-sm text-gray-600">Academic qualifications</p>
                        </div>
                    </div>
                    <div class="grid-2">
                        <div>
                            <label for="highest_degree" class="form-label">Highest Degree</label>
                            <input type="text" id="highest_degree" name="highest_degree" value="<?php echo $highest_degree; ?>" class="form-input" placeholder="e.g., B.Sc, M.Ed">
                        </div>
                        <div>
                            <label for="university" class="form-label">University</label>
                            <input type="text" id="university" name="university" value="<?php echo $university; ?>" class="form-input">
                        </div>
                        <div>
                            <label for="graduation_year" class="form-label">Graduation Year</label>
                            <input type="number" id="graduation_year" name="graduation_year" value="<?php echo $graduation_year; ?>" class="form-input" min="1900" max="2030">
                        </div>
                        <div>
                            <label for="specialization" class="form-label">Specialization</label>
                            <input type="text" id="specialization" name="specialization" value="<?php echo $specialization; ?>" class="form-input">
                        </div>
                        <div class="md:col-span-2">
                            <label for="certifications" class="form-label">Certifications</label>
                            <textarea id="certifications" name="certifications" rows="3" class="form-input" placeholder="List certifications separated by commas"><?php echo $certifications; ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- Skills & Languages -->
                <div class="form-section">
                    <div class="section-header">
                        <div class="section-icon account">
                            <i class="fas fa-tools"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800">Skills & Languages</h3>
                            <p class="text-sm text-gray-600">Professional skills and language proficiency</p>
                        </div>
                    </div>
                    <div class="grid-2">
                        <div>
                            <label for="skills" class="form-label">Skills</label>
                            <textarea id="skills" name="skills" rows="3" class="form-input" placeholder="List skills separated by commas"><?php echo $skills; ?></textarea>
                        </div>
                        <div>
                            <label for="languages" class="form-label">Languages</label>
                            <textarea id="languages" name="languages" rows="3" class="form-input" placeholder="List languages separated by commas"><?php echo $languages; ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- Medical Information -->
                <div class="form-section medical">
                    <div class="section-header">
                        <div class="section-icon medical">
                            <i class="fas fa-heartbeat"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800">Medical Information</h3>
                            <p class="text-sm text-gray-600">Health and medical details</p>
                        </div>
                    </div>
                    <div class="grid-2">
                        <div>
                            <label for="blood_group" class="form-label">Blood Group</label>
                            <select id="blood_group" name="blood_group" class="form-input">
                                <option value="">Select Blood Group</option>
                                <option value="A+" <?php echo $blood_group == 'A+' ? 'selected' : ''; ?>>A+</option>
                                <option value="A-" <?php echo $blood_group == 'A-' ? 'selected' : ''; ?>>A-</option>
                                <option value="B+" <?php echo $blood_group == 'B+' ? 'selected' : ''; ?>>B+</option>
                                <option value="B-" <?php echo $blood_group == 'B-' ? 'selected' : ''; ?>>B-</option>
                                <option value="AB+" <?php echo $blood_group == 'AB+' ? 'selected' : ''; ?>>AB+</option>
                                <option value="AB-" <?php echo $blood_group == 'AB-' ? 'selected' : ''; ?>>AB-</option>
                                <option value="O+" <?php echo $blood_group == 'O+' ? 'selected' : ''; ?>>O+</option>
                                <option value="O-" <?php echo $blood_group == 'O-' ? 'selected' : ''; ?>>O-</option>
                            </select>
                        </div>
                        <div>
                            <label for="allergies" class="form-label">Allergies</label>
                            <input type="text" id="allergies" name="allergies" value="<?php echo $allergies; ?>" class="form-input" placeholder="e.g., Peanuts, Dust">
                        </div>
                        <div class="md:col-span-2">
                            <label for="medical_conditions" class="form-label">Medical Conditions</label>
                            <textarea id="medical_conditions" name="medical_conditions" rows="3" class="form-input" placeholder="e.g., Asthma, Diabetes"><?php echo $medical_conditions; ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- Bank Information -->
                <div class="form-section account">
                    <div class="section-header">
                        <div class="section-icon account">
                            <i class="fas fa-university"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800">Bank Information</h3>
                            <p class="text-sm text-gray-600">Salary payment details</p>
                        </div>
                    </div>
                    <div class="grid-2">
                        <div>
                            <label for="bank_name" class="form-label">Bank Name</label>
                            <input type="text" id="bank_name" name="bank_name" value="<?php echo $bank_name; ?>" class="form-input">
                        </div>
                        <div>
                            <label for="bank_account" class="form-label">Account Number</label>
                            <input type="text" id="bank_account" name="bank_account" value="<?php echo $bank_account; ?>" class="form-input">
                        </div>
                    </div>
                </div>

                <!-- Account Information -->
                <div class="form-section account">
                    <div class="section-header">
                        <div class="section-icon account">
                            <i class="fas fa-key"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800">Account Information</h3>
                            <p class="text-sm text-gray-600">Login credentials</p>
                        </div>
                    </div>
                    
                    <?php if ($edit_mode): ?>
                        <div class="info-note mb-4">
                            <p class="text-sm text-blue-800">
                                <i class="fas fa-info-circle mr-2"></i>
                                Leave password fields blank if you don't want to change the password.
                            </p>
                        </div>
                    <?php endif; ?>
                    
                    <div class="grid-2">
                        <?php if (!$edit_mode): ?>
                            <div>
                                <label for="password" class="form-label required">Password</label>
                                <input type="password" id="password" name="password" class="form-input" required>
                            </div>
                            <div>
                                <label for="confirm_password" class="form-label required">Confirm Password</label>
                                <input type="password" id="confirm_password" name="confirm_password" class="form-input" required>
                            </div>
                        <?php else: ?>
                            <div>
                                <label for="password" class="form-label">New Password</label>
                                <input type="password" id="password" name="password" class="form-input">
                            </div>
                            <div>
                                <label for="confirm_password" class="form-label">Confirm New Password</label>
                                <input type="password" id="confirm_password" name="confirm_password" class="form-input">
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- References -->
                <div class="form-section">
                    <div class="section-header">
                        <div class="section-icon account">
                            <i class="fas fa-users"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800">References</h3>
                            <p class="text-sm text-gray-600">Professional references</p>
                        </div>
                    </div>
                    <div>
                        <label for="references_info" class="form-label">Reference Information</label>
                        <textarea id="references_info" name="references_info" rows="4" class="form-input" placeholder="Name, Position, Contact, Relationship..."><?php echo $references_info; ?></textarea>
                    </div>
                </div>

                <!-- Form Actions -->
                <div class="dashboard-card">
                    <div class="flex flex-col md:flex-row justify-between items-center gap-4">
                        <div>
                            <p class="text-sm text-gray-600">
                                <i class="fas fa-info-circle text-blue-500 mr-1"></i>
                                Fields marked with * are required
                            </p>
                        </div>
                        <div class="flex gap-3">
                            <a href="teachers.php" class="action-btn secondary flex items-center">
                                <i class="fas fa-times mr-2"></i> Cancel
                            </a>
                            <button type="submit" id="submitBtn" class="action-btn flex items-center">
                                <i class="fas <?php echo $edit_mode ? 'fa-save' : 'fa-user-plus'; ?> mr-2"></i>
                                <span id="submitText"><?php echo $edit_mode ? 'Update Teacher' : 'Add Teacher'; ?></span>
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </main>

    <script>
    // Set today as default for hire date if not editing
    document.addEventListener('DOMContentLoaded', function() {
        if (!<?php echo $edit_mode ? 'true' : 'false'; ?>) {
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('hire_date').value = today;
        }
        
        // Photo preview
        document.getElementById('photo').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('photoPreview');
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                }
                reader.readAsDataURL(file);
            }
        });
        
        // Auto-hide success message after 5 seconds
        setTimeout(function() {
            const successAlert = document.querySelector('.alert-success');
            if (successAlert) {
                successAlert.style.display = 'none';
            }
        }, 5000);
    });
    
    // Function to generate new teacher ID via AJAX
    function generateNewId() {
        // Show loading
        const button = document.querySelector('.generate-id-btn');
        const originalText = button.innerHTML;
        button.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Generating...';
        button.disabled = true;
        
        // Make AJAX request to generate new ID
        fetch('generate_teacher_id.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update displayed ID
                    document.querySelector('.teacher-id').textContent = data.teacher_id;
                    document.getElementById('generated_teacher_id').value = data.teacher_id;
                    
                    // Show success message
                    showNotification('New teacher ID generated: ' + data.teacher_id, 'success');
                } else {
                    showNotification('Failed to generate new ID', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error generating ID', 'error');
            })
            .finally(() => {
                // Restore button
                button.innerHTML = originalText;
                button.disabled = false;
            });
    }
    
    // Simple notification function
    function showNotification(message, type = 'success') {
        const notification = document.createElement('div');
        notification.className = `notification ${type}`;
        notification.innerHTML = `
            <div class="flex items-center">
                <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'} mr-2"></i>
                <span>${message}</span>
            </div>
        `;
        
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.remove();
        }, 3000);
    }
    </script>
</body>
</html>

<?php 
include 'include/footer.php';
mysqli_close($conn);
?>