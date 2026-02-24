<?php
include 'include/header.php';
include '../config/conn.php';

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'teacher') {
    header('Location: ../portal_login.php');
    exit();
}

$teacher_id = $_SESSION['user_id'];

// Get teacher's assigned sections only
$teacher_sections = [];

// Query to get sections where this teacher is the section teacher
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
}
$section_stmt->close();

// Get filter parameters
$filter_section = $_GET['section'] ?? 'all';
$filter_status = $_GET['status'] ?? 'all';
$search = $_GET['search'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    
    
    <style>

        
        .main {
            min-height: 100vh;
            padding: 12px;
            padding-bottom: 80px;
        }
        
        /* Header Styles */
        .page-header {
            margin-bottom: 20px;
        }
        
        .header-content {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        
        @media (min-width: 768px) {
            .header-content {
                flex-direction: row;
                justify-content: space-between;
                align-items: center;
            }
        }
        
        .page-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 4px;
        }
        
        .page-subtitle {
            font-size: 0.9rem;
            color: #6b7280;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 12px;
            margin-bottom: 20px;
        }
        
        @media (min-width: 640px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (min-width: 1024px) {
            .stats-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }
        
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 16px;
      
            border-left: 4px solid;
        }
        
        .stat-card:nth-child(1) { border-left-color: #3b82f6; }
        .stat-card:nth-child(2) { border-left-color: #10b981; }
        .stat-card:nth-child(3) { border-left-color: #f59e0b; }
        
        .stat-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .stat-info h3 {
            font-size: 1.75rem;
            font-weight: 700;
            color: #111827;
            margin-bottom: 4px;
        }
        
        .stat-info p {
            font-size: 0.85rem;
            color: #6b7280;
            font-weight: 500;
        }
        
        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
        }
        
        .stat-icon.blue { background: rgba(59, 130, 246, 0.1); color: #3b82f6; }
        .stat-icon.green { background: rgba(16, 185, 129, 0.1); color: #10b981; }
        .stat-icon.yellow { background: rgba(245, 158, 11, 0.1); color: #f59e0b; }
        
        /* Sections Grid */
        .sections-container {
            background: white;
            border-radius: 12px;
            padding: 18px;
        
            margin-bottom: 20px;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
        }
        
        .section-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: #1f2937;
        }
        
        .section-count {
            background: rgba(59, 130, 246, 0.1);
            color: #3b82f6;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .sections-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 12px;
        }
        
        @media (min-width: 640px) {
            .sections-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (min-width: 1024px) {
            .sections-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }
        
        .section-card {
            background: rgba(99, 102, 241, 0.05);
            border: 1px solid rgba(99, 102, 241, 0.2);
            border-radius: 10px;
            padding: 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        
        .section-card:hover {
            background: rgba(99, 102, 241, 0.1);
            border-color: rgba(99, 102, 241, 0.4);
            transform: translateY(-2px);
        }
        
        .section-info {
            text-align: left;
        }
        
        .section-class {
            font-weight: 600;
            color: #4f46e5;
            font-size: 0.95rem;
        }
        
        .section-name {
            font-size: 0.85rem;
            color: #6b7280;
            margin-top: 4px;
        }
        
        .section-arrow {
            color: #4f46e5;
            font-size: 0.9rem;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #9ca3af;
        }
        
        .empty-icon {
            font-size: 3rem;
            margin-bottom: 16px;
            opacity: 0.5;
        }
        
        .empty-title {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 8px;
            color: #6b7280;
        }
        
        .empty-subtitle {
            font-size: 0.9rem;
            color: #9ca3af;
        }
        
        /* Filters */
        .filters-container {
            background: white;
            border-radius: 12px;
            padding: 18px;
         
            margin-bottom: 20px;
        }
        
        .filters-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 16px;
        }
        
        @media (min-width: 768px) {
            .filters-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
        }
        
        .filter-label {
            font-size: 0.85rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
        }
        
        .select-filter, .search-input {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 0.9rem;
            background: white;
            transition: border-color 0.2s;
        }
        
        .select-filter:focus, .search-input:focus {
            outline: none;
            border-color: #3b82f6;
          
        }
        
        .search-wrapper {
            position: relative;
        }
        
        .search-icon {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            pointer-events: none;
        }
        
        .filter-buttons {
            display: flex;
            gap: 12px;
            margin-top: 8px;
        }
        
        @media (min-width: 768px) {
            .filter-buttons {
                grid-column: 1 / -1;
                margin-top: 0;
            }
        }
        
        /* Buttons */
        .btn {
            padding: 10px 16px;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
        }
        
        .btn-primary {
            background: #3b82f6;
            color: white;
            flex: 1;
        }
 
        
        .btn-secondary {
            background: #6b7280;
            color: white;
            flex: 1;
        }
        
        .btn-secondary:hover {
            background: #4b5563;
            transform: translateY(-1px);
        }
        
        .btn-export {
            background: white;
            color: #3b82f6;
            border: 2px solid #3b82f6;
            font-weight: 600;
        }
        
        .btn-export:hover {
            background: #3b82f6;
            color: white;
            transform: translateY(-1px);
        }
        
        /* Loading Spinner */
        .loading-spinner {
            display: none;
        }
        
        .loading-spinner.active {
            display: block;
            background: white;
            border-radius: 12px;
            padding: 40px 20px;
           
            margin-bottom: 20px;
        }
        
        .spinner-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        
        .spinner {
            width: 60px;
            height: 60px;
            border: 4px solid #e5e7eb;
            border-top-color: #3b82f6;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-bottom: 20px;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        .spinner-text {
            font-size: 1rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
        }
        
        .spinner-subtext {
            font-size: 0.9rem;
            color: #6b7280;
            text-align: center;
            max-width: 300px;
        }
        
        /* Students Container */
        .students-container {
            min-height: 200px;
        }
        
        .initial-state {
            background: white;
            border-radius: 12px;
            padding: 40px 20px;
       
            text-align: center;
        }
        
        .initial-icon {
            font-size: 4rem;
            color: #e5e7eb;
            margin-bottom: 20px;
        }
        
        .initial-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: #6b7280;
            margin-bottom: 8px;
        }
        
        .initial-subtitle {
            font-size: 0.9rem;
            color: #9ca3af;
        }
        
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        
        .modal.active {
            display: flex;
        }
        
        .modal-content {
            background: white;
            border-radius: 12px;
            width: 100%;
            max-width: 800px;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .modal-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: #1f2937;
        }
        
        .modal-close {
            background: none;
            border: none;
            font-size: 1.25rem;
            color: #6b7280;
            cursor: pointer;
            padding: 4px;
            border-radius: 4px;
            transition: background-color 0.2s;
        }
        
        .modal-close:hover {
            background: #f3f4f6;
        }
        
        .modal-body {
            padding: 20px;
        }
        
        /* Badge Styles */
        .badge {
            display: inline-flex;
            align-items: center;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.025em;
        }
        
        .badge-success {
            background: #d1fae5;
            color: #065f46;
        }
        
        .badge-danger {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .badge-info {
            background: #dbeafe;
            color: #1e40af;
        }
        
        /* Touch-friendly adjustments */
        button, .clickable {
            cursor: pointer;
            -webkit-tap-highlight-color: transparent;
        }
        
        /* Mobile-specific adjustments */
        @media (max-width: 767px) {
            .main {
                padding: 10px;
            }
            
            .stat-card {
                padding: 14px;
            }
            
            .stat-info h3 {
                font-size: 1.5rem;
            }
            
            .stat-icon {
                width: 40px;
                height: 40px;
                font-size: 1.1rem;
            }
            
            .modal-content {
                max-height: 85vh;
            }
        }
        
        @media (max-width: 480px) {
            .page-title {
                font-size: 1.3rem;
            }
            
            .filter-buttons {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
            }
        }
    </style>
</head>

    <main class="main p-6">
        <!-- Page Header -->
        <div class="page-header p-6">
            <div class="header-content">
                <div>
                    <h1 class="page-title">Student Management</h1>
                    <p class="page-subtitle">View students in your assigned sections</p>
                </div>
               
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <?php
            // Get student statistics
            $stats_conditions = [];
            $stats_params = [];
            $stats_types = "";
            
            if (!empty($teacher_sections)) {
                $section_ids = array_column($teacher_sections, 'id');
                $placeholders = implode(',', array_fill(0, count($section_ids), '?'));
                $stats_conditions = "WHERE status = 'active' AND section IN ($placeholders)";
                $stats_params = $section_ids;
                $stats_types = str_repeat('i', count($section_ids));
                
                // Total Students
                $total_sql = "SELECT COUNT(*) as total FROM students $stats_conditions";
                $total_stmt = $conn->prepare($total_sql);
                if (!empty($stats_params)) {
                    $total_stmt->bind_param($stats_types, ...$stats_params);
                }
                $total_stmt->execute();
                $total_result = $total_stmt->get_result();
                $total_stats = $total_result->fetch_assoc();
                $total_stmt->close();
                
                // Active Students
                $active_sql = "SELECT COUNT(*) as active FROM students $stats_conditions";
                $active_stmt = $conn->prepare($active_sql);
                if (!empty($stats_params)) {
                    $active_stmt->bind_param($stats_types, ...$stats_params);
                }
                $active_stmt->execute();
                $active_result = $active_stmt->get_result();
                $active_stats = $active_result->fetch_assoc();
                $active_stmt->close();
                
            } else {
                // No sections assigned
                $total_stats = ['total' => 0];
                $active_stats = ['active' => 0];
            }
            
            $sections_count = count($teacher_sections);
            ?>
            
            <div class="stat-card">
                <div class="stat-content">
                    <div class="stat-info">
                        <h3><?php echo $total_stats['total']; ?></h3>
                        <p>Total Students</p>
                    </div>
                    <div class="stat-icon blue">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-content">
                    <div class="stat-info">
                        <h3><?php echo $active_stats['active']; ?></h3>
                        <p>Active Students</p>
                    </div>
                    <div class="stat-icon green">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-content">
                    <div class="stat-info">
                        <h3><?php echo $sections_count; ?></h3>
                        <p>Sections Assigned</p>
                    </div>
                    <div class="stat-icon yellow">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Teaching Assignments Summary -->
        <?php if (!empty($teacher_sections)): ?>
        <div class="sections-container">
            <div class="section-header">
                <h2 class="section-title">My Assigned Sections</h2>
                <span class="section-count">
                    <?php echo count($teacher_sections); ?> Sections
                </span>
            </div>
            
            <div class="sections-grid">
                <?php foreach ($teacher_sections as $section): ?>
                    <div class="section-card clickable" onclick="filterBySection(<?php echo $section['id']; ?>)">
                        <div class="section-info">
                            <div class="section-class">
                                <?php echo htmlspecialchars($section['class_name']); ?>
                            </div>
                            <div class="section-name">
                                Section: <?php echo htmlspecialchars($section['section_name']); ?>
                            </div>
                        </div>
                        <span class="section-arrow">
                            <i class="fas fa-arrow-right"></i>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php else: ?>
        <div class="sections-container">
            <div class="empty-state">
                <div class="empty-icon">
                    <i class="fas fa-user-clock"></i>
                </div>
                <h3 class="empty-title">No sections assigned yet</h3>
                <p class="empty-subtitle">Contact administrator for section assignments</p>
            </div>
        </div>
        <?php endif; ?>

        <!-- Filters -->
        <div class="filters-container">
            <form id="filterForm" method="GET">
                <div class="filters-grid">
                    <div class="filter-group">
                        <label class="filter-label">Section</label>
                        <select name="section" id="sectionFilter" class="select-filter">
                            <option value="all">All Sections</option>
                            <?php foreach ($teacher_sections as $section): ?>
                                <option value="<?php echo $section['id']; ?>" <?php echo $filter_section == $section['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($section['class_name'] . ' - ' . $section['section_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label class="filter-label">Status</label>
                        <select name="status" class="select-filter">
                            <option value="all">All Status</option>
                            <option value="active" <?php echo $filter_status === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $filter_status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label class="filter-label">Search</label>
                        <div class="search-wrapper">
                            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                                   placeholder="Search students..." class="search-input">
                            <i class="fas fa-search search-icon"></i>
                        </div>
                    </div>
                </div>
                <div class="filter-buttons">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i> Apply Filters
                    </button>
                    <button type="button" onclick="resetFilters()" class="btn btn-secondary">
                        <i class="fas fa-redo"></i> Reset Filters
                    </button>
                </div>
            </form>
        </div>

        <!-- Loading Spinner -->
        <div id="loadingSpinner" class="loading-spinner">
            <div class="spinner-container">
                <div class="spinner"></div>
                <h3 class="spinner-text">Loading Students</h3>
                <p class="spinner-subtext">Fetching student data...</p>
            </div>
        </div>

        <!-- Students List Container -->
        <div id="studentsContainer">
            <!-- Initial state -->
            <div class="initial-state">
                <div class="initial-icon">
                    <i class="fas fa-user-graduate"></i>
                </div>
                <h3 class="initial-title">Ready to view students</h3>
                <p class="initial-subtitle">Use filters or search to view students</p>
            </div>
        </div>
    </main>

    <!-- View Student Modal -->
    <div id="viewStudentModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Student Details</h3>
                <button onclick="closeModal('viewStudentModal')" class="modal-close">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <div id="studentDetailsContent">
                    <!-- Content loaded via AJAX -->
                </div>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Load students on page load
        loadStudents();
        
        // Auto-focus search input
        setTimeout(() => {
            const searchInput = document.querySelector('input[name="search"]');
            if (searchInput) searchInput.focus();
        }, 500);
        
        // Add touch feedback to interactive elements
        addTouchFeedback();
    });

    // Filter functions
    function filterBySection(sectionId) {
        document.getElementById('sectionFilter').value = sectionId;
        loadStudents();
        // Show visual feedback
        const selectedSection = document.querySelector(`[onclick="filterBySection(${sectionId})"]`);
        if (selectedSection) {
            selectedSection.style.transform = 'scale(0.95)';
            setTimeout(() => {
                selectedSection.style.transform = '';
            }, 200);
        }
    }

    function resetFilters() {
        window.location.href = 'student.php';
    }

    // AJAX loading
    function loadStudents() {
        const loadingSpinner = document.getElementById('loadingSpinner');
        const studentsContainer = document.getElementById('studentsContainer');
        
        // Get filter values from form
        const sectionFilter = document.getElementById('sectionFilter')?.value || 'all';
        const statusFilter = document.querySelector('select[name="status"]')?.value || 'all';
        const searchQuery = document.querySelector('input[name="search"]')?.value || '';
        
        loadingSpinner.classList.add('active');
        studentsContainer.style.opacity = '0.5';
        studentsContainer.style.pointerEvents = 'none';
        
        // Create form data
        const formData = new FormData();
        formData.append('action', 'get_students');
        formData.append('section', sectionFilter);
        formData.append('status', statusFilter);
        formData.append('search', searchQuery);
        
        fetch('ajax_students.php', {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (!response.ok) throw new Error('Network response was not ok');
            return response.json();
        })
        .then(data => {
            loadingSpinner.classList.remove('active');
            studentsContainer.style.opacity = '1';
            studentsContainer.style.pointerEvents = 'auto';
            
            if (data.success) {
                studentsContainer.innerHTML = data.html;
                
                // Add event listeners for pagination buttons
                document.querySelectorAll('.pagination-link').forEach(btn => {
                    btn.addEventListener('click', function(e) {
                        e.preventDefault();
                        if (!this.disabled) {
                            const page = this.getAttribute('data-page');
                            loadPage(page);
                        }
                    });
                });
                
                // Add event listener for clear search button
                const clearSearchBtn = document.getElementById('clearSearch');
                if (clearSearchBtn) {
                    clearSearchBtn.addEventListener('click', function() {
                        document.querySelector('input[name="search"]').value = '';
                        loadStudents();
                    });
                }
                
                // Add event listeners for view buttons
                document.querySelectorAll('.view-student-btn').forEach(btn => {
                    btn.addEventListener('click', function() {
                        const studentId = this.getAttribute('data-id');
                        viewStudent(studentId);
                    });
                });
                
            } else {
                showError('Unable to load students', data.message || 'Please try again later.');
            }
        })
        .catch(error => {
            loadingSpinner.classList.remove('active');
            studentsContainer.style.opacity = '1';
            studentsContainer.style.pointerEvents = 'auto';
            showError('Network Error', 'Please check your connection and try again.');
            console.error('Error:', error);
        });
    }

    function loadPage(page) {
        // Update the URL with page parameter
        const url = new URL(window.location.href);
        url.searchParams.set('page', page);
        window.history.pushState({}, '', url);
        
        // Load students for that page
        loadStudents();
        
        // Scroll to top of students container
        document.getElementById('studentsContainer').scrollIntoView({
            behavior: 'smooth',
            block: 'start'
        });
    }

    function viewStudent(studentId) {
        // Show loading in modal
        const modalContent = document.getElementById('studentDetailsContent');
        modalContent.innerHTML = `
            <div style="text-align: center; padding: 40px 20px;">
                <div class="spinner" style="margin: 0 auto 20px;"></div>
                <p>Loading student details...</p>
            </div>
        `;
        
        // Show modal
        document.getElementById('viewStudentModal').classList.add('active');
        
        // Fetch student details
        const formData = new FormData();
        formData.append('action', 'get_student_details');
        formData.append('student_id', studentId);
        
        fetch('ajax_students.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                modalContent.innerHTML = data.html;
            } else {
                modalContent.innerHTML = `
                    <div style="text-align: center; padding: 40px 20px;">
                        <div style="color: #ef4444; font-size: 3rem; margin-bottom: 20px;">
                            <i class="fas fa-exclamation-circle"></i>
                        </div>
                        <h3 style="color: #374151; margin-bottom: 10px;">Unable to load details</h3>
                        <p style="color: #6b7280;">${escapeHtml(data.message || 'Please try again.')}</p>
                        <button onclick="viewStudent(${studentId})" style="margin-top: 20px; padding: 10px 20px; background: #3b82f6; color: white; border: none; border-radius: 8px; cursor: pointer;">
                            <i class="fas fa-redo"></i> Try Again
                        </button>
                    </div>
                `;
            }
        })
        .catch(error => {
            modalContent.innerHTML = `
                <div style="text-align: center; padding: 40px 20px;">
                    <div style="color: #ef4444; font-size: 3rem; margin-bottom: 20px;">
                        <i class="fas fa-exclamation-circle"></i>
                    </div>
                    <h3 style="color: #374151; margin-bottom: 10px;">Network Error</h3>
                    <p style="color: #6b7280;">Please check your connection and try again.</p>
                    <button onclick="viewStudent(${studentId})" style="margin-top: 20px; padding: 10px 20px; background: #3b82f6; color: white; border: none; border-radius: 8px; cursor: pointer;">
                        <i class="fas fa-redo"></i> Try Again
                    </button>
                </div>
            `;
            console.error('Error:', error);
        });
    }

    function closeModal(modalId) {
        document.getElementById(modalId).classList.remove('active');
    }

    function showError(title, message) {
        const studentsContainer = document.getElementById('studentsContainer');
        studentsContainer.innerHTML = `
            <div style="background: white; border-radius: 12px; padding: 40px 20px; box-shadow: 0 2px 6px rgba(0,0,0,0.04);">
                <div style="text-align: center;">
                    <div style="width: 64px; height: 64px; background: #fee2e2; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 20px;">
                        <i class="fas fa-exclamation-triangle" style="color: #dc2626; font-size: 1.5rem;"></i>
                    </div>
                    <h3 style="font-size: 1.125rem; font-weight: 600; color: #374151; margin-bottom: 8px;">${escapeHtml(title)}</h3>
                    <p style="color: #6b7280; margin-bottom: 24px;">${escapeHtml(message)}</p>
                    <button onclick="loadStudents()" style="padding: 10px 20px; background: #3b82f6; color: white; border: none; border-radius: 8px; font-weight: 600; cursor: pointer;">
                        <i class="fas fa-redo"></i> Try Again
                    </button>
                </div>
            </div>
        `;
    }

    // Helper functions
    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // Export function
    function exportStudents() {
        const sectionFilter = document.getElementById('sectionFilter')?.value || 'all';
        const statusFilter = document.querySelector('select[name="status"]')?.value || 'all';
        const searchQuery = document.querySelector('input[name="search"]')?.value || '';
        
        const params = new URLSearchParams({
            section: sectionFilter,
            status: statusFilter,
            search: searchQuery
        });
        
        window.open(`ajax/export_students.php?${params}`, '_blank');
    }

    function addTouchFeedback() {
        const touchElements = document.querySelectorAll('.section-card, .btn, .clickable');
        
        touchElements.forEach(element => {
            element.addEventListener('touchstart', function() {
                this.style.opacity = '0.8';
                this.style.transform = 'scale(0.98)';
            });
            
            element.addEventListener('touchend', function() {
                this.style.opacity = '1';
                this.style.transform = '';
            });
            
            element.addEventListener('touchcancel', function() {
                this.style.opacity = '1';
                this.style.transform = '';
            });
        });
    }

    // Handle browser back/forward buttons
    window.addEventListener('popstate', function() {
        loadStudents();
    });

    // Close modal when clicking outside
    document.getElementById('viewStudentModal')?.addEventListener('click', function(e) {
        if (e.target === this) {
            closeModal('viewStudentModal');
        }
    });

    // Prevent zoom on double tap for better mobile experience
    let lastTouchEnd = 0;
    document.addEventListener('touchend', function(event) {
        const now = (new Date()).getTime();
        if (now - lastTouchEnd <= 300) {
            event.preventDefault();
        }
        lastTouchEnd = now;
    }, false);
    </script>
</body>
</html>

<?php
include 'include/footer.php';
$conn->close();
?>