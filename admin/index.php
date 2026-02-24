<?php 
ob_start(); // Start output buffering to catch errors
include 'include/header.php';
include '../config/conn.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Initialize all variables with default values
$total_students = 0;
$total_teachers = 0;
$total_revenue = 0;
$total_subjects = 0;
$attendance_percentage = 0;
$teacher_attendance_percentage = 0;
$paid_invoices = [];
$recent_payments = [];
$upcoming_events = [];
$recent_notices = [];
$monthly_revenue_data = [];
$monthly_labels = [];
$class_distribution = [];
$weekly_attendance_labels = [];
$weekly_attendance_present = [];
$weekly_attendance_absent = [];
$weekly_teacher_attendance_labels = [];
$weekly_teacher_attendance_present = [];
$weekly_teacher_attendance_absent = [];

// Check if tables exist or handle gracefully
$tables_exist = true;

// Get total students - Check if table exists
$students_query = "SHOW TABLES LIKE 'students'";
$students_table_check = mysqli_query($conn, $students_query);
if (mysqli_num_rows($students_table_check) > 0) {
    $students_query = "SELECT COUNT(*) as total FROM students WHERE status = 'active'";
    if ($students_result = mysqli_query($conn, $students_query)) {
        if ($students_data = mysqli_fetch_assoc($students_result)) {
            $total_students = $students_data['total'];
        }
    }
}

// Get total teachers - Check if table exists
$teachers_query = "SHOW TABLES LIKE 'teachers'";
// Get total teachers - Check if user table exists
$users_table_check = mysqli_query($conn, "SHOW TABLES LIKE 'users'");
if (mysqli_num_rows($users_table_check) > 0) {
    $teachers_query = "SELECT COUNT(*) as total FROM users WHERE role = 'teacher' AND status = 'active'";
    if ($teachers_result = mysqli_query($conn, $teachers_query)) {
        if ($teachers_data = mysqli_fetch_assoc($teachers_result)) {
            $total_teachers = $teachers_data['total'];
        }
    }
}

// Get total revenue (sum of all payments)
$revenue_query = "SHOW TABLES LIKE 'payments'";
$revenue_table_check = mysqli_query($conn, $revenue_query);
if (mysqli_num_rows($revenue_table_check) > 0) {
    $revenue_query = "SELECT COALESCE(SUM(amount), 0) as total FROM payments";
    if ($revenue_result = mysqli_query($conn, $revenue_query)) {
        if ($revenue_data = mysqli_fetch_assoc($revenue_result)) {
            $total_revenue = $revenue_data['total'];
        }
    }
}

// Get total subjects - Check if table exists
$subjects_query = "SHOW TABLES LIKE 'subjects'";
$subjects_table_check = mysqli_query($conn, $subjects_query);
if (mysqli_num_rows($subjects_table_check) > 0) {
    $subjects_query = "SELECT COUNT(*) as total FROM subjects WHERE status = 'active'";
    if ($subjects_result = mysqli_query($conn, $subjects_query)) {
        if ($subjects_data = mysqli_fetch_assoc($subjects_result)) {
            $total_subjects = $subjects_data['total'];
        }
    }
}

// Get today's student attendance
$today = date('Y-m-d');
$attendance_query = "SHOW TABLES LIKE 'attendance'";
$attendance_table_check = mysqli_query($conn, $attendance_query);
if (mysqli_num_rows($attendance_table_check) > 0) {
    $attendance_query = "SELECT 
                        COUNT(*) as total,
                        SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
                        SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent
                        FROM attendance WHERE attendance_date = '$today'";
    if ($attendance_result = mysqli_query($conn, $attendance_query)) {
        if ($attendance_data = mysqli_fetch_assoc($attendance_result)) {
            $attendance_percentage = $attendance_data['total'] > 0 ? 
                                    round(($attendance_data['present'] / $attendance_data['total']) * 100, 2) : 0;
        }
    }
}

// Get today's teacher attendance
$teacher_attendance_query = "SHOW TABLES LIKE 'teacher_attendance'";
$teacher_attendance_table_check = mysqli_query($conn, $teacher_attendance_query);
if (mysqli_num_rows($teacher_attendance_table_check) > 0) {
    $teacher_attendance_query = "SELECT 
                                COUNT(*) as total,
                                SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
                                SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent
                                FROM teacher_attendance WHERE attendance_date = '$today'";
    if ($teacher_attendance_result = mysqli_query($conn, $teacher_attendance_query)) {
        if ($teacher_attendance_data = mysqli_fetch_assoc($teacher_attendance_result)) {
            $teacher_attendance_percentage = $teacher_attendance_data['total'] > 0 ? 
                                            round(($teacher_attendance_data['present'] / $teacher_attendance_data['total']) * 100, 2) : 0;
        }
    }
}

// Get recent paid invoices
$invoices_query = "SHOW TABLES LIKE 'invoices'";
$invoices_table_check = mysqli_query($conn, $invoices_query);
if (mysqli_num_rows($invoices_table_check) > 0) {
    $paid_invoices_query = "SELECT i.*, s.full_name as student_name, 
                           (SELECT COALESCE(SUM(amount), 0) FROM payments p WHERE p.invoice_id = i.id) as paid_amount
                           FROM invoices i
                           JOIN students s ON i.student_id = s.id
                           WHERE i.status = 'paid'
                           ORDER BY i.created_at DESC 
                           LIMIT 5";
    if ($paid_invoices_result = mysqli_query($conn, $paid_invoices_query)) {
        while ($invoice = mysqli_fetch_assoc($paid_invoices_result)) {
            $paid_invoices[] = $invoice;
        }
    }
}

// Get recent payments
$payments_query = "SHOW TABLES LIKE 'payments'";
$payments_table_check = mysqli_query($conn, $payments_query);
if (mysqli_num_rows($payments_table_check) > 0) {
    $recent_payments_query = "SELECT p.*, s.full_name as student_name 
                             FROM payments p 
                             JOIN students s ON p.student_id = s.id 
                             ORDER BY p.payment_date DESC 
                             LIMIT 5";
    if ($recent_payments_result = mysqli_query($conn, $recent_payments_query)) {
        while ($payment = mysqli_fetch_assoc($recent_payments_result)) {
            $recent_payments[] = $payment;
        }
    }
}

// Get upcoming events
$events_query = "SHOW TABLES LIKE 'events'";
$events_table_check = mysqli_query($conn, $events_query);
if (mysqli_num_rows($events_table_check) > 0) {
    $events_query = "SELECT * FROM events 
                    WHERE event_date >= CURDATE() 
                    ORDER BY event_date ASC 
                    LIMIT 3";
    if ($events_result = mysqli_query($conn, $events_query)) {
        while ($event = mysqli_fetch_assoc($events_result)) {
            $upcoming_events[] = $event;
        }
    }
}

// Get recent notices
$notices_query = "SHOW TABLES LIKE 'notices'";
$notices_table_check = mysqli_query($conn, $notices_query);
if (mysqli_num_rows($notices_table_check) > 0) {
    $notices_query = "SELECT * FROM notices 
                     ORDER BY created_at DESC 
                     LIMIT 3";
    if ($notices_result = mysqli_query($conn, $notices_query)) {
        while ($notice = mysqli_fetch_assoc($notices_result)) {
            $recent_notices[] = $notice;
        }
    }
}

// Get monthly revenue data for chart
if (mysqli_num_rows($payments_table_check) > 0) {
    $monthly_revenue_query = "SELECT 
                             YEAR(payment_date) as year, 
                             MONTH(payment_date) as month, 
                             SUM(amount) as total 
                             FROM payments 
                             WHERE payment_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                             GROUP BY YEAR(payment_date), MONTH(payment_date)
                             ORDER BY year, month";
    if ($monthly_revenue_result = mysqli_query($conn, $monthly_revenue_query)) {
        while ($row = mysqli_fetch_assoc($monthly_revenue_result)) {
            $monthly_revenue_data[] = $row['total'];
            $monthly_labels[] = date('M Y', mktime(0, 0, 0, $row['month'], 1, $row['year']));
        }
    }
}

// Get class-wise student distribution
$classes_query = "SHOW TABLES LIKE 'classes'";
$classes_table_check = mysqli_query($conn, $classes_query);
if (mysqli_num_rows($classes_table_check) > 0 && mysqli_num_rows($students_table_check) > 0) {
    $class_distribution_query = "SELECT c.class_name, COUNT(s.id) as student_count 
                                FROM students s 
                                JOIN classes c ON s.class = c.id 
                                WHERE s.status = 'active' 
                                GROUP BY s.class 
                                ORDER BY student_count DESC 
                                LIMIT 5";
    if ($class_distribution_result = mysqli_query($conn, $class_distribution_query)) {
        while ($row = mysqli_fetch_assoc($class_distribution_result)) {
            $class_distribution[] = $row;
        }
    }
}

// Get weekly attendance data for students
if (mysqli_num_rows($attendance_table_check) > 0) {
    $weekly_attendance_query = "SELECT 
                               attendance_date,
                               SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
                               SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent
                               FROM attendance 
                               WHERE attendance_date >= DATE_SUB('$today', INTERVAL 7 DAY)
                               GROUP BY attendance_date
                               ORDER BY attendance_date";
    if ($weekly_attendance_result = mysqli_query($conn, $weekly_attendance_query)) {
        while ($row = mysqli_fetch_assoc($weekly_attendance_result)) {
            $weekly_attendance_labels[] = date('D, M j', strtotime($row['attendance_date']));
            $weekly_attendance_present[] = $row['present'];
            $weekly_attendance_absent[] = $row['absent'];
        }
    }
}

// Get weekly attendance data for teachers
if (mysqli_num_rows($teacher_attendance_table_check) > 0) {
    $weekly_teacher_attendance_query = "SELECT 
                                       attendance_date,
                                       SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
                                       SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent
                                       FROM teacher_attendance 
                                       WHERE attendance_date >= DATE_SUB('$today', INTERVAL 7 DAY)
                                       GROUP BY attendance_date
                                       ORDER BY attendance_date";
    if ($weekly_teacher_attendance_result = mysqli_query($conn, $weekly_teacher_attendance_query)) {
        while ($row = mysqli_fetch_assoc($weekly_teacher_attendance_result)) {
            $weekly_teacher_attendance_labels[] = date('D, M j', strtotime($row['attendance_date']));
            $weekly_teacher_attendance_present[] = $row['present'];
            $weekly_teacher_attendance_absent[] = $row['absent'];
        }
    }
}

// Get user name from session
$user_name = $_SESSION['user_name'] ?? 'Administrator';

ob_end_flush(); // End output buffering
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo htmlspecialchars($user_name); ?></title>
    
    <!-- Chart.js for charts -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            position: relative;
            transition: all 0.3s ease;
            border-left: 4px solid;
        }
        
        .stat-card:hover {
            transform: translateY(-2px);
        }
        
        .stat-card.students { border-left-color: #3b82f6; }
        .stat-card.teachers { border-left-color: #10b981; }
        .stat-card.revenue { border-left-color: #8b5cf6; }
        .stat-card.subjects { border-left-color: #f59e0b; }
        
        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        
        .stat-icon.students { background: rgba(59, 130, 246, 0.1); color: #3b82f6; }
        .stat-icon.teachers { background: rgba(16, 185, 129, 0.1); color: #10b981; }
        .stat-icon.revenue { background: rgba(139, 92, 246, 0.1); color: #8b5cf6; }
        .stat-icon.subjects { background: rgba(245, 158, 11, 0.1); color: #f59e0b; }
        
        .dashboard-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            transition: all 0.3s ease;
        }
        
        .quick-action-card {
            transition: all 0.2s ease;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 1.25rem;
            text-align: center;
            background: white;
        }
        
        .quick-action-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .chart-container {
            position: relative;
            height: 280px;
            width: 100%;
        }
        
        .attendance-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 500;
        }
        
        .badge-present { background: #dcfce7; color: #166534; }
        .badge-absent { background: #fee2e2; color: #991b1b; }
        
        .event-card {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 1rem;
            transition: all 0.3s ease;
        }
        
        .event-card:hover {
            border-color: #3b82f6;
            background: #f8fafc;
        }
        
        .profile-avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.25rem;
        }
        
        .gradient-text {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .notice-card {
            border-left-width: 4px;
            border-left-color: #3b82f6;
        }
        
        .notice-card.high {
            border-left-color: #ef4444;
        }
        
        .notice-card.medium {
            border-left-color: #f59e0b;
        }
        
        .invoice-card {
            transition: all 0.3s ease;
            border-left: 4px solid #10b981;
        }
        
        .invoice-card:hover {
            transform: translateX(2px);
        }
        
        @media (max-width: 768px) {
            .chart-container {
                height: 240px;
            }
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
    </style>
</head>
<body class="bg-gray-50">
    <main class="main">
        <div class="container mx-auto px-4 py-6">
            <!-- Header Section -->
            <div class="mb-8">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                    <div>
                        <h1 class="text-2xl md:text-3xl font-bold text-gray-800">Admin Dashboard</h1>
                        <p class="text-gray-600 mt-1">Welcome back, <span class="font-semibold text-blue-600"><?= htmlspecialchars($user_name) ?></span>!</p>
                    </div>
                    <div class="flex items-center gap-4">
                        <div class="text-right hidden md:block">
                            <p class="text-sm text-gray-600">Administrator</p>
                            <p class="text-sm text-gray-600 font-medium"><?php echo date('l, F j, Y'); ?></p>
                        </div>
                        <div class="relative">
                            <div class="profile-avatar">
                                <?php echo strtoupper(substr($user_name, 0, 1)); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stats Overview -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
                <div class="stat-card students animate-fade-in-up">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo number_format($total_students); ?></h3>
                            <p class="text-gray-600 text-sm mt-1">Total Students</p>
                        </div>
                        <div class="stat-icon students">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-gray-100">
                        <div class="text-sm text-green-600 flex items-center gap-1">
                            <i class="fas fa-chart-line"></i>
                            <span><?php echo $attendance_percentage; ?>% attendance today</span>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card teachers animate-fade-in-up">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo number_format($total_teachers); ?></h3>
                            <p class="text-gray-600 text-sm mt-1">Teaching Staff</p>
                        </div>
                        <div class="stat-icon teachers">
                            <i class="fas fa-chalkboard-teacher"></i>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-gray-100">
                        <div class="text-sm text-green-600 flex items-center gap-1">
                            <i class="fas fa-user-check"></i>
                            <span><?php echo $teacher_attendance_percentage; ?>% attendance today</span>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card revenue animate-fade-in-up">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-bold text-gray-800">₦<?php echo number_format($total_revenue, 0); ?></h3>
                            <p class="text-gray-600 text-sm mt-1">Total Revenue</p>
                        </div>
                        <div class="stat-icon revenue">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-gray-100">
                        <div class="text-sm text-green-600 flex items-center gap-1">
                            <i class="fas fa-trend-up"></i>
                            <span>Revenue Overview</span>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card subjects animate-fade-in-up">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo number_format($total_subjects); ?></h3>
                            <p class="text-gray-600 text-sm mt-1">Active Subjects</p>
                        </div>
                        <div class="stat-icon subjects">
                            <i class="fas fa-book-open"></i>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-gray-100">
                        <div class="text-sm text-green-600 flex items-center gap-1">
                            <i class="fas fa-graduation-cap"></i>
                            <span>Academic Excellence</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-8">
                <a href="add_student.php" class="quick-action-card group">
                    <div class="w-10 h-10 bg-blue-50 rounded-lg flex items-center justify-center mx-auto mb-3 group-hover:bg-blue-100 transition-colors">
                        <i class="fas fa-user-plus text-blue-600 text-lg"></i>
                    </div>
                    <p class="text-sm font-medium text-gray-800">Add Student</p>
                </a>
                
                <a href="add_teacher.php" class="quick-action-card group">
                    <div class="w-10 h-10 bg-green-50 rounded-lg flex items-center justify-center mx-auto mb-3 group-hover:bg-green-100 transition-colors">
                        <i class="fas fa-chalkboard-teacher text-green-600 text-lg"></i>
                    </div>
                    <p class="text-sm font-medium text-gray-800">Add Teacher</p>
                </a>
                
                <a href="payment.php" class="quick-action-card group">
                    <div class="w-10 h-10 bg-purple-50 rounded-lg flex items-center justify-center mx-auto mb-3 group-hover:bg-purple-100 transition-colors">
                        <i class="fas fa-file-invoice-dollar text-purple-600 text-lg"></i>
                    </div>
                    <p class="text-sm font-medium text-gray-800">Create Invoice</p>
                </a>
                
                <a href="manage_exam.php" class="quick-action-card group">
                    <div class="w-10 h-10 bg-orange-50 rounded-lg flex items-center justify-center mx-auto mb-3 group-hover:bg-orange-100 transition-colors">
                        <i class="fas fa-file-alt text-orange-600 text-lg"></i>
                    </div>
                    <p class="text-sm font-medium text-gray-800">Manage Exams</p>
                </a>
            </div>

            <!-- Main Content Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
                <!-- Left Column -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Revenue & Attendance Charts -->
                    <div class="dashboard-card">
                        <h2 class="text-xl font-bold text-gray-800 mb-6 gradient-text">Financial & Attendance Overview</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Revenue Chart -->
                            <div>
                                <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center gap-2">
                                    <i class="fas fa-chart-line text-purple-600"></i>
                                    Revenue Trend (6 Months)
                                </h3>
                                <div class="chart-container">
                                    <canvas id="revenueChart"></canvas>
                                </div>
                            </div>
                            
                            <!-- Class Distribution Chart -->
                            <div>
                                <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center gap-2">
                                    <i class="fas fa-users text-blue-600"></i>
                                    Class Distribution
                                </h3>
                                <div class="chart-container">
                                    <canvas id="classChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Attendance Analytics -->
                    <div class="dashboard-card">
                        <h3 class="text-lg font-semibold text-gray-800 mb-6">Attendance Analytics (Last 7 Days)</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Student Attendance Chart -->
                            <div>
                                <h4 class="text-md font-medium text-gray-700 mb-3">Student Attendance</h4>
                                <div class="chart-container">
                                    <canvas id="studentAttendanceChart"></canvas>
                                </div>
                            </div>
                            
                            <!-- Teacher Attendance Chart -->
                            <div>
                                <h4 class="text-md font-medium text-gray-700 mb-3">Teacher Attendance</h4>
                                <div class="chart-container">
                                    <canvas id="teacherAttendanceChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Payments -->
                    <?php if (!empty($recent_payments)): ?>
                    <div class="dashboard-card">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-lg font-semibold text-gray-800">Recent Payments</h3>
                            <a href="view_invoices.php" class="text-blue-600 hover:text-blue-800 text-sm font-medium flex items-center gap-1">
                                View All <i class="fas fa-chevron-right text-xs"></i>
                            </a>
                        </div>
                        <div class="space-y-3">
                            <?php foreach ($recent_payments as $payment): ?>
                                <div class="flex items-start p-3 bg-gray-50 hover:bg-blue-50 transition-colors">
                                    <div class="p-2 bg-green-100 text-green-600 mr-3">
                                        <i class="fas fa-money-check"></i>
                                    </div>
                                    <div class="flex-1">
                                        <p class="font-medium text-gray-800">Payment from <?php echo htmlspecialchars($payment['student_name']); ?></p>
                                        <p class="text-sm text-gray-600">₦<?php echo number_format($payment['amount'], 2); ?> via <?php echo ucfirst($payment['payment_method'] ?? 'N/A'); ?></p>
                                        <p class="text-xs text-gray-400 mt-1"><?php echo date('M j, Y g:i A', strtotime($payment['payment_date'])); ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Right Column -->
                <div class="space-y-6">
                    <!-- Paid Invoices -->
                    <div class="dashboard-card">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-lg font-semibold text-gray-800">Recently Paid Invoices</h3>
                            <a href="view_invoices.php" class="text-blue-600 hover:text-blue-800 text-sm font-medium flex items-center gap-1">
                                View All <i class="fas fa-chevron-right text-xs"></i>
                            </a>
                        </div>
                        
                        <div class="space-y-3">
                            <?php if (!empty($paid_invoices)): ?>
                                <?php foreach ($paid_invoices as $invoice): ?>
                                    <div class="invoice-card p-3 bg-green-50 rounded-lg">
                                        <div class="flex items-start justify-between">
                                            <div>
                                                <p class="font-medium text-gray-800"><?php echo htmlspecialchars($invoice['student_name'] ?? 'Unknown'); ?></p>
                                                <p class="text-sm text-gray-600 truncate"><?php echo htmlspecialchars($invoice['description'] ?? 'No description'); ?></p>
                                                <div class="flex items-center gap-2 mt-2">
                                                    <span class="px-2 py-1 bg-green-100 text-green-800 text-xs rounded-full">Paid</span>
                                                    <span class="text-xs text-gray-500">₦<?php echo number_format($invoice['amount'] ?? 0, 2); ?></span>
                                                </div>
                                            </div>
                                            <div class="text-right">
                                                <span class="text-xs text-gray-400 block"><?php echo date('M j', strtotime($invoice['created_at'] ?? 'now')); ?></span>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center py-8 text-gray-500">
                                    <i class="fas fa-receipt text-3xl mb-3 opacity-50"></i>
                                    <p class="text-sm">No paid invoices found</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Upcoming Events -->
                    <div class="dashboard-card">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-lg font-semibold text-gray-800">Upcoming Events</h3>
                            <a href="event.php" class="text-blue-600 hover:text-blue-800 text-sm font-medium flex items-center gap-1">
                                View All <i class="fas fa-chevron-right text-xs"></i>
                            </a>
                        </div>
                        
                        <div class="space-y-3">
                            <?php if (!empty($upcoming_events)): ?>
                                <?php foreach ($upcoming_events as $event): ?>
                                    <div class="event-card">
                                        <div class="flex items-start gap-3">
                                            <div class="flex-shrink-0 w-10 h-10 bg-blue-50 rounded-lg flex items-center justify-center">
                                                <span class="text-blue-600 font-bold text-sm">
                                                    <?php echo date('d', strtotime($event['event_date'])); ?>
                                                </span>
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <h4 class="text-sm font-medium text-gray-800 truncate">
                                                    <?php echo htmlspecialchars($event['title']); ?>
                                                </h4>
                                                <div class="flex items-center gap-2 text-xs text-gray-500 mt-1">
                                                    <i class="far fa-clock"></i>
                                                    <span><?php echo date('g:i A', strtotime($event['start_time'])); ?></span>
                                                </div>
                                                <?php if (!empty($event['location'])): ?>
                                                    <div class="flex items-center gap-2 text-xs text-gray-500 mt-1">
                                                        <i class="fas fa-map-marker-alt"></i>
                                                        <span class="truncate"><?php echo htmlspecialchars($event['location']); ?></span>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center py-8 text-gray-500">
                                    <i class="far fa-calendar text-3xl mb-3 opacity-50"></i>
                                    <p class="text-sm">No upcoming events</p>
                                </div>
                            <?php endif; ?>
                    </div>
                </div>

                <!-- Recent Notices -->
                <div class="dashboard-card">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold text-gray-800">Recent Notices</h3>
                        <a href="noticeboard.php" class="text-blue-600 hover:text-blue-800 text-sm font-medium flex items-center gap-1">
                            View All <i class="fas fa-chevron-right text-xs"></i>
                        </a>
                    </div>
                    
                    <div class="space-y-3">
                        <?php if (!empty($recent_notices)): ?>
                            <?php foreach ($recent_notices as $notice): 
                                $priority_class = '';
                                if ($notice['priority'] == 'high') {
                                    $priority_class = 'high';
                                } elseif ($notice['priority'] == 'medium') {
                                    $priority_class = 'medium';
                                }
                            ?>
                                <div class="notice-card <?php echo $priority_class; ?> p-3 bg-white border-l-4 rounded-r-lg hover:shadow-sm transition-shadow">
                                    <p class="font-medium text-gray-800"><?php echo htmlspecialchars($notice['title']); ?></p>
                                    <p class="text-sm text-gray-600 mt-1"><?php echo htmlspecialchars(substr($notice['content'], 0, 80)); ?>...</p>
                                    <p class="text-xs text-gray-400 mt-2">Posted: <?php echo date('M j, Y', strtotime($notice['created_at'])); ?></p>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center py-8 text-gray-500">
                                <i class="fas fa-bullhorn text-3xl mb-3 opacity-50"></i>
                                <p class="text-sm">No notices found</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <!-- JavaScript for Charts -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize Charts
        initCharts();
        
        // Add animation to stats cards
        animateStats();
    });
    
    function initCharts() {
        // Revenue Chart
        const revenueCtx = document.getElementById('revenueChart');
        if (revenueCtx) {
            new Chart(revenueCtx, {
                type: 'line',
                data: {
                    labels: <?php echo json_encode($monthly_labels); ?>,
                    datasets: [{
                        label: 'Revenue (₦)',
                        data: <?php echo json_encode($monthly_revenue_data); ?>,
                        backgroundColor: 'rgba(139, 92, 246, 0.1)',
                        borderColor: 'rgb(139, 92, 246)',
                        borderWidth: 2,
                        tension: 0.4,
                        fill: true,
                        pointBackgroundColor: 'rgb(139, 92, 246)',
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                        pointRadius: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return '₦' + value.toLocaleString();
                                }
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            display: false
                        }
                    }
                }
            });
        }
        
        // Class Distribution Chart
        const classCtx = document.getElementById('classChart');
        if (classCtx) {
            new Chart(classCtx, {
                type: 'doughnut',
                data: {
                    labels: <?php echo json_encode(array_column($class_distribution, 'class_name')); ?>,
                    datasets: [{
                        data: <?php echo json_encode(array_column($class_distribution, 'student_count')); ?>,
                        backgroundColor: [
                            'rgba(59, 130, 246, 0.8)',
                            'rgba(16, 185, 129, 0.8)',
                            'rgba(245, 158, 11, 0.8)',
                            'rgba(239, 68, 68, 0.8)',
                            'rgba(139, 92, 246, 0.8)'
                        ],
                        borderColor: '#fff',
                        borderWidth: 2,
                        hoverOffset: 10
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    },
                    cutout: '60%'
                }
            });
        }
        
        // Student Attendance Chart
        const studentCtx = document.getElementById('studentAttendanceChart');
        if (studentCtx) {
            new Chart(studentCtx, {
                type: 'bar',
                data: {
                    labels: <?php echo json_encode($weekly_attendance_labels); ?>,
                    datasets: [
                        {
                            label: 'Present',
                            data: <?php echo json_encode($weekly_attendance_present); ?>,
                            backgroundColor: 'rgba(16, 185, 129, 0.7)',
                            borderColor: 'rgb(16, 185, 129)',
                            borderWidth: 1
                        },
                        {
                            label: 'Absent',
                            data: <?php echo json_encode($weekly_attendance_absent); ?>,
                            backgroundColor: 'rgba(239, 68, 68, 0.7)',
                            borderColor: 'rgb(239, 68, 68)',
                            borderWidth: 1
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 5
                            }
                        }
                    }
                }
            });
        }
        
        // Teacher Attendance Chart
        const teacherCtx = document.getElementById('teacherAttendanceChart');
        if (teacherCtx) {
            new Chart(teacherCtx, {
                type: 'bar',
                data: {
                    labels: <?php echo json_encode($weekly_teacher_attendance_labels); ?>,
                    datasets: [
                        {
                            label: 'Present',
                            data: <?php echo json_encode($weekly_teacher_attendance_present); ?>,
                            backgroundColor: 'rgba(59, 130, 246, 0.7)',
                            borderColor: 'rgb(59, 130, 246)',
                            borderWidth: 1
                        },
                        {
                            label: 'Absent',
                            data: <?php echo json_encode($weekly_teacher_attendance_absent); ?>,
                            backgroundColor: 'rgba(245, 158, 11, 0.7)',
                            borderColor: 'rgb(245, 158, 11)',
                            borderWidth: 1
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        }
                    }
                }
            });
        }
    }
    
    function animateStats() {
        const statCards = document.querySelectorAll('.animate-fade-in-up');
        statCards.forEach((card, index) => {
            card.style.animationDelay = `${index * 0.1}s`;
        });
    }
    </script>
</body>
</html>

<?php 

include 'include/footer.php';
mysqli_close($conn);
ob_end_flush();
?>