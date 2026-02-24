<?php
function generateMarkingContent($conn, $filtered_sections, $term_id, $date) {
    $today = date('Y-m-d');
    $current_date = $date ?? $today;
    
    ob_start();
    ?>
    <div class="space-y-6">
        <!-- Quick Actions -->
        <div class="dashboard-card">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h4 class="text-lg font-bold text-gray-900 dark:text-white">Quick Actions for <?php echo date('l, F j, Y', strtotime($current_date)); ?></h4>
                    <p class="text-gray-600 dark:text-gray-300">Mark and view attendance for your sections</p>
                </div>
                <?php if (!empty($filtered_sections)): ?>
                    <button onclick="markAttendance('all', 'all', <?php echo $term_id ?: 'null'; ?>, '<?php echo $current_date; ?>')" class="btn-primary">
                        <i class="fas fa-edit mr-2"></i> Mark All Sections
                    </button>
                <?php endif; ?>
            </div>
            
            <?php if (!empty($filtered_sections)): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <?php 
                foreach ($filtered_sections as $section): 
                    // Check if attendance already marked for this date
                    $attendance_check_query = "SELECT COUNT(*) as count FROM attendance 
                                              WHERE section_id = ? AND attendance_date = ?";
                    if ($term_id > 0) {
                        $attendance_check_query .= " AND term_id = ?";
                    }
                    
                    $attendance_check_stmt = $conn->prepare($attendance_check_query);
                    if ($term_id > 0) {
                        $attendance_check_stmt->bind_param("isi", $section['id'], $current_date, $term_id);
                    } else {
                        $attendance_check_stmt->bind_param("is", $section['id'], $current_date);
                    }
                    $attendance_check_stmt->execute();
                    $attendance_check_result = $attendance_check_stmt->get_result();
                    $attendance_check = $attendance_check_result->fetch_assoc();
                    $attendance_check_stmt->close();
                    
                    $is_marked = $attendance_check['count'] > 0;
                ?>
                    <div class="bg-gray-50 dark:bg-gray-800 p-4 rounded-lg">
                        <div class="flex items-start justify-between mb-3">
                            <div>
                                <h5 class="font-medium text-gray-900 dark:text-white"><?php echo htmlspecialchars($section['class_name']); ?></h5>
                                <p class="text-sm text-gray-600 dark:text-gray-400">Section: <?php echo htmlspecialchars($section['section_name']); ?></p>
                            </div>
                            <span class="px-2 py-1 text-xs rounded-full <?php echo $is_marked ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300' : 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300'; ?>">
                                <?php echo $is_marked ? 'Marked' : 'Pending'; ?>
                            </span>
                        </div>
                        <div class="flex gap-2">
                            <button onclick="markAttendance(<?php echo $section['class_id']; ?>, <?php echo $section['id']; ?>, <?php echo $term_id; ?>, '<?php echo $current_date; ?>')" 
                                    class="btn-primary flex-1 text-sm py-2 mark-attendance-btn"
                                    data-class-id="<?php echo $section['class_id']; ?>"
                                    data-section-id="<?php echo $section['id']; ?>"
                                    data-term-id="<?php echo $term_id; ?>"
                                    data-date="<?php echo $current_date; ?>">
                                <i class="fas fa-edit mr-1"></i> <?php echo $is_marked ? 'Update' : 'Mark'; ?>
                            </button>
                            <button onclick="viewAttendance(<?php echo $section['class_id']; ?>, <?php echo $section['id']; ?>, <?php echo $term_id; ?>, '<?php echo $current_date; ?>')" 
                                    class="btn-secondary flex-1 text-sm py-2 view-attendance-btn"
                                    data-class-id="<?php echo $section['class_id']; ?>"
                                    data-section-id="<?php echo $section['id']; ?>"
                                    data-term-id="<?php echo $term_id; ?>"
                                    data-date="<?php echo $current_date; ?>">
                                <i class="fas fa-eye mr-1"></i> View
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="text-center py-8">
                <div class="text-gray-300 dark:text-gray-600 text-4xl mb-3">
                    <i class="fas fa-users-slash"></i>
                </div>
                <p class="text-gray-600 dark:text-gray-300">No sections found with the current filters</p>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Recent Attendance -->
        <div class="dashboard-card">
            <h4 class="text-lg font-bold text-gray-900 dark:text-white mb-6">Recent Attendance Records</h4>
            
            <?php
            // Get recent attendance records
            $recent_query = "SELECT a.attendance_date, a.class_id, a.section_id, c.class_name, s.section_name,
                            COUNT(CASE WHEN a.status = 'present' THEN 1 END) as present_count,
                            COUNT(CASE WHEN a.status = 'absent' THEN 1 END) as absent_count,
                            COUNT(CASE WHEN a.status = 'late' THEN 1 END) as late_count,
                            COUNT(CASE WHEN a.status = 'half_day' THEN 1 END) as half_day_count
                            FROM attendance a
                            JOIN sections s ON a.section_id = s.id
                            JOIN classes c ON a.class_id = c.id
                            WHERE a.section_id IN (" . implode(',', array_column($filtered_sections, 'id')) . ")";
            
            if ($term_id > 0) {
                $recent_query .= " AND a.term_id = ?";
            }
            
            $recent_query .= " GROUP BY a.attendance_date, a.section_id
                             ORDER BY a.attendance_date DESC
                             LIMIT 10";
            
            $recent_stmt = $conn->prepare($recent_query);
            if ($term_id > 0) {
                $recent_stmt->bind_param("i", $term_id);
            }
            $recent_stmt->execute();
            $recent_result = $recent_stmt->get_result();
            
            if ($recent_result->num_rows > 0):
            ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead class="bg-gray-100 dark:bg-gray-700">
                            <tr>
                                <th class="py-3 px-4 text-left text-sm font-medium text-gray-700 dark:text-gray-300">Date</th>
                                <th class="py-3 px-4 text-left text-sm font-medium text-gray-700 dark:text-gray-300">Class & Section</th>
                                <th class="py-3 px-4 text-left text-sm font-medium text-gray-700 dark:text-gray-300">Status</th>
                                <th class="py-3 px-4 text-left text-sm font-medium text-gray-700 dark:text-gray-300">Present/Absent</th>
                                <th class="py-3 px-4 text-left text-sm font-medium text-gray-700 dark:text-gray-300">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <?php while ($record = $recent_result->fetch_assoc()): 
                                $total = $record['present_count'] + $record['absent_count'] + $record['late_count'] + $record['half_day_count'];
                                $attendance_rate = $total > 0 ? round(($record['present_count'] / $total) * 100) : 0;
                            ?>
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                                    <td class="py-3 px-4">
                                        <?php echo date('M j, Y', strtotime($record['attendance_date'])); ?><br>
                                        <span class="text-xs text-gray-500"><?php echo date('D', strtotime($record['attendance_date'])); ?></span>
                                    </td>
                                    <td class="py-3 px-4">
                                        <?php echo htmlspecialchars($record['class_name']); ?><br>
                                        <span class="text-sm text-gray-600 dark:text-gray-400">
                                            <?php echo htmlspecialchars($record['section_name']); ?>
                                        </span>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium 
                                            <?php echo $attendance_rate >= 75 ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300' : 
                                                   ($attendance_rate >= 50 ? 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300' : 
                                                   'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300'); ?>">
                                            <?php echo $attendance_rate; ?>%
                                        </span>
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="text-sm">
                                            <span class="text-green-600 dark:text-green-400">✓ <?php echo $record['present_count']; ?></span>
                                            <span class="mx-2">/</span>
                                            <span class="text-red-600 dark:text-red-400">✗ <?php echo $record['absent_count']; ?></span>
                                            <?php if ($record['late_count'] > 0): ?>
                                                <span class="ml-2 text-yellow-600 dark:text-yellow-400">⏰ <?php echo $record['late_count']; ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="flex gap-2">
                                            <button onclick="markAttendance(<?php echo $record['class_id']; ?>, <?php echo $record['section_id']; ?>, <?php echo $term_id; ?>, '<?php echo $record['attendance_date']; ?>')" 
                                                    class="text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button onclick="viewAttendance(<?php echo $record['class_id']; ?>, <?php echo $record['section_id']; ?>, <?php echo $term_id; ?>, '<?php echo $record['attendance_date']; ?>')" 
                                                    class="text-gray-600 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-300">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-8">
                    <div class="text-gray-300 dark:text-gray-600 text-4xl mb-3">
                        <i class="fas fa-calendar-times"></i>
                    </div>
                    <p class="text-gray-600 dark:text-gray-300">No attendance records found</p>
                </div>
            <?php endif; 
            $recent_stmt->close();
            ?>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

function generateCalendarContent($conn, $filtered_sections, $term_id, $month) {
    $first_day = date('N', strtotime($month . '-01'));
    $days_in_month = date('t', strtotime($month . '-01'));
    $month_name = date('F Y', strtotime($month . '-01'));
    $today = date('Y-m-d');
    
    ob_start();
    ?>
    <!-- Calendar content HTML here (same as before) -->
    <?php
    return ob_get_clean();
}

function generateReportsContent($conn, $filtered_sections, $term_id) {
    ob_start();
    ?>
    <!-- Reports content HTML here -->
    <?php
    return ob_get_clean();
}
?>