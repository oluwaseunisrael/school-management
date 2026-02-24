<?php
// Set timezone for Nigeria (UTC+1)
date_default_timezone_set('Africa/Lagos');
ob_start();

include 'include/header.php';
include '../config/conn.php';
require '../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;

// Check if logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$attendance_date = isset($_GET['attendance_date']) ? $_GET['attendance_date'] : date('Y-m-d');
$class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
$section_id = isset($_GET['section_id']) ? intval($_GET['section_id']) : 0;

// Fetch active terms and get current term
$terms_query = "SELECT id, term_name, start_date, end_date FROM terms WHERE status = 'active' ORDER BY start_date DESC";
$terms_result = mysqli_query($conn, $terms_query);

// Get current term (automatically select based on date)
$current_date = date('Y-m-d');
$current_term_query = "SELECT id, term_name FROM terms WHERE status = 'active' AND start_date <= '$current_date' AND end_date >= '$current_date' LIMIT 1";
$current_term_result = mysqli_query($conn, $current_term_query);

if ($current_term_result && mysqli_num_rows($current_term_result) > 0) {
    $current_term = mysqli_fetch_assoc($current_term_result);
    $current_term_id = $current_term['id'];
    $current_term_name = $current_term['term_name'];
} else {
    // Fallback: get the most recent active term
    $fallback_query = "SELECT id, term_name FROM terms WHERE status = 'active' ORDER BY start_date DESC LIMIT 1";
    $fallback_result = mysqli_query($conn, $fallback_query);
    if ($fallback_result && mysqli_num_rows($fallback_result) > 0) {
        $current_term = mysqli_fetch_assoc($fallback_result);
        $current_term_id = $current_term['id'];
        $current_term_name = $current_term['term_name'];
    } else {
        $current_term_id = 0;
        $current_term_name = 'No Active Term';
    }
}

// Get term_id from GET parameter or use current term
$term_id = isset($_GET['term_id']) ? intval($_GET['term_id']) : $current_term_id;

// Fetch active classes
$classes_query = "SELECT id, class_name FROM classes WHERE status = 'active' ORDER BY class_name";
$classes_result = mysqli_query($conn, $classes_query);

// Fetch sections based on selected class
$sections = [];
if ($class_id > 0) {
    $sections_query = "SELECT id, section_name FROM sections WHERE class_id = $class_id AND status = 'active' ORDER BY section_name";
    $sections_result = mysqli_query($conn, $sections_query);
    if ($sections_result) {
        while ($section = mysqli_fetch_assoc($sections_result)) {
            $sections[] = $section;
        }
    }
}

// Fetch students based on selected class and section
$students = [];
if ($class_id > 0 && $section_id > 0 && $term_id > 0) {
    $students_query = "SELECT id, student_id, full_name, roll_number, email 
                       FROM students 
                       WHERE class = $class_id AND section = $section_id AND status = 'active' 
                       ORDER BY roll_number";
    $students_result = mysqli_query($conn, $students_query);
    if ($students_result) {
        while ($student = mysqli_fetch_assoc($students_result)) {
            $students[] = $student;
        }
    }
}

// Check existing attendance
$existing_attendance = [];
$attendance_exists = false;
if ($class_id > 0 && $section_id > 0 && $term_id > 0 && !empty($attendance_date)) {
    $check_attendance_query = "SELECT student_id, status, recorded_at 
                               FROM attendance 
                               WHERE class_id = $class_id 
                               AND section_id = $section_id 
                               AND term_id = $term_id
                               AND attendance_date = '$attendance_date'";
    $check_attendance_result = mysqli_query($conn, $check_attendance_query);
    if ($check_attendance_result) {
        if (mysqli_num_rows($check_attendance_result) > 0) {
            $attendance_exists = true;
            while ($row = mysqli_fetch_assoc($check_attendance_result)) {
                $existing_attendance[$row['student_id']] = $row;
            }
        }
    }
}

// Get term name for display
$term_name = 'No Term Selected';
if ($term_id > 0) {
    $term_name_query = "SELECT term_name FROM terms WHERE id = $term_id AND status = 'active'";
    $term_name_result = mysqli_query($conn, $term_name_query);
    if ($term_name_result && mysqli_num_rows($term_name_result) > 0) {
        $term_name_data = mysqli_fetch_assoc($term_name_result);
        $term_name = $term_name_data['term_name'];
    }
}

// Calendar variables
$calendar_month = isset($_GET['calendar_month']) ? $_GET['calendar_month'] : date('Y-m');
$month_name = date('F Y', strtotime($calendar_month));
$first_day = date('N', strtotime($calendar_month . '-01'));
$days_in_month = date('t', strtotime($calendar_month . '-01'));

// Get calendar attendance data
$calendar_data = [];
if ($class_id > 0 && $section_id > 0 && $term_id > 0) {
    $calendar_query = "SELECT attendance_date, 
                       SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
                       SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent,
                       SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late,
                       SUM(CASE WHEN status = 'half_day' THEN 1 ELSE 0 END) as half_day
                       FROM attendance 
                       WHERE class_id = $class_id 
                       AND section_id = $section_id 
                       AND term_id = $term_id
                       AND DATE_FORMAT(attendance_date, '%Y-%m') = '$calendar_month'
                       GROUP BY attendance_date";
    $calendar_result = mysqli_query($conn, $calendar_query);
    if ($calendar_result) {
        while ($row = mysqli_fetch_assoc($calendar_result)) {
            $calendar_data[$row['attendance_date']] = $row;
        }
    }
}

ob_end_flush();
?>

<?php
// ... (your existing PHP code remains the same) ...
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Student Attendance - <?php echo $_SESSION['user_name'] ?? 'Administrator'; ?></title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        /* FIXED: Prevent mobile overflow */
        * {
            box-sizing: border-box;
            max-width: 100%;
        }
        
        body {
            overflow-x: hidden;
            width: 100%;
        }
        
        .main, .container {
            width: 100%;
            overflow-x: hidden;
        }
        
        @media (max-width: 768px) {
            /* Prevent horizontal overflow */
            html, body {
                overflow-x: hidden;
                position: relative;
            }
            
            /* Ensure containers don't cause overflow */
            .container {
                padding-left: 12px !important;
                padding-right: 12px !important;
                max-width: 100% !important;
                width: 100% !important;
            }
            
            /* Fix table overflow */
            .overflow-x-auto {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
                width: 100%;
                display: block;
            }
            
            /* Make table responsive */
            table {
                min-width: 100% !important;
                width: auto !important;
                table-layout: auto !important;
            }
            
            /* Reduce button sizes on mobile */
            button, .btn, input[type="button"], input[type="submit"], a.btn {
                padding: 10px 14px !important;
                font-size: 14px !important;
                min-height: 44px !important;
                width: auto !important;
                white-space: nowrap;
            }
            
            /* Adjust grid layouts for mobile */
            .grid {
                grid-template-columns: 1fr !important;
                gap: 12px !important;
                width: 100% !important;
            }
            
            /* Fix form input overflow */
            input, select, textarea {
                max-width: 100% !important;
                width: 100% !important;
            }
            
            /* Adjust padding */
            .dashboard-card, .stat-card, .quick-action-card {
                padding: 16px !important;
                margin-bottom: 12px !important;
                width: 100% !important;
            }
            
            /* Fix flex layouts */
            .flex {
                flex-wrap: wrap !important;
                gap: 8px !important;
            }
            
            /* Fix attendance status buttons */
            .attendance-status {
                padding: 6px 10px !important;
                font-size: 12px !important;
                margin: 4px !important;
                white-space: nowrap;
            }
            
            /* Adjust table cells */
            table td, table th {
                padding: 8px 6px !important;
                font-size: 13px !important;
                white-space: nowrap;
            }
            
            /* Fix radio button alignment */
            .inline-flex {
                display: inline-flex !important;
                align-items: center !important;
                margin: 2px !important;
            }
            
            /* Reduce text sizes */
            h1 { font-size: 1.4rem !important; }
            h2 { font-size: 1.2rem !important; }
            h3 { font-size: 1.1rem !important; }
            
            /* Fix message display */
            #success-message, #error-message {
                position: fixed !important;
                top: 70px !important;
                left: 50% !important;
                transform: translateX(-50%) !important;
                width: 90% !important;
                max-width: 400px !important;
                z-index: 1000 !important;
            }
        }
        
        @media (max-width: 480px) {
            /* Extra small devices */
            .container {
                padding-left: 8px !important;
                padding-right: 8px !important;
            }
            
            button, .btn {
                padding: 8px 12px !important;
                font-size: 13px !important;
            }
            
            .attendance-status {
                padding: 4px 8px !important;
                font-size: 11px !important;
            }
            
            table td, table th {
                padding: 6px 4px !important;
                font-size: 12px !important;
            }
            
            /* Make attendance options vertical on very small screens */
            .flex-wrap {
                flex-direction: column !important;
                align-items: flex-start !important;
            }
            
            .flex-wrap .inline-flex {
                margin-bottom: 4px !important;
            }
        }
        
        /* Force table to be scrollable on small screens */
        @media (max-width: 640px) {
            .table-container {
                position: relative;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
                margin: 0 -12px;
                padding: 0 12px;
            }
            
            .min-w-full {
                min-width: 800px; /* Ensure table has enough width */
            }
        }

        /* Base styles */
        .dashboard-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            transition: all 0.3s ease;
            width: 100%;
        }
        
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            position: relative;
            transition: all 0.3s ease;
            border-left: 4px solid;
            width: 100%;
        }
        
        .stat-card.total { border-left-color: #3b82f6; }
        .stat-card.present { border-left-color: #10b981; }
        .stat-card.absent { border-left-color: #ef4444; }
        .stat-card.late { border-left-color: #f59e0b; }
        
        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        
        .stat-icon.total { background: rgba(59, 130, 246, 0.1); color: #3b82f6; }
        .stat-icon.present { background: rgba(16, 185, 129, 0.1); color: #10b981; }
        .stat-icon.absent { background: rgba(239, 68, 68, 0.1); color: #ef4444; }
        .stat-icon.late { background: rgba(245, 158, 11, 0.1); color: #f59e0b; }
        
        .quick-action-card {
            transition: all 0.2s ease;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 1.25rem;
            text-align: center;
            background: white;
            width: 100%;
        }
        
        .quick-action-card:hover {
            border-color: #3b82f6;
            transform: translateY(-2px);
        }
        
        .gradient-text {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .attendance-status {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 500;
        }
        
        .status-present {
            background: #dcfce7;
            color: #166534;
        }
        
        .status-absent {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .status-late {
            background: #fef3c7;
            color: #92400e;
        }
        
        .status-half_day {
            background: #ede9fe;
            color: #5b21b6;
        }
        
        .calendar-day {
            height: 80px;
            border: 1px solid #e5e7eb;
            padding: 5px;
            position: relative;
            border-radius: 8px;
        }
        
        .calendar-day.today {
            border: 2px solid #3b82f6;
            background: #f0f9ff;
        }
        
        .calendar-day.has-attendance {
            background-color: #f0f9ff;
        }
        
        .attendance-stats {
            font-size: 11px;
            margin-top: 5px;
        }
        
        .qr-section {
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            border: 1px solid #bae6fd;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .qr-instructions {
            background: #f0f9ff;
            border-left: 4px solid #0ea5e9;
            padding: 1rem;
            margin: 1rem 0;
            border-radius: 8px;
        }
        
        .late-warning {
            background: #fef3c7;
            border: 1px solid #f59e0b;
            padding: 1rem;
            border-radius: 8px;
            margin: 1rem 0;
        }
        
        .term-badge {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        @keyframes fade-in-up {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .animate-fade-in-up {
            animation: fade-in-up 0.5s ease-out forwards;
        }
        
        .success-form {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
            70% { box-shadow: 0 0 0 10px rgba(16, 185, 129, 0); }
            100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
        }
        
        /* Message display styles */
        #success-message, #error-message {
            position: fixed;
            top: 80px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 1000;
            min-width: 300px;
            max-width: 90%;
            animation: slideDown 0.3s ease-out;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateX(-50%) translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(-50%) translateY(0);
            }
        }
        
        .hidden {
            display: none !important;
        }
        
        /* Scrollbar styling for better mobile experience */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        
        ::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }
        
        ::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 10px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: #555;
        }
    </style>
</head>
<body class="bg-gray-50">
    <main class="main">
        <div class="container mx-auto px-4 py-4">
            <!-- Header Section -->
            <div class="mb-6">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                    <div>
                        <h1 class="text-2xl md:text-3xl font-bold text-gray-800">Student Attendance System</h1>
                        <p class="text-gray-600 mt-1">Mark and manage student attendance per academic term</p>
                    </div>
                    <div class="flex items-center gap-4">
                        <div class="text-right">
                            <p class="text-sm text-gray-600"><?php echo date('l, F j, Y'); ?></p>
                            <p class="text-sm text-gray-600 font-medium" id="current-time"><?php echo date('H:i:s'); ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Current Term Status -->
            <?php if ($term_id > 0): ?>
            <div class="mb-6">
                <div class="bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-200 rounded-xl p-4 md:p-6">
                    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                        <div>
                            <div class="flex items-center gap-3 mb-2">
                                <div class="w-10 h-10 bg-blue-100 rounded-xl flex items-center justify-center">
                                    <i class="fas fa-calendar-star text-blue-600 text-xl"></i>
                                </div>
                                <div>
                                    <h3 class="text-lg md:text-xl font-bold text-gray-800">Current Term: <?php echo htmlspecialchars($term_name); ?></h3>
                                    <p class="text-gray-600 text-sm">Term-based attendance tracking</p>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="term-badge">
                                <i class="fas fa-clock mr-1"></i> Today: <?php echo date('M j, Y'); ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Stats Overview -->
            <?php if ($class_id > 0 && $section_id > 0 && $term_id > 0 && !empty($students)): 
                $present_count = 0;
                $absent_count = 0;
                $late_count = 0;
                $half_day_count = 0;
                
                foreach ($existing_attendance as $att) {
                    switch($att['status']) {
                        case 'present': $present_count++; break;
                        case 'absent': $absent_count++; break;
                        case 'late': $late_count++; break;
                        case 'half_day': $half_day_count++; break;
                    }
                }
                
                $total_students = count($students);
                $marked_count = $present_count + $absent_count + $late_count + $half_day_count;
            ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4 mb-6">
                <div class="stat-card total">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-xl md:text-2xl font-bold text-gray-800"><?php echo $total_students; ?></h3>
                            <p class="text-gray-600 text-sm mt-1">Total Students</p>
                        </div>
                        <div class="stat-icon total">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                    <div class="mt-3 md:mt-4 pt-3 border-t border-gray-100">
                        <div class="text-sm text-blue-600 flex items-center gap-1">
                            <i class="fas fa-user-check"></i>
                            <span><?php echo $marked_count; ?> marked today</span>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card present">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-xl md:text-2xl font-bold text-gray-800"><?php echo $present_count; ?></h3>
                            <p class="text-gray-600 text-sm mt-1">Present Today</p>
                        </div>
                        <div class="stat-icon present">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                    <div class="mt-3 md:mt-4 pt-3 border-t border-gray-100">
                        <div class="text-sm text-green-600 flex items-center gap-1">
                            <i class="fas fa-chart-line"></i>
                            <span><?php echo $total_students > 0 ? round(($present_count / $total_students) * 100) : 0; ?>% attendance rate</span>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card absent">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-xl md:text-2xl font-bold text-gray-800"><?php echo $absent_count; ?></h3>
                            <p class="text-gray-600 text-sm mt-1">Absent Today</p>
                        </div>
                        <div class="stat-icon absent">
                            <i class="fas fa-user-times"></i>
                        </div>
                    </div>
                    <div class="mt-3 md:mt-4 pt-3 border-t border-gray-100">
                        <div class="text-sm text-red-600 flex items-center gap-1">
                            <i class="fas fa-exclamation-triangle"></i>
                            <span>Attendance required</span>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card late">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-xl md:text-2xl font-bold text-gray-800"><?php echo $late_count + $half_day_count; ?></h3>
                            <p class="text-gray-600 text-sm mt-1">Late/Half Day</p>
                        </div>
                        <div class="stat-icon late">
                            <i class="fas fa-clock"></i>
                        </div>
                    </div>
                    <div class="mt-3 md:mt-4 pt-3 border-t border-gray-100">
                        <div class="text-sm text-yellow-600 flex items-center gap-1">
                            <i class="fas fa-hourglass-half"></i>
                            <span>Timing records</span>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Late Warning -->
            <?php if (date('H:i') > '08:30'): ?>
            <div class="late-warning mb-6">
                <div class="flex items-start gap-3">
                    <i class="fas fa-exclamation-triangle text-yellow-500 mt-1"></i>
                    <div>
                        <p class="font-medium text-yellow-800">Late Attendance Notice</p>
                        <p class="text-sm text-yellow-700">It's after 8:30 AM. Students marking attendance now will be automatically marked as <span class="status-late font-medium">Late</span>.</p>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Main Content Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 md:gap-6 mb-8">
                <!-- Left Column -->
                <div class="lg:col-span-2 space-y-4 md:space-y-6">
                    <!-- QR Code Section -->
                    <div class="dashboard-card">
                        <div class="flex items-center justify-between mb-4 md:mb-6">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 md:w-10 md:h-10 bg-green-100 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-qrcode text-green-600 text-sm md:text-base"></i>
                                </div>
                                <h2 class="text-lg md:text-xl font-bold text-gray-800 gradient-text">QR Code Attendance</h2>
                            </div>
                        </div>
                        
                        <div class="qr-instructions">
                            <h4 class="font-semibold text-blue-800 mb-3 text-sm md:text-base">How QR Attendance Works:</h4>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 md:gap-4">
                                <div class="flex items-start gap-2">
                                    <div class="w-5 h-5 md:w-6 md:h-6 bg-blue-100 rounded-full flex items-center justify-center flex-shrink-0">
                                        <span class="text-blue-600 text-xs md:text-sm font-bold">1</span>
                                    </div>
                                    <div>
                                        <p class="text-xs md:text-sm font-medium text-gray-800">Generate QR Code</p>
                                        <p class="text-xs text-gray-600">Select term, class & section</p>
                                    </div>
                                </div>
                                <div class="flex items-start gap-2">
                                    <div class="w-5 h-5 md:w-6 md:h-6 bg-blue-100 rounded-full flex items-center justify-center flex-shrink-0">
                                        <span class="text-blue-600 text-xs md:text-sm font-bold">2</span>
                                    </div>
                                    <div>
                                        <p class="text-xs md:text-sm font-medium text-gray-800">Students Scan</p>
                                        <p class="text-xs text-gray-600">Use QR scanner app on phones</p>
                                    </div>
                                </div>
                                <div class="flex items-start gap-2">
                                    <div class="w-5 h-5 md:w-6 md:h-6 bg-blue-100 rounded-full flex items-center justify-center flex-shrink-0">
                                        <span class="text-blue-600 text-xs md:text-sm font-bold">3</span>
                                    </div>
                                    <div>
                                        <p class="text-xs md:text-sm font-medium text-gray-800">Auto Attendance</p>
                                        <p class="text-xs text-gray-600">System records automatically</p>
                                    </div>
                                </div>
                                <div class="flex items-start gap-2">
                                    <div class="w-5 h-5 md:w-6 md:h-6 bg-blue-100 rounded-full flex items-center justify-center flex-shrink-0">
                                        <span class="text-blue-600 text-xs md:text-sm font-bold">4</span>
                                    </div>
                                    <div>
                                        <p class="text-xs md:text-sm font-medium text-gray-800">Notifications</p>
                                        <p class="text-xs text-gray-600">Email alerts sent automatically</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <form id="qr-form" class="space-y-4">
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 md:gap-4">
                                <div>
                                    <label class="block text-xs md:text-sm font-medium text-gray-700 mb-2">
                                        <i class="fas fa-graduation-cap mr-1"></i> Select Term
                                    </label>
                                    <select name="qr_term_id" id="qr_term_id" 
                                            class="w-full px-3 py-2 md:px-4 md:py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent text-sm md:text-base" required>
                                        <option value="">Select Term</option>
                                        <?php 
                                        mysqli_data_seek($terms_result, 0);
                                        while ($term = mysqli_fetch_assoc($terms_result)): 
                                            $is_current = ($term['id'] == $current_term_id);
                                        ?>
                                            <option value="<?php echo $term['id']; ?>" <?php echo ($term_id == $term['id']) ? 'selected' : ''; ?>>
                                                <?php echo $term['term_name']; ?>
                                                <?php if ($is_current): ?> (Current)<?php endif; ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                
                                <div>
                                    <label class="block text-xs md:text-sm font-medium text-gray-700 mb-2">
                                        <i class="fas fa-school mr-1"></i> Select Class
                                    </label>
                                    <select name="qr_class_id" id="qr_class_id" 
                                            class="w-full px-3 py-2 md:px-4 md:py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent text-sm md:text-base" required>
                                        <option value="">Select Class</option>
                                        <?php 
                                        mysqli_data_seek($classes_result, 0);
                                        while ($class = mysqli_fetch_assoc($classes_result)): 
                                        ?>
                                            <option value="<?php echo $class['id']; ?>" <?php echo ($class_id == $class['id']) ? 'selected' : ''; ?>>
                                                <?php echo $class['class_name']; ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                
                                <div>
                                    <label class="block text-xs md:text-sm font-medium text-gray-700 mb-2">
                                        <i class="fas fa-layer-group mr-1"></i> Select Section
                                    </label>
                                    <select name="qr_section_id" id="qr_section_id" 
                                            class="w-full px-3 py-2 md:px-4 md:py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent text-sm md:text-base" required>
                                        <option value="">Select Section</option>
                                        <?php foreach ($sections as $section): ?>
                                            <option value="<?php echo $section['id']; ?>" <?php echo ($section_id == $section['id']) ? 'selected' : ''; ?>>
                                                <?php echo $section['section_name']; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="flex justify-center">
                                <button type="submit" id="generate-qr-btn" 
                                        class="bg-gradient-to-r from-green-600 to-emerald-600 hover:from-green-700 hover:to-emerald-700 text-white px-6 py-2 md:px-8 md:py-3 rounded-lg font-medium flex items-center gap-2 shadow-lg hover:shadow-xl transition-all text-sm md:text-base">
                                    <i class="fas fa-qrcode"></i> Generate QR Code
                                </button>
                            </div>
                        </form>
                        
                        <div id="qr-result-container" class="hidden mt-6">
                            <div class="bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-200 rounded-xl p-4 md:p-6">
                                <h4 class="font-semibold text-blue-800 mb-4 text-center text-sm md:text-base">Scan QR Code for Attendance</h4>
                                <div id="qr-image-container" class="flex justify-center mb-4"></div>
                                <div id="qr-term-info" class="text-center text-green-600 font-semibold mb-4 text-sm md:text-base"></div>
                                
                                <div class="bg-white p-3 md:p-4 rounded-lg border border-blue-100">
                                    <p class="text-xs md:text-sm text-blue-800 mb-2">
                                        <i class="fas fa-link mr-2"></i><strong>Alternative URL:</strong>
                                    </p>
                                    <p id="qr-alternative-url" class="text-xs md:text-sm bg-gray-50 p-2 rounded border break-all"></p>
                                </div>
                                
                                <div class="flex flex-wrap justify-center gap-2 md:gap-3 mt-4 md:mt-6">
                                    <button onclick="printQRCode()" 
                                            class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-2 md:px-4 md:py-2 rounded-lg flex items-center gap-2 text-sm">
                                        <i class="fas fa-print"></i> Print QR
                                    </button>
                                    <button onclick="copyQRURL()" 
                                            class="bg-purple-600 hover:bg-purple-700 text-white px-3 py-2 md:px-4 md:py-2 rounded-lg flex items-center gap-2 text-sm">
                                        <i class="fas fa-copy"></i> Copy URL
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Attendance Filter & Form -->
                    <div class="dashboard-card">
                        <div class="flex items-center justify-between mb-4 md:mb-6">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 md:w-10 md:h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-calendar-check text-blue-600 text-sm md:text-base"></i>
                                </div>
                                <h2 class="text-lg md:text-xl font-bold text-gray-800">Manual Attendance Entry</h2>
                            </div>
                        </div>
                        
                        <!-- Messages -->
                        <div id="success-message" class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4 hidden"></div>
                        <div id="error-message" class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4 hidden"></div>
                        
                        <!-- Filter Form -->
                        <form id="filter-form" class="mb-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4">
                                <div>
                                    <label class="block text-xs md:text-sm font-medium text-gray-700 mb-2">
                                        <i class="fas fa-graduation-cap mr-1"></i> Select Term
                                    </label>
                                    <select name="term_id" id="term_filter" 
                                            class="w-full px-3 py-2 md:px-4 md:py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm md:text-base" required>
                                        <option value="">Select Term</option>
                                        <?php 
                                        mysqli_data_seek($terms_result, 0);
                                        while ($term = mysqli_fetch_assoc($terms_result)): 
                                            $is_current = ($term['id'] == $current_term_id);
                                        ?>
                                            <option value="<?php echo $term['id']; ?>" <?php echo ($term_id == $term['id']) ? 'selected' : ''; ?>>
                                                <?php echo $term['term_name']; ?>
                                                <?php if ($is_current): ?> (Current)<?php endif; ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                
                                <div>
                                    <label class="block text-xs md:text-sm font-medium text-gray-700 mb-2">
                                        <i class="fas fa-school mr-1"></i> Select Class
                                    </label>
                                    <select name="class_id" id="class_filter" 
                                            class="w-full px-3 py-2 md:px-4 md:py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm md:text-base" required>
                                        <option value="">Select Class</option>
                                        <?php 
                                        mysqli_data_seek($classes_result, 0);
                                        while ($class = mysqli_fetch_assoc($classes_result)): 
                                        ?>
                                            <option value="<?php echo $class['id']; ?>" <?php echo ($class_id == $class['id']) ? 'selected' : ''; ?>>
                                                <?php echo $class['class_name']; ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                
                                <div>
                                    <label class="block text-xs md:text-sm font-medium text-gray-700 mb-2">
                                        <i class="fas fa-layer-group mr-1"></i> Select Section
                                    </label>
                                    <select name="section_id" id="section_filter" 
                                            class="w-full px-3 py-2 md:px-4 md:py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm md:text-base" required>
                                        <option value="">Select Section</option>
                                        <?php foreach ($sections as $section): ?>
                                            <option value="<?php echo $section['id']; ?>" <?php echo ($section_id == $section['id']) ? 'selected' : ''; ?>>
                                                <?php echo $section['section_name']; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div>
                                    <label class="block text-xs md:text-sm font-medium text-gray-700 mb-2">
                                        <i class="fas fa-calendar-day mr-1"></i> Select Date
                                    </label>
                                    <input type="date" name="attendance_date" id="attendance_date" 
                                           value="<?php echo $attendance_date; ?>"
                                           class="w-full px-3 py-2 md:px-4 md:py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm md:text-base" required>
                                </div>
                            </div>
                            
                            <div class="flex flex-wrap justify-center gap-2 md:gap-3 mt-4 md:mt-6">
                                <button type="submit" id="load-students-btn" 
                                        class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-4 py-2 md:px-6 md:py-3 rounded-lg font-medium flex items-center gap-2 text-sm md:text-base">
                                    <i class="fas fa-filter"></i> Load Students
                                </button>
                                <button type="button" id="clear-btn" 
                                        class="bg-gradient-to-r from-gray-600 to-slate-600 hover:from-gray-700 hover:to-slate-700 text-white px-4 py-2 md:px-6 md:py-3 rounded-lg font-medium flex items-center gap-2 text-sm md:text-base">
                                    <i class="fas fa-times"></i> Clear Filters
                                </button>
                            </div>
                        </form>
                        
                        <!-- Attendance Form -->
                        <?php if ($class_id > 0 && $section_id > 0 && $term_id > 0): ?>
                        <div id="attendance-form-container">
                            <div class="border-t border-gray-200 pt-4 md:pt-6">
                                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-3 md:gap-0 mb-4 md:mb-6">
                                    <div class="mb-2 md:mb-0">
                                        <h3 class="text-base md:text-lg font-semibold text-gray-800">
                                            <?php 
                                            $class_name = mysqli_fetch_assoc(mysqli_query($conn, "SELECT class_name FROM classes WHERE id = $class_id"))['class_name'] ?? 'Unknown Class';
                                            $section_name = mysqli_fetch_assoc(mysqli_query($conn, "SELECT section_name FROM sections WHERE id = $section_id"))['section_name'] ?? 'Unknown Section';
                                            ?>
                                            <span class="text-blue-600"><?php echo $class_name; ?></span> - 
                                            <span class="text-indigo-600"><?php echo $section_name; ?></span>
                                        </h3>
                                        <p class="text-xs md:text-sm text-gray-600">
                                            Term: <span class="font-semibold"><?php echo $term_name; ?></span> | 
                                            Date: <span class="font-semibold"><?php echo date('d M Y', strtotime($attendance_date)); ?></span>
                                        </p>
                                    </div>
                                    
                                    <?php if ($attendance_exists): ?>
                                        <span class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-xs md:text-sm font-medium">
                                            <i class="fas fa-info-circle mr-1"></i> Attendance Recorded
                                        </span>
                                    <?php endif; ?>
                                </div>
                                
                                <?php if (!empty($students)): ?>
                                <form id="attendance-form" method="POST" class="dashboard-card">
                                    <input type="hidden" name="class_id" value="<?php echo $class_id; ?>">
                                    <input type="hidden" name="section_id" value="<?php echo $section_id; ?>">
                                    <input type="hidden" name="term_id" value="<?php echo $term_id; ?>">
                                    <input type="hidden" name="attendance_date" value="<?php echo $attendance_date; ?>">
                                    
                                    <!-- Mobile-friendly table container -->
                                    <div class="table-container">
                                        <div class="overflow-x-auto rounded-lg border border-gray-200">
                                            <table class="min-w-full divide-y divide-gray-200">
                                                <thead class="bg-gray-50">
                                                    <tr>
                                                        <th class="px-4 py-2 md:px-6 md:py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Roll No</th>
                                                        <th class="px-4 py-2 md:px-6 md:py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Student ID</th>
                                                        <th class="px-4 py-2 md:px-6 md:py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Name</th>
                                                        <th class="px-4 py-2 md:px-6 md:py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Status</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="bg-white divide-y divide-gray-200">
                                                    <?php foreach ($students as $student): 
                                                        $status = isset($existing_attendance[$student['id']]) ? $existing_attendance[$student['id']]['status'] : 'present';
                                                    ?>
                                                        <tr class="hover:bg-gray-50">
                                                            <td class="px-4 py-3 md:px-6 md:py-4 whitespace-nowrap">
                                                                <span class="text-xs md:text-sm font-medium text-gray-900"><?php echo $student['roll_number']; ?></span>
                                                            </td>
                                                            <td class="px-4 py-3 md:px-6 md:py-4 whitespace-nowrap">
                                                                <span class="text-xs md:text-sm text-gray-600"><?php echo $student['student_id']; ?></span>
                                                            </td>
                                                            <td class="px-4 py-3 md:px-6 md:py-4 whitespace-nowrap">
                                                                <div class="text-xs md:text-sm font-medium text-gray-900"><?php echo $student['full_name']; ?></div>
                                                            </td>
                                                            <td class="px-4 py-3 md:px-6 md:py-4 whitespace-nowrap">
                                                                <div class="flex flex-wrap gap-2 md:gap-3">
                                                                    <label class="inline-flex items-center">
                                                                        <input type="radio" name="attendance[<?php echo $student['id']; ?>]" value="present" 
                                                                            <?php echo ($status == 'present') ? 'checked' : ''; ?> 
                                                                            class="h-3 w-3 md:h-4 md:w-4 text-green-600 focus:ring-green-500 border-gray-300">
                                                                        <span class="ml-1 md:ml-2 attendance-status status-present">Present</span>
                                                                    </label>
                                                                    <label class="inline-flex items-center">
                                                                        <input type="radio" name="attendance[<?php echo $student['id']; ?>]" value="absent" 
                                                                            <?php echo ($status == 'absent') ? 'checked' : ''; ?> 
                                                                            class="h-3 w-3 md:h-4 md:w-4 text-red-600 focus:ring-red-500 border-gray-300">
                                                                        <span class="ml-1 md:ml-2 attendance-status status-absent">Absent</span>
                                                                    </label>
                                                                    <label class="inline-flex items-center">
                                                                        <input type="radio" name="attendance[<?php echo $student['id']; ?>]" value="late" 
                                                                            <?php echo ($status == 'late') ? 'checked' : ''; ?> 
                                                                            class="h-3 w-3 md:h-4 md:w-4 text-yellow-600 focus:ring-yellow-500 border-gray-300">
                                                                        <span class="ml-1 md:ml-2 attendance-status status-late">Late</span>
                                                                    </label>
                                                                    <label class="inline-flex items-center">
                                                                        <input type="radio" name="attendance[<?php echo $student['id']; ?>]" value="half_day" 
                                                                            <?php echo ($status == 'half_day') ? 'checked' : ''; ?> 
                                                                            class="h-3 w-3 md:h-4 md:w-4 text-purple-600 focus:ring-purple-500 border-gray-300">
                                                                        <span class="ml-1 md:ml-2 attendance-status status-half_day">Half Day</span>
                                                                    </label>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                    
                                    <div class="mt-4 md:mt-6 flex flex-wrap justify-center gap-2 md:gap-4">
                                        <button type="button" onclick="selectAllPresent()" 
                                                class="bg-green-500 hover:bg-green-600 text-white px-3 py-2 md:px-4 md:py-3 rounded-lg font-medium flex items-center gap-1 md:gap-2 text-sm">
                                            <i class="fas fa-check-circle"></i> All Present
                                        </button>
                                        <button type="button" onclick="selectAllAbsent()" 
                                                class="bg-red-500 hover:bg-red-600 text-white px-3 py-2 md:px-4 md:py-3 rounded-lg font-medium flex items-center gap-1 md:gap-2 text-sm">
                                            <i class="fas fa-times-circle"></i> All Absent
                                        </button>
                                        <button type="submit" id="save-attendance-btn" 
                                                class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-4 py-2 md:px-6 md:py-3 rounded-lg font-medium flex items-center gap-1 md:gap-2 text-sm md:text-base">
                                            <i class="fas fa-save"></i> Save Attendance
                                        </button>
                                    </div>
                                </form>
                                <?php else: ?>
                                <div class="text-center py-8 md:py-12 text-gray-500">
                                    <i class="fas fa-user-graduate text-3xl md:text-4xl mb-3 md:mb-4 opacity-50"></i>
                                    <p class="text-base md:text-lg font-medium mb-1 md:mb-2">No students found</p>
                                    <p class="text-xs md:text-sm">There are no active students in this class and section</p>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Right Column - Quick Actions -->
                <div class="space-y-4 md:space-y-6">
                    <!-- Quick Actions -->
                    <div class="dashboard-card">
                        <div class="flex items-center gap-3 mb-3 md:mb-4">
                            <div class="w-8 h-8 md:w-10 md:h-10 bg-purple-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-bolt text-purple-600 text-sm md:text-base"></i>
                            </div>
                            <h3 class="text-base md:text-lg font-semibold text-gray-800">Quick Actions</h3>
                        </div>
                        
                        <div class="grid grid-cols-2 gap-2 md:gap-3">
                            <a href="attendance_report.php" class="quick-action-card group">
                                <div class="w-8 h-8 md:w-10 md:h-10 bg-blue-50 rounded-lg flex items-center justify-center mx-auto mb-2 md:mb-3 group-hover:bg-blue-100 transition-colors">
                                    <i class="fas fa-chart-bar text-blue-600 text-base md:text-lg"></i>
                                </div>
                                <p class="text-xs md:text-sm font-medium text-gray-800">Reports</p>
                            </a>
                            
                            <a href="term_attendance_report.php?term_id=<?php echo (int)$term_id; ?>&class_id=<?php echo (int)$class_id; ?>&section_id=<?php echo (int)$section_id; ?>"
                               class="quick-action-card group">
                                <div class="w-8 h-8 md:w-10 md:h-10 bg-green-50 rounded-lg flex items-center justify-center mx-auto mb-2 md:mb-3 group-hover:bg-green-100 transition-colors">
                                    <i class="fas fa-file-alt text-green-600 text-base md:text-lg"></i>
                                </div>
                                <p class="text-xs md:text-sm font-medium text-gray-800">Term Reports</p>
                            </a>
                            
                            <?php if ($class_id > 0 && $section_id > 0 && $term_id > 0): ?>
                            <a href="export_attendance.php?term_id=<?php echo (int)$term_id; ?>&class_id=<?php echo (int)$class_id; ?>&section_id=<?php echo (int)$section_id; ?>"
                               class="quick-action-card group export-btn">
                                <div class="w-8 h-8 md:w-10 md:h-10 bg-orange-50 rounded-lg flex items-center justify-center mx-auto mb-2 md:mb-3 group-hover:bg-orange-100 transition-colors">
                                    <i class="fas fa-file-excel text-orange-600 text-base md:text-lg"></i>
                                </div>
                                <p class="text-xs md:text-sm font-medium text-gray-800">Export</p>
                            </a>
                            <?php else: ?>
                            <a href="#" class="quick-action-card group disabled" onclick="showMessage('❌ Select term, class, and section first', 'error'); return false;">
                                <div class="w-8 h-8 md:w-10 md:h-10 bg-gray-100 rounded-lg flex items-center justify-center mx-auto mb-2 md:mb-3">
                                    <i class="fas fa-file-excel text-gray-400 text-base md:text-lg"></i>
                                </div>
                                <p class="text-xs md:text-sm font-medium text-gray-400">Export</p>
                            </a>
                            <?php endif; ?>
                            
                            <a href="manage_exam.php" class="quick-action-card group">
                                <div class="w-8 h-8 md:w-10 md:h-10 bg-red-50 rounded-lg flex items-center justify-center mx-auto mb-2 md:mb-3 group-hover:bg-red-100 transition-colors">
                                    <i class="fas fa-calendar text-red-600 text-base md:text-lg"></i>
                                </div>
                                <p class="text-xs md:text-sm font-medium text-gray-800">Terms</p>
                            </a>
                        </div>
                    </div>

                    <!-- Today's Summary -->
                    <?php if ($class_id > 0 && $section_id > 0 && $term_id > 0): ?>
                    <div class="dashboard-card">
                        <div class="flex items-center gap-3 mb-3 md:mb-4">
                            <div class="w-8 h-8 md:w-10 md:h-10 bg-indigo-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-chart-pie text-indigo-600 text-sm md:text-base"></i>
                            </div>
                            <h3 class="text-base md:text-lg font-semibold text-gray-800">Today's Summary</h3>
                        </div>
                        
                        <div class="space-y-2 md:space-y-3">
                            <div class="flex justify-between items-center">
                                <span class="text-xs md:text-sm text-gray-600">Date:</span>
                                <span class="text-xs md:text-sm font-medium"><?php echo date('d M Y', strtotime($attendance_date)); ?></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-xs md:text-sm text-gray-600">Class:</span>
                                <span class="text-xs md:text-sm font-medium"><?php echo $class_name ?? 'N/A'; ?></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-xs md:text-sm text-gray-600">Section:</span>
                                <span class="text-xs md:text-sm font-medium"><?php echo $section_name ?? 'N/A'; ?></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-xs md:text-sm text-gray-600">Term:</span>
                                <span class="text-xs md:text-sm font-medium"><?php echo $term_name; ?></span>
                            </div>
                            <div class="pt-2 md:pt-3 border-t border-gray-200">
                                <div class="text-center">
                                    <p class="text-xs md:text-sm text-gray-600 mb-1 md:mb-2">Status</p>
                                    <?php if ($attendance_exists): ?>
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs md:text-sm font-medium bg-green-100 text-green-800">
                                            <i class="fas fa-check-circle mr-1"></i> Recorded
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs md:text-sm font-medium bg-yellow-100 text-yellow-800">
                                            <i class="fas fa-clock mr-1"></i> Pending
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <!-- JavaScript Section -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
    // ==================================================
    // ATTENDANCE SYSTEM JAVASCRIPT - MOBILE FIXED VERSION
    // ==================================================

    // Initialize when document is ready
    $(document).ready(function() {
        console.log('Attendance system initialized - Mobile optimized');
        
        // Update time every second
        updateCurrentTime();
        setInterval(updateCurrentTime, 1000);
        
        // Set max date to today
        const today = new Date().toISOString().split('T')[0];
        $('#attendance_date').attr('max', today);
        
        // If no date is set, set to today
        if (!$('#attendance_date').val()) {
            $('#attendance_date').val(today);
        }
        
        // Initialize sections based on selected class
        initializeSections();
        
        // Add animation to stat cards
        animateCards();
        
        // Check for URL messages
        checkUrlMessages();
        
        // Fix mobile viewport issues
        fixMobileViewport();
    });
    
    // Fix mobile viewport issues
    function fixMobileViewport() {
        // Prevent zoom on input focus
        $('input, select, textarea').on('focus', function() {
            if ($(window).width() < 768) {
                setTimeout(() => {
                    document.activeElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }, 300);
            }
        });
        
        // Fix iOS Safari 100vh issue
        function setFullHeight() {
            const vh = window.innerHeight * 0.01;
            document.documentElement.style.setProperty('--vh', `${vh}px`);
        }
        
        setFullHeight();
        window.addEventListener('resize', setFullHeight);
    }
    
    // Update current time
    function updateCurrentTime() {
        const now = new Date();
        const timeString = now.toLocaleTimeString('en-US', { 
            hour12: false,
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit'
        });
        $('#current-time').text(timeString);
    }
    
    // FIXED: Enhanced showMessage function for mobile
    function showMessage(message, type = 'success') {
        console.log(`[${type.toUpperCase()}] ${message}`);
        
        const successDiv = $('#success-message');
        const errorDiv = $('#error-message');
        
        // Hide both first
        successDiv.addClass('hidden').empty();
        errorDiv.addClass('hidden').empty();
        
        // Prepare HTML with icon
        const icon = type === 'success' ? 
            '<i class="fas fa-check-circle mr-2"></i>' : 
            '<i class="fas fa-exclamation-triangle mr-2"></i>';
        
        const html = `<div class="flex items-center text-sm md:text-base">${icon}${message}</div>`;
        
        let targetDiv;
        if (type === 'success') {
            targetDiv = successDiv;
            successDiv.html(html).removeClass('hidden');
        } else {
            targetDiv = errorDiv;
            errorDiv.html(html).removeClass('hidden');
        }
        
        // Auto-hide after 5 seconds
        setTimeout(() => {
            targetDiv.addClass('hidden');
        }, 5000);
        
        // Scroll to top smoothly on mobile
        if ($(window).width() < 768) {
            $('html, body').animate({
                scrollTop: 0
            }, 300);
        }
    }
    
    // Check for URL parameters that indicate messages
    function checkUrlMessages() {
        const urlParams = new URLSearchParams(window.location.search);
        const success = urlParams.get('success');
        const error = urlParams.get('error');
        
        if (success) {
            showMessage(decodeURIComponent(success), 'success');
            // Clean URL
            window.history.replaceState({}, document.title, window.location.pathname);
        }
        
        if (error) {
            showMessage(decodeURIComponent(error), 'error');
            // Clean URL
            window.history.replaceState({}, document.title, window.location.pathname);
        }
    }
    
    // Animate cards
    function animateCards() {
        const statCards = $('.stat-card');
        statCards.each((index, card) => {
            $(card).css('animation-delay', `${index * 0.1}s`);
            $(card).addClass('animate-fade-in-up');
        });
    }
    
    // Initialize sections
    function initializeSections() {
        // Trigger change for both forms if class is already selected
        $('#class_filter, #qr_class_id').each(function() {
            if ($(this).val()) {
                $(this).trigger('change');
            }
        });
    }
    
    // Dynamic sections loading - optimized for mobile
    $(document).on('change', '#class_filter, #qr_class_id', function() {
        const classId = $(this).val();
        const isQrForm = $(this).attr('id') === 'qr_class_id';
        const sectionSelect = isQrForm ? $('#qr_section_id') : $('#section_filter');
        
        if (!classId) {
            sectionSelect.prop('disabled', true).html('<option value="">Select Section</option>');
            return;
        }
        
        sectionSelect.prop('disabled', false);
        sectionSelect.html('<option value="">Loading...</option>');
        
        // Show loading indicator on mobile
        if ($(window).width() < 768) {
            showMessage('Loading sections...', 'success');
        }
        
        $.ajax({
            url: 'get_sectionss.php',
            type: 'GET',
            data: { class_id: classId },
            dataType: 'json',
            success: function(sections) {
                let options = '<option value="">Select Section</option>';
                
                if (sections && sections.length > 0) {
                    sections.forEach(section => {
                        options += `<option value="${section.id}">${section.section_name}</option>`;
                    });
                } else {
                    options = '<option value="">No sections</option>';
                }
                
                sectionSelect.html(options);
            },
            error: function(xhr, status, error) {
                console.error('Error loading sections:', error);
                sectionSelect.html('<option value="">Error</option>');
                showMessage('Error loading sections', 'error');
            }
        });
    });
    
    // Enhanced export function for mobile
    function exportAttendance() {
        // Get current filter values
        const termId = $('#term_filter').val();
        const classId = $('#class_filter').val();
        const sectionId = $('#section_filter').val();
        
        if (!termId || !classId || !sectionId) {
            showMessage('❌ Select term, class, and section first', 'error');
            return false;
        }
        
        // Get date range
        const startDate = '<?php echo date('Y-m-01'); ?>';
        const endDate = '<?php echo date('Y-m-d'); ?>';
        
        // Build export URL
        const exportUrl = `export_attendance.php?term_id=${termId}&class_id=${classId}&section_id=${sectionId}&start_date=${startDate}&end_date=${endDate}`;
        
        // Open in new tab/window to trigger download
        const newWindow = window.open(exportUrl, '_blank');
        
        // Check if popup was blocked
        if (!newWindow || newWindow.closed || typeof newWindow.closed == 'undefined') {
            showMessage('✅ Export started. Check your downloads folder.', 'success');
        } else {
            showMessage('✅ Export started in new tab', 'success');
        }
        
        return true;
    }
    
    // Add export button handler
    $(document).on('click', '.export-btn', function(e) {
        e.preventDefault();
        exportAttendance();
    });
    
    // Sync form selections for better mobile UX
    $(document).on('change', '#class_filter', function() {
        $('#qr_class_id').val($(this).val());
    });
    
    $(document).on('change', '#section_filter', function() {
        $('#qr_section_id').val($(this).val());
    });
    
    $(document).on('change', '#term_filter', function() {
        $('#qr_term_id').val($(this).val());
    });
    
    // QR Code Generation - mobile optimized
    $(document).on('submit', '#qr-form', function(e) {
        e.preventDefault();
        
        const termId = $('#qr_term_id').val();
        const classId = $('#qr_class_id').val();
        const sectionId = $('#qr_section_id').val();
        
        if (!termId || !classId || !sectionId) {
            showMessage('❌ Select term, class, and section', 'error');
            return;
        }
        
        const btn = $('#generate-qr-btn');
        const originalText = btn.html();
        btn.html('<span class="loading mr-2"></span> Generating...').prop('disabled', true);
        
        $.ajax({
            url: 'ajax_generate_qr.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    // Display QR code
                    const qrUrl = response.qr_filename + '?t=' + Date.now();
                    $('#qr-image-container').html(`<img src="${qrUrl}" alt="QR Code" class="mx-auto max-w-full md:max-w-xs border-2 border-green-500 rounded-lg shadow-lg">`);
                    $('#qr-term-info').html(`<strong>Valid until:</strong> ${new Date(response.expiry_time).toLocaleDateString()}`);
                    $('#qr-alternative-url').html(`<a href="${response.alternative_url}" target="_blank" class="text-blue-600 hover:underline">${response.alternative_url}</a>`);
                    $('#qr-result-container').removeClass('hidden');
                    
                    // Scroll to QR code on mobile
                    if ($(window).width() < 768) {
                        $('html, body').animate({
                            scrollTop: $('#qr-result-container').offset().top - 20
                        }, 300);
                    }
                    
                    showMessage('✅ QR Code generated!', 'success');
                } else {
                    showMessage('❌ ' + response.message, 'error');
                }
            },
            error: function(xhr, status, error) {
                console.error('QR generation error:', error);
                showMessage('❌ QR generation failed. Try again.', 'error');
            },
            complete: function() {
                btn.html(originalText).prop('disabled', false);
            }
        });
    });
    
    // Filter form - Load Students
    $(document).on('submit', '#filter-form', function(e) {
        e.preventDefault();
        
        const termId = $('#term_filter').val();
        const classId = $('#class_filter').val();
        const sectionId = $('#section_filter').val();
        const date = $('#attendance_date').val();
        
        if (!termId || !classId || !sectionId || !date) {
            showMessage('❌ Select all filters', 'error');
            return;
        }
        
        // Validate date
        const selectedDate = new Date(date);
        const today = new Date();
        selectedDate.setHours(0,0,0,0);
        today.setHours(0,0,0,0);
        
        if (selectedDate > today) {
            showMessage('❌ Cannot mark future dates', 'error');
            return;
        }
        
        const btn = $('#load-students-btn');
        const originalText = btn.html();
        btn.html('<span class="loading mr-2"></span> Loading...').prop('disabled', true);
        
        // Build URL with parameters
        const params = new URLSearchParams({
            term_id: termId,
            class_id: classId,
            section_id: sectionId,
            attendance_date: date,
            calendar_month: '<?php echo $calendar_month; ?>'
        });
        
        // Redirect to the same page with filter parameters
        window.location.href = 'student_attendance.php?' + params.toString();
    });
    
    // Clear button - mobile optimized
    $(document).on('click', '#clear-btn', function() {
        // Reset filters
        $('#term_filter, #class_filter, #qr_term_id, #qr_class_id').val('');
        $('#section_filter, #qr_section_id').prop('disabled', true).html('<option value="">Select Section</option>');
        $('#attendance_date').val(new Date().toISOString().split('T')[0]);
        $('#qr-result-container').addClass('hidden');
        
        showMessage('✅ Filters cleared', 'success');
        
        // Redirect to clean page after short delay
        setTimeout(() => {
            window.location.href = 'student_attendance.php';
        }, 1000);
    });
    
    // Attendance form submission - mobile optimized
    $(document).on('submit', '#attendance-form', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        // Validate that at least one student is marked
        const checkedRadios = $('input[name^="attendance["]:checked');
        const totalRadios = $('input[name^="attendance["]').length / 4;
        
        if (checkedRadios.length === 0) {
            showMessage('❌ Mark attendance for at least one student', 'error');
            return;
        }
        
        const btn = $('#save-attendance-btn');
        const originalBtnText = btn.html();
        btn.html('<span class="loading mr-2"></span> Saving...').prop('disabled', true);
        
        // Create FormData object from the form
        const formData = new FormData(this);
        
        // Send AJAX request
        $.ajax({
            url: 'ajax_save_attendance.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            timeout: 30000,
            
            success: function(response) {
                if (response.success) {
                    showMessage(response.message, 'success');
                    
                    // Update button to show success
                    btn.html('<i class="fas fa-check-circle mr-2"></i> Saved!');
                    btn.removeClass('from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700')
                       .addClass('bg-green-600 hover:bg-green-700');
                    
                    // Add success animation to form
                    $(this).addClass('success-form');
                    
                    // Reload page after 3 seconds
                    setTimeout(function() {
                        location.reload();
                    }, 3000);
                    
                } else {
                    showMessage(response.message || '❌ Failed to save', 'error');
                    btn.html(originalBtnText).prop('disabled', false);
                }
            },
            
            error: function(xhr, status, error) {
                console.error('AJAX error:', error);
                showMessage('❌ Server error. Try again.', 'error');
                btn.html(originalBtnText).prop('disabled', false);
            }
        });
    });
    
    // Utility functions for mobile
    function selectAllPresent() {
        $('input[type="radio"][value="present"]').prop('checked', true);
        updateRowColors();
        showMessage('✅ All marked as Present', 'success');
    }
    
    function selectAllAbsent() {
        $('input[type="radio"][value="absent"]').prop('checked', true);
        updateRowColors();
        showMessage('✅ All marked as Absent', 'success');
    }
    
    function updateRowColors() {
        $('input[name^="attendance["]:checked').each(function() {
            const row = $(this).closest('tr');
            const value = $(this).val();
            
            row.removeClass('bg-green-50 bg-red-50 bg-yellow-50 bg-purple-50');
            
            switch(value) {
                case 'present': row.addClass('bg-green-50'); break;
                case 'absent': row.addClass('bg-red-50'); break;
                case 'late': row.addClass('bg-yellow-50'); break;
                case 'half_day': row.addClass('bg-purple-50'); break;
            }
        });
    }
    
    // Update row colors when radio changes
    $(document).on('change', 'input[name^="attendance["]', function() {
        updateRowColors();
    });
    
    // Print QR code - mobile friendly
    function printQRCode() {
        const qrImg = $('#qr-image-container img');
        if (qrImg.length === 0) {
            showMessage('❌ No QR code to print', 'error');
            return;
        }
        
        // Use CSS print media query for better mobile printing
        const printContent = `
            <html>
            <head>
                <title>Print QR Code</title>
                <style>
                    @media print {
                        body { margin: 0; padding: 20px; }
                        img { max-width: 300px !important; margin: 20px auto; display: block; }
                        .no-print { display: none !important; }
                    }
                    body { font-family: Arial, sans-serif; text-align: center; padding: 20px; }
                    h2 { color: #333; margin-bottom: 20px; }
                    img { max-width: 300px; margin: 20px auto; border: 1px solid #ddd; padding: 10px; }
                    .info { background: #f5f5f5; padding: 15px; border-radius: 5px; margin: 20px 0; text-align: left; }
                    button { padding: 10px 20px; background: #3b82f6; color: white; border: none; border-radius: 5px; cursor: pointer; margin: 20px; }
                    button:hover { background: #2563eb; }
                </style>
            </head>
            <body>
                <h2>Attendance QR Code</h2>
                ${qrImg[0].outerHTML}
                <div class="info">
                    <p><strong>Valid until:</strong> ${$('#qr-term-info').text().replace('<strong>Valid until:</strong> ', '')}</p>
                    <p><strong>URL:</strong> ${$('#qr-alternative-url a').text()}</p>
                </div>
                <button onclick="window.print();" class="no-print">Print QR Code</button>
                <button onclick="window.close();" class="no-print">Close</button>
                <script>
                    // Auto-print on mobile
                    if (${$(window).width() < 768}) {
                        setTimeout(function() { window.print(); }, 500);
                    }
                <\/script>
            </body>
            </html>
        `;
        
        const printWindow = window.open('', '_blank');
        printWindow.document.write(printContent);
        printWindow.document.close();
    }
    
    function copyQRURL() {
        const url = $('#qr-alternative-url a').text();
        if (url) {
            navigator.clipboard.writeText(url).then(function() {
                showMessage('✅ URL copied', 'success');
            }, function(err) {
                showMessage('❌ Failed to copy URL', 'error');
            });
        }
    }
    
    // Mobile swipe functionality for table navigation
    let touchStartX = 0;
    let touchEndX = 0;
    
    $('.table-container').on('touchstart', function(e) {
        touchStartX = e.changedTouches[0].screenX;
    });
    
    $('.table-container').on('touchend', function(e) {
        touchEndX = e.changedTouches[0].screenX;
        handleSwipe();
    });
    
    function handleSwipe() {
        const swipeThreshold = 50;
        const diff = touchStartX - touchEndX;
        
        if (Math.abs(diff) > swipeThreshold) {
            const table = $('.table-container');
            const scrollAmount = $(window).width() * 0.7;
            
            if (diff > 0) {
                // Swipe left
                table.animate({ scrollLeft: table.scrollLeft() + scrollAmount }, 300);
            } else {
                // Swipe right
                table.animate({ scrollLeft: table.scrollLeft() - scrollAmount }, 300);
            }
        }
    }
    
    // Handle window resize
    $(window).on('resize', function() {
        // Adjust table min-width based on screen size
        if ($(window).width() < 640) {
            $('.min-w-full').css('min-width', '800px');
        } else {
            $('.min-w-full').css('min-width', '100%');
        }
    }).trigger('resize');
    
    // Prevent accidental form submission on mobile
    let lastClickTime = 0;
    $('button[type="submit"]').on('click', function(e) {
        const currentTime = new Date().getTime();
        if (currentTime - lastClickTime < 1000) {
            e.preventDefault();
            showMessage('⏳ Please wait...', 'error');
        }
        lastClickTime = currentTime;
    });
    </script>
</body>
</html>

<?php
include 'include/footer.php';
mysqli_close($conn);
?>