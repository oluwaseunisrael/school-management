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
$success = '';
$error = '';

// Fetch teachers
$teachers_query = "SELECT id, teacher_id, full_name, email FROM users WHERE role = 'teacher' AND status = 'active' ORDER BY full_name";
$teachers_result = mysqli_query($conn, $teachers_query);

// Check existing attendance
$existing_attendance = [];
$attendance_exists = false;
if (!empty($attendance_date)) {
    $check_attendance_query = "SELECT teacher_id, status, recorded_at 
                               FROM teacher_attendance 
                               WHERE attendance_date = '$attendance_date'";
    $check_attendance_result = mysqli_query($conn, $check_attendance_query);
    if ($check_attendance_result) {
        if (mysqli_num_rows($check_attendance_result) > 0) {
            $attendance_exists = true;
            while ($row = mysqli_fetch_assoc($check_attendance_result)) {
                $existing_attendance[$row['teacher_id']] = $row;
            }
        }
    } else {
        $error = "Error checking attendance: " . mysqli_error($conn);
    }
}

// Calendar variables
$calendar_month = isset($_GET['calendar_month']) ? $_GET['calendar_month'] : date('Y-m');
$month_name = date('F Y', strtotime($calendar_month));
$first_day = date('N', strtotime($calendar_month . '-01'));
$days_in_month = date('t', strtotime($calendar_month . '-01'));

// Get calendar attendance data
$calendar_data = [];
$calendar_query = "SELECT attendance_date, 
                   SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
                   SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent,
                   SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late,
                   SUM(CASE WHEN status = 'half_day' THEN 1 ELSE 0 END) as half_day
                   FROM teacher_attendance 
                   WHERE DATE_FORMAT(attendance_date, '%Y-%m') = '$calendar_month'
                   GROUP BY attendance_date";
$calendar_result = mysqli_query($conn, $calendar_query);
if ($calendar_result) {
    while ($row = mysqli_fetch_assoc($calendar_result)) {
        $calendar_data[$row['attendance_date']] = $row;
    }
} else {
    $error = "Error loading calendar data: " . mysqli_error($conn);
}

// Handle manual attendance submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_attendance'])) {
    $attendance_date = $_POST['attendance_date'];
    $attendance_data = $_POST['attendance'];
    
    if (!empty($attendance_data)) {
        mysqli_begin_transaction($conn);
        try {
            // Delete existing attendance for this date
            $delete_query = "DELETE FROM teacher_attendance WHERE attendance_date = '$attendance_date'";
            if (!mysqli_query($conn, $delete_query)) {
                throw new Exception("Error deleting existing attendance: " . mysqli_error($conn));
            }
            
            // Get current time for late calculation
            $current_time = date('H:i:s');
            
            foreach ($attendance_data as $teacher_id => $status) {
                $teacher_id = intval($teacher_id);
                $status = mysqli_real_escape_string($conn, $status);
                
                $insert_query = "INSERT INTO teacher_attendance (teacher_id, attendance_date, status, recorded_by, recorded_at) 
                                VALUES ($teacher_id, '$attendance_date', '$status', {$_SESSION['user_id']}, NOW())";
                if (!mysqli_query($conn, $insert_query)) {
                    throw new Exception("Error inserting attendance: " . mysqli_error($conn));
                }
            }
            
            mysqli_commit($conn);
            $success = "Teacher attendance recorded successfully!";
            
            // Set session variable to show success message after redirect
            $_SESSION['success_message'] = "Teacher attendance recorded successfully!";
            header('Location: teacher_attendance.php?attendance_date=' . $attendance_date);
            exit();
            
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error = "Error recording attendance: " . $e->getMessage();
        }
    } else {
        $error = "No attendance data submitted.";
    }
}

// Check for success message from session
if (isset($_SESSION['success_message'])) {
    $success = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

ob_end_flush();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Attendance - Admin Dashboard</title>
    
    <style>
        .dashboard-card {
            background: white;
         
            padding: 1.5rem;
            transition: all 0.3s ease;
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
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .status-present {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        
        .status-absent {
            background: #fee2e2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }
        
        .status-late {
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
        }
        
        .status-half_day {
            background: #ede9fe;
            color: #5b21b6;
            border: 1px solid #ddd6fe;
        }
        
        .calendar-day {
            height: 80px;
            border: 1px solid #e5e7eb;
            padding: 8px;
            position: relative;
            border-radius: 8px;
            background: white;
        }
        
        .calendar-day.today {
            border: 2px solid #3b82f6;
            background: #f0f9ff;
        }
        
        .calendar-day.has-attendance {
            background: #f8fafc;
            border-color: #c7d2fe;
        }
        
        .attendance-stats {
            font-size: 11px;
            margin-top: 5px;
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        
        .qr-section {
            background: linear-gradient(135deg, #f0f9ff 0%, #e6fffa 100%);
            border: 1px solid #c6f6d5;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .qr-code-container {
            text-align: center;
            margin: 20px 0;
        }
        
        .qr-instructions {
            background: white;
            border-left: 4px solid #38b2ac;
            padding: 1rem;
            margin: 1rem 0;
            border-radius: 8px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
        }
        
        .late-warning {
            background: #fef3c7;
            border: 1px solid #f59e0b;
            padding: 1rem;
            border-radius: 8px;
            margin: 1rem 0;
            font-size: 0.875rem;
        }
        
        .quick-action-card {
            transition: all 0.2s ease;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 1.25rem;
            text-align: center;
            background: white;
            cursor: pointer;
        }
      
        .stat-card {
            background: white;
            border-radius: 12px;
           
            padding: 1.5rem;
            position: relative;
            transition: all 0.3s ease;
            border-left: 4px solid;
        }
        
       
        
        .stat-card.today { border-left-color: #3b82f6; }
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
        
        .stat-icon.today { background: rgba(59, 130, 246, 0.1); color: #3b82f6; }
        .stat-icon.present { background: rgba(16, 185, 129, 0.1); color: #10b981; }
        .stat-icon.absent { background: rgba(239, 68, 68, 0.1); color: #ef4444; }
        .stat-icon.late { background: rgba(245, 158, 11, 0.1); color: #f59e0b; }
        
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 16px 24px;
            border-radius: 8px;
            z-index: 1001;
            opacity: 0;
            transform: translateX(100%);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            max-width: 400px;
        }
        
        .notification.show {
            opacity: 1;
            transform: translateX(0);
        }
        
        .notification.success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        
        .notification.error {
            background: #fee2e2;
            color: #b91c1c;
            border: 1px solid #fecaca;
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
        
        @media print {
            body * {
                visibility: hidden;
            }
            .qr-print-container, .qr-print-container * {
                visibility: visible;
            }
            .qr-print-container {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }
            .no-print {
                display: none !important;
            }
        }
        
        .attendance-option {
            transition: all 0.2s ease;
            border: 2px solid transparent;
            border-radius: 8px;
            padding: 0.5rem;
            cursor: pointer;
        }
        
        .attendance-option:hover {
            background: #f8fafc;
        }
        
        .attendance-option.selected {
            border-color: #3b82f6;
            background: #f0f9ff;
        }
        
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            border: 1px solid transparent;
        }
        
        .alert-success {
            background-color: #d1fae5;
            border-color: #a7f3d0;
            color: #065f46;
        }
        
        .alert-error {
            background-color: #fee2e2;
            border-color: #fecaca;
            color: #b91c1c;
        }
        
        .alert-info {
            background-color: #e0f2fe;
            border-color: #bae6fd;
            color: #0369a1;
        }
    </style>
</head>
<body class="bg-gray-50">
    <main class="main">
        <!-- Notification Container -->
        <div id="notification" class="notification"></div>

        <div class="container mx-auto px-4 py-8">
            <!-- Display PHP messages -->
            <?php if (!empty($success)): ?>
                <div id="php-success-message" class="alert alert-success mb-4">
                    <div class="flex items-center gap-2">
                        <i class="fas fa-check-circle"></i>
                        <span><?php echo htmlspecialchars($success); ?></span>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($error)): ?>
                <div id="php-error-message" class="alert alert-error mb-4">
                    <div class="flex items-center gap-2">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?php echo htmlspecialchars($error); ?></span>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Header Section -->
            <div class="mb-8">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                    <div>
                        <h1 class="text-2xl md:text-3xl font-bold ">Teacher Attendance</h1>
                        <p class="text-gray-600 mt-1">Manage teacher attendance records and QR code system</p>
                    </div>
                    <div class="flex items-center gap-4">
                        <div class="text-right hidden md:block">
                            <p class="text-sm text-gray-600">Administrator</p>
                            <p class="text-sm text-gray-600 font-medium"><?php echo date('l, F j, Y'); ?></p>
                        </div>
                        <a href="dashboard.php" class="flex items-center gap-2 bg-gray-100 hover:bg-gray-200 text-gray-800 px-4 py-2 rounded-lg transition-colors">
                            <i class="fas fa-arrow-left"></i>
                            Back to Dashboard
                        </a>
                    </div>
                </div>
            </div>

            <!-- Quick Stats -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
                <div class="stat-card today">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-bold text-gray-800">Today</h3>
                            <p class="text-gray-600 text-sm mt-1"><?php echo date('d M Y'); ?></p>
                        </div>
                        <div class="stat-icon today">
                            <i class="far fa-calendar-alt"></i>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card present">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-bold text-gray-800" id="present-count">0</h3>
                            <p class="text-gray-600 text-sm mt-1">Present Today</p>
                        </div>
                        <div class="stat-icon present">
                            <i class="fas fa-user-check"></i>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card absent">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-bold text-gray-800" id="absent-count">0</h3>
                            <p class="text-gray-600 text-sm mt-1">Absent Today</p>
                        </div>
                        <div class="stat-icon absent">
                            <i class="fas fa-user-times"></i>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card late">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-bold text-gray-800" id="late-count">0</h3>
                            <p class="text-gray-600 text-sm mt-1">Late Today</p>
                        </div>
                        <div class="stat-icon late">
                            <i class="fas fa-clock"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- QR Code Section -->
            <div class="dashboard-card mb-8">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
                    <h2 class="text-xl font-bold text-gray-800 gradient-text">QR Code Attendance System</h2>
                    <div class="text-sm text-blue-600 bg-blue-50 px-3 py-1 rounded-full">
                        <i class="fas fa-qrcode mr-1"></i> Yearly QR Code
                    </div>
                </div>

                <?php if (date('H:i') > '08:30'): ?>
                    <div class="late-warning mb-6">
                        <div class="flex items-start gap-3">
                            <i class="fas fa-exclamation-triangle text-yellow-600 mt-1"></i>
                            <div>
                                <p class="font-semibold text-yellow-800">Late Marking Period</p>
                                <p class="text-yellow-700 mt-1">It's after 8:30 AM. Teachers marking attendance now will be marked as <span class="status-late">Late</span>.</p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="qr-section">
                    <h3 class="text-lg font-semibold text-green-800 mb-4">Generate Yearly QR Code</h3>
                    
                    <div class="qr-instructions">
                        <h4 class="font-semibold text-gray-800 mb-3">How it works:</h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="flex items-start gap-3">
                                <div class="flex-shrink-0 w-8 h-8 bg-green-100 rounded-full flex items-center justify-center">
                                    <span class="text-green-600 font-bold">1</span>
                                </div>
                                <div>
                                    <p class="font-medium text-gray-800">Generate QR Code</p>
                                    <p class="text-sm text-gray-600 mt-1">Create a yearly QR code for teacher attendance</p>
                                </div>
                            </div>
                            
                            <div class="flex items-start gap-3">
                                <div class="flex-shrink-0 w-8 h-8 bg-green-100 rounded-full flex items-center justify-center">
                                    <span class="text-green-600 font-bold">2</span>
                                </div>
                                <div>
                                    <p class="font-medium text-gray-800">Scan & Record</p>
                                    <p class="text-sm text-gray-600 mt-1">Teachers scan with any QR app to mark attendance</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mt-4 pt-4 border-t border-gray-200">
                            <div class="flex items-center gap-2 text-sm text-gray-600">
                                <i class="fas fa-envelope text-blue-600"></i>
                                <span>Email notifications sent to admin and teacher</span>
                            </div>
                            <div class="flex items-center gap-2 text-sm text-gray-600 mt-2">
                                <i class="fas fa-calendar-check text-green-600"></i>
                                <span>Valid for 1 year from generation date</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="flex flex-wrap gap-4 items-center mt-6">
                        <button type="button" id="generate-teacher-qr-btn" 
                            class="bg-green-600 hover:bg-green-700 text-white px-6 py-3 rounded-lg font-medium transition-colors flex items-center gap-3">
                            <i class="fas fa-qrcode"></i>
                            Generate Yearly QR Code
                        </button>
                        
                        <a href="export_teacher_attendance_month.php?month=<?php echo htmlspecialchars($calendar_month); ?>"
                           class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg font-medium transition-colors flex items-center gap-3">
                           <i class="fas fa-file-excel"></i>
                           Export Monthly Report
                        </a>
                    </div>
                    
                    <div id="qr-result-container" class="hidden mt-6">
                        <div class="qr-code-container">
                            <h4 class="font-semibold text-gray-700 mb-3">Scan this QR code with any mobile app:</h4>
                            <div id="qr-image-container" class="p-4 bg-white rounded-lg inline-block shadow-lg"></div>
                            <p id="qr-expiry-time" class="text-sm text-green-600 font-semibold mt-3"></p>
                            
                            <div class="mt-4 p-4 bg-blue-50 rounded-lg">
                              <p class="text-sm font-medium text-blue-800 mb-2">Alternative URL:</p>
                              <p class="text-sm text-blue-700 break-all" id="qr-alternative-url"></p>
                            </div>
                            
                            <div class="mt-6 flex flex-wrap gap-4 justify-center">
                                <button onclick="printQRCode()" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2.5 rounded-lg font-medium transition-colors flex items-center gap-2">
                                    <i class="fas fa-print"></i>
                                    Print QR Code
                                </button>
                                <button onclick="shareQRCode()" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2.5 rounded-lg font-medium transition-colors flex items-center gap-2">
                                    <i class="fas fa-share-alt"></i>
                                    Share QR Code
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Content Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
                <!-- Left Column - Attendance Form -->
                <div class="lg:col-span-2">
                    <div class="dashboard-card">
                        <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
                            <h2 class="text-xl font-bold text-gray-800 gradient-text">Manual Attendance Entry</h2>
                            <div class="flex items-center gap-2">
                                <span class="text-sm text-gray-600">Current Time:</span>
                                <span id="current-time" class="font-mono font-medium text-blue-600"><?php echo date('H:i:s'); ?></span>
                            </div>
                        </div>

                        <!-- Filter Section -->
                        <div class="mb-6 bg-gray-50 p-4 rounded-lg">
                            <form id="filter-form" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Select Date</label>
                                    <input type="date" name="attendance_date" id="attendance_date" 
                                           value="<?php echo $attendance_date; ?>" 
                                           class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 bg-white" 
                                           required>
                                </div>
                                
                                <div class="flex items-end space-x-2">
                                    <button type="submit" id="load-teachers-btn" 
                                            class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2.5 rounded-lg font-medium transition-colors flex items-center gap-2">
                                        <i class="fas fa-filter"></i>
                                        Load Teachers
                                    </button>
                                    <button type="button" id="clear-btn" 
                                            class="bg-gray-600 hover:bg-gray-700 text-white px-6 py-2.5 rounded-lg font-medium transition-colors flex items-center gap-2">
                                        <i class="fas fa-times"></i>
                                        Clear
                                    </button>
                                </div>
                            </form>
                        </div>

                        <div id="attendance-container">
                            <?php if (!empty($attendance_date)): ?>
                                <?php if ($attendance_exists): ?>
                                    <div class="mb-4 p-3 bg-blue-50 border border-blue-200 rounded-lg">
                                        <div class="flex items-center gap-2">
                                            <i class="fas fa-info-circle text-blue-600"></i>
                                            <span class="text-sm text-blue-700">Attendance already recorded for this date</span>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (mysqli_num_rows($teachers_result) > 0): ?>
                                    <form id="attendance-form" method="POST" action="">
                                        <input type="hidden" name="attendance_date" value="<?php echo $attendance_date; ?>">
                                        <input type="hidden" name="submit_attendance" value="1">
                                        
                                        <div class="overflow-x-auto">
                                            <table class="min-w-full bg-white">
                                                <thead class="bg-gray-100 text-gray-700">
                                                    <tr>
                                                        <th class="py-3 px-4 text-left font-medium">Teacher ID</th>
                                                        <th class="py-3 px-4 text-left font-medium">Name</th>
                                                        <th class="py-3 px-4 text-left font-medium">Status</th>
                                                        <th class="py-3 px-4 text-left font-medium">Time</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="text-gray-600">
                                                    <?php 
                                                    mysqli_data_seek($teachers_result, 0);
                                                    while ($teacher = mysqli_fetch_assoc($teachers_result)): 
                                                        $status = isset($existing_attendance[$teacher['id']]) ? $existing_attendance[$teacher['id']]['status'] : '';
                                                        $time = isset($existing_attendance[$teacher['id']]) ? date('H:i', strtotime($existing_attendance[$teacher['id']]['recorded_at'])) : '';
                                                    ?>
                                                        <tr class="border-b border-gray-200 hover:bg-gray-50">
                                                            <td class="py-3 px-4 font-mono"><?php echo $teacher['teacher_id']; ?></td>
                                                            <td class="py-3 px-4">
                                                                <div class="font-medium"><?php echo $teacher['full_name']; ?></div>
                                                                <div class="text-xs text-gray-400"><?php echo $teacher['email']; ?></div>
                                                            </td>
                                                            <td class="py-3 px-4">
                                                                <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
                                                                    <label class="attendance-option <?php echo ($status == 'present') ? 'selected' : ''; ?>">
                                                                        <input type="radio" name="attendance[<?php echo $teacher['id']; ?>]" value="present" 
                                                                            <?php echo ($status == 'present') ? 'checked' : 'checked'; ?> 
                                                                            class="hidden">
                                                                        <div class="text-center">
                                                                            <div class="text-green-600 font-medium">Present</div>
                                                                        </div>
                                                                    </label>
                                                                    
                                                                    <label class="attendance-option <?php echo ($status == 'absent') ? 'selected' : ''; ?>">
                                                                        <input type="radio" name="attendance[<?php echo $teacher['id']; ?>]" value="absent" 
                                                                            <?php echo ($status == 'absent') ? 'checked' : ''; ?> 
                                                                            class="hidden">
                                                                        <div class="text-center">
                                                                            <div class="text-red-600 font-medium">Absent</div>
                                                                        </div>
                                                                    </label>
                                                                    
                                                                    <label class="attendance-option <?php echo ($status == 'late') ? 'selected' : ''; ?>">
                                                                        <input type="radio" name="attendance[<?php echo $teacher['id']; ?>]" value="late" 
                                                                            <?php echo ($status == 'late') ? 'checked' : ''; ?> 
                                                                            class="hidden">
                                                                        <div class="text-center">
                                                                            <div class="text-yellow-600 font-medium">Late</div>
                                                                        </div>
                                                                    </label>
                                                                    
                                                                    <label class="attendance-option <?php echo ($status == 'half_day') ? 'selected' : ''; ?>">
                                                                        <input type="radio" name="attendance[<?php echo $teacher['id']; ?>]" value="half_day" 
                                                                            <?php echo ($status == 'half_day') ? 'checked' : ''; ?> 
                                                                            class="hidden">
                                                                        <div class="text-center">
                                                                            <div class="text-purple-600 font-medium">Half Day</div>
                                                                        </div>
                                                                    </label>
                                                                </div>
                                                            </td>
                                                            <td class="py-3 px-4">
                                                                <?php if (!empty($time)): ?>
                                                                    <span class="attendance-status status-<?php echo $status; ?>">
                                                                        <?php echo $time; ?>
                                                                    </span>
                                                                <?php endif; ?>
                                                            </td>
                                                        </tr>
                                                    <?php endwhile; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                        
                                        <div class="mt-6 flex flex-wrap gap-4 justify-center">
                                            <button type="button" onclick="selectAllPresent()" 
                                                    class="bg-green-600 hover:bg-green-700 text-white px-6 py-2.5 rounded-lg font-medium transition-colors flex items-center gap-2">
                                                <i class="fas fa-check-circle"></i>
                                                Mark All Present
                                            </button>
                                            <button type="button" onclick="selectAllAbsent()" 
                                                    class="bg-red-600 hover:bg-red-700 text-white px-6 py-2.5 rounded-lg font-medium transition-colors flex items-center gap-2">
                                                <i class="fas fa-times-circle"></i>
                                                Mark All Absent
                                            </button>
                                            <button type="submit" id="save-attendance-btn" 
                                                    class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2.5 rounded-lg font-medium transition-colors flex items-center gap-2">
                                                <i class="fas fa-save"></i>
                                                Save Attendance
                                            </button>
                                        </div>
                                    </form>
                                <?php else: ?>
                                    <div class="text-center py-12">
                                        <i class="fas fa-users text-4xl text-gray-300 mb-4"></i>
                                        <h3 class="text-lg font-medium text-gray-600">No Active Teachers Found</h3>
                                        <p class="text-gray-500 mt-2">There are currently no active teachers in the system.</p>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="text-center py-12">
                                    <i class="fas fa-calendar-alt text-4xl text-gray-300 mb-4"></i>
                                    <h3 class="text-lg font-medium text-gray-600">Select a Date</h3>
                                    <p class="text-gray-500 mt-2">Please select a date to view and record teacher attendance.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Right Column - Calendar -->
                <div class="dashboard-card">
                    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
                        <h2 class="text-xl font-bold text-gray-800 gradient-text">Attendance Calendar</h2>
                        
                        <form method="GET" action="" class="flex items-center gap-2">
                            <input type="hidden" name="attendance_date" value="<?php echo $attendance_date; ?>">
                            <input type="month" name="calendar_month" value="<?php echo $calendar_month; ?>" 
                                class="px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 bg-white">
                            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-medium transition-colors">
                                View
                            </button>
                        </form>
                    </div>
                    
                    <h3 class="text-lg font-semibold text-gray-700 mb-4 text-center"><?php echo $month_name; ?></h3>
                    
                    <div class="grid grid-cols-7 gap-1 mb-2">
                        <div class="text-center text-xs font-medium text-gray-500 py-2">Mon</div>
                        <div class="text-center text-xs font-medium text-gray-500 py-2">Tue</div>
                        <div class="text-center text-xs font-medium text-gray-500 py-2">Wed</div>
                        <div class="text-center text-xs font-medium text-gray-500 py-2">Thu</div>
                        <div class="text-center text-xs font-medium text-gray-500 py-2">Fri</div>
                        <div class="text-center text-xs font-medium text-gray-500 py-2">Sat</div>
                        <div class="text-center text-xs font-medium text-gray-500 py-2">Sun</div>
                    </div>
                    
                    <div class="grid grid-cols-7 gap-1">
                        <?php
                        // Add empty cells for days before the first day of the month
                        for ($i = 1; $i < $first_day; $i++) {
                            echo '<div class="calendar-day bg-gray-50"></div>';
                        }
                        
                        // Add cells for each day of the month
                        for ($day = 1; $day <= $days_in_month; $day++) {
                            $current_date = date('Y-m-d', strtotime($calendar_month . '-' . sprintf('%02d', $day)));
                            $is_today = ($current_date == date('Y-m-d')) ? 'today' : '';
                            $has_attendance = isset($calendar_data[$current_date]);
                            
                            echo '<div class="calendar-day ' . $is_today . ' ' . ($has_attendance ? 'has-attendance' : '') . '">';
                            echo '<div class="text-sm font-medium mb-1">' . $day . '</div>';
                            
                            if ($has_attendance) {
                                $data = $calendar_data[$current_date];
                                echo '<div class="attendance-stats">';
                                if ($data['present'] > 0) echo '<span class="text-green-600">✓ ' . $data['present'] . '</span>';
                                if ($data['absent'] > 0) echo '<span class="text-red-600">✗ ' . $data['absent'] . '</span>';
                                if ($data['late'] > 0) echo '<span class="text-yellow-600">⏰ ' . $data['late'] . '</span>';
                                if ($data['half_day'] > 0) echo '<span class="text-purple-600">½ ' . $data['half_day'] . '</span>';
                                echo '</div>';
                            }
                            
                            echo '</div>';
                            
                            // Start new row after Sunday
                            if (($first_day + $day - 1) % 7 == 0 && $day != $days_in_month) {
                                echo '</div><div class="grid grid-cols-7 gap-1">';
                            }
                        }
                        
                        // Add empty cells for remaining days in the last week
                        $last_day = date('N', strtotime($calendar_month . '-' . $days_in_month));
                        if ($last_day < 7) {
                            for ($i = $last_day; $i < 7; $i++) {
                                echo '<div class="calendar-day bg-gray-50"></div>';
                            }
                        }
                        ?>
                    </div>
                    
                    <div class="mt-6 pt-4 border-t border-gray-200">
                        <h4 class="text-sm font-medium text-gray-700 mb-3">Legend</h4>
                        <div class="grid grid-cols-2 gap-3">
                            <div class="flex items-center gap-2">
                                <div class="w-3 h-3 border-2 border-blue-500 rounded"></div>
                                <span class="text-xs text-gray-600">Today</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <div class="w-3 h-3 bg-blue-50 rounded border border-blue-200"></div>
                                <span class="text-xs text-gray-600">Has Attendance</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <div class="w-3 h-3 bg-green-100 rounded"></div>
                                <span class="text-xs text-gray-600">Present (✓)</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <div class="w-3 h-3 bg-red-100 rounded"></div>
                                <span class="text-xs text-gray-600">Absent (✗)</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
    // Utility functions for manual attendance
    function selectAllPresent() {
        const presentRadios = document.querySelectorAll('input[type="radio"][value="present"]');
        presentRadios.forEach(radio => {
            radio.checked = true;
            const label = radio.closest('.attendance-option');
            document.querySelectorAll('.attendance-option').forEach(opt => opt.classList.remove('selected'));
            label.classList.add('selected');
        });
        updateStats();
    }

    function selectAllAbsent() {
        const absentRadios = document.querySelectorAll('input[type="radio"][value="absent"]');
        absentRadios.forEach(radio => {
            radio.checked = true;
            const label = radio.closest('.attendance-option');
            document.querySelectorAll('.attendance-option').forEach(opt => opt.classList.remove('selected'));
            label.classList.add('selected');
        });
        updateStats();
    }

    function updateStats() {
        const presentCount = document.querySelectorAll('input[type="radio"][value="present"]:checked').length;
        const absentCount = document.querySelectorAll('input[type="radio"][value="absent"]:checked').length;
        const lateCount = document.querySelectorAll('input[type="radio"][value="late"]:checked').length;
        const halfDayCount = document.querySelectorAll('input[type="radio"][value="half_day"]:checked').length;
        
        document.getElementById('present-count').textContent = presentCount;
        document.getElementById('absent-count').textContent = absentCount;
        document.getElementById('late-count').textContent = lateCount + halfDayCount;
    }

    // Print QR Code function
    function printQRCode() {
        const qrImage = document.querySelector('#qr-image-container img');
        const expiryTime = document.querySelector('#qr-expiry-time').textContent;
        const alternativeUrl = document.querySelector('#qr-alternative-url').textContent;
        
        if (!qrImage) {
            showNotification('No QR code to print. Please generate a QR code first.', 'error');
            return;
        }
        
        const printWindow = window.open('', '_blank');
        printWindow.document.write(`
            <!DOCTYPE html>
            <html>
            <head>
                <title>Print QR Code - Teacher Attendance</title>
                <style>
                    body { font-family: Arial, sans-serif; text-align: center; padding: 20px; }
                    .qr-container { margin: 20px auto; max-width: 500px; }
                    .qr-image { max-width: 100%; height: auto; padding: 10px; background: white; }
                    .details { margin-top: 20px; text-align: left; padding: 15px; }
                    .instruction { margin-top: 15px; font-size: 14px; color: #555; }
                    @media print { body { padding: 0; } .no-print { display: none; } }
                </style>
            </head>
            <body>
                <h2>Teacher Attendance QR Code</h2>
                <div class="qr-container">
                    <img class="qr-image" src="${qrImage.src}" alt="Attendance QR Code">
                    <p><strong>${expiryTime}</strong></p>
                    <div class="details">
                        <p><strong>Alternative URL:</strong><br>${alternativeUrl}</p>
                        <p><strong>Instructions:</strong> Scan this QR code with any QR code reader app to mark teacher attendance.</p>
                    </div>
                </div>
                <div class="no-print">
                    <button onclick="window.print()" style="padding: 10px 20px; background: #3b82f6; color: white; border: none; border-radius: 5px; cursor: pointer;">
                        Print
                    </button>
                    <button onclick="window.close()" style="padding: 10px 20px; background: #6b7280; color: white; border: none; border-radius: 5px; cursor: pointer; margin-left: 10px;">
                        Close
                    </button>
                </div>
                <script>window.onload = function() { window.print(); };<\/script>
            </body>
            </html>
        `);
        printWindow.document.close();
    }

    function shareQRCode() {
        const qrImage = document.querySelector('#qr-image-container img');
        if (!qrImage) {
            showNotification('No QR code to share. Please generate a QR code first.', 'error');
            return;
        }
        
        if (navigator.share) {
            navigator.share({
                title: 'Teacher Attendance QR Code',
                text: 'Scan this QR code to mark teacher attendance',
                url: qrImage.src
            })
            .then(() => console.log('Shared successfully'))
            .catch(error => console.log('Error sharing:', error));
        } else {
            showNotification('Share feature not available in your browser. You can copy the image URL.', 'info');
        }
    }

    // Update current time every second
    function updateCurrentTime() {
        const now = new Date();
        const timeString = now.toLocaleTimeString();
        document.getElementById('current-time').textContent = timeString;
    }

    setInterval(updateCurrentTime, 1000);
    updateCurrentTime();

    // Show notification function
    function showNotification(message, type) {
        const notification = document.getElementById('notification');
        notification.textContent = message;
        notification.className = `notification ${type}`;
        
        // Show notification
        setTimeout(() => {
            notification.classList.add('show');
        }, 10);
        
        // Auto-hide after 5 seconds
        setTimeout(() => {
            notification.classList.remove('show');
        }, 5000);
    }

    // Initialize stats on page load
    document.addEventListener('DOMContentLoaded', function() {
        updateStats();
        
        // Add event listeners to attendance options
        document.querySelectorAll('.attendance-option input[type="radio"]').forEach(radio => {
            radio.addEventListener('change', function() {
                const label = this.closest('.attendance-option');
                label.parentElement.querySelectorAll('.attendance-option').forEach(opt => {
                    opt.classList.remove('selected');
                });
                label.classList.add('selected');
                updateStats();
            });
        });
        
        // Auto-hide PHP messages after 5 seconds
        setTimeout(() => {
            const phpMessages = document.querySelectorAll('#php-success-message, #php-error-message');
            phpMessages.forEach(msg => {
                if (msg) {
                    msg.style.opacity = '0';
                    msg.style.transition = 'opacity 0.5s ease';
                    setTimeout(() => {
                        msg.style.display = 'none';
                    }, 500);
                }
            });
        }, 5000);
    });

    // AJAX for QR code generation
    $(document).ready(function() {
        $('#generate-teacher-qr-btn').on('click', function(e) {
            e.preventDefault();
            
            const btn = $(this);
            const originalText = btn.html();
            btn.html('<span class="loading mr-2"></span> Generating...').prop('disabled', true);
            
            $.ajax({
                url: 'ajax_generate_teacher_qr.php',
                type: 'POST',
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        $('#qr-image-container').html('<img src="' + response.qr_filename + '" alt="Teacher Attendance QR Code" class="mx-auto border-4 border-white shadow-lg" style="max-width: 300px;">');
                        $('#qr-expiry-time').text('This QR code will expire on ' + new Date(response.expiry_time).toLocaleDateString());
                        $('#qr-alternative-url').text(response.alternative_url);
                        $('#qr-result-container').removeClass('hidden');
                        
                        showNotification(response.message, 'success');
                    } else {
                        showNotification(response.message, 'error');
                    }
                },
                error: function(xhr, status, error) {
                    showNotification('An error occurred while generating the QR code: ' + error, 'error');
                },
                complete: function() {
                    btn.html(originalText).prop('disabled', false);
                }
            });
        });
        
        // AJAX for attendance submission
        $('#attendance-form').on('submit', function(e) {
            e.preventDefault();
            
            const btn = $('#save-attendance-btn');
            const originalText = btn.html();
            btn.html('<span class="loading mr-2"></span> Saving...').prop('disabled', true);
            
            $.ajax({
                url: 'ajax_save_teacher_attendance.php',
                type: 'POST',
                data: $(this).serialize(),
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        showNotification(response.message, 'success');
                        setTimeout(function() {
                            location.reload();
                        }, 1500);
                    } else {
                        showNotification(response.message, 'error');
                    }
                },
                error: function(xhr, status, error) {
                    showNotification('An error occurred while saving attendance: ' + error, 'error');
                },
                complete: function() {
                    btn.html(originalText).prop('disabled', false);
                }
            });
        });
        
        // AJAX for loading teachers
        $('#filter-form').on('submit', function(e) {
            e.preventDefault();
            
            const attendanceDate = $('#attendance_date').val();
            if (!attendanceDate) {
                showNotification('Please select a date.', 'error');
                return;
            }
            
            const btn = $('#load-teachers-btn');
            const originalText = btn.html();
            btn.html('<span class="loading mr-2"></span> Loading...').prop('disabled', true);
            
            $.ajax({
                url: 'ajax_load_teachers.php',
                type: 'POST',
                data: $(this).serialize(),
                success: function(response) {
                    $('#attendance-container').html(response);
                    updateStats();
                    
                    // Re-attach event listeners
                    $('#attendance-form').on('submit', function(e) {
                        e.preventDefault();
                        const saveBtn = $('#save-attendance-btn');
                        const saveOriginalText = saveBtn.html();
                        saveBtn.html('<span class="loading mr-2"></span> Saving...').prop('disabled', true);
                        
                        $.ajax({
                            url: 'ajax_save_teacher_attendance.php',
                            type: 'POST',
                            data: $(this).serialize(),
                            dataType: 'json',
                            success: function(response) {
                                if (response.success) {
                                    showNotification(response.message, 'success');
                                    setTimeout(function() {
                                        location.reload();
                                    }, 1500);
                                } else {
                                    showNotification(response.message, 'error');
                                }
                            },
                            error: function(xhr, status, error) {
                                showNotification('An error occurred while saving attendance: ' + error, 'error');
                            },
                            complete: function() {
                                saveBtn.html(saveOriginalText).prop('disabled', false);
                            }
                        });
                    });
                    
                    // Re-attach radio change listeners
                    document.querySelectorAll('.attendance-option input[type="radio"]').forEach(radio => {
                        radio.addEventListener('change', function() {
                            const label = this.closest('.attendance-option');
                            label.parentElement.querySelectorAll('.attendance-option').forEach(opt => {
                                opt.classList.remove('selected');
                            });
                            label.classList.add('selected');
                            updateStats();
                        });
                    });
                },
                error: function(xhr, status, error) {
                    showNotification('An error occurred while loading teachers: ' + error, 'error');
                },
                complete: function() {
                    btn.html(originalText).prop('disabled', false);
                }
            });
        });
        
        // Clear button
        $('#clear-btn').on('click', function() {
            $('#attendance_date').val('<?php echo date('Y-m-d'); ?>');
            $('#attendance-container').html('<div class="text-center py-12"><i class="fas fa-calendar-alt text-4xl text-gray-300 mb-4"></i><h3 class="text-lg font-medium text-gray-600">Select a Date</h3><p class="text-gray-500 mt-2">Please select a date to view and record teacher attendance.</p></div>');
        });
        
        // Initialize page
        if ($('#attendance_date').val() === '') {
            $('#attendance_date').val('<?php echo date('Y-m-d'); ?>');
        }
        
        if ($('#attendance_date').val() !== '') {
            $('#filter-form').trigger('submit');
        }
    });
    </script>
</body>
</html>

<?php
include 'include/footer.php';
mysqli_close($conn);
?>