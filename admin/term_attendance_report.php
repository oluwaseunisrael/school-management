<?php
// term_attendance_report.php
session_start();
include 'include/header.php';
include '../config/conn.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get parameters
$term_id = isset($_GET['term_id']) ? intval($_GET['term_id']) : 0;
$class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
$section_id = isset($_GET['section_id']) ? intval($_GET['section_id']) : 0;

// Fetch active terms
$terms_query = "SELECT id, term_name, start_date, end_date FROM terms WHERE status = 'active' ORDER BY start_date DESC";
$terms_result = mysqli_query($conn, $terms_query);

// Fetch active classes
$classes_query = "SELECT id, class_name FROM classes WHERE status = 'active' ORDER BY class_name";
$classes_result = mysqli_query($conn, $classes_query);

// Fetch sections if class is selected
$sections = [];
if ($class_id > 0) {
    $sections_query = "SELECT id, section_name FROM sections WHERE class_id = $class_id AND status = 'active' ORDER BY section_name";
    $sections_result = mysqli_query($conn, $sections_query);
    while ($section = mysqli_fetch_assoc($sections_result)) {
        $sections[] = $section;
    }
}

// Get term attendance summary
$term_summary = [];
$class_summaries = [];
$student_summaries = [];

if ($term_id > 0) {
    // Get overall term summary
    $term_summary_query = "
        SELECT 
            COUNT(DISTINCT a.student_id) as total_students,
            COUNT(DISTINCT a.attendance_date) as total_days,
            COUNT(a.id) as total_records,
            SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_count,
            SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent_count,
            SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) as late_count,
            SUM(CASE WHEN a.status = 'half_day' THEN 1 ELSE 0 END) as half_day_count
        FROM attendance a
        WHERE a.term_id = $term_id
    ";
    
    $term_summary_result = mysqli_query($conn, $term_summary_query);
    if ($term_summary_result && mysqli_num_rows($term_summary_result) > 0) {
        $term_summary = mysqli_fetch_assoc($term_summary_result);
        $total_records = $term_summary['present_count'] + $term_summary['absent_count'] + $term_summary['late_count'] + $term_summary['half_day_count'];
        $attendance_rate = $total_records > 0 ? ($term_summary['present_count'] / $total_records) * 100 : 0;
        $term_summary['attendance_rate'] = round($attendance_rate, 2);
    }
    
    // Get class-wise summary
    $class_summary_query = "
        SELECT 
            c.id as class_id,
            c.class_name,
            sec.id as section_id,
            sec.section_name,
            COUNT(DISTINCT a.student_id) as student_count,
            COUNT(DISTINCT a.attendance_date) as days_count,
            COUNT(a.id) as total_records,
            SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_count,
            SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent_count,
            SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) as late_count,
            SUM(CASE WHEN a.status = 'half_day' THEN 1 ELSE 0 END) as half_day_count
        FROM attendance a
        INNER JOIN classes c ON a.class_id = c.id
        INNER JOIN sections sec ON a.section_id = sec.id
        WHERE a.term_id = $term_id
        GROUP BY c.id, sec.id
        ORDER BY c.class_name, sec.section_name
    ";
    
    $class_summary_result = mysqli_query($conn, $class_summary_query);
    while ($class = mysqli_fetch_assoc($class_summary_result)) {
        $total_records = $class['present_count'] + $class['absent_count'] + $class['late_count'] + $class['half_day_count'];
        $attendance_rate = $total_records > 0 ? ($class['present_count'] / $total_records) * 100 : 0;
        $class['attendance_rate'] = round($attendance_rate, 2);
        $class_summaries[] = $class;
    }
    
    // Get student-wise summary for selected class/section
    if ($class_id > 0 && $section_id > 0) {
        $student_summary_query = "
            SELECT 
                s.id,
                s.roll_number,
                s.student_id,
                s.full_name,
                COUNT(a.id) as total_days,
                SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_days,
                SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent_days,
                SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) as late_days,
                SUM(CASE WHEN a.status = 'half_day' THEN 1 ELSE 0 END) as half_days,
                ROUND(
                    (SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) / COUNT(a.id)) * 100, 
                    2
                ) as attendance_percentage
            FROM students s
            LEFT JOIN attendance a ON s.id = a.student_id 
                AND a.term_id = $term_id
                AND a.class_id = $class_id
                AND a.section_id = $section_id
            WHERE s.class = $class_id 
                AND s.section = $section_id
                AND s.status = 'active'
            GROUP BY s.id
            ORDER BY s.roll_number
        ";
        
        $student_summary_result = mysqli_query($conn, $student_summary_query);
        while ($student = mysqli_fetch_assoc($student_summary_result)) {
            $student_summaries[] = $student;
        }
    }
}

// Get term name for display
$term_name = 'No Term Selected';
$term_dates = '';
if ($term_id > 0) {
    $term_query = mysqli_query($conn, "SELECT term_name, start_date, end_date FROM terms WHERE id = $term_id");
    if ($term_query && mysqli_num_rows($term_query) > 0) {
        $term_data = mysqli_fetch_assoc($term_query);
        $term_name = $term_data['term_name'];
        $term_dates = date('M d, Y', strtotime($term_data['start_date'])) . ' - ' . date('M d, Y', strtotime($term_data['end_date']));
    }
}

// Get class and section names
$class_name = 'No Class Selected';
$section_name = 'No Section Selected';

if ($class_id > 0) {
    $class_query = mysqli_query($conn, "SELECT class_name FROM classes WHERE id = $class_id");
    if ($class_query && mysqli_num_rows($class_query) > 0) {
        $class_name = mysqli_fetch_assoc($class_query)['class_name'];
    }
}

if ($section_id > 0) {
    $section_query = mysqli_query($conn, "SELECT section_name FROM sections WHERE id = $section_id");
    if ($section_query && mysqli_num_rows($section_query) > 0) {
        $section_name = mysqli_fetch_assoc($section_query)['section_name'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Term Attendance Report - <?php echo $_SESSION['user_name'] ?? 'Administrator'; ?></title>
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        .dashboard-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1);
            margin-bottom: 1.5rem;
        }
        
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            position: relative;
            border-left: 4px solid;
            margin-bottom: 1rem;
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
        
        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }
        
        .table-report {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table-report th, .table-report td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .table-report th {
            background-color: #f9fafb;
            font-weight: 600;
            color: #374151;
        }
        
        .table-report tr:hover {
            background-color: #f9fafb;
        }
        
        .term-header {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            color: white;
            padding: 2rem;
            border-radius: 12px;
            margin-bottom: 2rem;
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
                        <h1 class="text-2xl md:text-3xl font-bold text-gray-800">Term-wise Attendance Report</h1>
                        <p class="text-gray-600 mt-1">Consolidated attendance analysis for academic terms</p>
                    </div>
                    <div class="flex items-center gap-4">
                        <a href="attendance_report.php" 
                           class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-6 py-3 rounded-lg font-medium flex items-center gap-2">
                            <i class="fas fa-chart-bar"></i> Detailed Reports
                        </a>
                    </div>
                </div>
            </div>

            <!-- Filter Section -->
            <div class="dashboard-card mb-8">
                <h2 class="text-xl font-bold text-gray-800 mb-4">Select Term and Class</h2>
                
                <form id="filter-form" method="GET" class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-graduation-cap mr-1"></i> Select Term
                            </label>
                            <select name="term_id" id="term_id" 
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" required>
                                <option value="">Select Term</option>
                                <?php 
                                mysqli_data_seek($terms_result, 0);
                                while ($term = mysqli_fetch_assoc($terms_result)): 
                                ?>
                                    <option value="<?php echo $term['id']; ?>" <?php echo ($term_id == $term['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($term['term_name']); ?> 
                                        (<?php echo date('M d, Y', strtotime($term['start_date'])); ?> - <?php echo date('M d, Y', strtotime($term['end_date'])); ?>)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-school mr-1"></i> Select Class
                            </label>
                            <select name="class_id" id="class_id" 
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                <option value="">All Classes</option>
                                <?php 
                                mysqli_data_seek($classes_result, 0);
                                while ($class = mysqli_fetch_assoc($classes_result)): 
                                ?>
                                    <option value="<?php echo $class['id']; ?>" <?php echo ($class_id == $class['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($class['class_name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-layer-group mr-1"></i> Select Section
                            </label>
                            <select name="section_id" id="section_id" 
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" <?php echo empty($sections) ? 'disabled' : ''; ?>>
                                <option value="">All Sections</option>
                                <?php foreach ($sections as $section): ?>
                                    <option value="<?php echo $section['id']; ?>" <?php echo ($section_id == $section['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($section['section_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="flex justify-center space-x-3 pt-2">
                        <button type="submit" 
                                class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-8 py-3 rounded-lg font-medium flex items-center gap-2">
                            <i class="fas fa-filter"></i> Generate Report
                        </button>
                    </div>
                </form>
            </div>

            <!-- Term Header -->
            <?php if ($term_id > 0): ?>
            <div class="term-header mb-8">
                <div class="text-center">
                    <h2 class="text-2xl font-bold mb-2"><?php echo $term_name; ?></h2>
                    <p class="text-blue-100 mb-4"><?php echo $term_dates; ?></p>
                    
                    <?php if ($class_id > 0): ?>
                    <p class="text-lg">
                        <?php if ($section_id > 0): ?>
                            <span class="font-semibold"><?php echo $class_name; ?> - <?php echo $section_name; ?></span>
                        <?php else: ?>
                            <span class="font-semibold"><?php echo $class_name; ?></span> (All Sections)
                        <?php endif; ?>
                    </p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Term Statistics -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
                <div class="stat-card total">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo $term_summary['total_students'] ?? 0; ?></h3>
                            <p class="text-gray-600 text-sm mt-1">Total Students</p>
                        </div>
                        <div class="stat-icon total">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card present">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo $term_summary['present_count'] ?? 0; ?></h3>
                            <p class="text-gray-600 text-sm mt-1">Total Present</p>
                        </div>
                        <div class="stat-icon present">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                    <div class="mt-2">
                        <span class="text-sm font-medium text-green-600">
                            <?php echo $term_summary['attendance_rate'] ?? 0; ?>% Rate
                        </span>
                    </div>
                </div>
                
                <div class="stat-card absent">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo $term_summary['absent_count'] ?? 0; ?></h3>
                            <p class="text-gray-600 text-sm mt-1">Total Absent</p>
                        </div>
                        <div class="stat-icon absent">
                            <i class="fas fa-user-times"></i>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card late">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo ($term_summary['late_count'] ?? 0) + ($term_summary['half_day_count'] ?? 0); ?></h3>
                            <p class="text-gray-600 text-sm mt-1">Late/Half Day</p>
                        </div>
                        <div class="stat-icon late">
                            <i class="fas fa-clock"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Class-wise Summary -->
            <?php if ($class_id == 0): ?>
            <div class="dashboard-card mb-8">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Class-wise Attendance Summary</h3>
                <div class="overflow-x-auto">
                    <table class="table-report">
                        <thead>
                            <tr>
                                <th>Class</th>
                                <th>Section</th>
                                <th>Students</th>
                                <th>Days</th>
                                <th>Present</th>
                                <th>Absent</th>
                                <th>Late</th>
                                <th>Half Day</th>
                                <th>Attendance %</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($class_summaries)): ?>
                                <?php foreach ($class_summaries as $class): ?>
                                    <tr class="hover:bg-gray-50 cursor-pointer" onclick="window.location='?term_id=<?php echo $term_id; ?>&class_id=<?php echo $class['class_id']; ?>&section_id=<?php echo $class['section_id']; ?>'">
                                        <td class="font-medium"><?php echo $class['class_name']; ?></td>
                                        <td><?php echo $class['section_name']; ?></td>
                                        <td><?php echo $class['student_count']; ?></td>
                                        <td><?php echo $class['days_count']; ?></td>
                                        <td class="text-green-600 font-medium"><?php echo $class['present_count']; ?></td>
                                        <td class="text-red-600"><?php echo $class['absent_count']; ?></td>
                                        <td class="text-yellow-600"><?php echo $class['late_count']; ?></td>
                                        <td class="text-purple-600"><?php echo $class['half_day_count']; ?></td>
                                        <td>
                                            <span class="font-medium <?php 
                                                if ($class['attendance_rate'] >= 90) echo 'text-green-600';
                                                elseif ($class['attendance_rate'] >= 80) echo 'text-green-500';
                                                elseif ($class['attendance_rate'] >= 70) echo 'text-yellow-600';
                                                elseif ($class['attendance_rate'] >= 60) echo 'text-orange-600';
                                                else echo 'text-red-600';
                                            ?>">
                                                <?php echo $class['attendance_rate']; ?>%
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" class="text-center py-4 text-gray-500">
                                        No class-wise data available for this term.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <!-- Student-wise Summary -->
            <?php if ($class_id > 0 && $section_id > 0): ?>
            <div class="dashboard-card mb-8">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-semibold text-gray-800">Student-wise Attendance Summary</h3>
                    <a href="export_attendance.php?term_id=<?php echo $term_id; ?>&class_id=<?php echo $class_id; ?>&section_id=<?php echo $section_id; ?>" 
                       target="_blank" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg font-medium flex items-center gap-2">
                        <i class="fas fa-file-excel"></i> Export Excel
                    </a>
                </div>
                <div class="overflow-x-auto">
                    <table class="table-report">
                        <thead>
                            <tr>
                                <th>Roll No</th>
                                <th>Student ID</th>
                                <th>Name</th>
                                <th>Total Days</th>
                                <th>Present</th>
                                <th>Absent</th>
                                <th>Late</th>
                                <th>Half Day</th>
                                <th>Attendance %</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($student_summaries)): ?>
                                <?php foreach ($student_summaries as $student): ?>
                                    <tr>
                                        <td class="font-medium"><?php echo $student['roll_number']; ?></td>
                                        <td><?php echo $student['student_id']; ?></td>
                                        <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                                        <td><?php echo $student['total_days'] ?? 0; ?></td>
                                        <td class="text-green-600 font-medium"><?php echo $student['present_days'] ?? 0; ?></td>
                                        <td class="text-red-600"><?php echo $student['absent_days'] ?? 0; ?></td>
                                        <td class="text-yellow-600"><?php echo $student['late_days'] ?? 0; ?></td>
                                        <td class="text-purple-600"><?php echo $student['half_days'] ?? 0; ?></td>
                                        <td>
                                            <span class="font-medium <?php 
                                                if ($student['attendance_percentage'] >= 90) echo 'text-green-600';
                                                elseif ($student['attendance_percentage'] >= 80) echo 'text-green-500';
                                                elseif ($student['attendance_percentage'] >= 70) echo 'text-yellow-600';
                                                elseif ($student['attendance_percentage'] >= 60) echo 'text-orange-600';
                                                else echo 'text-red-600';
                                            ?>">
                                                <?php echo $student['attendance_percentage']; ?>%
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" class="text-center py-4 text-gray-500">
                                        No student data available for this class and section.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <!-- Charts -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                <!-- Attendance Distribution -->
                <div class="dashboard-card">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Attendance Distribution</h3>
                    <div class="chart-container">
                        <canvas id="attendanceDistributionChart"></canvas>
                    </div>
                </div>
                
                <!-- Monthly Trend -->
                <div class="dashboard-card">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Monthly Attendance Trend</h3>
                    <div class="chart-container">
                        <canvas id="monthlyTrendChart"></canvas>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- JavaScript Section -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
    // Initialize when document is ready
    $(document).ready(function() {
        // Initialize sections based on selected class
        initializeSections();
        
        // Initialize charts if data exists
        <?php if ($term_id > 0): ?>
        initializeCharts();
        <?php endif; ?>
    });
    
    // Initialize sections
    function initializeSections() {
        $('#class_id').change(function() {
            const classId = $(this).val();
            const sectionSelect = $('#section_id');
            
            if (!classId) {
                sectionSelect.prop('disabled', true).html('<option value="">All Sections</option>');
                return;
            }
            
            sectionSelect.prop('disabled', false);
            sectionSelect.html('<option value="">Loading sections...</option>');
            
            $.ajax({
                url: 'get_sectionss.php',
                type: 'GET',
                data: { class_id: classId },
                dataType: 'json',
                success: function(sections) {
                    let options = '<option value="">All Sections</option>';
                    
                    if (sections && sections.length > 0) {
                        sections.forEach(section => {
                            options += `<option value="${section.id}">${section.section_name}</option>`;
                        });
                    } else {
                        options = '<option value="">No sections found</option>';
                    }
                    
                    sectionSelect.html(options);
                },
                error: function() {
                    sectionSelect.html('<option value="">Error loading sections</option>');
                }
            });
        });
        
        // Trigger change if class is already selected
        if ($('#class_id').val()) {
            $('#class_id').trigger('change');
        }
    }
    
    // Initialize charts
    function initializeCharts() {
        // Attendance Distribution Chart
        const distributionCtx = document.getElementById('attendanceDistributionChart').getContext('2d');
        const distributionChart = new Chart(distributionCtx, {
            type: 'doughnut',
            data: {
                labels: ['Present', 'Absent', 'Late', 'Half Day'],
                datasets: [{
                    data: [
                        <?php echo $term_summary['present_count'] ?? 0; ?>,
                        <?php echo $term_summary['absent_count'] ?? 0; ?>,
                        <?php echo $term_summary['late_count'] ?? 0; ?>,
                        <?php echo $term_summary['half_day_count'] ?? 0; ?>
                    ],
                    backgroundColor: [
                        '#10b981',
                        '#ef4444',
                        '#f59e0b',
                        '#8b5cf6'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    }
    </script>
</body>
</html>

<?php
include 'include/footer.php';
mysqli_close($conn);
?>