<?php
ob_start();
include 'include/header.php';
include '../config/conn.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get student information
$student_id = $_SESSION['user_id'];
$student_class = '';
$student_section = '';

// Fetch student details
$student_query = "SELECT s.*, c.class_name, sec.section_name 
                  FROM students s 
                  LEFT JOIN classes c ON s.class = c.id 
                  LEFT JOIN sections sec ON s.section = sec.id 
                  WHERE s.id = $student_id";
$student_result = mysqli_query($conn, $student_query);

if ($student_result && mysqli_num_rows($student_result) > 0) {
    $student_data = mysqli_fetch_assoc($student_result);
    $student_class = $student_data['class'];
    $student_section = $student_data['section'];
    $student_name = $student_data['full_name'];
} else {
    // If not a student, redirect
    header('Location: ../portal_logins.php');
    exit();
}

// Check if notice_views table exists, if not create it
$table_check = mysqli_query($conn, "SHOW TABLES LIKE 'notice_views'");
if (mysqli_num_rows($table_check) == 0) {
    // Create the notice_views table
    $create_table = "CREATE TABLE notice_views (
        id INT(11) PRIMARY KEY AUTO_INCREMENT,
        notice_id INT(11) NOT NULL,
        student_id INT(11) NOT NULL,
        viewed_at DATETIME NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (notice_id) REFERENCES notices(id) ON DELETE CASCADE,
        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
        UNIQUE KEY unique_notice_view (notice_id, student_id)
    )";
    
    if (!mysqli_query($conn, $create_table)) {
        // If table creation fails, disable view tracking
        $view_tracking_enabled = false;
    } else {
        $view_tracking_enabled = true;
    }
} else {
    $view_tracking_enabled = true;
}

// Fetch notices relevant to this student
$current_date = date('Y-m-d');
$notices_query = "SELECT n.*, u.full_name as created_by_name 
                  FROM notices n 
                  LEFT JOIN users u ON n.created_by = u.id 
                  WHERE (n.audience_type = 'all' 
                         OR (n.audience_type = 'class' AND n.target_id = $student_class) 
                         OR (n.audience_type = 'section' AND n.target_id = $student_section) 
                         OR (n.audience_type = 'student' AND n.target_id = $student_id))
                  AND (n.expiry_date IS NULL OR n.expiry_date >= '$current_date')
                  ORDER BY 
                    CASE n.priority 
                        WHEN 'urgent' THEN 1 
                        WHEN 'high' THEN 2 
                        ELSE 3 
                    END, 
                    n.created_at DESC";
$notices_result = mysqli_query($conn, $notices_query);

// Handle notice view tracking if enabled
if ($view_tracking_enabled && isset($_GET['view_notice'])) {
    $notice_id = intval($_GET['view_notice']);
    
    // Check if already viewed
    $view_check_query = "SELECT id FROM notice_views WHERE notice_id = $notice_id AND student_id = $student_id";
    $view_check_result = mysqli_query($conn, $view_check_query);
    
    if (mysqli_num_rows($view_check_result) === 0) {
        // Mark as viewed
        $view_query = "INSERT INTO notice_views (notice_id, student_id, viewed_at) 
                       VALUES ($notice_id, $student_id, NOW())";
        mysqli_query($conn, $view_query);
    }
}
?>

<style>
    .notice-board-container {
        background: white;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        padding: 2rem;
        margin-bottom: 2rem;
    }
    
    .filter-section {
        background: #f8fafc;
        border-radius: 8px;
        padding: 1.5rem;
        margin-bottom: 1.5rem;
    }
    
    .filter-btn {
        padding: 0.5rem 1rem;
        border-radius: 8px;
        font-size: 0.875rem;
        font-weight: 500;
        border: none;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    
    .filter-btn.active {
        background: #3b82f6;
        color: white;
        box-shadow: 0 2px 4px rgba(59, 130, 246, 0.3);
    }
    
    .filter-btn:not(.active) {
        background: white;
        color: #4b5563;
        border: 1px solid #d1d5db;
    }
    
    .filter-btn:not(.active):hover {
        background: #f9fafb;
        border-color: #9ca3af;
    }
    
    .notice-card {
        background: white;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        padding: 1.5rem;
        margin-bottom: 1rem;
        transition: all 0.3s ease;
    }
    
    .notice-card:hover {
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        transform: translateY(-2px);
    }
    
    .notice-card.unread {
        border-left: 4px solid #3b82f6;
        background: linear-gradient(90deg, #eff6ff 0%, white 100%);
    }
    
    .priority-badge {
        display: inline-block;
        padding: 0.25rem 0.75rem;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.025em;
    }
    
    .priority-urgent { background: #fee2e2; color: #991b1b; }
    .priority-high { background: #fef3c7; color: #92400e; }
    .priority-normal { background: #dbeafe; color: #1e40af; }
    
    .new-badge {
        background: #dc2626;
        color: white;
        padding: 0.125rem 0.5rem;
        border-radius: 12px;
        font-size: 0.7rem;
        font-weight: 600;
        margin-left: 0.5rem;
    }
    
    .audience-label {
        display: inline-block;
        padding: 0.25rem 0.5rem;
        background: #f0f9ff;
        color: #0369a1;
        border-radius: 6px;
        font-size: 0.75rem;
        font-weight: 500;
    }
    
    .read-more-link {
        color: #3b82f6;
        text-decoration: none;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        transition: color 0.2s ease;
    }
    
    .read-more-link:hover {
        color: #1d4ed8;
        text-decoration: underline;
    }
    
    .empty-state {
        text-align: center;
        padding: 3rem 1rem;
        color: #6b7280;
    }
    
    .empty-state-icon {
        font-size: 3rem;
        color: #d1d5db;
        margin-bottom: 1rem;
    }
    
    .student-badge {
        background: #e0f2fe;
        color: #0369a1;
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-size: 0.875rem;
        font-weight: 500;
    }
</style>
<main class="main p-6">
<div class="container mx-auto px-4 py-6">
    <!-- Page Header -->
    <div class="mb-6">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl md:text-3xl font-bold text-gray-800">Notice Board</h1>
                <p class="text-gray-600 mt-1">Welcome, <?php echo htmlspecialchars($student_name); ?></p>
            </div>
            
            <div class="flex items-center gap-3">
                <span class="student-badge">
                    <i class="fas fa-graduation-cap mr-1"></i>
                    <?php echo htmlspecialchars($student_data['class_name'] . ' - ' . $student_data['section_name']); ?>
                </span>
                
                <div class="text-right hidden md:block">
                    <p class="text-sm text-gray-600"><?php echo date('l, F j, Y'); ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="filter-section">
        <h3 class="text-lg font-semibold text-gray-800 mb-3">Filter Notices</h3>
        <div class="flex flex-wrap gap-2">
            <button onclick="filterNotices('all')" class="filter-btn active" data-filter="all">
                <i class="fas fa-layer-group mr-1"></i>
                All Notices
            </button>
            <button onclick="filterNotices('unread')" class="filter-btn" data-filter="unread">
                <i class="fas fa-envelope mr-1"></i>
                Unread Only
            </button>
            <button onclick="filterNotices('urgent')" class="filter-btn" data-filter="urgent">
                <i class="fas fa-exclamation-circle mr-1"></i>
                Urgent Priority
            </button>
            <button onclick="filterNotices('high')" class="filter-btn" data-filter="high">
                <i class="fas fa-exclamation-triangle mr-1"></i>
                High Priority
            </button>
        </div>
    </div>

    <!-- Notices List -->
    <div class="notice-board-container">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-xl font-semibold text-gray-800">Your Notices</h2>
            <div class="text-sm text-gray-500">
                <i class="fas fa-sync-alt mr-1"></i>
                Auto-refreshes every 5 minutes
            </div>
        </div>
        
        <?php if (mysqli_num_rows($notices_result) > 0): ?>
            <div class="space-y-4" id="noticesList">
                <?php while ($notice = mysqli_fetch_assoc($notices_result)): 
                    // Check if notice has been viewed if tracking is enabled
                    $is_viewed = false;
                    if ($view_tracking_enabled) {
                        $view_query = "SELECT viewed_at FROM notice_views WHERE notice_id = {$notice['id']} AND student_id = $student_id";
                        $view_result = mysqli_query($conn, $view_query);
                        $is_viewed = mysqli_num_rows($view_result) > 0;
                    }
                    
                    // Determine audience text
                    $audience_text = '';
                    if ($notice['audience_type'] === 'all') {
                        $audience_text = 'All Students';
                    } elseif ($notice['audience_type'] === 'class') {
                        $class_query = "SELECT class_name FROM classes WHERE id = " . $notice['target_id'];
                        $class_result = mysqli_query($conn, $class_query);
                        if ($class_result && mysqli_num_rows($class_result) > 0) {
                            $class_name = mysqli_fetch_assoc($class_result)['class_name'];
                            $audience_text = 'Class: ' . $class_name;
                        }
                    } elseif ($notice['audience_type'] === 'section') {
                        $section_query = "SELECT s.section_name, c.class_name 
                                          FROM sections s 
                                          LEFT JOIN classes c ON s.class_id = c.id 
                                          WHERE s.id = " . $notice['target_id'];
                        $section_result = mysqli_query($conn, $section_query);
                        if ($section_result && mysqli_num_rows($section_result) > 0) {
                            $section = mysqli_fetch_assoc($section_result);
                            $audience_text = 'Section: ' . $section['class_name'] . ' - ' . $section['section_name'];
                        }
                    } elseif ($notice['audience_type'] === 'student') {
                        $student_query = "SELECT full_name FROM students WHERE id = " . $notice['target_id'];
                        $student_result = mysqli_query($conn, $student_query);
                        if ($student_result && mysqli_num_rows($student_result) > 0) {
                            $target_student = mysqli_fetch_assoc($student_result);
                            $audience_text = 'Student: ' . $target_student['full_name'];
                        }
                    }
                    
                    // Determine priority class
                    $priority_class = '';
                    switch ($notice['priority']) {
                        case 'high':
                            $priority_class = 'priority-high';
                            break;
                        case 'urgent':
                            $priority_class = 'priority-urgent';
                            break;
                        default:
                            $priority_class = 'priority-normal';
                    }
                ?>
                    <div class="notice-card <?php echo !$is_viewed ? 'unread' : ''; ?>" 
                         data-priority="<?php echo $notice['priority']; ?>" 
                         data-viewed="<?php echo $is_viewed ? 'true' : 'false'; ?>">
                        <div class="flex flex-col md:flex-row md:items-start justify-between gap-3 mb-3">
                            <div class="flex-1">
                                <div class="flex items-center gap-2 mb-2">
                                    <h3 class="text-lg font-semibold text-gray-800">
                                        <?php echo htmlspecialchars($notice['title']); ?>
                                    </h3>
                                    
                                    <?php if (!$is_viewed && $view_tracking_enabled): ?>
                                        <span class="new-badge">NEW</span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="flex flex-wrap items-center gap-2 mb-2">
                                    <span class="audience-label">
                                        <i class="fas fa-bullseye mr-1"></i>
                                        <?php echo htmlspecialchars($audience_text); ?>
                                    </span>
                                    
                                    <span class="priority-badge <?php echo $priority_class; ?>">
                                        <?php echo ucfirst($notice['priority']); ?> Priority
                                    </span>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Notice Preview -->
                        <div class="text-gray-700 mb-4 bg-gray-50 p-3 rounded-lg">
                            <?php 
                            $content = $notice['content'];
                            if (strlen($content) > 200) {
                                echo nl2br(htmlspecialchars(substr($content, 0, 200) . '...'));
                            } else {
                                echo nl2br(htmlspecialchars($content));
                            }
                            ?>
                        </div>
                        
                        <!-- Footer Information -->
                        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pt-3 border-t border-gray-200">
                            <div class="text-sm text-gray-600">
                                <span class="font-medium">Posted by:</span> 
                                <?php echo htmlspecialchars($notice['created_by_name']); ?>
                                
                                <span class="mx-2 text-gray-400">•</span>
                                
                                <span class="font-medium">Date:</span>
                                <?php echo date('M j, Y', strtotime($notice['created_at'])); ?>
                                
                                <?php if ($notice['expiry_date']): ?>
                                    <span class="mx-2 text-gray-400">•</span>
                                    
                                    <span class="font-medium">Expires:</span>
                                    <?php 
                                    $expiry_date = strtotime($notice['expiry_date']);
                                    $today = time();
                                    $days_diff = floor(($expiry_date - $today) / (60 * 60 * 24));
                                    
                                    if ($days_diff < 0) {
                                        echo '<span class="text-red-600">Expired</span>';
                                    } elseif ($days_diff <= 3) {
                                        echo '<span class="text-yellow-600">' . date('M j, Y', $expiry_date) . ' (Soon)</span>';
                                    } else {
                                        echo date('M j, Y', $expiry_date);
                                    }
                                    ?>
                                <?php endif; ?>
                            </div>
                            
                            <a href="view_notice.php?id=<?php echo $notice['id']; ?>" 
                               class="read-more-link">
                                <span>View Full Notice</span>
                                <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">
                    <i class="fas fa-bell-slash"></i>
                </div>
                <h3 class="text-lg font-medium text-gray-800 mb-2">No Notices Available</h3>
                <p class="text-gray-600 mb-4">There are no notices for you at the moment.</p>
                <div class="text-sm text-gray-500">
                    <p>Notices will appear here when they are posted by your teachers or administrators.</p>
                    <p class="mt-2">Check back later for updates!</p>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Statistics -->
        <?php if (mysqli_num_rows($notices_result) > 0): ?>
        <div class="mt-8 pt-6 border-t border-gray-200">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="text-center p-4 bg-blue-50 rounded-lg">
                    <div class="text-2xl font-bold text-blue-600">
                        <?php echo mysqli_num_rows($notices_result); ?>
                    </div>
                    <div class="text-sm text-blue-800 font-medium">Total Notices</div>
                </div>
                
                <?php if ($view_tracking_enabled): 
                    // Count unread notices
                    $unread_query = "SELECT COUNT(DISTINCT n.id) as unread_count
                                     FROM notices n
                                     LEFT JOIN notice_views nv ON n.id = nv.notice_id AND nv.student_id = $student_id
                                     WHERE (n.audience_type = 'all' 
                                            OR (n.audience_type = 'class' AND n.target_id = $student_class) 
                                            OR (n.audience_type = 'section' AND n.target_id = $student_section) 
                                            OR (n.audience_type = 'student' AND n.target_id = $student_id))
                                     AND (n.expiry_date IS NULL OR n.expiry_date >= '$current_date')
                                     AND nv.id IS NULL";
                    $unread_result = mysqli_query($conn, $unread_query);
                    $unread_count = mysqli_fetch_assoc($unread_result)['unread_count'];
                ?>
                <div class="text-center p-4 bg-red-50 rounded-lg">
                    <div class="text-2xl font-bold text-red-600">
                        <?php echo $unread_count; ?>
                    </div>
                    <div class="text-sm text-red-800 font-medium">Unread Notices</div>
                </div>
                <?php endif; ?>
                
                <div class="text-center p-4 bg-green-50 rounded-lg">
                    <div class="text-2xl font-bold text-green-600">
                        <?php echo date('M j, Y'); ?>
                    </div>
                    <div class="text-sm text-green-800 font-medium">Current Date</div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
</main>
<script>
// Filter notices based on selection
function filterNotices(filterType) {
    const noticeCards = document.querySelectorAll('.notice-card');
    const filterButtons = document.querySelectorAll('.filter-btn');
    
    // Update active button
    filterButtons.forEach(btn => {
        btn.classList.remove('active');
        if (btn.getAttribute('data-filter') === filterType) {
            btn.classList.add('active');
        }
    });
    
    noticeCards.forEach(card => {
        let showCard = true;
        
        switch(filterType) {
            case 'unread':
                showCard = card.getAttribute('data-viewed') === 'false';
                break;
            case 'urgent':
                showCard = card.getAttribute('data-priority') === 'urgent';
                break;
            case 'high':
                showCard = card.getAttribute('data-priority') === 'high';
                break;
            // 'all' shows everything
        }
        
        card.style.display = showCard ? 'block' : 'none';
        
        // Add animation
        if (showCard) {
            card.style.animation = 'fadeIn 0.3s ease';
        }
    });
}

// Auto-refresh notices every 5 minutes
setInterval(() => {
    // Show refresh indicator
    const refreshIndicator = document.createElement('div');
    refreshIndicator.innerHTML = `
        <div class="fixed top-4 right-4 bg-blue-600 text-white px-4 py-2 rounded-lg shadow-lg z-50 animate-pulse">
            <i class="fas fa-sync-alt mr-2"></i>
            Refreshing notices...
        </div>
    `;
    document.body.appendChild(refreshIndicator);
    
    // Reload page after a short delay
    setTimeout(() => {
        window.location.reload();
    }, 1000);
}, 300000); // 5 minutes

// Add CSS animation
const style = document.createElement('style');
style.textContent = `
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
`;
document.head.appendChild(style);
</script>

<?php
include 'include/footer.php';
ob_end_flush();
?>