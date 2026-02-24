<?php
ob_start();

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
            <button onclick="exportAssignments()" class="btn-secondary flex items-center gap-2">
                <i class="fas fa-download"></i> Export
            </button>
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

    <!-- Content Container with AJAX Loading -->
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
    <div class="modal-content max-w-lg">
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

<!-- Bulk Delete Modal -->
<div id="bulkDeleteModal" class="modal">
    <div class="modal-content max-w-lg">
        <div class="modal-header">
            <h3 class="text-lg font-bold text-gray-900 dark:text-white">Confirm Bulk Delete</h3>
            <button onclick="closeModal('bulkDeleteModal')" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <div class="flex items-center mb-4">
                <div class="bg-red-100 dark:bg-red-900/30 p-3 rounded-full mr-4">
                    <i class="fas fa-exclamation-triangle text-red-600 dark:text-red-400 text-xl"></i>
                </div>
                <div>
                    <h4 class="font-medium text-gray-900 dark:text-white">Delete <span id="bulkDeleteCount">0</span> Assignments</h4>
                    <p class="text-gray-600 dark:text-gray-400">Are you sure you want to delete the selected assignments?</p>
                    <p class="text-sm text-red-600 dark:text-red-400 mt-1">This action cannot be undone.</p>
                </div>
            </div>
            <div class="flex justify-end gap-3 pt-4 border-t border-gray-200 dark:border-gray-700">
                <button type="button" onclick="closeModal('bulkDeleteModal')" class="btn-secondary">
                    Cancel
                </button>
                <button id="confirmBulkDelete" class="btn-primary bg-red-600 hover:bg-red-700">
                    <i class="fas fa-trash mr-2"></i> Delete Selected
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Export Modal -->
<div id="exportModal" class="modal">
    <div class="modal-content max-w-lg">
        <div class="modal-header">
            <h3 class="text-lg font-bold text-gray-900 dark:text-white">Export Assignments</h3>
            <button onclick="closeModal('exportModal')" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <form id="exportForm" class="space-y-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">Export Format</label>
                    <div class="grid grid-cols-2 gap-4">
                        <label class="export-format-card">
                            <input type="radio" name="format" value="csv" class="sr-only peer" checked>
                            <div class="p-4 border-2 border-gray-300 dark:border-gray-600 rounded-lg peer-checked:border-blue-500 peer-checked:bg-blue-50 dark:peer-checked:bg-blue-900/20">
                                <div class="flex items-center justify-center mb-3">
                                    <i class="fas fa-file-csv text-3xl text-green-600 dark:text-green-400"></i>
                                </div>
                                <div class="text-center">
                                    <div class="font-medium text-gray-900 dark:text-white">CSV</div>
                                    <div class="text-sm text-gray-500 dark:text-gray-400">Excel format</div>
                                </div>
                            </div>
                        </label>
                        <label class="export-format-card">
                            <input type="radio" name="format" value="pdf" class="sr-only peer">
                            <div class="p-4 border-2 border-gray-300 dark:border-gray-600 rounded-lg peer-checked:border-blue-500 peer-checked:bg-blue-50 dark:peer-checked:bg-blue-900/20">
                                <div class="flex items-center justify-center mb-3">
                                    <i class="fas fa-file-pdf text-3xl text-red-600 dark:text-red-400"></i>
                                </div>
                                <div class="text-center">
                                    <div class="font-medium text-gray-900 dark:text-white">PDF</div>
                                    <div class="text-sm text-gray-500 dark:text-gray-400">Document format</div>
                                </div>
                            </div>
                        </label>
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">Include Details</label>
                    <div class="space-y-3">
                        <label class="flex items-center">
                            <input type="checkbox" name="include_submissions" class="h-4 w-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                            <span class="ml-3 text-gray-700 dark:text-gray-300">Submission counts</span>
                        </label>
                        <label class="flex items-center">
                            <input type="checkbox" name="include_grades" class="h-4 w-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                            <span class="ml-3 text-gray-700 dark:text-gray-300">Average grades</span>
                        </label>
                        <label class="flex items-center">
                            <input type="checkbox" name="include_students" class="h-4 w-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                            <span class="ml-3 text-gray-700 dark:text-gray-300">Student lists</span>
                        </label>
                    </div>
                </div>
                
                <div class="pt-4 border-t border-gray-200 dark:border-gray-700">
                    <button type="submit" class="btn-primary w-full flex items-center justify-center gap-2">
                        <i class="fas fa-download"></i> Export Now
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM loaded - initializing assignments');
    initializeAssignments();
});

// Global variables
let deleteAssignmentId = null;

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

// Initialize assignments
function initializeAssignments() {
    const contentContainer = document.getElementById('contentContainer');
    const loadingSpinner = document.getElementById('loadingSpinner');
    
    if (!contentContainer) return;
    
    if (loadingSpinner) {
        loadingSpinner.classList.remove('hidden');
    }
    
    // Load all content
    loadAssignmentsContent();
}

// Load assignments content
async function loadAssignmentsContent() {
    const contentContainer = document.getElementById('contentContainer');
    const loadingSpinner = document.getElementById('loadingSpinner');
    
    try {
        // Load teacher data and assignments
        const [teacherDataRes, assignmentsRes] = await Promise.all([
            fetch('ajax_assignments_handler.php?action=get_teacher_data').then(r => r.json()),
            fetch('ajax_assignments_handler.php?action=get_assignments').then(r => r.json())
        ]);
        
        console.log('Data loaded:', { teacherData: teacherDataRes, assignments: assignmentsRes });
        
        if (loadingSpinner) {
            loadingSpinner.classList.add('hidden');
        }
        
        if (teacherDataRes.success && assignmentsRes.success) {
            const html = buildAssignmentsPage(teacherDataRes, assignmentsRes);
            contentContainer.innerHTML = html;
            
            // Update stats
            updateAssignmentStats(assignmentsRes.stats);
            
            // Add event listeners
            setTimeout(() => {
                addAssignmentsEventListeners();
            }, 100);
        } else {
            throw new Error(teacherDataRes.message || assignmentsRes.message || 'Failed to load data');
        }
        
    } catch (error) {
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
                    <h3 class="text-lg font-medium text-gray-700 dark:text-gray-300 mb-2">Unable to Load Assignments</h3>
                    <p class="text-gray-500 dark:text-gray-400 mb-4">Error: ${escapeHtml(error.message)}</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mb-6">
                        Please check if the database tables exist and you have proper permissions.
                    </p>
                    <button onclick="initializeAssignments()" class="btn-primary">
                        <i class="fas fa-redo mr-2"></i> Try Again
                    </button>
                </div>
            </div>
        `;
    }
}

// Build assignments page HTML
function buildAssignmentsPage(teacherData, assignmentsData) {
    // Build class options
    let classOptions = '<option value="0">All Classes</option>';
    if (teacherData.classes && Array.isArray(teacherData.classes)) {
        teacherData.classes.forEach(cls => {
            classOptions += `<option value="${cls.id}">${escapeHtml(cls.name)}</option>`;
        });
    }
    
    // Build section options
    let sectionOptions = '<option value="0">All Sections</option>';
    if (teacherData.sections && Array.isArray(teacherData.sections)) {
        teacherData.sections.forEach(sec => {
            sectionOptions += `<option value="${sec.id}">${escapeHtml(sec.name)}</option>`;
        });
    }
    
    // Build subject options
    let subjectOptions = '<option value="0">All Subjects</option>';
    if (teacherData.subjects && Array.isArray(teacherData.subjects)) {
        teacherData.subjects.forEach(sub => {
            subjectOptions += `<option value="${sub.id}">${escapeHtml(sub.name)}</option>`;
        });
    }
    
    // Build assignments HTML
    let assignmentsHTML = '';
    if (assignmentsData.assignments && Array.isArray(assignmentsData.assignments)) {
        if (assignmentsData.assignments.length > 0) {
            assignmentsData.assignments.forEach(assignment => {
                assignmentsHTML += createAssignmentCard(assignment);
            });
        } else {
            assignmentsHTML = `
                <div class="dashboard-card p-12 text-center">
                    <div class="text-blue-400 text-6xl mb-3">
                        <i class="fas fa-tasks"></i>
                    </div>
                    <h3 class="text-lg font-medium text-gray-600 dark:text-gray-300 mb-2">No Assignments Found</h3>
                    <p class="text-gray-500 dark:text-gray-400">You haven't created any assignments yet.</p>
                    <a href="create_assignment.php" class="btn-primary mt-4 inline-block">
                        <i class="fas fa-plus-circle mr-2"></i> Create New Assignment
                    </a>
                </div>
            `;
        }
    } else {
        assignmentsHTML = `
            <div class="dashboard-card p-12 text-center">
                <div class="text-yellow-400 text-6xl mb-3">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <h3 class="text-lg font-medium text-gray-600 dark:text-gray-300 mb-2">No Assignment Data</h3>
                <p class="text-gray-500 dark:text-gray-400">Unable to load assignment data from database.</p>
            </div>
        `;
    }
    
    return `
        <!-- Filters Section -->
        <div class="dashboard-card p-6 mb-6">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-200 mb-4">Filter Assignments</h3>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Class</label>
                    <select id="classFilter" class="search-bar w-full">
                        ${classOptions}
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Section</label>
                    <select id="sectionFilter" class="search-bar w-full">
                        ${sectionOptions}
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Subject</label>
                    <select id="subjectFilter" class="search-bar w-full">
                        ${subjectOptions}
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Status</label>
                    <select id="statusFilter" class="search-bar w-full">
                        <option value="all">All Assignments</option>
                        <option value="active">Active</option>
                        <option value="past_due">Past Due</option>
                    </select>
                </div>
            </div>
            
            <div class="flex flex-col sm:flex-row justify-between items-center gap-4">
                <div class="flex gap-3 w-full sm:w-auto">
                    <button onclick="applyFilters()" class="btn-primary flex items-center gap-2">
                        <i class="fas fa-filter"></i> Apply Filters
                    </button>
                    <button onclick="clearFilters()" class="btn-secondary flex items-center gap-2">
                        <i class="fas fa-redo"></i> Clear
                    </button>
                </div>
                
                <div class="relative w-full sm:w-auto">
                    <input 
                        type="text" 
                        id="searchInput" 
                        placeholder="Search assignments..." 
                        class="search-bar w-full pl-10"
                    >
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="fas fa-search text-gray-400"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Assignments Container -->
        <div id="assignmentsContainer" class="space-y-4">
            ${assignmentsHTML}
        </div>
    `;
}

// Create assignment card HTML
function createAssignmentCard(assignment) {
    const statusClass = assignment.status === 'past_due' ? 
        'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300' :
        'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300';
    
    const statusText = assignment.status === 'past_due' ? 'Past Due' : 'Active';
    
    const dueDate = new Date(assignment.due_date).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
    
    return `
        <div class="dashboard-card p-6">
            <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                <div class="flex-1">
                    <div class="flex items-start gap-4 mb-4">
                        <div class="w-10 h-10 bg-blue-100 dark:bg-blue-900/30 rounded-lg flex items-center justify-center">
                            <i class="fas fa-file-alt text-blue-600 dark:text-blue-400"></i>
                        </div>
                        <div class="flex-1">
                            <div class="flex items-center gap-3 mb-2">
                                <h4 class="font-bold text-gray-900 dark:text-white text-lg">${escapeHtml(assignment.title)}</h4>
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium ${statusClass}">
                                    <i class="fas fa-circle text-xs mr-1"></i> ${statusText}
                                </span>
                            </div>
                            <p class="text-sm text-gray-600 dark:text-gray-400 mb-3">
                                ${escapeHtml(assignment.subject_name)} • ${escapeHtml(assignment.class_name)} ${escapeHtml(assignment.section_name)}
                            </p>
                            
                            <p class="text-gray-600 dark:text-gray-300 mb-4">${escapeHtml(assignment.description || 'No description provided.')}</p>
                            
                            <div class="flex flex-wrap gap-2">
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300">
                                    <i class="fas fa-calendar-alt mr-1"></i> Due: ${dueDate}
                                </span>
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300">
                                    <i class="fas fa-users mr-1"></i> ${assignment.total_students || 0} students
                                </span>
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium ${assignment.submitted_count > 0 ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300' : 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300'}">
                                    <i class="fas fa-paper-plane mr-1"></i> ${assignment.submitted_count || 0} submitted
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="flex gap-2">
                    <a href="view_assignment.php?id=${assignment.id}" class="btn-secondary flex items-center gap-2">
                        <i class="fas fa-eye"></i> View
                    </a>
                    <a href="edit_assignment.php?id=${assignment.id}" class="btn-secondary flex items-center gap-2">
                        <i class="fas fa-edit"></i> Edit
                    </a>
                    <button class="btn-secondary delete-btn flex items-center gap-2" data-assignment-id="${assignment.id}">
                        <i class="fas fa-trash"></i> Delete
                    </button>
                </div>
            </div>
        </div>
    `;
}

// Update assignment stats
function updateAssignmentStats(stats) {
    if (stats) {
        document.getElementById('totalAssignments').textContent = stats.total_assignments || 0;
        document.getElementById('pendingSubmissions').textContent = '0'; // You'll need to calculate this
        document.getElementById('submittedCount').textContent = '0'; // You'll need to calculate this
        document.getElementById('pastDueCount').textContent = stats.past_due_assignments || 0;
    }
}

// Add event listeners
function addAssignmentsEventListeners() {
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
}

// Apply filters
function applyFilters() {
    const classId = document.getElementById('classFilter').value;
    const sectionId = document.getElementById('sectionFilter').value;
    const subjectId = document.getElementById('subjectFilter').value;
    const status = document.getElementById('statusFilter').value;
    const search = document.getElementById('searchInput').value;
    
    // Build query string
    const params = new URLSearchParams();
    if (classId !== '0') params.append('class_id', classId);
    if (sectionId !== '0') params.append('section_id', sectionId);
    if (subjectId !== '0') params.append('subject_id', subjectId);
    if (status !== 'all') params.append('status', status);
    if (search) params.append('search', search);
    
    // Reload assignments with filters
    loadAssignmentsWithFilters(params.toString());
}

function loadAssignmentsWithFilters(queryString = '') {
    const contentContainer = document.getElementById('assignmentsContainer');
    contentContainer.innerHTML = `
        <div class="dashboard-card p-8 text-center">
            <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
            <p class="mt-2 text-gray-600 dark:text-gray-400">Loading filtered assignments...</p>
        </div>
    `;
    
    fetch(`ajax_assignments_handler.php?action=get_assignments&${queryString}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.assignments) {
                let assignmentsHTML = '';
                if (data.assignments.length > 0) {
                    data.assignments.forEach(assignment => {
                        assignmentsHTML += createAssignmentCard(assignment);
                    });
                } else {
                    assignmentsHTML = `
                        <div class="dashboard-card p-12 text-center">
                            <div class="text-blue-400 text-6xl mb-3">
                                <i class="fas fa-tasks"></i>
                            </div>
                            <h3 class="text-lg font-medium text-gray-600 dark:text-gray-300 mb-2">No Assignments Found</h3>
                            <p class="text-gray-500 dark:text-gray-400">Try adjusting your filters.</p>
                        </div>
                    `;
                }
                contentContainer.innerHTML = assignmentsHTML;
                
                // Re-add event listeners
                setTimeout(() => {
                    addAssignmentsEventListeners();
                }, 100);
            } else {
                contentContainer.innerHTML = `
                    <div class="dashboard-card p-6 text-center">
                        <div class="text-red-400 text-5xl mb-4">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <p class="text-gray-600 dark:text-gray-400">${data.message || 'Error loading filtered assignments'}</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error loading filtered assignments:', error);
            contentContainer.innerHTML = `
                <div class="dashboard-card p-6 text-center">
                    <div class="text-red-400 text-5xl mb-4">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <p class="text-gray-600 dark:text-gray-400">Network error. Please try again.</p>
                </div>
            `;
        });
}

// Clear filters
function clearFilters() {
    document.getElementById('classFilter').value = '0';
    document.getElementById('sectionFilter').value = '0';
    document.getElementById('subjectFilter').value = '0';
    document.getElementById('statusFilter').value = 'all';
    document.getElementById('searchInput').value = '';
    
    // Reload all assignments
    loadAssignmentsWithFilters();
}

// Show delete confirmation modal
function showDeleteModal(assignmentId) {
    deleteAssignmentId = assignmentId;
    openModal('deleteModal');
}

// Handle delete assignment
async function handleDeleteAssignment() {
    if (!deleteAssignmentId) return;

    const deleteBtn = document.getElementById('confirmDelete');
    const originalText = deleteBtn.innerHTML;
    deleteBtn.disabled = true;
    deleteBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Deleting...';

    try {
        const formData = new FormData();
        formData.append('action', 'delete_assignment');
        formData.append('assignment_id', deleteAssignmentId);

        const response = await fetch('ajax_assignments_handler.php', {
            method: 'POST',
            body: formData
        });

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
        deleteBtn.disabled = false;
        deleteBtn.innerHTML = originalText;
    }
}

// Show alert notification
function showAlert(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 z-50 p-4 rounded-lg shadow-lg text-white ${
        type === 'success' ? 'bg-green-500' : 
        type === 'error' ? 'bg-red-500' : 
        'bg-blue-500'
    }`;
    
    notification.innerHTML = `
        <div class="flex items-center">
            <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'} mr-2"></i>
            <span>${escapeHtml(message)}</span>
        </div>
    `;
    
    document.body.appendChild(notification);
    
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
window.applyFilters = applyFilters;
window.clearFilters = clearFilters;
window.showAlert = showAlert;
</script>

<style>
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

@keyframes slideInRight {
    from { transform: translateX(100%); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
}

@keyframes slideOutRight {
    from { transform: translateX(0); opacity: 1; }
    to { transform: translateX(100%); opacity: 0; }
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
   
}

.dark .dashboard-card {
    background-color: #374151;
}

.export-format-card {
    cursor: pointer;
}

.export-format-card input:checked + div {
    border-color: #3b82f6;
    background-color: #eff6ff;
}

.dark .export-format-card input:checked + div {
    background-color: #1e40af;
    border-color: #60a5fa;
}
</style>

<?php
include 'include/footer.php';
ob_end_flush();
?>