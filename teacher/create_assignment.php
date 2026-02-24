<?php
ob_start();
include 'include/header.php';
include '../config/conn.php';

// Include PHPMailer classes
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../vendor/autoload.php';

$teacher_id = $_SESSION['user_id'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Assignment </title>

</head>
<body class="bg-gray-50">
    <main class="main p-6">
        <!-- Header -->
        <div class="flex justify-between items-center mb-8">
            <div>
                <h1 class="text-2xl md:text-3xl font-bold text-gray-900 mb-2">Create New Assignment</h1>
                <p class="text-gray-600">Create and distribute assignments to your students</p>
            </div>
            <a href="assignment.php" class="btn-secondary">
                <i class="fas fa-arrow-left mr-2"></i> Back to Assignments
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Left Column: Assignment Form -->
            <div class="lg:col-span-2">
                <div class="dashboard-card">
                    <div class="border-b border-gray-200 pb-4 mb-6">
                        <h2 class="text-xl font-bold text-gray-900">Assignment Details</h2>
                        <p class="text-gray-600 text-sm">Fill in all required fields to create assignment</p>
                    </div>

                    <!-- Notification Area -->
                    <div id="notificationArea" class="mb-6"></div>

                    <!-- Assignment Form -->
                    <form id="assignmentForm" enctype="multipart/form-data" class="space-y-6">
                        <!-- Class & Section -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Class & Section <span class="text-red-500">*</span>
                            </label>
                            <select name="class_section" id="class_section" class="form-input" required>
                                <option value="">Select Class & Section</option>
                                <!-- Options loaded via AJAX -->
                            </select>
                            <input type="hidden" name="class_id" id="class_id">
                            <input type="hidden" name="section_id" id="section_id">
                        </div>

                        <!-- Subject -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Subject <span class="text-red-500">*</span>
                            </label>
                            <select name="subject_id" id="subject_id" class="form-input" required>
                                <option value="">Select Subject</option>
                                <!-- Options loaded via AJAX -->
                            </select>
                        </div>

                        <!-- Title -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Assignment Title <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="title" id="title" class="form-input" placeholder="Enter assignment title" required>
                        </div>

                        <!-- Due Date & Max Marks -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Due Date <span class="text-red-500">*</span>
                                </label>
                                <input type="datetime-local" name="due_date" id="due_date" class="form-input" required>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Maximum Marks (Optional)
                                </label>
                                <input type="number" name="max_marks" id="max_marks" min="0" step="0.5" class="form-input" placeholder="e.g., 100">
                            </div>
                        </div>

                        <!-- File Upload -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Assignment File (Optional)
                            </label>
                            <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-lg">
                                <div class="space-y-1 text-center">
                                    <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48" aria-hidden="true">
                                        <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                    <div class="flex text-sm text-gray-600">
                                        <label for="assignment_file" class="relative cursor-pointer bg-white rounded-md font-medium text-blue-600 hover:text-blue-500 focus-within:outline-none">
                                            <span>Upload a file</span>
                                            <input id="assignment_file" name="assignment_file" type="file" class="sr-only">
                                        </label>
                                        <p class="pl-1">or drag and drop</p>
                                    </div>
                                    <p class="text-xs text-gray-500">
                                        PDF, DOC, DOCX, TXT, JPG, PNG up to 5MB
                                    </p>
                                </div>
                            </div>
                            <div id="filePreview" class="mt-2 hidden">
                                <div class="flex items-center justify-between p-2 bg-gray-100 rounded">
                                    <div class="flex items-center">
                                        <i class="fas fa-file text-gray-400 mr-2"></i>
                                        <span id="fileName" class="text-sm text-gray-700"></span>
                                    </div>
                                    <button type="button" onclick="removeFile()" class="text-red-500 hover:text-red-700">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Description -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Description (Optional)
                            </label>
                            <textarea name="description" id="description" rows="4" class="form-input" placeholder="Provide detailed instructions for the assignment..."></textarea>
                        </div>

                        <!-- Submit Button -->
                        <div class="pt-4 border-t border-gray-200">
                            <button type="submit" id="submitBtn" class="btn-primary w-full flex items-center justify-center gap-2">
                                <i class="fas fa-plus-circle"></i> Create Assignment
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Right Column: Preview & Recent -->
            <div class="space-y-8">
                <!-- Assignment Preview -->
                <div class="dashboard-card">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Preview</h3>
                    <div id="assignmentPreview" class="space-y-4 text-sm text-gray-600">
                        <p class="text-center py-8">Fill the form to see preview...</p>
                    </div>
                </div>

                <!-- Recent Assignments -->
                <div class="dashboard-card">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold text-gray-900">Recent Assignments</h3>
                        <button id="refreshAssignments" class="text-blue-600 hover:text-blue-800">
                            <i class="fas fa-sync-alt"></i>
                        </button>
                    </div>
                    <div id="assignmentsContainer" class="space-y-3">
                        <!-- Loaded via AJAX -->
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Loading Modal -->
    <div id="loadingModal" class="modal">
        <div class="modal-content max-w-sm">
            <div class="modal-body">
                <div class="flex flex-col items-center justify-center py-8">
                    <div class="relative mb-6">
                        <div class="w-16 h-16 border-4 border-blue-100 rounded-full"></div>
                        <div class="absolute top-0 left-0 w-16 h-16 border-4 border-blue-600 border-t-transparent rounded-full animate-spin"></div>
                    </div>
                    <h3 class="text-lg font-medium text-gray-700 mb-2">Creating Assignment</h3>
                    <p class="text-gray-500 text-center">Please wait while we create your assignment...</p>
                </div>
            </div>
        </div>
    </div>

<script>
// Global state
let selectedFile = null;

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    console.log('Create Assignment Page Initialized');
    
    // Set minimum due date (tomorrow)
    setMinDueDate();
    
    // Initialize data
    initializePage();
    
    // Add event listeners
    setupEventListeners();
    
    // Setup form preview
    setupFormPreview();
});

// Set minimum due date to tomorrow
function setMinDueDate() {
    const tomorrow = new Date();
    tomorrow.setDate(tomorrow.getDate() + 1);
    const minDate = tomorrow.toISOString().slice(0, 16);
    document.getElementById('due_date').min = minDate;
}

// Initialize page data
async function initializePage() {
    try {
        // Load teacher data and recent assignments in parallel
        const [teacherData, recentAssignments] = await Promise.all([
            loadTeacherData(),
            loadRecentAssignments()
        ]);
        
        if (!teacherData.success) {
            throw new Error(teacherData.message || 'Failed to load teacher data');
        }
        
        console.log('Page initialized successfully');
        
    } catch (error) {
        console.error('Initialization error:', error);
        showAlert('Failed to initialize page. Please refresh.', 'error');
    }
}

// Setup event listeners
function setupEventListeners() {
    const form = document.getElementById('assignmentForm');
    const refreshBtn = document.getElementById('refreshAssignments');
    const fileInput = document.getElementById('assignment_file');
    
    if (form) {
        form.addEventListener('submit', handleFormSubmit);
    }
    
    if (refreshBtn) {
        refreshBtn.addEventListener('click', loadRecentAssignments);
    }
    
    if (fileInput) {
        fileInput.addEventListener('change', handleFileSelect);
    }
    
    // Class section change
    const classSectionSelect = document.getElementById('class_section');
    if (classSectionSelect) {
        classSectionSelect.addEventListener('change', handleClassSectionChange);
    }
}

// Setup form preview
function setupFormPreview() {
    const previewFields = ['title', 'description', 'due_date', 'max_marks'];
    
    previewFields.forEach(fieldId => {
        const element = document.getElementById(fieldId);
        if (element) {
            element.addEventListener('input', updatePreview);
            element.addEventListener('change', updatePreview);
        }
    });
    
    const selects = ['class_section', 'subject_id'];
    selects.forEach(selectId => {
        const element = document.getElementById(selectId);
        if (element) {
            element.addEventListener('change', () => {
                updatePreview();
                if (selectId === 'class_section') {
                    handleClassSectionChange();
                }
            });
        }
    });
}

// Load teacher data
async function loadTeacherData() {
    try {
        showLoading('Loading teacher data...');
        
        const response = await fetch('ajax_create_assignment.php?action=get_teacher_data');
        const data = await response.json();
        
        hideLoading();
        
        if (data.success) {
            populateClassSections(data.classes);
            populateSubjects(data.subjects);
            return data;
        } else {
            throw new Error(data.message || 'Failed to load teacher data');
        }
    } catch (error) {
        hideLoading();
        console.error('Error loading teacher data:', error);
        showAlert('Failed to load teacher data. Please refresh the page.', 'error');
        throw error;
    }
}

// Populate class sections
function populateClassSections(classes) {
    const select = document.getElementById('class_section');
    if (!select || !Array.isArray(classes)) return;
    
    select.innerHTML = '<option value="">Select Class & Section</option>';
    
    classes.forEach(cls => {
        const option = document.createElement('option');
        option.value = cls.id;
        option.textContent = `${cls.class_name} - ${cls.section_name}`;
        option.dataset.classId = cls.class_id;
        option.dataset.sectionId = cls.section_id;
        select.appendChild(option);
    });
}

// Populate subjects
function populateSubjects(subjects) {
    const select = document.getElementById('subject_id');
    if (!select || !Array.isArray(subjects)) return;
    
    select.innerHTML = '<option value="">Select Subject</option>';
    
    subjects.forEach(subject => {
        const option = document.createElement('option');
        option.value = subject.id;
        option.textContent = subject.subject_name;
        select.appendChild(option);
    });
}

// Handle class section change
function handleClassSectionChange() {
    const select = document.getElementById('class_section');
    const selectedOption = select.options[select.selectedIndex];
    
    if (selectedOption.value) {
        document.getElementById('class_id').value = selectedOption.dataset.classId;
        document.getElementById('section_id').value = selectedOption.dataset.sectionId;
    }
}

// Handle file selection
function handleFileSelect(event) {
    const file = event.target.files[0];
    if (!file) return;
    
    // Validate file
    const validation = validateFile(file);
    if (!validation.valid) {
        showAlert(validation.message, 'error');
        event.target.value = '';
        return;
    }
    
    selectedFile = file;
    showFilePreview(file);
}

// Validate file
function validateFile(file) {
    const allowedTypes = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'text/plain',
        'image/jpeg',
        'image/jpg',
        'image/png'
    ];
    
    const maxSize = 5 * 1024 * 1024; // 5MB
    
    if (!allowedTypes.includes(file.type)) {
        return {
            valid: false,
            message: 'Invalid file type. Allowed: PDF, DOC, DOCX, TXT, JPG, PNG'
        };
    }
    
    if (file.size > maxSize) {
        return {
            valid: false,
            message: 'File size must be less than 5MB'
        };
    }
    
    return { valid: true };
}

// Show file preview
function showFilePreview(file) {
    const previewDiv = document.getElementById('filePreview');
    const fileNameSpan = document.getElementById('fileName');
    
    if (previewDiv && fileNameSpan) {
        fileNameSpan.textContent = file.name;
        previewDiv.classList.remove('hidden');
    }
}

// Remove file
function removeFile() {
    const fileInput = document.getElementById('assignment_file');
    const previewDiv = document.getElementById('filePreview');
    
    if (fileInput) fileInput.value = '';
    if (previewDiv) previewDiv.classList.add('hidden');
    selectedFile = null;
}

// Update preview
function updatePreview() {
    const previewDiv = document.getElementById('assignmentPreview');
    if (!previewDiv) return;
    
    const title = document.getElementById('title').value;
    const description = document.getElementById('description').value;
    const dueDate = document.getElementById('due_date').value;
    const maxMarks = document.getElementById('max_marks').value;
    const classSection = document.getElementById('class_section');
    const subject = document.getElementById('subject_id');
    
    let html = '<div class="space-y-3">';
    
    if (title) {
        html += `
            <div>
                <h4 class="font-medium text-gray-900 mb-1">Title</h4>
                <p class="text-gray-700">${escapeHtml(title)}</p>
            </div>
        `;
    }
    
    if (classSection && classSection.value) {
        const selectedText = classSection.options[classSection.selectedIndex].text;
        html += `
            <div>
                <h4 class="font-medium text-gray-900 mb-1">Class & Section</h4>
                <p class="text-gray-700">${escapeHtml(selectedText)}</p>
            </div>
        `;
    }
    
    if (subject && subject.value) {
        const selectedText = subject.options[subject.selectedIndex].text;
        html += `
            <div>
                <h4 class="font-medium text-gray-900 mb-1">Subject</h4>
                <p class="text-gray-700">${escapeHtml(selectedText)}</p>
            </div>
        `;
    }
    
    if (dueDate) {
        const formattedDate = new Date(dueDate).toLocaleString('en-US', {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
        html += `
            <div>
                <h4 class="font-medium text-gray-900 mb-1">Due Date</h4>
                <p class="text-gray-700">${formattedDate}</p>
            </div>
        `;
    }
    
    if (maxMarks) {
        html += `
            <div>
                <h4 class="font-medium text-gray-900 mb-1">Maximum Marks</h4>
                <p class="text-gray-700">${maxMarks}</p>
            </div>
        `;
    }
    
    if (description) {
        html += `
            <div>
                <h4 class="font-medium text-gray-900 mb-1">Description</h4>
                <p class="text-gray-700 whitespace-pre-line">${escapeHtml(description)}</p>
            </div>
        `;
    }
    
    if (selectedFile) {
        html += `
            <div>
                <h4 class="font-medium text-gray-900 mb-1">Attached File</h4>
                <p class="text-gray-700 flex items-center gap-2">
                    <i class="fas fa-file text-blue-500"></i>
                    ${escapeHtml(selectedFile.name)}
                </p>
            </div>
        `;
    }
    
    if (!title && !description && !dueDate && !maxMarks && !classSection.value && !subject.value && !selectedFile) {
        html = '<p class="text-center py-8 text-gray-500">Fill the form to see preview...</p>';
    }
    
    html += '</div>';
    previewDiv.innerHTML = html;
}

// Handle form submission
async function handleFormSubmit(event) {
    event.preventDefault();
    
    // Validate form
    const validation = validateForm();
    if (!validation.valid) {
        showAlert(validation.message, 'error');
        return;
    }
    
    // Submit form
    try {
        await submitAssignment();
    } catch (error) {
        console.error('Form submission error:', error);
        showAlert('Failed to create assignment. Please try again.', 'error');
    }
}

// Validate form
function validateForm() {
    const classSection = document.getElementById('class_section').value;
    const subject = document.getElementById('subject_id').value;
    const title = document.getElementById('title').value.trim();
    const dueDate = document.getElementById('due_date').value;
    
    if (!classSection) {
        return { valid: false, message: 'Please select a class and section' };
    }
    
    if (!subject) {
        return { valid: false, message: 'Please select a subject' };
    }
    
    if (!title) {
        return { valid: false, message: 'Please enter assignment title' };
    }
    
    if (!dueDate) {
        return { valid: false, message: 'Please select due date' };
    }
    
    // Validate due date is in the future
    const selectedDate = new Date(dueDate);
    if (selectedDate <= new Date()) {
        return { valid: false, message: 'Due date must be in the future' };
    }
    
    // Validate max marks if provided
    const maxMarks = document.getElementById('max_marks').value;
    if (maxMarks && (isNaN(maxMarks) || parseFloat(maxMarks) <= 0)) {
        return { valid: false, message: 'Maximum marks must be a positive number' };
    }
    
    return { valid: true };
}

// Submit assignment
async function submitAssignment() {
    const submitBtn = document.getElementById('submitBtn');
    const originalContent = submitBtn.innerHTML;
    
    try {
        // Disable submit button
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Creating...';
        
        // Show loading modal
        openModal('loadingModal');
        
        const formData = new FormData(document.getElementById('assignmentForm'));
        formData.append('action', 'create_assignment');
        
        const response = await fetch('ajax_create_assignment.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        // Close loading modal
        closeModal('loadingModal');
        
        if (data.success) {
            showAlert(data.message, 'success');
            
            // Reset form
            resetForm();
            
            // Reload recent assignments
            await loadRecentAssignments();
            
            // Redirect to assignments page after 2 seconds
            setTimeout(() => {
                window.location.href = 'assignment.php';
            }, 2000);
            
        } else {
            throw new Error(data.message || 'Failed to create assignment');
        }
        
    } catch (error) {
        closeModal('loadingModal');
        showAlert(error.message, 'error');
        throw error;
    } finally {
        // Re-enable submit button
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalContent;
    }
}

// Reset form
function resetForm() {
    const form = document.getElementById('assignmentForm');
    if (form) {
        form.reset();
    }
    
    // Reset hidden inputs
    document.getElementById('class_id').value = '';
    document.getElementById('section_id').value = '';
    
    // Remove file preview
    removeFile();
    
    // Reset preview
    updatePreview();
}

// Load recent assignments
async function loadRecentAssignments() {
    const container = document.getElementById('assignmentsContainer');
    if (!container) return;
    
    try {
        // Show loading state
        container.innerHTML = `
            <div class="text-center py-4">
                <div class="inline-block animate-spin rounded-full h-6 w-6 border-b-2 border-blue-600"></div>
            </div>
        `;
        
        const response = await fetch('ajax_create_assignment.php?action=get_recent_assignments');
        const data = await response.json();
        
        if (data.success) {
            container.innerHTML = data.html || '<p class="text-gray-500 text-center py-4">No recent assignments found.</p>';
        } else {
            throw new Error(data.message || 'Failed to load recent assignments');
        }
        
    } catch (error) {
        console.error('Error loading recent assignments:', error);
        container.innerHTML = `
            <div class="text-center py-4 text-red-500">
                <i class="fas fa-exclamation-triangle mr-2"></i>
                Failed to load recent assignments
            </div>
        `;
    }
}

// Show loading state
function showLoading(message = 'Loading...') {
    const notificationArea = document.getElementById('notificationArea');
    if (notificationArea) {
        notificationArea.innerHTML = `
            <div class="flex items-center p-4 bg-blue-50 border border-blue-200 rounded-lg">
                <div class="animate-spin rounded-full h-5 w-5 border-b-2 border-blue-600 mr-3"></div>
                <span class="text-blue-700">${escapeHtml(message)}</span>
            </div>
        `;
    }
}

// Hide loading state
function hideLoading() {
    const notificationArea = document.getElementById('notificationArea');
    if (notificationArea) {
        notificationArea.innerHTML = '';
    }
}

// Show alert
function showAlert(message, type = 'info') {
    const notificationArea = document.getElementById('notificationArea');
    if (!notificationArea) return;
    
    const colors = {
        success: 'bg-green-50 border-green-200 text-green-700',
        error: 'bg-red-50 border-red-200 text-red-700',
        warning: 'bg-yellow-50 border-yellow-200 text-yellow-700',
        info: 'bg-blue-50 border-blue-200 text-blue-700'
    };
    
    const icons = {
        success: 'fa-check-circle',
        error: 'fa-exclamation-circle',
        warning: 'fa-exclamation-triangle',
        info: 'fa-info-circle'
    };
    
    const alert = document.createElement('div');
    alert.className = `p-4 rounded-lg border ${colors[type]} animate-fadeIn`;
    alert.innerHTML = `
        <div class="flex items-start">
            <i class="fas ${icons[type]} mt-0.5 mr-3"></i>
            <div class="flex-1">${escapeHtml(message)}</div>
            <button onclick="this.parentElement.parentElement.remove()" class="ml-3 text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `;
    
    notificationArea.innerHTML = '';
    notificationArea.appendChild(alert);
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        if (alert.parentNode) {
            alert.remove();
        }
    }, 5000);
}

// Modal functions
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('active');
        document.body.style.overflow = 'auto';
    }
}

// Close modal when clicking outside
document.querySelectorAll('.modal').forEach(modal => {
    modal.addEventListener('click', function(e) {
        if (e.target === this) {
            closeModal(this.id);
        }
    });
});

// Escape HTML to prevent XSS
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Make functions globally available
window.removeFile = removeFile;
window.closeModal = closeModal;
window.openModal = openModal;
</script>

<style>
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

@keyframes spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

.animate-fadeIn {
    animation: fadeIn 0.3s ease-out;
}

.animate-spin {
    animation: spin 1s linear infinite;
}

/* Dashboard Card */
.dashboard-card {
    background: white;
    border-radius: 0.75rem;
    padding: 1.5rem;

}

/* Form Input */
.form-input {
    display: block;
    width: 100%;
    padding: 0.625rem;
    border-radius: 0.375rem;
    border: 1px solid #d1d5db;
    background-color: white;
    color: #111827;
    font-size: 0.875rem;
    line-height: 1.25rem;
}

.form-input:focus {
    outline: none;
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

/* Buttons */
.btn-primary {
    background-color: #3b82f6;
    color: white;
    padding: 0.625rem 1.25rem;
    border-radius: 0.375rem;
    font-weight: 500;
    border: none;
    cursor: pointer;
    transition: background-color 0.2s;
}

.btn-primary:hover:not(:disabled) {
    background-color: #2563eb;
}

.btn-primary:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.btn-secondary {
    background-color: #6b7280;
    color: white;
    padding: 0.625rem 1.25rem;
    border-radius: 0.375rem;
    font-weight: 500;
    border: none;
    cursor: pointer;
    transition: background-color 0.2s;
}

.btn-secondary:hover {
    background-color: #4b5563;
}

/* Modal */
.modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    z-index: 1000;
    align-items: center;
    justify-content: center;
    padding: 1rem;
}

.modal.active {
    display: flex;
}

.modal-content {
    background-color: white;
    border-radius: 0.75rem;
    max-height: 90vh;
    overflow-y: auto;
    width: 100%;
    max-width: 28rem;
}

.modal-body {
    padding: 1.5rem;
}
</style>

<?php
include 'include/footer.php';
ob_end_flush();
?>