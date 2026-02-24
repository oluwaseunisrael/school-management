<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ob_start();
include 'include/header.php';
include '../config/conn.php';

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'teacher') {
    header('Location: login.php');
    exit();
}

$teacher_id = $_SESSION['user_id'];
$current_term_query = "SELECT * FROM terms WHERE status = 'active' AND NOW() BETWEEN start_date AND end_date LIMIT 1";
$current_term_result = mysqli_query($conn, $current_term_query);
$current_term = mysqli_fetch_assoc($current_term_result);
?>
<main class="main p-6">
<div class="bg-white rounded-lg shadow-sm">
    <div class="flex justify-between items-center mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 mb-1">Lesson Note Management</h2>
            <p class="text-gray-600">Plan and manage your lesson notes based on timetable</p>
            <?php if ($current_term): ?>
            <div class="flex items-center gap-2 text-sm text-gray-500 mt-1">
                <i class="fas fa-calendar-alt"></i>
                <span>Current Term: <?php echo htmlspecialchars($current_term['term_name']); ?> 
                (<?php echo date('M j, Y', strtotime($current_term['start_date'])); ?> - 
                <?php echo date('M j, Y', strtotime($current_term['end_date'])); ?>)</span>
            </div>
            <?php endif; ?>
        </div>
        <div class="text-sm text-gray-600">
            <i class="fas fa-user-tie mr-1"></i> Teacher: <?php echo $_SESSION['full_name']; ?>
        </div>
    </div>

    <!-- Notification Area -->
    <div id="notificationArea" class="mb-6"></div>

    <!-- Main Content Area -->
    <div id="mainContent">
        <!-- Content will be loaded via AJAX -->
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="modal">
    <div class="modal-content max-w-md">
        <div class="modal-header">
            <h3 class="text-lg font-bold text-gray-900">Confirm Delete</h3>
            <button onclick="closeModal('deleteModal')" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <div class="flex items-center mb-4">
                <div class="bg-red-100 p-3 rounded-full mr-4">
                    <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                </div>
                <div>
                    <h4 class="font-medium text-gray-900">Delete Lesson Note</h4>
                    <p class="text-gray-600">Are you sure you want to delete this lesson note?</p>
                    <p class="text-sm text-red-600 mt-1">This action cannot be undone.</p>
                </div>
            </div>
            <div class="flex justify-end gap-3 pt-4 border-t border-gray-200">
                <button type="button" onclick="closeModal('deleteModal')" class="btn-secondary">
                    Cancel
                </button>
                <button id="confirmDelete" class="btn-primary bg-red-600 hover:bg-red-700">
                    <i class="fas fa-trash mr-2"></i> Delete
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Schedule Modal -->

</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const mainContent = document.getElementById('mainContent');
    const notificationArea = document.getElementById('notificationArea');
    const confirmDeleteBtn = document.getElementById('confirmDelete');

    let deleteLessonId = null;

    // Initialize
    initializePage();

    // Event Listeners
    if (confirmDeleteBtn) {
        confirmDeleteBtn.addEventListener('click', handleDeleteLesson);
    }

    // Initialize page
    async function initializePage() {
        await loadContent('list');
    }

    // Load content based on action
    async function loadContent(action, lessonId = 0, params = {}) {
        const urlParams = new URLSearchParams({ action: action });
        if (lessonId > 0) urlParams.append('lesson_id', lessonId);
        
        // Add any additional parameters
        Object.keys(params).forEach(key => {
            urlParams.append(key, params[key]);
        });

        try {
            const response = await fetch(`ajax_lesson_notes.php?${urlParams}`);
            const data = await response.json();
            
            if (data.success) {
                mainContent.innerHTML = data.html;
                
                // Add event listeners based on the loaded content
                setTimeout(() => {
                    if (action === 'list') {
                        setupListEventListeners();
                    } else if (action === 'create' || action === 'edit') {
                        setupFormEventListeners();
                    } else if (action === 'view') {
                        setupViewEventListeners();
                    }
                }, 100);
                
            } else {
                showNotification(data.message || 'Error loading content', 'error');
            }
        } catch (error) {
            console.error('Error loading content:', error);
            showNotification('Network error loading content', 'error');
        }
    }

    // Setup event listeners for list view
    function setupListEventListeners() {
        // Filter form submission
        const filterForm = document.getElementById('filterForm');
        if (filterForm) {
            filterForm.addEventListener('submit', function(e) {
                e.preventDefault();
                applyFilters();
            });
        }

        // Clear filters
        const clearFiltersBtn = document.getElementById('clearFilters');
        if (clearFiltersBtn) {
            clearFiltersBtn.addEventListener('click', clearFilters);
        }

        // New lesson button
        const newLessonBtn = document.getElementById('newLessonBtn');
        const newLessonBtn2 = document.getElementById('newLessonBtn2');
        if (newLessonBtn) {
            newLessonBtn.addEventListener('click', function() {
                loadContent('create');
            });
        }
        if (newLessonBtn2) {
            newLessonBtn2.addEventListener('click', function() {
                loadContent('create');
            });
        }

        // Class filter change - load sections
        const classFilter = document.getElementById('class_filter');
        if (classFilter) {
            classFilter.addEventListener('change', function() {
                const classId = this.value;
                if (classId) {
                    loadSections(classId, 'section_filter');
                } else {
                    // Disable and clear section filter if no class selected
                    const sectionFilter = document.getElementById('section_filter');
                    if (sectionFilter) {
                        sectionFilter.disabled = true;
                        sectionFilter.innerHTML = '<option value="">All Sections</option>';
                    }
                }
            });
        }

        // View schedule buttons in list
        document.querySelectorAll('.view-schedule-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const classId = this.getAttribute('data-class-id');
                const sectionId = this.getAttribute('data-section-id');
                const subjectId = this.getAttribute('data-subject-id');
                viewSchedule(classId, sectionId, subjectId);
            });
        });

        // Add event listeners to action buttons
        document.querySelectorAll('.view-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const lessonId = this.getAttribute('data-lesson-id');
                loadContent('view', lessonId);
            });
        });

        document.querySelectorAll('.edit-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const lessonId = this.getAttribute('data-lesson-id');
                loadContent('edit', lessonId);
            });
        });

        document.querySelectorAll('.delete-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const lessonId = this.getAttribute('data-lesson-id');
                showDeleteModal(lessonId);
            });
        });
    }

    // Setup event listeners for form view
    function setupFormEventListeners() {
        // Form submission
        const lessonForm = document.getElementById('lessonForm');
        if (lessonForm) {
            lessonForm.addEventListener('submit', handleFormSubmit);
        }

        // Cancel button
        const cancelBtn = document.getElementById('cancelBtn');
        if (cancelBtn) {
            cancelBtn.addEventListener('click', function() {
                loadContent('list');
            });
        }

        // Class selection for dynamic sections and subjects
        const classSelect = document.getElementById('class_id');
        if (classSelect) {
            classSelect.addEventListener('change', function() {
                const classId = this.value;
                console.log('Class selected:', classId);
                if (classId) {
                    // Load sections for this class
                    loadSections(classId, 'section_id');
                    
                    // Load subjects for THIS CLASS
                    loadSubjectsForClass(classId);
                } else {
                    // Disable and clear section dropdown if no class selected
                    const sectionSelect = document.getElementById('section_id');
                    if (sectionSelect) {
                        sectionSelect.disabled = true;
                        sectionSelect.innerHTML = '<option value="">All Sections</option>';
                    }
                    
                    // Clear and disable subject dropdown
                    const subjectSelect = document.getElementById('subject_id');
                    if (subjectSelect) {
                        subjectSelect.disabled = true;
                        subjectSelect.innerHTML = '<option value="">Select Subject</option>';
                    }
                }
            });
            
            // If class is already selected on page load (edit mode), trigger change
            if (classSelect.value) {
                classSelect.dispatchEvent(new Event('change'));
            }
        }

        // View timetable button
        const viewScheduleBtn = document.getElementById('viewScheduleBtn');
        if (viewScheduleBtn) {
            viewScheduleBtn.addEventListener('click', function() {
                const classId = document.getElementById('class_id').value;
                const sectionId = document.getElementById('section_id').value;
                const subjectId = document.getElementById('subject_id').value;
                
                if (!classId || !subjectId) {
                    showNotification('Please select class and subject first', 'warning');
                    return;
                }
                
                viewSchedule(classId, sectionId, subjectId);
            });
        }
    }

    // Setup event listeners for view mode
    function setupViewEventListeners() {
        // Edit button
        const editBtn = document.getElementById('editBtn');
        if (editBtn) {
            editBtn.addEventListener('click', function() {
                const lessonId = document.getElementById('lessonId').value;
                loadContent('edit', lessonId);
            });
        }

        // Back button
        const backBtn = document.getElementById('backBtn');
        if (backBtn) {
            backBtn.addEventListener('click', function() {
                loadContent('list');
            });
        }
    }

    // Apply filters for list view
    async function applyFilters() {
        const form = document.getElementById('filterForm');
        if (!form) return;

        const formData = new FormData(form);
        const params = {};
        
        for (const [key, value] of formData.entries()) {
            if (value) params[key] = value;
        }

        params['action'] = 'get_lesson_list';
        await loadContent('list', 0, params);
    }

    // Clear filters
    function clearFilters() {
        const filterForm = document.getElementById('filterForm');
        if (filterForm) {
            filterForm.reset();
            
            // Reset section filter state
            const sectionFilter = document.getElementById('section_filter');
            if (sectionFilter) {
                sectionFilter.disabled = true;
                sectionFilter.innerHTML = '<option value="">All Sections</option>';
            }
        }
        
        loadContent('list');
    }

    // Load sections based on class selection
    async function loadSections(classId, targetSelectId) {
        console.log('Loading sections for class:', classId, 'target:', targetSelectId);
        if (!classId) {
            const sectionSelect = document.getElementById(targetSelectId);
            if (sectionSelect) {
                sectionSelect.innerHTML = '<option value="">All Sections</option>';
            }
            return;
        }

        try {
            const response = await fetch(`ajax_lesson_notes.php?action=get_sections&class_id=${classId}`);
            const data = await response.json();
            console.log('Sections response:', data);
            
            if (data.success) {
                const sectionSelect = document.getElementById(targetSelectId);
                if (sectionSelect) {
                    // Enable the dropdown
                    sectionSelect.disabled = false;
                    
                    // Store current value before clearing
                    const currentValue = sectionSelect.value;
                    
                    // Clear and rebuild options
                    sectionSelect.innerHTML = '<option value="">All Sections</option>';
                    
                    if (data.sections && data.sections.length > 0) {
                        data.sections.forEach(section => {
                            const option = document.createElement('option');
                            option.value = section.id;
                            option.textContent = section.section_name;
                            sectionSelect.appendChild(option);
                        });
                        
                        // Try to restore previous selection if it exists in new options
                        if (currentValue) {
                            const optionExists = Array.from(sectionSelect.options).some(opt => opt.value === currentValue);
                            if (optionExists) {
                                sectionSelect.value = currentValue;
                            }
                        }
                    }
                }
            } else {
                console.error('Error loading sections:', data.message);
                const sectionSelect = document.getElementById(targetSelectId);
                if (sectionSelect) {
                    sectionSelect.innerHTML = '<option value="">Error loading sections</option>';
                }
            }
        } catch (error) {
            console.error('Error loading sections:', error);
            const sectionSelect = document.getElementById(targetSelectId);
            if (sectionSelect) {
                sectionSelect.innerHTML = '<option value="">Network error</option>';
            }
        }
    }

    // Load subjects for a specific class
    async function loadSubjectsForClass(classId) {
        console.log('Loading subjects for class:', classId);
        if (!classId) {
            const subjectSelect = document.getElementById('subject_id');
            if (subjectSelect) {
                subjectSelect.disabled = true;
                subjectSelect.innerHTML = '<option value="">Select Subject</option>';
            }
            return;
        }

        try {
            const response = await fetch(`ajax_lesson_notes.php?action=get_class_subjects&class_id=${classId}`);
            const data = await response.json();
            console.log('Subjects response:', data);
            
            if (data.success) {
                const subjectSelect = document.getElementById('subject_id');
                if (subjectSelect) {
                    // Enable subject dropdown
                    subjectSelect.disabled = false;
                    
                    // Store current value before clearing
                    const currentValue = subjectSelect.value;
                    
                    subjectSelect.innerHTML = '<option value="">Select Subject</option>';
                    
                    if (data.subjects && data.subjects.length > 0) {
                        data.subjects.forEach(subject => {
                            const option = document.createElement('option');
                            option.value = subject.id;
                            option.textContent = subject.subject_name;
                            subjectSelect.appendChild(option);
                        });
                        
                        // Try to restore previous selection if it exists in new options
                        if (currentValue) {
                            const optionExists = Array.from(subjectSelect.options).some(opt => opt.value === currentValue);
                            if (optionExists) {
                                subjectSelect.value = currentValue;
                            }
                        }
                    } else {
                        subjectSelect.innerHTML = '<option value="" disabled>No subjects assigned for this class</option>';
                        subjectSelect.disabled = true;
                    }
                }
            } else {
                console.error('Error loading subjects:', data.message);
                const subjectSelect = document.getElementById('subject_id');
                if (subjectSelect) {
                    subjectSelect.innerHTML = '<option value="">Error loading subjects</option>';
                    subjectSelect.disabled = true;
                }
            }
        } catch (error) {
            console.error('Error loading subjects:', error);
            const subjectSelect = document.getElementById('subject_id');
            if (subjectSelect) {
                subjectSelect.innerHTML = '<option value="">Network error</option>';
                subjectSelect.disabled = true;
            }
        }
    }

    // View schedule/timetable - FIXED VERSION
    async function viewSchedule(classId, sectionId = 0, subjectId = 0) {
        try {
            console.log('Fetching schedule for:', { classId, sectionId, subjectId });
            
            const url = new URL('ajax_lesson_notes.php', window.location.origin);
            url.searchParams.append('action', 'get_schedule');
            url.searchParams.append('class_id', classId);
            if (sectionId && sectionId !== '0') {
                url.searchParams.append('section_id', sectionId);
            }
            if (subjectId && subjectId !== '0') {
                url.searchParams.append('subject_id', subjectId);
            }
            
            const response = await fetch(url);
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const data = await response.json();
            console.log('Schedule response:', data);
            
            if (data.success) {
                // Create or update modal
                createScheduleModal(data.html);
            } else {
                showNotification(data.message || 'Error loading schedule', 'error');
            }
        } catch (error) {
            console.error('Error loading schedule:', error);
            showNotification('Error loading schedule. Please try again.', 'error');
        }
    }

    // Create schedule modal
    function createScheduleModal(content) {
        // Remove existing modal if it exists
        const existingModal = document.getElementById('scheduleModal');
        if (existingModal) {
            existingModal.remove();
        }
        
        // Create new modal
        const scheduleModal = document.createElement('div');
        scheduleModal.id = 'scheduleModal';
        scheduleModal.className = 'fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50 hidden';
        scheduleModal.innerHTML = `
            <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-2/3 shadow-lg rounded-md bg-white">
                <div class="flex justify-between items-center border-b pb-3">
                    <h3 class="text-lg font-semibold text-gray-900">Timetable Schedule</h3>
                    <button type="button" class="text-gray-400 hover:text-gray-500 schedule-modal-close">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
                <div class="mt-4 max-h-96 overflow-y-auto p-2">
                    ${content}
                </div>
                <div class="mt-4 border-t pt-3 flex justify-end">
                    <button type="button" class="btn-secondary schedule-modal-close">
                        Close
                    </button>
                </div>
            </div>
        `;
        
        document.body.appendChild(scheduleModal);
        
        // Add event listeners to close buttons
        scheduleModal.querySelectorAll('.schedule-modal-close').forEach(btn => {
            btn.addEventListener('click', function() {
                scheduleModal.classList.add('hidden');
            });
        });
        
        // Close when clicking outside
        scheduleModal.addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.add('hidden');
            }
        });
        
        // Show modal
        scheduleModal.classList.remove('hidden');
    }

    // Handle form submission
    async function handleFormSubmit(e) {
        e.preventDefault();

        const form = e.target;
        const formData = new FormData(form);
        const isEdit = formData.has('lesson_id') && formData.get('lesson_id') !== '';
        
        formData.append('action', isEdit ? 'update_lesson' : 'create_lesson');

        const submitBtn = form.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;

        // Show loading state
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> ' + 
                            (isEdit ? 'Updating...' : 'Creating...');

        try {
            const response = await fetch('ajax_lesson_notes.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;

            if (data.success) {
                showNotification(data.message, 'success');
                if (isEdit) {
                    loadContent('view', formData.get('lesson_id'));
                } else if (data.lesson_id) {
                    loadContent('view', data.lesson_id);
                } else {
                    loadContent('list');
                }
            } else {
                showNotification(data.message, 'error');
            }
        } catch (error) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
            showNotification('Network error. Please try again.', 'error');
            console.error('Error:', error);
        }
    }

    // Show delete confirmation modal
    function showDeleteModal(lessonId) {
        deleteLessonId = lessonId;
        
        // Create or show delete modal
        let deleteModal = document.getElementById('deleteModal');
        if (!deleteModal) {
            deleteModal = document.createElement('div');
            deleteModal.id = 'deleteModal';
            deleteModal.className = 'fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50 hidden';
            deleteModal.innerHTML = `
                <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-1/3 shadow-lg rounded-md bg-white">
                    <div class="flex justify-between items-center border-b pb-3">
                        <h3 class="text-lg font-semibold text-gray-900">Delete Lesson Note</h3>
                        <button type="button" class="text-gray-400 hover:text-gray-500 delete-modal-close">
                            <i class="fas fa-times text-xl"></i>
                        </button>
                    </div>
                    <div class="mt-4">
                        <p>Are you sure you want to delete this lesson note? This action cannot be undone.</p>
                    </div>
                    <div class="mt-4 border-t pt-3 flex justify-end gap-3">
                        <button type="button" class="btn-secondary delete-modal-close">
                            Cancel
                        </button>
                        <button type="button" id="confirmDelete" class="btn-danger">
                            Delete
                        </button>
                    </div>
                </div>
            `;
            document.body.appendChild(deleteModal);
            
            // Add event listeners to close buttons
            deleteModal.querySelectorAll('.delete-modal-close').forEach(btn => {
                btn.addEventListener('click', function() {
                    deleteModal.classList.add('hidden');
                });
            });
            
            // Close when clicking outside
            deleteModal.addEventListener('click', function(e) {
                if (e.target === this) {
                    this.classList.add('hidden');
                }
            });
            
            // Re-attach event listener to confirm button
            const confirmBtn = document.getElementById('confirmDelete');
            if (confirmBtn) {
                confirmBtn.addEventListener('click', handleDeleteLesson);
            }
        }
        
        deleteModal.classList.remove('hidden');
    }

    // Handle delete lesson
    async function handleDeleteLesson() {
        if (!deleteLessonId) {
            const deleteModal = document.getElementById('deleteModal');
            if (deleteModal) {
                deleteModal.classList.add('hidden');
            }
            return;
        }

        const formData = new FormData();
        formData.append('action', 'delete_lesson');
        formData.append('lesson_id', deleteLessonId);

        const deleteBtn = document.getElementById('confirmDelete');
        const originalText = deleteBtn.innerHTML;
        
        deleteBtn.disabled = true;
        deleteBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Deleting...';

        try {
            const response = await fetch('ajax_lesson_notes.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            deleteBtn.disabled = false;
            deleteBtn.innerHTML = originalText;
            
            const deleteModal = document.getElementById('deleteModal');
            if (deleteModal) {
                deleteModal.classList.add('hidden');
            }
            
            if (data.success) {
                showNotification(data.message, 'success');
                loadContent('list');
            } else {
                showNotification(data.message, 'error');
            }
        } catch (error) {
            deleteBtn.disabled = false;
            deleteBtn.innerHTML = originalText;
            
            const deleteModal = document.getElementById('deleteModal');
            if (deleteModal) {
                deleteModal.classList.add('hidden');
            }
            
            showNotification('Network error. Please try again.', 'error');
            console.error('Error:', error);
        }
    }

    // Show notification
    function showNotification(message, type = 'info') {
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
        
        const notification = document.createElement('div');
        notification.className = `mb-4 p-4 rounded-lg border ${colors[type]} animate-fadeIn`;
        notification.innerHTML = `
            <div class="flex items-center">
                <i class="fas ${icons[type]} mr-2"></i>
                <span>${escapeHtml(message)}</span>
                <button onclick="this.parentElement.parentElement.remove()" class="ml-auto text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;
        
        notificationArea.innerHTML = '';
        notificationArea.appendChild(notification);

        // Auto-remove after 5 seconds
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, 5000);
    }

    // Escape HTML to prevent XSS
    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
});

// CSS for animations
const style = document.createElement('style');
style.textContent = `
    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .animate-fadeIn {
        animation: fadeIn 0.3s ease-out;
    }
    
    .fa-spinner {
        animation: spin 1s linear infinite;
    }
    
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
`;
document.head.appendChild(style);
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
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1.5rem;
    border-bottom: 1px solid #e5e7eb;
}

.modal-body {
    padding: 1.5rem;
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
    text-decoration: none;
    display: inline-flex;
    align-items: center;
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
    text-decoration: none;
    display: inline-flex;
    align-items: center;
}

.btn-secondary:hover {
    background-color: #4b5563;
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
</style>

<?php
include 'include/footer.php';
ob_end_flush();
?>