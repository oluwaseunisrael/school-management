<?php
date_default_timezone_set('Africa/Lagos');
include 'include/header.php';
include '../config/conn.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$admin_id = $_SESSION['user_id'];
$admin_name = $_SESSION['user_name'];

// Get current active term
$current_term_query = "SELECT * FROM terms WHERE status='active' LIMIT 1";
$current_term_result = mysqli_query($conn, $current_term_query);
$current_term = mysqli_fetch_assoc($current_term_result);

// Fetch all terms for dropdown
$term_query = "SELECT * FROM terms ORDER BY academic_year DESC, start_date DESC";
$term_result = mysqli_query($conn, $term_query);

// Get all terms for auto-assignment
$all_terms_query = "SELECT id FROM terms";
$all_terms_result = mysqli_query($conn, $all_terms_query);
$all_terms = [];
while($term = mysqli_fetch_assoc($all_terms_result)) {
    $all_terms[] = $term['id'];
}

// Fetch data for dropdowns and tables
$class_query = "SELECT id, class_name FROM classes WHERE status='active' ORDER BY id";
$class_result = mysqli_query($conn, $class_query);

$subject_query = "SELECT id, subject_name FROM subjects WHERE status='active' ORDER BY subject_name";
$subject_result = mysqli_query($conn, $subject_query);

$teacher_query = "SELECT id, full_name FROM users WHERE role='teacher' AND status='active' ORDER BY full_name";
$teacher_result = mysqli_query($conn, $teacher_query);

// Get all assignments grouped by class and subject
$grouped_assignments_query = "SELECT 
    cs.id,
    c.id as class_id,
    s.id as section_id,
    c.class_name, 
    s.section_name, 
    sub.subject_name,
    sub.id as subject_id,
    u.full_name AS teacher_name,
    u.id as teacher_id,
    GROUP_CONCAT(DISTINCT t.term_name ORDER BY t.academic_year SEPARATOR ', ') as terms,
    COUNT(DISTINCT cs.term_id) as term_count
FROM class_schedules cs 
JOIN classes c ON cs.class_id = c.id 
JOIN sections s ON cs.section_id = s.id 
JOIN subjects sub ON cs.subject_id = sub.id 
LEFT JOIN users u ON cs.teacher_id = u.id AND u.role='teacher'
LEFT JOIN terms t ON cs.term_id = t.id
GROUP BY c.id, s.id, sub.id
ORDER BY c.class_name, s.section_name, sub.subject_name";
$grouped_assignments_result = mysqli_query($conn, $grouped_assignments_query);

// Count queries
$schedule_count_query = "SELECT COUNT(DISTINCT CONCAT(class_id, '_', section_id, '_', subject_id)) as count FROM class_schedules";
$schedule_count_result = mysqli_query($conn, $schedule_count_query);
$schedule_count = mysqli_fetch_assoc($schedule_count_result)['count'] ?? 0;

$class_count_query = "SELECT COUNT(*) as count FROM classes WHERE status='active'";
$class_count_result = mysqli_query($conn, $class_count_query);
$class_count = mysqli_fetch_assoc($class_count_result)['count'] ?? 0;

$teacher_count_query = "SELECT COUNT(*) as count FROM users WHERE role='teacher' AND status='active'";
$teacher_count_result = mysqli_query($conn, $teacher_count_query);
$teacher_count = mysqli_fetch_assoc($teacher_count_result)['count'] ?? 0;

$subject_count_query = "SELECT COUNT(*) as count FROM subjects WHERE status='active'";
$subject_count_result = mysqli_query($conn, $subject_count_query);
$subject_count = mysqli_fetch_assoc($subject_count_result)['count'] ?? 0;

// Group assignments by class and section for display
$grouped_by_class = [];
if (mysqli_num_rows($grouped_assignments_result) > 0) {
    mysqli_data_seek($grouped_assignments_result, 0);
    while($row = mysqli_fetch_assoc($grouped_assignments_result)) {
        $class_section = $row['class_name'] . ' - ' . $row['section_name'];
        if (!isset($grouped_by_class[$class_section])) {
            $grouped_by_class[$class_section] = [];
        }
        $grouped_by_class[$class_section][] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subject Assignment Management</title>
   
    <style>
        /* ==================== GLOBAL STYLES ==================== */
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background-color: #f9fafb;
            color: #374151;
            line-height: 1.5;
        }
        
        .dashboard-card {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            transition: all 0.3s ease;
            border: 1px solid #e5e7eb;
        }
        
        /* ==================== HEADER STYLES ==================== */
        .header {
            margin-bottom: 2rem;
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .header-title {
            font-size: 2rem;
            font-weight: 800;
            color: #111827;
        }
        
        .header-subtitle {
            color: #6b7280;
            font-size: 0.95rem;
        }
        
        .header-actions {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        /* ==================== STATS CARDS ==================== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            position: relative;
            transition: all 0.3s ease;
            border-left: 4px solid;
            border: 1px solid #e5e7eb;
        }
        
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
        }
        
        .stat-card.schedules { border-left-color: #10b981; }
        .stat-card.active-term { border-left-color: #8b5cf6; }
        .stat-card.classes { border-left-color: #f59e0b; }
        .stat-card.teachers { border-left-color: #3b82f6; }
        .stat-card.subjects { border-left-color: #ec4899; }
        
        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        
        .stat-icon.schedules { background: rgba(16, 185, 129, 0.1); color: #10b981; }
        .stat-icon.active-term { background: rgba(139, 92, 246, 0.1); color: #8b5cf6; }
        .stat-icon.classes { background: rgba(245, 158, 11, 0.1); color: #f59e0b; }
        .stat-icon.teachers { background: rgba(59, 130, 246, 0.1); color: #3b82f6; }
        .stat-icon.subjects { background: rgba(236, 72, 153, 0.1); color: #ec4899; }
        
        .stat-value {
            font-size: 1.875rem;
            font-weight: 700;
            color: #111827;
            line-height: 1;
        }
        
        .stat-label {
            color: #6b7280;
            font-size: 0.875rem;
            margin-top: 0.25rem;
        }
        
        .stat-trend {
            font-size: 0.75rem;
            margin-top: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }
        
        /* ==================== TAB NAVIGATION ==================== */
        .tab-container {
            background: white;
            border-radius: 16px;
            border: 1px solid #e5e7eb;
            overflow: hidden;
            margin-bottom: 2rem;
        }
        
        .tab-header {
            display: flex;
            border-bottom: 1px solid #e5e7eb;
            background: #f9fafb;
        }
        
        .tab-btn {
            padding: 1rem 2rem;
            font-weight: 500;
            border: none;
            background: none;
            cursor: pointer;
            color: #6b7280;
            transition: all 0.3s ease;
            position: relative;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .tab-btn:hover {
            color: #374151;
            background: rgba(0, 0, 0, 0.02);
        }
        
        .tab-btn.active {
            color: #3b82f6;
        }
        
        .tab-btn.active::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: #3b82f6;
            border-radius: 3px 3px 0 0;
        }
        
        .tab-content {
            padding: 2rem;
        }
        
        .tab-content.hidden {
            display: none;
        }
        
        /* ==================== FORM STYLES ==================== */
        .form-card {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            border: 1px solid #e5e7eb;
        }
        
        .form-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #111827;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .form-title i {
            color: #3b82f6;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-label {
            display: block;
            font-size: 0.875rem;
            font-weight: 500;
            color: #374151;
            margin-bottom: 0.5rem;
        }
        
        .form-label .required {
            color: #ef4444;
        }
        
        .form-input {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 0.875rem;
            transition: all 0.2s ease;
            background: white;
        }
        
        .form-input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        
        .form-select {
            appearance: none;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
            background-position: right 0.5rem center;
            background-repeat: no-repeat;
            background-size: 1.5em 1.5em;
            padding-right: 2.5rem;
        }
        
        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        .grid-3 {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
        }
        
        .form-actions {
            text-align: center;
            margin-top: 2rem;
        }
        
        .form-actions.flex {
            display: flex;
            justify-content: center;
            gap: 1rem;
        }
        
        .btn {
            padding: 0.875rem 1.75rem;
            border-radius: 8px;
            font-weight: 500;
            font-size: 0.875rem;
            cursor: pointer;
            transition: all 0.2s ease;
            border: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 10px 25px -5px rgba(59, 130, 246, 0.4);
        }
        
        .btn-secondary {
            background: #f3f4f6;
            color: #374151;
        }
        
        .btn-secondary:hover {
            background: #e5e7eb;
        }
        
        .btn-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }
        
        .btn-success:hover {
            transform: translateY(-1px);
            box-shadow: 0 10px 25px -5px rgba(16, 185, 129, 0.4);
        }
        
        .btn-danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
        }
        
        .btn-danger:hover {
            transform: translateY(-1px);
            box-shadow: 0 10px 25px -5px rgba(239, 68, 68, 0.4);
        }
        
        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.75rem;
        }
        
        /* ==================== TABLE STYLES ==================== */
        .table-container {
            overflow-x: auto;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
            background: white;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
            min-width: 100%;
        }
        
        .table thead {
            background: #f9fafb;
        }
        
        .table th {
            padding: 1rem 1.5rem;
            text-align: left;
            font-weight: 600;
            color: #374151;
            border-bottom: 1px solid #e5e7eb;
            white-space: nowrap;
        }
        
        .table td {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #e5e7eb;
            vertical-align: middle;
        }
        
        .table tbody tr:hover {
            background: #f8fafc;
        }
        
        .table tbody tr:last-child td {
            border-bottom: none;
        }
        
        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .status-active {
            background: #dcfce7;
            color: #166534;
        }
        
        .status-inactive {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .status-warning {
            background: #fef3c7;
            color: #92400e;
        }
        
        .term-badge {
            background: #e2e8f0;
            color: #475569;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.75rem;
            display: inline-block;
            margin-right: 4px;
            margin-bottom: 4px;
        }
        
        /* ==================== ACTION BUTTONS ==================== */
        .action-group {
            display: flex;
            gap: 0.5rem;
        }
        
        .action-btn {
            padding: 0.375rem 0.75rem;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 500;
            transition: all 0.2s ease;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }
        
        .action-btn-edit {
            background: rgba(59, 130, 246, 0.1);
            color: #3b82f6;
        }
        
        .action-btn-edit:hover {
            background: #3b82f6;
            color: white;
        }
        
        .action-btn-delete {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
        }
        
        .action-btn-delete:hover {
            background: #ef4444;
            color: white;
        }
        
        /* ==================== MODAL STYLES ==================== */
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 50;
            animation: fadeIn 0.3s ease;
        }
        
        .modal-overlay.hidden {
            display: none;
        }
        
        .modal-content {
            background: white;
            border-radius: 12px;
            max-width: 90%;
            width: 500px;
            max-height: 90vh;
            overflow-y: auto;
            animation: slideUp 0.3s ease;
        }
        
        .modal-header {
            border-bottom: 1px solid #e5e7eb;
            padding: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #111827;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .modal-close {
            background: none;
            border: none;
            color: #6b7280;
            cursor: pointer;
            padding: 0.25rem;
            border-radius: 4px;
            transition: all 0.2s ease;
        }
        
        .modal-close:hover {
            background: #f3f4f6;
            color: #374151;
        }
        
        .modal-body {
            padding: 1.5rem;
        }
        
        .modal-footer {
            border-top: 1px solid #e5e7eb;
            padding: 1.5rem;
            display: flex;
            justify-content: flex-end;
            gap: 0.75rem;
        }
        
        /* ==================== ANIMATIONS ==================== */
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideUp {
            from { transform: translateY(20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        /* ==================== ALERTS ==================== */
        .alert {
            padding: 1rem 1.5rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
        }
        
        .alert-warning {
            background: #fef3c7;
            border: 1px solid #fde68a;
            color: #92400e;
        }
        
        .alert-success {
            background: #d1fae5;
            border: 1px solid #a7f3d0;
            color: #065f46;
        }
        
        .alert-danger {
            background: #fee2e2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }
        
        .alert-info {
            background: #dbeafe;
            border: 1px solid #bfdbfe;
            color: #1e40af;
        }
        
        /* ==================== EMPTY STATES ==================== */
        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
            color: #6b7280;
        }
        
        .empty-state-icon {
            font-size: 3rem;
            opacity: 0.5;
            margin-bottom: 1rem;
        }
        
        .empty-state-title {
            font-size: 1.125rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.5rem;
        }
        
        .empty-state-description {
            margin-bottom: 1.5rem;
            max-width: 400px;
            margin-left: auto;
            margin-right: auto;
        }
        
        /* ==================== RESPONSIVE ==================== */
        @media (max-width: 768px) {
            .grid-2,
            .grid-3 {
                grid-template-columns: 1fr;
            }
            
            .tab-header {
                flex-direction: column;
            }
            
            .tab-btn {
                justify-content: center;
                border-bottom: 1px solid #e5e7eb;
            }
            
            .tab-btn.active::after {
                display: none;
            }
            
            .header-content {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
            
            .header-actions {
                justify-content: center;
            }
        }

        /* Subject checkbox styles */
        .subject-checkbox-item {
            transition: all 0.2s ease;
        }
        .subject-checkbox-item:hover {
            background-color: #f3f4f6 !important;
            border-color: #3b82f6 !important;
        }
        .subject-checkbox-item.selected {
            background-color: #dbeafe !important;
            border-color: #3b82f6 !important;
        }
        
        /* Class section styling */
        .class-section {
            background: white;
            border-radius: 12px;
            margin-bottom: 20px;
            border: 1px solid #e5e7eb;
            overflow: hidden;
        }
        
        .class-section-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 20px;
            font-size: 1.2em;
            font-weight: 600;
        }
        
        .class-section-header i {
            margin-right: 10px;
        }
    </style>
</head>
<body>
    <main class="main">
        <div class="container">
            <!-- Header Section -->
            <div class="header">
                <div class="header-content">
                    <div>
                        <h1 class="header-title">Subject Assignment Management</h1>
                        <p class="header-subtitle">Assign subjects to classes - automatically applies to all terms</p>
                    </div>
                    <div class="header-actions">
                        <div class="text-right">
                            <p class="text-sm text-gray-600" id="current-date"><?php echo date('l, F j, Y'); ?></p>
                            <p class="text-sm text-gray-800 font-medium" id="current-time"><?php echo date('H:i:s'); ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stats Overview -->
            <div class="stats-grid">
                <div class="stat-card schedules">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="stat-value" id="schedule-count"><?php echo $schedule_count; ?></h3>
                            <p class="stat-label">Subjects Assigned</p>
                        </div>
                        <div class="stat-icon schedules">
                            <i class="fas fa-book"></i>
                        </div>
                    </div>
                    <div class="stat-trend">
                        <i class="fas fa-layer-group text-green-600"></i>
                        <span class="text-green-600">Unique subject-class assignments</span>
                    </div>
                </div>
                
                <div class="stat-card active-term">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="stat-value" id="term-name"><?php echo $current_term ? htmlspecialchars($current_term['term_name']) : 'None'; ?></h3>
                            <p class="stat-label">Active Term</p>
                        </div>
                        <div class="stat-icon active-term">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                    </div>
                    <div class="stat-trend">
                        <i class="fas fa-chalkboard text-purple-600"></i>
                        <span class="text-purple-600"><?php echo $current_term ? htmlspecialchars($current_term['academic_year']) : 'Set term first'; ?></span>
                    </div>
                </div>
                
                <div class="stat-card classes">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="stat-value" id="class-count"><?php echo $class_count; ?></h3>
                            <p class="stat-label">Active Classes</p>
                        </div>
                        <div class="stat-icon classes">
                            <i class="fas fa-chalkboard-teacher"></i>
                        </div>
                    </div>
                    <div class="stat-trend">
                        <i class="fas fa-chart-line text-yellow-600"></i>
                        <span class="text-yellow-600">Academic units</span>
                    </div>
                </div>
                
                <div class="stat-card teachers">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="stat-value" id="teacher-count"><?php echo $teacher_count; ?></h3>
                            <p class="stat-label">Active Teachers</p>
                        </div>
                        <div class="stat-icon teachers">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                    </div>
                    <div class="stat-trend">
                        <i class="fas fa-users text-blue-600"></i>
                        <span class="text-blue-600">Teaching staff</span>
                    </div>
                </div>
                
                <div class="stat-card subjects">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="stat-value" id="subject-count"><?php echo $subject_count; ?></h3>
                            <p class="stat-label">Active Subjects</p>
                        </div>
                        <div class="stat-icon subjects">
                            <i class="fas fa-book-open"></i>
                        </div>
                    </div>
                    <div class="stat-trend">
                        <i class="fas fa-graduation-cap text-pink-600"></i>
                        <span class="text-pink-600">Course offerings</span>
                    </div>
                </div>
            </div>

            <!-- AJAX Messages Container -->
            <div id="ajaxMessage" class="hidden">
                <div id="ajaxMessageContent" class="alert"></div>
            </div>

            <!-- Current Term Warning -->
            <?php if (!$current_term): ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i>
                <div>
                    <h3 class="font-semibold">No Active Term</h3>
                    <p>No term is currently marked as active. Please set a term as active in the Term Management section.</p>
                    <a href="term.php" class="text-blue-600 hover:text-blue-800 text-sm font-medium mt-1 inline-block">
                        <i class="fas fa-external-link-alt mr-1"></i> Go to Term Management
                    </a>
                </div>
            </div>
            <?php endif; ?>

            <!-- Main Content -->
            <div class="tab-container">
                <div class="tab-header">
                    <button id="assign-tab-btn" class="tab-btn active">
                        <i class="fas fa-link"></i> Assign Subjects
                    </button>
                    <button id="view-tab-btn" class="tab-btn">
                        <i class="fas fa-list"></i> View Assignments
                    </button>
                </div>

                <!-- Assign Subject Tab -->
                <div id="assign-tab" class="tab-content">
                    <div class="form-card">
                        <!-- Term Information -->
                        <?php if ($current_term): ?>
                        <div class="alert alert-info mb-6">
                            <i class="fas fa-calendar-check"></i>
                            <div>
                                <h3 class="font-semibold">Current Active Term</h3>
                                <p>
                                    <?php echo htmlspecialchars($current_term['term_name']); ?> - 
                                    <?php echo htmlspecialchars($current_term['academic_year']); ?>
                                </p>
                            </div>
                            <span class="status-badge status-active">
                                <i class="fas fa-check-circle mr-1"></i> Active
                            </span>
                        </div>
                        <?php endif; ?>

                        <h3 class="form-title">
                            <i class="fas fa-link"></i> Assign Subjects to Class
                        </h3>
                        
                        <form id="subjectAssignForm" method="POST">
                            <div class="grid-3">
                                <div class="form-group">
                                    <label for="class_id" class="form-label">
                                        Class <span class="required">*</span>
                                    </label>
                                    <select id="class_id" name="class_id" required class="form-input form-select">
                                        <option value="">Select Class</option>
                                        <?php 
                                        mysqli_data_seek($class_result, 0);
                                        while($class = mysqli_fetch_assoc($class_result)): ?>
                                            <option value="<?php echo $class['id']; ?>">
                                                <?php echo htmlspecialchars($class['class_name']); ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label for="section_id" class="form-label">
                                        Section <span class="required">*</span>
                                    </label>
                                    <select id="section_id" name="section_id" required class="form-input form-select">
                                        <option value="">Select Section</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label for="teacher_id" class="form-label">
                                        Default Teacher (Optional)
                                    </label>
                                    <select id="teacher_id" name="teacher_id" class="form-input form-select">
                                        <option value="">-- No Teacher (Will show as Required) --</option>
                                        <?php 
                                        mysqli_data_seek($teacher_result, 0);
                                        while($teacher = mysqli_fetch_assoc($teacher_result)): ?>
                                            <option value="<?php echo $teacher['id']; ?>">
                                                <?php echo htmlspecialchars($teacher['full_name']); ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                
                                <!-- Subject multi-select grid -->
                                <div class="form-group" style="grid-column: span 3;">
                                    <label class="form-label">
                                        Subjects <span class="required">*</span>
                                        <small class="text-gray-500 ml-2">(Select multiple subjects - will be assigned to ALL terms)</small>
                                    </label>
                                    
                                    <!-- Quick Actions for Subject Selection -->
                                    <div class="mb-3 flex gap-2 flex-wrap">
                                        <button type="button" onclick="selectAllSubjects()" class="btn btn-sm btn-secondary">
                                            <i class="fas fa-check-double"></i> Select All
                                        </button>
                                        <button type="button" onclick="deselectAllSubjects()" class="btn btn-sm btn-secondary">
                                            <i class="fas fa-times"></i> Deselect All
                                        </button>
                                    </div>
                                    
                                    <!-- Subjects Grid -->
                                    <div style="max-height: 300px; overflow-y: auto; border: 1px solid #e5e7eb; border-radius: 8px; padding: 15px; background: #f9fafb;">
                                        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 10px;">
                                            <?php 
                                            mysqli_data_seek($subject_result, 0);
                                            while($subject = mysqli_fetch_assoc($subject_result)): ?>
                                            <div class="subject-checkbox-item" style="display: flex; align-items: center; padding: 8px; background: white; border-radius: 6px; border: 1px solid #e5e7eb; cursor: pointer;" onclick="toggleSubject(this, <?php echo $subject['id']; ?>)">
                                                <input type="checkbox" 
                                                       name="subjects[]" 
                                                       value="<?php echo $subject['id']; ?>" 
                                                       id="subject_<?php echo $subject['id']; ?>" 
                                                       style="margin-right: 8px; width: 16px; height: 16px;"
                                                       onchange="updateSubjectSelection(this, <?php echo $subject['id']; ?>)">
                                                <label for="subject_<?php echo $subject['id']; ?>" style="cursor: pointer; font-size: 0.9rem; color: #374151;">
                                                    <?php echo htmlspecialchars($subject['subject_name']); ?>
                                                </label>
                                            </div>
                                            <?php endwhile; ?>
                                        </div>
                                    </div>
                                    
                                    <!-- Selected Subjects Counter -->
                                    <div id="selectedSubjectsInfo" class="mt-3 p-2 bg-blue-50 rounded-lg hidden" style="display: none; background: #dbeafe; padding: 10px; border-radius: 8px;">
                                        <span class="font-medium text-blue-700">
                                            <i class="fas fa-check-circle"></i> 
                                            <span id="selectedCount">0</span> subject(s) selected - will be assigned to <strong><?php echo count($all_terms); ?></strong> term(s)
                                        </span>
                                    </div>
                                    
                                    <!-- Auto-Assign to All Terms Info -->
                                    <div class="mt-3 alert alert-info">
                                        <i class="fas fa-info-circle"></i>
                                        <div>
                                            <strong>Auto-Assign to All Terms:</strong> Selected subjects will be automatically assigned to <strong>ALL <?php echo count($all_terms); ?> TERMS</strong> in the system. New terms added later will automatically get these subjects.
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" id="assignSubjectBtn" class="btn btn-primary">
                                    <i class="fas fa-link"></i> Assign Selected Subjects to All Terms
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- View Assignments Tab -->
                <div id="view-tab" class="tab-content hidden">
                    <!-- Filters -->
                    <div class="filters-container mb-4">
                        <h3 class="filters-title">
                            <i class="fas fa-filter"></i> Filter Assignments
                        </h3>
                        <div class="grid-3">
                            <div class="form-group">
                                <label for="view_class_id" class="form-label">Select Class</label>
                                <select id="view_class_id" name="view_class_id" class="form-input form-select">
                                    <option value="">All Classes</option>
                                    <?php 
                                    mysqli_data_seek($class_result, 0);
                                    while($class = mysqli_fetch_assoc($class_result)): ?>
                                        <option value="<?php echo $class['id']; ?>">
                                            <?php echo htmlspecialchars($class['class_name']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="view_section_id" class="form-label">Select Section</label>
                                <select id="view_section_id" name="view_section_id" class="form-input form-select">
                                    <option value="">All Sections</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="view_teacher_filter" class="form-label">Teacher Status</label>
                                <select id="view_teacher_filter" name="view_teacher_filter" class="form-input form-select">
                                    <option value="">All Assignments</option>
                                    <option value="with_teacher">With Teacher Assigned</option>
                                    <option value="without_teacher">Without Teacher</option>
                                </select>
                            </div>
                        </div>
                        <div class="mt-4">
                            <button onclick="clearFilters()" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Clear Filters
                            </button>
                        </div>
                    </div>

                    <!-- Assignments List - Grouped by Class -->
                    <div id="assignments-container">
                        <?php if (!empty($grouped_by_class)): ?>
                            <?php foreach($grouped_by_class as $class_section => $assignments): ?>
                            <div class="class-section" data-class-section="<?php echo htmlspecialchars($class_section); ?>">
                                <div class="class-section-header">
                                    <i class="fas fa-school"></i> <?php echo htmlspecialchars($class_section); ?>
                                    <span style="float: right; background: rgba(255,255,255,0.2); padding: 5px 15px; border-radius: 20px; font-size: 0.9em;">
                                        <i class="fas fa-book"></i> <?php echo count($assignments); ?> subjects
                                    </span>
                                </div>
                                <div style="padding: 20px;">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Subject</th>
                                                <th>Teacher</th>
                                                <th>Terms</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($assignments as $assignment): 
                                                $hasTeacher = !empty($assignment['teacher_name']);
                                            ?>
                                            <tr id="assignment-<?php echo $assignment['class_id'] . '-' . $assignment['section_id'] . '-' . $assignment['subject_id']; ?>">
                                                <td>
                                                    <strong><?php echo htmlspecialchars($assignment['subject_name']); ?></strong>
                                                </td>
                                                <td class="teacher-cell-<?php echo $assignment['subject_id']; ?>">
                                                    <?php if ($hasTeacher): ?>
                                                        <span class="status-badge status-active">
                                                            <i class="fas fa-user"></i> <?php echo htmlspecialchars($assignment['teacher_name']); ?>
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="status-badge status-warning">
                                                            <i class="fas fa-exclamation-triangle"></i> Teacher Required
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="term-badge">
                                                        <i class="fas fa-calendar"></i> <?php echo $assignment['term_count']; ?> terms
                                                    </span>
                                                    <small class="text-gray-600" style="display: block; margin-top: 5px;">
                                                        <?php echo htmlspecialchars(substr($assignment['terms'], 0, 50)); ?>
                                                        <?php if(strlen($assignment['terms']) > 50) echo '...'; ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <div class="action-group">
                                                        <button onclick="editSubjectTeacher(<?php echo $assignment['class_id']; ?>, <?php echo $assignment['section_id']; ?>, <?php echo $assignment['subject_id']; ?>, '<?php echo $assignment['teacher_id']; ?>', '<?php echo htmlspecialchars($assignment['subject_name']); ?>')" 
                                                                class="action-btn action-btn-edit">
                                                            <i class="fas fa-edit"></i> Assign Teacher
                                                        </button>
                                                        <button onclick="confirmDeleteSubject(<?php echo $assignment['class_id']; ?>, <?php echo $assignment['section_id']; ?>, <?php echo $assignment['subject_id']; ?>, '<?php echo htmlspecialchars($assignment['subject_name']); ?>', '<?php echo htmlspecialchars($class_section); ?>')" 
                                                                class="action-btn action-btn-delete">
                                                            <i class="fas fa-trash"></i> Remove
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <div class="empty-state-icon">
                                    <i class="fas fa-book"></i>
                                </div>
                                <h4 class="empty-state-title">No Subject Assignments Found</h4>
                                <p class="empty-state-description">Start by assigning subjects to classes using the form in the Assign Subject tab.</p>
                                <button class="btn btn-primary" onclick="openTab('assign-tab')">
                                    <i class="fas fa-link mr-2"></i> Assign Subjects
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Edit Teacher Modal -->
    <div id="editTeacherModal" class="modal-overlay hidden">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">
                    <i class="fas fa-chalkboard-teacher"></i> Assign Teacher to Subject
                </h3>
                <button onclick="closeModal('editTeacherModal')" class="modal-close">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <form id="editTeacherForm">
                    <input type="hidden" id="edit_class_id" name="class_id">
                    <input type="hidden" id="edit_section_id" name="section_id">
                    <input type="hidden" id="edit_subject_id" name="subject_id">
                    
                    <div class="form-group">
                        <label class="form-label">Subject</label>
                        <input type="text" id="edit_subject_name" class="form-input" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Select Teacher</label>
                        <select id="edit_teacher_id" name="teacher_id" class="form-input form-select">
                            <option value="">-- Remove Teacher (Will show as Required) --</option>
                            <?php 
                            mysqli_data_seek($teacher_result, 0);
                            while($teacher = mysqli_fetch_assoc($teacher_result)): ?>
                                <option value="<?php echo $teacher['id']; ?>">
                                    <?php echo htmlspecialchars($teacher['full_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="alert alert-info mt-4">
                        <i class="fas fa-info-circle"></i>
                        <div>
                            This will update the teacher for <strong>ALL TERMS</strong> of this subject in this class.
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('editTeacherModal')">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="updateSubjectTeacher()">
                    <i class="fas fa-save"></i> Update All Terms
                </button>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal-overlay hidden">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">
                    <i class="fas fa-exclamation-triangle"></i> Confirm Delete
                </h3>
                <button onclick="closeModal('deleteModal')" class="modal-close">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <p id="deleteMessage" class="text-gray-700"></p>
                <input type="hidden" id="delete_class_id">
                <input type="hidden" id="delete_section_id">
                <input type="hidden" id="delete_subject_id">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('deleteModal')">Cancel</button>
                <button type="button" class="btn btn-danger" onclick="proceedDeleteSubject()">
                    <i class="fas fa-trash"></i> Delete from All Terms
                </button>
            </div>
        </div>
    </div>

<script>
    // ==================== GLOBAL VARIABLES ====================
    let selectedSubjects = new Set();
    let allTerms = <?php echo json_encode($all_terms); ?>;

    // ==================== UTILITY FUNCTIONS ====================
    function showMessage(message, type = 'success') {
        const messageContainer = document.getElementById('ajaxMessage');
        const messageContent = document.getElementById('ajaxMessageContent');
        
        messageContainer.classList.remove('hidden');
        
        messageContent.className = 'alert';
        
        if (type === 'success') {
            messageContent.classList.add('alert-success');
        } else if (type === 'error') {
            messageContent.classList.add('alert-danger');
        } else if (type === 'warning') {
            messageContent.classList.add('alert-warning');
        } else {
            messageContent.classList.add('alert-info');
        }
        
        messageContent.innerHTML = `
            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-triangle' : 'info-circle'}"></i>
            <div>${message}</div>
        `;
        
        setTimeout(() => {
            messageContainer.classList.add('hidden');
        }, 5000);
    }

    // ==================== SUBJECT SELECTION FUNCTIONS ====================
    function toggleSubject(element, subjectId) {
        const checkbox = document.getElementById('subject_' + subjectId);
        checkbox.checked = !checkbox.checked;
        
        if (checkbox.checked) {
            element.style.backgroundColor = '#dbeafe';
            element.style.borderColor = '#3b82f6';
            element.classList.add('selected');
            selectedSubjects.add(subjectId);
        } else {
            element.style.backgroundColor = 'white';
            element.style.borderColor = '#e5e7eb';
            element.classList.remove('selected');
            selectedSubjects.delete(subjectId);
        }
        
        updateSubjectCounter();
    }

    function updateSubjectSelection(checkbox, subjectId) {
        const element = checkbox.closest('.subject-checkbox-item');
        if (checkbox.checked) {
            element.style.backgroundColor = '#dbeafe';
            element.style.borderColor = '#3b82f6';
            element.classList.add('selected');
            selectedSubjects.add(subjectId);
        } else {
            element.style.backgroundColor = 'white';
            element.style.borderColor = '#e5e7eb';
            element.classList.remove('selected');
            selectedSubjects.delete(subjectId);
        }
        
        updateSubjectCounter();
    }

    function selectAllSubjects() {
        document.querySelectorAll('.subject-checkbox-item').forEach(element => {
            const checkbox = element.querySelector('input[type="checkbox"]');
            checkbox.checked = true;
            element.style.backgroundColor = '#dbeafe';
            element.style.borderColor = '#3b82f6';
            element.classList.add('selected');
            selectedSubjects.add(parseInt(checkbox.value));
        });
        updateSubjectCounter();
    }

    function deselectAllSubjects() {
        document.querySelectorAll('.subject-checkbox-item').forEach(element => {
            const checkbox = element.querySelector('input[type="checkbox"]');
            checkbox.checked = false;
            element.style.backgroundColor = 'white';
            element.style.borderColor = '#e5e7eb';
            element.classList.remove('selected');
        });
        selectedSubjects.clear();
        updateSubjectCounter();
    }

    function updateSubjectCounter() {
        const count = selectedSubjects.size;
        const infoDiv = document.getElementById('selectedSubjectsInfo');
        const countSpan = document.getElementById('selectedCount');
        
        if (countSpan) {
            countSpan.textContent = count;
        }
        
        if (count > 0) {
            infoDiv.style.display = 'block';
        } else {
            infoDiv.style.display = 'none';
        }
    }

    // ==================== FORM SUBMISSION ====================
    function submitSubjectAssignForm(form) {
        console.log('Submitting subject assignment form...');
        
        const classId = document.getElementById('class_id')?.value;
        const sectionId = document.getElementById('section_id')?.value;
        
        if (!classId || !sectionId) {
            showMessage('Please select class and section', 'error');
            return;
        }
        
        if (selectedSubjects.size === 0) {
            showMessage('Please select at least one subject', 'error');
            return;
        }
        
        const submitBtn = document.getElementById('assignSubjectBtn');
        const originalText = submitBtn.innerHTML;
        
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Assigning to all terms...';
        submitBtn.disabled = true;
        
        const formData = new FormData();
        formData.append('action', 'assign_multiple_subjects_to_all_terms');
        formData.append('class_id', classId);
        formData.append('section_id', sectionId);
        formData.append('teacher_id', document.getElementById('teacher_id')?.value || '');
        formData.append('subjects', JSON.stringify(Array.from(selectedSubjects)));
        
        fetch('ajax_subject_assign.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showMessage(data.message, 'success');
                document.getElementById('subjectAssignForm').reset();
                deselectAllSubjects();
                setTimeout(() => {
                    location.reload();
                }, 2000);
            } else {
                showMessage(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showMessage('Network error: ' + error.message, 'error');
        })
        .finally(() => {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        });
    }

    // ==================== SECTION LOADING ====================
    function loadSections(classId, targetElementId) {
        if (!classId) {
            const sectionSelect = document.getElementById(targetElementId);
            if (sectionSelect) {
                sectionSelect.innerHTML = '<option value="">Select Section</option>';
            }
            return;
        }
        
        fetch(`get_sectionssss.php?class_id=${classId}`)
            .then(response => response.json())
            .then(sections => {
                const sectionSelect = document.getElementById(targetElementId);
                if (sectionSelect) {
                    sectionSelect.innerHTML = '<option value="">Select Section</option>';
                    
                    if (Array.isArray(sections) && sections.length > 0) {
                        sections.forEach(section => {
                            const option = document.createElement('option');
                            option.value = section.id;
                            option.textContent = section.section_name;
                            sectionSelect.appendChild(option);
                        });
                    }
                }
            })
            .catch(error => {
                console.error('Error loading sections:', error);
            });
    }

    // ==================== EDIT TEACHER FUNCTIONS ====================
    function editSubjectTeacher(classId, sectionId, subjectId, teacherId, subjectName) {
        document.getElementById('edit_class_id').value = classId;
        document.getElementById('edit_section_id').value = sectionId;
        document.getElementById('edit_subject_id').value = subjectId;
        document.getElementById('edit_subject_name').value = subjectName;
        document.getElementById('edit_teacher_id').value = teacherId || '';
        
        document.getElementById('editTeacherModal').classList.remove('hidden');
    }

    function updateSubjectTeacher() {
        const classId = document.getElementById('edit_class_id').value;
        const sectionId = document.getElementById('edit_section_id').value;
        const subjectId = document.getElementById('edit_subject_id').value;
        const teacherId = document.getElementById('edit_teacher_id').value;
        
        const formData = new FormData();
        formData.append('action', 'update_subject_teacher');
        formData.append('class_id', classId);
        formData.append('section_id', sectionId);
        formData.append('subject_id', subjectId);
        formData.append('teacher_id', teacherId);
        
        fetch('ajax_subject_assign.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showMessage('Teacher updated for all terms', 'success');
                closeModal('editTeacherModal');
                
                // Update teacher display in the table without reload
                const teacherCell = document.querySelector(`.teacher-cell-${subjectId}`);
                if (teacherCell) {
                    if (teacherId) {
                        const teacherName = document.getElementById('edit_teacher_id').selectedOptions[0].text;
                        teacherCell.innerHTML = `<span class="status-badge status-active"><i class="fas fa-user"></i> ${teacherName}</span>`;
                    } else {
                        teacherCell.innerHTML = `<span class="status-badge status-warning"><i class="fas fa-exclamation-triangle"></i> Teacher Required</span>`;
                    }
                }
            } else {
                showMessage(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showMessage('Network error: ' + error.message, 'error');
        });
    }

    // ==================== DELETE FUNCTIONS ====================
    function confirmDeleteSubject(classId, sectionId, subjectId, subjectName, classSection) {
        document.getElementById('delete_class_id').value = classId;
        document.getElementById('delete_section_id').value = sectionId;
        document.getElementById('delete_subject_id').value = subjectId;
        document.getElementById('deleteMessage').innerHTML = `Are you sure you want to remove <strong>${subjectName}</strong> from <strong>${classSection}</strong> for <strong>ALL TERMS</strong>? This action cannot be undone.`;
        document.getElementById('deleteModal').classList.remove('hidden');
    }

    function proceedDeleteSubject() {
        const classId = document.getElementById('delete_class_id').value;
        const sectionId = document.getElementById('delete_section_id').value;
        const subjectId = document.getElementById('delete_subject_id').value;
        
        const formData = new FormData();
        formData.append('action', 'delete_subject_from_all_terms');
        formData.append('class_id', classId);
        formData.append('section_id', sectionId);
        formData.append('subject_id', subjectId);
        
        const deleteBtn = document.querySelector('#deleteModal .btn-danger');
        const originalText = deleteBtn.innerHTML;
        deleteBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Deleting...';
        deleteBtn.disabled = true;
        
        fetch('ajax_subject_assign.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showMessage(data.message, 'success');
                closeModal('deleteModal');
                
                // Remove the row from the table
                const rowId = `assignment-${classId}-${sectionId}-${subjectId}`;
                const row = document.getElementById(rowId);
                if (row) {
                    row.remove();
                }
                
                // Check if class section is empty
                setTimeout(() => {
                    location.reload();
                }, 2000);
            } else {
                showMessage(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showMessage('Network error: ' + error.message, 'error');
        })
        .finally(() => {
            deleteBtn.innerHTML = originalText;
            deleteBtn.disabled = false;
        });
    }

    // ==================== FILTER FUNCTIONS ====================
    function clearFilters() {
        document.getElementById('view_class_id').value = '';
        document.getElementById('view_section_id').innerHTML = '<option value="">All Sections</option>';
        document.getElementById('view_teacher_filter').value = '';
        
        // Show all class sections
        document.querySelectorAll('.class-section').forEach(section => {
            section.style.display = 'block';
        });
    }

    // ==================== MODAL FUNCTIONS ====================
    function closeModal(modalId) {
        document.getElementById(modalId).classList.add('hidden');
    }

    // ==================== TAB NAVIGATION ====================
    function openTab(tabId) {
        document.querySelectorAll('.tab-content').forEach(tab => tab.classList.add('hidden'));
        document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
        
        document.getElementById(tabId).classList.remove('hidden');
        const activeBtn = document.getElementById(tabId + '-btn');
        if (activeBtn) {
            activeBtn.classList.add('active');
        }
    }

    // ==================== INITIALIZATION ====================
    document.addEventListener('DOMContentLoaded', function() {
        // Set up tabs
        openTab('assign-tab');
        
        // Tab button events
        document.getElementById('assign-tab-btn')?.addEventListener('click', () => openTab('assign-tab'));
        document.getElementById('view-tab-btn')?.addEventListener('click', () => openTab('view-tab'));
        
        // Load sections for class selection
        document.getElementById('class_id')?.addEventListener('change', function() {
            loadSections(this.value, 'section_id');
        });
        
        document.getElementById('view_class_id')?.addEventListener('change', function() {
            loadSections(this.value, 'view_section_id');
        });
        
        // Filter functionality
        document.getElementById('view_class_id')?.addEventListener('change', filterAssignments);
        document.getElementById('view_section_id')?.addEventListener('change', filterAssignments);
        document.getElementById('view_teacher_filter')?.addEventListener('change', filterAssignments);
        
        // Form submission
        document.getElementById('subjectAssignForm')?.addEventListener('submit', function(e) {
            e.preventDefault();
            submitSubjectAssignForm(this);
        });
        
        // Update clock
        updateClock();
        setInterval(updateClock, 1000);
    });

    function updateClock() {
        const now = new Date();
        const date = now.toLocaleDateString('en-US', { 
            weekday: 'long', 
            year: 'numeric', 
            month: 'long', 
            day: 'numeric' 
        });
        const time = now.toLocaleTimeString('en-US', { hour12: true });
        
        const dateElement = document.getElementById('current-date');
        const timeElement = document.getElementById('current-time');
        
        if (dateElement) dateElement.textContent = date;
        if (timeElement) timeElement.textContent = time;
    }

    // Filter assignments function
    function filterAssignments() {
        const classId = document.getElementById('view_class_id').value;
        const sectionId = document.getElementById('view_section_id').value;
        const teacherFilter = document.getElementById('view_teacher_filter').value;
        
        // This would typically make an AJAX call to filter the data
        // For now, we'll just reload the page with filters in URL
        let url = window.location.pathname;
        const params = new URLSearchParams();
        if (classId) params.append('class_id', classId);
        if (sectionId) params.append('section_id', sectionId);
        if (teacherFilter) params.append('teacher_filter', teacherFilter);
        
        if (params.toString()) {
            url += '?' + params.toString();
        }
        
        window.location.href = url;
    }

    // Close modals when clicking outside
    window.onclick = function(event) {
        if (event.target.classList.contains('modal-overlay')) {
            event.target.classList.add('hidden');
        }
    }
</script>
</body>
</html>
<?php include "include/footer.php"; ?>