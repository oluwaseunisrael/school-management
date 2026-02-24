<?php
include 'include/header.php';
include '../config/conn.php';

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'teacher') {
    header('Location: ../portal_login.php');
    exit();
}

$teacher_id = $_SESSION['user_id'];

// Get teacher's assigned sections
$teacher_sections = [];
$teacher_classes = [];

$section_query = "SELECT s.id, s.section_name, c.class_name, c.id as class_id
                 FROM sections s 
                 JOIN classes c ON s.class_id = c.id 
                 WHERE s.section_teacher_id = ? AND s.status = 'active'";
$section_stmt = $conn->prepare($section_query);
$section_stmt->bind_param("i", $teacher_id);
$section_stmt->execute();
$section_result = $section_stmt->get_result();

while ($section = $section_result->fetch_assoc()) {
    $teacher_sections[] = $section;
    
    // Add unique classes
    $class_exists = false;
    foreach ($teacher_classes as $class) {
        if ($class['id'] == $section['class_id']) {
            $class_exists = true;
            break;
        }
    }
    if (!$class_exists) {
        $teacher_classes[] = [
            'id' => $section['class_id'],
            'class_name' => $section['class_name']
        ];
    }
}
$section_stmt->close();

// Get active terms
$terms_query = "SELECT id, term_name, start_date, end_date FROM terms WHERE status = 'active' ORDER BY start_date DESC";
$terms_result = $conn->query($terms_query);
$terms = [];
while ($term = $terms_result->fetch_assoc()) {
    $terms[] = $term;
}

// Get current term
$current_date = date('Y-m-d');
$current_term_query = "SELECT id, term_name FROM terms WHERE status = 'active' AND start_date <= ? AND end_date >= ? LIMIT 1";
$current_term_stmt = $conn->prepare($current_term_query);
$current_term_stmt->bind_param("ss", $current_date, $current_date);
$current_term_stmt->execute();
$current_term_result = $current_term_stmt->get_result();
$current_term = $current_term_result->fetch_assoc();
$current_term_stmt->close();

// Get filter parameters
$filter_class = $_GET['class'] ?? 'all';
$filter_section = $_GET['section'] ?? 'all';
$filter_term = $_GET['term'] ?? ($current_term ? $current_term['id'] : 'all');
$filter_date = $_GET['date'] ?? date('Y-m-d');
$filter_month = $_GET['month'] ?? date('Y-m');
$active_tab = $_GET['tab'] ?? 'marking';
?>

<main class="main p-6">
    <!-- Page Header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8">
        <div>
            <h3 class="text-2xl md:text-3xl font-bold text-gray-900 dark:text-white">Attendance Management</h3>
            <p class="text-gray-600 dark:text-gray-400 mt-2">Mark and view attendance for your assigned sections</p>
            <?php if ($current_term): ?>
                <div class="flex items-center gap-2 mt-2">
                    <span class="px-2 py-1 bg-blue-100 dark:bg-blue-900 text-blue-800 dark:text-blue-300 text-xs font-medium rounded-full">
                        Current Term: <?php echo htmlspecialchars($current_term['term_name']); ?>
                    </span>
                </div>
            <?php endif; ?>
        </div>
        <div class="flex gap-3 mt-4 md:mt-0">
            <button onclick="exportAttendance()" class="btn-secondary flex items-center gap-2">
                <i class="fas fa-download"></i> Export CSV
            </button>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <?php
        // Get today's attendance stats
        $today_stats = ['present' => 0, 'absent' => 0, 'late' => 0, 'half_day' => 0];
        $today_total = 0;
        
        if (!empty($teacher_sections)) {
            $section_ids = array_column($teacher_sections, 'id');
            $placeholders = implode(',', array_fill(0, count($section_ids), '?'));
            $types = str_repeat('i', count($section_ids));
            
            $today_query = "SELECT status, COUNT(*) as count 
                           FROM attendance 
                           WHERE section_id IN ($placeholders) 
                           AND attendance_date = CURDATE()
                           GROUP BY status";
            $today_stmt = $conn->prepare($today_query);
            $today_stmt->bind_param($types, ...$section_ids);
            $today_stmt->execute();
            $today_result = $today_stmt->get_result();
            
            while ($row = $today_result->fetch_assoc()) {
                $today_stats[$row['status']] = $row['count'];
                $today_total += $row['count'];
            }
            $today_stmt->close();
        }
        ?>
        
        <div class="dashboard-card">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600 mb-2">Today's Attendance</p>
                    <h3 class="text-3xl font-bold text-gray-900 dark:text-white"><?php echo $today_total; ?></h3>
                </div>
                <div class="w-14 h-14 bg-blue-100 dark:bg-blue-900/30 rounded-full flex items-center justify-center">
                    <i class="fas fa-calendar-day text-blue-600 dark:text-blue-400 text-xl"></i>
                </div>
            </div>
        </div>
        
        <div class="dashboard-card">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600 mb-2">Present Today</p>
                    <h3 class="text-3xl font-bold text-gray-900 dark:text-white"><?php echo $today_stats['present']; ?></h3>
                </div>
                <div class="w-14 h-14 bg-green-100 dark:bg-green-900/30 rounded-full flex items-center justify-center">
                    <i class="fas fa-check-circle text-green-600 dark:text-green-400 text-xl"></i>
                </div>
            </div>
        </div>
        
        <div class="dashboard-card">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600 mb-2">Absent Today</p>
                    <h3 class="text-3xl font-bold text-gray-900 dark:text-white"><?php echo $today_stats['absent']; ?></h3>
                </div>
                <div class="w-14 h-14 bg-red-100 dark:bg-red-900/30 rounded-full flex items-center justify-center">
                    <i class="fas fa-times-circle text-red-600 dark:text-red-400 text-xl"></i>
                </div>
            </div>
        </div>
        
        <div class="dashboard-card">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600 mb-2">Sections Assigned</p>
                    <h3 class="text-3xl font-bold text-gray-900 dark:text-white"><?php echo count($teacher_sections); ?></h3>
                </div>
                <div class="w-14 h-14 bg-purple-100 dark:bg-purple-900/30 rounded-full flex items-center justify-center">
                    <i class="fas fa-users text-purple-600 dark:text-purple-400 text-xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Teaching Assignments Summary -->
    <?php if (!empty($teacher_sections)): ?>
    <div class="dashboard-card mb-8">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-lg font-bold text-gray-900 dark:text-white">My Assigned Sections</h3>
            <span class="px-3 py-1 bg-blue-100 dark:bg-blue-900 text-blue-800 dark:text-blue-300 text-sm font-medium rounded-full">
                <?php echo count($teacher_sections); ?> Sections
            </span>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <?php foreach ($teacher_sections as $section): ?>
                <button onclick="filterBySection(<?php echo $section['id']; ?>)" 
                        class="flex items-center justify-between bg-indigo-50 dark:bg-indigo-900/50 px-4 py-3 rounded-lg hover:bg-indigo-100 dark:hover:bg-indigo-800 transition-colors group">
                    <div class="text-left">
                        <div class="font-medium text-indigo-700 dark:text-indigo-300 group-hover:text-indigo-800 dark:group-hover:text-indigo-200">
                            <?php echo htmlspecialchars($section['class_name']); ?>
                        </div>
                        <div class="text-sm text-indigo-600 dark:text-indigo-400 mt-1">
                            Section: <?php echo htmlspecialchars($section['section_name']); ?>
                        </div>
                    </div>
                    <span class="px-3 py-1 bg-white dark:bg-gray-800 text-indigo-600 dark:text-indigo-400 text-xs font-medium rounded-full border border-indigo-200 dark:border-indigo-700">
                        <i class="fas fa-arrow-right"></i>
                    </span>
                </button>
            <?php endforeach; ?>
        </div>
    </div>
    <?php else: ?>
    <div class="dashboard-card mb-8">
        <div class="text-center py-8">
            <div class="text-blue-400 text-4xl mb-3">
                <i class="fas fa-user-clock"></i>
            </div>
            <p class="text-blue-600 dark:text-blue-400 font-medium">No sections assigned yet</p>
            <p class="text-blue-500 dark:text-blue-300 text-sm mt-1">Contact administrator for section assignments</p>
        </div>
    </div>
    <?php endif; ?>

    <!-- Tab Navigation -->
    <div class="flex flex-col sm:flex-row border-b mb-6 gap-2 sm:gap-0">
        <button class="tab-button py-3 px-4 sm:mr-2 <?php echo $active_tab === 'marking' ? 'active' : 'bg-gray-200 text-gray-700'; ?>" 
                onclick="switchTab('marking')">
            <i class="fas fa-edit mr-2"></i> Mark Attendance
        </button>
        <button class="tab-button py-3 px-4 sm:mr-2 <?php echo $active_tab === 'calendar' ? 'active' : 'bg-gray-200 text-gray-700'; ?>" 
                onclick="switchTab('calendar')">
            <i class="fas fa-calendar-alt mr-2"></i> View Calendar
        </button>
        <button class="tab-button py-3 px-4 sm:mr-2 <?php echo $active_tab === 'reports' ? 'active' : 'bg-gray-200 text-gray-700'; ?>" 
                onclick="switchTab('reports')">
            <i class="fas fa-chart-bar mr-2"></i> Reports
        </button>
    </div>

    <!-- Filters -->
    <div class="dashboard-card p-6 mb-6">
        <form id="filterForm" method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <input type="hidden" name="tab" id="tab_field" value="<?php echo $active_tab; ?>">
            
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Term</label>
                <select name="term" id="termFilter" class="search-bar w-full">
                    <option value="all">All Terms</option>
                    <?php foreach ($terms as $term): 
                        $is_current = ($current_term && $term['id'] == $current_term['id']);
                        $term_display = $term['term_name'];
                        if ($is_current) {
                            $term_display .= ' (Current)';
                        }
                    ?>
                        <option value="<?php echo $term['id']; ?>" <?php echo $filter_term == $term['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($term_display); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Class</label>
                <select name="class" id="classFilter" class="search-bar w-full">
                    <option value="all">All Classes</option>
                    <?php foreach ($teacher_classes as $class): ?>
                        <option value="<?php echo $class['id']; ?>" <?php echo $filter_class == $class['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($class['class_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Section</label>
                <select name="section" id="sectionFilter" class="search-bar w-full">
                    <option value="all">All Sections</option>
                    <?php foreach ($teacher_sections as $section): ?>
                        <option value="<?php echo $section['id']; ?>" <?php echo $filter_section == $section['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($section['class_name'] . ' - ' . $section['section_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div id="dateContainer">
                <?php if ($active_tab === 'marking'): ?>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Date</label>
                    <input type="date" name="date" value="<?php echo htmlspecialchars($filter_date); ?>" 
                           class="search-bar w-full" max="<?php echo date('Y-m-d'); ?>">
                <?php else: ?>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Month</label>
                    <input type="month" name="month" value="<?php echo htmlspecialchars($filter_month); ?>" 
                           class="search-bar w-full">
                <?php endif; ?>
            </div>
            
            <div class="md:col-span-4 flex gap-3">
                <button type="submit" class="btn-primary flex items-center gap-2">
                    <i class="fas fa-filter"></i> Apply Filters
                </button>
                <button type="button" onclick="resetFilters()" class="btn-secondary flex items-center gap-2">
                    <i class="fas fa-redo"></i> Reset
                </button>
            </div>
        </form>
    </div>

    <!-- Loading Spinner -->
    <div id="loadingSpinner" class="hidden">
        <div class="dashboard-card p-8">
            <div class="flex flex-col items-center justify-center">
                <div class="relative mb-6">
                    <div class="w-20 h-20 border-4 border-blue-100 rounded-full"></div>
                    <div class="absolute top-0 left-0 w-20 h-20 border-4 border-blue-600 border-t-transparent rounded-full animate-spin"></div>
                </div>
                <h3 class="text-lg font-medium text-gray-700 mb-2">Loading Attendance Data</h3>
                <p class="text-gray-500 text-center max-w-md">Fetching attendance information...</p>
            </div>
        </div>
    </div>

    <!-- Attendance Content Container -->
    <div id="attendanceContainer">
        <?php
        // Load initial content based on active tab
       // In attendance.php, update the AJAX loading section:

// Load initial content based on active tab
if ($active_tab === 'marking') {
    // Pass variables to the included file
    include 'ajax_mark_attendance_content_initial.php';
} elseif ($active_tab === 'calendar') {
    // Pass variables to the included file
    $filter_month = $_GET['month'] ?? date('Y-m');
    include 'ajax_calendar_content_initial.php';
} elseif ($active_tab === 'reports') {
    // Pass ALL required variables to the reports file
    $filtered_sections = $teacher_sections; // Pass teacher's sections
    if ($filter_section !== 'all') {
        $filtered_sections = array_filter($teacher_sections, function($s) use ($filter_section) {
            return $s['id'] == $filter_section;
        });
    } elseif ($filter_class !== 'all') {
        $filtered_sections = array_filter($teacher_sections, function($s) use ($filter_class) {
            return $s['class_id'] == $filter_class;
        });
    }
    include 'ajax_reports_content_initial.php';
} else {
    echo '<div class="dashboard-card p-8 text-center">
            <div class="text-gray-300 dark:text-gray-600 text-6xl mb-4">
                <i class="fas fa-calendar-check"></i>
            </div>
            <h3 class="text-lg font-medium text-gray-600 dark:text-gray-300 mb-2">Select a tab to begin</h3>
            <p class="text-gray-500 dark:text-gray-400">Use the tabs above to navigate</p>
        </div>';
}
        ?>
    </div>
</main>

<!-- Mark Attendance Modal -->
<div id="markAttendanceModal" class="modal">
    <div class="modal-content max-w-4xl">
        <div class="modal-header">
            <h3 class="text-lg font-bold text-gray-900 dark:text-white">Mark Attendance</h3>
            <button onclick="closeModal('markAttendanceModal')" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <div id="markAttendanceContent">
                <!-- Content loaded via AJAX -->
            </div>
        </div>
    </div>
</div>

<!-- View Attendance Details Modal -->
<div id="viewAttendanceModal" class="modal">
    <div class="modal-content max-w-4xl">
        <div class="modal-header">
            <h3 class="text-lg font-bold text-gray-900 dark:text-white">Attendance Details</h3>
            <button onclick="closeModal('viewAttendanceModal')" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <div id="attendanceDetailsContent">
                <!-- Content loaded via AJAX -->
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM loaded - initializing attendance system');
    
    // Set max date to today
    const dateInput = document.querySelector('input[name="date"]');
    if (dateInput) {
        dateInput.max = new Date().toISOString().split('T')[0];
        if (!dateInput.value) {
            dateInput.value = dateInput.max;
        }
    }
    
    // Set max month to current month
    const monthInput = document.querySelector('input[name="month"]');
    if (monthInput) {
        monthInput.max = new Date().toISOString().slice(0, 7);
        if (!monthInput.value) {
            monthInput.value = monthInput.max;
        }
    }
    
    // Add initial event listeners
    addAttendanceEventListeners();
    
    console.log('Attendance system initialized');
});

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

// Filter functions
function filterBySection(sectionId) {
    console.log('Filtering by section:', sectionId);
    const sectionFilter = document.getElementById('sectionFilter');
    if (sectionFilter) {
        sectionFilter.value = sectionId;
        loadAttendance();
    }
}

function resetFilters() {
    console.log('Resetting filters');
    window.location.href = 'attendance.php';
}

function switchTab(tabName) {
    console.log('Switching to tab:', tabName);
    const tabField = document.getElementById('tab_field');
    const filterForm = document.getElementById('filterForm');
    if (tabField && filterForm) {
        tabField.value = tabName;
        filterForm.submit();
    }
}

// AJAX loading
function loadAttendance() {
    console.log('Loading attendance data...');
    
    const loadingSpinner = document.getElementById('loadingSpinner');
    const attendanceContainer = document.getElementById('attendanceContainer');
    
    if (!loadingSpinner || !attendanceContainer) {
        console.error('Required elements not found');
        return;
    }
    
    // Get filter values
    const termFilter = document.getElementById('termFilter')?.value || 'all';
    const classFilter = document.getElementById('classFilter')?.value || 'all';
    const sectionFilter = document.getElementById('sectionFilter')?.value || 'all';
    const dateInput = document.querySelector('input[name="date"]');
    const monthInput = document.querySelector('input[name="month"]');
    const dateValue = dateInput?.value || '';
    const monthValue = monthInput?.value || '';
    const activeTab = document.getElementById('tab_field')?.value || 'marking';
    
    console.log('Filters:', {termFilter, classFilter, sectionFilter, dateValue, monthValue, activeTab});
    
    loadingSpinner.classList.remove('hidden');
    attendanceContainer.classList.add('hidden');
    
    // Create form data
    const formData = new FormData();
    formData.append('action', 'get_attendance');
    formData.append('term', termFilter);
    formData.append('class', classFilter);
    formData.append('section', sectionFilter);
    formData.append('date', dateValue);
    formData.append('month', monthValue);
    formData.append('tab', activeTab);
    
    fetch('ajax_attendance_handler.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        console.log('Attendance data loaded:', data.success ? 'success' : 'failed');
        
        loadingSpinner.classList.add('hidden');
        attendanceContainer.classList.remove('hidden');
        
        if (data.success) {
            attendanceContainer.innerHTML = data.html;
            
            // Re-add event listeners for dynamically loaded content
            setTimeout(() => {
                addAttendanceEventListeners();
                console.log('Event listeners re-added');
            }, 100);
        } else {
            attendanceContainer.innerHTML = `
                <div class="dashboard-card p-8">
                    <div class="flex flex-col items-center justify-center text-center">
                        <div class="w-16 h-16 bg-red-100 dark:bg-red-900/30 rounded-full flex items-center justify-center mb-4">
                            <i class="fas fa-exclamation-triangle text-red-600 dark:text-red-400 text-2xl"></i>
                        </div>
                        <h3 class="text-lg font-medium text-gray-700 dark:text-gray-300 mb-2">Unable to Load Attendance</h3>
                        <p class="text-gray-500 dark:text-gray-400 mb-6">${escapeHtml(data.message || 'Please try again later.')}</p>
                        <button onclick="loadAttendance()" class="btn-primary">
                            <i class="fas fa-redo mr-2"></i> Try Again
                        </button>
                    </div>
                </div>
            `;
        }
    })
    .catch(error => {
        console.error('Error loading attendance:', error);
        
        loadingSpinner.classList.add('hidden');
        attendanceContainer.classList.remove('hidden');
        attendanceContainer.innerHTML = `
            <div class="dashboard-card p-8">
                <div class="flex flex-col items-center justify-center text-center">
                    <div class="w-16 h-16 bg-red-100 dark:bg-red-900/30 rounded-full flex items-center justify-center mb-4">
                        <i class="fas fa-exclamation-triangle text-red-600 dark:text-red-400 text-2xl"></i>
                    </div>
                    <h3 class="text-lg font-medium text-gray-700 dark:text-gray-300 mb-2">Network Error</h3>
                    <p class="text-gray-500 dark:text-gray-400 mb-6">Please check your connection and try again.</p>
                    <button onclick="loadAttendance()" class="btn-primary">
                        <i class="fas fa-redo mr-2"></i> Try Again
                    </button>
                </div>
            </div>
        `;
    });
}

// Add event listeners to dynamically loaded content
function addAttendanceEventListeners() {
    console.log('Adding attendance event listeners...');
    
    // Mark attendance buttons
    document.querySelectorAll('.mark-attendance-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            const classId = this.getAttribute('data-class-id');
            const sectionId = this.getAttribute('data-section-id');
            const termId = this.getAttribute('data-term-id') || document.getElementById('termFilter')?.value || 'all';
            const date = this.getAttribute('data-date') || new Date().toISOString().split('T')[0];
            
            console.log('Mark button clicked:', {classId, sectionId, termId, date});
            markAttendance(classId, sectionId, termId, date);
        });
    });
    
    // View attendance buttons
    document.querySelectorAll('.view-attendance-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            const classId = this.getAttribute('data-class-id');
            const sectionId = this.getAttribute('data-section-id');
            const termId = this.getAttribute('data-term-id') || document.getElementById('termFilter')?.value || 'all';
            const date = this.getAttribute('data-date');
            
            console.log('View button clicked:', {classId, sectionId, termId, date});
            viewAttendance(classId, sectionId, termId, date);
        });
    });
    
    // Calendar buttons inside days
    document.querySelectorAll('.calendar-day button').forEach(btn => {
        if (btn.textContent.includes('Mark')) {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                const dayElement = this.closest('.calendar-day');
                const date = dayElement.getAttribute('data-date');
                const classFilter = document.getElementById('classFilter')?.value || 'all';
                const sectionFilter = document.getElementById('sectionFilter')?.value || 'all';
                const termFilter = document.getElementById('termFilter')?.value || 'all';
                
                console.log('Calendar Mark button clicked:', {date, classFilter, sectionFilter, termFilter});
                
                if (classFilter !== 'all' && sectionFilter !== 'all') {
                    markAttendance(classFilter, sectionFilter, termFilter, date);
                } else {
                    showAlert('Please select a specific class and section first', 'warning');
                }
            });
        } else if (btn.textContent.includes('Details')) {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                const dayElement = this.closest('.calendar-day');
                const date = dayElement.getAttribute('data-date');
                const classFilter = document.getElementById('classFilter')?.value || 'all';
                const sectionFilter = document.getElementById('sectionFilter')?.value || 'all';
                const termFilter = document.getElementById('termFilter')?.value || 'all';
                
                console.log('Calendar Details button clicked:', {date, classFilter, sectionFilter, termFilter});
                
                if (classFilter !== 'all' && sectionFilter !== 'all') {
                    viewAttendance(classFilter, sectionFilter, termFilter, date);
                } else {
                    showAlert('Please select a specific class and section first', 'warning');
                }
            });
        }
    });
    
    // Calendar day clicks (whole day area)
 // Calendar day clicks (whole day area)
document.querySelectorAll('.calendar-day[data-date]').forEach(day => {
    day.addEventListener('click', function(e) {
        // Don't trigger if clicking on a button inside
        if (e.target.tagName === 'BUTTON' || e.target.closest('button')) {
            return;
        }
        
        const date = this.getAttribute('data-date');
        const classFilter = document.getElementById('classFilter')?.value || 'all';
        const sectionFilter = document.getElementById('sectionFilter')?.value || 'all';
        const termFilter = document.getElementById('termFilter')?.value || 'all';
        
        console.log('Calendar day clicked (area):', {date, classFilter, sectionFilter, termFilter});
        
        if (classFilter !== 'all' && sectionFilter !== 'all') {
            // Check if it's a future date
            const today = new Date().toISOString().split('T')[0];
            if (date > today) {
                showAlert('Cannot mark attendance for future dates!', 'error');
                return;
            }
            
            // Check if there's attendance data (has numbers, not "No data")
            const dayContent = this.innerHTML;
            const hasData = !dayContent.includes('No data') && 
                           (dayContent.includes('Present') || 
                            dayContent.includes('Absent') || 
                            dayContent.includes('Late') || 
                            dayContent.includes('Half Day'));
            
            if (hasData) {
                viewAttendance(classFilter, sectionFilter, termFilter, date);
            } else {
                markAttendance(classFilter, sectionFilter, termFilter, date);
            }
        } else {
            showAlert('Please select a specific class and section first', 'warning');
        }
    });
});
    
    console.log(`Added listeners: ${document.querySelectorAll('.mark-attendance-btn').length} mark buttons, ${document.querySelectorAll('.view-attendance-btn').length} view buttons`);
}

// Mark attendance function
function markAttendance(classId, sectionId, termId, date) {
    console.log('markAttendance called:', {classId, sectionId, termId, date});
    
    // Check if date is in future
    const today = new Date().toISOString().split('T')[0];
    if (date > today) {
        showAlert('Cannot mark attendance for future dates!', 'error');
        return;
    }
    
    // Handle "all" values
    if (classId === 'all' || sectionId === 'all') {
        showAlert('Please select a specific class and section', 'warning');
        return;
    }
    
    // Use current term if not specified or invalid
    if (!termId || termId === 'null' || termId === 'undefined' || termId === 'all') {
        const termSelect = document.getElementById('termFilter');
        if (termSelect) {
            termId = termSelect.value;
            if (termId === 'all') {
                // Get current term from options
                for (let option of termSelect.options) {
                    if (option.text.includes('(Current)')) {
                        termId = option.value;
                        break;
                    }
                }
            }
        }
    }
    
    console.log('Fetching attendance form with:', {classId, sectionId, termId, date});
    
    // Show loading state
    showAlert('Loading attendance form...', 'info');
    
    fetch(`ajax_get_attendance_form.php?class_id=${classId}&section_id=${sectionId}&term_id=${termId}&date=${date}`)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            console.log('Form data received:', data);
            if (data.success) {
                const html = `
                    <div class="space-y-6">
                        <div class="bg-blue-50 dark:bg-blue-900/20 p-4 rounded-lg">
                            <div class="flex items-center justify-between mb-4">
                                <div>
                                    <h4 class="text-lg font-bold text-gray-900 dark:text-white">
                                        ${escapeHtml(data.class_name)} - ${escapeHtml(data.section_name)}
                                    </h4>
                                    <p class="text-gray-600 dark:text-gray-300">
                                        Date: ${formatDate(date)}
                                        ${data.term_name ? `<span class="ml-2 badge badge-info">${escapeHtml(data.term_name)}</span>` : ''}
                                    </p>
                                </div>
                                <div class="flex gap-2">
                                    <button type="button" onclick="selectAllPresent()" class="btn-secondary px-3 py-1 text-sm">
                                        All Present
                                    </button>
                                    <button type="button" onclick="selectAllAbsent()" class="btn-secondary px-3 py-1 text-sm">
                                        All Absent
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        ${data.attendance_exists ? `
                        <div class="bg-yellow-50 dark:bg-yellow-900/20 p-4 rounded-lg">
                            <div class="flex items-center">
                                <i class="fas fa-exclamation-triangle text-yellow-600 dark:text-yellow-400 mr-2"></i>
                                <span class="text-yellow-800 dark:text-yellow-300">
                                    Attendance already recorded for this date. Updating will overwrite existing records.
                                </span>
                            </div>
                        </div>
                        ` : ''}
                        
                        <form id="attendanceForm" onsubmit="saveAttendance(event)">
                            <input type="hidden" name="class_id" value="${classId}">
                            <input type="hidden" name="section_id" value="${sectionId}">
                            <input type="hidden" name="term_id" value="${termId}">
                            <input type="hidden" name="attendance_date" value="${date}">
                            <input type="hidden" name="action" value="save_attendance">
                            
                            <div class="overflow-x-auto">
                                <table class="min-w-full bg-white dark:bg-gray-800 rounded-lg overflow-hidden">
                                    <thead class="bg-gray-100 dark:bg-gray-700">
                                        <tr>
                                            <th class="py-3 px-4 text-left text-sm font-medium text-gray-700 dark:text-gray-300">Roll No</th>
                                            <th class="py-3 px-4 text-left text-sm font-medium text-gray-700 dark:text-gray-300">Student ID</th>
                                            <th class="py-3 px-4 text-left text-sm font-medium text-gray-700 dark:text-gray-300">Name</th>
                                            <th class="py-3 px-4 text-left text-sm font-medium text-gray-700 dark:text-gray-300">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        ${data.students.map(student => `
                                            <tr class="border-b border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700">
                                                <td class="py-3 px-4">${escapeHtml(student.roll_number || 'N/A')}</td>
                                                <td class="py-3 px-4">${escapeHtml(student.student_id)}</td>
                                                <td class="py-3 px-4">${escapeHtml(student.full_name)}</td>
                                                <td class="py-3 px-4">
                                                    <div class="flex flex-wrap gap-2">
                                                        <label class="inline-flex items-center">
                                                            <input type="radio" name="attendance[${student.id}]" value="present" 
                                                                   ${student.attendance_status === 'present' ? 'checked' : ''}
                                                                   class="h-4 w-4 text-green-600">
                                                            <span class="ml-1 text-sm ${student.attendance_status === 'present' ? 'font-bold text-green-600' : 'text-gray-600'}">Present</span>
                                                        </label>
                                                        <label class="inline-flex items-center">
                                                            <input type="radio" name="attendance[${student.id}]" value="absent"
                                                                   ${student.attendance_status === 'absent' ? 'checked' : ''}
                                                                   class="h-4 w-4 text-red-600">
                                                            <span class="ml-1 text-sm ${student.attendance_status === 'absent' ? 'font-bold text-red-600' : 'text-gray-600'}">Absent</span>
                                                        </label>
                                                        <label class="inline-flex items-center">
                                                            <input type="radio" name="attendance[${student.id}]" value="late"
                                                                   ${student.attendance_status === 'late' ? 'checked' : ''}
                                                                   class="h-4 w-4 text-yellow-600">
                                                            <span class="ml-1 text-sm ${student.attendance_status === 'late' ? 'font-bold text-yellow-600' : 'text-gray-600'}">Late</span>
                                                        </label>
                                                        <label class="inline-flex items-center">
                                                            <input type="radio" name="attendance[${student.id}]" value="half_day"
                                                                   ${student.attendance_status === 'half_day' ? 'checked' : ''}
                                                                   class="h-4 w-4 text-blue-600">
                                                            <span class="ml-1 text-sm ${student.attendance_status === 'half_day' ? 'font-bold text-blue-600' : 'text-gray-600'}">Half Day</span>
                                                        </label>
                                                    </div>
                                                </td>
                                            </tr>
                                        `).join('')}
                                    </tbody>
                                </table>
                            </div>
                            
                            <div class="flex justify-end gap-3 mt-6 pt-6 border-t border-gray-200 dark:border-gray-700">
                                <button type="button" onclick="closeModal('markAttendanceModal')" class="btn-secondary">
                                    Cancel
                                </button>
                                <button type="submit" class="btn-primary">
                                    <i class="fas fa-save mr-2"></i> Save Attendance
                                </button>
                            </div>
                        </form>
                    </div>
                `;
                
                const markAttendanceContent = document.getElementById('markAttendanceContent');
                if (markAttendanceContent) {
                    markAttendanceContent.innerHTML = html;
                    openModal('markAttendanceModal');
                }
            } else {
                showAlert(data.message || 'Failed to load attendance form', 'error');
            }
        })
        .catch(error => {
            console.error('Error loading attendance form:', error);
            showAlert('Error loading attendance form. Please try again.', 'error');
        });
}

// View attendance function
function viewAttendance(classId, sectionId, termId, date) {
    console.log('viewAttendance called:', {classId, sectionId, termId, date});
    
    // Show loading state
    showAlert('Loading attendance details...', 'info');
    
    fetch(`ajax_view_attendance.php?class_id=${classId}&section_id=${sectionId}&term_id=${termId}&date=${date}`)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            console.log('View data received:', data);
            if (data.success) {
                const attendanceStats = data.attendance_stats || {};
                const total = attendanceStats.total || 0;
                const present = attendanceStats.present || 0;
                const absent = attendanceStats.absent || 0;
                const late = attendanceStats.late || 0;
                const halfDay = attendanceStats.half_day || 0;
                const attendanceRate = total > 0 ? Math.round((present / total) * 100) : 0;
                
                let html = `
                    <div class="space-y-6">
                        <div class="bg-blue-50 dark:bg-blue-900/20 p-4 rounded-lg">
                            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                                <div>
                                    <h4 class="text-lg font-bold text-gray-900 dark:text-white">
                                        ${escapeHtml(data.class_name)} - ${escapeHtml(data.section_name)}
                                    </h4>
                                    <p class="text-gray-600 dark:text-gray-300">
                                        Date: ${formatDate(date)}
                                        ${data.term_name ? `<span class="ml-2 badge badge-info">${escapeHtml(data.term_name)}</span>` : ''}
                                    </p>
                                </div>
                                <div class="flex items-center gap-4">
                                    <button type="button" onclick="markAttendance(${classId}, ${sectionId}, ${termId}, '${date}')" class="btn-primary px-4 py-2">
                                        <i class="fas fa-edit mr-2"></i> Edit Attendance
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Attendance Stats -->
                        <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
                            <div class="text-center p-4 bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700">
                                <div class="text-2xl font-bold text-blue-600 dark:text-blue-400">${total}</div>
                                <div class="text-sm text-gray-600 dark:text-gray-400 mt-1">Total Students</div>
                            </div>
                            <div class="text-center p-4 bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700">
                                <div class="text-2xl font-bold text-green-600 dark:text-green-400">${present}</div>
                                <div class="text-sm text-gray-600 dark:text-gray-400 mt-1">Present</div>
                            </div>
                            <div class="text-center p-4 bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700">
                                <div class="text-2xl font-bold text-red-600 dark:text-red-400">${absent}</div>
                                <div class="text-sm text-gray-600 dark:text-gray-400 mt-1">Absent</div>
                            </div>
                            <div class="text-center p-4 bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700">
                                <div class="text-2xl font-bold text-yellow-600 dark:text-yellow-400">${late}</div>
                                <div class="text-sm text-gray-600 dark:text-gray-400 mt-1">Late</div>
                            </div>
                            <div class="text-center p-4 bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700">
                                <div class="text-2xl font-bold ${attendanceRate >= 75 ? 'text-green-600 dark:text-green-400' : attendanceRate >= 50 ? 'text-yellow-600 dark:text-yellow-400' : 'text-red-600 dark:text-red-400'}">${attendanceRate}%</div>
                                <div class="text-sm text-gray-600 dark:text-gray-400 mt-1">Attendance Rate</div>
                            </div>
                        </div>
                `;
                
                if (data.attendance && data.attendance.length > 0) {
                    html += `
                        <!-- Attendance List -->
                        <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden">
                            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                                <h5 class="font-bold text-gray-900 dark:text-white">Attendance Details</h5>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="min-w-full">
                                    <thead class="bg-gray-50 dark:bg-gray-700">
                                        <tr>
                                            <th class="py-3 px-6 text-left text-sm font-medium text-gray-700 dark:text-gray-300">Roll No</th>
                                            <th class="py-3 px-6 text-left text-sm font-medium text-gray-700 dark:text-gray-300">Student ID</th>
                                            <th class="py-3 px-6 text-left text-sm font-medium text-gray-700 dark:text-gray-300">Name</th>
                                            <th class="py-3 px-6 text-left text-sm font-medium text-gray-700 dark:text-gray-300">Status</th>
                                            <th class="py-3 px-6 text-left text-sm font-medium text-gray-700 dark:text-gray-300">Time</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    `;
                    
                    data.attendance.forEach(record => {
                        let statusClass = '';
                        let statusIcon = '';
                        
                        switch (record.status) {
                            case 'present':
                                statusClass = 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300';
                                statusIcon = 'fa-check-circle';
                                break;
                            case 'absent':
                                statusClass = 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300';
                                statusIcon = 'fa-times-circle';
                                break;
                            case 'late':
                                statusClass = 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300';
                                statusIcon = 'fa-clock';
                                break;
                            case 'half_day':
                                statusClass = 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300';
                                statusIcon = 'fa-hourglass-half';
                                break;
                            default:
                                statusClass = 'bg-gray-100 text-gray-800 dark:bg-gray-900/30 dark:text-gray-300';
                                statusIcon = 'fa-question-circle';
                        }
                        
                        html += `
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                                <td class="py-3 px-6">${escapeHtml(record.roll_number || 'N/A')}</td>
                                <td class="py-3 px-6">${escapeHtml(record.student_id)}</td>
                                <td class="py-3 px-6">${escapeHtml(record.full_name)}</td>
                                <td class="py-3 px-6">
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium ${statusClass}">
                                        <i class="fas ${statusIcon} mr-2"></i>
                                        ${record.status.charAt(0).toUpperCase() + record.status.slice(1).replace('_', ' ')}
                                    </span>
                                </td>
                                <td class="py-3 px-6">${record.recorded_time || 'N/A'}</td>
                            </tr>
                        `;
                    });
                    
                    html += `
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    `;
                } else {
                    html += `
                        <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-8 text-center">
                            <div class="text-gray-300 dark:text-gray-600 text-4xl mb-3">
                                <i class="fas fa-calendar-times"></i>
                            </div>
                            <p class="text-gray-600 dark:text-gray-300">No attendance records found for this date</p>
                        </div>
                    `;
                }
                
                html += `
                        <div class="flex justify-end gap-3 pt-6 border-t border-gray-200 dark:border-gray-700">
                            <button type="button" onclick="closeModal('viewAttendanceModal')" class="btn-secondary">
                                Close
                            </button>
                            <button type="button" onclick="printAttendance(${classId}, ${sectionId}, ${termId}, '${date}')" class="btn-primary">
                                <i class="fas fa-print mr-2"></i> Print
                            </button>
                        </div>
                    </div>
                `;
                
                const attendanceDetailsContent = document.getElementById('attendanceDetailsContent');
                if (attendanceDetailsContent) {
                    attendanceDetailsContent.innerHTML = html;
                    openModal('viewAttendanceModal');
                }
            } else {
                showAlert(data.message || 'Failed to load attendance details', 'error');
            }
        })
        .catch(error => {
            console.error('Error loading attendance details:', error);
            showAlert('Error loading attendance details. Please try again.', 'error');
        });
}

// Save attendance function - CORRECTED VERSION
async function saveAttendance(event) {
    event.preventDefault();
    console.log('Saving attendance...');
    
    const form = event.target;
    const submitBtn = form.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    
    // Show loading state
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Saving...';
    submitBtn.disabled = true;
    
    try {
        // Collect form data
        const formData = new FormData(form);
        const data = {
            action: 'save_attendance',
            class_id: form.querySelector('input[name="class_id"]').value,
            section_id: form.querySelector('input[name="section_id"]').value,
            term_id: form.querySelector('input[name="term_id"]').value,
            attendance_date: form.querySelector('input[name="attendance_date"]').value,
            attendance: {}
        };
        
        // Collect attendance data
        form.querySelectorAll('input[type="radio"]:checked').forEach(radio => {
            const name = radio.getAttribute('name');
            if (name && name.startsWith('attendance[')) {
                const studentId = name.match(/\[(.*?)\]/)[1];
                data.attendance[studentId] = radio.value;
            }
        });
        
        console.log('Saving data:', data);
        
        // Validate date - cannot mark future attendance
        const today = new Date().toISOString().split('T')[0];
        if (data.attendance_date > today) {
            throw new Error('Cannot mark attendance for future dates!');
        }
        
        // Send request
        const response = await fetch('ajax_save_attendance.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(data)
        });
        
        // Check if response is OK
        if (!response.ok) {
            const errorText = await response.text();
            throw new Error(`Server error: ${response.status} - ${errorText}`);
        }
        
        // Parse response
        const result = await response.json();
        console.log('Save result:', result);
        
        if (result.success) {
            // Show success message
            showAlert(result.message || 'Attendance saved successfully!', 'success');
            
            // Close modal after delay
            setTimeout(() => {
                closeModal('markAttendanceModal');
                
                // Refresh the attendance list after a short delay
                setTimeout(() => {
                    loadAttendance();
                    console.log('Attendance list refreshed after save');
                }, 300);
            }, 1500);
            
        } else {
            // Show error message
            showAlert(result.error || result.message || 'Failed to save attendance', 'error');
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }
        
    } catch (error) {
        console.error('Error saving attendance:', error);
        
        // Show user-friendly error message
        let errorMessage = 'Error saving attendance. ';
        
        if (error.message.includes('NetworkError') || error.message.includes('Failed to fetch')) {
            errorMessage += 'Please check your internet connection and try again.';
        } else if (error.message.includes('Server error')) {
            errorMessage += 'Server error occurred.';
        } else {
            errorMessage += error.message;
        }
        
        showAlert(errorMessage, 'error');
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    }
}
// Helper functions
function selectAllPresent() {
    const modal = document.getElementById('markAttendanceModal');
    if (modal) {
        modal.querySelectorAll('input[value="present"]').forEach(radio => {
            radio.checked = true;
        });
    }
}

function selectAllAbsent() {
    const modal = document.getElementById('markAttendanceModal');
    if (modal) {
        modal.querySelectorAll('input[value="absent"]').forEach(radio => {
            radio.checked = true;
        });
    }
}

function formatDate(dateString) {
    if (!dateString) return '';
    const date = new Date(dateString);
    if (isNaN(date.getTime())) return dateString;
    
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        weekday: 'short'
    });
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function showAlert(message, type = 'info') {
    // Remove any existing alerts
    const existingAlerts = document.querySelectorAll('.custom-alert');
    existingAlerts.forEach(alert => {
        if (alert.parentElement) {
            alert.parentElement.removeChild(alert);
        }
    });
    
    // Create alert element
    const alertDiv = document.createElement('div');
    alertDiv.className = `custom-alert fixed top-4 right-4 z-50 p-4 rounded-lg shadow-lg text-white ${
        type === 'success' ? 'bg-green-500 border border-green-600' : 
        type === 'error' ? 'bg-red-500 border border-red-600' : 
        type === 'warning' ? 'bg-yellow-500 border border-yellow-600' : 
        'bg-blue-500 border border-blue-600'
    }`;
    
    // Set icon based on type
    let icon = 'info-circle';
    if (type === 'success') icon = 'check-circle';
    if (type === 'error') icon = 'exclamation-circle';
    if (type === 'warning') icon = 'exclamation-triangle';
    
    alertDiv.innerHTML = `
        <div class="flex items-center justify-between">
            <div class="flex items-center">
                <i class="fas fa-${icon} mr-3 text-lg"></i>
                <span class="font-medium">${escapeHtml(message)}</span>
            </div>
            <button class="ml-4 text-white hover:text-gray-200 focus:outline-none" 
                    onclick="this.parentElement.parentElement.remove()">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `;
    
    // Add styles for the alert
    alertDiv.style.minWidth = '300px';
    alertDiv.style.maxWidth = '500px';
    alertDiv.style.animation = 'slideInRight 0.3s ease-out';
    
    document.body.appendChild(alertDiv);
    
    // Add CSS animation
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        .custom-alert {
            transition: all 0.3s ease;
        }
    `;
    document.head.appendChild(style);
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        if (alertDiv.parentElement) {
            alertDiv.style.animation = 'slideOutRight 0.3s ease-in';
            setTimeout(() => {
                if (alertDiv.parentElement) {
                    alertDiv.remove();
                }
            }, 300);
        }
    }, 5000);
}
// Close modal when clicking outside
document.querySelectorAll('.modal').forEach(modal => {
    modal.addEventListener('click', function(e) {
        if (e.target === this) {
            closeModal(this.id);
        }
    });
});

// Add responsive font sizes
function updateFontSizes() {
    const isMobile = window.innerWidth < 768;
    const html = document.documentElement;
    
    if (isMobile) {
        html.style.fontSize = '14px';
    } else {
        html.style.fontSize = '16px';
    }
}

// Update on load and resize
updateFontSizes();
window.addEventListener('resize', updateFontSizes);

// Make functions available globally for inline onclick handlers
window.markAttendance = markAttendance;
window.viewAttendance = viewAttendance;
window.closeModal = closeModal;
window.selectAllPresent = selectAllPresent;
window.selectAllAbsent = selectAllAbsent;
window.loadAttendance = loadAttendance;
window.filterBySection = filterBySection;
window.resetFilters = resetFilters;
window.switchTab = switchTab;
window.exportAttendance = exportAttendance;
window.printAttendance = printAttendance;
window.showAlert = showAlert;
</script>
<style>
@media (max-width: 768px) {
    html {
        font-size: 14px !important;
    }
    
    .modal-content {
        max-width: 95% !important;
        margin: 1rem !important;
    }
    
    .dashboard-card {
        padding: 1rem !important;
    }
    
    .btn-primary, .btn-secondary {
        padding: 0.5rem 0.75rem !important;
        font-size: 0.875rem !important;
    }
    
    .search-bar {
        padding: 0.5rem !important;
        font-size: 0.875rem !important;
    }
    
    table {
        font-size: 0.875rem !important;
    }
    
    th, td {
        padding: 0.5rem !important;
    }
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

/* Badge styles */
.badge {
    display: inline-flex;
    align-items: center;
    padding: 0.25rem 0.75rem;
    border-radius: 9999px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.025em;
}

.badge-info {
    background-color: #dbeafe;
    color: #1e40af;
}

.dark .badge-info {
    background-color: #1e40af;
    color: #dbeafe;
}

/* Button styles */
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

.tab-button {
    padding: 0.75rem 1.5rem;
    border: none;
    background-color: #e5e7eb;
    color: #374151;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s ease;
    border-radius: 0.5rem 0.5rem 0 0;
    margin-right: 0.25rem;
}

.tab-button.active {
    background-color: #3b82f6;
    color: white;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

#attendanceContainer > div {
    animation: fadeIn 0.5s ease-out;
}

.calendar-day {
    min-height: 100px;
    border: 1px solid #e5e7eb;
    border-radius: 0.375rem;
    padding: 0.5rem;
    transition: all 0.2s ease;
    cursor: pointer;
}

.calendar-day:hover {
    background-color: #f3f4f6;
    transform: scale(1.02);
}

.dark .calendar-day {
    border-color: #4b5563;
}

.dark .calendar-day:hover {
    background-color: #374151;
}
</style>

<?php
include 'include/footer.php';
$conn->close();
?>