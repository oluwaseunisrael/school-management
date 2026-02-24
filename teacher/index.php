<?php
date_default_timezone_set('Africa/Lagos');
include 'include/header.php';
include '../config/conn.php';

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'teacher') {
    header('Location: ../portal_login.php');
    exit();
}

$teacher_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Get teacher details
$teacher_query = "SELECT u.full_name, u.email, u.teacher_id, u.photo 
                 FROM users u 
                 WHERE u.id = $teacher_id AND u.role = 'teacher'";
$teacher_result = mysqli_query($conn, $teacher_query);
$teacher = mysqli_fetch_assoc($teacher_result);

// Get teacher's assigned classes and sections
$teacher_classes = [];
$teacher_sections = [];

// Query to get classes where this teacher is the class teacher
$class_query = "SELECT id, class_name FROM classes WHERE class_teacher_id = ? AND status = 'active'";
$class_stmt = $conn->prepare($class_query);
$class_stmt->bind_param("i", $teacher_id);
$class_stmt->execute();
$class_result = $class_stmt->get_result();

while ($class = $class_result->fetch_assoc()) {
    $teacher_classes[] = $class;
}
$class_stmt->close();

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

// Get total students under teacher's supervision
$total_students = 0;
if (!empty($teacher_classes) || !empty($teacher_sections)) {
    $conditions = [];
    $params = [];
    $types = "";
    
    if (!empty($teacher_classes)) {
        $class_ids = array_column($teacher_classes, 'id');
        $placeholders = implode(',', array_fill(0, count($class_ids), '?'));
        $conditions[] = "class IN ($placeholders)";
        $params = array_merge($params, $class_ids);
        $types .= str_repeat('i', count($class_ids));
    }
    
    if (!empty($teacher_sections)) {
        $section_ids = array_column($teacher_sections, 'id');
        $placeholders = implode(',', array_fill(0, count($section_ids), '?'));
        $conditions[] = "section IN ($placeholders)";
        $params = array_merge($params, $section_ids);
        $types .= str_repeat('i', count($section_ids));
    }
    
    $student_count_query = "SELECT COUNT(*) as total FROM students WHERE status = 'active' AND (" . implode(" OR ", $conditions) . ")";
    $count_stmt = $conn->prepare($student_count_query);
    if (!empty($params)) {
        $count_stmt->bind_param($types, ...$params);
    }
    $count_stmt->execute();
    $count_result = $count_stmt->get_result();
    $total_students = $count_result->fetch_assoc()['total'];
    $count_stmt->close();
}

// Get today's attendance summary
$today = date('Y-m-d');
$attendance_summary = [
    'present' => 0,
    'absent' => 0,
    'late' => 0,
    'half_day' => 0,
    'total' => 0
];

if (!empty($teacher_classes) || !empty($teacher_sections)) {
    $conditions = [];
    $params = [];
    $types = "";
    
    if (!empty($teacher_classes)) {
        $class_ids = array_column($teacher_classes, 'id');
        $placeholders = implode(',', array_fill(0, count($class_ids), '?'));
        $conditions[] = "class_id IN ($placeholders)";
        $params = array_merge($params, $class_ids);
        $types .= str_repeat('i', count($class_ids));
    }
    
    if (!empty($teacher_sections)) {
        $section_ids = array_column($teacher_sections, 'id');
        $placeholders = implode(',', array_fill(0, count($section_ids), '?'));
        $conditions[] = "section_id IN ($placeholders)";
        $params = array_merge($params, $section_ids);
        $types .= str_repeat('i', count($section_ids));
    }
    
    $attendance_query = "SELECT status, COUNT(*) as count 
                        FROM attendance 
                        WHERE attendance_date = '$today' 
                        AND (" . implode(" OR ", $conditions) . ")
                        GROUP BY status";
    
    $attendance_stmt = $conn->prepare($attendance_query);
    if (!empty($params)) {
        $attendance_stmt->bind_param($types, ...$params);
    }
    $attendance_stmt->execute();
    $attendance_result = $attendance_stmt->get_result();
    
    while ($row = $attendance_result->fetch_assoc()) {
        $attendance_summary[$row['status']] = $row['count'];
        $attendance_summary['total'] += $row['count'];
    }
    $attendance_stmt->close();
}

// Get upcoming events
$upcoming_events_query = "SELECT * FROM events 
                         WHERE (audience_type = 'teachers' OR audience_type = 'all')
                         AND event_date >= CURDATE()
                         ORDER BY event_date ASC 
                         LIMIT 5";
$upcoming_events_result = mysqli_query($conn, $upcoming_events_query);
$upcoming_events = [];
while ($event = mysqli_fetch_assoc($upcoming_events_result)) {
    $upcoming_events[] = $event;
}

// Get quiz performance data for charts
$quiz_performance_data = [];
if (!empty($teacher_classes) || !empty($teacher_sections)) {
    $conditions = [];
    $params = [];
    $types = "";
    
    if (!empty($teacher_classes)) {
        $class_ids = array_column($teacher_classes, 'id');
        $placeholders = implode(',', array_fill(0, count($class_ids), '?'));
        $conditions[] = "q.class_id IN ($placeholders)";
        $params = array_merge($params, $class_ids);
        $types .= str_repeat('i', count($class_ids));
    }
    
    if (!empty($teacher_sections)) {
        $section_ids = array_column($teacher_sections, 'id');
        $placeholders = implode(',', array_fill(0, count($section_ids), '?'));
        $conditions[] = "q.section_id IN ($placeholders)";
        $params = array_merge($params, $section_ids);
        $types .= str_repeat('i', count($section_ids));
    }
    
    $performance_query = "SELECT q.quiz_title, 
                     COUNT(qa.id) as attempts
                     FROM quiz_attempts qa
                     JOIN quizzes q ON qa.quiz_id = q.id
                     WHERE (" . implode(" OR ", $conditions) . ")
                     AND qa.status = 'completed'
                     GROUP BY qa.quiz_id
                     ORDER BY qa.created_at DESC
                     LIMIT 5";
    
    $performance_stmt = $conn->prepare($performance_query);
    if (!empty($params)) {
        $performance_stmt->bind_param($types, ...$params);
    }
    $performance_stmt->execute();
    $performance_result = $performance_stmt->get_result();
    
    while ($row = $performance_result->fetch_assoc()) {
        $quiz_performance_data[] = $row;
    }
    $performance_stmt->close();
}

// Get attendance data for the chart (last 7 days)
$attendance_chart_data = [];
$attendance_dates = [];
$present_counts = [];
$absent_counts = [];

for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $attendance_dates[] = date('M j', strtotime($date));
    
    // Get attendance data for this date
    $attendance_day_query = "SELECT 
                            SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_count,
                            SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_count,
                            SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_count,
                            SUM(CASE WHEN status = 'half_day' THEN 1 ELSE 0 END) as half_day_count
                            FROM attendance 
                            WHERE attendance_date = '$date'";
    
    if (!empty($teacher_classes) || !empty($teacher_sections)) {
        $conditions = [];
        $params = [];
        $types = "";
        
        if (!empty($teacher_classes)) {
            $class_ids = array_column($teacher_classes, 'id');
            $placeholders = implode(',', array_fill(0, count($class_ids), '?'));
            $conditions[] = "class_id IN ($placeholders)";
            $params = array_merge($params, $class_ids);
            $types .= str_repeat('i', count($class_ids));
        }
        
        if (!empty($teacher_sections)) {
            $section_ids = array_column($teacher_sections, 'id');
            $placeholders = implode(',', array_fill(0, count($section_ids), '?'));
            $conditions[] = "section_id IN ($placeholders)";
            $params = array_merge($params, $section_ids);
            $types .= str_repeat('i', count($section_ids));
        }
        
        $attendance_day_query .= " AND (" . implode(" OR ", $conditions) . ")";
    }
    
    $attendance_day_stmt = $conn->prepare($attendance_day_query);
    if (!empty($params)) {
        $attendance_day_stmt->bind_param($types, ...$params);
    }
    $attendance_day_stmt->execute();
    $attendance_day_result = $attendance_day_stmt->get_result();
    $attendance_day = $attendance_day_result->fetch_assoc();
    
    $present_counts[] = $attendance_day['present_count'] + ($attendance_day['late_count'] * 0.5) + ($attendance_day['half_day_count'] * 0.5);
    $absent_counts[] = $attendance_day['absent_count'] + ($attendance_day['late_count'] * 0.5) + ($attendance_day['half_day_count'] * 0.5);
    
    $attendance_day_stmt->close();
}

$attendance_chart_data = [
    'dates' => $attendance_dates,
    'present' => $present_counts,
    'absent' => $absent_counts
];
?>

<!DOCTYPE html>
<html lang="en">
<head>

    <title>Teacher Dashboard - <?php echo $teacher['full_name']; ?></title>
    
    <!-- Chart.js for charts -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- Font Awesome for icons -->

    
    <style>
       
        .main {
            min-height: 100vh;
            padding: 12px;
            padding-bottom: 80px; /* Space for mobile navigation if any */
        }
        
        .container {
            width: 100%;
            max-width: 100%;
            padding: 0;
        }
        
        /* Header Styles */
        .dashboard-header {
            margin-bottom: 20px;
            padding: 12px;
            background: white;
            border-radius: 12px;
           
        }
        
        .header-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 12px;
        }
        
        .header-info h1 {
            font-size: 1.4rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 4px;
        }
        
        .header-info p {
            font-size: 0.9rem;
            color: #6b7280;
        }
        
        .header-info .welcome-text {
            color: #3b82f6;
            font-weight: 600;
        }
        
        .header-right {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 4px;
        }
        
        .teacher-id {
            font-size: 0.8rem;
            color: #6b7280;
        }
        
        .current-date {
            font-size: 0.85rem;
            color: #374151;
            font-weight: 500;
        }
        
        .profile-image-container {
            position: relative;
            margin-top: 8px;
        }
        
        .profile-img {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid white;
          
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
            border: 3px solid white;
          
        }
        
        .online-indicator {
            position: absolute;
            bottom: 0;
            right: 0;
            width: 12px;
            height: 12px;
            background-color: #10b981;
            border: 2px solid white;
            border-radius: 50%;
        }
        
        /* Stats Grid - Mobile First */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(1, 1fr);
            gap: 12px;
            margin-bottom: 20px;
        }
        
        @media (min-width: 480px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (min-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(4, 1fr);
                gap: 16px;
            }
        }
        
        /* Stat Card */
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 16px;
            position: relative;
            transition: all 0.2s ease;
            border-left: 4px solid;
            box-shadow: 0 2px 6px rgba(0,0,0,0.04);
            min-height: 100px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        
        .stat-card.students { border-left-color: #3b82f6; }
        .stat-card.classes { border-left-color: #10b981; }
        .stat-card.sections { border-left-color: #8b5cf6; }
        .stat-card.attendance { border-left-color: #f59e0b; }
        
        .stat-card-content {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }
        
        .stat-numbers h3 {
            font-size: 1.75rem;
            font-weight: 700;
            color: #111827;
            margin-bottom: 4px;
            line-height: 1;
        }
        
        .stat-numbers p {
            font-size: 0.85rem;
            color: #6b7280;
            font-weight: 500;
        }
        
        .stat-icon {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
        }
        
        .stat-icon.students { background: rgba(59, 130, 246, 0.1); color: #3b82f6; }
        .stat-icon.classes { background: rgba(16, 185, 129, 0.1); color: #10b981; }
        .stat-icon.sections { background: rgba(139, 92, 246, 0.1); color: #8b5cf6; }
        .stat-icon.attendance { background: rgba(245, 158, 11, 0.1); color: #f59e0b; }
        
        /* Main Content Grid */
        .main-grid {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        
        @media (min-width: 1024px) {
            .main-grid {
                display: grid;
                grid-template-columns: 2fr 1fr;
                gap: 20px;
            }
        }
        
        /* Dashboard Cards */
        .dashboard-card {
            background: white;
            border-radius: 12px;
            padding: 18px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.04);
            margin-bottom: 16px;
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
        }
        
        .card-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: #1f2937;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .gradient-text {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        /* Performance Analytics */
        .performance-charts {
            display: grid;
            grid-template-columns: 1fr;
            gap: 20px;
        }
        
        @media (min-width: 768px) {
            .performance-charts {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        .chart-container {
            position: relative;
            height: 240px;
            width: 100%;
        }
        
        @media (min-width: 768px) {
            .chart-container {
                height: 260px;
            }
        }
        
        /* Quick Actions */
        .quick-actions-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }
        
        @media (min-width: 480px) {
            .quick-actions-grid {
                grid-template-columns: repeat(4, 1fr);
            }
        }
        
        .quick-action-card {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 16px 8px;
            border-radius: 12px;
            background: white;
            border: 1px solid #e5e7eb;
            transition: all 0.2s ease;
            text-decoration: none;
            color: inherit;
        }
        
        .quick-action-card:hover {
            transform: translateY(-3px);
            border-color: #3b82f6;
            box-shadow: 0 6px 16px rgba(59, 130, 246, 0.1);
        }
        
        .action-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 10px;
            font-size: 1.25rem;
        }
        
        .action-icon.blue { background: rgba(59, 130, 246, 0.1); color: #3b82f6; }
        .action-icon.green { background: rgba(16, 185, 129, 0.1); color: #10b981; }
        .action-icon.purple { background: rgba(139, 92, 246, 0.1); color: #8b5cf6; }
        .action-icon.orange { background: rgba(245, 158, 11, 0.1); color: #f59e0b; }
        
        .action-text {
            font-size: 0.85rem;
            font-weight: 600;
            color: #374151;
            text-align: center;
        }
        
        /* Today's Attendance */
        .attendance-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin-bottom: 16px;
        }
        
        .attendance-item {
            text-align: center;
            padding: 14px 8px;
            border-radius: 10px;
        }
        
        .attendance-count {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 4px;
        }
        
        .attendance-label {
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .attendance-present { background: rgba(16, 185, 129, 0.1); color: #065f46; }
        .attendance-absent { background: rgba(239, 68, 68, 0.1); color: #991b1b; }
        .attendance-late { background: rgba(245, 158, 11, 0.1); color: #92400e; }
        .attendance-halfday { background: rgba(59, 130, 246, 0.1); color: #1e40af; }
        
        .view-report-link {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            color: #3b82f6;
            font-weight: 600;
            font-size: 0.9rem;
            text-decoration: none;
            padding-top: 12px;
            border-top: 1px solid #e5e7eb;
        }
        
        /* Upcoming Events */
        .events-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        
        .event-card {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 14px;
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            transition: all 0.2s ease;
        }
        
        .event-card:hover {
            border-color: #3b82f6;
            background: #f8fafc;
        }
        
        .event-date {
            flex-shrink: 0;
            width: 44px;
            height: 44px;
            background: rgba(59, 130, 246, 0.1);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #3b82f6;
            font-weight: 700;
            font-size: 1rem;
        }
        
        .event-details {
            flex: 1;
            min-width: 0;
        }
        
        .event-title {
            font-size: 0.95rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 6px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        .event-info {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        
        .event-time, .event-location {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 0.8rem;
            color: #6b7280;
        }
        
        .event-icon {
            width: 14px;
            color: #9ca3af;
        }
        
        /* Quiz Performance Table */
        .quiz-table-container {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        
        .quiz-table {
            width: 100%;
            min-width: 300px;
            border-collapse: collapse;
        }
        
        .quiz-table thead {
            background-color: #f9fafb;
        }
        
        .quiz-table th {
            padding: 12px 16px;
            text-align: left;
            font-weight: 600;
            font-size: 0.85rem;
            color: #374151;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .quiz-table td {
            padding: 12px 16px;
            border-bottom: 1px solid #f3f4f6;
            font-size: 0.9rem;
            color: #4b5563;
        }
        
        .quiz-table tbody tr:hover {
            background-color: #f9fafb;
        }
        
        /* Empty States */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #9ca3af;
        }
        
        .empty-icon {
            font-size: 2.5rem;
            margin-bottom: 12px;
            opacity: 0.5;
        }
        
        .empty-text {
            font-size: 0.95rem;
        }
        
        /* View All Links */
        .view-all-link {
            display: flex;
            align-items: center;
            gap: 4px;
            color: #3b82f6;
            font-weight: 600;
            font-size: 0.85rem;
            text-decoration: none;
        }
        
        /* Mobile Responsive Adjustments */
        @media (max-width: 767px) {
            .dashboard-header {
                padding: 16px;
            }
            
            .header-top {
                flex-direction: column;
                gap: 12px;
            }
            
            .header-right {
                align-items: flex-start;
                width: 100%;
                flex-direction: row;
                justify-content: space-between;
            }
            
            .profile-image-container {
                margin-top: 0;
            }
            
            .dashboard-card {
                padding: 16px;
            }
            
            .stat-numbers h3 {
                font-size: 1.5rem;
            }
            
            .card-title {
                font-size: 1rem;
            }
            
            .chart-container {
                height: 220px;
            }
        }
        
        @media (max-width: 480px) {
            .main {
                padding: 10px;
            }
            
            .dashboard-header {
                padding: 14px;
            }
            
            .header-info h1 {
                font-size: 1.3rem;
            }
            
            .quick-actions-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .attendance-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .stat-card {
                padding: 14px;
            }
            
            .stat-numbers h3 {
                font-size: 1.4rem;
            }
            
            .stat-icon {
                width: 40px;
                height: 40px;
                font-size: 1.1rem;
            }
        }
        
        /* Touch-friendly adjustments */
        button, a, .clickable {
            cursor: pointer;
            -webkit-tap-highlight-color: transparent;
        }
        
        /* Improve readability on small screens */
        @media (max-width: 360px) {
            body {
                font-size: 13px;
            }
            
            .stat-card {
                min-height: 90px;
            }
            
            .stat-numbers h3 {
                font-size: 1.3rem;
            }
            
            .action-text {
                font-size: 0.8rem;
            }
        }
    </style>
</head>
<body>
    <main class="main">
        <div class="container">
            <!-- Header Section -->
            <div class="dashboard-header">
                <div class="header-top">
                    <div class="header-info">
                        <h1>Teacher Dashboard</h1>
                        <p>Welcome back, <span class="welcome-text"><?php echo $teacher['full_name']; ?></span>!</p>
                    </div>
                    <div class="header-right">
                        <div>
                            <p class="teacher-id">Teacher ID: <?php echo $teacher['teacher_id']; ?></p>
                            <p class="current-date"><?php echo date('l, F j, Y'); ?></p>
                        </div>
                        <div class="profile-image-container">
                            <?php if (!empty($teacher['photo'])): ?>
                                <img src="../uploads/profiles/<?php echo $teacher['photo']; ?>" 
                                     alt="Profile" 
                                     class="profile-img">
                            <?php else: ?>
                                <div class="profile-avatar">
                                    <?php echo substr($teacher['full_name'], 0, 1); ?>
                                </div>
                            <?php endif; ?>
                            <div class="online-indicator"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stats Overview -->
            <div class="stats-grid">
                <div class="stat-card students">
                    <div class="stat-card-content">
                        <div class="stat-numbers">
                            <h3><?php echo $total_students; ?></h3>
                            <p>Total Students</p>
                        </div>
                        <div class="stat-icon students">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card classes">
                    <div class="stat-card-content">
                        <div class="stat-numbers">
                            <h3><?php echo count($teacher_classes); ?></h3>
                            <p>Classes</p>
                        </div>
                        <div class="stat-icon classes">
                            <i class="fas fa-chalkboard-teacher"></i>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card sections">
                    <div class="stat-card-content">
                        <div class="stat-numbers">
                            <h3><?php echo count($teacher_sections); ?></h3>
                            <p>Sections Assigned</p>
                        </div>
                        <div class="stat-icon sections">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card attendance">
                    <div class="stat-card-content">
                        <div class="stat-numbers">
                            <h3><?php echo $attendance_summary['present'] + $attendance_summary['late']; ?></h3>
                            <p>Present Today</p>
                        </div>
                        <div class="stat-icon attendance">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Content Grid -->
            <div class="main-grid">
                <!-- Left Column -->
                <div>
                    <!-- Performance Analytics -->
                    <div class="dashboard-card">
                        <h2 class="card-title gradient-text">Performance Analytics</h2>
                        <div class="performance-charts">
                            <!-- Quiz Performance Chart -->
                            <div>
                                <h3 class="card-title">
                                    <i class="fas fa-chart-bar" style="color: #3b82f6;"></i>
                                    Quiz Performance
                                </h3>
                                <div class="chart-container">
                                    <canvas id="quizPerformanceChart"></canvas>
                                </div>
                            </div>
                            
                            <!-- Attendance Trend Chart -->
                            <div>
                                <h3 class="card-title">
                                    <i class="fas fa-calendar-alt" style="color: #10b981;"></i>
                                    Attendance Trend
                                </h3>
                                <div class="chart-container">
                                    <canvas id="attendanceTrendChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quiz Performance Details -->
                    <?php if (!empty($quiz_performance_data)): ?>
                    <div class="dashboard-card">
                        <div class="card-header">
                            <h3 class="card-title">Recent Quiz Attempts</h3>
                        </div>
                        <div class="quiz-table-container">
                            <table class="quiz-table">
                                <thead>
                                    <tr>
                                        <th>Quiz Title</th>
                                        <th>Attempts</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($quiz_performance_data as $quiz): ?>
                                        <tr>
                                            <td><?php echo $quiz['quiz_title']; ?></td>
                                            <td><?php echo $quiz['attempts']; ?> attempts</td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Right Column -->
                <div>
                    <!-- Quick Actions -->
                    <div class="dashboard-card">
                        <div class="card-header">
                            <h3 class="card-title">Quick Actions</h3>
                        </div>
                        <div class="quick-actions-grid">
                            <a href="attendance.php" class="quick-action-card">
                                <div class="action-icon blue">
                                    <i class="fas fa-calendar-check"></i>
                                </div>
                                <span class="action-text">Take Attendance</span>
                            </a>
                            
                            <a href="student.php" class="quick-action-card">
                                <div class="action-icon green">
                                    <i class="fas fa-user-graduate"></i>
                                </div>
                                <span class="action-text">View Students</span>
                            </a>
                            
                            <a href="teacher_quiz.php" class="quick-action-card">
                                <div class="action-icon purple">
                                    <i class="fas fa-tasks"></i>
                                </div>
                                <span class="action-text">Create Quiz</span>
                            </a>
                            
                            <a href="report.php" class="quick-action-card">
                                <div class="action-icon orange">
                                    <i class="fas fa-chart-pie"></i>
                                </div>
                                <span class="action-text">Generate Reports</span>
                            </a>
                        </div>
                    </div>

                    <!-- Today's Attendance Summary -->
                    <div class="dashboard-card">
                        <div class="card-header">
                            <h3 class="card-title">Today's Attendance</h3>
                            <span class="current-date"><?php echo date('M j, Y'); ?></span>
                        </div>
                        
                        <div class="attendance-grid">
                            <div class="attendance-item attendance-present">
                                <div class="attendance-count"><?php echo $attendance_summary['present']; ?></div>
                                <div class="attendance-label">Present</div>
                            </div>
                            <div class="attendance-item attendance-absent">
                                <div class="attendance-count"><?php echo $attendance_summary['absent']; ?></div>
                                <div class="attendance-label">Absent</div>
                            </div>
                            <div class="attendance-item attendance-late">
                                <div class="attendance-count"><?php echo $attendance_summary['late']; ?></div>
                                <div class="attendance-label">Late</div>
                            </div>
                            <div class="attendance-item attendance-halfday">
                                <div class="attendance-count"><?php echo $attendance_summary['half_day']; ?></div>
                                <div class="attendance-label">Half Day</div>
                            </div>
                        </div>
                        
                        <a href="attendance.php" class="view-report-link">
                            View Detailed Report <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>

                    <!-- Upcoming Events -->
                    <div class="dashboard-card">
                        <div class="card-header">
                            <h3 class="card-title">Upcoming Events</h3>
                            <a href="events.php" class="view-all-link">
                                View All <i class="fas fa-chevron-right"></i>
                            </a>
                        </div>
                        
                        <div class="events-list">
                            <?php if (!empty($upcoming_events)): ?>
                                <?php foreach ($upcoming_events as $event): ?>
                                    <div class="event-card">
                                        <div class="event-date">
                                            <?php echo date('d', strtotime($event['event_date'])); ?>
                                        </div>
                                        <div class="event-details">
                                            <h4 class="event-title">
                                                <?php echo $event['title']; ?>
                                            </h4>
                                            <div class="event-info">
                                                <div class="event-time">
                                                    <i class="far fa-clock event-icon"></i>
                                                    <span><?php echo date('g:i A', strtotime($event['start_time'])); ?></span>
                                                </div>
                                                <?php if (!empty($event['location'])): ?>
                                                    <div class="event-location">
                                                        <i class="fas fa-map-marker-alt event-icon"></i>
                                                        <span><?php echo $event['location']; ?></span>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="empty-state">
                                    <div class="empty-icon">
                                        <i class="far fa-calendar"></i>
                                    </div>
                                    <p class="empty-text">No upcoming events</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize Charts
        initCharts();
        
        // Add animation to stats cards
        animateStats();
        
        // Make tables touch-friendly
        makeTablesResponsive();
        
        // Add touch feedback to cards
        addTouchFeedback();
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
                            ticks: {
                                maxRotation: 45,
                                minRotation: 0
                            },
                            grid: {
                                display: false
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            mode: 'index',
                            intersect: false,
                            backgroundColor: 'rgba(0, 0, 0, 0.7)',
                            titleFont: {
                                size: 12
                            },
                            bodyFont: {
                                size: 12
                            }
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
                            borderWidth: 3,
                            tension: 0.4,
                            fill: true,
                            pointBackgroundColor: 'rgb(16, 185, 129)',
                            pointRadius: 4,
                            pointHoverRadius: 6
                        },
                        {
                            label: 'Absent',
                            data: <?php echo json_encode($attendance_chart_data['absent']); ?>,
                            backgroundColor: 'rgba(239, 68, 68, 0.1)',
                            borderColor: 'rgb(239, 68, 68)',
                            borderWidth: 3,
                            tension: 0.4,
                            fill: true,
                            pointBackgroundColor: 'rgb(239, 68, 68)',
                            pointRadius: 4,
                            pointHoverRadius: 6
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
                            labels: {
                                font: {
                                    size: window.innerWidth < 768 ? 11 : 12
                                },
                                padding: 20
                            }
                        },
                        tooltip: {
                            mode: 'index',
                            intersect: false,
                            backgroundColor: 'rgba(0, 0, 0, 0.7)',
                            titleFont: {
                                size: 12
                            },
                            bodyFont: {
                                size: 12
                            }
                        }
                    }
                }
            });
        }
    }
    
    function animateStats() {
        const statCards = document.querySelectorAll('.stat-card');
        statCards.forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(10px)';
            
            setTimeout(() => {
                card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, index * 100);
        });
    }
    
    function makeTablesResponsive() {
        const tables = document.querySelectorAll('.quiz-table');
        tables.forEach(table => {
            const container = table.closest('.quiz-table-container');
            if (container && table.offsetWidth > container.offsetWidth) {
                container.style.overflowX = 'auto';
                container.style.webkitOverflowScrolling = 'touch';
            }
        });
    }
    
    function addTouchFeedback() {
        const touchElements = document.querySelectorAll('.quick-action-card, .event-card, .stat-card');
        
        touchElements.forEach(element => {
            element.addEventListener('touchstart', function() {
                this.style.opacity = '0.8';
            });
            
            element.addEventListener('touchend', function() {
                this.style.opacity = '1';
            });
            
            element.addEventListener('touchcancel', function() {
                this.style.opacity = '1';
            });
        });
    }
    
    // Handle window resize for better mobile experience
    let resizeTimer;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function() {
            // Reinitialize charts on resize for better mobile display
            const charts = Chart.instances;
            charts.forEach(chart => {
                chart.resize();
            });
        }, 250);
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
include"include/footer.php";
$conn->close();
?>