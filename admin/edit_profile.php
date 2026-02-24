<?php
include 'include/header.php';

// Enable output buffering
ob_start();

// Include database connection
include '../config/conn.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get user data from database
$user_id = $_SESSION['user_id'];
$query = "SELECT `id`, `name`, `email`, `password`, `role`, `school`, `image`, `created_at`, `password_updated_at` FROM users WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// Initialize variables
$success = '';
$error = '';
$name = $user['name'];
$email = $user['email'];
$school = $user['school'];
$image = $user['image'];

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $school = trim($_POST['school'] ?? '');
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validate required fields
    if (empty($name) || empty($email)) {
        $error = 'Name and email are required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Valid email is required';
    } else {
        // Check if email is already taken by another user
        $check_email = "SELECT id FROM users WHERE email = ? AND id != ?";
        $stmt_check = $conn->prepare($check_email);
        $stmt_check->bind_param("si", $email, $user_id);
        $stmt_check->execute();
        $result = $stmt_check->get_result();
        
        if ($result->num_rows > 0) {
            $error = 'Email is already taken by another account';
        } else {
            // Handle profile image upload
            $image_path = $user['image'];
            if (!empty($_FILES['profile_image']['name'])) {
                $target_dir = "../uploads/";
                if (!file_exists($target_dir)) {
                    mkdir($target_dir, 0777, true);
                }
                
                $file_extension = pathinfo($_FILES["profile_image"]["name"], PATHINFO_EXTENSION);
                $new_filename = "profile_" . $user_id . "_" . time() . "." . $file_extension;
                $target_file = $target_dir . $new_filename;
                
                // Check if image file is a actual image
                $check = getimagesize($_FILES["profile_image"]["tmp_name"]);
                if ($check !== false) {
                    if (move_uploaded_file($_FILES["profile_image"]["tmp_name"], $target_file)) {
                        // Delete old image if it exists
                        if (!empty($user['image']) && file_exists($user['image'])) {
                            unlink($user['image']);
                        }
                        $image_path = $target_file;
                    } else {
                        $error = 'Sorry, there was an error uploading your file.';
                    }
                } else {
                    $error = 'File is not an image.';
                }
            }
            
            // If there's no error, update the database
            if (empty($error)) {
                // Check if password is being updated
                if (!empty($current_password) && !empty($new_password)) {
                    if (!password_verify($current_password, $user['password'])) {
                        $error = 'Current password is incorrect';
                    } elseif ($new_password !== $confirm_password) {
                        $error = 'New passwords do not match';
                    } elseif (strlen($new_password) < 8) {
                        $error = 'New password must be at least 8 characters';
                    } else {
                        // Update with new password
                        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                        $update_query = "UPDATE users SET name = ?, email = ?, school = ?, image = ?, password = ?, password_updated_at = NOW() WHERE id = ?";
                        $stmt_update = $conn->prepare($update_query);
                        $stmt_update->bind_param("sssssi", $name, $email, $school, $image_path, $hashed_password, $user_id);
                        
                        if ($stmt_update->execute()) {
                            $success = 'Profile updated successfully';
                            // Update session variables
                            $_SESSION['user_name'] = $name;
                            $_SESSION['user_email'] = $email;
                            $stmt_update->close();
                        } else {
                            $error = 'Error updating profile: ' . $conn->error;
                        }
                    }
                } else {
                    // Update without changing password
                    $update_query = "UPDATE users SET name = ?, email = ?, school = ?, image = ? WHERE id = ?";
                    $stmt_update = $conn->prepare($update_query);
                    $stmt_update->bind_param("ssssi", $name, $email, $school, $image_path, $user_id);
                    
                    if ($stmt_update->execute()) {
                        $success = 'Profile updated successfully';
                        // Update session variables
                        $_SESSION['user_name'] = $name;
                        $_SESSION['user_email'] = $email;
                        $stmt_update->close();
                    } else {
                        $error = 'Error updating profile: ' . $conn->error;
                    }
                }
                
                // Refresh user data if update was successful
                if ($success) {
                    $query = "SELECT `id`, `name`, `email`, `password`, `role`, `school`, `image`, `created_at`, `password_updated_at` FROM users WHERE id = ?";
                    $stmt_refresh = $conn->prepare($query);
                    $stmt_refresh->bind_param("i", $user_id);
                    $stmt_refresh->execute();
                    $result = $stmt_refresh->get_result();
                    $user = $result->fetch_assoc();
                    $stmt_refresh->close();
                }
            }
        }
        $stmt_check->close();
    }
}

// Close database connection
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile</title>
    
    <style>
        .dashboard-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            transition: all 0.3s ease;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }
        
        .dashboard-card:hover {
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }
        
        .input-field {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            transition: all 0.2s ease;
        }
        
        .input-field:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        
        .input-field:disabled {
            background: #f9fafb;
            color: #6b7280;
            cursor: not-allowed;
        }
        
        .profile-image-container {
            position: relative;
            width: 160px;
            height: 160px;
            margin: 0 auto;
        }
        
        .profile-image {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid white;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        
        .profile-image-overlay {
            position: absolute;
            bottom: 10px;
            right: 10px;
            width: 44px;
            height: 44px;
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 3px solid white;
        }
        
        .profile-image-overlay:hover {
            transform: scale(1.1);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        }
        
        .section-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 1.5rem;
            position: relative;
            padding-bottom: 0.5rem;
        }
        
        .section-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 60px;
            height: 3px;
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            border-radius: 2px;
        }
        
        .form-section {
            padding: 1.5rem;
            background: #f8fafc;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            border: 1px solid #e5e7eb;
        }
        
        .password-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #6b7280;
            cursor: pointer;
        }
        
        .password-toggle:hover {
            color: #374151;
        }
        
        .password-field-container {
            position: relative;
        }
        
        .role-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.875rem;
            font-weight: 500;
        }
        
        .role-admin {
            background: rgba(239, 68, 68, 0.1);
            color: #dc2626;
        }
        
        .role-teacher {
            background: rgba(59, 130, 246, 0.1);
            color: #2563eb;
        }
        
        .role-student {
            background: rgba(16, 185, 129, 0.1);
            color: #059669;
        }
        
        .role-parent {
            background: rgba(168, 85, 247, 0.1);
            color: #7c3aed;
        }
        
        .alert-success {
            background: #d1fae5;
            border: 1px solid #a7f3d0;
            color: #065f46;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .alert-error {
            background: #fee2e2;
            border: 1px solid #fecaca;
            color: #991b1b;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .alert-icon {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        
        .alert-success .alert-icon {
            background: #10b981;
            color: white;
        }
        
        .alert-error .alert-icon {
            background: #ef4444;
            color: white;
        }
    </style>
</head>
<body class="bg-gray-50">
<main class="main">
    <div class="container mx-auto px-4 py-6">
        <!-- Header Section -->
        <div class="mb-8">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div>
                    <h1 class="text-2xl md:text-3xl font-bold text-gray-800">Edit Profile</h1>
                    <p class="text-gray-600 mt-1">Update your personal information and account settings</p>
                </div>
                <a href="profile.php" 
                   class="bg-gray-100 hover:bg-gray-200 text-gray-800 px-4 py-2.5 rounded-lg font-medium flex items-center gap-2 transition-colors">
                    <i class="fas fa-arrow-left"></i> Back to Profile
                </a>
            </div>
        </div>

        <!-- Messages Container -->
        <?php if (!empty($error)): ?>
            <div class="alert-error">
                <div class="alert-icon">
                    <i class="fas fa-exclamation-circle"></i>
                </div>
                <div>
                    <p class="font-medium">Error</p>
                    <p><?php echo htmlspecialchars($error); ?></p>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="alert-success">
                <div class="alert-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div>
                    <p class="font-medium">Success</p>
                    <p><?php echo htmlspecialchars($success); ?></p>
                </div>
            </div>
        <?php endif; ?>

        <div class="dashboard-card">
            <form method="POST" action="" enctype="multipart/form-data">
                <!-- Profile Image Section -->
                <div class="flex flex-col items-center mb-8">
                    <div class="profile-image-container mb-4">
                        <img src="<?php echo !empty($user['image']) ? htmlspecialchars($user['image']) : 'https://ui-avatars.com/api/?name=' . urlencode($user['name']) . '&size=200&background=3b82f6&color=fff&bold=true&format=svg'; ?>" 
                             alt="Profile Image" 
                             class="profile-image"
                             id="profileImagePreview">
                        <label for="profile_image" class="profile-image-overlay" title="Change Profile Picture">
                            <i class="fas fa-camera"></i>
                        </label>
                    </div>
                    <input type="file" id="profile_image" name="profile_image" accept="image/*" class="hidden">
                    <p class="text-sm text-gray-500 text-center">
                        <i class="fas fa-info-circle mr-1"></i> Click camera icon to change profile picture (Max 5MB)
                    </p>
                </div>

                <!-- Personal Information Section -->
                <div class="form-section">
                    <h3 class="section-title">Personal Information</h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="name" class="block text-sm font-medium text-gray-700 mb-2">
                                Full Name <span class="text-red-500">*</span>
                            </label>
                            <input type="text" id="name" name="name" 
                                   value="<?php echo htmlspecialchars($user['name']); ?>" 
                                   class="input-field" 
                                   placeholder="Enter your full name"
                                   required>
                        </div>

                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                                Email Address <span class="text-red-500">*</span>
                            </label>
                            <input type="email" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($user['email']); ?>" 
                                   class="input-field" 
                                   placeholder="Enter your email address"
                                   required>
                        </div>

                        <div>
                            <label for="school" class="block text-sm font-medium text-gray-700 mb-2">
                                School / Institution
                            </label>
                            <input type="text" id="school" name="school" 
                                   value="<?php echo htmlspecialchars($user['school'] ?? ''); ?>" 
                                   class="input-field" 
                                   placeholder="Enter school or institution name">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                User Role
                            </label>
                            <div class="input-field flex items-center gap-2">
                                <span class="role-badge role-<?php echo $user['role']; ?>">
                                    <?php echo htmlspecialchars(ucfirst($user['role'])); ?>
                                </span>
                                <span class="text-gray-400 text-sm">
                                    <i class="fas fa-info-circle ml-2"></i> Role cannot be changed
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Password Change Section -->
                <div class="form-section">
                    <h3 class="section-title">Change Password</h3>
                    
                    <div class="space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="password-field-container">
                                <label for="current_password" class="block text-sm font-medium text-gray-700 mb-2">
                                    Current Password
                                </label>
                                <input type="password" id="current_password" name="current_password" 
                                       class="input-field pr-10" 
                                       placeholder="Enter current password">
                                <button type="button" onclick="togglePassword('current_password')" 
                                        class="password-toggle">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>

                            <div class="password-field-container">
                                <label for="new_password" class="block text-sm font-medium text-gray-700 mb-2">
                                    New Password
                                </label>
                                <input type="password" id="new_password" name="new_password" 
                                       class="input-field pr-10" 
                                       placeholder="Enter new password">
                                <button type="button" onclick="togglePassword('new_password')" 
                                        class="password-toggle">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>

                            <div class="password-field-container">
                                <label for="confirm_password" class="block text-sm font-medium text-gray-700 mb-2">
                                    Confirm New Password
                                </label>
                                <input type="password" id="confirm_password" name="confirm_password" 
                                       class="input-field pr-10" 
                                       placeholder="Confirm new password">
                                <button type="button" onclick="togglePassword('confirm_password')" 
                                        class="password-toggle">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>

                            <div class="flex items-center">
                                <div class="p-3 bg-blue-50 rounded-lg w-full">
                                    <p class="text-sm text-gray-600">
                                        <i class="fas fa-info-circle text-blue-500 mr-2"></i>
                                        Leave password fields blank to keep current password
                                    </p>
                                    <p class="text-xs text-gray-500 mt-1">
                                        New password must be at least 8 characters long
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Account Information Section -->
                <div class="form-section">
                    <h3 class="section-title">Account Information</h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-calendar-alt text-gray-400 mr-2"></i>
                                Member Since
                            </label>
                            <input type="text" 
                                   value="<?php echo date('F j, Y', strtotime($user['created_at'])); ?>" 
                                   class="input-field" 
                                   disabled>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-clock text-gray-400 mr-2"></i>
                                Last Password Change
                            </label>
                            <input type="text" 
                                   value="<?php echo !empty($user['password_updated_at']) ? date('F j, Y', strtotime($user['password_updated_at'])) : 'Never changed'; ?>" 
                                   class="input-field" 
                                   disabled>
                        </div>
                    </div>
                </div>

                <!-- Form Actions -->
                <div class="flex justify-between items-center pt-6 border-t border-gray-200">
                    <div class="text-sm text-gray-500">
                        <i class="fas fa-exclamation-triangle mr-2"></i>
                        All changes are saved immediately upon submission
                    </div>
                    
                    <div class="flex gap-3">
                        <a href="profile.php" 
                           class="bg-gray-100 hover:bg-gray-200 text-gray-800 px-4 py-2.5 rounded-lg font-medium flex items-center gap-2 transition-colors">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                        <button type="submit" 
                                class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2.5 rounded-lg font-medium flex items-center gap-2 transition-colors">
                            <i class="fas fa-save"></i> Save Changes
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</main>

<script>
// Toggle password visibility
function togglePassword(fieldId) {
    const field = document.getElementById(fieldId);
    const icon = field.nextElementSibling.querySelector('i');
    
    if (field.type === 'password') {
        field.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        field.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

// Preview profile image before upload
document.getElementById('profile_image').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        // Check file size (5MB limit)
        if (file.size > 5 * 1024 * 1024) {
            alert('File size must be less than 5MB');
            this.value = '';
            return;
        }
        
        // Check file type
        const validTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!validTypes.includes(file.type)) {
            alert('Please select a valid image file (JPEG, PNG, GIF, WebP)');
            this.value = '';
            return;
        }
        
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('profileImagePreview').src = e.target.result;
        }
        reader.readAsDataURL(file);
    }
});

// Add animation to form
document.addEventListener('DOMContentLoaded', function() {
    const formCard = document.querySelector('.dashboard-card');
    formCard.style.opacity = '0';
    formCard.style.transform = 'translateY(20px)';
    
    setTimeout(() => {
        formCard.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
        formCard.style.opacity = '1';
        formCard.style.transform = 'translateY(0)';
    }, 100);
    
    // Add animation to profile image
    const profileImage = document.querySelector('.profile-image-container');
    profileImage.style.opacity = '0';
    profileImage.style.transform = 'scale(0.8)';
    
    setTimeout(() => {
        profileImage.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
        profileImage.style.opacity = '1';
        profileImage.style.transform = 'scale(1)';
    }, 200);
});

// Form validation
document.querySelector('form').addEventListener('submit', function(e) {
    const newPassword = document.getElementById('new_password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    const currentPassword = document.getElementById('current_password').value;
    
    // If any password field is filled, all must be filled
    if (newPassword || confirmPassword || currentPassword) {
        if (!currentPassword || !newPassword || !confirmPassword) {
            e.preventDefault();
            alert('Please fill all password fields to change your password.');
            return false;
        }
        
        if (newPassword.length < 8) {
            e.preventDefault();
            alert('New password must be at least 8 characters long.');
            return false;
        }
        
        if (newPassword !== confirmPassword) {
            e.preventDefault();
            alert('New passwords do not match.');
            return false;
        }
    }
});
</script>

<?php
include 'include/footer.php';
ob_end_flush();
?>