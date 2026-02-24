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

// Get teacher details
$teacher_query = "SELECT u.full_name, u.email, u.teacher_id 
                 FROM users u 
                 WHERE u.id = $teacher_id AND u.role = 'teacher'";
$teacher_result = mysqli_query($conn, $teacher_query);
$teacher = mysqli_fetch_assoc($teacher_result);
?>

<main class="main p-6">
    <!-- Page Header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8">
        <div>
            <h3 class="text-2xl md:text-3xl font-bold text-gray-900 dark:text-white">Leave Application</h3>
            <p class="text-gray-600 dark:text-gray-400 mt-2">Apply for leave and manage your applications</p>
        </div>
        <div class="flex gap-3 mt-4 md:mt-0">
            <a href="dashboard.php" class="btn-secondary flex items-center gap-2">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>

    <!-- Teacher Info Card -->
    <div class="dashboard-card p-6 mb-6">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="flex items-center space-x-4">
                <div class="w-16 h-16 bg-blue-100 dark:bg-blue-900/30 rounded-full flex items-center justify-center">
                    <i class="fas fa-user-graduate text-blue-600 dark:text-blue-400 text-2xl"></i>
                </div>
                <div>
                    <h4 class="text-lg font-semibold text-gray-900 dark:text-white"><?php echo $teacher['full_name']; ?></h4>
                    <p class="text-gray-600 dark:text-gray-400">ID: <?php echo $teacher['teacher_id']; ?></p>
                    <p class="text-sm text-gray-500 dark:text-gray-400"><?php echo $teacher['email']; ?></p>
                </div>
            </div>
            <div class="flex flex-col justify-center">
                <div class="text-sm text-gray-600 dark:text-gray-400 mb-1">Today's Date</div>
                <div class="text-lg font-semibold text-gray-900 dark:text-white">
                    <?php echo date('F j, Y'); ?>
                </div>
            </div>
            <div class="flex items-center justify-center">
                <div class="text-center">
                    <div class="text-sm text-gray-600 dark:text-gray-400 mb-1">Application Status</div>
                    <div id="statusBadge" class="text-xs px-3 py-1 rounded-full bg-yellow-100 dark:bg-yellow-900/30 text-yellow-600 dark:text-yellow-400 font-medium">
                        Ready to Apply
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Notification Area -->
    <div id="notificationArea"></div>

    <!-- Content Container with AJAX Loading -->
    <div id="contentContainer" class="space-y-6">
        <!-- Loading Spinner -->
        <div id="loadingSpinner" class="dashboard-card p-8">
            <div class="flex flex-col items-center justify-center">
                <div class="relative mb-6">
                    <div class="w-20 h-20 border-4 border-blue-100 rounded-full"></div>
                    <div class="absolute top-0 left-0 w-20 h-20 border-4 border-blue-600 border-t-transparent rounded-full animate-spin"></div>
                </div>
                <h3 class="text-lg font-medium text-gray-700 dark:text-gray-300 mb-2">Loading Leave System</h3>
                <p class="text-gray-500 dark:text-gray-400 text-center max-w-md">Loading leave types and your applications...</p>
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

<script>
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM loaded - initializing leave system');
    
    // Initialize all data
    initializeLeaveSystem();
    
    console.log('Leave system initialized');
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

// Initialize leave system - SIMPLIFIED VERSION
function initializeLeaveSystem() {
    console.log('Initializing leave system...');
    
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
    
    // First, load leave types to check if AJAX is working
    fetch('ajax_leave.php?action=get_leave_types')
        .then(response => {
            console.log('Response status:', response.status);
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            console.log('Leave types loaded:', data);
            if (data.success) {
                // Now load all content
                loadAllContent();
            } else {
                throw new Error('Failed to load leave types');
            }
        })
        .catch(error => {
            console.error('Error checking AJAX:', error);
            
            if (loadingSpinner) {
                loadingSpinner.classList.add('hidden');
            }
            
            contentContainer.innerHTML = `
                <div class="dashboard-card p-8">
                    <div class="flex flex-col items-center justify-center text-center">
                        <div class="w-16 h-16 bg-red-100 dark:bg-red-900/30 rounded-full flex items-center justify-center mb-4">
                            <i class="fas fa-exclamation-triangle text-red-600 dark:text-red-400 text-2xl"></i>
                        </div>
                        <h3 class="text-lg font-medium text-gray-700 dark:text-gray-300 mb-2">AJAX Error</h3>
                        <p class="text-gray-500 dark:text-gray-400 mb-4">Cannot connect to server. Please check:</p>
                        <ul class="text-sm text-gray-500 dark:text-gray-400 text-left mb-6">
                            <li>1. Is <code>ajax_leave.php</code> in the same directory?</li>
                            <li>2. Check browser console for detailed errors</li>
                            <li>3. Verify PHP session is working</li>
                        </ul>
                        <div class="flex gap-3">
                            <button onclick="initializeLeaveSystem()" class="btn-primary">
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

// Load all content at once
function loadAllContent() {
    console.log('Loading all content...');
    
    const contentContainer = document.getElementById('contentContainer');
    const loadingSpinner = document.getElementById('loadingSpinner');
    
    // Try to get all data with a single call or fallback
    fetch('ajax_leave.php?action=get_all_data')
        .then(response => {
            if (!response.ok) {
                // If get_all_data doesn't exist, use individual calls
                console.log('get_all_data not available, using fallback');
                return loadContentFallback();
            }
            return response.json();
        })
        .then(data => {
            console.log('Content loaded:', data);
            
            if (loadingSpinner) {
                loadingSpinner.classList.add('hidden');
            }
            
            if (data.success) {
                contentContainer.innerHTML = data.html;
                addLeaveEventListeners();
            } else {
                throw new Error('Failed to load content');
            }
        })
        .catch(error => {
            console.error('Error loading content:', error);
            loadContentFallback();
        });
}

// Fallback: Load content using existing ajax_leave.php endpoints
async function loadContentFallback() {
    console.log('Using fallback loading method...');
    
    const contentContainer = document.getElementById('contentContainer');
    const loadingSpinner = document.getElementById('loadingSpinner');
    
    try {
        // Load leave types
        const leaveTypesRes = await fetch('ajax_leave.php?action=get_leave_types');
        const leaveTypes = await leaveTypesRes.json();
        
        // Load recent applications
        const recentAppsRes = await fetch('ajax_leave.php?action=get_recent_applications');
        const recentApps = await recentAppsRes.json();
        
        // Load quick stats
        const quickStatsRes = await fetch('ajax_leave.php?action=get_quick_stats');
        const quickStats = await quickStatsRes.json();
        
        // Load mini calendar
        const miniCalendarRes = await fetch('ajax_leave.php?action=get_mini_calendar');
        const miniCalendar = await miniCalendarRes.json();
        
        console.log('All fallback data loaded');
        
        if (loadingSpinner) {
            loadingSpinner.classList.add('hidden');
        }
        
        if (leaveTypes.success && recentApps.success && quickStats.success && miniCalendar.success) {
            const html = buildLeavePage(leaveTypes, recentApps, quickStats, miniCalendar);
            contentContainer.innerHTML = html;
            addLeaveEventListeners();
        } else {
            throw new Error('Some data failed to load');
        }
        
    } catch (error) {
        console.error('Error in fallback loading:', error);
        
        if (loadingSpinner) {
            loadingSpinner.classList.add('hidden');
        }
        
        // Show simplified static form as last resort
        contentContainer.innerHTML = `
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Leave Application Form -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Main Form -->
                    <div class="dashboard-card">
                        <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-200 mb-4">Apply for Leave</h3>
                        
                        <form method="POST" action="" id="leaveForm">
                            <div class="grid grid-cols-1 gap-4 mb-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Leave Type *</label>
                                    <select name="leave_type_id" id="leave_type_id" required class="search-bar w-full">
                                        <option value="">Select Leave Type</option>
                                        <option value="1">Annual Leave</option>
                                        <option value="2">Sick Leave</option>
                                        <option value="3">Emergency Leave</option>
                                        <option value="4">Maternity Leave</option>
                                        <option value="5">Paternity Leave</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Start Date *</label>
                                    <input type="date" name="start_date" id="start_date" required 
                                           class="search-bar w-full"
                                           min="${new Date().toISOString().split('T')[0]}">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">End Date *</label>
                                    <input type="date" name="end_date" id="end_date" required 
                                           class="search-bar w-full"
                                           min="${new Date().toISOString().split('T')[0]}">
                                </div>
                            </div>
                            
                            <!-- Working Days Calculation -->
                            <div class="mb-6 p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg border border-blue-200 dark:border-blue-800">
                                <label class="block text-sm font-medium text-blue-700 dark:text-blue-400 mb-2">Number of Working Days</label>
                                <div id="daysCalculation" class="px-6 py-3 bg-white dark:bg-gray-800 rounded-lg text-lg font-semibold text-blue-800 dark:text-blue-300 border border-blue-300 dark:border-blue-700">
                                    <div class="flex items-center justify-center space-x-2">
                                        <i class="fas fa-calendar-alt"></i>
                                        <span>Select dates to calculate working days</span>
                                    </div>
                                </div>
                                <p class="text-xs text-blue-600 dark:text-blue-400 mt-2">Weekends (Saturday & Sunday) are excluded automatically</p>
                            </div>
                            
                            <div class="mb-6">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Reason for Leave *</label>
                                <textarea name="reason" id="reason" required rows="4"
                                          class="search-bar w-full"
                                          placeholder="Please provide details about your leave"></textarea>
                            </div>
                            
                            <div class="mb-6">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Emergency Contact</label>
                                <input type="text" name="emergency_contact" id="emergency_contact"
                                       class="search-bar w-full"
                                       placeholder="Phone number for emergency contact">
                            </div>
                            
                            <div class="flex justify-end mt-6 pt-6 border-t border-gray-200 dark:border-gray-700">
                                <button type="submit" id="submitBtn" class="btn-primary flex items-center gap-2">
                                    <i class="fas fa-paper-plane"></i> Submit Application
                                </button>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Mini Calendar View -->
                    <div class="dashboard-card">
                        <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-200 mb-4">This Month</h3>
                        <div id="miniCalendar" class="grid grid-cols-7 gap-2">
                            <!-- Static calendar will be generated by JS -->
                        </div>
                    </div>
                </div>
                
                <!-- Leave History Sidebar -->
                <div class="space-y-6">
                    <!-- Recent Applications -->
                    <div class="dashboard-card">
                        <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-200 mb-4">Recent Applications</h3>
                        <div id="recentApplications" class="text-center py-8">
                            <p class="text-gray-500 dark:text-gray-400">Unable to load recent applications</p>
                        </div>
                        <div class="mt-4 text-center">
                            <a href="leave_history.php" class="text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300 text-sm">
                                View All Applications <i class="fas fa-arrow-right ml-1"></i>
                            </a>
                        </div>
                    </div>
                    
                    <!-- Quick Stats -->
                    <div class="dashboard-card">
                        <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-200 mb-4">Application Status</h3>
                        <div id="quickStats" class="grid grid-cols-2 gap-4">
                            <div class="text-center p-3 bg-blue-50 rounded-lg">
                                <div class="text-2xl font-bold text-blue-600">0</div>
                                <div class="text-sm text-blue-800">Pending</div>
                            </div>
                            <div class="text-center p-3 bg-green-50 rounded-lg">
                                <div class="text-2xl font-bold text-green-600">0</div>
                                <div class="text-sm text-green-800">Approved</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        // Add event listeners to static form
        setTimeout(() => {
            addLeaveEventListeners();
            generateStaticCalendar();
            console.log('Static form initialized');
        }, 100);
    }
}

// Build the complete leave page HTML (same as before)
function buildLeavePage(leaveTypes, recentApps, quickStats, miniCalendar) {
    console.log('Building leave page HTML...');
    
    // Build leave types options
    let leaveTypesOptions = '<option value="">Select Leave Type</option>';
    if (leaveTypes.leave_types) {
        leaveTypes.leave_types.forEach(type => {
            leaveTypesOptions += `<option value="${type.id}">${escapeHtml(type.type_name)}</option>`;
        });
    }
    
    return `
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Leave Application Form -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Main Form -->
                <div class="dashboard-card">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-200 mb-4">Apply for Leave</h3>
                    
                    <form method="POST" action="" id="leaveForm">
                        <div class="grid grid-cols-1 gap-4 mb-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Leave Type *</label>
                                <select name="leave_type_id" id="leave_type_id" required class="search-bar w-full">
                                    ${leaveTypesOptions}
                                </select>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Start Date *</label>
                                <input type="date" name="start_date" id="start_date" required 
                                       class="search-bar w-full"
                                       min="${new Date().toISOString().split('T')[0]}">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">End Date *</label>
                                <input type="date" name="end_date" id="end_date" required 
                                       class="search-bar w-full"
                                       min="${new Date().toISOString().split('T')[0]}">
                            </div>
                        </div>
                        
                        <!-- Working Days Calculation -->
                        <div class="mb-6 p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg border border-blue-200 dark:border-blue-800">
                            <label class="block text-sm font-medium text-blue-700 dark:text-blue-400 mb-2">Number of Working Days</label>
                            <div id="daysCalculation" class="px-6 py-3 bg-white dark:bg-gray-800 rounded-lg text-lg font-semibold text-blue-800 dark:text-blue-300 border border-blue-300 dark:border-blue-700">
                                <div class="flex items-center justify-center space-x-2">
                                    <i class="fas fa-calendar-alt"></i>
                                    <span>Select dates to calculate working days</span>
                                </div>
                            </div>
                            <p class="text-xs text-blue-600 dark:text-blue-400 mt-2">Weekends (Saturday & Sunday) are excluded automatically</p>
                        </div>
                        
                        <div class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Reason for Leave *</label>
                            <textarea name="reason" id="reason" required rows="4"
                                      class="search-bar w-full"
                                      placeholder="Please provide details about your leave"></textarea>
                        </div>
                        
                        <div class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Emergency Contact</label>
                            <input type="text" name="emergency_contact" id="emergency_contact"
                                   class="search-bar w-full"
                                   placeholder="Phone number for emergency contact">
                        </div>
                        
                        <div class="flex justify-end mt-6 pt-6 border-t border-gray-200 dark:border-gray-700">
                            <button type="submit" id="submitBtn" class="btn-primary flex items-center gap-2">
                                <i class="fas fa-paper-plane"></i> Submit Application
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Mini Calendar View -->
                <div class="dashboard-card">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-200 mb-4">This Month</h3>
                    <div id="miniCalendar" class="grid grid-cols-7 gap-2">
                        ${miniCalendar.html}
                    </div>
                </div>
            </div>
            
            <!-- Leave History Sidebar -->
            <div class="space-y-6">
                <!-- Recent Applications -->
                <div class="dashboard-card">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-200 mb-4">Recent Applications</h3>
                    <div id="recentApplications">
                        ${recentApps.html}
                    </div>
                    <div class="mt-4 text-center">
                        <a href="leave_history.php" class="text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300 text-sm">
                            View All Applications <i class="fas fa-arrow-right ml-1"></i>
                        </a>
                    </div>
                </div>
                
                <!-- Quick Stats -->
                <div class="dashboard-card">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-200 mb-4">Application Status</h3>
                    <div id="quickStats" class="grid grid-cols-2 gap-4">
                        ${quickStats.html}
                    </div>
                </div>
            </div>
        </div>
    `;
}

// Generate static calendar as fallback
function generateStaticCalendar() {
    const calendarEl = document.getElementById('miniCalendar');
    if (!calendarEl) return;
    
    const currentMonth = new Date();
    const year = currentMonth.getFullYear();
    const month = currentMonth.getMonth();
    const firstDay = new Date(year, month, 1).getDay();
    const daysInMonth = new Date(year, month + 1, 0).getDate();
    
    // Day headers
    const dayNames = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
    let calendarHTML = '';
    
    dayNames.forEach(day => {
        calendarHTML += `<div class="text-center text-xs font-medium text-gray-500 py-1">${day}</div>`;
    });
    
    // Empty cells for days before the first day
    for (let i = 1; i < firstDay; i++) {
        calendarHTML += '<div class="calendar-day day-future"></div>';
    }
    
    // Days of the month
    const today = new Date();
    for (let day = 1; day <= daysInMonth; day++) {
        const currentDate = new Date(year, month, day);
        const isWeekend = currentDate.getDay() === 0 || currentDate.getDay() === 6;
        const isFuture = currentDate > today;
        
        let dayClass = isWeekend ? 'day-weekend' : (isFuture ? 'day-future' : 'day-present');
        
        calendarHTML += `<div class="calendar-day ${dayClass}">${day}</div>`;
    }
    
    calendarEl.innerHTML = calendarHTML;
}

// Add event listeners to leave system (same as before, but with better error handling)
function addLeaveEventListeners() {
    console.log('Adding leave event listeners...');
    
    // Leave application form
    const leaveForm = document.getElementById('leaveForm');
    if (leaveForm) {
        console.log('Found leave form');
        leaveForm.addEventListener('submit', handleFormSubmit);
    } else {
        console.error('Leave form not found');
    }
    
    // Date change events for working days calculation
    const startDateInput = document.getElementById('start_date');
    const endDateInput = document.getElementById('end_date');
    
    if (startDateInput) {
        startDateInput.addEventListener('change', updateDaysCalculation);
    }
    if (endDateInput) {
        endDateInput.addEventListener('change', updateDaysCalculation);
    }
    
    // Delete buttons for recent applications
    document.querySelectorAll('.delete-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const leaveId = this.getAttribute('data-leave-id');
            showDeleteModal(leaveId);
        });
    });
    
    // Delete modal buttons
    const confirmDeleteBtn = document.getElementById('confirmDelete');
    if (confirmDeleteBtn) {
        confirmDeleteBtn.addEventListener('click', handleDeleteLeave);
    }
    
    // Initialize working days calculation
    updateDaysCalculation();
    
    console.log(`Event listeners added successfully`);
}

// Handle form submission (with better error handling)
async function handleFormSubmit(e) {
    e.preventDefault();
    console.log('Handling form submission...');
    
    try {
        const form = e.target;
        const submitBtn = form.querySelector('button[type="submit"]');
        const originalText = submitBtn ? submitBtn.innerHTML : 'Submit Application';
        
        // Validate dates
        const startDate = document.getElementById('start_date')?.value;
        const endDate = document.getElementById('end_date')?.value;
        
        if (!startDate || !endDate) {
            showAlert('Please select both start and end dates.', 'error');
            return;
        }
        
        const startDateObj = new Date(startDate);
        const endDateObj = new Date(endDate);
        
        if (startDateObj > endDateObj) {
            showAlert('End date cannot be before start date.', 'error');
            return;
        }
        
        // Disable submit button
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Submitting...';
        }
        
        // Create form data
        const formData = new FormData(form);
        formData.append('action', 'apply_leave');
        
        // Try the form submission
        const response = await fetch('ajax_leave.php', {
            method: 'POST',
            body: formData
        });
        
        console.log('Form submission response status:', response.status);
        
        if (!response.ok) {
            const errorText = await response.text();
            throw new Error(`Server error: ${response.status} - ${errorText.substring(0, 100)}`);
        }
        
        const data = await response.json();
        console.log('Form submission response data:', data);
        
        if (data.success) {
            showAlert(data.message, 'success');
            form.reset();
            updateDaysCalculation();
            
            // Reload the page content after successful submission
            setTimeout(() => {
                initializeLeaveSystem();
            }, 1500);
        } else {
            showAlert(data.message, 'error');
        }
        
    } catch (error) {
        console.error('Error submitting form:', error);
        showAlert('Error: ' + error.message, 'error');
    } finally {
        const submitBtn = document.getElementById('submitBtn');
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-paper-plane mr-2"></i> Submit Application';
        }
    }
}

// Rest of the helper functions remain the same...
// Calculate working days between dates
function calculateWorkingDays(startDate, endDate) {
    if (!startDate || !endDate) return 0;
    
    const start = new Date(startDate);
    const end = new Date(endDate);
    end.setDate(end.getDate() + 1); // Include end date
    
    let count = 0;
    const curDate = new Date(start.getTime());
    
    while (curDate < end) {
        const dayOfWeek = curDate.getDay();
        if (dayOfWeek !== 0 && dayOfWeek !== 6) { // Skip weekends
            count++;
        }
        curDate.setDate(curDate.getDate() + 1);
    }
    
    return count;
}

// Update days calculation
function updateDaysCalculation() {
    const startDate = document.getElementById('start_date')?.value;
    const endDate = document.getElementById('end_date')?.value;
    const daysCalculation = document.getElementById('daysCalculation');
    
    if (!daysCalculation) return;
    
    if (startDate && endDate) {
        const workingDays = calculateWorkingDays(startDate, endDate);
        daysCalculation.innerHTML = `
            <div class="flex items-center justify-center space-x-2">
                <i class="fas fa-calendar-alt text-blue-600"></i>
                <span class="text-2xl font-bold text-blue-800">${workingDays}</span>
                <span class="text-lg text-blue-700">working day${workingDays !== 1 ? 's' : ''}</span>
            </div>
        `;
    } else {
        daysCalculation.innerHTML = `
            <div class="flex items-center justify-center space-x-2">
                <i class="fas fa-calendar-alt text-gray-400"></i>
                <span class="text-lg text-gray-500">Select dates to calculate working days</span>
            </div>
        `;
    }
}

// Show delete confirmation modal
function showDeleteModal(leaveId) {
    console.log('Showing delete modal for leave ID:', leaveId);
    deleteLeaveId = leaveId;
    openModal('deleteModal');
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

        const response = await fetch('ajax_leave.php', {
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
                initializeLeaveSystem();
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
    const notificationArea = document.getElementById('notificationArea');
    if (!notificationArea) {
        console.warn('Notification area not found');
        return;
    }
    
    // Remove any existing alerts
    notificationArea.innerHTML = '';
    
    // Create alert element
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert-notification rounded-lg p-4 mb-4 ${
        type === 'success' ? 'bg-green-100 border border-green-400 text-green-700' :
        type === 'error' ? 'bg-red-100 border border-red-400 text-red-700' :
        type === 'warning' ? 'bg-yellow-100 border border-yellow-400 text-yellow-700' :
        'bg-blue-100 border border-blue-400 text-blue-700'
    }`;
    
    // Set icon based on type
    let icon = 'info-circle';
    if (type === 'success') icon = 'check-circle';
    if (type === 'error') icon = 'exclamation-circle';
    if (type === 'warning') icon = 'exclamation-triangle';
    
    alertDiv.innerHTML = `
        <div class="flex items-center">
            <i class="fas fa-${icon} mr-3 text-lg"></i>
            <span class="font-medium">${escapeHtml(message)}</span>
        </div>
    `;
    
    notificationArea.appendChild(alertDiv);
    
    // Add CSS for animation
    alertDiv.style.animation = 'slideInDown 0.3s ease-out';
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        alertDiv.style.animation = 'slideOutUp 0.3s ease-in';
        setTimeout(() => {
            if (alertDiv.parentElement) {
                alertDiv.remove();
            }
        }, 300);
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
window.initializeLeaveSystem = initializeLeaveSystem;
window.showAlert = showAlert;
</script>
<style>
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

@keyframes slideInDown {
    from { transform: translateY(-20px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}

@keyframes slideOutUp {
    from { transform: translateY(0); opacity: 1; }
    to { transform: translateY(-20px); opacity: 0; }
}

#contentContainer > div:not(#loadingSpinner) {
    animation: fadeIn 0.5s ease-out;
}

.alert-notification {
    animation: slideInDown 0.3s ease-out;
}

.leave-status {
    padding: 0.25rem 0.5rem;
    border-radius: 0.25rem;
    font-size: 0.75rem;
    font-weight: 500;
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

.calendar-day {
    width: 100%;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 0.25rem;
    font-weight: 500;
}

.day-present {
    background-color: #d1fae5;
    color: #065f46;
}

.day-absent {
    background-color: #fee2e2;
    color: #b91c1c;
}

.day-weekend {
    background-color: #f3f4f6;
    color: #6b7280;
}

.day-future {
    background-color: #ffffff;
    color: #9ca3af;
    border: 1px solid #e5e7eb;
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

.dark .day-present {
    background-color: #064e3b;
    color: #d1fae5;
}

.dark .day-absent {
    background-color: #7f1d1d;
    color: #fee2e2;
}

.dark .day-weekend {
    background-color: #374151;
    color: #9ca3af;
}

.dark .day-future {
    background-color: #1f2937;
    color: #9ca3af;
    border: 1px solid #4b5563;
}
</style>

<?php
include 'include/footer.php';
ob_end_flush();
?>