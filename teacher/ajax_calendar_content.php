<?php
// This file should be included from ajax_attendance_handler.php
// Variables available: $conn, $teacher_id, $filtered_sections, $term_id, $month

$first_day = date('N', strtotime($month . '-01'));
$days_in_month = date('t', strtotime($month . '-01'));
$month_name = date('F Y', strtotime($month . '-01'));
$today = date('Y-m-d');

ob_start();
?>
<div class="dashboard-card">
    <div class="flex flex-col md:flex-row md:items-center justify-between mb-6">
        <h4 class="text-lg font-bold text-gray-900 dark:text-white">Attendance Calendar - <?php echo $month_name; ?></h4>
        <div class="flex gap-2 mt-4 md:mt-0">
            <?php
            $prev_month = date('Y-m', strtotime($month . ' -1 month'));
            $next_month = date('Y-m', strtotime($month . ' +1 month'));
            $current_term = isset($_POST['term']) ? $_POST['term'] : 'all';
            $current_class = isset($_POST['class']) ? $_POST['class'] : 'all';
            $current_section = isset($_POST['section']) ? $_POST['section'] : 'all';
            ?>
            <a href="?tab=calendar&term=<?php echo $current_term; ?>&class=<?php echo $current_class; ?>&section=<?php echo $current_section; ?>&month=<?php echo $prev_month; ?>" 
               class="btn-secondary px-3 py-2 text-sm">
                <i class="fas fa-chevron-left mr-1"></i> Prev
            </a>
            <a href="?tab=calendar&term=<?php echo $current_term; ?>&class=<?php echo $current_class; ?>&section=<?php echo $current_section; ?>&month=<?php echo date('Y-m'); ?>" 
               class="btn-primary px-3 py-2 text-sm">
                Current
            </a>
            <a href="?tab=calendar&term=<?php echo $current_term; ?>&class=<?php echo $current_class; ?>&section=<?php echo $current_section; ?>&month=<?php echo $next_month; ?>" 
               class="btn-secondary px-3 py-2 text-sm">
                Next <i class="fas fa-chevron-right ml-1"></i>
            </a>
        </div>
    </div>
    
    <!-- Calendar Grid -->
    <div class="grid grid-cols-7 gap-1 mb-2">
        <div class="text-center font-medium text-gray-700 dark:text-gray-300 p-2">Mon</div>
        <div class="text-center font-medium text-gray-700 dark:text-gray-300 p-2">Tue</div>
        <div class="text-center font-medium text-gray-700 dark:text-gray-300 p-2">Wed</div>
        <div class="text-center font-medium text-gray-700 dark:text-gray-300 p-2">Thu</div>
        <div class="text-center font-medium text-gray-700 dark:text-gray-300 p-2">Fri</div>
        <div class="text-center font-medium text-gray-700 dark:text-gray-300 p-2">Sat</div>
        <div class="text-center font-medium text-gray-700 dark:text-gray-300 p-2">Sun</div>
    </div>
    
    <div class="grid grid-cols-7 gap-1">
        <?php
        // Add empty cells for days before the first day of the month
        for ($i = 1; $i < $first_day; $i++) {
            echo '<div class="calendar-day bg-gray-100 dark:bg-gray-900"></div>';
        }
        
        // Pre-fetch attendance data for all days in this month
        $attendance_data = [];
        if (!empty($filtered_sections)) {
            $section_ids = array_column($filtered_sections, 'id');
            $placeholders = implode(',', array_fill(0, count($section_ids), '?'));
            $types = str_repeat('i', count($section_ids));
            
            $start_date = date('Y-m-01', strtotime($month));
            $end_date = date('Y-m-t', strtotime($month));
            
            $attendance_query = "SELECT 
                attendance_date,
                COUNT(*) as total_students,
                SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_count,
                SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_count,
                SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_count,
                SUM(CASE WHEN status = 'half_day' THEN 1 ELSE 0 END) as half_day_count
                FROM attendance 
                WHERE section_id IN ($placeholders) 
                AND attendance_date BETWEEN ? AND ?";
            
            if ($term_id > 0) {
                $attendance_query .= " AND term_id = ?";
            }
            
            $attendance_query .= " GROUP BY attendance_date ORDER BY attendance_date";
            
            $attendance_stmt = $conn->prepare($attendance_query);
            
            if ($term_id > 0) {
                $attendance_stmt->bind_param($types . "ssi", ...array_merge($section_ids, [$start_date, $end_date, $term_id]));
            } else {
                $attendance_stmt->bind_param($types . "ss", ...array_merge($section_ids, [$start_date, $end_date]));
            }
            
            $attendance_stmt->execute();
            $attendance_result = $attendance_stmt->get_result();
            
            while ($row = $attendance_result->fetch_assoc()) {
                $attendance_data[$row['attendance_date']] = $row;
            }
            $attendance_stmt->close();
        }
        
        // Add cells for each day of the month
        for ($day = 1; $day <= $days_in_month; $day++) {
            $current_date = date('Y-m-d', strtotime($month . '-' . sprintf('%02d', $day)));
            $is_today = ($current_date == $today) ? 'border-2 border-blue-500' : '';
            $is_weekend = (date('N', strtotime($current_date)) >= 6);
            $is_future = ($current_date > $today);
            
            // Determine background color based on attendance data
            $bg_color = 'bg-white dark:bg-gray-800';
            $has_data = isset($attendance_data[$current_date]);
            
            if ($is_weekend) {
                $bg_color = 'bg-gray-100 dark:bg-gray-900';
            } elseif ($has_data) {
                $attendance = $attendance_data[$current_date];
                $total = $attendance['total_students'];
                $present = $attendance['present_count'];
                $absent = $attendance['absent_count'];
                $late = $attendance['late_count'];
                $half_day = $attendance['half_day_count'];
                
                // Calculate effective attendance rate (present + 0.5 for late/half_day)
                $effective_present = $present + ($late * 0.5) + ($half_day * 0.5);
                $attendance_rate = $total > 0 ? ($effective_present / $total) * 100 : 0;
                
                if ($attendance_rate >= 90) {
                    $bg_color = 'bg-green-50 dark:bg-green-900/20';
                } elseif ($attendance_rate >= 75) {
                    $bg_color = 'bg-yellow-50 dark:bg-yellow-900/20';
                } else {
                    $bg_color = 'bg-red-50 dark:bg-red-900/20';
                }
            }
            
            echo '<div class="calendar-day ' . $bg_color . ' ' . $is_today . '" data-date="' . $current_date . '">';
            echo '<div class="text-sm font-medium mb-1">' . $day . '</div>';
            
            if ($has_data) {
                $attendance = $attendance_data[$current_date];
                $total = $attendance['total_students'];
                $present = $attendance['present_count'];
                $absent = $attendance['absent_count'];
                $late = $attendance['late_count'];
                $half_day = $attendance['half_day_count'];
                
                $attendance_rate = $total > 0 ? round(($present / $total) * 100) : 0;
                
                echo '<div class="text-xs space-y-1">';
                echo '<div class="text-green-600 dark:text-green-400">✓ ' . $present . '</div>';
                echo '<div class="text-red-600 dark:text-red-400">✗ ' . $absent . '</div>';
                if ($late > 0) {
                    echo '<div class="text-yellow-600 dark:text-yellow-400">⏰ ' . $late . '</div>';
                }
                echo '<div class="text-center font-medium pt-1">' . $attendance_rate . '%</div>';
                echo '</div>';
                
                // Add view details link
                echo '<button onclick="viewAttendanceDay(\'' . $current_date . '\')" 
                      class="w-full mt-2 text-xs bg-blue-100 dark:bg-blue-900 text-blue-800 dark:text-blue-300 py-1 rounded hover:bg-blue-200 dark:hover:bg-blue-800 transition-colors">
                      <i class="fas fa-eye mr-1"></i> Details
                  </button>';
            } elseif ($is_future) {
                echo '<div class="text-xs text-gray-400 dark:text-gray-500 mt-2">Future</div>';
            } elseif (!$is_weekend) {
                echo '<div class="text-xs text-gray-500 dark:text-gray-400 mt-2">No data</div>';
                echo '<button onclick="markAttendanceDay(\'' . $current_date . '\')" 
                      class="w-full mt-2 text-xs bg-gray-100 dark:bg-gray-900 text-gray-800 dark:text-gray-300 py-1 rounded hover:bg-gray-200 dark:hover:bg-gray-800 transition-colors">
                      <i class="fas fa-edit mr-1"></i> Mark
                  </button>';
            }
            
            echo '</div>';
        }
        
        // Add empty cells for remaining days in the last week
        $last_day = date('N', strtotime($month . '-' . $days_in_month));
        if ($last_day < 7) {
            for ($i = $last_day; $i < 7; $i++) {
                echo '<div class="calendar-day bg-gray-100 dark:bg-gray-900"></div>';
            }
        }
        ?>
    </div>
    
    <!-- Legend -->
    <div class="mt-6 pt-6 border-t border-gray-200 dark:border-gray-700">
        <h5 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">Legend</h5>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-2 text-xs">
            <div class="flex items-center">
                <div class="w-4 h-4 bg-green-50 dark:bg-green-900/20 mr-2 border border-green-200 dark:border-green-800"></div>
                <span class="text-gray-600 dark:text-gray-400">Good (≥90%)</span>
            </div>
            <div class="flex items-center">
                <div class="w-4 h-4 bg-yellow-50 dark:bg-yellow-900/20 mr-2 border border-yellow-200 dark:border-yellow-800"></div>
                <span class="text-gray-600 dark:text-gray-400">Fair (75-89%)</span>
            </div>
            <div class="flex items-center">
                <div class="w-4 h-4 bg-red-50 dark:bg-red-900/20 mr-2 border border-red-200 dark:border-red-800"></div>
                <span class="text-gray-600 dark:text-gray-400">Poor (<75%)</span>
            </div>
            <div class="flex items-center">
                <div class="w-4 h-4 bg-gray-100 dark:bg-gray-900 mr-2 border border-gray-300 dark:border-gray-700"></div>
                <span class="text-gray-600 dark:text-gray-400">Weekend</span>
            </div>
        </div>
    </div>
</div>

<script>
function viewAttendanceDay(date) {
    const classFilter = document.getElementById('classFilter')?.value || 'all';
    const sectionFilter = document.getElementById('sectionFilter')?.value || 'all';
    const termFilter = document.getElementById('termFilter')?.value || 'all';
    
    if (classFilter !== 'all' && sectionFilter !== 'all') {
        viewAttendance(classFilter, sectionFilter, termFilter, date);
    } else {
        showAlert('Please select a specific class and section first', 'warning');
    }
}

function markAttendanceDay(date) {
    const classFilter = document.getElementById('classFilter')?.value || 'all';
    const sectionFilter = document.getElementById('sectionFilter')?.value || 'all';
    const termFilter = document.getElementById('termFilter')?.value || 'all';
    
    // Check if date is in future
    const today = new Date().toISOString().split('T')[0];
    if (date > today) {
        showAlert('Cannot mark attendance for future dates!', 'error');
        return;
    }
    
    if (classFilter !== 'all' && sectionFilter !== 'all') {
        markAttendance(classFilter, sectionFilter, termFilter, date);
    } else {
        showAlert('Please select a specific class and section first', 'warning');
    }
}
</script>
<?php
$html = ob_get_clean();
echo json_encode(['success' => true, 'html' => $html]);
?>