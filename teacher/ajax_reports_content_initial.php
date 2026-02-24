<?php
// Fixed content for reports tab
ob_start();

// Get filter parameters
$term = $filter_term ?? 'all';
$class = $filter_class ?? 'all';
$section = $filter_section ?? 'all';

// Initialize statistics
$school_days = 0;
$avg_attendance = 0;
$total_students = 0;
$sections_count = count($filtered_sections);

// Get current term if not specified
$term_id = $term;
if ($term === 'all' || $term === 'current') {
    $current_date = date('Y-m-d');
    $current_term_query = "SELECT id FROM terms WHERE status = 'active' AND start_date <= ? AND end_date >= ? LIMIT 1";
    $current_term_stmt = $conn->prepare($current_term_query);
    $current_term_stmt->bind_param("ss", $current_date, $current_date);
    $current_term_stmt->execute();
    $current_term_result = $current_term_stmt->get_result();
    $current_term = $current_term_result->fetch_assoc();
    $term_id = $current_term ? $current_term['id'] : 0;
    $current_term_stmt->close();
}

// Get statistics based on filters
if (!empty($filtered_sections)) {
    // Get section IDs
    $section_ids = [];
    foreach ($filtered_sections as $s) {
        $section_ids[] = $s['id'];
    }
    
    if (!empty($section_ids)) {
        $placeholders = implode(',', array_fill(0, count($section_ids), '?'));
        $types = str_repeat('i', count($section_ids));
        
        // 1. Get total school days (days with attendance recorded)
        $days_query = "SELECT COUNT(DISTINCT attendance_date) as school_days 
                      FROM attendance 
                      WHERE section_id IN ($placeholders)";
        
        if ($term_id > 0) {
            $days_query .= " AND term_id = ?";
        }
        
        $days_stmt = $conn->prepare($days_query);
        
        if ($term_id > 0) {
            $params = array_merge($section_ids, [$term_id]);
            $days_stmt->bind_param($types . 'i', ...$params);
        } else {
            $days_stmt->bind_param($types, ...$section_ids);
        }
        
        $days_stmt->execute();
        $days_result = $days_stmt->get_result();
        $days_data = $days_result->fetch_assoc();
        $school_days = $days_data['school_days'] ?? 0;
        $days_stmt->close();
        
        // 2. Get average attendance percentage
        $avg_query = "SELECT 
                     COUNT(*) as total_records,
                     SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_records
                     FROM attendance 
                     WHERE section_id IN ($placeholders)";
        
        if ($term_id > 0) {
            $avg_query .= " AND term_id = ?";
        }
        
        $avg_stmt = $conn->prepare($avg_query);
        
        if ($term_id > 0) {
            $params = array_merge($section_ids, [$term_id]);
            $avg_stmt->bind_param($types . 'i', ...$params);
        } else {
            $avg_stmt->bind_param($types, ...$section_ids);
        }
        
        $avg_stmt->execute();
        $avg_result = $avg_stmt->get_result();
        $avg_data = $avg_result->fetch_assoc();
        
        $total_records = $avg_data['total_records'] ?? 0;
        $present_records = $avg_data['present_records'] ?? 0;
        
        if ($total_records > 0) {
            $avg_attendance = round(($present_records / $total_records) * 100, 1);
        }
        $avg_stmt->close();
        
        // 3. Get total students
        $students_query = "SELECT COUNT(DISTINCT student_id) as total_students 
                          FROM attendance 
                          WHERE section_id IN ($placeholders)";
        
        if ($term_id > 0) {
            $students_query .= " AND term_id = ?";
        }
        
        $students_stmt = $conn->prepare($students_query);
        
        if ($term_id > 0) {
            $params = array_merge($section_ids, [$term_id]);
            $students_stmt->bind_param($types . 'i', ...$params);
        } else {
            $students_stmt->bind_param($types, ...$section_ids);
        }
        
        $students_stmt->execute();
        $students_result = $students_stmt->get_result();
        $students_data = $students_result->fetch_assoc();
        $total_students = $students_data['total_students'] ?? 0;
        $students_stmt->close();
        
        // 4. Get attendance by status for chart
        $status_query = "SELECT 
                        status,
                        COUNT(*) as count
                        FROM attendance 
                        WHERE section_id IN ($placeholders)";
        
        if ($term_id > 0) {
            $status_query .= " AND term_id = ?";
        }
        
        $status_query .= " GROUP BY status";
        
        $status_stmt = $conn->prepare($status_query);
        
        if ($term_id > 0) {
            $params = array_merge($section_ids, [$term_id]);
            $status_stmt->bind_param($types . 'i', ...$params);
        } else {
            $status_stmt->bind_param($types, ...$section_ids);
        }
        
        $status_stmt->execute();
        $status_result = $status_stmt->get_result();
        
        $attendance_by_status = [
            'present' => 0,
            'absent' => 0,
            'late' => 0,
            'half_day' => 0
        ];
        
        while ($row = $status_result->fetch_assoc()) {
            $attendance_by_status[$row['status']] = $row['count'];
        }
        $status_stmt->close();
        
        // 5. Get monthly attendance trend
        $monthly_query = "SELECT 
                         DATE_FORMAT(attendance_date, '%Y-%m') as month,
                         COUNT(*) as total,
                         SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
                         ROUND((SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) / COUNT(*)) * 100, 1) as percentage
                         FROM attendance 
                         WHERE section_id IN ($placeholders)";
        
        if ($term_id > 0) {
            $monthly_query .= " AND term_id = ?";
        }
        
        $monthly_query .= " GROUP BY DATE_FORMAT(attendance_date, '%Y-%m')
                           ORDER BY month DESC
                           LIMIT 6";
        
        $monthly_stmt = $conn->prepare($monthly_query);
        
        if ($term_id > 0) {
            $params = array_merge($section_ids, [$term_id]);
            $monthly_stmt->bind_param($types . 'i', ...$params);
        } else {
            $monthly_stmt->bind_param($types, ...$section_ids);
        }
        
        $monthly_stmt->execute();
        $monthly_result = $monthly_stmt->get_result();
        
        $monthly_data = [];
        $monthly_labels = [];
        $monthly_percentages = [];
        
        while ($row = $monthly_result->fetch_assoc()) {
            $monthly_data[] = $row;
            $monthly_labels[] = date('M Y', strtotime($row['month'] . '-01'));
            $monthly_percentages[] = $row['percentage'];
        }
        
        // Reverse to show chronological order
        $monthly_labels = array_reverse($monthly_labels);
        $monthly_percentages = array_reverse($monthly_percentages);
        
        $monthly_stmt->close();
    }
}
?>

<div class="space-y-6">
    <!-- Attendance Summary -->
    <div class="dashboard-card">
        <h4 class="text-lg font-bold text-gray-900 dark:text-white mb-6">Attendance Summary</h4>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="text-center p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg">
                <div class="text-2xl font-bold text-blue-600 dark:text-blue-400"><?php echo $school_days; ?></div>
                <div class="text-sm text-blue-800 dark:text-blue-300 mt-1">School Days</div>
            </div>
            <div class="text-center p-4 bg-green-50 dark:bg-green-900/20 rounded-lg">
                <div class="text-2xl font-bold text-green-600 dark:text-green-400"><?php echo $avg_attendance; ?>%</div>
                <div class="text-sm text-green-800 dark:text-green-300 mt-1">Avg Attendance</div>
            </div>
            <div class="text-center p-4 bg-yellow-50 dark:bg-yellow-900/20 rounded-lg">
                <div class="text-2xl font-bold text-yellow-600 dark:text-yellow-400"><?php echo $total_students; ?></div>
                <div class="text-sm text-yellow-800 dark:text-yellow-300 mt-1">Total Students</div>
            </div>
            <div class="text-center p-4 bg-purple-50 dark:bg-purple-900/20 rounded-lg">
                <div class="text-2xl font-bold text-purple-600 dark:text-purple-400"><?php echo $sections_count; ?></div>
                <div class="text-sm text-purple-800 dark:text-purple-300 mt-1">Sections</div>
            </div>
        </div>
        
        <!-- Attendance by Status Chart -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <div class="bg-white dark:bg-gray-800 p-6 rounded-lg border border-gray-200 dark:border-gray-700">
                <h5 class="font-bold text-gray-900 dark:text-white mb-4">Attendance by Status</h5>
                <div class="space-y-3">
                    <?php 
                    $total_status = array_sum($attendance_by_status);
                    $status_colors = [
                        'present' => 'bg-green-500',
                        'absent' => 'bg-red-500',
                        'late' => 'bg-yellow-500',
                        'half_day' => 'bg-blue-500'
                    ];
                    $status_labels = [
                        'present' => 'Present',
                        'absent' => 'Absent',
                        'late' => 'Late',
                        'half_day' => 'Half Day'
                    ];
                    
                    foreach ($attendance_by_status as $status => $count): 
                        if ($total_status > 0) {
                            $percentage = round(($count / $total_status) * 100, 1);
                        } else {
                            $percentage = 0;
                        }
                    ?>
                        <div>
                            <div class="flex justify-between text-sm mb-1">
                                <span class="text-gray-700 dark:text-gray-300">
                                    <span class="inline-block w-3 h-3 <?php echo $status_colors[$status]; ?> rounded-full mr-2"></span>
                                    <?php echo $status_labels[$status]; ?>
                                </span>
                                <span class="font-medium"><?php echo $count; ?> (<?php echo $percentage; ?>%)</span>
                            </div>
                            <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                                <div class="<?php echo $status_colors[$status]; ?> h-2 rounded-full" 
                                     style="width: <?php echo $percentage; ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Monthly Trend -->
            <?php if (!empty($monthly_percentages)): ?>
            <div class="bg-white dark:bg-gray-800 p-6 rounded-lg border border-gray-200 dark:border-gray-700">
                <h5 class="font-bold text-gray-900 dark:text-white mb-4">Monthly Attendance Trend</h5>
                <div class="h-64">
                    <canvas id="monthlyTrendChart"></canvas>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Recent Attendance -->
        <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                <h5 class="font-bold text-gray-900 dark:text-white">Recent Attendance Records</h5>
            </div>
            <div class="overflow-x-auto">
                <?php 
                // Get recent attendance records
                if (!empty($section_ids)): 
                    $recent_query = "SELECT 
                                    a.attendance_date,
                                    s.section_name,
                                    c.class_name,
                                    COUNT(*) as total_students,
                                    SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_count,
                                    ROUND((SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) / COUNT(*)) * 100, 1) as attendance_rate
                                    FROM attendance a
                                    JOIN sections s ON a.section_id = s.id
                                    JOIN classes c ON s.class_id = c.id
                                    WHERE a.section_id IN ($placeholders)";
                    
                    if ($term_id > 0) {
                        $recent_query .= " AND a.term_id = ?";
                    }
                    
                    $recent_query .= " GROUP BY a.attendance_date, a.section_id
                                     ORDER BY a.attendance_date DESC
                                     LIMIT 10";
                    
                    $recent_stmt = $conn->prepare($recent_query);
                    
                    if ($term_id > 0) {
                        $params = array_merge($section_ids, [$term_id]);
                        $recent_stmt->bind_param($types . 'i', ...$params);
                    } else {
                        $recent_stmt->bind_param($types, ...$section_ids);
                    }
                    
                    $recent_stmt->execute();
                    $recent_result = $recent_stmt->get_result();
                    
                    if ($recent_result->num_rows > 0):
                ?>
                    <table class="min-w-full">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th class="py-3 px-6 text-left text-sm font-medium text-gray-700 dark:text-gray-300">Date</th>
                                <th class="py-3 px-6 text-left text-sm font-medium text-gray-700 dark:text-gray-300">Class</th>
                                <th class="py-3 px-6 text-left text-sm font-medium text-gray-700 dark:text-gray-300">Section</th>
                                <th class="py-3 px-6 text-left text-sm font-medium text-gray-700 dark:text-gray-300">Present</th>
                                <th class="py-3 px-6 text-left text-sm font-medium text-gray-700 dark:text-gray-300">Total</th>
                                <th class="py-3 px-6 text-left text-sm font-medium text-gray-700 dark:text-gray-300">Rate</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <?php while ($record = $recent_result->fetch_assoc()): ?>
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                                <td class="py-3 px-6"><?php echo date('M j, Y', strtotime($record['attendance_date'])); ?></td>
                                <td class="py-3 px-6"><?php echo htmlspecialchars($record['class_name']); ?></td>
                                <td class="py-3 px-6"><?php echo htmlspecialchars($record['section_name']); ?></td>
                                <td class="py-3 px-6"><?php echo $record['present_count']; ?></td>
                                <td class="py-3 px-6"><?php echo $record['total_students']; ?></td>
                                <td class="py-3 px-6">
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium 
                                        <?php 
                                        $rate = $record['attendance_rate'];
                                        if ($rate >= 90) echo 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300';
                                        elseif ($rate >= 75) echo 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300';
                                        else echo 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300';
                                        ?>">
                                        <?php echo $record['attendance_rate']; ?>%
                                    </span>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="p-8 text-center">
                        <div class="text-gray-300 dark:text-gray-600 text-4xl mb-3">
                            <i class="fas fa-calendar-times"></i>
                        </div>
                        <p class="text-gray-600 dark:text-gray-300">No attendance records found</p>
                        <p class="text-gray-500 dark:text-gray-400 text-sm mt-1">Mark attendance to see reports</p>
                    </div>
                <?php 
                    endif;
                    $recent_stmt->close();
                else: 
                ?>
                    <div class="p-8 text-center">
                        <div class="text-gray-300 dark:text-gray-600 text-4xl mb-3">
                            <i class="fas fa-filter"></i>
                        </div>
                        <p class="text-gray-600 dark:text-gray-300">Select filters to view reports</p>
                        <p class="text-gray-500 dark:text-gray-400 text-sm mt-1">Choose class, section, and term to see attendance data</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($monthly_percentages)): ?>
<script>
// Initialize monthly trend chart
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('monthlyTrendChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($monthly_labels); ?>,
            datasets: [{
                label: 'Attendance Rate %',
                data: <?php echo json_encode($monthly_percentages); ?>,
                borderColor: '#3b82f6',
                backgroundColor: 'rgba(59, 130, 246, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    max: 100,
                    ticks: {
                        callback: function(value) {
                            return value + '%';
                        }
                    }
                }
            }
        }
    });
});
</script>
<?php endif; ?>

<?php
echo ob_get_clean();
?>