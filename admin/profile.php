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

// Close database connection
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Profile</title>
    
    <style>
        .dashboard-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            transition: all 0.3s ease;
           
        }
        
     
        .profile-image-container {
            position: relative;
            width: 140px;
            height: 140px;
            margin: 0 auto;
        }
        
        .profile-image {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid white;

        }
        
        .profile-edit-icon {
            position: absolute;
            bottom: 10px;
            right: 10px;
            width: 40px;
            height: 40px;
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
        
        .profile-edit-icon:hover {
            transform: scale(1.1);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        }
        
        .info-card {
            background: #f8fafc;
            border-radius: 8px;
            padding: 1rem;
            border-left: 4px solid #3b82f6;
        }
        
        .info-label {
            font-size: 0.875rem;
            color: #6b7280;
            font-weight: 500;
            margin-bottom: 0.25rem;
        }
        
        .info-value {
            font-size: 1rem;
            color: #1f2937;
            font-weight: 500;
        }
        
        .role-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.875rem;
            font-weight: 500;
            text-transform: capitalize;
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
        
        .stat-card {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border-radius: 8px;
            padding: 1rem;
            border: 1px solid #e5e7eb;
        }
        
        .stat-label {
            font-size: 0.875rem;
            color: #6b7280;
            margin-bottom: 0.5rem;
        }
        
        .stat-value {
            font-size: 1.25rem;
            font-weight: 600;
            color: #1f2937;
        }
        
        .section-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 1rem;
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
    </style>
</head>
<body class="bg-gray-50">
<main class="main">
    <div class="container mx-auto px-4 py-6">
        <!-- Header Section -->
        <div class="mb-8">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div>
                    <h1 class="text-2xl md:text-3xl font-bold text-gray-800">My Profile</h1>
                    <p class="text-gray-600 mt-1">View and manage your account information</p>
                </div>
                <a href="edit_profile.php" 
                   class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2.5 rounded-lg font-medium flex items-center gap-2 transition-colors">
                    <i class="fas fa-edit"></i> Edit Profile
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left Column - Profile Image & Basic Info -->
            <div class="lg:col-span-1">
                <div class="dashboard-card">
                    <!-- Profile Image -->
                    <div class="mb-6">
                        <div class="profile-image-container">
                            <img src="<?php echo !empty($user['image']) ? htmlspecialchars($user['image']) : 'https://ui-avatars.com/api/?name=' . urlencode($user['name']) . '&size=200&background=3b82f6&color=fff&bold=true&format=svg'; ?>" 
                                 alt="Profile Image" 
                                 class="profile-image">
                            <a href="edit_profile.php" class="profile-edit-icon" title="Change Profile Picture">
                                <i class="fas fa-camera text-sm"></i>
                            </a>
                        </div>
                    </div>
                    
                    <!-- Basic Information -->
                    <div class="space-y-4">
                        <div class="text-center mb-6">
                            <h2 class="text-xl font-semibold text-gray-800 mb-1">
                                <?php echo htmlspecialchars($user['name']); ?>
                            </h2>
                            <div class="flex items-center justify-center gap-2">
                                <span class="role-badge role-<?php echo $user['role']; ?>">
                                    <?php echo htmlspecialchars(ucfirst($user['role'])); ?>
                                </span>
                                <span class="text-sm text-gray-500">•</span>
                                <span class="text-sm text-gray-600">Active</span>
                            </div>
                        </div>
                        
                        <div class="space-y-3">
                            <div class="info-card">
                                <div class="info-label">Email Address</div>
                                <div class="info-value flex items-center gap-2">
                                    <i class="fas fa-envelope text-blue-500"></i>
                                    <?php echo htmlspecialchars($user['email']); ?>
                                </div>
                            </div>
                            
                            <?php if (!empty($user['school'])): ?>
                            <div class="info-card">
                                <div class="info-label">School / Institution</div>
                                <div class="info-value flex items-center gap-2">
                                    <i class="fas fa-school text-blue-500"></i>
                                    <?php echo htmlspecialchars($user['school']); ?>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Account Statistics -->
                <div class="dashboard-card mt-6">
                    <h3 class="section-title">Account Statistics</h3>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="stat-card">
                            <div class="stat-label">Member Since</div>
                            <div class="stat-value">
                                <?php echo date('M j, Y', strtotime($user['created_at'])); ?>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-label">Account Age</div>
                            <div class="stat-value">
                                <?php
                                $created = new DateTime($user['created_at']);
                                $now = new DateTime();
                                $interval = $created->diff($now);
                                echo $interval->format('%y years, %m months');
                                ?>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-label">Last Password Update</div>
                            <div class="stat-value">
                                <?php 
                                if (!empty($user['password_updated_at'])) {
                                    echo date('M j, Y', strtotime($user['password_updated_at']));
                                } else {
                                    echo 'Never changed';
                                }
                                ?>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-label">Account Status</div>
                            <div class="stat-value text-green-600">
                                Active
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Right Column - Detailed Information -->
            <div class="lg:col-span-2">
                <div class="dashboard-card mb-6">
                    <h3 class="section-title">Personal Information</h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Full Name -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-user text-blue-500 mr-2"></i>
                                Full Name
                            </label>
                            <div class="w-full px-4 py-3 bg-gray-50 rounded-lg border border-gray-200 text-gray-800">
                                <?php echo htmlspecialchars($user['name']); ?>
                            </div>
                        </div>
                        
                        <!-- Email Address -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-envelope text-blue-500 mr-2"></i>
                                Email Address
                            </label>
                            <div class="w-full px-4 py-3 bg-gray-50 rounded-lg border border-gray-200 text-gray-800">
                                <?php echo htmlspecialchars($user['email']); ?>
                            </div>
                        </div>
                        
                        <!-- Role -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-user-tag text-blue-500 mr-2"></i>
                                User Role
                            </label>
                            <div class="w-full px-4 py-3 bg-gray-50 rounded-lg border border-gray-200">
                                <span class="role-badge role-<?php echo $user['role']; ?>">
                                    <?php echo htmlspecialchars(ucfirst($user['role'])); ?>
                                </span>
                            </div>
                        </div>
                        
                        <!-- School -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-school text-blue-500 mr-2"></i>
                                School / Institution
                            </label>
                            <div class="w-full px-4 py-3 bg-gray-50 rounded-lg border border-gray-200 text-gray-800">
                                <?php echo !empty($user['school']) ? htmlspecialchars($user['school']) : 'Not specified'; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Account Security -->
                <div class="dashboard-card mb-6">
                    <h3 class="section-title">Account Security</h3>
                    
                    <div class="space-y-4">
                        <div class="flex items-center justify-between p-4 bg-blue-50 rounded-lg border border-blue-100">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-shield-alt text-blue-600"></i>
                                </div>
                                <div>
                                    <h4 class="font-medium text-gray-800">Password Security</h4>
                                    <p class="text-sm text-gray-600">Last changed: 
                                        <?php 
                                        if (!empty($user['password_updated_at'])) {
                                            echo date('F j, Y', strtotime($user['password_updated_at']));
                                        } else {
                                            echo 'Never changed';
                                        }
                                        ?>
                                    </p>
                                </div>
                            </div>
                            <a href="change_password.php" 
                               class="text-blue-600 hover:text-blue-800 font-medium flex items-center gap-2">
                                <i class="fas fa-key"></i> Change Password
                            </a>
                        </div>
                        
                        <div class="flex items-center justify-between p-4 bg-green-50 rounded-lg border border-green-100">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-user-check text-green-600"></i>
                                </div>
                                <div>
                                    <h4 class="font-medium text-gray-800">Account Status</h4>
                                    <p class="text-sm text-gray-600">Your account is active and verified</p>
                                </div>
                            </div>
                            <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-sm font-medium">
                                <i class="fas fa-check-circle mr-1"></i> Active
                            </span>
                        </div>
                    </div>
                </div>
                
                <!-- Activity Summary -->
                <div class="dashboard-card">
                    <h3 class="section-title">Account Summary</h3>
                    
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <div class="text-center p-4 bg-gray-50 rounded-lg">
                            <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-3">
                                <i class="fas fa-calendar-alt text-blue-600"></i>
                            </div>
                            <div class="text-2xl font-bold text-gray-800">
                                <?php echo date('Y', strtotime($user['created_at'])); ?>
                            </div>
                            <p class="text-sm text-gray-600">Joined Year</p>
                        </div>
                        
                        <div class="text-center p-4 bg-gray-50 rounded-lg">
                            <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-3">
                                <i class="fas fa-clock text-green-600"></i>
                            </div>
                            <div class="text-2xl font-bold text-gray-800">
                                <?php
                                $created = new DateTime($user['created_at']);
                                $now = new DateTime();
                                $interval = $created->diff($now);
                                echo $interval->days;
                                ?>
                            </div>
                            <p class="text-sm text-gray-600">Days Active</p>
                        </div>
                        
                        <div class="text-center p-4 bg-gray-50 rounded-lg">
                            <div class="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center mx-auto mb-3">
                                <i class="fas fa-user-cog text-purple-600"></i>
                            </div>
                            <div class="text-2xl font-bold text-gray-800">
                                <?php echo ucfirst($user['role']); ?>
                            </div>
                            <p class="text-sm text-gray-600">Role</p>
                        </div>
                        
                        <div class="text-center p-4 bg-gray-50 rounded-lg">
                            <div class="w-12 h-12 bg-orange-100 rounded-full flex items-center justify-center mx-auto mb-3">
                                <i class="fas fa-star text-orange-600"></i>
                            </div>
                            <div class="text-2xl font-bold text-gray-800">
                                Verified
                            </div>
                            <p class="text-sm text-gray-600">Status</p>
                        </div>
                    </div>
                    
                    <div class="mt-6 pt-6 border-t border-gray-200">
                        <div class="flex items-center justify-between">
                            <div>
                                <h4 class="font-medium text-gray-800">Quick Actions</h4>
                                <p class="text-sm text-gray-600">Manage your account settings</p>
                            </div>
                            <div class="flex gap-2">
                                <a href="edit_profile.php" 
                                   class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-medium flex items-center gap-2 transition-colors">
                                    <i class="fas fa-edit"></i> Edit Profile
                                </a>
                                <a href="change_password.php" 
                                   class="bg-gray-100 hover:bg-gray-200 text-gray-800 px-4 py-2 rounded-lg font-medium flex items-center gap-2 transition-colors">
                                    <i class="fas fa-key"></i> Password
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
// Add animation to cards
document.addEventListener('DOMContentLoaded', function() {
    const cards = document.querySelectorAll('.dashboard-card');
    cards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 100);
    });
    
    // Animate profile image
    const profileImage = document.querySelector('.profile-image-container');
    if (profileImage) {
        profileImage.style.opacity = '0';
        profileImage.style.transform = 'scale(0.8)';
        
        setTimeout(() => {
            profileImage.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            profileImage.style.opacity = '1';
            profileImage.style.transform = 'scale(1)';
        }, 300);
    }
});
</script>

<?php
include 'include/footer.php';
ob_end_flush();
?>