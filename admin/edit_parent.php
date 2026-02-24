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

// Helper function to safely escape values
function safe_html($value) {
    if ($value === null || $value === '') {
        return '';
    }
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// Initialize variables
$errors = [];
$success = '';
$fullname = $username = $email = $gender = $birth = $address = $contact = '';
$edit_mode = false;
$parent_id = '';

// Check if we're editing an existing parent
if (isset($_GET['edit_id'])) {
    $edit_mode = true;
    $parent_id = intval($_GET['edit_id']);
    
    $query = "SELECT * FROM parents WHERE id = $parent_id";
    $result = mysqli_query($conn, $query);
    
    if ($result && mysqli_num_rows($result) == 1) {
        $parent = mysqli_fetch_assoc($result);
        $fullname = safe_html($parent['fullname']);
        $username = safe_html($parent['username']);
        $email = safe_html($parent['email']);
        $gender = safe_html($parent['gender']);
        $birth = safe_html($parent['birth']);
        $address = safe_html($parent['address']);
        $contact = safe_html($parent['contact']);
    } else {
        $_SESSION['message'] = "Parent not found";
        $_SESSION['message_type'] = "error";
        header('Location: parents.php');
        exit();
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get form data and sanitize
    $fullname = mysqli_real_escape_string($conn, trim($_POST['fullname'] ?? ''));
    $username = mysqli_real_escape_string($conn, trim($_POST['username'] ?? ''));
    $email = mysqli_real_escape_string($conn, trim($_POST['email'] ?? ''));
    $gender = mysqli_real_escape_string($conn, $_POST['gender'] ?? '');
    $birth = mysqli_real_escape_string($conn, $_POST['birth'] ?? '');
    $address = mysqli_real_escape_string($conn, trim($_POST['address'] ?? ''));
    $contact = mysqli_real_escape_string($conn, trim($_POST['contact'] ?? ''));
    $password = mysqli_real_escape_string($conn, $_POST['password'] ?? '');
    $confirm_password = mysqli_real_escape_string($conn, $_POST['confirm_password'] ?? '');
    
    // Validate required fields
    $required_fields = [
        'fullname' => 'Full name',
        'username' => 'Username',
        'email' => 'Email',
        'gender' => 'Gender',
        'birth' => 'Date of birth',
        'address' => 'Address',
        'contact' => 'Contact number'
    ];
    
    foreach ($required_fields as $field => $label) {
        if (empty($$field)) {
            $errors[] = "$label is required";
        }
    }
    
    // Validate email format
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    // Validate contact number
    if (!empty($contact) && !preg_match('/^[0-9]{10,15}$/', $contact)) {
        $errors[] = "Contact number must be 10-15 digits";
    }
    
    // Validate password
    if (!$edit_mode) {
        if (empty($password)) {
            $errors[] = "Password is required";
        } elseif (strlen($password) < 8) {
            $errors[] = "Password must be at least 8 characters long";
        } elseif ($password !== $confirm_password) {
            $errors[] = "Passwords do not match";
        }
    } elseif (!empty($password)) {
        if (strlen($password) < 8) {
            $errors[] = "Password must be at least 8 characters long";
        } elseif ($password !== $confirm_password) {
            $errors[] = "Passwords do not match";
        }
    }
    
    // Check if username already exists
    if (!empty($username)) {
        $check_username = "SELECT id FROM parents WHERE username = '$username'";
        if ($edit_mode) {
            $check_username .= " AND id != $parent_id";
        }
        $result = mysqli_query($conn, $check_username);
        if ($result && mysqli_num_rows($result) > 0) {
            $errors[] = "Username already exists";
        }
    }
    
    // Check if email already exists
    if (!empty($email)) {
        $check_email = "SELECT id FROM parents WHERE email = '$email'";
        if ($edit_mode) {
            $check_email .= " AND id != $parent_id";
        }
        $result = mysqli_query($conn, $check_email);
        if ($result && mysqli_num_rows($result) > 0) {
            $errors[] = "Email already exists";
        }
    }
    
    // Handle file upload
    $picture_path = '';
    if (isset($_FILES['picture']) && $_FILES['picture']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $file_type = $_FILES['picture']['type'];
        $file_size = $_FILES['picture']['size'];
        $max_file_size = 5 * 1024 * 1024; // 5MB
        
        if ($file_size > $max_file_size) {
            $errors[] = "Image size must be less than 5MB";
        } elseif (in_array($file_type, $allowed_types)) {
            $upload_dir = '../uploads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = pathinfo($_FILES['picture']['name'], PATHINFO_EXTENSION);
            $filename = uniqid() . '.' . $file_extension;
            $target_path = $upload_dir . $filename;
            
            if (move_uploaded_file($_FILES['picture']['tmp_name'], $target_path)) {
                $picture_path = $target_path;
                
                // If editing, delete old picture
                if ($edit_mode && !empty($parent['picture']) && file_exists($parent['picture'])) {
                    unlink($parent['picture']);
                }
            } else {
                $errors[] = "Failed to upload picture";
            }
        } else {
            $errors[] = "Only JPG, PNG and GIF files are allowed";
        }
    }
    
    // If no errors, insert/update in database
    if (empty($errors)) {
        if ($edit_mode) {
            // Update existing parent
            $query = "UPDATE parents SET 
                     fullname = '$fullname', 
                     username = '$username', 
                     email = '$email', 
                     gender = '$gender', 
                     birth = '$birth', 
                     address = '$address', 
                     contact = '$contact'";
            
            if (!empty($picture_path)) {
                $query .= ", picture = '$picture_path'";
            }
            
            if (!empty($password)) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $query .= ", password = '$hashed_password'";
            }
            
            $query .= " WHERE id = $parent_id";
        } else {
            // Create new parent
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $query = "INSERT INTO parents (fullname, username, email, gender, birth, address, contact, picture, password) 
                     VALUES ('$fullname', '$username', '$email', '$gender', '$birth', '$address', '$contact', '$picture_path', '$hashed_password')";
        }
        
        if (mysqli_query($conn, $query)) {
            if ($edit_mode) {
                $_SESSION['message'] = "Parent updated successfully";
            } else {
                $_SESSION['message'] = "Parent added successfully";
            }
            $_SESSION['message_type'] = "success";
            header('Location: parents.php');
            exit();
        } else {
            $errors[] = "Database error: " . mysqli_error($conn);
        }
    }
}
ob_end_flush();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $edit_mode ? 'Edit Parent' : 'Add New Parent'; ?> - School Management System</title>
    
    <style>
        .dashboard-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            padding: 1.5rem;
            transition: all 0.3s ease;
        }
        
        .dashboard-card:hover {
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .form-section {
            background: white;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border-left: 4px solid;
        }
        
        .form-section.personal { border-left-color: #3b82f6; }
        .form-section.contact { border-left-color: #10b981; }
        .form-section.account { border-left-color: #8b5cf6; }
        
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
        .section-icon.account { background: rgba(139, 92, 246, 0.1); color: #8b5cf6; }
        
        .gradient-text {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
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
        
        .error-card {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            border-left: 4px solid #ef4444;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .info-card {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            border-left: 4px solid #f59e0b;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1.5rem;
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
        
        .action-btn.secondary:hover {
            box-shadow: 0 4px 6px rgba(75, 85, 99, 0.3);
        }
        
        .photo-upload {
            position: relative;
            width: 150px;
            height: 150px;
            margin: 0 auto 1.5rem;
        }
        
        .photo-preview {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            overflow: hidden;
            border: 3px solid #e5e7eb;
            background: #f9fafb;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }
        
        .photo-preview:hover {
            border-color: #3b82f6;
        }
        
        .photo-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: none;
        }
        
        .photo-placeholder {
            text-align: center;
            color: #9ca3af;
        }
        
        .photo-placeholder i {
            font-size: 3rem;
            margin-bottom: 0.5rem;
        }
        
        .upload-btn {
            position: absolute;
            bottom: 0;
            right: 0;
            background: #3b82f6;
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        .upload-btn:hover {
            background: #2563eb;
        }
        
        .profile-avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.25rem;
        }
        
        .parent-badge {
            background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
            margin-left: 1rem;
            font-size: 0.875rem;
        }
        
        .error-message {
            color: #ef4444;
            font-size: 0.75rem;
            margin-top: 0.25rem;
            display: none;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .animate-fade-in {
            animation: fadeIn 0.5s ease-out forwards;
        }
        
        .header-section {
            margin-bottom: 2rem;
        }
        
        .form-note {
            background: #f0f9ff;
            border-left: 4px solid #3b82f6;
            border-radius: 8px;
            padding: 0.75rem;
            margin: 0.5rem 0;
            font-size: 0.875rem;
            color: #0369a1;
        }
    </style>
</head>
<body class="bg-gray-50">
    <main class="main">
        <div class="container mx-auto px-4 py-6">
            <!-- Header Section -->
            <div class="header-section">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                    <div>
                        <h1 class="text-2xl md:text-3xl font-bold text-gray-800 gradient-text">
                            <?php echo $edit_mode ? 'Edit Parent Profile' : 'Add New Parent'; ?>
                            <?php if ($edit_mode && $parent_id): ?>
                                <span class="parent-badge">ID: <?php echo $parent_id; ?></span>
                            <?php endif; ?>
                        </h1>
                        <p class="text-gray-600 mt-1"><?php echo $edit_mode ? 'Update parent information' : 'Register new parent account'; ?></p>
                    </div>
                    <div class="flex items-center gap-4">
                        <div class="text-right hidden md:block">
                            <p class="text-sm text-gray-600">Administrator</p>
                            <p class="text-sm text-gray-600 font-medium"><?php echo date('F j, Y'); ?></p>
                        </div>
                        <div class="relative">
                            <div class="profile-avatar">
                                <?php echo strtoupper(substr($_SESSION['user_name'] ?? 'A', 0, 1)); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Error Messages -->
            <?php if (!empty($errors)): ?>
                <div class="error-card animate-fade-in">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-circle text-red-500 text-xl mr-3"></i>
                        <div>
                            <p class="font-bold text-red-800">Please fix the following errors:</p>
                            <ul class="list-disc list-inside text-red-700 mt-2">
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo safe_html($error); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Parent Form -->
            <form action="" method="POST" enctype="multipart/form-data" class="space-y-6" onsubmit="return validateForm()">
                <!-- Photo Upload -->
                <div class="form-section account animate-fade-in">
                    <div class="section-header">
                        <div class="section-icon account">
                            <i class="fas fa-camera"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800">Profile Photo</h3>
                            <p class="text-sm text-gray-600">Upload a clear photo of the parent</p>
                        </div>
                    </div>
                    <div class="photo-upload">
                        <div class="photo-preview">
                            <?php if ($edit_mode && !empty($parent['picture'])): ?>
                                <img id="previewImg" src="<?php echo safe_html($parent['picture']); ?>" alt="Parent Photo">
                                <div class="photo-placeholder" style="display: none;">
                                    <i class="fas fa-user"></i>
                                    <p class="text-sm">No photo</p>
                                </div>
                            <?php else: ?>
                                <img id="previewImg" src="" alt="Parent Photo" style="display: none;">
                                <div class="photo-placeholder">
                                    <i class="fas fa-user"></i>
                                    <p class="text-sm">No photo</p>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="upload-btn" onclick="document.getElementById('picture').click()">
                            <i class="fas fa-camera"></i>
                        </div>
                        <input type="file" id="picture" name="picture" accept="image/*" class="hidden" onchange="previewImage(this)">
                    </div>
                    <div class="text-center text-sm text-gray-500">
                        <p>Max file size: 5MB (JPG, PNG, GIF)</p>
                    </div>
                </div>

                <!-- Personal Information -->
                <div class="form-section personal animate-fade-in">
                    <div class="section-header">
                        <div class="section-icon personal">
                            <i class="fas fa-user"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800">Personal Information</h3>
                            <p class="text-sm text-gray-600">Basic personal details of the parent</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="fullname" class="form-label required">Full Name</label>
                            <input type="text" id="fullname" name="fullname" value="<?php echo $fullname; ?>" class="form-input" required>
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
                            <label for="gender" class="form-label required">Gender</label>
                            <select id="gender" name="gender" class="form-input" required>
                                <option value="">Select Gender</option>
                                <option value="Male" <?php echo $gender == 'Male' ? 'selected' : ''; ?>>Male</option>
                                <option value="Female" <?php echo $gender == 'Female' ? 'selected' : ''; ?>>Female</option>
                                <option value="Other" <?php echo $gender == 'Other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        <div>
                            <label for="birth" class="form-label required">Date of Birth</label>
                            <input type="date" id="birth" name="birth" value="<?php echo $birth; ?>" class="form-input" required>
                        </div>
                        <div>
                            <label for="contact" class="form-label required">Contact Number</label>
                            <input type="tel" id="contact" name="contact" value="<?php echo $contact; ?>" class="form-input" required pattern="[0-9]{10,15}" title="10-15 digit phone number">
                            <div class="form-note">10-15 digits only</div>
                        </div>
                        <div class="md:col-span-2">
                            <label for="address" class="form-label required">Address</label>
                            <textarea id="address" name="address" rows="3" class="form-input" required><?php echo $address; ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- Account Information -->
                <div class="form-section account animate-fade-in">
                    <div class="section-header">
                        <div class="section-icon account">
                            <i class="fas fa-key"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800">Account Information</h3>
                            <p class="text-sm text-gray-600">Login credentials for the parent</p>
                        </div>
                    </div>
                    
                    <?php if ($edit_mode): ?>
                        <div class="info-card mb-4">
                            <div class="flex items-center">
                                <i class="fas fa-info-circle text-yellow-600 mr-2"></i>
                                <p class="text-yellow-800">Leave password fields blank if you don't want to change the password.</p>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <?php if (!$edit_mode): ?>
                            <div>
                                <label for="password" class="form-label required">Password</label>
                                <input type="password" id="password" name="password" class="form-input" required onkeyup="validatePassword()">
                                <div class="form-note">Minimum 8 characters</div>
                            </div>
                            
                            <div>
                                <label for="confirm_password" class="form-label required">Confirm Password</label>
                                <input type="password" id="confirm_password" name="confirm_password" class="form-input" required onkeyup="validatePassword()">
                                <p id="passwordMessage" class="text-red-500 text-sm mt-1 hidden">Passwords do not match</p>
                            </div>
                        <?php else: ?>
                            <div>
                                <label for="password" class="form-label">New Password</label>
                                <input type="password" id="password" name="password" class="form-input" onkeyup="validatePassword()">
                                <div class="form-note">Minimum 8 characters</div>
                            </div>
                            
                            <div>
                                <label for="confirm_password" class="form-label">Confirm New Password</label>
                                <input type="password" id="confirm_password" name="confirm_password" class="form-input" onkeyup="validatePassword()">
                                <p id="passwordMessage" class="text-red-500 text-sm mt-1 hidden">Passwords do not match</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Form Actions -->
                <div class="dashboard-card animate-fade-in">
                    <div class="flex flex-col md:flex-row justify-between items-center gap-4">
                        <div>
                            <p class="text-sm text-gray-600">
                                <i class="fas fa-info-circle text-blue-500 mr-1"></i>
                                Fields marked with * are required
                            </p>
                        </div>
                        <div class="flex gap-3">
                            <a href="parents.php" class="action-btn secondary flex items-center">
                                <i class="fas fa-times mr-2"></i> Cancel
                            </a>
                            <button type="submit" class="action-btn flex items-center">
                                <i class="fas <?php echo $edit_mode ? 'fa-save' : 'fa-user-plus'; ?> mr-2"></i>
                                <?php echo $edit_mode ? 'Update Parent' : 'Add Parent'; ?>
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </main>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Add animation to cards
        const cards = document.querySelectorAll('.animate-fade-in');
        cards.forEach((card, index) => {
            card.style.animationDelay = `${(index + 1) * 0.1}s`;
        });
    });

    // Preview uploaded image
    function previewImage(input) {
        const preview = document.getElementById('previewImg');
        const placeholder = document.querySelector('.photo-placeholder');
        const file = input.files[0];
        
        if (file) {
            const reader = new FileReader();
            
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.style.display = 'block';
                if (placeholder) placeholder.style.display = 'none';
            }
            
            reader.readAsDataURL(file);
        }
    }

    // Validate password match
    function validatePassword() {
        const password = document.getElementById('password').value;
        const confirmPassword = document.getElementById('confirm_password').value;
        const message = document.getElementById('passwordMessage');
        
        if (password && confirmPassword && password !== confirmPassword) {
            message.classList.remove('hidden');
            return false;
        } else {
            message.classList.add('hidden');
            return true;
        }
    }

    // Validate form before submission
    function validateForm() {
        // Validate password match
        const password = document.getElementById('password').value;
        const confirmPassword = document.getElementById('confirm_password').value;
        
        if (password || confirmPassword) {
            if (!validatePassword()) {
                alert('Passwords do not match');
                return false;
            }
            
            // Check password length if password is provided
            if (password && password.length < 8) {
                alert('Password must be at least 8 characters long');
                return false;
            }
        }
        
        // Validate contact number
        const contact = document.getElementById('contact').value;
        const contactPattern = /^[0-9]{10,15}$/;
        
        if (!contactPattern.test(contact)) {
            alert('Contact number must be 10-15 digits');
            return false;
        }
        
        // Validate email format
        const email = document.getElementById('email').value;
        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        
        if (!emailPattern.test(email)) {
            alert('Please enter a valid email address');
            return false;
        }
        
        return true;
    }
    </script>
</body>
</html>

<?php 
include 'include/footer.php';
mysqli_close($conn);
?>