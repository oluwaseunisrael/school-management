<?php
// student_report.php
include 'include/header.php';
include '../config/conn.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get overall statistics
$total_students = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM students"))['count'];
$active_students = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM students WHERE status = 'active'"))['count'];
$inactive_students = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM students WHERE status = 'inactive'"))['count'];
$graduated_students = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM students WHERE status = 'graduated'"))['count'];
$transferred_students = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM students WHERE status = 'transferred'"))['count'];

// Get gender statistics
$male_students = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM students WHERE gender = 'Male'"))['count'];
$female_students = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM students WHERE gender = 'Female'"))['count'];
$other_gender = $total_students - $male_students - $female_students;

// Get students by class
$classes_data = [];
$classes_query = mysqli_query($conn, "SELECT c.id, c.class_name, COUNT(s.id) as student_count 
                                     FROM classes c 
                                     LEFT JOIN students s ON c.id = s.class 
                                     WHERE c.status = 'active'
                                     GROUP BY c.id 
                                     ORDER BY c.class_name");
while ($class = mysqli_fetch_assoc($classes_query)) {
    $classes_data[] = $class;
}

// Get monthly enrollment data (last 12 months)
$monthly_data = [];
$monthly_query = mysqli_query($conn, "
    SELECT DATE_FORMAT(created_at, '%Y-%m') as month, 
           COUNT(*) as count 
    FROM students 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month DESC
    LIMIT 12
");
while ($month = mysqli_fetch_assoc($monthly_query)) {
    $monthly_data[] = $month;
}
$monthly_data = array_reverse($monthly_data); // Order from oldest to newest

// Get recent students (last 30 days)
$recent_students = [];
$recent_query = mysqli_query($conn, "
    SELECT s.*, c.class_name, sec.section_name 
    FROM students s 
    LEFT JOIN classes c ON s.class = c.id 
    LEFT JOIN sections sec ON s.section = sec.id 
    WHERE s.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    ORDER BY s.created_at DESC 
    LIMIT 10
");
while ($student = mysqli_fetch_assoc($recent_query)) {
    $recent_students[] = $student;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Reports - <?php echo $_SESSION['user_name'] ?? 'Administrator'; ?></title>
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        .dashboard-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            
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
        .stat-card.active { border-left-color: #10b981; }
        .stat-card.inactive { border-left-color: #ef4444; }
        .stat-card.graduated { border-left-color: #f59e0b; }
        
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
        .stat-icon.active { background: rgba(16, 185, 129, 0.1); color: #10b981; }
        .stat-icon.inactive { background: rgba(239, 68, 68, 0.1); color: #ef4444; }
        .stat-icon.graduated { background: rgba(245, 158, 11, 0.1); color: #f59e0b; }
        
        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }
        
        .report-section {
            margin-bottom: 2rem;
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
    </style>
</head>
<body class="bg-gray-50">
    <main class="main">
        <div class="container mx-auto px-4 py-6">
            <!-- Header Section -->
            <div class="mb-8">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                    <div>
                        <h1 class="text-2xl md:text-3xl font-bold text-gray-800">Student Reports & Analytics</h1>
                        <p class="text-gray-600 mt-1">Comprehensive insights and statistics about students</p>
                    </div>
                    <div class="flex items-center gap-4">
                        <button onclick="printReport()" 
                                class="bg-gradient-to-r from-gray-600 to-slate-600 hover:from-gray-700 hover:to-slate-700 text-white px-4 py-3 rounded-lg font-medium flex items-center gap-2">
                            <i class="fas fa-print"></i> Print Report
                        </button>
                        <a href="student_table.php" 
                           class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-6 py-3 rounded-lg font-medium flex items-center gap-2">
                            <i class="fas fa-arrow-left"></i> Back to Students
                        </a>
                    </div>
                </div>
            </div>

            <!-- Overview Stats -->
            <div class="report-section">
                <h2 class="text-xl font-bold text-gray-800 mb-4">Overview Statistics</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="stat-card total">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-2xl font-bold text-gray-800"><?php echo $total_students; ?></h3>
                                <p class="text-gray-600 text-sm mt-1">Total Students</p>
                            </div>
                            <div class="stat-icon total">
                                <i class="fas fa-users"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card active">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-2xl font-bold text-gray-800"><?php echo $active_students; ?></h3>
                                <p class="text-gray-600 text-sm mt-1">Active Students</p>
                            </div>
                            <div class="stat-icon active">
                                <i class="fas fa-user-check"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card inactive">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-2xl font-bold text-gray-800"><?php echo $inactive_students + $transferred_students; ?></h3>
                                <p class="text-gray-600 text-sm mt-1">Inactive/Transferred</p>
                            </div>
                            <div class="stat-icon inactive">
                                <i class="fas fa-user-times"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card graduated">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-2xl font-bold text-gray-800"><?php echo $graduated_students; ?></h3>
                                <p class="text-gray-600 text-sm mt-1">Graduated</p>
                            </div>
                            <div class="stat-icon graduated">
                                <i class="fas fa-graduation-cap"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts Section -->
            <div class="report-section">
                <h2 class="text-xl font-bold text-gray-800 mb-4">Visual Analytics</h2>
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Student Status Distribution -->
                    <div class="dashboard-card">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Student Status Distribution</h3>
                        <div class="chart-container">
                            <canvas id="statusChart"></canvas>
                        </div>
                    </div>
                    
                    <!-- Gender Distribution -->
                    <div class="dashboard-card">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Gender Distribution</h3>
                        <div class="chart-container">
                            <canvas id="genderChart"></canvas>
                        </div>
                    </div>
                    
                    <!-- Students by Class -->
                    <div class="dashboard-card">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Students by Class</h3>
                        <div class="chart-container">
                            <canvas id="classChart"></canvas>
                        </div>
                    </div>
                    
                    <!-- Monthly Enrollment -->
                    <div class="dashboard-card">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Monthly Enrollment (Last 12 Months)</h3>
                        <div class="chart-container">
                            <canvas id="monthlyChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Detailed Statistics -->
            <div class="report-section">
                <h2 class="text-xl font-bold text-gray-800 mb-4">Detailed Statistics</h2>
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Students by Class Table -->
                    <div class="dashboard-card">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Students by Class</h3>
                        <div class="overflow-x-auto">
                            <table class="table-report">
                                <thead>
                                    <tr>
                                        <th>Class Name</th>
                                        <th>Student Count</th>
                                        <th>Percentage</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($classes_data as $class): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($class['class_name']); ?></td>
                                            <td><?php echo $class['student_count']; ?></td>
                                            <td>
                                                <?php 
                                                $percentage = $total_students > 0 ? ($class['student_count'] / $total_students) * 100 : 0;
                                                echo number_format($percentage, 1) . '%';
                                                ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <!-- Recent Enrollments -->
                    <div class="dashboard-card">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Recent Enrollments (Last 30 Days)</h3>
                        <div class="overflow-x-auto">
                            <table class="table-report">
                                <thead>
                                    <tr>
                                        <th>Student Name</th>
                                        <th>Class</th>
                                        <th>Enrollment Date</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($recent_students)): ?>
                                        <?php foreach ($recent_students as $student): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                                                <td><?php echo htmlspecialchars($student['class_name']); ?></td>
                                                <td><?php echo date('M d, Y', strtotime($student['created_at'])); ?></td>
                                                <td>
                                                    <span class="px-2 py-1 text-xs rounded-full 
                                                        <?php echo $student['status'] == 'active' ? 'bg-green-100 text-green-800' : 
                                                               ($student['status'] == 'inactive' ? 'bg-red-100 text-red-800' : 
                                                               ($student['status'] == 'graduated' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800')); ?>">
                                                        <?php echo ucfirst($student['status']); ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" class="text-center py-4 text-gray-500">
                                                No new enrollments in the last 30 days
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Export Options -->
            <div class="report-section">
                <div class="dashboard-card">
                    <h2 class="text-xl font-bold text-gray-800 mb-4">Export Reports</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <a href="export_students.php" target="_blank"
                           class="bg-gradient-to-r from-green-600 to-emerald-600 hover:from-green-700 hover:to-emerald-700 text-white px-6 py-4 rounded-lg font-medium flex flex-col items-center justify-center gap-2 text-center">
                            <i class="fas fa-file-excel text-2xl"></i>
                            <div>
                                <div class="font-bold">Export All Students</div>
                                <div class="text-sm opacity-90">Complete student data in Excel</div>
                            </div>
                        </a>
                        
                        <a href="export_students.php?status=active" target="_blank"
                           class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-6 py-4 rounded-lg font-medium flex flex-col items-center justify-center gap-2 text-center">
                            <i class="fas fa-user-check text-2xl"></i>
                            <div>
                                <div class="font-bold">Active Students</div>
                                <div class="text-sm opacity-90">Currently enrolled students only</div>
                            </div>
                        </a>
                        
                        <a href="export_students.php?status=graduated" target="_blank"
                           class="bg-gradient-to-r from-yellow-600 to-amber-600 hover:from-yellow-700 hover:to-amber-700 text-white px-6 py-4 rounded-lg font-medium flex flex-col items-center justify-center gap-2 text-center">
                            <i class="fas fa-graduation-cap text-2xl"></i>
                            <div>
                                <div class="font-bold">Graduated Students</div>
                                <div class="text-sm opacity-90">Alumni records export</div>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- JavaScript for Charts -->
    <script>
    // Wait for DOM to load
    document.addEventListener('DOMContentLoaded', function() {
        // Student Status Chart
        const statusCtx = document.getElementById('statusChart').getContext('2d');
        const statusChart = new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: ['Active', 'Inactive', 'Graduated', 'Transferred'],
                datasets: [{
                    data: [
                        <?php echo $active_students; ?>,
                        <?php echo $inactive_students; ?>,
                        <?php echo $graduated_students; ?>,
                        <?php echo $transferred_students; ?>
                    ],
                    backgroundColor: [
                        '#10b981',
                        '#ef4444',
                        '#f59e0b',
                        '#3b82f6'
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
        
        // Gender Distribution Chart
        const genderCtx = document.getElementById('genderChart').getContext('2d');
        const genderChart = new Chart(genderCtx, {
            type: 'pie',
            data: {
                labels: ['Male', 'Female', 'Other'],
                datasets: [{
                    data: [
                        <?php echo $male_students; ?>,
                        <?php echo $female_students; ?>,
                        <?php echo $other_gender; ?>
                    ],
                    backgroundColor: [
                        '#3b82f6',
                        '#ec4899',
                        '#6b7280'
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
        
        // Students by Class Chart
        const classCtx = document.getElementById('classChart').getContext('2d');
        const classChart = new Chart(classCtx, {
            type: 'bar',
            data: {
                labels: [
                    <?php 
                    $class_names = [];
                    $class_counts = [];
                    foreach ($classes_data as $class) {
                        $class_names[] = "'" . htmlspecialchars($class['class_name'], ENT_QUOTES) . "'";
                        $class_counts[] = $class['student_count'];
                    }
                    echo implode(', ', $class_names);
                    ?>
                ],
                datasets: [{
                    label: 'Number of Students',
                    data: [<?php echo implode(', ', $class_counts); ?>],
                    backgroundColor: '#10b981',
                    borderColor: '#059669',
                    borderWidth: 1
                }]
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
        
        // Monthly Enrollment Chart
        const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
        const monthlyChart = new Chart(monthlyCtx, {
            type: 'line',
            data: {
                labels: [
                    <?php 
                    $months = [];
                    $month_counts = [];
                    foreach ($monthly_data as $month) {
                        $months[] = "'" . date('M Y', strtotime($month['month'] . '-01')) . "'";
                        $month_counts[] = $month['count'];
                    }
                    echo implode(', ', $months);
                    ?>
                ],
                datasets: [{
                    label: 'New Enrollments',
                    data: [<?php echo implode(', ', $month_counts); ?>],
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    borderColor: '#3b82f6',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
                }]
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
    });
    
    // Print Report Function
    function printReport() {
        window.print();
    }
    </script>
</body>
</html>

<?php
include 'include/footer.php';
mysqli_close($conn);
?>