<?php
ob_start();
include 'include/header.php';
include '../config/conn.php';

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'teacher') {
    header('Location: login.php');
    exit();
}

$teacher_id = $_SESSION['user_id'];
?>

<main class="main p-6">
    <!-- Page Header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8">
        <div>
            <h3 class="text-2xl md:text-3xl font-bold text-gray-900 dark:text-white">Leave History</h3>
            <p class="text-gray-600 dark:text-gray-400 mt-2">View and manage your leave applications</p>
        </div>
        <div class="flex gap-3 mt-4 md:mt-0">
            <a href="leave.php" class="btn-primary flex items-center gap-2">
                <i class="fas fa-plus"></i> Apply for Leave
            </a>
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
                <h3 class="text-lg font-medium text-gray-700 dark:text-gray-300 mb-2">Loading Leave History</h3>
                <p class="text-gray-500 dark:text-gray-400 text-center max-w-md">Fetching your leave applications...</p>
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
                    <h4 class="font-medium text-gray-900 dark:text-white">Delete Leave Application</h4>
                    <p class="text-gray-600 dark:text-gray-400">Are you sure you want to delete this leave application?</p>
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

<!-- Reason View Modal -->
<div id="reasonModal" class="modal">
    <div class="modal-content max-w-lg">
        <div class="modal-header">
            <h3 class="text-lg font-bold text-gray-900 dark:text-white">Leave Reason</h3>
            <button onclick="closeModal('reasonModal')" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <div id="reasonContent" class="p-4 bg-gray-50 dark:bg-gray-800 rounded-lg whitespace-pre-line"></div>
            <div class="flex justify-end pt-4 border-t border-gray-200 dark:border-gray-700">
                <button type="button" onclick="closeModal('reasonModal')" class="btn-secondary">
                    Close
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM loaded - initializing leave history');
    
    // Initialize leave history
    initializeLeaveHistory();
    
    console.log('Leave history initialized');
});

// Global variables
let deleteLeaveId = null;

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

// Initialize leave history
function initializeLeaveHistory() {
    console.log('Initializing leave history...');
    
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
    
    // Load initial content
    loadLeaveHistory();
}

// Load leave history with current filters
async function loadLeaveHistory(filters = {}) {
    console.log('Loading leave history with filters:', filters);
    
    const contentContainer = document.getElementById('contentContainer');
    const loadingSpinner = document.getElementById('loadingSpinner');
    
    try {
        // Load filters first
        const filtersRes = await fetch('ajax_leave_history.php?action=get_filters');
        const filtersData = await filtersRes.json();
        
        // Load data with current filters
        const formData = new FormData();
        formData.append('action', 'get_data');
        formData.append('status', filters.status || 'all');
        formData.append('year', filters.year || new Date().getFullYear());
        formData.append('month', filters.month || 0);
        formData.append('search', filters.search || '');
        
        const dataRes = await fetch('ajax_leave_history.php', {
            method: 'POST',
            body: formData
        });
        const data = await dataRes.json();
        
        console.log('Leave history data loaded:', data.success);
        
        if (loadingSpinner) {
            loadingSpinner.classList.add('hidden');
        }
        
        if (data.success && filtersData.success) {
            const html = buildLeaveHistoryPage(filtersData, data, filters);
            contentContainer.innerHTML = html;
            
            // Add event listeners
            setTimeout(() => {
                addLeaveHistoryEventListeners();
                console.log('Leave history event listeners added');
            }, 100);
        } else {
            throw new Error('Failed to load data');
        }
        
    } catch (error) {
        console.error('Error loading leave history:', error);
        
        if (loadingSpinner) {
            loadingSpinner.classList.add('hidden');
        }
        
        contentContainer.innerHTML = `
            <div class="dashboard-card p-8">
                <div class="flex flex-col items-center justify-center text-center">
                    <div class="w-16 h-16 bg-red-100 dark:bg-red-900/30 rounded-full flex items-center justify-center mb-4">
                        <i class="fas fa-exclamation-triangle text-red-600 dark:text-red-400 text-2xl"></i>
                    </div>
                    <h3 class="text-lg font-medium text-gray-700 dark:text-gray-300 mb-2">Unable to Load Leave History</h3>
                    <p class="text-gray-500 dark:text-gray-400 mb-6">${escapeHtml(error.message || 'Please try again later.')}</p>
                    <button onclick="initializeLeaveHistory()" class="btn-primary">
                        <i class="fas fa-redo mr-2"></i> Try Again
                    </button>
                </div>
            </div>
        `;
    }
}

// Build the complete leave history page
function buildLeaveHistoryPage(filtersData, data, currentFilters) {
    console.log('Building leave history page...');
    
    // Build year options
    let yearOptions = '';
    if (filtersData.years && Array.isArray(filtersData.years)) {
        filtersData.years.forEach(year => {
            const selected = year == currentFilters.year ? 'selected' : '';
            yearOptions += `<option value="${year}" ${selected}>${year}</option>`;
        });
    }
    
    // Month names
    const monthNames = {
        1: 'January', 2: 'February', 3: 'March', 4: 'April',
        5: 'May', 6: 'June', 7: 'July', 8: 'August',
        9: 'September', 10: 'October', 11: 'November', 12: 'December'
    };
    
    // Build month options
    let monthOptions = '<option value="0">All Months</option>';
    for (const [num, name] of Object.entries(monthNames)) {
        const selected = num == currentFilters.month ? 'selected' : '';
        monthOptions += `<option value="${num}" ${selected}>${name}</option>`;
    }
    
    return `
        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            ${data.stats_html || ''}
        </div>
        
        <!-- Filters Section -->
        <div class="dashboard-card p-6 mb-6">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-200 mb-4">Filter Leave Applications</h3>
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Status</label>
                    <select id="statusFilter" class="search-bar w-full">
                        <option value="all" ${currentFilters.status === 'all' ? 'selected' : ''}>All Status</option>
                        <option value="pending" ${currentFilters.status === 'pending' ? 'selected' : ''}>Pending</option>
                        <option value="approved" ${currentFilters.status === 'approved' ? 'selected' : ''}>Approved</option>
                        <option value="rejected" ${currentFilters.status === 'rejected' ? 'selected' : ''}>Rejected</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Year</label>
                    <select id="yearFilter" class="search-bar w-full">
                        ${yearOptions}
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Month</label>
                    <select id="monthFilter" class="search-bar w-full">
                        ${monthOptions}
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Search</label>
                    <div class="relative">
                        <input 
                            type="text" 
                            id="searchInput" 
                            placeholder="Search by reason or type..." 
                            class="search-bar w-full pl-10"
                            value="${escapeHtml(currentFilters.search || '')}"
                        >
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-search text-gray-400"></i>
                        </div>
                    </div>
                </div>
                
                <div class="flex items-end gap-3">
                    <button id="applyFiltersBtn" class="btn-primary flex items-center gap-2">
                        <i class="fas fa-filter"></i> Apply
                    </button>
                    <button id="clearFiltersBtn" class="btn-secondary flex items-center gap-2">
                        <i class="fas fa-redo"></i> Clear
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Leave History Table -->
        <div class="dashboard-card p-6">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-200">Leave Applications</h3>
                <div id="resultCount" class="text-sm text-gray-600 dark:text-gray-400 mt-2 sm:mt-0">
                    <!-- Result count will be updated by JavaScript -->
                </div>
            </div>
            
            <div id="historyTable">
                ${data.history_html || `
                    <div class="text-center py-8">
                        <div class="text-gray-300 dark:text-gray-600 text-4xl mb-3">
                            <i class="fas fa-inbox"></i>
                        </div>
                        <p class="text-gray-600 dark:text-gray-300">No leave applications found.</p>
                        <p class="text-gray-500 dark:text-gray-400 text-sm mt-1">Try adjusting your filters.</p>
                    </div>
                `}
            </div>
        </div>
    `;
}

// Add event listeners to leave history
function addLeaveHistoryEventListeners() {
    console.log('Adding leave history event listeners...');
    
    // Filter controls
    const applyFiltersBtn = document.getElementById('applyFiltersBtn');
    const clearFiltersBtn = document.getElementById('clearFiltersBtn');
    const statusFilter = document.getElementById('statusFilter');
    const yearFilter = document.getElementById('yearFilter');
    const monthFilter = document.getElementById('monthFilter');
    const searchInput = document.getElementById('searchInput');
    
    if (applyFiltersBtn) {
        applyFiltersBtn.addEventListener('click', applyFilters);
    }
    
    if (clearFiltersBtn) {
        clearFiltersBtn.addEventListener('click', clearFilters);
    }
    
    // Search with debounce
    let searchTimeout;
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                applyFilters();
            }, 500);
        });
    }
    
    // Delete buttons
    document.querySelectorAll('.delete-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const leaveId = this.getAttribute('data-leave-id');
            showDeleteModal(leaveId);
        });
    });
    
    // Reason tooltips
    document.querySelectorAll('.reason-tooltip').forEach(element => {
        element.addEventListener('click', function() {
            const reason = this.getAttribute('data-reason');
            showReason(reason);
        });
    });
    
    // Delete modal button
    const confirmDeleteBtn = document.getElementById('confirmDelete');
    if (confirmDeleteBtn) {
        confirmDeleteBtn.addEventListener('click', handleDeleteLeave);
    }
    
    console.log('Event listeners added successfully');
}

// Apply filters
function applyFilters() {
    console.log('Applying filters...');
    
    const status = document.getElementById('statusFilter')?.value || 'all';
    const year = parseInt(document.getElementById('yearFilter')?.value) || new Date().getFullYear();
    const month = parseInt(document.getElementById('monthFilter')?.value) || 0;
    const search = document.getElementById('searchInput')?.value.trim() || '';
    
    const filters = { status, year, month, search };
    loadLeaveHistory(filters);
}

// Clear filters
function clearFilters() {
    console.log('Clearing filters...');
    
    const currentYear = new Date().getFullYear();
    const filters = { status: 'all', year: currentYear, month: 0, search: '' };
    loadLeaveHistory(filters);
}

// Show delete confirmation modal
function showDeleteModal(leaveId) {
    console.log('Showing delete modal for leave ID:', leaveId);
    deleteLeaveId = leaveId;
    openModal('deleteModal');
}

// Show reason modal
function showReason(reason) {
    const reasonContent = document.getElementById('reasonContent');
    if (reasonContent) {
        reasonContent.textContent = reason;
        openModal('reasonModal');
    }
}

// Handle leave deletion
async function handleDeleteLeave() {
    if (!deleteLeaveId) {
        console.error('No leave ID to delete');
        return;
    }

    console.log('Deleting leave ID:', deleteLeaveId);
    
    // Disable delete button
    const deleteBtn = document.getElementById('confirmDelete');
    const originalText = deleteBtn.innerHTML;
    deleteBtn.disabled = true;
    deleteBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Deleting...';

    try {
        const formData = new FormData();
        formData.append('action', 'delete_leave');
        formData.append('leave_id', deleteLeaveId);

        const response = await fetch('ajax_leave_history.php', {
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
            // Reload the page content after successful deletion
            setTimeout(() => {
                initializeLeaveHistory();
            }, 1000);
        } else {
            showAlert(data.message, 'error');
        }
    } catch (error) {
        console.error('Error deleting leave:', error);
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
    notification.className = `fixed top-4 right-4 z-50 p-4 rounded-lg shadow-lg ${
        type === 'success' ? 'bg-green-500' : 
        type === 'error' ? 'bg-red-500' : 
        type === 'warning' ? 'bg-yellow-500' : 
        'bg-blue-500'
    } text-white`;
    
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
window.showReason = showReason;
window.closeModal = closeModal;
window.initializeLeaveHistory = initializeLeaveHistory;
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

.leave-status {
    padding: 0.25rem 0.5rem;
    border-radius: 0.25rem;
    font-size: 0.75rem;
    font-weight: 500;
    display: inline-block;
}

.status-pending {
    background-color: #fef3c7;
    color: #92400e;
}

.status-approved {
    background-color: #d1fae5;
    color: #065f46;
}

.status-rejected {
    background-color: #fee2e2;
    color: #b91c1c;
}

/* Dark mode styles */
.dark .status-pending {
    background-color: #78350f;
    color: #fef3c7;
}

.dark .status-approved {
    background-color: #064e3b;
    color: #d1fae5;
}

.dark .status-rejected {
    background-color: #7f1d1d;
    color: #fee2e2;
}

.card {
    border-left: 4px solid;
}

.card-total { border-left-color: #3b82f6; }
.card-pending { border-left-color: #f59e0b; }
.card-approved { border-left-color: #10b981; }
.card-rejected { border-left-color: #ef4444; }

.dark .card-total { border-left-color: #60a5fa; }
.dark .card-pending { border-left-color: #fbbf24; }
.dark .card-approved { border-left-color: #34d399; }
.dark .card-rejected { border-left-color: #f87171; }

.reason-tooltip {
    cursor: pointer;
    transition: all 0.2s ease;
}

.reason-tooltip:hover {
    color: #3b82f6;
    text-decoration: underline;
}

.dark .reason-tooltip:hover {
    color: #60a5fa;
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
    max-width: 800px;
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