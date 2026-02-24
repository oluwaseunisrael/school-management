<?php

include 'config/conn.php';

// Removed authentication check as requested

// Fetch classes from database
$classes = [];
$class_query = "SELECT `id`, `class_name` FROM `classes` WHERE `status` = 'active' ORDER BY `class_name`";
$class_result = mysqli_query($conn, $class_query);
if ($class_result && mysqli_num_rows($class_result) > 0) {
    while ($row = mysqli_fetch_assoc($class_result)) {
        $classes[$row['id']] = $row['class_name'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Student with Parent - Admin Portal</title>
    
    <style>
        /* Keep all your existing CSS styles */
        .form-section {
            background: white;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            transition: all 0.3s ease;
        }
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
        /* ... rest of your CSS ... */
    </style>
</head>
<body>
<main class="main p-6" style="margin:0 6%!important">
    <div class="container mx-auto px-4 py-6">
        <!-- Header -->
        <div class="mb-8">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-2xl md:text-3xl font-bold text-gray-800">Add New Student with Parent</h1>
                    <p class="text-gray-600 mt-1">Fill in both student and parent information below</p>
                </div>
                <a href="student_table.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Students
                </a>
            </div>
        </div>

        <!-- Messages Container -->
        <div id="successMessage" class="success-message"></div>
        <div id="errorMessage" class="error-message-container"></div>

        <form id="combinedForm" method="POST" enctype="multipart/form-data">
            <!-- Parent Information Section -->
            <div class="form-section">
                <h2 class="section-title">
                    <i class="fas fa-users"></i> Parent Information
                </h2>
                <div class="grid-2">
                    <div class="form-group">
                        <label for="parent_fullname" class="form-label required">Parent Full Name</label>
                        <input type="text" id="parent_fullname" name="parent_fullname" class="form-input" required>
                        <div id="parent_fullnameError" class="error-message"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="parent_username" class="form-label required">Parent Username</label>
                        <input type="text" id="parent_username" name="parent_username" class="form-input" required>
                        <div id="parent_usernameError" class="error-message"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="parent_email" class="form-label required">Parent Email</label>
                        <input type="email" id="parent_email" name="parent_email" class="form-input" required>
                        <div id="parent_emailError" class="error-message"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="parent_gender" class="form-label required">Parent Gender</label>
                        <select id="parent_gender" name="parent_gender" class="form-select" required>
                            <option value="">Select Gender</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                        <div id="parent_genderError" class="error-message"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="parent_birth" class="form-label">Parent Date of Birth</label>
                        <input type="date" id="parent_birth" name="parent_birth" class="form-input">
                        <div id="parent_birthError" class="error-message"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="parent_contact" class="form-label required">Parent Contact</label>
                        <input type="tel" id="parent_contact" name="parent_contact" class="form-input" required>
                        <div id="parent_contactError" class="error-message"></div>
                    </div>
                    
                    <div class="form-group md:col-span-2">
                        <label for="parent_address" class="form-label required">Parent Address</label>
                        <textarea id="parent_address" name="parent_address" class="form-textarea" required></textarea>
                        <div id="parent_addressError" class="error-message"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="parent_password" class="form-label required">Parent Password</label>
                        <input type="password" id="parent_password" name="parent_password" class="form-input" required>
                        <div id="parent_passwordError" class="error-message"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="parent_confirm_password" class="form-label required">Confirm Parent Password</label>
                        <input type="password" id="parent_confirm_password" name="parent_confirm_password" class="form-input" required>
                        <div id="parent_confirm_passwordError" class="error-message"></div>
                    </div>
                </div>
            </div>

            <!-- Student Photo Upload -->
            <div class="form-section">
                <h2 class="section-title">
                    <i class="fas fa-camera"></i> Student Photo
                </h2>
                <div class="photo-upload" onclick="document.getElementById('student_photo').click()">
                    <div id="photoPlaceholder" class="photo-placeholder">
                        <i class="fas fa-user"></i>
                    </div>
                    <img id="photoPreview" src="" alt="Preview" class="photo-preview hidden">
                    <input type="file" id="student_photo" name="student_photo" accept="image/*" class="hidden" onchange="previewImage(event)">
                    <p class="text-gray-600 mt-2">Click to upload student photo</p>
                    <p class="text-xs text-gray-500">Recommended: 500x500px, JPG or PNG</p>
                </div>
            </div>

            <!-- Student Account Information -->
            <div class="form-section">
                <h2 class="section-title">
                    <i class="fas fa-user-circle"></i> Student Account Information
                </h2>
                <div class="grid-2">
                    <div class="form-group">
                        <label for="student_username" class="form-label required">Student Username</label>
                        <input type="text" id="student_username" name="student_username" class="form-input" required>
                        <div id="student_usernameError" class="error-message"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="student_email" class="form-label required">Student Email</label>
                        <input type="email" id="student_email" name="student_email" class="form-input" required>
                        <div id="student_emailError" class="error-message"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="student_password" class="form-label required">Student Password</label>
                        <input type="password" id="student_password" name="student_password" class="form-input" required>
                        <div id="student_passwordError" class="error-message"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="student_confirm_password" class="form-label required">Confirm Student Password</label>
                        <input type="password" id="student_confirm_password" name="student_confirm_password" class="form-input" required>
                        <div id="student_confirm_passwordError" class="error-message"></div>
                    </div>
                </div>
            </div>

            <!-- Student Personal Information -->
            <div class="form-section">
                <h2 class="section-title">
                    <i class="fas fa-user"></i> Student Personal Information
                </h2>
                <div class="grid-2">
                    <div class="form-group">
                        <label for="student_fullname" class="form-label required">Student Full Name</label>
                        <input type="text" id="student_fullname" name="student_fullname" class="form-input" required>
                        <div id="student_fullnameError" class="error-message"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="student_dob" class="form-label required">Date of Birth</label>
                        <input type="date" id="student_dob" name="student_dob" class="form-input" required>
                        <div id="student_dobError" class="error-message"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="student_gender" class="form-label required">Gender</label>
                        <select id="student_gender" name="student_gender" class="form-select" required>
                            <option value="">Select Gender</option>
                            <option value="male">Male</option>
                            <option value="female">Female</option>
                            <option value="other">Other</option>
                        </select>
                        <div id="student_genderError" class="error-message"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="student_nationality" class="form-label">Nationality</label>
                        <input type="text" id="student_nationality" name="student_nationality" class="form-input" value="Nigerian">
                    </div>
                    
                    <div class="form-group">
                        <label for="student_id_number" class="form-label">Government ID Number</label>
                        <input type="text" id="student_id_number" name="student_id_number" class="form-input">
                    </div>
                </div>
            </div>

            <!-- Student Contact Information -->
            <div class="form-section">
                <h2 class="section-title">
                    <i class="fas fa-address-book"></i> Student Contact Information
                </h2>
                <div class="grid-2">
                    <div class="form-group md:col-span-2">
                        <label for="student_address" class="form-label required">Residential Address</label>
                        <textarea id="student_address" name="student_address" class="form-textarea" required></textarea>
                        <div id="student_addressError" class="error-message"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="student_phone" class="form-label required">Phone Number</label>
                        <input type="tel" id="student_phone" name="student_phone" class="form-input" required>
                        <div id="student_phoneError" class="error-message"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="emergency_contact" class="form-label">Emergency Contact Person</label>
                        <input type="text" id="emergency_contact" name="emergency_contact" class="form-input">
                    </div>
                    
                    <div class="form-group">
                        <label for="emergency_phone" class="form-label">Emergency Contact Phone</label>
                        <input type="tel" id="emergency_phone" name="emergency_phone" class="form-input">
                    </div>
                </div>
            </div>

            <!-- Student Academic Information -->
            <div class="form-section">
                <h2 class="section-title">
                    <i class="fas fa-graduation-cap"></i> Academic Information
                </h2>
                <div class="grid-2">
                    <div class="form-group">
                        <label for="admission_date" class="form-label required">Admission Date</label>
                        <input type="date" id="admission_date" name="admission_date" class="form-input" required>
                        <div id="admission_dateError" class="error-message"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="class_id" class="form-label required">Class
                            <button type="button" class="refresh-btn" onclick="loadSections(true)">
                                <i class="fas fa-sync-alt"></i> Refresh Sections
                            </button>
                        </label>
                        <select id="class_id" name="class_id" class="form-select" required>
                            <option value="">Select Class</option>
                            <?php foreach ($classes as $id => $name): ?>
                                <option value="<?php echo $id; ?>">
                                    <?php echo htmlspecialchars($name); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div id="class_idError" class="error-message"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="section_id" class="form-label required">Section</label>
                        <select id="section_id" name="section_id" class="form-select" required disabled>
                            <option value="">Select Section</option>
                        </select>
                        <div id="section_idError" class="error-message"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="roll_number" class="form-label required">Roll Number</label>
                        <input type="text" id="roll_number" name="roll_number" class="form-input" required>
                        <div id="roll_numberError" class="error-message"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="previous_school" class="form-label">Previous School</label>
                        <input type="text" id="previous_school" name="previous_school" class="form-input">
                    </div>
                    
                    <div class="form-group">
                        <label for="previous_grades" class="form-label">Previous Grades/Percentage</label>
                        <input type="text" id="previous_grades" name="previous_grades" class="form-input">
                    </div>
                </div>
            </div>

            <!-- Student Medical Information -->
            <div class="form-section">
                <h2 class="section-title">
                    <i class="fas fa-heartbeat"></i> Medical Information
                </h2>
                <div class="grid-2">
                    <div class="form-group">
                        <label for="blood_group" class="form-label">Blood Group</label>
                        <select id="blood_group" name="blood_group" class="form-select">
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
                        <label for="medical_conditions" class="form-label">Medical Conditions</label>
                        <textarea id="medical_conditions" name="medical_conditions" class="form-textarea" placeholder="e.g., Asthma, Diabetes"></textarea>
                    </div>
                </div>
            </div>

            <!-- Form Actions -->
            <div class="flex justify-end space-x-4 mt-8">
                <a href="student_table.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancel
                </a>
                <button type="submit" id="submitBtn" class="btn btn-primary">
                    <i class="fas fa-user-plus"></i> Add Student & Parent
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
        function validatePassword(parentPasswordId, parentConfirmId, studentPasswordId, studentConfirmId) {
            let isValid = true;
            
            // Validate parent passwords
            const parentPassword = document.getElementById(parentPasswordId).value;
            const parentConfirmPassword = document.getElementById(parentConfirmId).value;
            const parentErrorElement = document.getElementById('parent_confirm_passwordError');
            
            if (parentPassword !== parentConfirmPassword && parentConfirmPassword !== '') {
                parentErrorElement.textContent = 'Parent passwords do not match';
                parentErrorElement.style.display = 'block';
                document.getElementById(parentConfirmId).classList.add('border-red-500');
                isValid = false;
            } else {
                parentErrorElement.style.display = 'none';
                document.getElementById(parentConfirmId).classList.remove('border-red-500');
            }
            
            // Validate student passwords
            const studentPassword = document.getElementById(studentPasswordId).value;
            const studentConfirmPassword = document.getElementById(studentConfirmId).value;
            const studentErrorElement = document.getElementById('student_confirm_passwordError');
            
            if (studentPassword !== studentConfirmPassword && studentConfirmPassword !== '') {
                studentErrorElement.textContent = 'Student passwords do not match';
                studentErrorElement.style.display = 'block';
                document.getElementById(studentConfirmId).classList.add('border-red-500');
                isValid = false;
            } else {
                studentErrorElement.style.display = 'none';
                document.getElementById(studentConfirmId).classList.remove('border-red-500');
            }
            
            return isValid;
        }

        // Load sections based on class selection
        async function loadSections(forceRefresh = false) {
            const classId = document.getElementById('class_id').value;
            const sectionSelect = document.getElementById('section_id');
            
            if (!classId) {
                sectionSelect.disabled = true;
                sectionSelect.innerHTML = '<option value="">Select Section</option>';
                showFieldError('section_id', 'Please select a class first');
                return;
            }
            
            // Clear previous error
            clearFieldError('section_id');
            
            // Show loading state
            sectionSelect.disabled = true;
            sectionSelect.innerHTML = '<option value="">Loading sections...</option>';
            
            try {
                const response = await fetch('get_sections.php?class_id=' + encodeURIComponent(classId));
                
                if (!response.ok) {
                    throw new Error('Network response was not ok: ' + response.status);
                }
                
                const data = await response.json();
                console.log('Sections API Response:', data);
                
                sectionSelect.innerHTML = '<option value="">Select Section</option>';
                
                if (data.sections && data.sections.length > 0) {
                    data.sections.forEach(section => {
                        const option = document.createElement('option');
                        option.value = section.id;
                        option.textContent = section.section_name;
                        sectionSelect.appendChild(option);
                    });
                    sectionSelect.disabled = false;
                    
                    // If only one section exists, select it automatically
                    if (data.sections.length === 1) {
                        sectionSelect.value = data.sections[0].id;
                    }
                } else {
                    sectionSelect.innerHTML = '<option value="">No sections available</option>';
                }
            } catch (error) {
                console.error('Error loading sections:', error);
                sectionSelect.innerHTML = '<option value="">Error loading sections</option>';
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
            const dateInput = document.getElementById('admission_date');
            if (dateInput) {
                dateInput.value = today;
                dateInput.setAttribute('max', today); // Prevent future dates
            }
            
            // Set reasonable minimum date for DOB (e.g., 18 years ago)
            const minDate = new Date();
            minDate.setFullYear(minDate.getFullYear() - 18);
            const dobInput = document.getElementById('student_dob');
            if (dobInput) {
                dobInput.setAttribute('max', today);
                dobInput.setAttribute('min', '2000-01-01');
            }
            
            // Set parent date of birth
            const parentDobInput = document.getElementById('parent_birth');
            if (parentDobInput) {
                const parentMinDate = new Date();
                parentMinDate.setFullYear(parentMinDate.getFullYear() - 60);
                parentDobInput.setAttribute('max', today);
                parentDobInput.setAttribute('min', '1960-01-01');
            }
        }

        // Email validation function
        function validateEmail(email) {
            const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return re.test(email);
        }

        // Phone validation function
        function validatePhone(phone) {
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
        document.getElementById('combinedForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            // Clear previous errors
            clearErrors();
            
            // Validate passwords
            if (!validatePassword('parent_password', 'parent_confirm_password', 'student_password', 'student_confirm_password')) {
                showErrorMessage('Please ensure passwords match for both parent and student');
                return;
            }
            
            // Validate required fields
            if (!validateRequiredFields()) {
                showErrorMessage('Please fill in all required fields');
                return;
            }
            
            // Validate emails
            const parentEmail = document.getElementById('parent_email').value;
            const studentEmail = document.getElementById('student_email').value;
            
            if (parentEmail && !validateEmail(parentEmail)) {
                showFieldError('parent_email', 'Please enter a valid email address');
                showErrorMessage('Please enter a valid parent email address');
                return;
            }
            
            if (studentEmail && !validateEmail(studentEmail)) {
                showFieldError('student_email', 'Please enter a valid email address');
                showErrorMessage('Please enter a valid student email address');
                return;
            }
            
            // Validate phones
            const parentContact = document.getElementById('parent_contact').value;
            const studentPhone = document.getElementById('student_phone').value;
            
            if (parentContact && !validatePhone(parentContact)) {
                showFieldError('parent_contact', 'Please enter a valid phone number');
                showErrorMessage('Please enter a valid parent phone number');
                return;
            }
            
            if (studentPhone && !validatePhone(studentPhone)) {
                showFieldError('student_phone', 'Please enter a valid phone number');
                showErrorMessage('Please enter a valid student phone number');
                return;
            }
            
            const submitBtn = document.getElementById('submitBtn');
            const originalText = submitBtn.innerHTML;
            
            // Show loading state
            submitBtn.innerHTML = '<span class="loading-spinner"></span> Adding Student & Parent...';
            submitBtn.classList.add('btn-disabled');
            submitBtn.disabled = true;
            
            // Create FormData
            const formData = new FormData(this);
            formData.append('action', 'add_student_with_parent');
            
            try {
                const response = await fetch('ajax_combined.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showSuccessMessage(data.message || 'Student and parent added successfully!');
                    
                    // Reset form
                    this.reset();
                    
                    // Reset photo preview
                    document.getElementById('photoPreview').classList.add('hidden');
                    document.getElementById('photoPlaceholder').classList.remove('hidden');
                    
                    // Reset sections dropdown
                    document.getElementById('section_id').innerHTML = '<option value="">Select Section</option>';
                    document.getElementById('section_id').disabled = true;
                    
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
                    showErrorMessage(data.message || 'Failed to add student and parent. Please check the form.');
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
            document.getElementById('class_id').addEventListener('change', function() {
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
            const emailFields = ['parent_email', 'student_email'];
            emailFields.forEach(fieldId => {
                const field = document.getElementById(fieldId);
                if (field) {
                    field.addEventListener('blur', function() {
                        const email = this.value.trim();
                        if (email && !validateEmail(email)) {
                            showFieldError(fieldId, 'Please enter a valid email address');
                        } else if (email) {
                            clearFieldError(fieldId);
                        }
                    });
                }
            });
            
            // Phone number validation on blur
            const phoneFields = ['parent_contact', 'student_phone'];
            phoneFields.forEach(fieldId => {
                const field = document.getElementById(fieldId);
                if (field) {
                    field.addEventListener('blur', function() {
                        const phone = this.value.trim();
                        if (phone && !validatePhone(phone)) {
                            showFieldError(fieldId, 'Please enter a valid phone number');
                        } else if (phone) {
                            clearFieldError(fieldId);
                        }
                    });
                }
            });
        });
    </script>
</main>
</body>
</html>
