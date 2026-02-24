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

// Initialize form variables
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
ob_end_flush();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $edit_mode ? 'Edit Parent' : 'Add New Parent'; ?> </title>
    
    <style>
        .dashboard-card {
            background: white;
            border-radius: 12px;
           
            padding: 1.5rem;
            transition: all 0.3s ease;
        }
        
     
        .form-section {
            background: white;
            border-radius: 12px;
           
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
        
        .form-input.error {
            border-color: #ef4444;
            background: #fef2f2;
        }
        
        .error-message {
            color: #ef4444;
            font-size: 0.75rem;
            margin-top: 0.25rem;
            display: none;
        }
        
        .success-card {
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            border-left: 4px solid #10b981;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .error-card {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            border-left: 4px solid #ef4444;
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
        
        .fade-out {
            animation: fadeOut 0.5s ease forwards;
        }
        
        @keyframes fadeOut {
            from { opacity: 1; }
            to { opacity: 0; }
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
        
        .info-note {
            background: #f0f9ff;
            border-left: 4px solid #3b82f6;
            border-radius: 8px;
            padding: 1rem;
            margin: 1rem 0;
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
                        <h1 class="text-2xl md:text-3xl font-bold">
                            <?php echo $edit_mode ? 'Edit Parent Profile' : 'Add New Parent'; ?>
                            <?php if ($edit_mode && $parent_id): ?>
                                
                            <?php endif; ?>
                        </h1>
                        <p class="text-gray-600 mt-1"><?php echo $edit_mode ? 'Update parent information' : 'Register new parent account'; ?></p>
                    </div>
                    <div class="flex items-center gap-4">
                        <div class="text-right hidden md:block">
                    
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

            <!-- Parent Form -->
            <form id="parentForm" method="POST" enctype="multipart/form-data" class="space-y-6">
                <input type="hidden" name="action" value="<?php echo $edit_mode ? 'update_parent' : 'add_parent'; ?>">
                <?php if ($edit_mode && $parent_id): ?>
                    <input type="hidden" name="parent_id" value="<?php echo $parent_id; ?>">
                <?php endif; ?>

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
                    <div id="picture_error" class="error-message"></div>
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
                            <div id="fullname_error" class="error-message"></div>
                        </div>
                        <div>
                            <label for="username" class="form-label required">Username</label>
                            <input type="text" id="username" name="username" value="<?php echo $username; ?>" class="form-input" required>
                            <div id="username_error" class="error-message"></div>
                        </div>
                        <div>
                            <label for="email" class="form-label required">Email Address</label>
                            <input type="email" id="email" name="email" value="<?php echo $email; ?>" class="form-input" required>
                            <div id="email_error" class="error-message"></div>
                        </div>
                        <div>
                            <label for="gender" class="form-label required">Gender</label>
                            <select id="gender" name="gender" class="form-input" required>
                                <option value="">Select Gender</option>
                                <option value="Male" <?php echo $gender == 'Male' ? 'selected' : ''; ?>>Male</option>
                                <option value="Female" <?php echo $gender == 'Female' ? 'selected' : ''; ?>>Female</option>
                                <option value="Other" <?php echo $gender == 'Other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                            <div id="gender_error" class="error-message"></div>
                        </div>
                        <div>
                            <label for="birth" class="form-label required">Date of Birth</label>
                            <input type="date" id="birth" name="birth" value="<?php echo $birth; ?>" class="form-input" required>
                            <div id="birth_error" class="error-message"></div>
                        </div>
                        <div>
                            <label for="contact" class="form-label required">Contact Number</label>
                            <input type="tel" id="contact" name="contact" value="<?php echo $contact; ?>" class="form-input" required pattern="[0-9]{10,15}" title="10-15 digit phone number">
                            <p class="text-sm text-gray-500 mt-1">10-15 digits only</p>
                            <div id="contact_error" class="error-message"></div>
                        </div>
                        <div class="md:col-span-2">
                            <label for="address" class="form-label required">Address</label>
                            <textarea id="address" name="address" rows="3" class="form-input" required><?php echo $address; ?></textarea>
                            <div id="address_error" class="error-message"></div>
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
                        <div class="info-note mb-4">
                            <p class="text-sm text-blue-800">
                                <i class="fas fa-info-circle mr-2"></i>
                                Leave password fields blank if you don't want to change the password.
                            </p>
                        </div>
                    <?php endif; ?>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <?php if (!$edit_mode): ?>
                            <div>
                                <label for="password" class="form-label required">Password</label>
                                <input type="password" id="password" name="password" class="form-input" required onkeyup="validatePassword()">
                                <p class="text-sm text-gray-500 mt-1">Minimum 8 characters</p>
                                <div id="password_error" class="error-message"></div>
                            </div>
                            
                            <div>
                                <label for="confirm_password" class="form-label required">Confirm Password</label>
                                <input type="password" id="confirm_password" name="confirm_password" class="form-input" required onkeyup="validatePassword()">
                                <p id="passwordMessage" class="text-red-500 text-sm mt-1 hidden">Passwords do not match</p>
                                <div id="confirm_password_error" class="error-message"></div>
                            </div>
                        <?php else: ?>
                            <div>
                                <label for="password" class="form-label">New Password</label>
                                <input type="password" id="password" name="password" class="form-input" onkeyup="validatePassword()">
                                <p class="text-sm text-gray-500 mt-1">Minimum 8 characters</p>
                                <div id="password_error" class="error-message"></div>
                            </div>
                            
                            <div>
                                <label for="confirm_password" class="form-label">Confirm New Password</label>
                                <input type="password" id="confirm_password" name="confirm_password" class="form-input" onkeyup="validatePassword()">
                                <p id="passwordMessage" class="text-red-500 text-sm mt-1 hidden">Passwords do not match</p>
                                <div id="confirm_password_error" class="error-message"></div>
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
                            <button type="submit" id="submitBtn" class="action-btn flex items-center">
                                <i class="fas <?php echo $edit_mode ? 'fa-save' : 'fa-user-plus'; ?> mr-2"></i>
                                <span id="submitText"><?php echo $edit_mode ? 'Update Parent' : 'Add Parent'; ?></span>
                                <span id="submitSpinner" class="hidden ml-2">
                                    <i class="fas fa-spinner fa-spin"></i>
                                </span>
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

    // Notification function
    function showNotification(message, type = 'success') {
        // Remove existing notification
        const existingNotif = document.querySelector('.notification');
        if (existingNotif) {
            existingNotif.classList.add('fade-out');
            setTimeout(() => existingNotif.remove(), 500);
        }
        
        // Create new notification
        const notification = document.createElement('div');
        notification.className = `notification ${type}`;
        notification.innerHTML = `
            <div class="flex items-center">
                <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'} mr-2"></i>
                <span>${message}</span>
            </div>
        `;
        
        document.body.appendChild(notification);
        
        // Auto-remove after 5 seconds
        setTimeout(() => {
            notification.classList.add('fade-out');
            setTimeout(() => notification.remove(), 500);
        }, 5000);
    }

    // Clear all error messages
    function clearErrors() {
        const errorElements = document.querySelectorAll('.error-message');
        errorElements.forEach(element => {
            element.style.display = 'none';
            element.textContent = '';
        });
        
        // Remove error styling from inputs
        const inputs = document.querySelectorAll('.form-input.error');
        inputs.forEach(input => {
            input.classList.remove('error');
        });
    }

    // Show specific error message
    function showError(field, message) {
        const errorElement = document.getElementById(field + '_error');
        if (errorElement) {
            errorElement.textContent = message;
            errorElement.style.display = 'block';
            
            // Highlight the input field
            const inputElement = document.getElementById(field);
            if (inputElement) {
                inputElement.classList.add('error');
            }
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

    // Preview uploaded image
    function previewImage(input) {
        const preview = document.getElementById('previewImg');
        const placeholder = document.querySelector('.photo-placeholder');
        const file = input.files[0];
        
        if (file) {
            // Validate file size (5MB)
            if (file.size > 5 * 1024 * 1024) {
                showError('picture', 'Image size must be less than 5MB');
                input.value = '';
                return;
            }
            
            // Validate file type
            const allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
            if (!allowedTypes.includes(file.type)) {
                showError('picture', 'Only JPG, PNG and GIF files are allowed');
                input.value = '';
                return;
            }
            
            const reader = new FileReader();
            
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.style.display = 'block';
                if (placeholder) placeholder.style.display = 'none';
                clearErrors(); // Clear picture errors if validation passes
            }
            
            reader.readAsDataURL(file);
        }
    }

    // Validate form before submission
    function validateForm() {
        let isValid = true;
        clearErrors();

        // Validate required fields
        const requiredFields = ['fullname', 'username', 'email', 'gender', 'birth', 'contact', 'address'];
        requiredFields.forEach(field => {
            const value = document.getElementById(field).value.trim();
            if (!value) {
                showError(field, 'This field is required');
                isValid = false;
            }
        });

        // Validate email format
        const email = document.getElementById('email').value;
        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (email && !emailPattern.test(email)) {
            showError('email', 'Invalid email format');
            isValid = false;
        }

        // Validate contact number
        const contact = document.getElementById('contact').value;
        const contactPattern = /^[0-9]{10,15}$/;
        if (contact && !contactPattern.test(contact)) {
            showError('contact', 'Contact number must be 10-15 digits');
            isValid = false;
        }

        // Validate password
        const password = document.getElementById('password').value;
        const confirmPassword = document.getElementById('confirm_password').value;
        const isEditMode = <?php echo $edit_mode ? 'true' : 'false'; ?>;

        if (!isEditMode) {
            // New parent - password is required
            if (!password) {
                showError('password', 'Password is required');
                isValid = false;
            } else if (password.length < 8) {
                showError('password', 'Password must be at least 8 characters long');
                isValid = false;
            }
            
            if (password !== confirmPassword) {
                showError('confirm_password', 'Passwords do not match');
                isValid = false;
            }
        } else {
            // Edit mode - password is optional but if provided, must be valid
            if (password || confirmPassword) {
                if (password.length < 8) {
                    showError('password', 'Password must be at least 8 characters long');
                    isValid = false;
                }
                
                if (password !== confirmPassword) {
                    showError('confirm_password', 'Passwords do not match');
                    isValid = false;
                }
            }
        }

        return isValid;
    }

    // Handle form submission
    document.getElementById('parentForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        if (!validateForm()) {
            return;
        }
        
        // Show loading state
        const submitBtn = document.getElementById('submitBtn');
        const submitText = document.getElementById('submitText');
        const submitSpinner = document.getElementById('submitSpinner');
        
        submitBtn.disabled = true;
        submitText.textContent = 'Processing...';
        submitSpinner.classList.remove('hidden');
        
        // Create FormData object
        const formData = new FormData(this);
        
        // AJAX request
        fetch('ajax_parents.php', {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                showNotification(data.message, 'success');
                
                if (data.redirect) {
                    // Redirect after successful submission
                    setTimeout(() => {
                        window.location.href = data.redirect;
                    }, 1500);
                } else {
                    // Reset form for new entries
                    if (!<?php echo $edit_mode ? 'true' : 'false'; ?>) {
                        document.getElementById('parentForm').reset();
                        document.getElementById('previewImg').style.display = 'none';
                        document.querySelector('.photo-placeholder').style.display = 'block';
                        clearErrors();
                    }
                }
            } else {
                showNotification(data.message, 'error');
                
                // Show field-specific errors
                if (data.errors) {
                    Object.keys(data.errors).forEach(field => {
                        showError(field, data.errors[field]);
                    });
                }
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('An error occurred while processing your request. Please try again.', 'error');
        })
        .finally(() => {
            // Reset loading state
            submitBtn.disabled = false;
            submitText.textContent = '<?php echo $edit_mode ? 'Update Parent' : 'Add Parent'; ?>';
            submitSpinner.classList.add('hidden');
        });
    });

    // Real-time validation for email
    document.getElementById('email').addEventListener('blur', function() {
        const email = this.value.trim();
        if (email) {
            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailPattern.test(email)) {
                showError('email', 'Invalid email format');
            } else {
                clearErrors();
            }
        }
    });

    // Real-time validation for contact
    document.getElementById('contact').addEventListener('blur', function() {
        const contact = this.value.trim();
        if (contact) {
            const contactPattern = /^[0-9]{10,15}$/;
            if (!contactPattern.test(contact)) {
                showError('contact', 'Contact number must be 10-15 digits');
            } else {
                clearErrors();
            }
        }
    });

    // Remove error highlighting when user starts typing
    const inputs = document.querySelectorAll('.form-input');
    inputs.forEach(input => {
        input.addEventListener('input', function() {
            this.classList.remove('error');
            const errorElement = document.getElementById(this.id + '_error');
            if (errorElement) {
                errorElement.style.display = 'none';
            }
        });
    });
    </script>
</body>
</html>

<?php 
include 'include/footer.php';
mysqli_close($conn);
?>