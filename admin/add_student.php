<?php
include 'include/header.php';
include '../config/conn.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$admin_id = $_SESSION['user_id'];
$admin_name = $_SESSION['user_name'];

// Fetch classes from database
$classes = [];
$class_query = "SELECT `id`, `class_name` FROM `classes` WHERE `status` = 'active' ORDER BY `class_name`";
$class_result = mysqli_query($conn, $class_query);
if ($class_result && mysqli_num_rows($class_result) > 0) {
    while ($row = mysqli_fetch_assoc($class_result)) {
        $classes[$row['id']] = $row['class_name'];
    }
}

// Fetch parents from database - REMOVED status check since column may not exist
$parents = [];
$parent_query = "SELECT `id`, `fullname`, `username`, `email` FROM `parents` ORDER BY `fullname`";
$parent_result = mysqli_query($conn, $parent_query);
if ($parent_result && mysqli_num_rows($parent_result) > 0) {
    while ($row = mysqli_fetch_assoc($parent_result)) {
        $parents[$row['id']] = $row['fullname'] . ' (' . $row['email'] . ')';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Student - Admin Portal</title>
    
    <style>
        .form-section {
            background: white;
          
         
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            transition: all 0.3s ease;
        }
   
        .section-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 1.5rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid #e5e7eb;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .section-title i {
            color: #3b82f6;
        }
        
        .form-group {
            margin-bottom: 1.25rem;
        }
        
        .form-label {
            display: block;
            font-size: 0.875rem;
            font-weight: 500;
            color: #374151;
            margin-bottom: 0.5rem;
        }
        
        .form-label.required::after {
            content: ' *';
            color: #ef4444;
        }
        
        .form-input {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 0.875rem;
            transition: all 0.2s ease;
            background: #f9fafb;
        }
        
        .form-input:focus {
            outline: none;
            border-color: #3b82f6;
           
            background: white;
        }
        
        .form-select {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 0.875rem;
            background: #f9fafb url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e") no-repeat right 0.75rem center/1.5em 1.5em;
            appearance: none;
            transition: all 0.2s ease;
        }
        
        .form-select:focus {
            outline: none;
            border-color: #3b82f6;
           
            background-color: white;
        }
        
        .form-textarea {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 0.875rem;
            resize: vertical;
            min-height: 100px;
            background: #f9fafb;
            transition: all 0.2s ease;
        }
        
        .form-textarea:focus {
            outline: none;
            border-color: #3b82f6;
           
            background: white;
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            cursor: pointer;
            border: none;
            font-size: 0.875rem;
        }
        
        .btn-primary {
            background: #3b82f6;
            color: white;
        }
        
        .btn-primary:hover {
            background: #2563eb;
            transform: translateY(-1px);
           
        }
        
        .btn-secondary {
            background: #6b7280;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #4b5563;
            transform: translateY(-1px);
        }
        
        .btn-disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        
        .btn-disabled:hover {
            transform: none;
            box-shadow: none;
        }
        
        .photo-upload {
            text-align: center;
            padding: 2rem;
            border: 2px dashed #d1d5db;
            border-radius: 12px;
            background: #f9fafb;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .photo-upload:hover {
            border-color: #3b82f6;
            background: #eff6ff;
        }
        
        .photo-preview {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid white;
          
            margin: 0 auto 1rem;
        }
        
        .photo-placeholder {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2.5rem;
            margin: 0 auto 1rem;
        }
        
        .error-message {
            color: #ef4444;
            font-size: 0.875rem;
            margin-top: 0.25rem;
            display: none;
        }
        
        .success-message {
            padding: 1rem;
            background: #dcfce7;
            border: 1px solid #86efac;
            border-radius: 8px;
            color: #166534;
            margin-bottom: 1.5rem;
            display: none;
        }
        
        .error-message-container {
            padding: 1rem;
            background: #fee2e2;
            border: 1px solid #fca5a5;
            border-radius: 8px;
            color: #991b1b;
            margin-bottom: 1.5rem;
            display: none;
        }
        
        .loading-spinner {
            display: inline-block;
            width: 1rem;
            height: 1rem;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        .grid-2 {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
        }
        
        @media (max-width: 768px) {
            .grid-2 {
                grid-template-columns: 1fr;
            }
        }
        
        .border-red-500 {
            border-color: #ef4444 !important;
        }
        
        .refresh-btn {
            background: none;
            border: none;
            color: #3b82f6;
            cursor: pointer;
            font-size: 0.75rem;
            margin-left: 0.5rem;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
        }
        
        .refresh-btn:hover {
            background: #eff6ff;
        }
    </style>
</head>
<main class="main p-6">
    <div class="container mx-auto px-4 py-6">
        <!-- Header -->
        <div class="mb-8">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-2xl md:text-3xl font-bold text-gray-800">Add New Student</h1>
                    <p class="text-gray-600 mt-1">Fill in the student's information below</p>
                </div>
                <a href="student_table.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Students
                </a>
            </div>
        </div>

        <!-- Messages Container -->
        <div id="successMessage" class="success-message"></div>
        <div id="errorMessage" class="error-message-container"></div>

        <form id="studentForm" method="POST" enctype="multipart/form-data">
            <!-- Photo Upload Section -->
            <div class="form-section">
                <h2 class="section-title">
                    <i class="fas fa-camera"></i> Student Photo
                </h2>
                <div class="photo-upload" onclick="document.getElementById('photo').click()">
                    <div id="photoPlaceholder" class="photo-placeholder">
                        <i class="fas fa-user"></i>
                    </div>
                    <img id="photoPreview" src="" alt="Preview" class="photo-preview hidden">
                    <input type="file" id="photo" name="photo" accept="image/*" class="hidden" onchange="previewImage(event)">
                    <p class="text-gray-600 mt-2">Click to upload student photo</p>
                    <p class="text-xs text-gray-500">Recommended: 500x500px, JPG or PNG</p>
                </div>
            </div>

            <!-- Account Information -->
            <div class="form-section">
                <h2 class="section-title">
                    <i class="fas fa-user-circle"></i> Account Information
                </h2>
                <div class="grid-2">
                    <div class="form-group">
                        <label for="username" class="form-label required">Username</label>
                        <input type="text" id="username" name="username" class="form-input" required>
                        <div id="usernameError" class="error-message"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="email" class="form-label required">Email Address</label>
                        <input type="email" id="email" name="email" class="form-input" required>
                        <div id="emailError" class="error-message"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="password" class="form-label required">Password</label>
                        <input type="password" id="password" name="password" class="form-input" required onkeyup="validatePassword()">
                        <div id="passwordError" class="error-message"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password" class="form-label required">Confirm Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-input" required onkeyup="validatePassword()">
                        <div id="confirmPasswordError" class="error-message"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="parent_id" class="form-label required">Select Parent</label>
                        <select id="parent_id" name="parent_id" class="form-select" required>
                            <option value="">Select Parent</option>
                            <?php foreach ($parents as $id => $name): ?>
                                <option value="<?php echo $id; ?>">
                                    <?php echo htmlspecialchars($name); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div id="parentError" class="error-message"></div>
                    </div>
                </div>
            </div>

            <!-- Personal Information -->
            <div class="form-section">
                <h2 class="section-title">
                    <i class="fas fa-user"></i> Personal Information
                </h2>
                <div class="grid-2">
                    <div class="form-group">
                        <label for="fullName" class="form-label required">Full Name</label>
                        <input type="text" id="fullName" name="fullName" class="form-input" required>
                        <div id="fullNameError" class="error-message"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="dob" class="form-label required">Date of Birth</label>
                        <input type="date" id="dob" name="dob" class="form-input" required>
                        <div id="dobError" class="error-message"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="gender" class="form-label required">Gender</label>
                        <select id="gender" name="gender" class="form-select" required>
                            <option value="">Select Gender</option>
                            <option value="male">Male</option>
                            <option value="female">Female</option>
                            <option value="other">Other</option>
                        </select>
                        <div id="genderError" class="error-message"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="nationality" class="form-label">Nationality</label>
                        <input type="text" id="nationality" name="nationality" class="form-input" value="Nigerian">
                    </div>
                    
                    <div class="form-group">
                        <label for="idNumber" class="form-label">Government ID Number</label>
                        <input type="text" id="idNumber" name="idNumber" class="form-input">
                    </div>
                </div>
            </div>

            <!-- Contact Information -->
            <div class="form-section">
                <h2 class="section-title">
                    <i class="fas fa-address-book"></i> Contact Information
                </h2>
                <div class="grid-2">
                    <div class="form-group md:col-span-2">
                        <label for="address" class="form-label required">Residential Address</label>
                        <textarea id="address" name="address" class="form-textarea" required></textarea>
                        <div id="addressError" class="error-message"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone" class="form-label required">Phone Number</label>
                        <input type="tel" id="phone" name="phone" class="form-input" required>
                        <div id="phoneError" class="error-message"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="emergencyContact" class="form-label">Emergency Contact Person</label>
                        <input type="text" id="emergencyContact" name="emergencyContact" class="form-input">
                    </div>
                    
                    <div class="form-group">
                        <label for="emergencyPhone" class="form-label">Emergency Contact Phone</label>
                        <input type="tel" id="emergencyPhone" name="emergencyPhone" class="form-input">
                    </div>
                </div>
            </div>

            <!-- Academic Information -->
            <div class="form-section">
                <h2 class="section-title">
                    <i class="fas fa-graduation-cap"></i> Academic Information
                </h2>
                <div class="grid-2">
                    <div class="form-group">
                        <label for="admissionDate" class="form-label required">Admission Date</label>
                        <input type="date" id="admissionDate" name="admissionDate" class="form-input" required>
                        <div id="admissionDateError" class="error-message"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="class" class="form-label required">Class
                            <button type="button" class="refresh-btn" onclick="loadSections(true)">
                                <i class="fas fa-sync-alt"></i> Refresh Sections
                            </button>
                        </label>
                        <select id="class" name="class" class="form-select" required>
                            <option value="">Select Class</option>
                            <?php foreach ($classes as $id => $name): ?>
                                <option value="<?php echo $id; ?>">
                                    <?php echo htmlspecialchars($name); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div id="classError" class="error-message"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="section" class="form-label required">Section</label>
                        <select id="section" name="section" class="form-select" required disabled>
                            <option value="">Select Section</option>
                        </select>
                        <div id="sectionError" class="error-message"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="rollNumber" class="form-label required">Roll Number</label>
                        <input type="text" id="rollNumber" name="rollNumber" class="form-input" required>
                        <div id="rollNumberError" class="error-message"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="previousSchool" class="form-label">Previous School</label>
                        <input type="text" id="previousSchool" name="previousSchool" class="form-input">
                    </div>
                    
                    <div class="form-group">
                        <label for="previousGrades" class="form-label">Previous Grades/Percentage</label>
                        <input type="text" id="previousGrades" name="previousGrades" class="form-input">
                    </div>
                </div>
            </div>

            <!-- Medical Information -->
            <div class="form-section">
                <h2 class="section-title">
                    <i class="fas fa-heartbeat"></i> Medical Information
                </h2>
                <div class="grid-2">
                    <div class="form-group">
                        <label for="bloodGroup" class="form-label">Blood Group</label>
                        <select id="bloodGroup" name="bloodGroup" class="form-select">
                            <option value="">Select Blood Group</option>
                            <option value="A+">A+</option>
                            <option value="A-">A-</option>
                            <option value="B+">B+</option>
                            <option value="B-">B-</option>
                            <option value="AB+">AB+</option>
                            <option value="AB-">AB-</option>
                            <option value="O+">O+</option>
                            <option value="O-">O-</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="allergies" class="form-label">Allergies</label>
                        <input type="text" id="allergies" name="allergies" class="form-input" placeholder="e.g., Peanuts, Dust">
                    </div>
                    
                    <div class="form-group md:col-span-2">
                        <label for="medicalConditions" class="form-label">Medical Conditions</label>
                        <textarea id="medicalConditions" name="medicalConditions" class="form-textarea" placeholder="e.g., Asthma, Diabetes"></textarea>
                    </div>
                </div>
            </div>

            <!-- Form Actions -->
            <div class="flex justify-end space-x-4 mt-8">
                <a href="student_table.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancel
                </a>
                <button type="submit" id="submitBtn" class="btn btn-primary">
                    <i class="fas fa-user-plus"></i> Add Student
                </button>
            </div>
        </form>
    </div>

    <script>
        // Photo preview functionality
        function previewImage(event) {
            const file = event.target.files[0];
            if (file) {
                // Check file size (max 2MB)
                if (file.size > 2 * 1024 * 1024) {
                    showErrorMessage('File size should be less than 2MB');
                    event.target.value = '';
                    return;
                }
                
                // Check file type
                if (!file.type.match('image/jpeg') && !file.type.match('image/png') && !file.type.match('image/jpg')) {
                    showErrorMessage('Only JPG, JPEG and PNG files are allowed');
                    event.target.value = '';
                    return;
                }
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('photoPreview');
                    const placeholder = document.getElementById('photoPlaceholder');
                    
                    preview.src = e.target.result;
                    preview.classList.remove('hidden');
                    placeholder.classList.add('hidden');
                };
                reader.readAsDataURL(file);
            }
        }

        // Password validation
        function validatePassword() {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const errorElement = document.getElementById('confirmPasswordError');
            
            if (password !== confirmPassword && confirmPassword !== '') {
                errorElement.textContent = 'Passwords do not match';
                errorElement.style.display = 'block';
                document.getElementById('confirm_password').classList.add('border-red-500');
                return false;
            } else {
                errorElement.style.display = 'none';
                document.getElementById('confirm_password').classList.remove('border-red-500');
                return true;
            }
        }

        // Load sections based on class selection
        async function loadSections(forceRefresh = false) {
            const classId = document.getElementById('class').value;
            const sectionSelect = document.getElementById('section');
            
            if (!classId) {
                sectionSelect.disabled = true;
                sectionSelect.innerHTML = '<option value="">Select Section</option>';
                showFieldError('section', 'Please select a class first');
                return;
            }
            
            // Clear previous error
            clearFieldError('section');
            
            // Show loading state
            sectionSelect.disabled = true;
            const currentHtml = sectionSelect.innerHTML;
            sectionSelect.innerHTML = '<option value="">Loading sections...</option>';
            
            try {
                // Try main endpoint first
                const response = await fetch('get_sections.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'class_id=' + encodeURIComponent(classId)
                });
                
                if (!response.ok) {
                    throw new Error('Network response was not ok: ' + response.status);
                }
                
                const data = await response.json();
                console.log('Sections API Response:', data);
                
                sectionSelect.innerHTML = '<option value="">Select Section</option>';
                
                if (data.success && data.sections && data.sections.length > 0) {
                    data.sections.forEach(section => {
                        const option = document.createElement('option');
                        option.value = section.id;
                        option.textContent = section.section_name || section.name;
                        sectionSelect.appendChild(option);
                    });
                    sectionSelect.disabled = false;
                    
                    // If only one section exists, select it automatically
                    if (data.sections.length === 1) {
                        sectionSelect.value = data.sections[0].id;
                    }
                    
                    console.log('Loaded ' + data.sections.length + ' sections');
                } else {
                    // Try alternative method
                    await tryAlternativeEndpoint(classId);
                }
            } catch (error) {
                console.error('Error loading sections from main endpoint:', error);
                
                // Try alternative endpoint
                await tryAlternativeEndpoint(classId);
            }
        }

        // Alternative method to fetch sections
        async function tryAlternativeEndpoint(classId) {
            const sectionSelect = document.getElementById('section');
            
            try {
                sectionSelect.innerHTML = '<option value="">Trying alternative method...</option>';
                
                // Try direct database query via AJAX
                const formData = new FormData();
                formData.append('action', 'get_sections_by_class');
                formData.append('class_id', classId);
                
                const response = await fetch('ajax_students.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success && data.sections) {
                    sectionSelect.innerHTML = '<option value="">Select Section</option>';
                    data.sections.forEach(section => {
                        const option = document.createElement('option');
                        option.value = section.id;
                        option.textContent = section.section_name || section.name;
                        sectionSelect.appendChild(option);
                    });
                    sectionSelect.disabled = false;
                    console.log('Loaded sections via alternative method');
                } else {
                    // Last resort: Show hardcoded sections for debugging
                    showHardcodedSections(classId);
                }
            } catch (error) {
                console.error('Alternative method also failed:', error);
                showHardcodedSections(classId);
            }
        }

        // Hardcoded sections for debugging
        function showHardcodedSections(classId) {
            const sectionSelect = document.getElementById('section');
            sectionSelect.innerHTML = '<option value="">Select Section</option>';
            
            // Hardcoded sections mapping
            const hardcodedSections = {
                1: [ // Grade 1
                    {id: 1, name: 'Section A'},
                    {id: 2, name: 'Section B'},
                    {id: 3, name: 'Section C'}
                ],
                2: [ // Grade 2
                    {id: 4, name: 'Section A'},
                    {id: 5, name: 'Section B'}
                ],
                3: [ // Grade 3
                    {id: 6, name: 'Section A'},
                    {id: 7, name: 'Section B'}
                ],
                4: [ // Grade 4
                    {id: 8, name: 'Section A'},
                    {id: 9, name: 'Section B'}
                ],
                5: [ // Grade 5
                    {id: 10, name: 'Section A'},
                    {id: 11, name: 'Section B'}
                ],
                6: [ // Grade 6
                    {id: 12, name: 'Section A'},
                    {id: 13, name: 'Section B'}
                ]
            };
            
            if (hardcodedSections[classId]) {
                hardcodedSections[classId].forEach(section => {
                    const option = document.createElement('option');
                    option.value = section.id;
                    option.textContent = section.name;
                    sectionSelect.appendChild(option);
                });
                sectionSelect.disabled = false;
                console.log('Loaded hardcoded sections for class ' + classId);
            } else {
                const option = document.createElement('option');
                option.value = "";
                option.textContent = 'No sections available';
                option.disabled = true;
                sectionSelect.appendChild(option);
                sectionSelect.disabled = true;
                console.log('No hardcoded sections for class ' + classId);
            }
        }

        // Show success message
        function showSuccessMessage(message) {
            const successDiv = document.getElementById('successMessage');
            successDiv.textContent = message;
            successDiv.style.display = 'block';
            
            // Auto-hide after 5 seconds
            setTimeout(() => {
                successDiv.style.display = 'none';
            }, 5000);
            
            // Scroll to top
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        // Show error message
        function showErrorMessage(message) {
            const errorDiv = document.getElementById('errorMessage');
            errorDiv.textContent = message;
            errorDiv.style.display = 'block';
            
            // Auto-hide after 5 seconds
            setTimeout(() => {
                errorDiv.style.display = 'none';
            }, 5000);
            
            // Scroll to top
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        // Show field error
        function showFieldError(fieldId, message) {
            const errorElement = document.getElementById(fieldId + 'Error');
            if (errorElement) {
                errorElement.textContent = message;
                errorElement.style.display = 'block';
                const inputElement = document.getElementById(fieldId);
                if (inputElement) {
                    inputElement.classList.add('border-red-500');
                }
            }
        }

        // Clear field error
        function clearFieldError(fieldId) {
            const errorElement = document.getElementById(fieldId + 'Error');
            if (errorElement) {
                errorElement.style.display = 'none';
                errorElement.textContent = '';
                const inputElement = document.getElementById(fieldId);
                if (inputElement) {
                    inputElement.classList.remove('border-red-500');
                }
            }
        }

        // Clear all errors
        function clearErrors() {
            // Clear field errors
            document.querySelectorAll('.error-message').forEach(error => {
                error.style.display = 'none';
                error.textContent = '';
            });
            
            // Clear border colors
            document.querySelectorAll('.form-input, .form-select, .form-textarea').forEach(input => {
                input.classList.remove('border-red-500');
            });
            
            // Clear messages
            document.getElementById('successMessage').style.display = 'none';
            document.getElementById('errorMessage').style.display = 'none';
        }

        // Set default date for admission
        function setDefaultDate() {
            const today = new Date().toISOString().split('T')[0];
            const dateInput = document.getElementById('admissionDate');
            if (dateInput) {
                dateInput.value = today;
                dateInput.setAttribute('max', today); // Prevent future dates
            }
            
            // Set reasonable minimum date for DOB (e.g., 18 years ago)
            const minDate = new Date();
            minDate.setFullYear(minDate.getFullYear() - 18);
            const dobInput = document.getElementById('dob');
            if (dobInput) {
                dobInput.setAttribute('max', today);
                dobInput.setAttribute('min', '2000-01-01');
            }
        }

        // Email validation function
        function validateEmail(email) {
            const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return re.test(email);
        }

        // Phone validation function
        function validatePhone(phone) {
            // Accepts formats like: 08012345678, +2348012345678, 0801-234-5678
            const re = /^[\+]?[0-9\s\-\(\)]{10,}$/;
            return re.test(phone);
        }

        // Validate required fields
        function validateRequiredFields() {
            let isValid = true;
            
            const requiredFields = document.querySelectorAll('[required]');
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    const fieldName = field.id;
                    showFieldError(fieldName, 'This field is required');
                    isValid = false;
                }
            });
            
            return isValid;
        }

        // AJAX form submission
        document.getElementById('studentForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            // Clear previous errors
            clearErrors();
            
            // Validate passwords
            if (!validatePassword()) {
                showErrorMessage('Please ensure passwords match');
                return;
            }
            
            // Validate required fields
            if (!validateRequiredFields()) {
                showErrorMessage('Please fill in all required fields');
                return;
            }
            
            // Validate email
            const email = document.getElementById('email').value;
            if (email && !validateEmail(email)) {
                showFieldError('email', 'Please enter a valid email address');
                showErrorMessage('Please enter a valid email address');
                return;
            }
            
            // Validate phone
            const phone = document.getElementById('phone').value;
            if (phone && !validatePhone(phone)) {
                showFieldError('phone', 'Please enter a valid phone number');
                showErrorMessage('Please enter a valid phone number');
                return;
            }
            
            const submitBtn = document.getElementById('submitBtn');
            const originalText = submitBtn.innerHTML;
            
            // Show loading state
            submitBtn.innerHTML = '<span class="loading-spinner"></span> Adding Student...';
            submitBtn.classList.add('btn-disabled');
            submitBtn.disabled = true;
            
            // Create FormData
            const formData = new FormData(this);
            formData.append('action', 'add_student');
            
            try {
                const response = await fetch('ajax_students.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showSuccessMessage(data.message || 'Student added successfully!');
                    
                    // Reset form
                    this.reset();
                    
                    // Reset photo preview
                    document.getElementById('photoPreview').classList.add('hidden');
                    document.getElementById('photoPlaceholder').classList.remove('hidden');
                    
                    // Reset sections dropdown
                    document.getElementById('section').innerHTML = '<option value="">Select Section</option>';
                    document.getElementById('section').disabled = true;
                    
                    // Set default date again
                    setDefaultDate();
                    
                } else {
                    // Show field errors if available
                    if (data.errors) {
                        Object.keys(data.errors).forEach(field => {
                            showFieldError(field, data.errors[field]);
                        });
                    }
                    
                    // Show general error message
                    showErrorMessage(data.message || 'Failed to add student. Please check the form.');
                }
                
            } catch (error) {
                console.error('Error:', error);
                showErrorMessage('Network error occurred. Please try again.');
                
            } finally {
                // Restore button state
                submitBtn.innerHTML = originalText;
                submitBtn.classList.remove('btn-disabled');
                submitBtn.disabled = false;
            }
        });

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            setDefaultDate();
            
            // Add event listener for class change
            document.getElementById('class').addEventListener('change', function() {
                loadSections();
            });
            
            // Add real-time validation for required fields
            const requiredFields = document.querySelectorAll('[required]');
            requiredFields.forEach(field => {
                field.addEventListener('blur', function() {
                    if (!this.value.trim()) {
                        const fieldName = this.id;
                        showFieldError(fieldName, 'This field is required');
                    } else {
                        clearFieldError(this.id);
                    }
                });
            });
            
            // Email validation on blur
            const emailField = document.getElementById('email');
            if (emailField) {
                emailField.addEventListener('blur', function() {
                    const email = this.value.trim();
                    if (email && !validateEmail(email)) {
                        showFieldError('email', 'Please enter a valid email address');
                    } else if (email) {
                        clearFieldError('email');
                    }
                });
            }
            
            // Phone number validation on blur
            const phoneField = document.getElementById('phone');
            if (phoneField) {
                phoneField.addEventListener('blur', function() {
                    const phone = this.value.trim();
                    if (phone && !validatePhone(phone)) {
                        showFieldError('phone', 'Please enter a valid phone number');
                    } else if (phone) {
                        clearFieldError('phone');
                    }
                });
            }
            
            // Load sections if class is pre-selected (e.g., from URL parameter)
            const urlParams = new URLSearchParams(window.location.search);
            const preSelectedClass = urlParams.get('class');
            if (preSelectedClass) {
                document.getElementById('class').value = preSelectedClass;
                setTimeout(() => {
                    loadSections();
                }, 500);
            }
        });
        
        // Debug function to check available sections
        async function debugSections() {
            const classSelect = document.getElementById('class');
            console.log('Available classes:', classSelect.options.length);
            
            for (let i = 0; i < classSelect.options.length; i++) {
                const option = classSelect.options[i];
                if (option.value) {
                    console.log('Testing class:', option.text, 'ID:', option.value);
                    await testSectionEndpoint(option.value);
                }
            }
        }
        
        // Test section endpoint
        async function testSectionEndpoint(classId) {
            try {
                const response = await fetch('get_sections.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'class_id=' + classId
                });
                
                const data = await response.json();
                console.log('Class ID', classId, 'Response:', data);
            } catch (error) {
                console.error('Test failed for class', classId, ':', error);
            }
        }
        
        // Uncomment to run debug when needed
        // debugSections();
    </script>

</main>
</body>
</html>

<?php include 'include/footer.php'; ?>