<?php
date_default_timezone_set('Africa/Lagos');
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include 'include/header.php';
include '../config/conn.php';

// -----------------
// Session check
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'student') {
    header('Location: ../portal_login.php');
    exit();
}

$student_id = $_SESSION['user_id'];
$success = '';
$error = '';

// -----------------
// Get student details
// -----------------
$stmt = $conn->prepare("
    SELECT s.*, c.class_name, sec.section_name 
    FROM students s
    JOIN classes c ON s.class = c.id
    JOIN sections sec ON s.section = sec.id
    WHERE s.id = ?
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

// -----------------
// Today's attendance
// -----------------
$today = date('Y-m-d');
$stmt = $conn->prepare("SELECT status FROM attendance WHERE student_id = ? AND attendance_date = ?");
$stmt->bind_param("is", $student_id, $today);
$stmt->execute();
$attendance_today = $stmt->get_result()->fetch_assoc();
$stmt->close();
$today_status = $attendance_today ? $attendance_today['status'] : 'Not Recorded';

// -----------------
// Attendance statistics (current month)
// -----------------
$current_month = date('Y-m');
$stmt = $conn->prepare("
    SELECT 
        SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
        SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days,
        SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_days,
        SUM(CASE WHEN status = 'half_day' THEN 1 ELSE 0 END) as half_days,
        COUNT(*) as total_days
    FROM attendance
    WHERE student_id = ? AND attendance_date LIKE ?
");
$month_like = $current_month . '%';
$stmt->bind_param("is", $student_id, $month_like);
$stmt->execute();
$attendance_stats = $stmt->get_result()->fetch_assoc();
$stmt->close();

$total_recorded = $attendance_stats['total_days'];
$effective_present = $attendance_stats['present_days'] + ($attendance_stats['late_days'] * 0.5) + ($attendance_stats['half_days'] * 0.5);
$attendance_percentage = $total_recorded > 0 ? round(($effective_present / $total_recorded) * 100, 2) : 0;

// -----------------
// Upcoming events
// -----------------
$stmt = $conn->prepare("
    SELECT * FROM events
    WHERE (audience_type = 'students' OR audience_type = 'all') 
    AND event_date >= CURDATE()
    ORDER BY event_date ASC
    LIMIT 5
");
$stmt->execute();
$upcoming_events = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// -----------------
// Recent grades/performance
// -----------------
$stmt = $conn->prepare("
    SELECT qr.id, q.quiz_title, qr.score, qr.total_marks, qr.submitted_at
    FROM quiz_results qr
    JOIN quizzes q ON qr.quiz_id = q.id
    WHERE qr.student_id = ? AND qr.result_released = 1
    ORDER BY qr.submitted_at DESC
    LIMIT 5
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$recent_grades_raw = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$recent_grades = [];
foreach ($recent_grades_raw as $grade) {
    $grade['percentage'] = round(($grade['score'] / $grade['total_marks']) * 100, 2);
    $recent_grades[] = $grade;
}

// -----------------
// Today's schedule
// -----------------
$today_name = date('l');
$stmt = $conn->prepare("
    SELECT cs.*, ts.start_time, ts.end_time, sub.subject_name, u.full_name as teacher_name
    FROM class_schedules cs
    JOIN time_slots ts ON cs.time_slot_id = ts.id
    JOIN subjects sub ON cs.subject_id = sub.id
    JOIN users u ON cs.teacher_id = u.id
    WHERE cs.class_id = ? AND cs.section_id = ? AND cs.day_of_week = ?
    ORDER BY ts.start_time
");
$stmt->bind_param("iis", $student['class'], $student['section'], $today_name);
$stmt->execute();
$todays_schedule = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// -----------------
// Attendance chart (last 7 days)
// -----------------
$attendance_dates = [];
$present_counts = [];
$absent_counts = [];

for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $attendance_dates[] = date('M j', strtotime($date));

    $stmt = $conn->prepare("
        SELECT 
            SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_count,
            SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_count
        FROM attendance 
        WHERE student_id = ? AND attendance_date = ?
    ");
    $stmt->bind_param("is", $student_id, $date);
    $stmt->execute();
    $attendance_day = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $present_counts[] = $attendance_day['present_count'] ?? 0;
    $absent_counts[] = $attendance_day['absent_count'] ?? 0;
}

$attendance_chart_data = [
    'dates' => $attendance_dates,
    'present' => $present_counts,
    'absent' => $absent_counts
];

// -----------------
// Quiz performance data for charts
// -----------------
$quiz_performance_data = [];
$stmt = $conn->prepare("
    SELECT q.quiz_title, COUNT(qr.id) as attempts
    FROM quiz_results qr
    JOIN quizzes q ON qr.quiz_id = q.id
    WHERE qr.student_id = ?
    GROUP BY qr.quiz_id
    ORDER BY qr.submitted_at DESC
    LIMIT 5
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$quiz_result = $stmt->get_result();
while ($row = $quiz_result->fetch_assoc()) {
    $quiz_performance_data[] = $row;
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - <?php echo $student['full_name']; ?></title>
    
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
        
      
        
        .stat-card.attendance { border-left-color: #3b82f6; }
        .stat-card.grades { border-left-color: #10b981; }
        .stat-card.classes { border-left-color: #8b5cf6; }
        .stat-card.events { border-left-color: #f59e0b; }
        
        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        
        .stat-icon.attendance { background: rgba(59, 130, 246, 0.1); color: #3b82f6; }
        .stat-icon.grades { background: rgba(16, 185, 129, 0.1); color: #10b981; }
        .stat-icon.classes { background: rgba(139, 92, 246, 0.1); color: #8b5cf6; }
        .stat-icon.events { background: rgba(245, 158, 11, 0.1); color: #f59e0b; }
        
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
        .badge-late { background: #fef3c7; color: #92400e; }
        .badge-half-day { background: #dbeafe; color: #1e40af; }
        .badge-not-recorded { background: #e5e7eb; color: #374151; }
        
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
        
        .grade-card {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 1rem;
            transition: all 0.3s ease;
        }
        
        .grade-card:hover {
            border-color: #3b82f6;
            background: #f8fafc;
        }
        
        .schedule-item {
            border-left: 3px solid #3b82f6;
            padding-left: 1rem;
            padding: 1rem;
            background: white;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
            transition: all 0.3s ease;
        }
        
        .schedule-item:hover {
            border-color: #3b82f6;
            transform: translateX(4px);
        }
        
        @media (max-width: 768px) {
            .chart-container {
                height: 240px;
            }
        }
    </style>
</head>
<main class="main">
<body class="bg-gray-50">
    <div class="container mx-auto px-4 py-6">
        <!-- Header Section -->
        <div class="mb-8">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div>
                    <h1 class="text-2xl md:text-3xl font-bold text-gray-800">Student Dashboard</h1>
                    <p class="text-gray-600 mt-1">Welcome back, <span class="font-semibold text-blue-600"><?php echo $student['full_name']; ?></span>!</p>
                </div>
                <div class="flex items-center gap-4">
                    <div class="text-right hidden md:block">
                        <p class="text-sm text-gray-600">Student ID: <?php echo $student['student_id']; ?></p>
                        <p class="text-sm text-gray-600 font-medium"><?php echo date('l, F j, Y'); ?></p>
                    </div>
                    <div class="relative">
                        <?php if (!empty($student['photo'])): ?>
                            <img src="../uploads/<?php echo $student['photo']; ?>" 
                                 alt="Profile" 
                                 class="w-12 h-12 rounded-full border-2 border-white shadow-md object-cover">
                        <?php else: ?>
                            <div class="profile-avatar">
                                <?php echo substr($student['full_name'], 0, 1); ?>
                            </div>
                        <?php endif; ?>
                        <div class="absolute -bottom-1 -right-1 w-4 h-4 bg-green-500 border-2 border-white rounded-full"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stats Overview -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
            <div class="stat-card attendance">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-2xl font-bold text-gray-800"><?php echo $attendance_percentage; ?>%</h3>
                        <p class="text-gray-600 text-sm mt-1">Attendance</p>
                    </div>
                    <div class="stat-icon attendance">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                </div>
                <div class="mt-2">
                    <span class="attendance-badge badge-<?php echo str_replace('_', '-', $today_status); ?>">
                        Today: <?php echo ucfirst(str_replace('_', ' ', $today_status)); ?>
                    </span>
                </div>
            </div>
            
            <div class="stat-card grades">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-2xl font-bold text-gray-800">
                            <?php 
                            if (!empty($recent_grades)) {
                                $avg_grade = array_sum(array_column($recent_grades, 'percentage')) / count($recent_grades);
                                echo round($avg_grade, 1) . '%';
                            } else {
                                echo 'N/A';
                            }
                            ?>
                        </h3>
                        <p class="text-gray-600 text-sm mt-1">Average Grade</p>
                    </div>
                    <div class="stat-icon grades">
                        <i class="fas fa-chart-line"></i>
                    </div>
                </div>
                <div class="text-xs text-gray-500 mt-2">
                    <?php echo count($recent_grades); ?> recent assessments
                </div>
            </div>
            
            <div class="stat-card classes">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-2xl font-bold text-gray-800"><?php echo count($todays_schedule); ?></h3>
                        <p class="text-gray-600 text-sm mt-1">Today's Classes</p>
                    </div>
                    <div class="stat-icon classes">
                        <i class="fas fa-clock"></i>
                    </div>
                </div>
                <div class="text-xs text-gray-500 mt-2">
                    <?php echo $student['class_name'] . ' - ' . $student['section_name']; ?>
                </div>
            </div>
            
            <div class="stat-card events">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-2xl font-bold text-gray-800"><?php echo count($upcoming_events); ?></h3>
                        <p class="text-gray-600 text-sm mt-1">Upcoming Events</p>
                    </div>
                    <div class="stat-icon events">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                </div>
                <div class="text-xs text-gray-500 mt-2">
                    Next: <?php echo !empty($upcoming_events) ? date('M j', strtotime($upcoming_events[0]['event_date'])) : 'None'; ?>
                </div>
            </div>
        </div>

        <!-- Main Content Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left Column -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Performance Analytics -->
                <div class="dashboard-card">
                    <h2 class="text-xl font-bold text-gray-800 mb-6 gradient-text">My Performance</h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Quiz Performance Chart -->
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center gap-2">
                                <i class="fas fa-chart-bar text-blue-600"></i>
                                Quiz Performance
                            </h3>
                            <div class="chart-container">
                                <canvas id="quizPerformanceChart"></canvas>
                            </div>
                        </div>
                        
                        <!-- Attendance Trend Chart -->
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center gap-2">
                                <i class="fas fa-calendar-alt text-green-600"></i>
                                Attendance Trend
                            </h3>
                            <div class="chart-container">
                                <canvas id="attendanceTrendChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Today's Schedule -->
                <div class="dashboard-card">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold text-gray-800">Today's Schedule</h3>
                        <span class="text-sm text-gray-500"><?php echo date('l, F j'); ?></span>
                    </div>
                    
                    <?php if (!empty($todays_schedule)): ?>
                        <div class="space-y-3">
                            <?php foreach ($todays_schedule as $period): 
                                $start_time = date('g:i A', strtotime($period['start_time']));
                                $end_time = date('g:i A', strtotime($period['end_time']));
                            ?>
                                <div class="schedule-item">
                                    <div class="flex justify-between items-start">
                                        <div>
                                            <h4 class="font-medium text-gray-800"><?php echo $period['subject_name']; ?></h4>
                                            <p class="text-sm text-gray-600"><?php echo $period['teacher_name']; ?></p>
                                        </div>
                                        <div class="text-right">
                                            <span class="text-sm font-medium text-gray-700"><?php echo $start_time; ?> - <?php echo $end_time; ?></span>
                                            <p class="text-xs text-gray-500">Room: <?php echo $period['room'] ?? 'N/A'; ?></p>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-8 text-gray-500">
                            <i class="fas fa-calendar-times text-3xl mb-3 opacity-50"></i>
                            <p class="text-sm">No classes scheduled for today</p>
                        </div>
                    <?php endif; ?>
                    
                    <div class="text-center pt-4 border-t border-gray-100">
                        <a href="timetable.php" class="text-blue-600 hover:text-blue-800 text-sm font-medium inline-flex items-center gap-1">
                            View Full Timetable <i class="fas fa-arrow-right text-xs"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Right Column -->
            <div class="space-y-6">
                <!-- Quick Actions -->
                <div class="dashboard-card">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Quick Access</h3>
                    <div class="grid grid-cols-2 gap-3">
                        <a href="attendance.php" class="quick-action-card group">
                            <div class="w-10 h-10 bg-blue-50 rounded-lg flex items-center justify-center mx-auto mb-3 group-hover:bg-blue-100 transition-colors">
                                <i class="fas fa-calendar-check text-blue-600 text-lg"></i>
                            </div>
                            <p class="text-sm font-medium text-gray-800">My Attendance</p>
                        </a>
                        
                        <a href="grades.php" class="quick-action-card group">
                            <div class="w-10 h-10 bg-green-50 rounded-lg flex items-center justify-center mx-auto mb-3 group-hover:bg-green-100 transition-colors">
                                <i class="fas fa-book text-green-600 text-lg"></i>
                            </div>
                            <p class="text-sm font-medium text-gray-800">My Grades</p>
                        </a>
                        
                        <a href="timetable.php" class="quick-action-card group">
                            <div class="w-10 h-10 bg-purple-50 rounded-lg flex items-center justify-center mx-auto mb-3 group-hover:bg-purple-100 transition-colors">
                                <i class="fas fa-clock text-purple-600 text-lg"></i>
                            </div>
                            <p class="text-sm font-medium text-gray-800">Timetable</p>
                        </a>
                        
                        <a href="assignments.php" class="quick-action-card group">
                            <div class="w-10 h-10 bg-orange-50 rounded-lg flex items-center justify-center mx-auto mb-3 group-hover:bg-orange-100 transition-colors">
                                <i class="fas fa-tasks text-orange-600 text-lg"></i>
                            </div>
                            <p class="text-sm font-medium text-gray-800">Assignments</p>
                        </a>
                    </div>
                </div>

                <!-- Recent Grades -->
                <div class="dashboard-card">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold text-gray-800">Recent Grades</h3>
                        <a href="grades.php" class="text-blue-600 hover:text-blue-800 text-sm font-medium flex items-center gap-1">
                            View All <i class="fas fa-chevron-right text-xs"></i>
                        </a>
                    </div>
                    
                    <div class="space-y-3">
                        <?php if (!empty($recent_grades)): ?>
                            <?php foreach ($recent_grades as $grade): 
                                $percentage = $grade['percentage'];
                                if ($percentage >= 80) {
                                    $color_class = 'text-green-600';
                                } elseif ($percentage >= 60) {
                                    $color_class = 'text-yellow-600';
                                } else {
                                    $color_class = 'text-red-600';
                                }
                            ?>
                                <div class="grade-card">
                                    <div class="flex justify-between items-center">
                                        <div>
                                            <h4 class="text-sm font-medium text-gray-800 truncate">
                                                <?php echo htmlspecialchars($grade['quiz_title']); ?>
                                            </h4>
                                            <p class="text-xs text-gray-500">
                                                <?php echo date('M j', strtotime($grade['submitted_at'])); ?>
                                            </p>
                                        </div>
                                        <div class="text-right">
                                            <span class="font-bold <?php echo $color_class; ?>">
                                                <?php echo $percentage; ?>%
                                            </span>
                                            <p class="text-xs text-gray-500">
                                                <?php echo $grade['score']; ?>/<?php echo $grade['total_marks']; ?>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center py-8 text-gray-500">
                                <i class="fas fa-clipboard-list text-3xl mb-3 opacity-50"></i>
                                <p class="text-sm">No grades recorded yet</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Upcoming Events -->
                <div class="dashboard-card">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold text-gray-800">Upcoming Events</h3>
                        <a href="events.php" class="text-blue-600 hover:text-blue-800 text-sm font-medium flex items-center gap-1">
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
                                                <?php echo $event['title']; ?>
                                            </h4>
                                            <div class="flex items-center gap-2 text-xs text-gray-500 mt-1">
                                                <i class="far fa-clock"></i>
                                                <span><?php echo date('g:i A', strtotime($event['start_time'])); ?></span>
                                            </div>
                                            <?php if (!empty($event['location'])): ?>
                                                <div class="flex items-center gap-2 text-xs text-gray-500 mt-1">
                                                    <i class="fas fa-map-marker-alt"></i>
                                                    <span class="truncate"><?php echo $event['location']; ?></span>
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
            </div>
        </div>
    </div>
    </main>
<?php include 'include/footer.php';?>

    <!-- JavaScript for Charts -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize Charts
        initCharts();
        
        // Add animation to stats cards
        animateStats();
    });
    
    function initCharts() {
        // Quiz Performance Chart
        <?php if (!empty($quiz_performance_data)): ?>
        const quizCtx = document.getElementById('quizPerformanceChart');
        if (quizCtx) {
            new Chart(quizCtx, {
                type: 'bar',
                data: {
                    labels: <?php echo json_encode(array_column($quiz_performance_data, 'quiz_title')); ?>,
                    datasets: [{
                        label: 'Attempts',
                        data: <?php echo json_encode(array_column($quiz_performance_data, 'attempts')); ?>,
                        backgroundColor: 'rgba(59, 130, 246, 0.8)',
                        borderColor: 'rgb(59, 130, 246)',
                        borderWidth: 1,
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                precision: 0
                            },
                            grid: {
                                color: 'rgba(0, 0, 0, 0.05)'
                            }
                        },
                        x: {
                            grid: {
                                display: false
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
        <?php endif; ?>
        
        // Attendance Trend Chart
        const attendanceCtx = document.getElementById('attendanceTrendChart');
        if (attendanceCtx) {
            new Chart(attendanceCtx, {
                type: 'line',
                data: {
                    labels: <?php echo json_encode($attendance_chart_data['dates']); ?>,
                    datasets: [
                        {
                            label: 'Present',
                            data: <?php echo json_encode($attendance_chart_data['present']); ?>,
                            backgroundColor: 'rgba(16, 185, 129, 0.1)',
                            borderColor: 'rgb(16, 185, 129)',
                            borderWidth: 2,
                            tension: 0.4,
                            fill: true
                        },
                        {
                            label: 'Absent',
                            data: <?php echo json_encode($attendance_chart_data['absent']); ?>,
                            backgroundColor: 'rgba(239, 68, 68, 0.1)',
                            borderColor: 'rgb(239, 68, 68)',
                            borderWidth: 2,
                            tension: 0.4,
                            fill: true
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: 'rgba(0, 0, 0, 0.05)'
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            position: 'top',
                        }
                    }
                }
            });
        }
    }
    
    function animateStats() {
        const statCards = document.querySelectorAll('.stat-card');
        statCards.forEach((card, index) => {
            card.style.animationDelay = `${index * 0.1}s`;
            card.classList.add('animate-fade-in-up');
        });
    }
    </script>
    
    <style>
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
</body>
</html>

<?php
// Close database connection
$conn->close();
?>