<?php
// Start output buffering to prevent any output
ob_start();
include 'include/header.php';
include '../config/conn.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Initialize variables
$success = '';
$error = '';

// Handle logo upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['logo'])) {
    $uploadDir = '../uploads/';
    
    // Create upload directory if it doesn't exist
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    $fileName = basename($_FILES['logo']['name']);
    $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $newFileName = 'school_logo_' . time() . '.' . $fileExt;
    $targetPath = $uploadDir . $newFileName;
    
    // Validate file type
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
    if (!in_array($fileExt, $allowedExtensions)) {
        $error = "Only JPG, JPEG, PNG, and GIF files are allowed.";
    } elseif ($_FILES['logo']['size'] > 5000000) { // 5MB limit
        $error = "File size must be less than 5MB.";
    } elseif (move_uploaded_file($_FILES['logo']['tmp_name'], $targetPath)) {
        // Save to database
        $school_name = isset($_POST['school_name']) ? mysqli_real_escape_string($conn, $_POST['school_name']) : 'Adino Height School';
        $address = isset($_POST['address']) ? mysqli_real_escape_string($conn, $_POST['address']) : '123 School Street, City, State';
        $phone = isset($_POST['phone']) ? mysqli_real_escape_string($conn, $_POST['phone']) : '+1234567890';
        $email = isset($_POST['email']) ? mysqli_real_escape_string($conn, $_POST['email']) : 'info@adinoheight.edu';
        $motto = isset($_POST['motto']) ? mysqli_real_escape_string($conn, $_POST['motto']) : 'Excellence in Education';
        
        // Check if school info already exists
        $check_query = "SELECT id FROM school_info LIMIT 1";
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            // Update existing record
            $query = "UPDATE school_info SET school_name = '$school_name', address = '$address', phone = '$phone', email = '$email', logo = '$newFileName', motto = '$motto'";
        } else {
            // Insert new record
            $query = "INSERT INTO school_info (school_name, address, phone, email, logo, motto) 
                     VALUES ('$school_name', '$address', '$phone', '$email', '$newFileName', '$motto')";
        }
        
        if (mysqli_query($conn, $query)) {
            $success = "Logo uploaded successfully!";
            // Update the school_info array with new values
            $school_info['logo'] = $newFileName;
            $school_info['school_name'] = $school_name;
            $school_info['address'] = $address;
            $school_info['phone'] = $phone;
            $school_info['email'] = $email;
            $school_info['motto'] = $motto;
        } else {
            $error = "Database error: " . mysqli_error($conn);
        }
    } else {
        $error = "Sorry, there was an error uploading your file.";
    }
}

// Fetch school information
$query = "SELECT * FROM school_info LIMIT 1";
$result = mysqli_query($conn, $query);
$school_info = mysqli_fetch_assoc($result);

// If no school info exists, create default
if (!$school_info) {
    $school_info = [
        'school_name' => 'Adino Height School',
        'address' => '123 School Street, City, State',
        'phone' => '+1234567890',
        'email' => 'info@adinoheight.edu',
        'logo' => '',
        'motto' => 'Excellence in Education'
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>School Logo Management</title>
    
    <style>
        .dashboard-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            transition: all 0.3s ease;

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
        
        }
        
        .logo-preview-container {
            border: 2px dashed #d1d5db;
            border-radius: 12px;
            padding: 2rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 300px;
            background: #f9fafb;
            transition: all 0.3s ease;
        }
        
        .logo-preview-container:hover {
            border-color: #9ca3af;
        }
        
        .logo-preview {
            max-width: 100%;
            max-height: 200px;
            object-fit: contain;
        }
        
        .info-card {
            background: #f8fafc;
            border-radius: 12px;
            padding: 1.5rem;
            border-left: 4px solid #3b82f6;
        }
        
        .preview-card {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            overflow: hidden;
        }
        
        .preview-header {
            background: #3b82f6;
            color: white;
            padding: 1rem;
            text-align: center;
        }
        
        .upload-btn {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .upload-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        }
        
        .file-input-container {
            position: relative;
            overflow: hidden;
            display: inline-block;
        }
        
        .file-input-container input[type="file"] {
            position: absolute;
            left: 0;
            top: 0;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }
        
        .file-input-label {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: #3b82f6;
            color: white;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .file-input-label:hover {
            background: #2563eb;
        }
        
        .result-preview {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        
        .form-section {
            padding-bottom: 1.5rem;
            margin-bottom: 1.5rem;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .form-section-title {
            font-size: 1rem;
            font-weight: 600;
            color: #374151;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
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
                    <h1 class="text-2xl md:text-3xl font-bold text-gray-800">School Brand Management</h1>
                    <p class="text-gray-600 mt-1">Upload and manage your school logo and information</p>
                </div>
                <div class="flex items-center gap-2">
                    <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-school text-blue-600"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Messages Container -->
        <?php if (!empty($success)): ?>
            <div class="mb-6 p-4 bg-green-50 border border-green-200 rounded-lg">
                <div class="flex items-center gap-3">
                    <div class="flex-shrink-0 w-8 h-8 bg-green-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-check text-green-600"></i>
                    </div>
                    <div>
                        <p class="text-green-800 font-medium"><?php echo $success; ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg">
                <div class="flex items-center gap-3">
                    <div class="flex-shrink-0 w-8 h-8 bg-red-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-exclamation-triangle text-red-600"></i>
                    </div>
                    <div>
                        <p class="text-red-800 font-medium"><?php echo $error; ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
            <!-- Logo Upload Form -->
            <div class="dashboard-card">
                <h2 class="text-xl font-semibold text-gray-800 mb-4 flex items-center gap-2">
                    <i class="fas fa-upload text-blue-500"></i>
                    Upload School Logo
                </h2>
                
                <form action="" method="POST" enctype="multipart/form-data" class="space-y-4">
                    <!-- File Upload Section -->
                    <div class="form-section">
                        <h3 class="form-section-title">
                            <i class="fas fa-image text-gray-400"></i>
                            Logo Image
                        </h3>
                        <div class="file-input-container w-full">
                            <input type="file" name="logo" id="logo" accept="image/*" required 
                                   class="w-full">
                            <label for="logo" class="file-input-label w-full justify-center">
                                <i class="fas fa-cloud-upload-alt"></i>
                                Choose Logo File
                            </label>
                        </div>
                        <p class="text-xs text-gray-500 mt-2">
                            <i class="fas fa-info-circle"></i> Allowed formats: JPG, PNG, GIF • Max size: 5MB
                        </p>
                    </div>
                    
                    <!-- School Information Section -->
                    <div class="form-section">
                        <h3 class="form-section-title">
                            <i class="fas fa-info-circle text-gray-400"></i>
                            School Information
                        </h3>
                        
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2" for="school_name">
                                    School Name <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="school_name" id="school_name" 
                                       value="<?php echo htmlspecialchars($school_info['school_name']); ?>" 
                                       required class="input-field">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2" for="motto">
                                    School Motto
                                </label>
                                <input type="text" name="motto" id="motto" 
                                       value="<?php echo htmlspecialchars($school_info['motto']); ?>" 
                                       class="input-field">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2" for="address">
                                    Address
                                </label>
                                <input type="text" name="address" id="address" 
                                       value="<?php echo htmlspecialchars($school_info['address']); ?>" 
                                       class="input-field">
                            </div>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2" for="phone">
                                        Phone Number
                                    </label>
                                    <input type="text" name="phone" id="phone" 
                                           value="<?php echo htmlspecialchars($school_info['phone']); ?>" 
                                           class="input-field">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2" for="email">
                                        Email Address
                                    </label>
                                    <input type="email" name="email" id="email" 
                                           value="<?php echo htmlspecialchars($school_info['email']); ?>" 
                                           class="input-field">
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="pt-4">
                        <button type="submit" class="upload-btn">
                            <i class="fas fa-cloud-upload-alt"></i> Upload & Save Changes
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Logo Preview & School Info -->
            <div class="space-y-6">
                <!-- Logo Preview -->
                <div class="dashboard-card">
                    <div class="flex justify-between items-center mb-4">
                        <h2 class="text-xl font-semibold text-gray-800 flex items-center gap-2">
                            <i class="fas fa-eye text-blue-500"></i>
                            Logo Preview
                        </h2>
                        <span class="text-sm text-gray-500 bg-gray-100 px-2 py-1 rounded">
                            Live Preview
                        </span>
                    </div>
                    
                    <div class="logo-preview-container mb-4" id="logoPreviewContainer">
                        <?php if (!empty($school_info['logo']) && file_exists('../uploads/' . $school_info['logo'])): ?>
                            <img src="../uploads/<?php echo $school_info['logo']; ?>" 
                                 alt="School Logo" 
                                 class="logo-preview" 
                                 id="logoPreview">
                        <?php else: ?>
                            <div class="text-center text-gray-500" id="noLogoMessage">
                                <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                    <i class="fas fa-image text-2xl"></i>
                                </div>
                                <p class="font-medium">No logo uploaded</p>
                                <p class="text-sm mt-1">Upload a logo to see preview here</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Current School Info -->
                    <div class="info-card">
                        <h3 class="font-semibold text-gray-800 mb-3 flex items-center gap-2">
                            <i class="fas fa-school text-blue-500"></i>
                            Current School Information
                        </h3>
                        <div class="space-y-2">
                            <div class="flex items-start gap-2">
                                <i class="fas fa-university text-gray-400 mt-1"></i>
                                <div>
                                    <p class="text-sm font-medium text-gray-600">School Name</p>
                                    <p class="text-gray-800"><?php echo htmlspecialchars($school_info['school_name']); ?></p>
                                </div>
                            </div>
                            
                            <div class="flex items-start gap-2">
                                <i class="fas fa-quote-right text-gray-400 mt-1"></i>
                                <div>
                                    <p class="text-sm font-medium text-gray-600">Motto</p>
                                    <p class="text-gray-800"><?php echo htmlspecialchars($school_info['motto']); ?></p>
                                </div>
                            </div>
                            
                            <div class="flex items-start gap-2">
                                <i class="fas fa-map-marker-alt text-gray-400 mt-1"></i>
                                <div>
                                    <p class="text-sm font-medium text-gray-600">Address</p>
                                    <p class="text-gray-800"><?php echo htmlspecialchars($school_info['address']); ?></p>
                                </div>
                            </div>
                            
                            <div class="flex items-start gap-2">
                                <i class="fas fa-phone text-gray-400 mt-1"></i>
                                <div>
                                    <p class="text-sm font-medium text-gray-600">Phone</p>
                                    <p class="text-gray-800"><?php echo htmlspecialchars($school_info['phone']); ?></p>
                                </div>
                            </div>
                            
                            <div class="flex items-start gap-2">
                                <i class="fas fa-envelope text-gray-400 mt-1"></i>
                                <div>
                                    <p class="text-sm font-medium text-gray-600">Email</p>
                                    <p class="text-gray-800"><?php echo htmlspecialchars($school_info['email']); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Result Sheet Preview -->
        <div class="dashboard-card mb-8">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-xl font-semibold text-gray-800 flex items-center gap-2">
                    <i class="fas fa-file-alt text-blue-500"></i>
                    Result Sheet Preview
                </h2>
                <span class="text-sm text-gray-500 bg-gray-100 px-2 py-1 rounded">
                    How it appears on reports
                </span>
            </div>
            
            <div class="result-preview">
                <div style="text-align: center; margin-bottom: 1.5rem;">
                    <table border="0" cellpadding="0" cellspacing="0" width="100%" style="margin-bottom: 1rem;">
                        <tr>
                            <td width="20%" style="text-align: left; vertical-align: middle;">
                                <?php if (!empty($school_info['logo']) && file_exists('../uploads/' . $school_info['logo'])): ?>
                                    <img src="../uploads/<?php echo $school_info['logo']; ?>" 
                                         style="height: 60px; max-width: 100px;">
                                <?php else: ?>
                                    <div style="width: 60px; height: 60px; background: #f3f4f6; border-radius: 4px; display: flex; align-items: center; justify-content: center;">
                                        <i class="fas fa-school" style="color: #9ca3af;"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td width="60%" style="text-align: center; vertical-align: middle;">
                                <h1 style="font-size: 18px; margin-bottom: 5px; color: #1f2937; font-weight: 600;">
                                    <?php echo htmlspecialchars($school_info['school_name']); ?>
                                </h1>
                                <p style="font-size: 12px; margin: 0; color: #6b7280;">
                                    <?php echo htmlspecialchars($school_info['address']); ?>
                                </p>
                                <p style="font-size: 12px; margin: 0; color: #6b7280;">
                                    Phone: <?php echo htmlspecialchars($school_info['phone']); ?> | 
                                    Email: <?php echo htmlspecialchars($school_info['email']); ?>
                                </p>
                                <p style="font-size: 12px; margin: 0; font-style: italic; color: #4b5563;">
                                    <?php echo htmlspecialchars($school_info['motto']); ?>
                                </p>
                            </td>
                            <td width="20%" style="text-align: right; vertical-align: middle;">
                                <!-- Empty space for alignment -->
                            </td>
                        </tr>
                    </table>
                    <hr style="margin: 0; border: none; border-top: 2px solid #3b82f6;">
                </div>
                
                <h2 style="text-align: center; font-size: 16px; margin: 15px 0; color: #1f2937; font-weight: 600;">
                    STUDENT REPORT CARD
                </h2>
                
                <table border="0" cellpadding="8" width="100%" style="margin-bottom: 1.5rem;">
                    <tr>
                        <td width="50%" style="vertical-align: top;">
                            <strong style="color: #374151;">Student Name:</strong> John Doe<br>
                            <strong style="color: #374151;">Student ID:</strong> STU001<br>
                            <strong style="color: #374151;">Roll Number:</strong> 15
                        </td>
                        <td width="50%" style="vertical-align: top;">
                            <strong style="color: #374151;">Class:</strong> 10 - A<br>
                            <strong style="color: #374151;">Academic Year:</strong> 2023/2024<br>
                            <strong style="color: #374151;">Term:</strong> First Term
                        </td>
                    </tr>
                    <tr>
                        <td style="vertical-align: top;">
                            <strong style="color: #374151;">Exam:</strong> Mid-Term Examination<br>
                            <strong style="color: #374151;">Exam Date:</strong> October 15, 2023
                        </td>
                        <td style="vertical-align: top;">
                            <strong style="color: #374151;">Date Issued:</strong> November 5, 2023
                        </td>
                    </tr>
                </table>
                
                <h3 style="font-size: 14px; margin: 15px 0; color: #374151; font-weight: 600;">
                    ACADEMIC PERFORMANCE
                </h3>
                <table border="1" cellpadding="8" width="100%" style="border-collapse: collapse; border-color: #d1d5db;">
                    <tr style="background-color: #f9fafb;">
                        <th width="40%" style="text-align: left; padding: 10px; color: #374151;">
                            <strong>Subject</strong>
                        </th>
                        <th width="15%" style="text-align: center; padding: 10px; color: #374151;">
                            <strong>CA Score</strong>
                        </th>
                        <th width="15%" style="text-align: center; padding: 10px; color: #374151;">
                            <strong>Exam Score</strong>
                        </th>
                        <th width="15%" style="text-align: center; padding: 10px; color: #374151;">
                            <strong>Total</strong>
                        </th>
                        <th width="15%" style="text-align: center; padding: 10px; color: #374151;">
                            <strong>Grade</strong>
                        </th>
                    </tr>
                    <tr>
                        <td style="padding: 10px;">Mathematics</td>
                        <td style="text-align: center; padding: 10px;">18</td>
                        <td style="text-align: center; padding: 10px;">62</td>
                        <td style="text-align: center; padding: 10px;">80</td>
                        <td style="text-align: center; padding: 10px; color: #059669;">A</td>
                    </tr>
                    <tr>
                        <td style="padding: 10px;">English</td>
                        <td style="text-align: center; padding: 10px;">20</td>
                        <td style="text-align: center; padding: 10px;">65</td>
                        <td style="text-align: center; padding: 10px;">85</td>
                        <td style="text-align: center; padding: 10px; color: #059669;">A</td>
                    </tr>
                    <tr>
                        <td style="padding: 10px;">Science</td>
                        <td style="text-align: center; padding: 10px;">17</td>
                        <td style="text-align: center; padding: 10px;">58</td>
                        <td style="text-align: center; padding: 10px;">75</td>
                        <td style="text-align: center; padding: 10px; color: #d97706;">B+</td>
                    </tr>
                    <tr style="background-color: #f9fafb;">
                        <td colspan="3" style="text-align: right; padding: 10px; font-weight: 600;">
                            <strong>Overall Total:</strong>
                        </td>
                        <td style="text-align: center; padding: 10px; font-weight: 600;">
                            <strong>240/300</strong>
                        </td>
                        <td style="text-align: center; padding: 10px; font-weight: 600; color: #059669;">
                            <strong>A</strong>
                        </td>
                    </tr>
                    <tr style="background-color: #f9fafb;">
                        <td colspan="3" style="text-align: right; padding: 10px; font-weight: 600;">
                            <strong>Overall Percentage:</strong>
                        </td>
                        <td colspan="2" style="text-align: center; padding: 10px; font-weight: 600;">
                            <strong>80.00%</strong>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</main>

<script>
    // Preview image before upload
    document.getElementById('logo').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const previewContainer = document.getElementById('logoPreviewContainer');
                const noLogoMessage = document.getElementById('noLogoMessage');
                
                if (noLogoMessage) {
                    noLogoMessage.remove();
                }
                
                let previewImg = document.getElementById('logoPreview');
                if (!previewImg) {
                    previewImg = document.createElement('img');
                    previewImg.id = 'logoPreview';
                    previewImg.className = 'logo-preview';
                    previewContainer.appendChild(previewImg);
                }
                
                previewImg.src = e.target.result;
                previewImg.alt = "Logo Preview";
            }
            reader.readAsDataURL(file);
        }
    });
    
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
    });
</script>

<?php
include 'include/footer.php';
// Close connection
mysqli_close($conn);
?>