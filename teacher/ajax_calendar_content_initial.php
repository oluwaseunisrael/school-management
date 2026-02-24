<?php
// ajax_calendar_content_initial.php - DEBUG VERSION
ob_start();

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Get current month if not specified
$current_month = $filter_month ?? date('Y-m');
$year = date('Y', strtotime($current_month . '-01'));
$month = date('m', strtotime($current_month . '-01'));

// Get first day of month
$first_day = date('N', strtotime("$year-$month-01"));
$days_in_month = date('t', strtotime("$year-$month-01"));

// Get today's date
$today = date('Y-m-d');

// DEBUG: Print debug info
echo "<!-- DEBUG: Month: $current_month, Year: $year, Month: $month -->";
echo "<!-- DEBUG: Filter class: $filter_class, Filter section: $filter_section -->";
echo "<!-- DEBUG: Today: $today -->";

// Get attendance for this month
$attendance_data = [];

// Only query if we have a specific section
if ($filter_section !== 'all' && $filter_section > 0) {
    $section_id = intval($filter_section);
    
    echo "<!-- DEBUG: Querying attendance for section: $section_id -->";
    
    $attendance_query = "SELECT 
                        DATE(attendance_date) as date,
                        COUNT(*) as total,
                        SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_count,
                        SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_count,
                        SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_count,
                        SUM(CASE WHEN status = 'half_day' THEN 1 ELSE 0 END) as half_day_count
                        FROM attendance 
                        WHERE section_id = ?
                        AND MONTH(attendance_date) = ?
                        AND YEAR(attendance_date) = ?
                        GROUP BY DATE(attendance_date)";
    
    $attendance_stmt = $conn->prepare($attendance_query);
    $attendance_stmt->bind_param("iii", $section_id, $month, $year);
    
    if ($attendance_stmt->execute()) {
        $attendance_result = $attendance_stmt->get_result();
        
        while ($row = $attendance_result->fetch_assoc()) {
            $attendance_data[$row['date']] = $row;
            echo "<!-- DEBUG: Found attendance for {$row['date']}: {$row['total']} records -->";
        }
    } else {
        echo "<!-- DEBUG: Query failed: " . $attendance_stmt->error . " -->";
    }
    
    $attendance_stmt->close();
} else {
    echo "<!-- DEBUG: No specific section selected, skipping attendance query -->";
}

// Check today specifically
if ($filter_section !== 'all' && $filter_section > 0) {
    $today_check = $conn->prepare("SELECT COUNT(*) as count FROM attendance WHERE section_id = ? AND attendance_date = ?");
    $today_check->bind_param("is", $filter_section, $today);
    $today_check->execute();
    $today_result = $today_check->get_result();
    $today_count = $today_result->fetch_assoc()['count'] ?? 0;
    $today_check->close();
    
    echo "<!-- DEBUG: Today's attendance count: $today_count -->";
}
?>

<div class="space-y-6">
    <!-- Calendar Header -->
    <div class="flex items-center justify-between">
        <h4 class="text-lg font-bold text-gray-900 dark:text-white">
            <?php echo date('F Y', strtotime($current_month . '-01')); ?>
        </h4>
        <div class="flex gap-2">
            <button onclick="changeMonth(-1)" class="btn-secondary px-3 py-1">
                <i class="fas fa-chevron-left"></i> Prev
            </button>
            <button onclick="resetMonth()" class="btn-secondary px-3 py-1">
                Today
            </button>
            <button onclick="changeMonth(1)" class="btn-secondary px-3 py-1">
                Next <i class="fas fa-chevron-right"></i>
            </button>
        </div>
    </div>

    <!-- Calendar Grid -->
    <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-4">
        <!-- Day Headers -->
        <div class="grid grid-cols-7 gap-2 mb-4">
            <?php 
            $days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
            foreach ($days as $day): 
            ?>
                <div class="text-center text-sm font-medium text-gray-500 dark:text-gray-400 py-2">
                    <?php echo $day; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Calendar Days -->
        <div class="grid grid-cols-7 gap-2">
            <?php 
            // Empty cells for days before first day of month
            for ($i = 1; $i < $first_day; $i++): 
            ?>
                <div class="calendar-day bg-gray-100 dark:bg-gray-700 rounded min-h-24 p-2 opacity-50"></div>
            <?php endfor; ?>
            
            <?php 
            // Days of the month
            for ($day = 1; $day <= $days_in_month; $day++): 
                $date = sprintf("%04d-%02d-%02d", $year, $month, $day);
                $is_today = ($date === $today);
                $is_past = ($date <= $today);
                $is_future = ($date > $today);
                $has_attendance = isset($attendance_data[$date]);
                
                // DEBUG for each day
                echo "<!-- DEBUG: Day $date - Has attendance: " . ($has_attendance ? 'YES' : 'NO') . " -->";
            ?>
                <div class="calendar-day rounded min-h-24 p-2 border border-gray-200 dark:border-gray-700 
                    <?php echo $is_today ? 'bg-blue-50 dark:bg-blue-900/20 border-blue-300 dark:border-blue-700' : ''; ?>
                    <?php echo $has_attendance ? 'bg-green-50 dark:bg-green-900/20 hover:bg-green-100 dark:hover:bg-green-800' : 'hover:bg-gray-50 dark:hover:bg-gray-700'; ?>"
                    data-date="<?php echo $date; ?>">
                    
                    <div class="flex justify-between items-start mb-1">
                        <span class="text-sm font-medium 
                            <?php echo $is_today ? 'text-blue-700 dark:text-blue-300' : 'text-gray-700 dark:text-gray-300'; ?>">
                            <?php echo $day; ?>
                        </span>
                        
                        <?php if ($is_today): ?>
                            <span class="text-xs bg-blue-100 dark:bg-blue-800 text-blue-800 dark:text-blue-200 px-2 py-1 rounded-full">
                                Today
                            </span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mt-2 space-y-1">
                        <?php if ($has_attendance): ?>
                            <?php 
                            $day_stats = $attendance_data[$date];
                            $present = $day_stats['present_count'] ?? 0;
                            $absent = $day_stats['absent_count'] ?? 0;
                            $late = $day_stats['late_count'] ?? 0;
                            $half_day = $day_stats['half_day_count'] ?? 0;
                            $total = $day_stats['total'] ?? 0;
                            ?>
                            
                            <!-- Show attendance summary -->
                            <div class="text-xs text-green-600 dark:text-green-400 font-medium">
                                <i class="fas fa-check-circle mr-1"></i>
                                Recorded ✓
                            </div>
                            <div class="text-xs text-gray-600 dark:text-gray-400">
                                <?php 
                                $summary_parts = [];
                                if ($present > 0) $summary_parts[] = "$present present";
                                if ($absent > 0) $summary_parts[] = "$absent absent";
                                if ($late > 0) $summary_parts[] = "$late late";
                                if ($half_day > 0) $summary_parts[] = "$half_day half day";
                                echo implode(', ', $summary_parts);
                                ?>
                            </div>
                            
                            <!-- View Button -->
                            <?php if ($filter_class !== 'all' && $filter_section !== 'all'): ?>
                                <button class="mt-1 w-full text-xs bg-blue-100 dark:bg-blue-800 text-blue-700 dark:text-blue-300 
                                          hover:bg-blue-200 dark:hover:bg-blue-700 py-1 rounded transition-colors"
                                        onclick="event.stopPropagation(); viewAttendance(
                                            '<?php echo $filter_class; ?>',
                                            '<?php echo $filter_section; ?>',
                                            '<?php echo $filter_term !== 'all' ? $filter_term : '0'; ?>',
                                            '<?php echo $date; ?>'
                                        )">
                                    <i class="fas fa-eye mr-1"></i> View
                                </button>
                            <?php endif; ?>
                            
                        <?php elseif ($is_future): ?>
                            <!-- Future date -->
                            <div class="text-center py-2">
                                <div class="text-gray-400 dark:text-gray-500 text-xs">
                                    Future date
                                </div>
                            </div>
                            
                        <?php elseif ($is_past && $filter_class !== 'all' && $filter_section !== 'all'): ?>
                            <!-- Past date without attendance - Show Mark button -->
                            <div class="text-center py-2">
                                <div class="text-gray-500 dark:text-gray-400 text-xs mb-2">
                                    Not marked
                                </div>
                                <button class="w-full text-xs bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 
                                          hover:bg-gray-200 dark:hover:bg-gray-600 py-1 rounded transition-colors"
                                        onclick="event.stopPropagation(); markAttendance(
                                            '<?php echo $filter_class; ?>',
                                            '<?php echo $filter_section; ?>',
                                            '<?php echo $filter_term !== 'all' ? $filter_term : '0'; ?>',
                                            '<?php echo $date; ?>'
                                        )">
                                    <i class="fas fa-edit mr-1"></i> Mark
                                </button>
                            </div>
                            
                        <?php else: ?>
                            <!-- No class/section selected or no data -->
                            <div class="text-center py-2">
                                <div class="text-gray-400 dark:text-gray-500 text-xs">
                                    <?php echo ($filter_class === 'all' || $filter_section === 'all') ? 
                                        'Select class & section' : 'No data'; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endfor; ?>
        </div>
    </div>
</div>

<script>
function changeMonth(offset) {
    const monthInput = document.querySelector('input[name="month"]');
    if (monthInput) {
        const current = new Date(monthInput.value + '-01');
        current.setMonth(current.getMonth() + offset);
        monthInput.value = current.toISOString().slice(0, 7);
        loadAttendance();
    }
}

function resetMonth() {
    const monthInput = document.querySelector('input[name="month"]');
    if (monthInput) {
        monthInput.value = new Date().toISOString().slice(0, 7);
        loadAttendance();
    }
}
</script>

<?php
echo ob_get_clean();
?>