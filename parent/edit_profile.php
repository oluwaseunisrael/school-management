<?php
// Start session
session_start();

include 'include/header.php';
include '../config/conn.php';

// Check if user is logged in as parent
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'parent') {
    header('Location: ../portal_login.php');
    exit();
}

$parent_id = $_SESSION['user_id'];
$success_msg = '';
$error_msg = '';

// Fetch parent details
$query = "SELECT id, fullname, username, email, gender, birth, address, contact, picture FROM parents WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $parent_id);
$stmt->execute();
$result = $stmt->get_result();
$parent = $result->fetch_assoc();
$stmt->close();

if (!$parent) {
    header('Location: ../portal_login.php');
    exit();
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        // Update profile information
        $fullname = trim($_POST['fullname']);
        $email = trim($_POST['email']);
        $gender = $_POST['gender'];
        $birth = $_POST['birth'];
        $address = trim($_POST['address']);
        $contact = trim($_POST['contact']);
        
        // Handle profile picture upload
        $picture = $parent['picture'];
        if (isset($_FILES['picture']) && $_FILES['picture']['error'] === 0) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/jpg'];
            $file_type = $_FILES['picture']['type'];
            $file_size = $_FILES['picture']['size'];
            
            if (in_array($file_type, $allowed_types) && $file_size <= 5 * 1024 * 1024) { // 5MB max
                $file_ext = strtolower(pathinfo($_FILES['picture']['name'], PATHINFO_EXTENSION));
                $new_filename = 'parent_' . $parent_id . '_' . time() . '.' . $file_ext;
                $upload_dir = '../uploads/parents/';
                $upload_path = $upload_dir . $new_filename;
                
                // Create uploads directory if it doesn't exist
                if (!file_exists($upload_dir)) {
                    if (!mkdir($upload_dir, 0755, true)) {
                        $error_msg = "Failed to create upload directory. Please contact administrator.";
                    }
                }
                
                // Check if directory exists and is writable
                if (file_exists($upload_dir) && is_writable($upload_dir)) {
                    if (move_uploaded_file($_FILES['picture']['tmp_name'], $upload_path)) {
                        // Delete old picture if exists and not default
                        if ($picture && $picture !== 'default.png' && file_exists($upload_dir . $picture)) {
                            unlink($upload_dir . $picture);
                        }
                        $picture = $new_filename;
                    } else {
                        $error_msg = "Failed to upload image. Please try again.";
                    }
                } else {
                    $error_msg = "Upload directory is not writable. Please contact administrator.";
                }
            } else {
                $error_msg = "Invalid file type or file too large (max 5MB). Allowed types: JPG, PNG, GIF.";
            }
        }
        
        // Only update database if no error occurred
        if (empty($error_msg)) {
            // Update database
            $update_query = "UPDATE parents SET fullname = ?, email = ?, gender = ?, birth = ?, address = ?, contact = ?, picture = ? WHERE id = ?";
            $update_stmt = $conn->prepare($update_query);
            $update_stmt->bind_param("sssssssi", $fullname, $email, $gender, $birth, $address, $contact, $picture, $parent_id);
            
            if ($update_stmt->execute()) {
                $success_msg = "Profile updated successfully!";
                // Refresh parent data
                $parent['fullname'] = $fullname;
                $parent['email'] = $email;
                $parent['gender'] = $gender;
                $parent['birth'] = $birth;
                $parent['address'] = $address;
                $parent['contact'] = $contact;
                $parent['picture'] = $picture;
                
                // Update session if needed
                $_SESSION['user_name'] = $fullname;
            } else {
                $error_msg = "Error updating profile: " . $conn->error;
            }
            $update_stmt->close();
        }
        
    } elseif (isset($_POST['change_password'])) {
        // Change password
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Get current password hash from database
        $password_query = "SELECT password FROM parents WHERE id = ?";
        $pass_stmt = $conn->prepare($password_query);
        $pass_stmt->bind_param("i", $parent_id);
        $pass_stmt->execute();
        $pass_result = $pass_stmt->get_result();
        $pass_data = $pass_result->fetch_assoc();
        $pass_stmt->close();
        
        // Verify current password
        if (password_verify($current_password, $pass_data['password'])) {
            // Check if new password matches confirmation
            if ($new_password === $confirm_password) {
                // Check password strength (minimum 8 characters)
                if (strlen($new_password) >= 8) {
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    
                    $update_pass_query = "UPDATE parents SET password = ? WHERE id = ?";
                    $update_pass_stmt = $conn->prepare($update_pass_query);
                    $update_pass_stmt->bind_param("si", $hashed_password, $parent_id);
                    
                    if ($update_pass_stmt->execute()) {
                        $success_msg = "Password changed successfully!";
                    } else {
                        $error_msg = "Error changing password: " . $conn->error;
                    }
                    $update_pass_stmt->close();
                } else {
                    $error_msg = "New password must be at least 8 characters long.";
                }
            } else {
                $error_msg = "New password and confirmation do not match.";
            }
        } else {
            $error_msg = "Current password is incorrect.";
        }
    }
}
?>
<main class="main">
<div class="bg-white p-6 rounded-lg shadow">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-2xl font-bold text-gray-800">Edit Profile</h2>
        <a href="profile.php" class="text-blue-600 hover:text-blue-800 font-medium flex items-center">
            <i class="fas fa-arrow-left mr-2"></i> Back to Profile
        </a>
    </div>

    <!-- Success/Error Messages -->
    <?php if ($success_msg): ?>
        <div class="mb-4 p-3 bg-green-100 text-green-700 rounded-lg">
            <i class="fas fa-check-circle mr-2"></i> <?php echo htmlspecialchars($success_msg); ?>
        </div>
    <?php endif; ?>
    
    <?php if ($error_msg): ?>
        <div class="mb-4 p-3 bg-red-100 text-red-700 rounded-lg">
            <i class="fas fa-exclamation-circle mr-2"></i> <?php echo htmlspecialchars($error_msg); ?>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- Left Column: Profile Information -->
        <div>
            <h3 class="text-xl font-semibold text-gray-800 mb-4 pb-2 border-b">Profile Information</h3>
            
            <form method="POST" enctype="multipart/form-data">
                <!-- Profile Picture -->
                <div class="mb-6">
                    <label class="block text-gray-700 mb-2">Profile Picture</label>
                    <div class="flex items-center space-x-4">
                        <div class="relative">
                            <?php if (!empty($parent['picture'])): ?>
                                <?php if (file_exists('../uploads/parents/' . $parent['picture'])): ?>
                                    <img src="../uploads/parents/<?php echo htmlspecialchars($parent['picture']); ?>" 
                                         alt="Profile" 
                                         class="w-24 h-24 rounded-full object-cover border-4 border-white shadow">
                                <?php else: ?>
                                    <div class="w-24 h-24 rounded-full bg-blue-100 flex items-center justify-center border-4 border-white shadow">
                                        <i class="fas fa-user text-blue-400 text-3xl"></i>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="w-24 h-24 rounded-full bg-blue-100 flex items-center justify-center border-4 border-white shadow">
                                    <i class="fas fa-user text-blue-400 text-3xl"></i>
                                </div>
                            <?php endif; ?>
                            <label for="picture-upload" class="absolute bottom-0 right-0 bg-blue-600 text-white p-1 rounded-full cursor-pointer hover:bg-blue-700">
                                <i class="fas fa-camera text-sm"></i>
                            </label>
                            <input type="file" id="picture-upload" name="picture" class="hidden" accept="image/*">
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Click the camera icon to upload a new picture</p>
                            <p class="text-xs text-gray-500">Max size: 5MB (JPG, PNG, GIF)</p>
                        </div>
                    </div>
                </div>

                <!-- Full Name -->
                <div class="mb-4">
                    <label for="fullname" class="block text-gray-700 mb-2">Full Name *</label>
                    <input type="text" id="fullname" name="fullname" 
                           value="<?php echo htmlspecialchars($parent['fullname']); ?>" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" 
                           required>
                </div>

                <!-- Email -->
                <div class="mb-4">
                    <label for="email" class="block text-gray-700 mb-2">Email Address *</label>
                    <input type="email" id="email" name="email" 
                           value="<?php echo htmlspecialchars($parent['email']); ?>" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" 
                           required>
                </div>

                <!-- Gender -->
                <div class="mb-4">
                    <label class="block text-gray-700 mb-2">Gender</label>
                    <div class="flex space-x-4">
                        <label class="inline-flex items-center">
                            <input type="radio" name="gender" value="male" 
                                   <?php echo ($parent['gender'] === 'male') ? 'checked' : ''; ?> 
                                   class="text-blue-600">
                            <span class="ml-2">Male</span>
                        </label>
                        <label class="inline-flex items-center">
                            <input type="radio" name="gender" value="female" 
                                   <?php echo ($parent['gender'] === 'female') ? 'checked' : ''; ?> 
                                   class="text-blue-600">
                            <span class="ml-2">Female</span>
                        </label>
                        <label class="inline-flex items-center">
                            <input type="radio" name="gender" value="other" 
                                   <?php echo ($parent['gender'] === 'other') ? 'checked' : ''; ?> 
                                   class="text-blue-600">
                            <span class="ml-2">Other</span>
                        </label>
                    </div>
                </div>

                <!-- Date of Birth -->
                <div class="mb-4">
                    <label for="birth" class="block text-gray-700 mb-2">Date of Birth</label>
                    <input type="date" id="birth" name="birth" 
                           value="<?php echo htmlspecialchars($parent['birth']); ?>" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>

                <!-- Contact Number -->
                <div class="mb-4">
                    <label for="contact" class="block text-gray-700 mb-2">Contact Number</label>
                    <input type="tel" id="contact" name="contact" 
                           value="<?php echo htmlspecialchars($parent['contact']); ?>" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>

                <!-- Address -->
                <div class="mb-6">
                    <label for="address" class="block text-gray-700 mb-2">Address</label>
                    <textarea id="address" name="address" rows="3" 
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"><?php echo htmlspecialchars($parent['address']); ?></textarea>
                </div>

                <!-- Submit Button -->
                <button type="submit" name="update_profile" 
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-3 px-4 rounded-lg transition duration-300">
                    <i class="fas fa-save mr-2"></i> Update Profile
                </button>
            </form>
        </div>

        <!-- Right Column: Change Password -->
        <div>
            <h3 class="text-xl font-semibold text-gray-800 mb-4 pb-2 border-b">Change Password</h3>
            
            <form method="POST">
                <!-- Current Password -->
                <div class="mb-4">
                    <label for="current_password" class="block text-gray-700 mb-2">Current Password *</label>
                    <input type="password" id="current_password" name="current_password" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" 
                           required>
                </div>

                <!-- New Password -->
                <div class="mb-4">
                    <label for="new_password" class="block text-gray-700 mb-2">New Password *</label>
                    <input type="password" id="new_password" name="new_password" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" 
                           required>
                    <p class="text-xs text-gray-500 mt-1">Must be at least 8 characters long</p>
                </div>

                <!-- Confirm New Password -->
                <div class="mb-6">
                    <label for="confirm_password" class="block text-gray-700 mb-2">Confirm New Password *</label>
                    <input type="password" id="confirm_password" name="confirm_password" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" 
                           required>
                </div>

                <!-- Submit Button -->
                <button type="submit" name="change_password" 
                        class="w-full bg-green-600 hover:bg-green-700 text-white font-medium py-3 px-4 rounded-lg transition duration-300">
                    <i class="fas fa-key mr-2"></i> Change Password
                </button>
            </form>

            <!-- Password Requirements -->
            <div class="mt-8 p-4 bg-gray-50 rounded-lg">
                <h4 class="font-semibold text-gray-700 mb-2">Password Requirements:</h4>
                <ul class="text-sm text-gray-600 space-y-1">
                    <li><i class="fas fa-check-circle text-green-500 mr-2"></i> Minimum 8 characters</li>
                    <li><i class="fas fa-check-circle text-green-500 mr-2"></i> Use a mix of letters and numbers</li>
                    <li><i class="fas fa-check-circle text-green-500 mr-2"></i> Avoid common words or patterns</li>
                    <li><i class="fas fa-check-circle text-green-500 mr-2"></i> Don't reuse old passwords</li>
                </ul>
            </div>

            <!-- Security Tips -->
            <div class="mt-6 p-4 bg-blue-50 rounded-lg">
                <h4 class="font-semibold text-blue-700 mb-2"><i class="fas fa-shield-alt mr-2"></i> Security Tips</h4>
                <ul class="text-sm text-blue-600 space-y-1">
                    <li>Always log out when using public computers</li>
                    <li>Never share your password with anyone</li>
                    <li>Use different passwords for different accounts</li>
                    <li>Consider using a password manager</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Account Information (Read-only) -->
    <div class="mt-8 pt-6 border-t">
        <h3 class="text-xl font-semibold text-gray-800 mb-4">Account Information</h3>
        <div class="bg-gray-50 p-4 rounded-lg">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <p class="text-gray-600"><strong>Username:</strong> <?php echo htmlspecialchars($parent['username']); ?></p>
                    <p class="text-gray-600"><strong>Account ID:</strong> <?php echo htmlspecialchars($parent['id']); ?></p>
                </div>
                <div>
                    <p class="text-gray-600"><strong>Last Updated:</strong> <?php echo date('F j, Y', strtotime($parent['updated_at'] ?? 'N/A')); ?></p>
                    <p class="text-gray-600"><strong>Account Created:</strong> <?php echo date('F j, Y', strtotime($parent['created_at'] ?? 'N/A')); ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Danger Zone -->
    <div class="mt-8 pt-6 border-t border-red-200">
        <h3 class="text-xl font-semibold text-red-700 mb-4">Danger Zone</h3>
        <div class="bg-red-50 p-4 rounded-lg">
            <div class="flex justify-between items-center">
                <div>
                    <h4 class="font-semibold text-red-700">Delete Account</h4>
                    <p class="text-sm text-red-600">Once you delete your account, there is no going back. This action is permanent.</p>
                </div>
                <button onclick="confirmDelete()" 
                        class="bg-red-600 hover:bg-red-700 text-white font-medium py-2 px-4 rounded-lg transition duration-300">
                    <i class="fas fa-trash mr-2"></i> Delete Account
                </button>
            </div>
        </div>
    </div>
</div>
</main>
<!-- JavaScript for delete confirmation -->
<script>
function confirmDelete() {
    if (confirm('⚠️ WARNING: This will permanently delete your account and all associated data.\n\nThis action cannot be undone.\n\nAre you absolutely sure?')) {
        // Redirect to delete account page or show modal
        alert('Account deletion requested. Please contact the school administration for account deletion.');
    }
}

// Preview image before upload
document.getElementById('picture-upload').addEventListener('change', function(e) {
    if (e.target.files && e.target.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const img = document.querySelector('.relative img') || document.querySelector('.relative .fa-user').parentElement;
            if (img.tagName === 'IMG') {
                img.src = e.target.result;
            } else {
                // Replace the placeholder div with an img element
                const newImg = document.createElement('img');
                newImg.src = e.target.result;
                newImg.alt = 'Profile';
                newImg.className = 'w-24 h-24 rounded-full object-cover border-4 border-white shadow';
                img.parentElement.replaceChild(newImg, img);
            }
        };
        reader.readAsDataURL(e.target.files[0]);
    }
});
</script>

<?php include 'include/footer.php'; ?>