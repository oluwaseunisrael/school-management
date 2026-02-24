<?php
ob_start();
include 'include/header.php';
include '../config/conn.php';

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'teacher') {
    header('Location: ../portal_login.php');
    exit();
}

$teacher_id = $_SESSION['user_id'];

// Fetch teacher data
$sql = "SELECT * FROM users WHERE id = ? AND role = 'teacher'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: ../portal_login.php');
    exit();
}

$teacher = $result->fetch_assoc();
$stmt->close();

// Set default date range (current month)
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t');

// Fetch attendance records for the teacher
$attendance_sql = "SELECT * FROM teacher_attendance 
                   WHERE teacher_id = ? 
                   AND attendance_date BETWEEN ? AND ?
                   ORDER BY attendance_date DESC";
$stmt = $conn->prepare($attendance_sql);
$stmt->bind_param("iss", $teacher_id, $start_date, $end_date);
$stmt->execute();
$attendance_result = $stmt->get_result();
$attendance_records = [];

while ($row = $attendance_result->fetch_assoc()) {
    $attendance_records[$row['attendance_date']] = $row;
}
$stmt->close();

// Calculate attendance statistics
$stats_sql = "SELECT 
    COUNT(*) as total_days,
    SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
    SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days,
    SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_days,
    SUM(CASE WHEN status = 'leave' THEN 1 ELSE 0 END) as leave_days
    FROM teacher_attendance 
    WHERE teacher_id = ? 
    AND attendance_date BETWEEN ? AND ?";
$stmt = $conn->prepare($stats_sql);
$stmt->bind_param("iss", $teacher_id, $start_date, $end_date);
$stmt->execute();
$stats_result = $stmt->get_result();
$stats = $stats_result->fetch_assoc();
$stmt->close();

// Calculate attendance percentage
$attendance_percentage = $stats['total_days'] > 0 
    ? round(($stats['present_days'] + $stats['late_days']) / $stats['total_days'] * 100, 2) 
    : 0;

ob_end_flush();
?>

<main class="main p-6">
    <!-- Page Header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8">
        <div>
            <h3 class="text-2xl md:text-3xl font-bold text-gray-900 dark:text-white">My Attendance Report</h3>
            <p class="text-gray-600 dark:text-gray-400 mt-2">View and track your attendance records</p>
        </div>
        <div class="flex gap-3 mt-4 md:mt-0">
            <button onclick="printReport()" class="btn-secondary flex items-center gap-2">
                <i class="fas fa-print"></i> Print Report
            </button>
        </div>
    </div>

    <!-- Teacher Info Card -->
    <div class="dashboard-card p-6 mb-6">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="flex items-center space-x-4">
                <div class="w-16 h-16 bg-blue-100 dark:bg-blue-900/30 rounded-full flex items-center justify-center">
                    <i class="fas fa-user-graduate text-blue-600 dark:text-blue-400 text-2xl"></i>
                </div>
                <div>
                    <h4 class="text-lg font-semibold text-gray-900 dark:text-white"><?php echo $teacher['full_name']; ?></h4>
                    <p class="text-gray-600 dark:text-gray-400">ID: <?php echo $teacher['teacher_id']; ?></p>
                    <p class="text-sm text-gray-500 dark:text-gray-400"><?php echo $teacher['email']; ?></p>
                </div>
            </div>
            <div class="flex flex-col justify-center">
                <div class="text-sm text-gray-600 dark:text-gray-400 mb-1">Current Date Range</div>
                <div class="text-lg font-semibold text-gray-900 dark:text-white">
                    <?php echo date('M j, Y', strtotime($start_date)); ?> - <?php echo date('M j, Y', strtotime($end_date)); ?>
                </div>
            </div>
            <div class="flex items-center justify-center">
                <div class="text-center">
                    <div class="text-3xl font-bold text-blue-600 dark:text-blue-400 mb-1"><?php echo $attendance_percentage; ?>%</div>
                    <div class="text-sm text-gray-600 dark:text-gray-400">Attendance Rate</div>
                    <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2 mt-2">
                        <div class="bg-blue-600 h-2 rounded-full" style="width: <?php echo min($attendance_percentage, 100); ?>%"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="dashboard-card">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-2xl font-bold text-green-600 dark:text-green-400"><?php echo $stats['present_days']; ?></div>
                    <div class="text-sm text-gray-600 dark:text-gray-400">Present Days</div>
                </div>
                <div class="w-12 h-12 bg-green-100 dark:bg-green-900/30 rounded-full flex items-center justify-center">
                    <i class="fas fa-check-circle text-green-600 dark:text-green-400 text-xl"></i>
                </div>
            </div>
        </div>
        
        <div class="dashboard-card">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-2xl font-bold text-red-600 dark:text-red-400"><?php echo $stats['absent_days']; ?></div>
                    <div class="text-sm text-gray-600 dark:text-gray-400">Absent Days</div>
                </div>
                <div class="w-12 h-12 bg-red-100 dark:bg-red-900/30 rounded-full flex items-center justify-center">
                    <i class="fas fa-times-circle text-red-600 dark:text-red-400 text-xl"></i>
                </div>
            </div>
        </div>
        
        <div class="dashboard-card">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-2xl font-bold text-yellow-600 dark:text-yellow-400"><?php echo $stats['late_days']; ?></div>
                    <div class="text-sm text-gray-600 dark:text-gray-400">Late Days</div>
                </div>
                <div class="w-12 h-12 bg-yellow-100 dark:bg-yellow-900/30 rounded-full flex items-center justify-center">
                    <i class="fas fa-clock text-yellow-600 dark:text-yellow-400 text-xl"></i>
                </div>
            </div>
        </div>
        
        <div class="dashboard-card">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-2xl font-bold text-purple-600 dark:text-purple-400"><?php echo $stats['leave_days']; ?></div>
                    <div class="text-sm text-gray-600 dark:text-gray-400">Leave Days</div>
                </div>
                <div class="w-12 h-12 bg-purple-100 dark:bg-purple-900/30 rounded-full flex items-center justify-center">
                    <i class="fas fa-umbrella-beach text-purple-600 dark:text-purple-400 text-xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="dashboard-card p-6 mb-6">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-200 mb-4">Filter Attendance Records</h3>
        <form method="GET" action="" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Start Date</label>
                <input type="date" name="start_date" value="<?php echo $start_date; ?>" 
                    class="search-bar w-full">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">End Date</label>
                <input type="date" name="end_date" value="<?php echo $end_date; ?>" 
                    class="search-bar w-full">
            </div>
            <div class="flex items-end gap-3">
                <button type="submit" class="btn-primary flex items-center gap-2">
                    <i class="fas fa-filter"></i> Apply Filter
                </button>
                <a href="teacher_my_attendance.php" class="btn-secondary flex items-center gap-2">
                    <i class="fas fa-redo"></i> Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Calendar View -->
    <div class="dashboard-card p-6 mb-6">
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-200">Attendance Calendar</h3>
            <div class="text-sm text-gray-600 dark:text-gray-400">
                <?php echo date('F Y', strtotime($start_date)); ?>
            </div>
        </div>
        
        <div class="grid grid-cols-7 gap-2 mb-4">
            <div class="text-center font-medium text-gray-700 dark:text-gray-300 py-2">Mon</div>
            <div class="text-center font-medium text-gray-700 dark:text-gray-300 py-2">Tue</div>
            <div class="text-center font-medium text-gray-700 dark:text-gray-300 py-2">Wed</div>
            <div class="text-center font-medium text-gray-700 dark:text-gray-300 py-2">Thu</div>
            <div class="text-center font-medium text-gray-700 dark:text-gray-300 py-2">Fri</div>
            <div class="text-center font-medium text-gray-700 dark:text-gray-300 py-2">Sat</div>
            <div class="text-center font-medium text-gray-700 dark:text-gray-300 py-2">Sun</div>
        </div>
        
        <div class="grid grid-cols-7 gap-2">
            <?php
            // Generate calendar for the selected month
            $current_month = date('Y-m', strtotime($start_date));
            $month_name = date('F Y', strtotime($current_month));
            $first_day = date('N', strtotime($current_month . '-01'));
            $days_in_month = date('t', strtotime($current_month . '-01'));
            
            // Add empty cells for days before the first day of the month
            for ($i = 1; $i < $first_day; $i++) {
                echo '<div class="h-24 bg-gray-50 dark:bg-gray-800/50 rounded-lg"></div>';
            }
            
            // Add cells for each day of the month
            for ($day = 1; $day <= $days_in_month; $day++) {
                $current_date = date('Y-m-d', strtotime($current_month . '-' . sprintf('%02d', $day)));
                $is_today = ($current_date == date('Y-m-d')) ? 'border-2 border-blue-500 dark:border-blue-400' : '';
                $has_attendance = isset($attendance_records[$current_date]);
                $status = $has_attendance ? $attendance_records[$current_date]['status'] : '';
                
                // Determine background color based on status
                $bg_color = '';
                if ($has_attendance) {
                    switch ($status) {
                        case 'present': $bg_color = 'bg-green-50 dark:bg-green-900/20'; break;
                        case 'absent': $bg_color = 'bg-red-50 dark:bg-red-900/20'; break;
                        case 'late': $bg_color = 'bg-yellow-50 dark:bg-yellow-900/20'; break;
                        case 'leave': $bg_color = 'bg-purple-50 dark:bg-purple-900/20'; break;
                        default: $bg_color = 'bg-gray-50 dark:bg-gray-800/50';
                    }
                } else {
                    $bg_color = 'bg-gray-50 dark:bg-gray-800/50';
                }
                
                echo '<div class="h-24 rounded-lg p-2 ' . $bg_color . ' ' . $is_today . '">';
                echo '<div class="flex justify-between items-start mb-1">';
                echo '<span class="text-sm font-medium text-gray-700 dark:text-gray-300">' . $day . '</span>';
                
                if ($has_attendance) {
                    $status_color = '';
                    switch ($status) {
                        case 'present': $status_color = 'text-green-600 dark:text-green-400'; break;
                        case 'absent': $status_color = 'text-red-600 dark:text-red-400'; break;
                        case 'late': $status_color = 'text-yellow-600 dark:text-yellow-400'; break;
                        case 'leave': $status_color = 'text-purple-600 dark:text-purple-400'; break;
                    }
                    echo '<span class="text-xs font-medium ' . $status_color . '">' . ucfirst($status) . '</span>';
                }
                echo '</div>';
                
                if ($has_attendance && ($status === 'present' || $status === 'late')) {
                    $time = date('H:i', strtotime($attendance_records[$current_date]['recorded_at']));
                    echo '<div class="text-xs text-gray-500 dark:text-gray-400 mt-2">Time: ' . $time . '</div>';
                } else if (!$has_attendance) {
                    if (strtotime($current_date) > time()) {
                        echo '<div class="text-xs text-gray-400 dark:text-gray-500 mt-2">Future</div>';
                    } else {
                        echo '<div class="text-xs text-gray-400 dark:text-gray-500 mt-2">No record</div>';
                    }
                }
                
                echo '</div>';
            }
            ?>
        </div>
        
        <!-- Legend -->
        <div class="mt-6 pt-4 border-t border-gray-200 dark:border-gray-700">
            <div class="flex flex-wrap gap-4 text-sm">
                <div class="flex items-center">
                    <div class="w-3 h-3 bg-green-500 rounded-full mr-2"></div>
                    <span class="text-gray-600 dark:text-gray-400">Present</span>
                </div>
                <div class="flex items-center">
                    <div class="w-3 h-3 bg-red-500 rounded-full mr-2"></div>
                    <span class="text-gray-600 dark:text-gray-400">Absent</span>
                </div>
                <div class="flex items-center">
                    <div class="w-3 h-3 bg-yellow-500 rounded-full mr-2"></div>
                    <span class="text-gray-600 dark:text-gray-400">Late</span>
                </div>
                <div class="flex items-center">
                    <div class="w-3 h-3 bg-purple-500 rounded-full mr-2"></div>
                    <span class="text-gray-600 dark:text-gray-400">Leave</span>
                </div>
                <div class="flex items-center">
                    <div class="w-3 h-3 border-2 border-blue-500 rounded-full mr-2"></div>
                    <span class="text-gray-600 dark:text-gray-400">Today</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Detailed Records Table -->
    <div class="dashboard-card p-6">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-200 mb-4">Detailed Attendance Records</h3>
        
        <?php if (count($attendance_records) > 0): ?>
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead>
                        <tr class="bg-gray-100 dark:bg-gray-800">
                            <th class="py-3 px-4 text-left text-sm font-medium text-gray-700 dark:text-gray-300">Date</th>
                            <th class="py-3 px-4 text-left text-sm font-medium text-gray-700 dark:text-gray-300">Day</th>
                            <th class="py-3 px-4 text-left text-sm font-medium text-gray-700 dark:text-gray-300">Status</th>
                            <th class="py-3 px-4 text-left text-sm font-medium text-gray-700 dark:text-gray-300">Time Recorded</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        <?php 
                        // Sort records by date descending
                        krsort($attendance_records);
                        
                        foreach ($attendance_records as $date => $record): 
                            $day_name = date('l', strtotime($date));
                            $is_weekend = (date('N', strtotime($date)) >= 6);
                            $status_color = '';
                            switch ($record['status']) {
                                case 'present': $status_color = 'text-green-600 bg-green-50 dark:bg-green-900/20 dark:text-green-400'; break;
                                case 'absent': $status_color = 'text-red-600 bg-red-50 dark:bg-red-900/20 dark:text-red-400'; break;
                                case 'late': $status_color = 'text-yellow-600 bg-yellow-50 dark:bg-yellow-900/20 dark:text-yellow-400'; break;
                                case 'leave': $status_color = 'text-purple-600 bg-purple-50 dark:bg-purple-900/20 dark:text-purple-400'; break;
                            }
                        ?>
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50 <?php echo $is_weekend ? 'bg-gray-50 dark:bg-gray-800/30' : ''; ?>">
                                <td class="py-3 px-4 text-sm text-gray-700 dark:text-gray-300">
                                    <?php echo date('M j, Y', strtotime($date)); ?>
                                </td>
                                <td class="py-3 px-4 text-sm text-gray-600 dark:text-gray-400">
                                    <?php echo $day_name; ?>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium <?php echo $status_color; ?>">
                                        <?php echo ucfirst($record['status']); ?>
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-sm text-gray-600 dark:text-gray-400">
                                    <?php echo date('H:i:s', strtotime($record['recorded_at'])); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-8">
                <div class="text-gray-400 dark:text-gray-500 text-4xl mb-3">
                    <i class="fas fa-clipboard-list"></i>
                </div>
                <h4 class="text-lg font-medium text-gray-600 dark:text-gray-400 mb-2">No Attendance Records</h4>
                <p class="text-gray-500 dark:text-gray-400">No attendance records found for the selected date range.</p>
            </div>
        <?php endif; ?>
    </div>
</main>

<script>
function printReport() {
    window.print();
}

// Add tooltips to calendar dates
document.addEventListener('DOMContentLoaded', function() {
    const calendarDays = document.querySelectorAll('.rounded-lg.h-24');
    
    calendarDays.forEach(day => {
        const dayNumber = day.querySelector('.text-sm')?.textContent;
        if (dayNumber) {
            const month = '<?php echo date("F", strtotime($current_month)); ?>';
            const year = '<?php echo date("Y", strtotime($current_month)); ?>';
            const fullDate = `${month} ${dayNumber}, ${year}`;
            day.setAttribute('title', fullDate);
        }
    });
});
</script>

<?php
include 'include/footer.php';
$conn->close();
?>