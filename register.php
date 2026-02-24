<?php
session_start();

// First include the connection
include 'config/conn.php';

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        // Get and sanitize inputs
        $name = trim($_POST['name']);
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Debug: Check if inputs are received
        error_log("Registration attempt: Name=$name, Email=$email");
        
        // Validation
        if (empty($name) || empty($full_name) || empty($email) || empty($password)) {
            $error = "All fields are required!";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Invalid email format!";
        } elseif ($password !== $confirm_password) {
            $error = "Passwords do not match!";
        } elseif (strlen($password) < 6) {
            $error = "Password must be at least 6 characters!";
        } else {
            // Escape inputs to prevent SQL injection
            $name_escaped = mysqli_real_escape_string($conn, $name);
            $full_name_escaped = mysqli_real_escape_string($conn, $full_name);
            $email_escaped = mysqli_real_escape_string($conn, $email);
            
            // Check if email already exists
            $check_email = "SELECT id FROM users WHERE email = '$email_escaped'";
            error_log("Checking email: $check_email");
            
            $result = mysqli_query($conn, $check_email);
            
            if (!$result) {
                throw new Exception("Database query failed: " . mysqli_error($conn));
            }
            
            if (mysqli_num_rows($result) > 0) {
                $error = "Email already registered!";
            } else {
                // Generate unique ID
                $id = 'admin_' . uniqid() . '_' . time();
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $created_by = $_SESSION['user_id'];
                $current_time = date('Y-m-d H:i:s');
                
                // Get the current logged-in admin's info for reference
                $creator_sql = "SELECT name, full_name FROM users WHERE id = '$created_by'";
                $creator_result = mysqli_query($conn, $creator_sql);
                $creator = mysqli_fetch_assoc($creator_result);
                $created_by_name = $creator['full_name'] ?? 'Unknown';
                
                // Prepare the insert query with only necessary fields
                $sql = "INSERT INTO users (
                    id, name, full_name, email, username, password, role, 
                    created_by, created_at, password_updated_at, status
                ) VALUES (
                    '$id',
                    '$name_escaped',
                    '$full_name_escaped',
                    '$email_escaped',
                    '$email_escaped',
                    '$hashed_password',
                    'admin',
                    '$created_by',
                    '$current_time',
                    '$current_time',
                    'active'
                )";
                
                error_log("Insert SQL: " . $sql);
                
                if (mysqli_query($conn, $sql)) {
                    $success = "Admin '$full_name' registered successfully!";
                    
                    // Log the registration activity
                    $activity = "Registered new admin: $full_name ($email)";
                    $log_sql = "INSERT INTO activity_logs (user_id, activity, created_at) 
                                VALUES ('$created_by', '$activity', '$current_time')";
                    mysqli_query($conn, $log_sql);
                    
                    // Clear form
                    $_POST = array();
                } else {
                    throw new Exception("Registration failed: " . mysqli_error($conn));
                }
            }
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
        error_log("Registration error: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register New Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .required:after {
            content: " *";
            color: #ef4444;
        }
        .password-strength {
            height: 4px;
            border-radius: 2px;
            transition: all 0.3s ease;
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <?php 
    if (file_exists('components/admin_navbar.php')) {
        include 'components/admin_navbar.php'; 
    } else {
        // Simple navbar if component doesn't exist
        echo '<nav class="bg-white shadow-lg py-4 px-6">
                <div class="container mx-auto flex justify-between items-center">
                    <h1 class="text-xl font-bold text-gray-800">Admin Panel</h1>
                    <a href="admin_dashboard.php" class="text-blue-500 hover:text-blue-700">
                        <i class="fas fa-arrow-left mr-1"></i> Back to Dashboard
                    </a>
                </div>
              </nav>';
    }
    ?>
    
    <div class="container mx-auto px-4 py-8">
        <div class="max-w-2xl mx-auto">
            <!-- Breadcrumb -->
            <div class="mb-6">
                <nav class="flex" aria-label="Breadcrumb">
                    <ol class="inline-flex items-center space-x-1 md:space-x-3">
                        <li class="inline-flex items-center">
                            <a href="admin_dashboard.php" class="inline-flex items-center text-sm font-medium text-gray-700 hover:text-blue-600">
                                <i class="fas fa-home mr-2"></i>
                                Dashboard
                            </a>
                        </li>
                        <li aria-current="page">
                            <div class="flex items-center">
                                <i class="fas fa-chevron-right text-gray-400 mx-2"></i>
                                <span class="ml-1 text-sm font-medium text-gray-500 md:ml-2">Register Admin</span>
                            </div>
                        </li>
                    </ol>
                </nav>
            </div>
            
            <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                <!-- Header -->
                <div class="bg-gradient-to-r from-blue-500 to-blue-600 px-6 py-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-2xl font-bold text-white">
                                <i class="fas fa-user-shield mr-3"></i>
                                Register New Administrator
                            </h2>
                            <p class="text-blue-100 mt-1">Add a new admin user to the system</p>
                        </div>
                        <div class="bg-white/20 p-3 rounded-lg">
                            <i class="fas fa-lock text-white text-2xl"></i>
                        </div>
                    </div>
                </div>
                
                <!-- Form -->
                <div class="p-6">
                    <?php if ($error): ?>
                        <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 rounded-lg">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <i class="fas fa-exclamation-circle text-red-500 text-xl"></i>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-red-800">Error</h3>
                                    <div class="mt-2 text-sm text-red-700">
                                        <p><?php echo htmlspecialchars($error); ?></p>
                                        <?php if (strpos($error, 'SQL') !== false): ?>
                                            <p class="mt-1 text-xs opacity-75">Please check your database configuration.</p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="mb-6 p-4 bg-green-50 border-l-4 border-green-500 rounded-lg">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <i class="fas fa-check-circle text-green-500 text-xl"></i>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-green-800">Success!</h3>
                                    <div class="mt-2 text-sm text-green-700">
                                        <p><?php echo htmlspecialchars($success); ?></p>
                                        <p class="mt-2">
                                            <a href="admin_register.php" class="font-medium underline hover:text-green-900">
                                                Register another admin
                                            </a>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!$success): ?>
                    <form method="POST" action="" class="space-y-6" id="registerForm">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2 required" for="name">
                                    Username
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <i class="fas fa-user text-gray-400"></i>
                                    </div>
                                    <input type="text" 
                                           id="name" 
                                           name="name" 
                                           value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>"
                                           class="block w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                                           required
                                           placeholder="e.g., jdoe"
                                           minlength="3"
                                           maxlength="50">
                                </div>
                                <p class="mt-1 text-xs text-gray-500">Unique identifier for login (3-50 characters)</p>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2 required" for="full_name">
                                    Full Name
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <i class="fas fa-id-card text-gray-400"></i>
                                    </div>
                                    <input type="text" 
                                           id="full_name" 
                                           name="full_name" 
                                           value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>"
                                           class="block w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                                           required
                                           placeholder="e.g., John Doe">
                                </div>
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2 required" for="email">
                                Email Address
                            </label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-envelope text-gray-400"></i>
                                </div>
                                <input type="email" 
                                       id="email" 
                                       name="email" 
                                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                                       class="block w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                                       required
                                       placeholder="e.g., admin@adinoheightschools.com">
                            </div>
                            <p class="mt-1 text-xs text-gray-500">Will also be used as login username</p>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2 required" for="password">
                                    Password
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <i class="fas fa-lock text-gray-400"></i>
                                    </div>
                                    <input type="password" 
                                           id="password" 
                                           name="password" 
                                           class="block w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                                           required
                                           placeholder="••••••••"
                                           minlength="6">
                                    <button type="button" 
                                            class="absolute inset-y-0 right-0 pr-3 flex items-center"
                                            onclick="togglePassword('password')">
                                        <i class="fas fa-eye text-gray-400 hover:text-gray-600"></i>
                                    </button>
                                </div>
                                <div id="password-strength" class="mt-2 space-y-2">
                                    <div class="flex items-center text-sm">
                                        <span id="strength-text" class="font-medium">Password strength:</span>
                                        <span id="strength-level" class="ml-2"></span>
                                    </div>
                                    <div class="flex space-x-1">
                                        <div id="strength-bar-1" class="password-strength w-1/4 bg-gray-200"></div>
                                        <div id="strength-bar-2" class="password-strength w-1/4 bg-gray-200"></div>
                                        <div id="strength-bar-3" class="password-strength w-1/4 bg-gray-200"></div>
                                        <div id="strength-bar-4" class="password-strength w-1/4 bg-gray-200"></div>
                                    </div>
                                </div>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2 required" for="confirm_password">
                                    Confirm Password
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <i class="fas fa-lock text-gray-400"></i>
                                    </div>
                                    <input type="password" 
                                           id="confirm_password" 
                                           name="confirm_password" 
                                           class="block w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                                           required
                                           placeholder="••••••••"
                                           minlength="6">
                                    <button type="button" 
                                            class="absolute inset-y-0 right-0 pr-3 flex items-center"
                                            onclick="togglePassword('confirm_password')">
                                        <i class="fas fa-eye text-gray-400 hover:text-gray-600"></i>
                                    </button>
                                </div>
                                <div id="password-match" class="mt-2 text-sm hidden">
                                    <i class="fas fa-check-circle text-green-500 mr-1"></i>
                                    <span>Passwords match</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="border-t border-gray-200 pt-6">
                            <div class="flex items-center justify-between">
                                <div class="text-sm text-gray-600">
                                    <i class="fas fa-info-circle mr-2 text-blue-500"></i>
                                    All fields marked with * are required
                                </div>
                                <div class="space-x-3">
                                    <button type="reset" 
                                            class="px-6 py-3 border border-gray-300 text-gray-700 font-medium rounded-lg hover:bg-gray-50 transition focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500">
                                        <i class="fas fa-redo mr-2"></i>Clear
                                    </button>
                                    <button type="submit" 
                                            id="submitBtn"
                                            class="px-6 py-3 bg-blue-600 text-white font-medium rounded-lg hover:bg-blue-700 transition focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                        <i class="fas fa-user-plus mr-2"></i>Register Admin
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                    <?php endif; ?>
                </div>
                
                <!-- Info Panel -->
                <div class="bg-gray-50 px-6 py-4 border-t border-gray-200">
                    <div class="flex items-start">
                        <div class="flex-shrink-0">
                            <i class="fas fa-shield-alt text-blue-500 text-xl"></i>
                        </div>
                        <div class="ml-3">
                            <h4 class="text-sm font-medium text-gray-900">Admin Registration Information</h4>
                            <ul class="mt-2 text-sm text-gray-600 space-y-1">
                                <li class="flex items-center">
                                    <i class="fas fa-check-circle text-green-500 mr-2"></i>
                                    <span>New admin will have full system access</span>
                                </li>
                                <li class="flex items-center">
                                    <i class="fas fa-check-circle text-green-500 mr-2"></i>
                                    <span>Email notification will be sent (if configured)</span>
                                </li>
                                <li class="flex items-center">
                                    <i class="fas fa-check-circle text-green-500 mr-2"></i>
                                    <span>Registration is logged for audit purposes</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Current Admin Info -->
            <div class="mt-6 p-4 bg-blue-50 rounded-lg border border-blue-200">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-user-circle text-blue-500 text-2xl"></i>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-blue-800">
                            You are currently logged in as 
                            <span class="font-semibold"><?php echo htmlspecialchars($_SESSION['full_name'] ?? 'Administrator'); ?></span>
                            and will be recorded as the creator of this admin account.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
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
        
        // Password strength checker
        document.getElementById('password').addEventListener('input', function(e) {
            const password = e.target.value;
            const strength = checkPasswordStrength(password);
            updatePasswordStrength(strength);
        });
        
        // Password match checker
        document.getElementById('confirm_password').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirm = this.value;
            const matchDiv = document.getElementById('password-match');
            
            if (confirm.length > 0) {
                if (password === confirm) {
                    matchDiv.innerHTML = '<i class="fas fa-check-circle text-green-500 mr-1"></i><span>Passwords match</span>';
                    matchDiv.className = 'mt-2 text-sm text-green-600';
                    matchDiv.classList.remove('hidden');
                } else {
                    matchDiv.innerHTML = '<i class="fas fa-times-circle text-red-500 mr-1"></i><span>Passwords do not match</span>';
                    matchDiv.className = 'mt-2 text-sm text-red-600';
                    matchDiv.classList.remove('hidden');
                }
            } else {
                matchDiv.classList.add('hidden');
            }
        });
        
        function checkPasswordStrength(password) {
            let score = 0;
            
            // Length check
            if (password.length >= 6) score++;
            if (password.length >= 8) score++;
            
            // Complexity checks
            if (/[A-Z]/.test(password)) score++;
            if (/[0-9]/.test(password)) score++;
            if (/[^A-Za-z0-9]/.test(password)) score++;
            
            return Math.min(score, 4); // Max 4 for 4 bars
        }
        
        function updatePasswordStrength(strength) {
            const texts = ['Very Weak', 'Weak', 'Fair', 'Good', 'Strong'];
            const colors = ['red', 'orange', 'yellow', 'blue', 'green'];
            const bgColors = ['bg-red-500', 'bg-orange-500', 'bg-yellow-500', 'bg-blue-500', 'bg-green-500'];
            const textColors = ['text-red-500', 'text-orange-500', 'text-yellow-500', 'text-blue-500', 'text-green-500'];
            
            document.getElementById('strength-text').textContent = 'Password strength:';
            document.getElementById('strength-level').textContent = texts[strength];
            document.getElementById('strength-level').className = `font-bold ${textColors[strength]}`;
            
            // Update bars
            for (let i = 1; i <= 4; i++) {
                const bar = document.getElementById(`strength-bar-${i}`);
                if (i <= strength) {
                    bar.className = `password-strength w-1/4 ${bgColors[strength]}`;
                } else {
                    bar.className = 'password-strength w-1/4 bg-gray-200';
                }
            }
        }
        
        // Form validation
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirm = document.getElementById('confirm_password').value;
            
            if (password !== confirm) {
                e.preventDefault();
                alert('Passwords do not match!');
                return false;
            }
            
            if (password.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters long!');
                return false;
            }
            
            // Show loading state
            const submitBtn = document.getElementById('submitBtn');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Registering...';
        });
    </script>
</body>
</html>