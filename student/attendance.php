<?php
include 'include/header.php';
include '../config/conn.php';

// Check if user is logged in, if not redirect to login page
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type'])) {
    header('Location: ../portal_login.php');
    exit();
}

// Check if user is a student, if not redirect to appropriate dashboard
if ($_SESSION['user_type'] !== 'student') {
    if ($_SESSION['user_type'] === 'teacher') {
        header('Location: teacher_dashboard.php');
    } else if ($_SESSION['user_type'] === 'parent') {
        header('Location: parent_dashboard.php');
    }
    exit();
}

// Get student data including class and section
$student_id = $_SESSION['user_id'];
$query = "SELECT s.*, c.class_name, sec.section_name, c.id as class_id, sec.id as section_id
          FROM students s 
          LEFT JOIN classes c ON s.class = c.id 
          LEFT JOIN sections sec ON s.section = sec.id 
          WHERE s.id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $student_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    // Student not found in database, logout user
    session_destroy();
    header('Location: ../portal_login.php');
    exit();
}

$student = $result->fetch_assoc();
$stmt->close();

// Initialize variables
$month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');

// Get current month and year for calendar
$first_day = date('N', strtotime($month . '-01'));
$days_in_month = date('t', strtotime($month . '-01'));
$month_name = date('F Y', strtotime($month . '-01'));

// Get attendance data for the student for the selected month
$attendance_data = [];
$start_date = date('Y-m-01', strtotime($month));
$end_date = date('Y-m-t', strtotime($month));

$attendance_query = "SELECT attendance_date, status 
                     FROM attendance 
                     WHERE student_id = ? 
                     AND attendance_date BETWEEN ? AND ?
                     ORDER BY attendance_date";
$attendance_stmt = $conn->prepare($attendance_query);
$attendance_stmt->bind_param("iss", $student_id, $start_date, $end_date);
$attendance_stmt->execute();
$attendance_result = $attendance_stmt->get_result();

while ($row = $attendance_result->fetch_assoc()) {
    $attendance_data[$row['attendance_date']] = $row['status'];
}
$attendance_stmt->close();

// Calculate attendance statistics
$total_days = 0;
$present_days = 0;
$absent_days = 0;
$late_days = 0;
$half_days = 0;

foreach ($attendance_data as $status) {
    $total_days++;
    switch ($status) {
        case 'present':
            $present_days++;
            break;
        case 'absent':
            $absent_days++;
            break;
        case 'late':
            $late_days++;
            break;
        case 'half_day':
            $half_days++;
            break;
    }
}

$attendance_percentage = $total_days > 0 ? round(($present_days + ($late_days * 0.5) + ($half_days * 0.5)) / $total_days * 100, 2) : 0;
?>

<style>
    .attendance-card {
        background: white;
      
       
        padding: 1.5rem;
        transition: all 0.3s ease;
    }

    
    .stat-card {
        background: white;

        padding: 1.5rem;
        border-left: 4px solid;
    }
    
    .stat-card.present { border-left-color: #10b981; }
    .stat-card.absent { border-left-color: #ef4444; }
    .stat-card.late { border-left-color: #f59e0b; }
    .stat-card.half-day { border-left-color: #3b82f6; }
    .stat-card.percentage { border-left-color: #8b5cf6; }
    
    .calendar-day {
        border-radius: 8px;
        padding: 0.5rem;
        text-align: center;
        transition: all 0.3s ease;
    }
    

    .present-day { background: rgba(16, 185, 129, 0.1); border: 2px solid #10b981; }
    .absent-day { background: rgba(239, 68, 68, 0.1); border: 2px solid #ef4444; }
    .late-day { background: rgba(245, 158, 11, 0.1); border: 2px solid #f59e0b; }
    .half-day { background: rgba(59, 130, 246, 0.1); border: 2px solid #3b82f6; }
    .today-day { background: rgba(139, 92, 246, 0.1); border: 2px solid #8b5cf6; }
    .weekend-day { background: rgba(107, 114, 128, 0.05); border: 2px solid #e5e7eb; }
    .no-record-day { background: rgba(107, 114, 128, 0.05); border: 2px solid #e5e7eb; }
    
    .day-number {
        font-size: 0.875rem;
        font-weight: 600;
    }
    
    .status-badge {
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 500;
    }
    
    .badge-present { background: #dcfce7; color: #166534; }
    .badge-absent { background: #fee2e2; color: #991b1b; }
    .badge-late { background: #fef3c7; color: #92400e; }
    .badge-half-day { background: #dbeafe; color: #1e40af; }
    
    .attendance-progress {
        height: 8px;
        border-radius: 4px;
        background: #e5e7eb;
        overflow: hidden;
    }
    
    .attendance-progress-fill {
        height: 100%;
        border-radius: 4px;
        background: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%);
        transition: width 0.3s ease;
    }
    
    @media (max-width: 600px) {
        #month-form {
            display: grid;
            grid-template-columns: 1fr;
            gap: 10px;
        }
        
        #month-form button, 
        #month-form a {
            width: 100%;
        }
    }
</style>

<main class="main">
<body class="bg-gray-50">
    <div class="container mx-auto px-4 py-6">
        <!-- Header Section -->
        <div class="mb-8">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div>
                    <h1 class="text-2xl md:text-3xl font-bold text-gray-800">My Attendance</h1>
                    <p class="text-gray-600 mt-1"><?php echo $student['class_name'] . ' - ' . $student['section_name']; ?></p>
                </div>
                <div class="flex items-center gap-4">
                    <div class="text-right hidden md:block">
                        <p class="text-sm text-gray-600">Student: <?php echo $student['full_name']; ?></p>
                        <p class="text-sm text-gray-600 font-medium"><?php echo date('l, F j, Y'); ?></p>
                    </div>
                    <div class="relative">
                        <?php if (!empty($student['photo'])): ?>
                            <img src="../uploads/<?php echo $student['photo']; ?>" 
                                 alt="Profile" 
                                 class="w-12 h-12 rounded-full border-2 border-white shadow-md object-cover">
                        <?php else: ?>
                            <div class="w-12 h-12 rounded-full border-2 border-white shadow-md bg-gradient-to-r from-blue-500 to-purple-600 flex items-center justify-center text-white font-bold text-lg">
                                <?php echo substr($student['full_name'], 0, 1); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Student Information -->
        <div class="attendance-card mb-6">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-2 flex items-center gap-2">
                        <i class="fas fa-user-graduate text-blue-600"></i>
                        <?php echo htmlspecialchars($student['full_name']); ?>
                    </h3>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                        <div class="flex items-center gap-2">
                            <i class="fas fa-id-card text-gray-500"></i>
                            <span class="text-sm text-gray-600">ID: <?php echo htmlspecialchars($student['student_id']); ?></span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i class="fas fa-graduation-cap text-gray-500"></i>
                            <span class="text-sm text-gray-600">Class: <?php echo htmlspecialchars($student['class_name']); ?></span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i class="fas fa-layer-group text-gray-500"></i>
                            <span class="text-sm text-gray-600">Section: <?php echo htmlspecialchars($student['section_name']); ?></span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i class="fas fa-hashtag text-gray-500"></i>
                            <span class="text-sm text-gray-600">Roll: <?php echo htmlspecialchars($student['roll_number']); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Attendance Statistics -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
            <div class="stat-card present">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-2xl font-bold text-gray-800"><?php echo $present_days; ?></h3>
                        <p class="text-gray-600 text-sm mt-1">Present Days</p>
                    </div>
                    <div class="w-10 h-10 rounded-lg bg-green-100 flex items-center justify-center">
                        <i class="fas fa-check-circle text-green-600"></i>
                    </div>
                </div>
            </div>
            
            <div class="stat-card absent">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-2xl font-bold text-gray-800"><?php echo $absent_days; ?></h3>
                        <p class="text-gray-600 text-sm mt-1">Absent Days</p>
                    </div>
                    <div class="w-10 h-10 rounded-lg bg-red-100 flex items-center justify-center">
                        <i class="fas fa-times-circle text-red-600"></i>
                    </div>
                </div>
            </div>
            
            <div class="stat-card late">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-2xl font-bold text-gray-800"><?php echo $late_days; ?></h3>
                        <p class="text-gray-600 text-sm mt-1">Late Days</p>
                    </div>
                    <div class="w-10 h-10 rounded-lg bg-yellow-100 flex items-center justify-center">
                        <i class="fas fa-clock text-yellow-600"></i>
                    </div>
                </div>
            </div>
            
            <div class="stat-card half-day">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-2xl font-bold text-gray-800"><?php echo $half_days; ?></h3>
                        <p class="text-gray-600 text-sm mt-1">Half Days</p>
                    </div>
                    <div class="w-10 h-10 rounded-lg bg-blue-100 flex items-center justify-center">
                        <i class="fas fa-adjust text-blue-600"></i>
                    </div>
                </div>
            </div>
            
            <div class="stat-card percentage">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-2xl font-bold text-gray-800"><?php echo $attendance_percentage; ?>%</h3>
                        <p class="text-gray-600 text-sm mt-1">Attendance %</p>
                    </div>
                    <div class="w-10 h-10 rounded-lg bg-purple-100 flex items-center justify-center">
                        <i class="fas fa-chart-line text-purple-600"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Month Selection -->
        <div class="attendance-card mb-6">
            <h3 class="text-lg font-medium text-gray-800 mb-4 flex items-center gap-2">
                <i class="fas fa-calendar text-blue-600"></i>
                View Attendance for Month
            </h3>
            <form method="GET" action="" class="flex flex-col sm:flex-row items-start sm:items-center gap-3" id="month-form">
                <input type="month" name="month" value="<?php echo $month; ?>" 
                       class="px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent flex-grow">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
                    <i class="fas fa-eye"></i>
                    <span>View</span>
                </button>
                <a href="attendance.php" class="bg-gray-600 hover:bg-gray-700 text-white px-6 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
                    <i class="fas fa-sync"></i>
                    <span>Current Month</span>
                </a>
            </form>
        </div>

        <!-- Attendance Calendar -->
        <div class="attendance-card mb-6">
            <div class="flex flex-col md:flex-row md:items-center justify-between mb-6">
                <h3 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                    <i class="fas fa-calendar-check text-blue-600"></i>
                    Attendance for <?php echo $month_name; ?>
                </h3>
                <div class="text-sm text-gray-600">
                    <i class="fas fa-circle text-green-500 mr-1"></i> Present 
                    <i class="fas fa-circle text-red-500 ml-3 mr-1"></i> Absent 
                    <i class="fas fa-circle text-yellow-500 ml-3 mr-1"></i> Late 
                    <i class="fas fa-circle text-blue-500 ml-3 mr-1"></i> Half Day
                </div>
            </div>
            
            <div class="grid grid-cols-7 gap-2 mb-2">
                <div class="text-center font-medium text-gray-700 py-2">Mon</div>
                <div class="text-center font-medium text-gray-700 py-2">Tue</div>
                <div class="text-center font-medium text-gray-700 py-2">Wed</div>
                <div class="text-center font-medium text-gray-700 py-2">Thu</div>
                <div class="text-center font-medium text-gray-700 py-2">Fri</div>
                <div class="text-center font-medium text-gray-700 py-2">Sat</div>
                <div class="text-center font-medium text-gray-700 py-2">Sun</div>
            </div>
            
            <div class="grid grid-cols-7 gap-2">
                <?php
                // Add empty cells for days before the first day of the month
                for ($i = 1; $i < $first_day; $i++) {
                    echo '<div class="h-20"></div>';
                }
                
                // Add cells for each day of the month
                for ($day = 1; $day <= $days_in_month; $day++) {
                    $current_date = date('Y-m-d', strtotime($month . '-' . sprintf('%02d', $day)));
                    $is_today = ($current_date == date('Y-m-d')) ? 'today-day' : '';
                    $has_attendance = isset($attendance_data[$current_date]);
                    $day_of_week = date('N', strtotime($current_date));
                    
                    // Check if it's a weekend (Saturday = 6, Sunday = 7)
                    $is_weekend = ($day_of_week >= 6);
                    
                    $status_class = '';
                    $status_icon = '';
                    $status_text = '';
                    
                    if ($has_attendance) {
                        $status = $attendance_data[$current_date];
                        switch ($status) {
                            case 'present':
                                $status_class = 'present-day';
                                $status_icon = 'fa-check-circle';
                                $status_text = 'Present';
                                break;
                            case 'absent':
                                $status_class = 'absent-day';
                                $status_icon = 'fa-times-circle';
                                $status_text = 'Absent';
                                break;
                            case 'late':
                                $status_class = 'late-day';
                                $status_icon = 'fa-clock';
                                $status_text = 'Late';
                                break;
                            case 'half_day':
                                $status_class = 'half-day';
                                $status_icon = 'fa-adjust';
                                $status_text = 'Half Day';
                                break;
                        }
                    } else if ($is_weekend) {
                        $status_class = 'weekend-day';
                        $status_icon = 'fa-home';
                        $status_text = 'Weekend';
                    } else {
                        $status_class = 'no-record-day';
                        $status_icon = 'fa-minus-circle';
                        $status_text = 'No Record';
                    }
                    
                    echo '<div class="calendar-day ' . $status_class . ' ' . $is_today . '" 
                           data-date="' . $current_date . '"
                           data-status="' . $status_text . '">';
                    echo '<div class="day-number mb-1">' . $day . '</div>';
                    echo '<div class="text-xs text-gray-500 mb-2">' . date('D', strtotime($current_date)) . '</div>';
                    echo '<i class="fas ' . $status_icon . ' text-sm"></i>';
                    
                    if ($has_attendance) {
                        echo '<div class="text-xs mt-1">' . ucfirst($status) . '</div>';
                    }
                    
                    echo '</div>';
                    
                    // Start new row after Sunday
                    if (($first_day + $day - 1) % 7 == 0 && $day != $days_in_month) {
                        echo '</div><div class="grid grid-cols-7 gap-2">';
                    }
                }
                
                // Add empty cells for remaining days in the last week
                $last_day = date('N', strtotime($month . '-' . $days_in_month));
                if ($last_day < 7) {
                    for ($i = $last_day; $i < 7; $i++) {
                        echo '<div class="h-20"></div>';
                    }
                }
                ?>
            </div>
        </div>

        <!-- Detailed Attendance Records -->
        <div class="attendance-card">
            <div class="flex flex-col md:flex-row md:items-center justify-between mb-6">
                <h3 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                    <i class="fas fa-list-alt text-blue-600"></i>
                    Detailed Attendance Records
                </h3>
                <div class="text-sm text-gray-600">
                    Showing records for <?php echo $month_name; ?>
                </div>
            </div>
            
            <?php if (!empty($attendance_data)): ?>
                <div class="overflow-x-auto rounded-lg border border-gray-200">
                    <table class="min-w-full">
                        <thead>
                            <tr class="bg-gray-50">
                                <th class="py-3 px-4 text-left font-medium text-gray-700">Date</th>
                                <th class="py-3 px-4 text-left font-medium text-gray-700">Day</th>
                                <th class="py-3 px-4 text-left font-medium text-gray-700">Status</th>
                                <th class="py-3 px-4 text-left font-medium text-gray-700">Remarks</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php 
                            // Sort attendance data by date descending
                            krsort($attendance_data);
                            foreach ($attendance_data as $date => $status): 
                                $day_name = date('l', strtotime($date));
                                $is_weekend = (date('N', strtotime($date)) >= 6);
                                
                                switch ($status) {
                                    case 'present':
                                        $badge_class = 'badge-present';
                                        $icon_class = 'fa-check-circle';
                                        break;
                                    case 'absent':
                                        $badge_class = 'badge-absent';
                                        $icon_class = 'fa-times-circle';
                                        break;
                                    case 'late':
                                        $badge_class = 'badge-late';
                                        $icon_class = 'fa-clock';
                                        break;
                                    case 'half_day':
                                        $badge_class = 'badge-half-day';
                                        $icon_class = 'fa-adjust';
                                        break;
                                }
                            ?>
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="py-3 px-4">
                                        <div class="font-medium text-gray-800"><?php echo date('M j, Y', strtotime($date)); ?></div>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="text-gray-600"><?php echo $day_name; ?></span>
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="flex items-center gap-2">
                                            <i class="fas <?php echo $icon_class; ?>"></i>
                                            <span class="status-badge <?php echo $badge_class; ?>">
                                                <?php echo ucfirst($status); ?>
                                            </span>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4">
                                        <?php if ($is_weekend): ?>
                                            <span class="text-gray-500 text-sm">Weekend</span>
                                        <?php else: ?>
                                            <span class="text-gray-500 text-sm">School Day</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-12 text-gray-500">
                    <i class="fas fa-calendar-times text-5xl mb-4 opacity-50"></i>
                    <p class="text-lg font-medium mb-2">No attendance records found</p>
                    <p>No attendance records found for <?php echo $month_name; ?>.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Attendance Summary -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-6">
            <div class="attendance-card">
                <h4 class="text-md font-medium text-gray-700 mb-4 flex items-center gap-2">
                    <i class="fas fa-chart-pie text-blue-600"></i>
                    Monthly Summary
                </h4>
                <div class="space-y-4">
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600">Total School Days:</span>
                        <span class="font-bold text-gray-800"><?php echo $total_days; ?></span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600">Days Present:</span>
                        <span class="font-bold text-green-600"><?php echo $present_days; ?></span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600">Days Absent:</span>
                        <span class="font-bold text-red-600"><?php echo $absent_days; ?></span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600">Days Late:</span>
                        <span class="font-bold text-yellow-600"><?php echo $late_days; ?></span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600">Half Days:</span>
                        <span class="font-bold text-blue-600"><?php echo $half_days; ?></span>
                    </div>
                </div>
            </div>
            
            <div class="attendance-card">
                <h4 class="text-md font-medium text-gray-700 mb-4 flex items-center gap-2">
                    <i class="fas fa-chart-line text-purple-600"></i>
                    Attendance Percentage
                </h4>
                <div class="text-center">
                    <div class="text-4xl font-bold text-purple-600 mb-4"><?php echo $attendance_percentage; ?>%</div>
                    <div class="attendance-progress">
                        <div class="attendance-progress-fill" 
                             style="width: <?php echo min($attendance_percentage, 100); ?>%"></div>
                    </div>
                    <p class="text-sm text-gray-500 mt-4">
                        Based on <?php echo $total_days; ?> school days in <?php echo date('F', strtotime($month)); ?>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Highlight today's date in the calendar
        const today = new Date().toISOString().split('T')[0];
        
        const calendarDays = document.querySelectorAll('.calendar-day');
        calendarDays.forEach(day => {
            const date = day.getAttribute('data-date');
            if (date === today) {
                day.classList.add('ring-2', 'ring-blue-500', 'ring-offset-2');
            }
            
            // Add tooltip
            const status = day.getAttribute('data-status');
            day.title = date + ' - ' + status;
        });

        // Add hover effects to calendar days
        calendarDays.forEach(day => {
            day.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-4px)';
            });
            
            day.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        });
    });
    </script>
</body>
</html>
</main>

<?php include 'include/footer.php'; ?>