<?php
session_start();
include 'include/header.php';
include '../config/conn.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$admin_id = $_SESSION['user_id'];
$admin_name = $_SESSION['user_name'];

$success = '';
$error = '';

// Fetch classes from database
$classes = [];
$class_query = "SELECT `id`, `class_name` FROM `classes` ORDER BY `class_name`";
$class_result = mysqli_query($conn, $class_query);
if ($class_result && mysqli_num_rows($class_result) > 0) {
    while ($row = mysqli_fetch_assoc($class_result)) {
        $classes[$row['id']] = $row['class_name'];
    }
}

// Fetch sections from database
$sections = [];
$section_query = "SELECT `id`, `section_name`, `class_id` FROM `sections` ORDER BY `section_name`";
$section_result = mysqli_query($conn, $section_query);
if ($section_result && mysqli_num_rows($section_result) > 0) {
    while ($row = mysqli_fetch_assoc($section_result)) {
        if (!isset($sections[$row['class_id']])) {
            $sections[$row['class_id']] = [];
        }
        $sections[$row['class_id']][$row['id']] = $row['section_name'];
    }
}

// Fetch parents from database
$parents = [];
$parent_query = "SELECT `id`, `fullname`, `username`, `email` FROM `parents` ORDER BY `fullname`";
$parent_result = mysqli_query($conn, $parent_query);
if ($parent_result && mysqli_num_rows($parent_result) > 0) {
    while ($row = mysqli_fetch_assoc($parent_result)) {
        $parents[$row['id']] = $row['fullname'] . ' (' . $row['email'] . ')';
    }
}

// Get student ID from URL
$student_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch student data if we have a valid ID
$student = null;
if ($student_id > 0) {
    $sql = "SELECT * FROM students WHERE id = '$student_id'";
    $result = mysqli_query($conn, $sql);
    
    if (mysqli_num_rows($result) > 0) {
        $student = mysqli_fetch_assoc($result);
    } else {
        $error = "Student not found with ID: $student_id";
        $student_id = 0;
    }
} else {
    $error = "Invalid student ID";
}

// Function to validate email
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Function to validate phone number
function validatePhone($phone) {
    return preg_match('/^[\+]?[0-9\-\s\(\)]{10,}$/', $phone);
}

// Function to check if email already exists (excluding current student)


// Function to check if username already exists (excluding current student)
function usernameExists($username, $conn, $exclude_id) {
    $username = mysqli_real_escape_string($conn, $username);
    $sql = "SELECT id FROM students WHERE username = '$username' AND id != '$exclude_id'";
    $result = mysqli_query($conn, $sql);
    return mysqli_num_rows($result) > 0;
}

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $student_id > 0) {
    // Get and sanitize form data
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
    
    // Handle password change (optional)
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validate required fields
    $required_fields = [
        'fullName' => 'Full Name',
        'username' => 'Username',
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
    
    $missing_fields = [];
    foreach ($required_fields as $field => $name) {
        if (empty($$field)) {
            $missing_fields[] = $name;
        }
    }
    
    if (!empty($missing_fields)) {
        $error = "Please fill in all required fields: " . implode(', ', $missing_fields);
    } 
    // Validate email format
    elseif (!validateEmail($email)) {
        $error = "Please enter a valid email address.";
    }
    // Validate phone format
    elseif (!validatePhone($phone)) {
        $error = "Please enter a valid phone number.";
    }
    // Check if passwords match (if provided)
    elseif (!empty($password) && $password !== $confirm_password) {
        $error = "Passwords do not match.";
    }
    // Check password strength if provided
    elseif (!empty($password) && strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    }
    // Check if email already exists (excluding current student)
  
    // Check if username already exists (excluding current student)
    elseif (usernameExists($username, $conn, $student_id)) {
        $error = "Username already exists. Please choose a different username.";
    }
    else {
        // Handle file upload
        $photoPath = $student['photo'] ?? '';
        
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
            $targetDir = "../uploads/students/";
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true);
            }
            
            // Generate unique filename
            $fileExtension = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $fileName = 'student_' . $student_id . '_' . time() . '.' . strtolower($fileExtension);
            $targetFilePath = $targetDir . $fileName;
            
            // Allow certain file formats
            $allowTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            if (in_array(strtolower($fileExtension), $allowTypes)) {
                // Check file size (max 5MB)
                if ($_FILES['photo']['size'] <= 5 * 1024 * 1024) {
                    if (move_uploaded_file($_FILES['photo']['tmp_name'], $targetFilePath)) {
                        // Delete old photo if it exists and is not default
                        if (!empty($student['photo']) && file_exists($student['photo'])) {
                            @unlink($student['photo']);
                        }
                        $photoPath = $targetFilePath;
                    } else {
                        $error = "Failed to upload photo.";
                    }
                } else {
                    $error = "Photo size should not exceed 5MB.";
                }
            } else {
                $error = "Only JPG, JPEG, PNG, GIF, and WEBP files are allowed.";
            }
        }
        
        // If there's still no error, proceed with update
        if (empty($error)) {
            // Escape all variables for SQL
            $fullName = mysqli_real_escape_string($conn, $fullName);
            $username = mysqli_real_escape_string($conn, $username);
            $dob = mysqli_real_escape_string($conn, $dob);
            $gender = mysqli_real_escape_string($conn, $gender);
            $nationality = mysqli_real_escape_string($conn, $nationality);
            $idNumber = mysqli_real_escape_string($conn, $idNumber);
            $photoPath = mysqli_real_escape_string($conn, $photoPath);
            $address = mysqli_real_escape_string($conn, $address);
            $phone = mysqli_real_escape_string($conn, $phone);
            $email = mysqli_real_escape_string($conn, $email);
            $emergencyContact = mysqli_real_escape_string($conn, $emergencyContact);
            $emergencyPhone = mysqli_real_escape_string($conn, $emergencyPhone);
            $admissionDate = mysqli_real_escape_string($conn, $admissionDate);
            $class = mysqli_real_escape_string($conn, $class);
            $section = mysqli_real_escape_string($conn, $section);
            $rollNumber = mysqli_real_escape_string($conn, $rollNumber);
            $previousSchool = mysqli_real_escape_string($conn, $previousSchool);
            $previousGrades = mysqli_real_escape_string($conn, $previousGrades);
            $medicalConditions = mysqli_real_escape_string($conn, $medicalConditions);
            $allergies = mysqli_real_escape_string($conn, $allergies);
            $bloodGroup = mysqli_real_escape_string($conn, $bloodGroup);
            $parent_id = mysqli_real_escape_string($conn, $parent_id);
            
            // Start building SQL query
            $sql = "UPDATE students SET 
                username = '$username',
                full_name = '$fullName',
                dob = '$dob',
                gender = '$gender',
                nationality = '$nationality',
                id_number = '$idNumber',
                photo = '$photoPath',
                address = '$address',
                phone = '$phone',
                email = '$email',
                emergency_contact = '$emergencyContact',
                emergency_phone = '$emergencyPhone',
                admission_date = '$admissionDate',
                class = '$class',
                section = '$section',
                roll_number = '$rollNumber',
                previous_school = '$previousSchool',
                previous_grades = '$previousGrades',
                medical_conditions = '$medicalConditions',
                allergies = '$allergies',
                blood_group = '$bloodGroup',
                parent_id = '$parent_id',
                updated_at = NOW()";
            
            // Add password update if provided
            if (!empty($password)) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $hashed_password = mysqli_real_escape_string($conn, $hashed_password);
                $sql .= ", password = '$hashed_password'";
            }
            
            $sql .= " WHERE id = '$student_id'";
            
            // Execute the query
            if (mysqli_query($conn, $sql)) {
                $success = "Student information updated successfully!";
                
                // Refresh student data
                $refresh_sql = "SELECT * FROM students WHERE id = '$student_id'";
                $refresh_result = mysqli_query($conn, $refresh_sql);
                if ($refresh_result && mysqli_num_rows($refresh_result) > 0) {
                    $student = mysqli_fetch_assoc($refresh_result);
                }
            } else {
                $error = "Error updating student: " . mysqli_error($conn);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Student</title>
    <style>
    
        .container {
            max-width: 1400px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
           
            padding: 30px;
        }

    
        .student-id {
            background: #3b82f6;
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 500;
        }

        .back-btn {
            background: #6b7280;
            color: white;
            padding: 10px 20px;
            border-radius: 6px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
        }

        .back-btn:hover {
            background: #4b5563;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 6px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        .alert i {
            font-size: 20px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
        }

        .full-width {
            grid-column: 1 / -1;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        label {
            font-weight: 500;
            color: #374151;
            font-size: 14px;
        }

        label.required::after {
            content: " *";
            color: #ef4444;
        }

        input, select, textarea {
            padding: 10px 14px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 14px;
            transition: all 0.2s;
        }

        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #3b82f6;
            
        }

        .photo-section {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 15px;
            padding: 30px;
            background: #f9fafb;
            border-radius: 10px;
            border: 2px dashed #d1d5db;
        }

        .photo-preview {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            overflow: hidden;
            border: 5px solid white;
           
        }

        .photo-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .photo-upload-btn {
            background: #3b82f6;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .photo-upload-btn:hover {
            background: #2563eb;
        }

        .photo-input {
            display: none;
        }

        .section-title {
            grid-column: 1 / -1;
            font-size: 18px;
            font-weight: 600;
            color: #1f2937;
            margin: 30px 0 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e5e7eb;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-actions {
            grid-column: 1 / -1;
            display: flex;
            justify-content: flex-end;
            gap: 15px;
            margin-top: 40px;
            padding-top: 30px;
            border-top: 1px solid #e5e7eb;
        }

        .btn {
            padding: 12px 24px;
            border-radius: 6px;
            border: none;
            font-weight: 500;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
        }

        .btn-primary {
            background: #3b82f6;
            color: white;
        }

        .btn-primary:hover {
            background: #2563eb;
        }

        .btn-secondary {
            background: #6b7280;
            color: white;
        }

        .btn-secondary:hover {
            background: #4b5563;
        }

        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .container {
                padding: 20px;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <main class="main">
    <div class="container">
        <div class="header">
            <h1>
                <i class="fas fa-user-edit"></i>
                Edit Student
                <?php if ($student_id > 0): ?>
                    <span class="student-id">ID: <?php echo $student_id; ?></span>
                <?php endif; ?>
            </h1>
            <a href="view_student.php?id=<?php echo $student_id; ?>" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to Student
            </a>
        </div>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <div>
                    <strong>Success!</strong> <?php echo $success; ?>
                    <div style="margin-top: 10px;">
                        <a href="view_student.php?id=<?php echo $student_id; ?>" style="color: #065f46; text-decoration: underline;">
                            View updated student
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-triangle"></i>
                <div>
                    <strong>Error!</strong> <?php echo $error; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($student_id > 0): ?>
            <form method="POST" enctype="multipart/form-data" onsubmit="return validateForm()">
                <input type="hidden" name="student_id" value="<?php echo $student_id; ?>">
                
                <!-- Photo Upload -->
                <div class="photo-section full-width">
                    <div class="photo-preview">
                        <?php if (!empty($student['photo'])): ?>
                            <img id="previewImg" src="<?php echo htmlspecialchars($student['photo']); ?>" alt="Student Photo">
                        <?php else: ?>
                            <div id="placeholder" style="width:100%;height:100%;background:#e5e7eb;display:flex;align-items:center;justify-content:center;color:#6b7280;">
                                <i class="fas fa-user fa-3x"></i>
                            </div>
                            <img id="previewImg" src="" alt="Student Photo" style="display:none;">
                        <?php endif; ?>
                    </div>
                    <input type="file" id="photo" name="photo" accept="image/*" class="photo-input" onchange="previewImage()">
                    <button type="button" onclick="document.getElementById('photo').click()" class="photo-upload-btn">
                        <i class="fas fa-camera"></i> Change Photo
                    </button>
                    <div style="font-size: 12px; color: #6b7280; text-align: center;">
                        <p>Max size: 5MB • JPG, PNG, GIF, WEBP</p>
                    </div>
                </div>

                <!-- Account Information -->
                <div class="section-title">
                    <i class="fas fa-user-circle"></i> Account Information
                </div>

                <div class="form-group">
                    <label for="username" class="required">Username</label>
                    <input type="text" id="username" name="username" 
                           value="<?php echo htmlspecialchars($student['username'] ?? ''); ?>" 
                           required>
                </div>

                <div class="form-group">
                    <label for="password">New Password</label>
                    <input type="password" id="password" name="password" 
                           placeholder="Leave blank to keep current">
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" 
                           placeholder="Confirm new password">
                </div>

                <div class="form-group">
                    <label for="parent_id">Parent/Guardian</label>
                    <select id="parent_id" name="parent_id">
                        <option value="">Select Parent</option>
                        <?php foreach ($parents as $id => $name): ?>
                            <option value="<?php echo $id; ?>" 
                                <?php echo (isset($student['parent_id']) && $student['parent_id'] == $id) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($name); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Personal Information -->
                <div class="section-title">
                    <i class="fas fa-user"></i> Personal Information
                </div>

                <div class="form-group">
                    <label for="fullName" class="required">Full Name</label>
                    <input type="text" id="fullName" name="fullName" 
                           value="<?php echo htmlspecialchars($student['full_name'] ?? ''); ?>" 
                           required>
                </div>

                <div class="form-group">
                    <label for="dob" class="required">Date of Birth</label>
                    <input type="date" id="dob" name="dob" 
                           value="<?php echo htmlspecialchars($student['dob'] ?? ''); ?>" 
                           required>
                </div>

                <div class="form-group">
                    <label for="gender" class="required">Gender</label>
                    <select id="gender" name="gender" required>
                        <option value="">Select Gender</option>
                        <option value="male" <?php echo (isset($student['gender']) && $student['gender'] == 'male') ? 'selected' : ''; ?>>Male</option>
                        <option value="female" <?php echo (isset($student['gender']) && $student['gender'] == 'female') ? 'selected' : ''; ?>>Female</option>
                        <option value="other" <?php echo (isset($student['gender']) && $student['gender'] == 'other') ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="nationality">Nationality</label>
                    <input type="text" id="nationality" name="nationality" 
                           value="<?php echo htmlspecialchars($student['nationality'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="idNumber">Government ID Number</label>
                    <input type="text" id="idNumber" name="idNumber" 
                           value="<?php echo htmlspecialchars($student['id_number'] ?? ''); ?>">
                </div>

                <!-- Contact Information -->
                <div class="section-title">
                    <i class="fas fa-address-book"></i> Contact Information
                </div>

                <div class="form-group full-width">
                    <label for="address" class="required">Residential Address</label>
                    <textarea id="address" name="address" rows="3" required><?php echo htmlspecialchars($student['address'] ?? ''); ?></textarea>
                </div>

                <div class="form-group">
                    <label for="phone" class="required">Phone Number</label>
                    <input type="tel" id="phone" name="phone" 
                           value="<?php echo htmlspecialchars($student['phone'] ?? ''); ?>" 
                           required>
                </div>

                <div class="form-group">
                    <label for="email" class="required">Email Address</label>
                    <input type="email" id="email" name="email" 
                           value="<?php echo htmlspecialchars($student['email'] ?? ''); ?>" 
                           required>
                </div>

                <div class="form-group">
                    <label for="emergencyContact">Emergency Contact Person</label>
                    <input type="text" id="emergencyContact" name="emergencyContact" 
                           value="<?php echo htmlspecialchars($student['emergency_contact'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="emergencyPhone">Emergency Contact Phone</label>
                    <input type="tel" id="emergencyPhone" name="emergencyPhone" 
                           value="<?php echo htmlspecialchars($student['emergency_phone'] ?? ''); ?>">
                </div>

                <!-- Academic Information -->
                <div class="section-title">
                    <i class="fas fa-graduation-cap"></i> Academic Information
                </div>

                <div class="form-group">
                    <label for="admissionDate" class="required">Admission Date</label>
                    <input type="date" id="admissionDate" name="admissionDate" 
                           value="<?php echo htmlspecialchars($student['admission_date'] ?? ''); ?>" 
                           required>
                </div>

                <div class="form-group">
                    <label for="class" class="required">Class</label>
                    <select id="class" name="class" required>
                        <option value="">Select Class</option>
                        <?php foreach ($classes as $id => $name): ?>
                            <option value="<?php echo $id; ?>" 
                                <?php echo (isset($student['class']) && $student['class'] == $id) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($name); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="section" class="required">Section</label>
                    <select id="section" name="section" required>
                        <option value="">Select Section</option>
                        <?php 
                        if (isset($student['class']) && isset($sections[$student['class']])) {
                            foreach ($sections[$student['class']] as $id => $name) {
                                $selected = (isset($student['section']) && $student['section'] == $id) ? 'selected' : '';
                                echo "<option value='$id' $selected>" . htmlspecialchars($name) . "</option>";
                            }
                        }
                        ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="rollNumber" class="required">Roll Number</label>
                    <input type="text" id="rollNumber" name="rollNumber" 
                           value="<?php echo htmlspecialchars($student['roll_number'] ?? ''); ?>" 
                           required>
                </div>

                <div class="form-group">
                    <label for="previousSchool">Previous School</label>
                    <input type="text" id="previousSchool" name="previousSchool" 
                           value="<?php echo htmlspecialchars($student['previous_school'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="previousGrades">Previous Grades</label>
                    <input type="text" id="previousGrades" name="previousGrades" 
                           value="<?php echo htmlspecialchars($student['previous_grades'] ?? ''); ?>">
                </div>

                <!-- Medical Information -->
                <div class="section-title">
                    <i class="fas fa-heartbeat"></i> Medical Information
                </div>

                <div class="form-group full-width">
                    <label for="medicalConditions">Medical Conditions</label>
                    <textarea id="medicalConditions" name="medicalConditions" rows="2" 
                              placeholder="e.g., Asthma, Diabetes"><?php echo htmlspecialchars($student['medical_conditions'] ?? ''); ?></textarea>
                </div>

                <div class="form-group">
                    <label for="allergies">Allergies</label>
                    <input type="text" id="allergies" name="allergies" 
                           value="<?php echo htmlspecialchars($student['allergies'] ?? ''); ?>" 
                           placeholder="e.g., Peanuts, Dust">
                </div>

                <div class="form-group">
                    <label for="bloodGroup">Blood Group</label>
                    <select id="bloodGroup" name="bloodGroup">
                        <option value="">Select Blood Group</option>
                        <option value="A+" <?php echo (isset($student['blood_group']) && $student['blood_group'] == 'A+') ? 'selected' : ''; ?>>A+</option>
                        <option value="A-" <?php echo (isset($student['blood_group']) && $student['blood_group'] == 'A-') ? 'selected' : ''; ?>>A-</option>
                        <option value="B+" <?php echo (isset($student['blood_group']) && $student['blood_group'] == 'B+') ? 'selected' : ''; ?>>B+</option>
                        <option value="B-" <?php echo (isset($student['blood_group']) && $student['blood_group'] == 'B-') ? 'selected' : ''; ?>>B-</option>
                        <option value="AB+" <?php echo (isset($student['blood_group']) && $student['blood_group'] == 'AB+') ? 'selected' : ''; ?>>AB+</option>
                        <option value="AB-" <?php echo (isset($student['blood_group']) && $student['blood_group'] == 'AB-') ? 'selected' : ''; ?>>AB-</option>
                        <option value="O+" <?php echo (isset($student['blood_group']) && $student['blood_group'] == 'O+') ? 'selected' : ''; ?>>O+</option>
                        <option value="O-" <?php echo (isset($student['blood_group']) && $student['blood_group'] == 'O-') ? 'selected' : ''; ?>>O-</option>
                    </select>
                </div>

                <!-- Form Actions -->
                <div class="form-actions">
                    <button type="button" onclick="window.location.href='view_student.php?id=<?php echo $student_id; ?>'" 
                            class="btn btn-secondary">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Student
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</main>
    <script>
        // Photo Preview
        function previewImage() {
            const file = document.getElementById('photo').files[0];
            const previewImg = document.getElementById('previewImg');
            const placeholder = document.getElementById('placeholder');
            
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    previewImg.style.display = 'block';
                    if (placeholder) placeholder.style.display = 'none';
                }
                reader.readAsDataURL(file);
            }
        }

        // Form Validation
        function validateForm() {
            let isValid = true;
            
            // Check required fields
            const requiredFields = document.querySelectorAll('[required]');
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    field.style.borderColor = '#ef4444';
                    isValid = false;
                } else {
                    field.style.borderColor = '#d1d5db';
                }
            });
            
            // Validate email
            const email = document.getElementById('email').value;
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (email && !emailRegex.test(email)) {
                alert('Please enter a valid email address');
                document.getElementById('email').focus();
                return false;
            }
            
            // Validate password
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            if (password && password !== confirmPassword) {
                alert('Passwords do not match');
                return false;
            }
            if (password && password.length < 6) {
                alert('Password must be at least 6 characters long');
                return false;
            }
            
            // Validate phone
            const phone = document.getElementById('phone').value;
            const phoneRegex = /^[\+]?[0-9\-\s\(\)]{10,}$/;
            if (phone && !phoneRegex.test(phone)) {
                alert('Please enter a valid phone number');
                document.getElementById('phone').focus();
                return false;
            }
            
            if (!isValid) {
                alert('Please fill in all required fields');
                return false;
            }
            
            return true;
        }
    </script>
</body>
<?php include"include/footer.php"?>
</html>