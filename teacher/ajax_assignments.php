<?php
ob_start();
session_start();
include 'include/header.php';
include '../config/conn.php';

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'teacher') {
    header('Location: ../portal_login.php');
    exit();
}

$teacher_id = $_SESSION['user_id'];
?>

<main class="main p-6">
    <!-- Page Header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8">
        <div>
            <h3 class="text-2xl md:text-3xl font-bold text-gray-900 dark:text-white">All Assignments</h3>
            <p class="text-gray-600 dark:text-gray-400 mt-2">Manage and track all your assignments</p>
        </div>
        <div class="flex gap-3 mt-4 md:mt-0">
            <a href="create_assignment.php" class="btn-primary flex items-center gap-2">
                <i class="fas fa-plus-circle"></i> Create New
            </a>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="dashboard-card">
            <div class="flex items-center justify-between p-6">
                <div>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mb-2">Total Assignments</p>
                    <h3 class="text-3xl font-bold text-gray-900 dark:text-white" id="totalAssignments">0</h3>
                </div>
                <div class="w-14 h-14 bg-blue-100 dark:bg-blue-900/30 rounded-full flex items-center justify-center">
                    <i class="fas fa-tasks text-blue-600 dark:text-blue-400 text-xl"></i>
                </div>
            </div>
        </div>

        <div class="dashboard-card">
            <div class="flex items-center justify-between p-6">
                <div>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mb-2">Pending Submissions</p>
                    <h3 class="text-3xl font-bold text-gray-900 dark:text-white" id="pendingSubmissions">0</h3>
                </div>
                <div class="w-14 h-14 bg-yellow-100 dark:bg-yellow-900/30 rounded-full flex items-center justify-center">
                    <i class="fas fa-clock text-yellow-600 dark:text-yellow-400 text-xl"></i>
                </div>
            </div>
        </div>

        <div class="dashboard-card">
            <div class="flex items-center justify-between p-6">
                <div>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mb-2">Submitted</p>
                    <h3 class="text-3xl font-bold text-gray-900 dark:text-white" id="submittedCount">0</h3>
                </div>
                <div class="w-14 h-14 bg-green-100 dark:bg-green-900/30 rounded-full flex items-center justify-center">
                    <i class="fas fa-check-circle text-green-600 dark:text-green-400 text-xl"></i>
                </div>
            </div>
        </div>

        <div class="dashboard-card">
            <div class="flex items-center justify-between p-6">
                <div>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mb-2">Past Due</p>
                    <h3 class="text-3xl font-bold text-gray-900 dark:text-white" id="pastDueCount">0</h3>
                </div>
                <div class="w-14 h-14 bg-red-100 dark:bg-red-900/30 rounded-full flex items-center justify-center">
                    <i class="fas fa-exclamation-triangle text-red-600 dark:text-red-400 text-xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Content Container -->
    <div id="contentContainer" class="space-y-6">
        <!-- Loading Spinner -->
        <div id="loadingSpinner" class="dashboard-card p-8">
            <div class="flex flex-col items-center justify-center">
                <div class="relative mb-6">
                    <div class="w-20 h-20 border-4 border-blue-100 rounded-full"></div>
                    <div class="absolute top-0 left-0 w-20 h-20 border-4 border-blue-600 border-t-transparent rounded-full animate-spin"></div>
                </div>
                <h3 class="text-lg font-medium text-gray-700 dark:text-gray-300 mb-2">Loading Assignments</h3>
                <p class="text-gray-500 dark:text-gray-400 text-center max-w-md">Fetching your assignments and statistics...</p>
            </div>
        </div>
    </div>
</main>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="modal">
    <div class="modal-content max-w-md">
        <div class="modal-header">
            <h3 class="text-lg font-bold text-gray-900 dark:text-white">Confirm Delete</h3>
            <button onclick="closeModal('deleteModal')" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <div class="flex items-center mb-4">
                <div class="bg-red-100 dark:bg-red-900/30 p-3 rounded-full mr-4">
                    <i class="fas fa-exclamation-triangle text-red-600 dark:text-red-400 text-xl"></i>
                </div>
                <div>
                    <h4 class="font-medium text-gray-900 dark:text-white">Delete Assignment</h4>
                    <p class="text-gray-600 dark:text-gray-400">Are you sure you want to delete this assignment?</p>
                    <p class="text-sm text-red-600 dark:text-red-400 mt-1">This action cannot be undone.</p>
                </div>
            </div>
            <div class="flex justify-end gap-3 pt-4 border-t border-gray-200 dark:border-gray-700">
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

<script>
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM loaded - initializing assignments');
    
    // Initialize assignments
    initializeAssignments();
    
    console.log('Assignments initialized');
});

// Global variables
let deleteAssignmentId = null;

// Modal functions
function openModal(modalId) {
    console.log('Opening modal:', modalId);
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
    }
}

function closeModal(modalId) {
    console.log('Closing modal:', modalId);
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('active');
        document.body.style.overflow = 'auto';
    }
}

// Initialize assignments - SIMPLIFIED VERSION
function initializeAssignments() {
    console.log('Initializing assignments...');
    
    const contentContainer = document.getElementById('contentContainer');
    const loadingSpinner = document.getElementById('loadingSpinner');
    
    if (!contentContainer) {
        console.error('Content container not found');
        return;
    }
    
    // Show loading spinner
    if (loadingSpinner) {
        loadingSpinner.classList.remove('hidden');
    }
    
    // First, check if AJAX file is accessible
    checkAJAX();
}

// Check if AJAX file is accessible
function checkAJAX() {
    console.log('Checking AJAX accessibility...');
    
    fetch('ajax_assignments.php?action=get_teacher_data')
        .then(response => {
            console.log('Response status:', response.status);
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            console.log('AJAX check response:', data);
            if (data.success) {
                // Now load assignments
                loadAssignments();
            } else {
                throw new Error('AJAX returned error: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Error checking AJAX:', error);
            showStaticFallback();
        });
}

// Load assignments
function loadAssignments() {
    console.log('Loading assignments...');
    
    const contentContainer = document.getElementById('contentContainer');
    const loadingSpinner = document.getElementById('loadingSpinner');
    
    // First load teacher data
    fetch('ajax_assignments.php?action=get_teacher_data')
        .then(response => response.json())
        .then(teacherData => {
            if (!teacherData.success) {
                throw new Error('Failed to load teacher data');
            }
            
            // Then load assignments
            return fetch('ajax_assignments.php?action=get_recent_assignments')
                .then(response => response.json())
                .then(assignmentsData => {
                    return { teacherData, assignmentsData };
                });
        })
        .then(data => {
            console.log('All data loaded:', data);
            
            if (loadingSpinner) {
                loadingSpinner.classList.add('hidden');
            }
            
            const html = buildAssignmentsPage(data.teacherData, data.assignmentsData);
            contentContainer.innerHTML = html;
            
            // Add event listeners
            setTimeout(() => {
                addAssignmentsEventListeners();
                console.log('Assignments event listeners added');
            }, 100);
            
            // Load stats
            loadStats();
            
        })
        .catch(error => {
            console.error('Error loading assignments:', error);
            
            if (loadingSpinner) {
                loadingSpinner.classList.add('hidden');
            }
            
            contentContainer.innerHTML = `
                <div class="dashboard-card p-8">
                    <div class="flex flex-col items-center justify-center text-center">
                        <div class="w-16 h-16 bg-red-100 dark:bg-red-900/30 rounded-full flex items-center justify-center mb-4">
                            <i class="fas fa-exclamation-triangle text-red-600 dark:text-red-400 text-2xl"></i>
                        </div>
                        <h3 class="text-lg font-medium text-gray-700 dark:text-gray-300 mb-2">Error Loading Assignments</h3>
                        <p class="text-gray-500 dark:text-gray-400 mb-4">Please check:</p>
                        <ul class="text-sm text-gray-500 dark:text-gray-400 text-left mb-6">
                            <li>1. Is <code>ajax_assignments.php</code> in the same directory?</li>
                            <li>2. Check browser console for detailed errors</li>
                            <li>3. Verify PHP session is working</li>
                        </ul>
                        <div class="flex gap-3">
                            <button onclick="initializeAssignments()" class="btn-primary">
                                <i class="fas fa-redo mr-2"></i> Try Again
                            </button>
                            <button onclick="location.reload()" class="btn-secondary">
                                <i class="fas fa-sync mr-2"></i> Reload Page
                            </button>
                        </div>
                    </div>
                </div>
            `;
        });
}

// Load stats
function loadStats() {
    // You'll need to add a get_stats action to your ajax_assignments.php
    // For now, we'll use placeholder stats
    document.getElementById('totalAssignments').textContent = '0';
    document.getElementById('pendingSubmissions').textContent = '0';
    document.getElementById('submittedCount').textContent = '0';
    document.getElementById('pastDueCount').textContent = '0';
}

// Build assignments page HTML
function buildAssignmentsPage(teacherData, assignmentsData) {
    console.log('Building assignments page...');
    
    // Build class options
    let classOptions = '<option value="0">All Classes</option>';
    if (teacherData.classes && Array.isArray(teacherData.classes)) {
        teacherData.classes.forEach(cls => {
            classOptions += `<option value="${cls.id}">${escapeHtml(cls.class_name)}</option>`;
        });
    }
    
    // Build assignments HTML
    let assignmentsHTML = '';
    if (assignmentsData.success && assignmentsData.html) {
        // Use the HTML from AJAX response
        assignmentsHTML = assignmentsData.html;
    } else {
        assignmentsHTML = `
            <div class="dashboard-card p-12 text-center">
                <div class="text-blue-400 text-6xl mb-3">
                    <i class="fas fa-tasks"></i>
                </div>
                <h3 class="text-lg font-medium text-gray-600 dark:text-gray-300 mb-2">No Assignments Found</h3>
                <p class="text-gray-500 dark:text-gray-400">Try creating a new assignment.</p>
                <a href="create_assignment.php" class="btn-primary mt-4 inline-block">
                    <i class="fas fa-plus-circle mr-2"></i> Create New Assignment
                </a>
            </div>
        `;
    }
    
    return `
        <!-- Simple Filters -->
        <div class="dashboard-card p-6 mb-6">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-200 mb-4">Filter Assignments</h3>
            <div class="flex flex-col sm:flex-row gap-4 items-center">
                <select id="classFilter" class="search-bar">
                    ${classOptions}
                </select>
                <input 
                    type="text" 
                    id="searchInput" 
                    placeholder="Search assignments..." 
                    class="search-bar"
                >
                <button onclick="filterAssignments()" class="btn-primary">
                    <i class="fas fa-filter"></i> Filter
                </button>
                <button onclick="clearFilters()" class="btn-secondary">
                    <i class="fas fa-redo"></i> Clear
                </button>
            </div>
        </div>
        
        <!-- Assignments Container -->
        <div id="assignmentsContainer">
            ${assignmentsHTML}
        </div>
    `;
}

// Show static fallback if AJAX fails
function showStaticFallback() {
    const contentContainer = document.getElementById('contentContainer');
    const loadingSpinner = document.getElementById('loadingSpinner');
    
    if (loadingSpinner) {
        loadingSpinner.classList.add('hidden');
    }
    
    contentContainer.innerHTML = `
        <div class="dashboard-card p-6 mb-6">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-200 mb-4">Assignments</h3>
            <div class="text-center py-8">
                <div class="text-yellow-400 text-5xl mb-4">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <h3 class="text-lg font-medium text-gray-600 mb-2">AJAX Connection Issue</h3>
                <p class="text-gray-500 mb-6">The assignments system cannot connect to the server.</p>
                <div class="space-y-3">
                    <a href="create_assignment.php" class="btn-primary block">
                        <i class="fas fa-plus-circle mr-2"></i> Create New Assignment
                    </a>
                    <button onclick="initializeAssignments()" class="btn-secondary">
                        <i class="fas fa-redo mr-2"></i> Retry Connection
                    </button>
                </div>
            </div>
        </div>
    `;
}

// Filter assignments (simplified)
function filterAssignments() {
    const classId = document.getElementById('classFilter').value;
    const search = document.getElementById('searchInput').value;
    
    showAlert('Filter functionality will be implemented soon', 'info');
}

// Clear filters
function clearFilters() {
    document.getElementById('classFilter').value = '0';
    document.getElementById('searchInput').value = '';
    showAlert('Filters cleared', 'info');
}

// Add event listeners
function addAssignmentsEventListeners() {
    console.log('Adding assignments event listeners...');
    
    // Delete buttons
    document.querySelectorAll('.delete-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const assignmentId = this.getAttribute('data-assignment-id');
            showDeleteModal(assignmentId);
        });
    });
    
    // Delete modal button
    const confirmDeleteBtn = document.getElementById('confirmDelete');
    if (confirmDeleteBtn) {
        confirmDeleteBtn.addEventListener('click', handleDeleteAssignment);
    }
    
    console.log('Event listeners added');
}

// Show delete confirmation modal
function showDeleteModal(assignmentId) {
    console.log('Showing delete modal for assignment ID:', assignmentId);
    deleteAssignmentId = assignmentId;
    openModal('deleteModal');
}

// Handle delete assignment
async function handleDeleteAssignment() {
    if (!deleteAssignmentId) {
        console.error('No assignment ID to delete');
        return;
    }

    console.log('Deleting assignment ID:', deleteAssignmentId);
    
    // Disable delete button
    const deleteBtn = document.getElementById('confirmDelete');
    const originalText = deleteBtn.innerHTML;
    deleteBtn.disabled = true;
    deleteBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Deleting...';

    try {
        const formData = new FormData();
        formData.append('action', 'delete_assignment');
        formData.append('assignment_id', deleteAssignmentId);

        const response = await fetch('ajax_assignments.php', {
            method: 'POST',
            body: formData
        });

        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        const data = await response.json();
        closeModal('deleteModal');
        
        if (data.success) {
            showAlert(data.message, 'success');
            // Reload assignments
            setTimeout(() => {
                initializeAssignments();
            }, 1000);
        } else {
            showAlert(data.message, 'error');
        }
    } catch (error) {
        console.error('Error deleting assignment:', error);
        closeModal('deleteModal');
        showAlert('Network error. Please try again.', 'error');
    } finally {
        if (deleteBtn) {
            deleteBtn.disabled = false;
            deleteBtn.innerHTML = originalText;
        }
    }
}

// Show alert notification
function showAlert(message, type = 'info') {
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 z-50 p-4 rounded-lg shadow-lg text-white ${
        type === 'success' ? 'bg-green-500' : 
        type === 'error' ? 'bg-red-500' : 
        type === 'warning' ? 'bg-yellow-500' : 
        'bg-blue-500'
    }`;
    
    notification.innerHTML = `
        <div class="flex items-center">
            <i class="fas ${type === 'success' ? 'fa-check-circle' : 
                          type === 'error' ? 'fa-exclamation-circle' : 
                          type === 'warning' ? 'fa-exclamation-triangle' : 
                          'fa-info-circle'} mr-2"></i>
            <span>${escapeHtml(message)}</span>
        </div>
    `;
    
    document.body.appendChild(notification);
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        notification.remove();
    }, 5000);
}

// Helper function to escape HTML
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Close modal when clicking outside
document.querySelectorAll('.modal').forEach(modal => {
    modal.addEventListener('click', function(e) {
        if (e.target === this) {
            closeModal(this.id);
        }
    });
});

// Make functions available globally
window.showDeleteModal = showDeleteModal;
window.closeModal = closeModal;
window.initializeAssignments = initializeAssignments;
window.showAlert = showAlert;
</script>

<style>
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

#contentContainer > div:not(#loadingSpinner) {
    animation: fadeIn 0.5s ease-out;
}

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
    max-width: 500px;
}

.dark .modal-content {
    background-color: #1f2937;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1.5rem;
    border-bottom: 1px solid #e5e7eb;
}

.dark .modal-header {
    border-bottom-color: #374151;
}

.modal-body {
    padding: 1.5rem;
}

.btn-primary {
    background-color: #3b82f6;
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 0.375rem;
    font-weight: 500;
    border: none;
    cursor: pointer;
    transition: background-color 0.2s;
}

.btn-primary:hover {
    background-color: #2563eb;
}

.btn-secondary {
    background-color: #6b7280;
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 0.375rem;
    font-weight: 500;
    border: none;
    cursor: pointer;
    transition: background-color 0.2s;
}

.btn-secondary:hover {
    background-color: #4b5563;
}

.search-bar {
    padding: 0.5rem 0.75rem;
    border: 1px solid #d1d5db;
    border-radius: 0.375rem;
    background-color: white;
    width: 100%;
}

.dark .search-bar {
    background-color: #374151;
    border-color: #4b5563;
    color: white;
}

.dashboard-card {
    background-color: white;
    border-radius: 0.5rem;
    padding: 1.5rem;
    box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
}

.dark .dashboard-card {
    background-color: #374151;
}
</style>

<?php
include 'include/footer.php';
ob_end_flush();
?>