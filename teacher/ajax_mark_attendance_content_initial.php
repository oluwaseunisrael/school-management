<?php
// Initial content for mark attendance tab
ob_start();
?>
<div class="space-y-6">
    <!-- Today's Quick Actions -->
    <div class="dashboard-card">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
            <div>
                <h4 class="text-lg font-bold text-gray-900 dark:text-white">Quick Actions for Today</h4>
                <p class="text-gray-600 dark:text-gray-300"><?php echo date('l, F j, Y'); ?></p>
            </div>
            <div class="flex flex-wrap gap-2">
                <?php if (!empty($teacher_sections)): ?>
                    <button onclick="markAttendance('all', 'all', <?php echo $filter_term !== 'all' ? $filter_term : 'null'; ?>, '<?php echo date('Y-m-d'); ?>')" class="btn-primary">
                        <i class="fas fa-edit mr-2"></i> Mark All Sections
                    </button>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if (!empty($teacher_sections)): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <?php 
            foreach ($teacher_sections as $section): 
                // Filter by class if specified
                if ($filter_class !== 'all' && $section['class_id'] != $filter_class) {
                    continue;
                }
                
                // Filter by section if specified
                if ($filter_section !== 'all' && $section['id'] != $filter_section) {
                    continue;
                }
                
                // Check if attendance already marked today
                $attendance_check_query = "SELECT COUNT(*) as count FROM attendance 
                                          WHERE section_id = ? AND attendance_date = ?";
                if ($filter_term !== 'all') {
                    $attendance_check_query .= " AND term_id = ?";
                }
                
                $attendance_check_stmt = $conn->prepare($attendance_check_query);
                if ($filter_term !== 'all') {
                    $attendance_check_stmt->bind_param("isi", $section['id'], $filter_date, $filter_term);
                } else {
                    $attendance_check_stmt->bind_param("is", $section['id'], $filter_date);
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
                        <button onclick="markAttendance(<?php echo $section['class_id']; ?>, <?php echo $section['id']; ?>, <?php echo $filter_term !== 'all' ? $filter_term : 'null'; ?>, '<?php echo $filter_date; ?>')" 
                                class="btn-primary flex-1 text-sm py-2 mark-attendance-btn"
                                data-class-id="<?php echo $section['class_id']; ?>"
                                data-section-id="<?php echo $section['id']; ?>"
                                data-term-id="<?php echo $filter_term !== 'all' ? $filter_term : 'null'; ?>"
                                data-date="<?php echo $filter_date; ?>">
                            <i class="fas fa-edit mr-1"></i> <?php echo $is_marked ? 'Update' : 'Mark'; ?>
                        </button>
                        <button onclick="viewAttendance(<?php echo $section['class_id']; ?>, <?php echo $section['id']; ?>, <?php echo $filter_term !== 'all' ? $filter_term : 'null'; ?>, '<?php echo $filter_date; ?>')" 
                                class="btn-secondary flex-1 text-sm py-2 view-attendance-btn"
                                data-class-id="<?php echo $section['class_id']; ?>"
                                data-section-id="<?php echo $section['id']; ?>"
                                data-term-id="<?php echo $filter_term !== 'all' ? $filter_term : 'null'; ?>"
                                data-date="<?php echo $filter_date; ?>">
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
</div>
<?php
echo ob_get_clean();
?>