<?php
ob_start();
include 'include/header.php';
include '../config/conn.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Check if teacher ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: teachers.php');
    exit();
}

$teacher_id = mysqli_real_escape_string($conn, $_GET['id']);

// ✅ Fetch teacher data from users table (role = teacher)
// FIXED: Changed 'image' to 'photo' to match your database field
$sql = "SELECT `id`, `teacher_id`, `full_name`, `dob`, `gender`, `nationality`, `id_number`, `photo`, 
               `address`, `phone`, `email`, `emergency_contact`, `emergency_phone`, `highest_degree`, 
               `university`, `graduation_year`, `specialization`, `certifications`, `subjects`, `grades`, 
               `experience`, `previous_school`, `salary_expectation`, `skills`, `languages`, `references_info`, 
               `hire_date`, `registration_date`, `created_at`, `status`, `salary`, `bank_account`, `bank_name`, 
               `medical_conditions`, `allergies`, `blood_group`, `created_by`
        FROM `users` 
        WHERE id = '$teacher_id' AND role = 'teacher'";

$result = mysqli_query($conn, $sql);

if (mysqli_num_rows($result) == 0) {
    echo "<div class='container mx-auto px-4 py-6'>
            <div class='bg-white p-6 rounded-lg shadow-md'>
                <div class='bg-red-100 border-l-4 border-red-500 text-red-700 p-4 rounded-lg mb-4'>
                    <div class='flex items-center'>
                        <i class='fas fa-exclamation-circle mr-3 text-xl'></i>
                        <div>
                            <p class='font-bold'>Teacher not found</p>
                            <p class='text-sm'>The requested teacher record does not exist or has been removed.</p>
                        </div>
                    </div>
                </div>
                <a href='teachers.php' class='inline-flex items-center text-blue-600 hover:text-blue-800'>
                    <i class='fas fa-arrow-left mr-2'></i> Back to Teachers List
                </a>
            </div>
          </div>";
    include 'include/footer.php';
    exit();
}

$teacher = mysqli_fetch_assoc($result);

// ✅ Helper function to safely escape and display values
function safe_html($value) {
    if ($value === null || $value === '') {
        return 'Not provided';
    }
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// ✅ Helper function to safely format dates
function safe_date($date, $format = 'F j, Y') {
    if (empty($date) || $date === '0000-00-00' || $date === '0000-00-00 00:00:00') {
        return 'Not provided';
    }
    $timestamp = strtotime($date);
    if ($timestamp === false) {
        return 'Invalid date';
    }
    return date($format, $timestamp);
}

// ✅ Fix all date fields
$dob_display = safe_date($teacher['dob']);
$hire_date_display = safe_date($teacher['hire_date']);
$registration_date_display = safe_date($teacher['registration_date']);
$created_at_display = safe_date($teacher['created_at'], 'F j, Y \a\t g:i A');

// ✅ Fetch admin name who created this record
$created_by = $teacher['created_by'] ?? null;
$admin_name = "System Admin";

if ($created_by) {
    $admin_sql = "SELECT full_name FROM users WHERE id = '$created_by'";
    $admin_result = mysqli_query($conn, $admin_sql);
    if ($admin_result && mysqli_num_rows($admin_result) > 0) {
        $admin_data = mysqli_fetch_assoc($admin_result);
        $admin_name = safe_html($admin_data['full_name']);
    }
}

// ✅ Safely get graduation year
$graduation_year_display = !empty($teacher['graduation_year']) ? safe_html($teacher['graduation_year']) : 'Not provided';

// ✅ Calculate quick stats safely
$subjects_count = !empty($teacher['subjects']) ? count(array_filter(explode(',', $teacher['subjects']))) : 0;
$grades_count = !empty($teacher['grades']) ? count(array_filter(explode(',', $teacher['grades']))) : 0;
$languages_count = !empty($teacher['languages']) ? count(array_filter(explode(',', $teacher['languages']))) : 1;
$experience_years = !empty($teacher['experience']) ? safe_html($teacher['experience']) : '0';

// ✅ Check if photo exists and set correct path
$photo_path = '';
$has_photo = false;
if (!empty($teacher['photo'])) {
    // Check both possible paths
    $possible_paths = [
        '../uploads/' . $teacher['photo'],
        '../uploads/teachers/' . $teacher['photo'],
        $teacher['photo'] // In case it's already a full path
    ];
    
    foreach ($possible_paths as $path) {
        if (file_exists($path)) {
            $photo_path = $path;
            $has_photo = true;
            break;
        }
    }
    
    // If file doesn't exist in any path, show default avatar
    if (!$has_photo) {
        $photo_path = '';
    }
}
ob_end_flush();
?>

<!DOCTYPE html>
<html lang="en">
<head>

    <title><?php echo safe_html($teacher['full_name']); ?> - Teacher Profile</title>
    
    <style>
        .dashboard-card {
            background: white;
            border-radius: 12px;
           
            padding: 1.5rem;
            transition: all 0.3s ease;
        }
        
     
        
        .profile-header {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            border-radius: 12px;
            color: white;
            position: relative;
            overflow: hidden;
        }
        
        .profile-header::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            left: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%23ffffff" fill-opacity="0.1" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,112C672,96,768,96,864,112C960,128,1056,160,1152,160C1248,160,1344,128,1392,112L1440,96L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>');
            background-position: bottom;
            background-repeat: no-repeat;
            background-size: cover;
        }
        
        .info-card {
            background: white;
            border-radius: 12px;
           
            padding: 1.5rem;
            
        }

        
        .info-label {
           
            font-size: 0.875rem;
            font-weight: 500;
        }
        
        .info-value {
            color: #111827;
            font-weight: 500;
        }
        
        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .badge-active { background: #dcfce7; color: #166534; }
        .badge-inactive { background: #fef3c7; color: #92400e; }
        .badge-banned { background: #fee2e2; color: #991b1b; }
        
        .tag {
            display: inline-block;
            padding: 4px 12px;
            background: #e0f2fe;
            color: #0369a1;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
            margin: 2px;
        }
        
        .action-btn {
            transition: all 0.3s ease;
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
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
        
        .action-btn.warning {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        }
        
        .action-btn.warning:hover {
            box-shadow: 0 4px 6px rgba(217, 119, 6, 0.3);
        }
        
        .gradient-text {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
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
        
        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .animate-fade-in {
            animation: fadeIn 0.5s ease-out forwards;
        }
        
        .teacher-photo {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid white;
        }
        
        .teacher-photo-large {
            width: 128px;
            height: 128px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid white;
           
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
                        <h1 class="text-2xl md:text-3xl font-bold ">Teacher Profile</h1>
                        <p class="text-gray-600 mt-1">View complete teacher information and details</p>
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

            <!-- Profile Header -->
            <div class="profile-header p-6 mb-8 animate-fade-in">
                <div class="flex flex-col md:flex-row items-center md:items-start gap-6 relative z-10">
                    <!-- Profile Image -->
                    <div class="flex-shrink-0">
                        <?php if ($has_photo && !empty($photo_path)): ?>
                            <img src="<?php echo $photo_path; ?>" 
                                 alt="<?php echo safe_html($teacher['full_name']); ?>" 
                                 class="teacher-photo-large">
                        <?php else: ?>
                            <div class="w-32 h-32 rounded-full bg-gradient-to-br from-blue-400 to-purple-500 flex items-center justify-center border-4 border-white shadow-xl">
                                <span class="text-white text-4xl font-bold">
                                    <?php echo strtoupper(substr(safe_html($teacher['full_name']), 0, 1)); ?>
                                </span>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Profile Info -->
                    <div class="flex-1 text-center md:text-left">
                        <h1 class="text-3xl font-bold text-white mb-2"><?php echo safe_html($teacher['full_name']); ?></h1>
                        <div class="flex flex-wrap items-center justify-center md:justify-start gap-3 mb-4">
                            <div class="flex items-center bg-white/20 backdrop-blur-sm px-3 py-1 rounded-full">
                                <i class="fas fa-id-card mr-2"></i>
                                <span class="font-medium">ID: <?php echo safe_html($teacher['teacher_id']); ?></span>
                            </div>
                            
                            <?php if ($teacher['status'] == 'active'): ?>
                                <span class="badge badge-active flex items-center gap-1">
                                    <i class="fas fa-circle text-xs"></i>
                                    Active Teacher
                                </span>
                            <?php elseif ($teacher['status'] == 'inactive'): ?>
                                <span class="badge badge-inactive flex items-center gap-1">
                                    <i class="fas fa-circle text-xs"></i>
                                    Inactive
                                </span>
                            <?php else: ?>
                                <span class="badge badge-banned flex items-center gap-1">
                                    <i class="fas fa-ban text-xs"></i>
                                    <?php echo ucfirst($teacher['status']); ?>
                                </span>
                            <?php endif; ?>
                            
                            <?php if (!empty($teacher['subjects'])): ?>
                                <div class="flex items-center bg-white/20 backdrop-blur-sm px-3 py-1 rounded-full">
                                    <i class="fas fa-book mr-2"></i>
                                    <span><?php echo safe_html($teacher['subjects']); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Quick Stats -->
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-6">
                            <div class="text-center">
                                <div class="text-2xl font-bold text-white"><?php echo $experience_years; ?>+</div>
                                <div class="text-sm text-blue-100">Years Exp</div>
                            </div>
                            <div class="text-center">
                                <div class="text-2xl font-bold text-white"><?php echo $subjects_count; ?></div>
                                <div class="text-sm text-blue-100">Subjects</div>
                            </div>
                            <div class="text-center">
                                <div class="text-2xl font-bold text-white"><?php echo $grades_count; ?></div>
                                <div class="text-sm text-blue-100">Grades</div>
                            </div>
                            <div class="text-center">
                                <div class="text-2xl font-bold text-white"><?php echo $languages_count; ?></div>
                                <div class="text-sm text-blue-100">Languages</div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Action Buttons -->
                    <div class="flex flex-col gap-3">
                        <a href="edit_teacher.php?id=<?php echo $teacher_id; ?>" 
                           class="action-btn warning flex items-center justify-center whitespace-nowrap">
                            <i class="fas fa-edit mr-2"></i> Edit Profile
                        </a>
                        <a href="teachers.php" 
                           class="action-btn secondary flex items-center justify-center whitespace-nowrap">
                            <i class="fas fa-arrow-left mr-2"></i> Back to List
                        </a>
                    </div>
                </div>
            </div>

            <!-- Main Content Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Left Column -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Personal Information -->
                    <div class="info-card personal animate-fade-in" style="animation-delay: 0.1s">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                                <div class="stat-icon" style="background: rgba(59, 130, 246, 0.1); color: #3b82f6;">
                                    <i class="fas fa-user"></i>
                                </div>
                                Personal Information
                            </h3>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <p class="info-label">Date of Birth</p>
                                <p class="info-value"><?php echo $dob_display; ?></p>
                            </div>
                            <div>
                                <p class="info-label">Gender</p>
                                <p class="info-value"><?php echo !empty($teacher['gender']) ? ucfirst($teacher['gender']) : 'Not provided'; ?></p>
                            </div>
                            <div>
                                <p class="info-label">Nationality</p>
                                <p class="info-value"><?php echo safe_html($teacher['nationality']); ?></p>
                            </div>
                            <div>
                                <p class="info-label">ID Number</p>
                                <p class="info-value"><?php echo safe_html($teacher['id_number']); ?></p>
                            </div>
                            <div>
                                <p class="info-label">Blood Group</p>
                                <p class="info-value"><?php echo safe_html($teacher['blood_group']); ?></p>
                            </div>
                            <div>
                                <p class="info-label">Medical Conditions</p>
                                <p class="info-value"><?php echo safe_html($teacher['medical_conditions']); ?></p>
                            </div>
                            <div>
                                <p class="info-label">Allergies</p>
                                <p class="info-value"><?php echo safe_html($teacher['allergies']); ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- Contact Information -->
                    <div class="info-card contact animate-fade-in" style="animation-delay: 0.2s">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                                <div class="stat-icon" style="background: rgba(16, 185, 129, 0.1); color: #10b981;">
                                    <i class="fas fa-address-book"></i>
                                </div>
                                Contact Information
                            </h3>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <p class="info-label">Address</p>
                                <p class="info-value"><?php echo safe_html($teacher['address']); ?></p>
                            </div>
                            <div>
                                <p class="info-label">Phone</p>
                                <p class="info-value">
                                    <?php if (!empty($teacher['phone'])): ?>
                                        <a href="tel:<?php echo safe_html($teacher['phone']); ?>" class="text-blue-600 hover:text-blue-800 flex items-center gap-1">
                                            <i class="fas fa-phone"></i>
                                            <?php echo safe_html($teacher['phone']); ?>
                                        </a>
                                    <?php else: ?>
                                        Not provided
                                    <?php endif; ?>
                                </p>
                            </div>
                            <div>
                                <p class="info-label">Email</p>
                                <p class="info-value">
                                    <?php if (!empty($teacher['email'])): ?>
                                        <a href="mailto:<?php echo safe_html($teacher['email']); ?>" class="text-blue-600 hover:text-blue-800 flex items-center gap-1">
                                            <i class="fas fa-envelope"></i>
                                            <?php echo safe_html($teacher['email']); ?>
                                        </a>
                                    <?php else: ?>
                                        Not provided
                                    <?php endif; ?>
                                </p>
                            </div>
                            <div>
                                <p class="info-label">Emergency Contact</p>
                                <p class="info-value">
                                    <?php if (!empty($teacher['emergency_contact'])): ?>
                                        <div class="flex items-center gap-2">
                                            <i class="fas fa-phone-alt text-gray-400"></i>
                                            <div>
                                                <div><?php echo safe_html($teacher['emergency_contact']); ?></div>
                                                <?php if (!empty($teacher['emergency_phone'])): ?>
                                                    <div class="text-sm text-gray-600"><?php echo safe_html($teacher['emergency_phone']); ?></div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        Not provided
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Professional Information -->
                    <div class="info-card professional animate-fade-in" style="animation-delay: 0.3s">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                                <div class="stat-icon" style="background: rgba(245, 158, 11, 0.1); color: #f59e0b;">
                                    <i class="fas fa-briefcase"></i>
                                </div>
                                Professional Information
                            </h3>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <p class="info-label">Subjects</p>
                                <div class="info-value">
                                    <?php if (!empty($teacher['subjects'])): ?>
                                        <div class="flex flex-wrap gap-1">
                                            <?php 
                                            $subjects = explode(',', $teacher['subjects']);
                                            foreach ($subjects as $subject): 
                                                $subject = trim($subject);
                                                if (!empty($subject)): ?>
                                                    <span class="tag"><?php echo safe_html($subject); ?></span>
                                                <?php endif;
                                            endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        Not specified
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div>
                                <p class="info-label">Grades</p>
                                <div class="info-value">
                                    <?php if (!empty($teacher['grades'])): ?>
                                        <div class="flex flex-wrap gap-1">
                                            <?php 
                                            $grades = explode(',', $teacher['grades']);
                                            foreach ($grades as $grade): 
                                                $grade = trim($grade);
                                                if (!empty($grade)): ?>
                                                    <span class="tag" style="background: #f0f9ff; color: #0c4a6e;"><?php echo safe_html($grade); ?></span>
                                                <?php endif;
                                            endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        Not specified
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div>
                                <p class="info-label">Experience</p>
                                <p class="info-value"><?php echo $experience_years; ?> years</p>
                            </div>
                            <div>
                                <p class="info-label">Previous School</p>
                                <p class="info-value"><?php echo safe_html($teacher['previous_school']); ?></p>
                            </div>
                            <div>
                                <p class="info-label">Salary</p>
                                <p class="info-value">
                                    <?php if (!empty($teacher['salary']) && is_numeric($teacher['salary'])): ?>
                                        ₦<?php echo number_format($teacher['salary'], 2); ?>
                                    <?php elseif (!empty($teacher['salary_expectation']) && is_numeric($teacher['salary_expectation'])): ?>
                                        Expectation: ₦<?php echo number_format($teacher['salary_expectation'], 2); ?>
                                    <?php else: ?>
                                        Not provided
                                    <?php endif; ?>
                                </p>
                            </div>
                            <div>
                                <p class="info-label">Hire Date</p>
                                <p class="info-value"><?php echo $hire_date_display; ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- Additional Information -->
                    <div class="info-card additional animate-fade-in" style="animation-delay: 0.4s">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                                <div class="stat-icon" style="background: rgba(239, 68, 68, 0.1); color: #ef4444;">
                                    <i class="fas fa-info-circle"></i>
                                </div>
                                Additional Information
                            </h3>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <p class="info-label">Skills</p>
                                <div class="info-value">
                                    <?php if (!empty($teacher['skills'])): ?>
                                        <div class="flex flex-wrap gap-1">
                                            <?php 
                                            $skills = explode(',', $teacher['skills']);
                                            foreach ($skills as $skill): 
                                                $skill = trim($skill);
                                                if (!empty($skill)): ?>
                                                    <span class="tag" style="background: #f3e8ff; color: #6b21a8;"><?php echo safe_html($skill); ?></span>
                                                <?php endif;
                                            endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        Not provided
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div>
                                <p class="info-label">Languages</p>
                                <div class="info-value">
                                    <?php if (!empty($teacher['languages'])): ?>
                                        <div class="flex flex-wrap gap-1">
                                            <?php 
                                            $languages = explode(',', $teacher['languages']);
                                            foreach ($languages as $language): 
                                                $language = trim($language);
                                                if (!empty($language)): ?>
                                                    <span class="tag" style="background: #fef3c7; color: #92400e;"><?php echo safe_html($language); ?></span>
                                                <?php endif;
                                            endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        Not provided
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div>
                                <p class="info-label">Bank Details</p>
                                <p class="info-value">
                                    <?php if (!empty($teacher['bank_account']) && !empty($teacher['bank_name'])): ?>
                                        <div>
                                            <div><?php echo safe_html($teacher['bank_name']); ?></div>
                                            <div class="text-sm text-gray-600"><?php echo safe_html($teacher['bank_account']); ?></div>
                                        </div>
                                    <?php else: ?>
                                        Not provided
                                    <?php endif; ?>
                                </p>
                            </div>
                            <div>
                                <p class="info-label">References</p>
                                <p class="info-value">
                                    <?php if (!empty($teacher['references_info'])): ?>
                                        <div class="bg-gray-50 p-3 rounded-lg">
                                            <?php echo nl2br(safe_html($teacher['references_info'])); ?>
                                        </div>
                                    <?php else: ?>
                                        Not provided
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column -->
                <div class="space-y-6">
                    <!-- Educational Background -->
                    <div class="info-card education animate-fade-in" style="animation-delay: 0.5s">
                        <h3 class="text-lg font-semibold text-gray-800 flex items-center gap-2 mb-4">
                            <div class="stat-icon" style="background: rgba(139, 92, 246, 0.1); color: #8b5cf6;">
                                <i class="fas fa-graduation-cap"></i>
                            </div>
                            Educational Background
                        </h3>
                        <div class="space-y-4">
                            <div>
                                <p class="info-label">Highest Degree</p>
                                <p class="info-value"><?php echo safe_html($teacher['highest_degree']); ?></p>
                            </div>
                            <div>
                                <p class="info-label">University</p>
                                <p class="info-value"><?php echo safe_html($teacher['university']); ?></p>
                            </div>
                            <div>
                                <p class="info-label">Graduation Year</p>
                                <p class="info-value"><?php echo $graduation_year_display; ?></p>
                            </div>
                            <div>
                                <p class="info-label">Specialization</p>
                                <p class="info-value"><?php echo safe_html($teacher['specialization']); ?></p>
                            </div>
                            <div>
                                <p class="info-label">Certifications</p>
                                <div class="info-value">
                                    <?php if (!empty($teacher['certifications'])): ?>
                                        <div class="bg-purple-50 p-3 rounded-lg">
                                            <?php echo nl2br(safe_html($teacher['certifications'])); ?>
                                        </div>
                                    <?php else: ?>
                                        None provided
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- System Information -->
                    <div class="info-card system animate-fade-in" style="animation-delay: 0.6s">
                        <h3 class="text-lg font-semibold text-gray-800 flex items-center gap-2 mb-4">
                            <div class="stat-icon" style="background: rgba(99, 102, 241, 0.1); color: #6366f1;">
                                <i class="fas fa-database"></i>
                            </div>
                            System Information
                        </h3>
                        <div class="space-y-4">
                            <div>
                                <p class="info-label">Registration Date</p>
                                <p class="info-value"><?php echo $registration_date_display; ?></p>
                            </div>
                            <div>
                                <p class="info-label">Registered By</p>
                                <p class="info-value"><?php echo  $_SESSION['user_name']; ?></p>
                            </div>
                            <div>
                                <p class="info-label">Status</p>
                                <p class="info-value">
                                    <?php if ($teacher['status'] == 'active'): ?>
                                        <span class="badge badge-active flex items-center gap-1">
                                            <i class="fas fa-circle text-xs"></i>
                                            Active
                                        </span>
                                    <?php elseif ($teacher['status'] == 'inactive'): ?>
                                        <span class="badge badge-inactive flex items-center gap-1">
                                            <i class="fas fa-circle text-xs"></i>
                                            Inactive
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-banned flex items-center gap-1">
                                            <i class="fas fa-ban text-xs"></i>
                                            <?php echo ucfirst($teacher['status']); ?>
                                        </span>
                                    <?php endif; ?>
                                </p>
                            </div>
                            <div>
                                <p class="info-label">Last Updated</p>
                                <p class="info-value"><?php echo $created_at_display; ?></p>
                            </div>
                        </div>
                    </div>

               

                    <!-- Contact Card -->
                    <div class="dashboard-card animate-fade-in" style="animation-delay: 0.8s">
                        <h3 class="text-lg font-semibold text-gray-800 flex items-center gap-2 mb-4">
                            <i class="fas fa-paper-plane text-blue-500"></i>
                            Contact Teacher
                        </h3>
                        <div class="space-y-3">
                            <?php if (!empty($teacher['phone'])): ?>
                                <a href="tel:<?php echo safe_html($teacher['phone']); ?>" 
                                   class="flex items-center gap-3 p-3 bg-blue-50 hover:bg-blue-100 rounded-lg transition-colors">
                                    <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-phone text-blue-600"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium text-gray-800">Call Teacher</p>
                                        <p class="text-xs text-gray-600"><?php echo safe_html($teacher['phone']); ?></p>
                                    </div>
                                </a>
                            <?php endif; ?>
                            
                            <?php if (!empty($teacher['email'])): ?>
                                <a href="mailto:<?php echo safe_html($teacher['email']); ?>" 
                                   class="flex items-center gap-3 p-3 bg-green-50 hover:bg-green-100 rounded-lg transition-colors">
                                    <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-envelope text-green-600"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium text-gray-800">Send Email</p>
                                        <p class="text-xs text-gray-600"><?php echo safe_html($teacher['email']); ?></p>
                                    </div>
                                </a>
                            <?php endif; ?>
                            
                            <a href="print_teacher.php?id=<?php echo $teacher_id; ?>" target="_blank"
                               class="flex items-center gap-3 p-3 bg-gray-50 hover:bg-gray-100 rounded-lg transition-colors">
                                <div class="w-10 h-10 bg-gray-100 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-print text-gray-600"></i>
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-gray-800">Print Profile</p>
                                    <p class="text-xs text-gray-600">Generate printable version</p>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Add animation to cards
        const cards = document.querySelectorAll('.animate-fade-in');
        cards.forEach((card, index) => {
            card.style.animationDelay = `${(index + 1) * 0.1}s`;
        });
        
        // Add smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    });
    </script>
</body>
</html>

<?php 
include 'include/footer.php';
mysqli_close($conn);
?>