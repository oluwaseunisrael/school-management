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
$student_query = "SELECT s.*, c.class_name, sec.section_name 
                  FROM students s 
                  JOIN classes c ON s.class = c.id 
                  JOIN sections sec ON s.section = sec.id 
                  WHERE s.id = $student_id";
$student_result = mysqli_query($conn, $student_query);

if (mysqli_num_rows($student_result) === 0) {
    echo "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4'>
            <i class='fas fa-exclamation-circle mr-2'></i> Student record not found.
          </div>";
    include 'include/footer.php';
    exit();
}

$student = mysqli_fetch_assoc($student_result);
$class_id = $student['class'];
$section_id = $student['section'];
$class_name = $student['class_name'];
$section_name = $student['section_name'];

// Fetch timetable for the student's class and section
$timetable_query = "SELECT cs.*, ts.period_name, ts.start_time, ts.end_time, 
                   sub.subject_name, u.full_name as teacher_name
                   FROM class_schedules cs
                   JOIN time_slots ts ON cs.time_slot_id = ts.id
                   JOIN subjects sub ON cs.subject_id = sub.id
                   JOIN users u ON cs.teacher_id = u.id
                   WHERE cs.class_id = $class_id AND cs.section_id = $section_id
                   ORDER BY cs.day_of_week, ts.start_time";
$timetable_result = mysqli_query($conn, $timetable_query);

// Store the number of rows BEFORE processing them
$timetable_rows_count = mysqli_num_rows($timetable_result);

// Days of week for timetable
$days_of_week = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

// Fetch all time slots for the timetable structure
$time_slots_query = "SELECT * FROM time_slots ORDER BY start_time";
$time_slots_result = mysqli_query($conn, $time_slots_query);
$all_time_slots = [];
while($time_slot = mysqli_fetch_assoc($time_slots_result)) {
    $all_time_slots[] = $time_slot;
}

// Organize timetable data by day and time slot
$timetable_data = [];
// Reset the pointer to the beginning of the result set
mysqli_data_seek($timetable_result, 0);
while($schedule = mysqli_fetch_assoc($timetable_result)) {
    $day = $schedule['day_of_week'];
    $time_slot_id = $schedule['time_slot_id'];
    $timetable_data[$day][$time_slot_id] = $schedule;
}

// Get current day for highlighting
$current_day = date('l');
?>

<style>
    .timetable-card {
        background: white;
        border-radius: 12px;
        padding: 1.5rem;
        transition: all 0.3s ease;
    }
    
    .subject-badge {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 0.875rem;
        font-weight: 500;
    }
    
    .teacher-badge {
        background: #10b981;
        color: white;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 0.875rem;
        font-weight: 500;
    }
    
    .today-cell {
        background: rgba(59, 130, 246, 0.05) !important;
        border: 2px solid #3b82f6 !important;
    }
    
    .schedule-cell {
        transition: all 0.3s ease;
    }
    
    .period-time {
        font-size: 0.75rem;
        color: #6b7280;
    }
    
    .current-period {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        color: white;
        border-radius: 12px;
        padding: 1rem;
    }
    
    .timetable-header {
        background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
        color: white;
        border-radius: 12px 12px 0 0;
        padding: 1rem;
    }
    
    .info-card {
        background: white;
        padding: 1.5rem;
    }
</style>

<main class="main">
<body class="bg-gray-50">
    <div class="container mx-auto px-2 py-4">
        <!-- Header Section -->
        <div class="mb-8">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div>
                    <h1 class="text-2xl md:text-3xl font-bold text-gray-800">My Timetable</h1>
                    <p class="text-gray-600 mt-1"><?php echo $class_name . ' - ' . $section_name; ?></p>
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

        <!-- Timetable Display -->
        <div class="timetable-card mb-6">
            <?php if ($timetable_rows_count > 0): ?>
                <div class="overflow-x-auto border border-gray-200">
                    <table class="min-w-full">
                        <thead>
                            <tr class="timetable-header">
                                <th class="py-3 px-4 text-left font-semibold">Time/Day</th>
                                <?php foreach($days_of_week as $day): 
                                    $is_today = ($day === $current_day) ? 'bg-white text-blue-800 rounded-t-lg' : '';
                                ?>
                                    <th class="py-3 px-4 text-left font-semibold <?php echo $is_today; ?>">
                                        <?php echo $day; ?>
                                        <?php if ($day === $current_day): ?>
                                            <span class="text-xs bg-white text-blue-600 px-2 py-1 rounded-full ml-2">Today</span>
                                        <?php endif; ?>
                                    </th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($all_time_slots as $time_slot): 
                                $start_time = date('h:i A', strtotime($time_slot['start_time']));
                                $end_time = date('h:i A', strtotime($time_slot['end_time']));
                                $time_slot_id = $time_slot['id'];
                            ?>
                                <tr class="border-b border-gray-100 hover:bg-gray-50">
                                    <td class="py-3 px-4 border-r border-gray-100 font-medium bg-gray-50">
                                        <div class="font-medium text-gray-800"><?php echo $start_time . ' - ' . $end_time; ?></div>
                                        <?php if (!empty($time_slot['period_name'])): ?>
                                            <div class="text-xs text-gray-500 mt-1"><?php echo $time_slot['period_name']; ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <?php foreach($days_of_week as $day): 
                                        $is_today = ($day === $current_day) ? 'today-cell' : '';
                                        $schedule = isset($timetable_data[$day][$time_slot_id]) ? $timetable_data[$day][$time_slot_id] : null;
                                    ?>
                                        <td class="py-3 px-4 border-r border-gray-100 <?php echo $is_today; ?>">
                                            <?php if ($schedule): ?>
                                                <div class="schedule-cell p-3 rounded-lg border border-blue-100 bg-white hover:border-blue-300 transition-all">
                                                    <div class="flex items-center justify-between mb-2">
                                                        <span class="subject-badge text-xs"><?php echo $schedule['subject_name']; ?></span>
                                                        <?php 
                                                        $start = new DateTime($time_slot['start_time']);
                                                        $end = new DateTime($time_slot['end_time']);
                                                        $duration = $start->diff($end);
                                                        echo '<span class="text-xs bg-gray-100 text-gray-700 px-2 py-1 rounded">' . $duration->h . 'h ' . $duration->i . 'm</span>';
                                                        ?>
                                                    </div>
                                                    <div class="text-sm text-gray-700 font-medium"><?php echo $schedule['teacher_name']; ?></div>
                                                    <div class="text-xs text-gray-500 mt-1">
                                                        <i class="far fa-clock mr-1"></i>
                                                        <?php echo $start_time . ' - ' . $end_time; ?>
                                                    </div>
                                                </div>
                                            <?php else: ?>
                                                <div class="text-center py-4 text-gray-400">
                                                    <i class="far fa-calendar-minus"></i>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-12 text-gray-500">
                    <i class="fas fa-calendar-times text-5xl mb-4 opacity-50"></i>
                    <h3 class="text-xl font-medium mb-2">No Timetable Available</h3>
                    <p>Your class timetable has not been set up yet. Please check back later or contact your administrator.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Information Cards -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Current Period Card -->
            <div class="info-card">
                <h3 class="text-lg font-medium text-gray-800 mb-4 flex items-center gap-2">
                    <i class="fas fa-clock text-blue-600"></i>
                    Current School Period
                </h3>
                <div id="current-period" class="current-period">
                    <?php
                    $current_time = date('H:i:s');
                    $current_period = null;
                    
                    foreach($all_time_slots as $time_slot) {
                        if ($current_time >= $time_slot['start_time'] && $current_time <= $time_slot['end_time']) {
                            $current_period = $time_slot;
                            break;
                        }
                    }
                    
                    if ($current_period) {
                        $period_name = !empty($current_period['period_name']) ? $current_period['period_name'] : 'Period';
                        $end_time = date('h:i A', strtotime($current_period['end_time']));
                        echo "<div class='text-lg font-bold mb-2'>$period_name</div>";
                        echo "<div class='text-sm opacity-90'>Until $end_time</div>";
                        
                        // Check if there's a class right now
                        if (isset($timetable_data[$current_day][$current_period['id']])) {
                            $current_class = $timetable_data[$current_day][$current_period['id']];
                            echo "<div class='mt-3 pt-3 border-t border-white/30'>";
                            echo "<div class='font-medium'>" . $current_class['subject_name'] . "</div>";
                            echo "<div class='text-sm opacity-90'>" . $current_class['teacher_name'] . "</div>";
                            echo "</div>";
                        } else {
                            echo "<div class='mt-3 pt-3 border-t border-white/30'>";
                            echo "<div class='font-medium'>Free Period</div>";
                            echo "<div class='text-sm opacity-90'>No scheduled class</div>";
                            echo "</div>";
                        }
                    } else {
                        echo "<div class='text-lg font-bold mb-2'>No Ongoing Period</div>";
                        echo "<div class='text-sm opacity-90'>Check timetable for next class</div>";
                    }
                    ?>
                </div>
            </div>

            <!-- Timetable Summary Card -->
            <div class="info-card">
                <h3 class="text-lg font-medium text-gray-800 mb-4 flex items-center gap-2">
                    <i class="fas fa-chart-pie text-green-600"></i>
                    Timetable Summary
                </h3>
                <?php
                // Count subjects and periods
                $subject_count = [];
                $total_periods = 0;
                
                foreach($timetable_data as $day => $schedules) {
                    foreach($schedules as $schedule) {
                        $subject = $schedule['subject_name'];
                        if (!isset($subject_count[$subject])) {
                            $subject_count[$subject] = 0;
                        }
                        $subject_count[$subject]++;
                        $total_periods++;
                    }
                }
                ?>
                
                <div class="space-y-3">
                    <?php if (!empty($subject_count)): ?>
                        <?php 
                        arsort($subject_count);
                        $count = 0;
                        foreach($subject_count as $subject => $periods):
                            if ($count < 3):
                                $percentage = round(($periods / $total_periods) * 100);
                        ?>
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <div class="w-3 h-3 rounded-full bg-blue-500"></div>
                                    <span class="text-sm text-gray-700"><?php echo $subject; ?></span>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span class="text-sm font-medium text-gray-800"><?php echo $periods; ?> periods</span>
                                    <span class="text-xs text-gray-500">(<?php echo $percentage; ?>%)</span>
                                </div>
                            </div>
                        <?php 
                            $count++;
                            endif;
                        endforeach; 
                        ?>
                    <?php else: ?>
                        <div class="text-center py-4 text-gray-500">
                            <i class="fas fa-chart-bar text-2xl mb-2 opacity-50"></i>
                            <p class="text-sm">No data available</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <?php if ($total_periods > 0): ?>
                    <div class="mt-4 pt-4 border-t border-gray-100">
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-gray-600">Total periods per week:</span>
                            <span class="font-bold text-blue-600"><?php echo $total_periods; ?></span>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Quick Info Card -->
            <div class="info-card">
                <h3 class="text-lg font-medium text-gray-800 mb-4 flex items-center gap-2">
                    <i class="fas fa-info-circle text-purple-600"></i>
                    About Your Timetable
                </h3>
                <div class="space-y-3">
                    <div class="flex items-start gap-2">
                        <i class="fas fa-check-circle text-green-500 mt-1"></i>
                        <div>
                            <div class="text-sm font-medium text-gray-800">Today's Schedule</div>
                            <div class="text-xs text-gray-600">Highlighted in blue for easy reference</div>
                        </div>
                    </div>
                    <div class="flex items-start gap-2">
                        <i class="fas fa-check-circle text-green-500 mt-1"></i>
                        <div>
                            <div class="text-sm font-medium text-gray-800">Teacher Details</div>
                            <div class="text-xs text-gray-600">Hover over subjects to see teacher names</div>
                        </div>
                    </div>
                    <div class="flex items-start gap-2">
                        <i class="fas fa-check-circle text-green-500 mt-1"></i>
                        <div>
                            <div class="text-sm font-medium text-gray-800">Automatic Updates</div>
                            <div class="text-xs text-gray-600">Timetable updates automatically</div>
                        </div>
                    </div>
                    <div class="flex items-start gap-2">
                        <i class="fas fa-check-circle text-green-500 mt-1"></i>
                        <div>
                            <div class="text-sm font-medium text-gray-800">Contact Support</div>
                            <div class="text-xs text-gray-600">Contact teacher for timetable changes</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    // Function to refresh current period information
    function refreshCurrentPeriod() {
        // Simple client-side update without AJAX for now
        const now = new Date();
        const currentHour = now.getHours();
        const currentMinute = now.getMinutes();
        const currentTime = currentHour.toString().padStart(2, '0') + ':' + currentMinute.toString().padStart(2, '0') + ':00';
        
        // Update time display
        document.querySelectorAll('.current-period .text-sm').forEach(el => {
            if (el.textContent.includes('Last updated')) {
                el.textContent = 'Last updated: ' + now.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
            }
        });
    }

    // Refresh current period every minute
    setInterval(refreshCurrentPeriod, 60000);

    // Add hover effects to timetable cells
    document.addEventListener('DOMContentLoaded', function() {
        const cells = document.querySelectorAll('.schedule-cell');
        cells.forEach(cell => {
            cell.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-4px)';
                this.style.boxShadow = '0 6px 16px rgba(0, 0, 0, 0.12)';
            });
            
            cell.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(-2px)';
                this.style.boxShadow = '0 4px 12px rgba(0, 0, 0, 0.1)';
            });
        });

        // Initialize tooltips for teacher names
        if (typeof tippy !== 'undefined') {
            tippy('.schedule-cell', {
                content: function(reference) {
                    const teacherName = reference.querySelector('.text-sm.text-gray-700.font-medium')?.textContent;
                    const subjectName = reference.querySelector('.subject-badge')?.textContent;
                    return `<strong>${subjectName}</strong><br>Teacher: ${teacherName}`;
                },
                allowHTML: true,
                placement: 'top',
                theme: 'light',
            });
        }
    });
    </script>
</body>
</html>
</main>

<?php
include 'include/footer.php';
?>