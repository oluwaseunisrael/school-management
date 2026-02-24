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

// Get teacher ID from URL
$teacher_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch teacher data
$teacher = null;
if ($teacher_id > 0) {
    $sql = "SELECT * FROM users WHERE id = '$teacher_id' AND role = 'teacher'";
    $result = mysqli_query($conn, $sql);

    if ($result && mysqli_num_rows($result) > 0) {
        $teacher = mysqli_fetch_assoc($result);
    } else {
        $teacher_id = 0;
    }
} else {
    $teacher_id = 0;
}
ob_end_flush();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Teacher - School Management System</title>
    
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
        .section-icon.education { background: rgba(139, 92, 246, 0.1); color: #8b5cf6; }
        .section-icon.professional { background: rgba(245, 158, 11, 0.1); color: #f59e0b; }
        .section-icon.medical { background: rgba(239, 68, 68, 0.1); color: #ef4444; }
        .section-icon.account { background: rgba(99, 102, 241, 0.1); color: #6366f1; }
        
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
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            border-left: 4px solid #10b981;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .error-card {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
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
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
        }
        
        .action-btn.secondary:hover {
            box-shadow: 0 4px 6px rgba(75, 85, 99, 0.3);
        }
        
        .action-btn.warning {
           background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
        }
        
        .action-btn.warning:hover {
            box-shadow: 0 4px 6px rgba(217, 119, 6, 0.3);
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
        
        .teacher-badge {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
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
        
        .status-select {
            padding: 0.75rem 1rem;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 0.875rem;
            background: #f9fafb;
            width: 100%;
        }
        
        .status-select:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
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
                        <h1 class="text-2xl md:text-3xl font-bold ">
                            Edit Teacher Profile
                           
                        </h1>
                        <p class="text-gray-600 mt-1">Update teacher information and details</p>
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

            <!-- Error Message for Invalid Teacher ID -->
            <?php if ($teacher_id === 0): ?>
                <div class="error-card animate-fade-in">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-circle text-red-500 text-xl mr-3"></i>
                        <div>
                            <p class="font-bold text-red-800">Teacher Not Found</p>
                            <p class="text-red-700">Cannot edit teacher. Invalid teacher ID provided.</p>
                        </div>
                    </div>
                </div>
                <div class="mt-4">
                    <a href="teachers.php" class="action-btn secondary inline-flex items-center">
                        <i class="fas fa-arrow-left mr-2"></i> Back to Teachers List
                    </a>
                </div>
            <?php else: ?>
                <!-- Teacher Form -->
                <form id="teacherForm" method="POST" enctype="multipart/form-data" class="space-y-6">
                    <!-- Hidden fields -->
                    <input type="hidden" name="action" value="update_teacher">
                    <input type="hidden" name="teacher_id" value="<?php echo $teacher_id; ?>">

                    <!-- Photo Upload -->
                    <div class="form-section account animate-fade-in">
                        <div class="section-header">
                            <div class="section-icon account">
                                <i class="fas fa-camera"></i>
                            </div>
                            <div>
                                <h3 class="text-lg font-semibold text-gray-800">Profile Photo</h3>
                                <p class="text-sm text-gray-600">Update teacher's profile picture</p>
                            </div>
                        </div>
                        <div class="photo-upload">
                            <div class="photo-preview">
                                <?php 
                                $photo_path = '';
                                $has_photo = false;
                                if (!empty($teacher['photo'])) {
                                    $possible_paths = [
                                        '../uploads/' . $teacher['photo'],
                                        '../uploads/teachers/' . $teacher['photo']
                                    ];
                                    
                                    foreach ($possible_paths as $path) {
                                        if (file_exists($path)) {
                                            $photo_path = $path;
                                            $has_photo = true;
                                            break;
                                        }
                                    }
                                }
                                ?>
                                
                                <?php if ($has_photo): ?>
                                    <img id="previewImg" src="<?php echo $photo_path; ?>" alt="Teacher Photo">
                                    <div class="photo-placeholder" style="display: none;">
                                        <i class="fas fa-user"></i>
                                        <p class="text-sm">No photo</p>
                                    </div>
                                <?php else: ?>
                                    <img id="previewImg" src="" alt="Teacher Photo" style="display: none;">
                                    <div class="photo-placeholder">
                                        <i class="fas fa-user"></i>
                                        <p class="text-sm">No photo</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="upload-btn" onclick="document.getElementById('photo').click()">
                                <i class="fas fa-camera"></i>
                            </div>
                            <input type="file" id="photo" name="photo" accept="image/*" class="hidden" onchange="previewImage()">
                            <input type="hidden" name="current_photo" value="<?php echo safe_html($teacher['photo'] ?? ''); ?>">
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
                                <p class="text-sm text-gray-600">Update login credentials</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="username" class="form-label required">Username</label>
                                <input type="text" id="username" name="username" value="<?php echo safe_html($teacher['username']); ?>" class="form-input" required>
                            </div>
                            <div>
                                <label for="password" class="form-label">New Password</label>
                                <input type="password" id="password" name="password" class="form-input" placeholder="Leave blank to keep current" onkeyup="validatePassword()">
                            </div>
                            <div>
                                <label for="confirm_password" class="form-label">Confirm New Password</label>
                                <input type="password" id="confirm_password" name="confirm_password" class="form-input" placeholder="Confirm new password" onkeyup="validatePassword()">
                                <div class="error-message" id="passwordError">Passwords do not match</div>
                            </div>
                            <div>
                                <label for="status" class="form-label required">Account Status</label>
                                <select id="status" name="status" class="status-select" required>
                                    <option value="active" <?php echo ($teacher['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                                    <option value="inactive" <?php echo ($teacher['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                                    <option value="suspended" <?php echo ($teacher['status'] == 'suspended') ? 'selected' : ''; ?>>Suspended</option>
                                </select>
                            </div>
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
                                <p class="text-sm text-gray-600">Update personal details</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="full_name" class="form-label required">Full Name</label>
                                <input type="text" id="full_name" name="full_name" value="<?php echo safe_html($teacher['full_name']); ?>" class="form-input" required>
                            </div>
                            <div>
                                <label for="dob" class="form-label required">Date of Birth</label>
                                <input type="date" id="dob" name="dob" value="<?php echo safe_html($teacher['dob']); ?>" class="form-input" required>
                            </div>
                            <div>
                                <label for="gender" class="form-label required">Gender</label>
                                <select id="gender" name="gender" class="form-input" required>
                                    <option value="">Select Gender</option>
                                    <option value="male" <?php echo ($teacher['gender'] == 'male') ? 'selected' : ''; ?>>Male</option>
                                    <option value="female" <?php echo ($teacher['gender'] == 'female') ? 'selected' : ''; ?>>Female</option>
                                    <option value="other" <?php echo ($teacher['gender'] == 'other') ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>
                            <div>
                                <label for="nationality" class="form-label">Nationality</label>
                                <input type="text" id="nationality" name="nationality" value="<?php echo safe_html($teacher['nationality']); ?>" class="form-input">
                            </div>
                            <div>
                                <label for="id_number" class="form-label">Government ID Number</label>
                                <input type="text" id="id_number" name="id_number" value="<?php echo safe_html($teacher['id_number']); ?>" class="form-input">
                            </div>
                            <div>
                                <label for="blood_group" class="form-label">Blood Group</label>
                                <select id="blood_group" name="blood_group" class="form-input">
                                    <option value="">Select Blood Group</option>
                                    <option value="A+" <?php echo ($teacher['blood_group'] == 'A+') ? 'selected' : ''; ?>>A+</option>
                                    <option value="A-" <?php echo ($teacher['blood_group'] == 'A-') ? 'selected' : ''; ?>>A-</option>
                                    <option value="B+" <?php echo ($teacher['blood_group'] == 'B+') ? 'selected' : ''; ?>>B+</option>
                                    <option value="B-" <?php echo ($teacher['blood_group'] == 'B-') ? 'selected' : ''; ?>>B-</option>
                                    <option value="AB+" <?php echo ($teacher['blood_group'] == 'AB+') ? 'selected' : ''; ?>>AB+</option>
                                    <option value="AB-" <?php echo ($teacher['blood_group'] == 'AB-') ? 'selected' : ''; ?>>AB-</option>
                                    <option value="O+" <?php echo ($teacher['blood_group'] == 'O+') ? 'selected' : ''; ?>>O+</option>
                                    <option value="O-" <?php echo ($teacher['blood_group'] == 'O-') ? 'selected' : ''; ?>>O-</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Contact Information -->
                    <div class="form-section contact animate-fade-in">
                        <div class="section-header">
                            <div class="section-icon contact">
                                <i class="fas fa-address-book"></i>
                            </div>
                            <div>
                                <h3 class="text-lg font-semibold text-gray-800">Contact Information</h3>
                                <p class="text-sm text-gray-600">Update contact details</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="md:col-span-2">
                                <label for="address" class="form-label required">Residential Address</label>
                                <textarea id="address" name="address" rows="2" class="form-input" required><?php echo safe_html($teacher['address']); ?></textarea>
                            </div>
                            <div>
                                <label for="phone" class="form-label required">Phone Number</label>
                                <input type="tel" id="phone" name="phone" value="<?php echo safe_html($teacher['phone']); ?>" class="form-input" required>
                            </div>
                            <div>
                                <label for="email" class="form-label required">Email Address</label>
                                <input type="email" id="email" name="email" value="<?php echo safe_html($teacher['email']); ?>" class="form-input" required>
                            </div>
                            <div>
                                <label for="emergency_contact" class="form-label">Emergency Contact Person</label>
                                <input type="text" id="emergency_contact" name="emergency_contact" value="<?php echo safe_html($teacher['emergency_contact']); ?>" class="form-input">
                            </div>
                            <div>
                                <label for="emergency_phone" class="form-label">Emergency Contact Phone</label>
                                <input type="tel" id="emergency_phone" name="emergency_phone" value="<?php echo safe_html($teacher['emergency_phone']); ?>" class="form-input">
                            </div>
                        </div>
                    </div>

                    <!-- Educational Background -->
                    <div class="form-section education animate-fade-in">
                        <div class="section-header">
                            <div class="section-icon education">
                                <i class="fas fa-graduation-cap"></i>
                            </div>
                            <div>
                                <h3 class="text-lg font-semibold text-gray-800">Educational Background</h3>
                                <p class="text-sm text-gray-600">Update academic qualifications</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="highest_degree" class="form-label required">Highest Degree</label>
                                <input type="text" id="highest_degree" name="highest_degree" value="<?php echo safe_html($teacher['highest_degree']); ?>" class="form-input" required>
                            </div>
                            <div>
                                <label for="university" class="form-label required">University/Institution</label>
                                <input type="text" id="university" name="university" value="<?php echo safe_html($teacher['university']); ?>" class="form-input" required>
                            </div>
                            <div>
                                <label for="graduation_year" class="form-label required">Year of Graduation</label>
                                <input type="number" id="graduation_year" name="graduation_year" min="1950" max="<?php echo date('Y'); ?>" value="<?php echo safe_html($teacher['graduation_year']); ?>" class="form-input" required>
                            </div>
                            <div>
                                <label for="specialization" class="form-label">Specialization</label>
                                <input type="text" id="specialization" name="specialization" value="<?php echo safe_html($teacher['specialization']); ?>" class="form-input">
                            </div>
                            <div class="md:col-span-2">
                                <label for="certifications" class="form-label">Certifications</label>
                                <textarea id="certifications" name="certifications" rows="2" class="form-input" placeholder="List any additional certifications..."><?php echo safe_html($teacher['certifications']); ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Professional Information -->
                    <div class="form-section professional animate-fade-in">
                        <div class="section-header">
                            <div class="section-icon professional">
                                <i class="fas fa-briefcase"></i>
                            </div>
                            <div>
                                <h3 class="text-lg font-semibold text-gray-800">Professional Information</h3>
                                <p class="text-sm text-gray-600">Update professional details</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="hire_date" class="form-label required">Hire Date</label>
                                <input type="date" id="hire_date" name="hire_date" value="<?php echo safe_html($teacher['hire_date']); ?>" class="form-input" required>
                            </div>
                            <div>
                                <label for="experience" class="form-label required">Years of Experience</label>
                                <input type="number" id="experience" name="experience" min="0" value="<?php echo safe_html($teacher['experience']); ?>" class="form-input" required>
                            </div>
                            <div>
                                <label for="previous_school" class="form-label">Previous School</label>
                                <input type="text" id="previous_school" name="previous_school" value="<?php echo safe_html($teacher['previous_school']); ?>" class="form-input">
                            </div>
                            <div>
                                <label for="salary" class="form-label required">Salary</label>
                                <input type="number" id="salary" name="salary" min="0" step="0.01" value="<?php echo safe_html($teacher['salary']); ?>" class="form-input" required>
                            </div>
                            <div>
                                <label for="subjects" class="form-label">Subjects</label>
                                <input type="text" id="subjects" name="subjects" value="<?php echo safe_html($teacher['subjects']); ?>" class="form-input" placeholder="e.g., Mathematics, Physics">
                            </div>
                            <div>
                                <label for="grades" class="form-label">Grades/Classes</label>
                                <input type="text" id="grades" name="grades" value="<?php echo safe_html($teacher['grades']); ?>" class="form-input" placeholder="e.g., Grade 10, Grade 11">
                            </div>
                            <div class="md:col-span-2">
                                <label for="skills" class="form-label">Skills</label>
                                <input type="text" id="skills" name="skills" value="<?php echo safe_html($teacher['skills']); ?>" class="form-input" placeholder="e.g., Classroom Management, Curriculum Development">
                            </div>
                            <div class="md:col-span-2">
                                <label for="languages" class="form-label">Languages Spoken</label>
                                <input type="text" id="languages" name="languages" value="<?php echo safe_html($teacher['languages']); ?>" class="form-input" placeholder="e.g., English, French, Spanish">
                            </div>
                            <div class="md:col-span-2">
                                <label for="references_info" class="form-label">References</label>
                                <textarea id="references_info" name="references_info" rows="3" class="form-input" placeholder="Add professional references..."><?php echo safe_html($teacher['references_info']); ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Financial Information -->
                    <div class="form-section professional animate-fade-in">
                        <div class="section-header">
                            <div class="section-icon professional">
                                <i class="fas fa-money-bill-wave"></i>
                            </div>
                            <div>
                                <h3 class="text-lg font-semibold text-gray-800">Financial Information</h3>
                                <p class="text-sm text-gray-600">Bank account details</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="bank_account" class="form-label">Bank Account Number</label>
                                <input type="text" id="bank_account" name="bank_account" value="<?php echo safe_html($teacher['bank_account']); ?>" class="form-input">
                            </div>
                            <div>
                                <label for="bank_name" class="form-label">Bank Name</label>
                                <input type="text" id="bank_name" name="bank_name" value="<?php echo safe_html($teacher['bank_name']); ?>" class="form-input">
                            </div>
                        </div>
                    </div>

                    <!-- Medical Information -->
                    <div class="form-section medical animate-fade-in">
                        <div class="section-header">
                            <div class="section-icon medical">
                                <i class="fas fa-heartbeat"></i>
                            </div>
                            <div>
                                <h3 class="text-lg font-semibold text-gray-800">Medical Information</h3>
                                <p class="text-sm text-gray-600">Health-related information (confidential)</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="medical_conditions" class="form-label">Medical Conditions</label>
                                <input type="text" id="medical_conditions" name="medical_conditions" value="<?php echo safe_html($teacher['medical_conditions']); ?>" class="form-input" placeholder="e.g., Asthma, Diabetes">
                            </div>
                            <div>
                                <label for="allergies" class="form-label">Allergies</label>
                                <input type="text" id="allergies" name="allergies" value="<?php echo safe_html($teacher['allergies']); ?>" class="form-input" placeholder="e.g., Peanuts, Dust">
                            </div>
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
                                <a href="teachers.php" class="action-btn secondary flex items-center">
                                    <i class="fas fa-times mr-2"></i> Cancel
                                </a>
                                <button type="submit" id="submitBtn" class="action-btn primary flex items-center">
                                    <i class="fas fa-save mr-2"></i> Update Teacher
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            <?php endif; ?>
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
    function showMessage(message, type = 'success') {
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

    // Photo preview functionality
    function previewImage() {
        const file = document.getElementById('photo').files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const previewImg = document.getElementById('previewImg');
                previewImg.src = e.target.result;
                previewImg.style.display = 'block';
                const placeholder = document.querySelector('.photo-placeholder');
                if (placeholder) {
                    placeholder.style.display = 'none';
                }
            }
            reader.readAsDataURL(file);
        }
    }

    // Password validation
    function validatePassword() {
        const password = document.getElementById('password').value;
        const confirmPassword = document.getElementById('confirm_password').value;
        const errorElement = document.getElementById('passwordError');
        
        if (confirmPassword !== '' && password !== confirmPassword) {
            errorElement.style.display = 'block';
            document.getElementById('confirm_password').classList.add('error');
        } else {
            errorElement.style.display = 'none';
            document.getElementById('confirm_password').classList.remove('error');
        }
    }

    // AJAX form submission
    document.getElementById('teacherForm')?.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const password = document.getElementById('password')?.value || '';
        const confirmPassword = document.getElementById('confirm_password')?.value || '';
        
        if (password && password !== confirmPassword) {
            showMessage('Passwords do not match. Please correct and try again.', 'error');
            return false;
        }
        
        const submitBtn = document.getElementById('submitBtn');
        const originalText = submitBtn.innerHTML;
        
        // Show loading state
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Updating...';
        submitBtn.disabled = true;
        
        // Create FormData from the form
        const formData = new FormData(this);
        
        // AJAX request to update teacher
        fetch('ajax_teachers.php', {
            method: 'POST',
            body: formData
        })
        .then(response => {
            // Check if response is JSON
            const contentType = response.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                return response.text().then(text => {
                    throw new Error('Server returned non-JSON response: ' + text.substring(0, 100));
                });
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                showMessage(data.message, 'success');
                // Clear password fields on success
                document.getElementById('password').value = '';
                document.getElementById('confirm_password').value = '';
                document.getElementById('passwordError').style.display = 'none';
                document.getElementById('confirm_password').classList.remove('error');
                
                // Redirect after 2 seconds if redirect URL is provided
                if (data.redirect) {
                    setTimeout(() => {
                        window.location.href = data.redirect;
                    }, 2000);
                }
            } else {
                showMessage(data.message, 'error');
            }
        })
        .catch(error => {
            showMessage('Network error occurred: ' + error.message, 'error');
            console.error('Error:', error);
        })
        .finally(() => {
            // Restore button state
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        });
    });

    // Add event listeners for password validation
    document.getElementById('password')?.addEventListener('keyup', validatePassword);
    document.getElementById('confirm_password')?.addEventListener('keyup', validatePassword);
    
    // Show current photo on load
    window.addEventListener('load', function() {
        const previewImg = document.getElementById('previewImg');
        if (previewImg.src && previewImg.src !== window.location.href) {
            previewImg.style.display = 'block';
            const placeholder = document.querySelector('.photo-placeholder');
            if (placeholder) {
                placeholder.style.display = 'none';
            }
        }
    });
    </script>
</body>
</html>

<?php 
include 'include/footer.php';
mysqli_close($conn);
?>