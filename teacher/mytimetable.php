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
            <h3 class="text-2xl md:text-3xl font-bold text-gray-900 dark:text-white">My Timetable</h3>
            <p class="text-gray-600 dark:text-gray-400 mt-2">View your teaching schedule and class timetable</p>
        </div>
        <div class="flex gap-3 mt-4 md:mt-0">
            <button onclick="printTimetable()" class="btn-primary flex items-center gap-2">
                <i class="fas fa-print"></i> Print
            </button>
            <button onclick="exportTimetable()" class="btn-secondary flex items-center gap-2">
                <i class="fas fa-download"></i> Export
            </button>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="dashboard-card">
            <div class="flex items-center justify-between p-6">
                <div>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mb-2">Total Classes</p>
                    <h3 class="text-3xl font-bold text-gray-900 dark:text-white" id="totalClasses">0</h3>
                </div>
                <div class="w-14 h-14 bg-blue-100 dark:bg-blue-900/30 rounded-full flex items-center justify-center">
                    <i class="fas fa-chalkboard-teacher text-blue-600 dark:text-blue-400 text-xl"></i>
                </div>
            </div>
        </div>

        <div class="dashboard-card">
            <div class="flex items-center justify-between p-6">
                <div>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mb-2">Subjects</p>
                    <h3 class="text-3xl font-bold text-gray-900 dark:text-white" id="totalSubjects">0</h3>
                </div>
                <div class="w-14 h-14 bg-green-100 dark:bg-green-900/30 rounded-full flex items-center justify-center">
                    <i class="fas fa-book text-green-600 dark:text-green-400 text-xl"></i>
                </div>
            </div>
        </div>

        <div class="dashboard-card">
            <div class="flex items-center justify-between p-6">
                <div>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mb-2">Weekly Periods</p>
                    <h3 class="text-3xl font-bold text-gray-900 dark:text-white" id="weeklyPeriods">0</h3>
                </div>
                <div class="w-14 h-14 bg-purple-100 dark:bg-purple-900/30 rounded-full flex items-center justify-center">
                    <i class="fas fa-clock text-purple-600 dark:text-purple-400 text-xl"></i>
                </div>
            </div>
        </div>

        <div class="dashboard-card">
            <div class="flex items-center justify-between p-6">
                <div>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mb-2">Today's Classes</p>
                    <h3 class="text-3xl font-bold text-gray-900 dark:text-white" id="todaysClasses">0</h3>
                </div>
                <div class="w-14 h-14 bg-yellow-100 dark:bg-yellow-900/30 rounded-full flex items-center justify-center">
                    <i class="fas fa-calendar-day text-yellow-600 dark:text-yellow-400 text-xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="dashboard-card p-6 mb-6">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-200 mb-4">Filter Timetable</h3>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">View Type</label>
                <select id="viewType" class="search-bar w-full">
                    <option value="daily">Daily View</option>
                    <option value="weekly" selected>Weekly View</option>
                    <option value="monthly">Monthly View</option>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Class</label>
                <select id="classFilter" class="search-bar w-full">
                    <option value="0">All Classes</option>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Date</label>
                <input type="date" id="dateFilter" class="search-bar w-full">
            </div>
            
            <div class="flex items-end">
                <button onclick="applyTimetableFilters()" class="btn-primary w-full flex items-center justify-center gap-2">
                    <i class="fas fa-filter"></i> Apply Filters
                </button>
            </div>
        </div>
    </div>

    <!-- Timetable Navigation -->
    <div class="dashboard-card p-4 mb-6">
        <div class="flex flex-col sm:flex-row justify-between items-center gap-4">
            <div class="flex items-center gap-4">
                <button onclick="previousWeek()" class="btn-secondary p-2">
                    <i class="fas fa-chevron-left"></i>
                </button>
                
                <div class="text-center">
                    <h4 id="currentWeekRange" class="font-bold text-lg text-gray-900 dark:text-white"></h4>
                    <p id="currentDate" class="text-sm text-gray-600 dark:text-gray-400"></p>
                </div>
                
                <button onclick="nextWeek()" class="btn-secondary p-2">
                    <i class="fas fa-chevron-right"></i>
                </button>
                
                <button onclick="goToToday()" class="btn-primary">
                    <i class="fas fa-calendar-day mr-2"></i> Today
                </button>
            </div>
            
            <div class="flex items-center gap-2">
                <span id="currentViewInfo" class="text-sm text-gray-600 dark:text-gray-400"></span>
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
                <h3 class="text-lg font-medium text-gray-700 dark:text-gray-300 mb-2">Loading Timetable</h3>
                <p class="text-gray-500 dark:text-gray-400 text-center max-w-md">Fetching your schedule and timetable...</p>
            </div>
        </div>
    </div>
</main>

<!-- Class Details Modal -->
<div id="classDetailsModal" class="modal">
    <div class="modal-content max-w-2xl">
        <div class="modal-header">
            <h3 class="text-lg font-bold text-gray-900 dark:text-white">Class Details</h3>
            <button onclick="closeModal('classDetailsModal')" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <div class="space-y-4">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900/30 rounded-lg flex items-center justify-center">
                        <i class="fas fa-chalkboard-teacher text-blue-600 dark:text-blue-400"></i>
                    </div>
                    <div>
                        <h4 id="className" class="font-bold text-lg text-gray-900 dark:text-white"></h4>
                        <p id="classTime" class="text-gray-600 dark:text-gray-400"></p>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="bg-gray-50 dark:bg-gray-800 p-4 rounded-lg">
                        <h5 class="font-medium text-gray-700 dark:text-gray-300 mb-2">Class Information</h5>
                        <div class="space-y-2">
                            <div class="flex justify-between">
                                <span class="text-gray-600 dark:text-gray-400">Subject:</span>
                                <span id="detailSubject" class="font-medium text-gray-900 dark:text-white"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600 dark:text-gray-400">Class:</span>
                                <span id="detailClass" class="font-medium text-gray-900 dark:text-white"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600 dark:text-gray-400">Section:</span>
                                <span id="detailSection" class="font-medium text-gray-900 dark:text-white"></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-gray-50 dark:bg-gray-800 p-4 rounded-lg">
                        <h5 class="font-medium text-gray-700 dark:text-gray-300 mb-2">Schedule</h5>
                        <div class="space-y-2">
                            <div class="flex justify-between">
                                <span class="text-gray-600 dark:text-gray-400">Day:</span>
                                <span id="detailDay" class="font-medium text-gray-900 dark:text-white"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600 dark:text-gray-400">Time:</span>
                                <span id="detailTimeRange" class="font-medium text-gray-900 dark:text-white"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600 dark:text-gray-400">Room:</span>
                                <span id="detailRoom" class="font-medium text-gray-900 dark:text-white"></span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="pt-4 border-t border-gray-200 dark:border-gray-700">
                    <h5 class="font-medium text-gray-700 dark:text-gray-300 mb-2">Notes</h5>
                    <p id="detailNotes" class="text-gray-600 dark:text-gray-400"></p>
                </div>
                
                <div class="flex justify-end gap-3 pt-4 border-t border-gray-200 dark:border-gray-700">
                    <button onclick="closeModal('classDetailsModal')" class="btn-secondary">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM loaded - initializing timetable');
    initializeTimetable();
});

// Global variables
let currentDate = new Date();
let currentView = 'weekly';

// Initialize timetable
function initializeTimetable() {
    const contentContainer = document.getElementById('contentContainer');
    const loadingSpinner = document.getElementById('loadingSpinner');
    
    if (!contentContainer) return;
    
    if (loadingSpinner) {
        loadingSpinner.classList.remove('hidden');
    }
    
    // Load timetable content
    loadTimetableContent();
    
    // Update current date display
    updateDateDisplay();
}

// Load timetable content
async function loadTimetableContent() {
    const contentContainer = document.getElementById('contentContainer');
    const loadingSpinner = document.getElementById('loadingSpinner');
    
    try {
        // Get start and end of current week
        const weekStart = getWeekStart(currentDate);
        const weekEnd = getWeekEnd(currentDate);
        
        // Load timetable data
        const [statsRes, timetableRes, classesRes] = await Promise.all([
            fetch(`ajax_timetable_handler.php?action=get_stats`).then(r => r.json()),
            fetch(`ajax_timetable_handler.php?action=get_timetable&start_date=${weekStart.toISOString().split('T')[0]}&end_date=${weekEnd.toISOString().split('T')[0]}`).then(r => r.json()),
            fetch(`ajax_timetable_handler.php?action=get_teacher_classes`).then(r => r.json())
        ]);
        
        console.log('Data loaded:', { stats: statsRes, timetable: timetableRes, classes: classesRes });
        
        if (loadingSpinner) {
            loadingSpinner.classList.add('hidden');
        }
        
        if (statsRes.success && timetableRes.success && classesRes.success) {
            // Update stats
            updateTimetableStats(statsRes.data);
            
            // Update class filter options
            updateClassFilter(classesRes.classes);
            
            // Build timetable HTML
            const html = buildTimetableHTML(timetableRes.timetable, weekStart, weekEnd);
            contentContainer.innerHTML = html;
            
            // Add event listeners
            setTimeout(() => {
                addTimetableEventListeners();
            }, 100);
        } else {
            throw new Error(statsRes.message || timetableRes.message || 'Failed to load data');
        }
        
    } catch (error) {
        console.error('Error loading timetable:', error);
        
        if (loadingSpinner) {
            loadingSpinner.classList.add('hidden');
        }
        
        contentContainer.innerHTML = `
            <div class="dashboard-card p-8">
                <div class="flex flex-col items-center justify-center text-center">
                    <div class="w-16 h-16 bg-red-100 dark:bg-red-900/30 rounded-full flex items-center justify-center mb-4">
                        <i class="fas fa-exclamation-triangle text-red-600 dark:text-red-400 text-2xl"></i>
                    </div>
                    <h3 class="text-lg font-medium text-gray-700 dark:text-gray-300 mb-2">Unable to Load Timetable</h3>
                    <p class="text-gray-500 dark:text-gray-400 mb-4">Error: ${escapeHtml(error.message)}</p>
                    <button onclick="initializeTimetable()" class="btn-primary">
                        <i class="fas fa-redo mr-2"></i> Try Again
                    </button>
                </div>
            </div>
        `;
    }
}

// Update timetable stats
function updateTimetableStats(stats) {
    if (stats) {
        document.getElementById('totalClasses').textContent = stats.total_classes || 0;
        document.getElementById('totalSubjects').textContent = stats.total_subjects || 0;
        document.getElementById('weeklyPeriods').textContent = stats.weekly_periods || 0;
        document.getElementById('todaysClasses').textContent = stats.todays_classes || 0;
    }
}

// Update class filter
function updateClassFilter(classes) {
    const classFilter = document.getElementById('classFilter');
    if (!classFilter) return;
    
    // Clear existing options except "All Classes"
    while (classFilter.options.length > 1) {
        classFilter.remove(1);
    }
    
    // Add new options
    if (classes && Array.isArray(classes)) {
        classes.forEach(cls => {
            const option = document.createElement('option');
            option.value = cls.id;
            option.textContent = `${cls.class_name} - ${cls.section_name}`;
            classFilter.appendChild(option);
        });
    }
}

// Update date display
function updateDateDisplay() {
    const dateElement = document.getElementById('currentDate');
    const weekRangeElement = document.getElementById('currentWeekRange');
    const viewInfoElement = document.getElementById('currentViewInfo');
    
    if (dateElement) {
        dateElement.textContent = currentDate.toLocaleDateString('en-US', {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });
    }
    
    if (weekRangeElement && currentView === 'weekly') {
        const weekStart = getWeekStart(currentDate);
        const weekEnd = getWeekEnd(currentDate);
        
        weekRangeElement.textContent = `${weekStart.toLocaleDateString('en-US', { month: 'short', day: 'numeric' })} - ${weekEnd.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })}`;
    }
    
    if (viewInfoElement) {
        viewInfoElement.textContent = `${currentView.charAt(0).toUpperCase() + currentView.slice(1)} View`;
    }
}

// Get week start (Monday)
function getWeekStart(date) {
    const d = new Date(date);
    const day = d.getDay();
    const diff = d.getDate() - day + (day === 0 ? -6 : 1); // adjust when day is Sunday
    return new Date(d.setDate(diff));
}

// Get week end (Sunday)
function getWeekEnd(date) {
    const start = getWeekStart(date);
    const end = new Date(start);
    end.setDate(start.getDate() + 6);
    return end;
}

// Build timetable HTML
function buildTimetableHTML(timetableData, weekStart, weekEnd) {
    // Generate days of the week
    const days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    const currentDate = new Date(weekStart);
    
    // Get time slots (assuming 8 AM to 4 PM)
    const timeSlots = [];
    for (let hour = 8; hour <= 16; hour++) {
        timeSlots.push({
            start: `${hour.toString().padStart(2, '0')}:00`,
            end: `${hour.toString().padStart(2, '0')}:50`
        });
    }
    
    // Group timetable by day and time
    const timetableByDay = {};
    days.forEach(day => timetableByDay[day] = {});
    
    if (timetableData && Array.isArray(timetableData)) {
        timetableData.forEach(item => {
            if (!timetableByDay[item.day]) {
                timetableByDay[item.day] = {};
            }
            timetableByDay[item.day][item.start_time] = item;
        });
    }
    
    // Build timetable grid
    let html = `
        <div class="dashboard-card p-6 overflow-x-auto">
            <div class="min-w-max">
                <div class="grid grid-cols-8 border-b border-gray-200 dark:border-gray-700">
                    <div class="p-4 font-medium text-gray-700 dark:text-gray-300">Time</div>
                    ${days.map(day => {
                        const date = new Date(currentDate);
                        date.setDate(currentDate.getDate() + days.indexOf(day));
                        const isToday = date.toDateString() === new Date().toDateString();
                        
                        return `
                            <div class="p-4 text-center border-l border-gray-200 dark:border-gray-700">
                                <div class="font-medium text-gray-700 dark:text-gray-300">${day.substring(0, 3)}</div>
                                <div class="text-sm ${isToday ? 'text-blue-600 dark:text-blue-400 font-bold' : 'text-gray-500 dark:text-gray-400'}">
                                    ${date.getDate()}/${date.getMonth() + 1}
                                </div>
                                ${isToday ? '<div class="text-xs text-blue-600 dark:text-blue-400 mt-1">TODAY</div>' : ''}
                            </div>
                        `;
                    }).join('')}
                </div>
                
                ${timeSlots.map(slot => `
                    <div class="grid grid-cols-8 border-b border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800/50">
                        <div class="p-4 text-sm text-gray-600 dark:text-gray-400 border-r border-gray-200 dark:border-gray-700">
                            ${slot.start}<br>
                            <span class="text-xs">${slot.end}</span>
                        </div>
                        ${days.map(day => {
                            const classItem = timetableByDay[day] && timetableByDay[day][slot.start];
                            if (classItem) {
                                return `
                                    <div class="p-2 border-l border-gray-200 dark:border-gray-700">
                                        <div class="timetable-class bg-blue-50 dark:bg-blue-900/30 border-l-4 border-blue-500 p-3 rounded cursor-pointer hover:shadow-md transition-all"
                                             onclick="showClassDetails(${JSON.stringify(classItem).replace(/"/g, '&quot;')})">
                                            <div class="font-medium text-blue-800 dark:text-blue-300 text-sm">${escapeHtml(classItem.subject_name)}</div>
                                            <div class="text-xs text-blue-600 dark:text-blue-400 mt-1">${escapeHtml(classItem.class_name)} ${escapeHtml(classItem.section_name)}</div>
                                            <div class="text-xs text-gray-500 dark:text-gray-400 mt-1">Room: ${escapeHtml(classItem.room_number || 'N/A')}</div>
                                        </div>
                                    </div>
                                `;
                            } else {
                                return `<div class="p-4 border-l border-gray-200 dark:border-gray-700"></div>`;
                            }
                        }).join('')}
                    </div>
                `).join('')}
            </div>
        </div>
        
        <!-- Today's Classes -->
        <div class="dashboard-card p-6">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-200 mb-4">Today's Schedule</h3>
            <div id="todaysSchedule" class="space-y-3">
                ${getTodaysClassesHTML(timetableData)}
            </div>
        </div>
    `;
    
    return html;
}

// Get today's classes HTML
function getTodaysClassesHTML(timetableData) {
    if (!timetableData || !Array.isArray(timetableData)) {
        return '<p class="text-gray-500 dark:text-gray-400">No classes scheduled for today.</p>';
    }
    
    const today = new Date().toLocaleDateString('en-US', { weekday: 'long' });
    const todaysClasses = timetableData.filter(item => item.day === today);
    
    if (todaysClasses.length === 0) {
        return '<p class="text-gray-500 dark:text-gray-400">No classes scheduled for today.</p>';
    }
    
    // Sort by time
    todaysClasses.sort((a, b) => a.start_time.localeCompare(b.start_time));
    
    return todaysClasses.map(classItem => `
        <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-800 rounded-lg">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-blue-100 dark:bg-blue-900/30 rounded-full flex items-center justify-center">
                    <i class="fas fa-chalkboard-teacher text-blue-600 dark:text-blue-400"></i>
                </div>
                <div>
                    <h4 class="font-medium text-gray-900 dark:text-white">${escapeHtml(classItem.subject_name)}</h4>
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                        ${escapeHtml(classItem.class_name)} ${escapeHtml(classItem.section_name)} • ${classItem.start_time} - ${classItem.end_time}
                    </p>
                </div>
            </div>
            <div class="text-right">
                <span class="inline-block px-3 py-1 text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300 rounded-full">
                    ${escapeHtml(classItem.room_number || 'N/A')}
                </span>
            </div>
        </div>
    `).join('');
}

// Show class details modal
function showClassDetails(classItem) {
    const modal = document.getElementById('classDetailsModal');
    if (!modal) return;
    
    // Fill modal with class details
    document.getElementById('className').textContent = classItem.subject_name;
    document.getElementById('classTime').textContent = `${classItem.start_time} - ${classItem.end_time}`;
    document.getElementById('detailSubject').textContent = classItem.subject_name;
    document.getElementById('detailClass').textContent = classItem.class_name;
    document.getElementById('detailSection').textContent = classItem.section_name;
    document.getElementById('detailDay').textContent = classItem.day;
    document.getElementById('detailTimeRange').textContent = `${classItem.start_time} - ${classItem.end_time}`;
    document.getElementById('detailRoom').textContent = classItem.room_number || 'Not specified';
    document.getElementById('detailNotes').textContent = classItem.notes || 'No additional notes.';
    
    openModal('classDetailsModal');
}

// Navigation functions
function previousWeek() {
    currentDate.setDate(currentDate.getDate() - 7);
    updateDateDisplay();
    loadTimetableContent();
}

function nextWeek() {
    currentDate.setDate(currentDate.getDate() + 7);
    updateDateDisplay();
    loadTimetableContent();
}

function goToToday() {
    currentDate = new Date();
    updateDateDisplay();
    loadTimetableContent();
}

function applyTimetableFilters() {
    const viewType = document.getElementById('viewType').value;
    const classId = document.getElementById('classFilter').value;
    const date = document.getElementById('dateFilter').value;
    
    if (viewType !== currentView) {
        currentView = viewType;
        updateDateDisplay();
    }
    
    if (date) {
        currentDate = new Date(date);
        updateDateDisplay();
    }
    
    // Reload timetable with filters
    loadTimetableContent();
}

// Add timetable event listeners
function addTimetableEventListeners() {
    // Class detail click handlers are added inline
}

// Print timetable
function printTimetable() {
    window.print();
}

// Export timetable
function exportTimetable() {
    // Implement export functionality
    showAlert('Export feature will be implemented soon!', 'info');
}

// Helper functions (from your original file)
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

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Make functions available globally
window.previousWeek = previousWeek;
window.nextWeek = nextWeek;
window.goToToday = goToToday;
window.applyTimetableFilters = applyTimetableFilters;
window.showClassDetails = showClassDetails;
window.printTimetable = printTimetable;
window.exportTimetable = exportTimetable;
window.openModal = openModal;
window.closeModal = closeModal;
window.initializeTimetable = initializeTimetable;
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

.timetable-class {
    transition: all 0.2s ease;
}

.timetable-class:hover {
    transform: translateY(-2px);
}

/* Print styles */
@media print {
    .btn-primary, .btn-secondary, #classDetailsModal {
        display: none !important;
    }
    
    .dashboard-card {
        box-shadow: none !important;
        border: 1px solid #ccc !important;
    }
}
</style>

<?php
include 'include/footer.php';
ob_end_flush();
?>