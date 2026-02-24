<?php
ob_start();
include 'include/header.php';
include '../config/conn.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Check if notice ID is provided
if (!isset($_GET['id'])) {
    header('Location: view_student_notice.php');
    exit();
}

$notice_id = intval($_GET['id']);
$student_id = $_SESSION['user_id'];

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
    header('Location: ../portal_logins.php');
    exit();
}

// Fetch notice details
$notice_query = "SELECT n.*, u.full_name as author 
                 FROM notices n 
                 LEFT JOIN users u ON n.created_by = u.id 
                 WHERE n.id = $notice_id";
$notice_result = mysqli_query($conn, $notice_query);

if (!$notice_result || mysqli_num_rows($notice_result) == 0) {
    header('Location: view_student_notice.php');
    exit();
}

$notice = mysqli_fetch_assoc($notice_result);

// Check if user has access to this notice
$has_access = false;
if ($notice['audience_type'] === 'all') {
    $has_access = true;
} elseif ($notice['audience_type'] === 'class' && $notice['target_id'] == $student_class) {
    $has_access = true;
} elseif ($notice['audience_type'] === 'section' && $notice['target_id'] == $student_section) {
    $has_access = true;
} elseif ($notice['audience_type'] === 'student' && $notice['target_id'] == $student_id) {
    $has_access = true;
}

if (!$has_access) {
    header('Location: view_student_notice.php');
    exit();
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

// Priority badge color
$priority_class = '';
switch ($notice['priority']) {
    case 'high':
        $priority_class = 'bg-yellow-100 text-yellow-800';
        break;
    case 'urgent':
        $priority_class = 'bg-red-100 text-red-800';
        break;
    default:
        $priority_class = 'bg-blue-100 text-blue-800';
}

// Mark as viewed if view tracking is enabled
$table_check = mysqli_query($conn, "SHOW TABLES LIKE 'notice_views'");
if (mysqli_num_rows($table_check) > 0) {
    $view_check_query = "SELECT id FROM notice_views WHERE notice_id = $notice_id AND student_id = $student_id";
    $view_check_result = mysqli_query($conn, $view_check_query);
    
    if (mysqli_num_rows($view_check_result) === 0) {
        $view_query = "INSERT INTO notice_views (notice_id, student_id, viewed_at) 
                       VALUES ($notice_id, $student_id, NOW())";
        mysqli_query($conn, $view_query);
    }
}
?>

<style>
    .notice-container {
        background: white;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        padding: 2rem;
        margin-bottom: 2rem;
    }
    
    .notice-header {
        background: #f8fafc;
        border-radius: 8px;
        padding: 1.5rem;
        margin-bottom: 1.5rem;
    }
    
    .notice-content {
        line-height: 1.7;
        color: #374151;
        font-size: 1.05rem;
    }
    
    .notice-content p {
        margin-bottom: 1.25rem;
    }
    
    .notice-meta {
        background: #f9fafb;
        border-radius: 8px;
        padding: 1.25rem;
        margin-top: 1.5rem;
    }
    
    .back-link {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        color: #3b82f6;
        text-decoration: none;
        font-weight: 500;
        margin-bottom: 1rem;
        transition: color 0.2s ease;
    }
    
    .back-link:hover {
        color: #1d4ed8;
    }
    
    .priority-badge {
        display: inline-block;
        padding: 0.375rem 0.75rem;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.025em;
    }
    
    .audience-badge {
        display: inline-block;
        padding: 0.375rem 0.75rem;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 500;
        background: #e0f2fe;
        color: #0369a1;
    }
    
    .meta-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
    }
    
    .meta-item {
        display: flex;
        flex-direction: column;
    }
    
    .meta-label {
        font-size: 0.875rem;
        color: #6b7280;
        font-weight: 500;
        margin-bottom: 0.25rem;
    }
    
    .meta-value {
        font-size: 0.95rem;
        color: #1f2937;
        font-weight: 500;
    }
</style>
<main class="main p-6">

<div class="container mx-auto px-4 py-6">
    <!-- Navigation and Header -->
    <div class="mb-6">
        <a href="view_student_notice.php" class="back-link">
            <i class="fas fa-arrow-left"></i>
            <span>Back to Notices</span>
        </a>
        
        <div class="flex justify-between items-center">
            <div>
                <h1 class="text-2xl md:text-3xl font-bold text-gray-800">Notice Details</h1>
                <p class="text-gray-600 mt-1">Viewing notice information</p>
            </div>
            
            <div class="flex items-center gap-2">
                <span class="audience-badge">
                    <i class="fas fa-users mr-1"></i>
                    <?php echo $student_data['class_name'] . ' - ' . $student_data['section_name']; ?>
                </span>
            </div>
        </div>
    </div>

    <!-- Notice Details Card -->
    <div class="notice-container">
        <div class="notice-header">
            <div class="flex flex-col md:flex-row md:items-start justify-between gap-4">
                <div class="flex-1">
                    <h2 class="text-xl md:text-2xl font-bold text-gray-800 mb-2"><?php echo htmlspecialchars($notice['title']); ?></h2>
                    <p class="text-sm text-gray-600">
                        <i class="fas fa-bullseye mr-1"></i>
                        <?php echo htmlspecialchars($audience_text); ?>
                    </p>
                </div>
                
                <div class="flex items-center gap-2">
                    <span class="priority-badge <?php echo $priority_class; ?>">
                        <?php echo ucfirst($notice['priority']); ?>
                    </span>
                </div>
            </div>
        </div>
        
        <!-- Notice Content -->
        <div class="notice-content mb-6">
            <?php echo nl2br(htmlspecialchars($notice['content'])); ?>
        </div>
        
        <!-- Notice Metadata -->
        <div class="notice-meta">
            <div class="meta-grid">
                <div class="meta-item">
                    <span class="meta-label">
                        <i class="fas fa-user-edit mr-1"></i>
                        Posted By
                    </span>
                    <span class="meta-value"><?php echo htmlspecialchars($notice['author']); ?></span>
                </div>
                
                <div class="meta-item">
                    <span class="meta-label">
                        <i class="fas fa-calendar-alt mr-1"></i>
                        Posted On
                    </span>
                    <span class="meta-value"><?php echo date('F j, Y \a\t g:i A', strtotime($notice['created_at'])); ?></span>
                </div>
                
                <div class="meta-item">
                    <span class="meta-label">
                        <i class="fas fa-clock mr-1"></i>
                        Expiry Date
                    </span>
                    <span class="meta-value">
                        <?php if ($notice['expiry_date']): ?>
                            <?php echo date('M j, Y', strtotime($notice['expiry_date'])); ?>
                        <?php else: ?>
                            <span class="text-green-600">No expiry</span>
                        <?php endif; ?>
                    </span>
                </div>
                
                <div class="meta-item">
                    <span class="meta-label">
                        <i class="fas fa-bullhorn mr-1"></i>
                        Audience Type
                    </span>
                    <span class="meta-value"><?php echo ucfirst($notice['audience_type']); ?></span>
                </div>
            </div>
        </div>
        
        <!-- Additional Actions -->
        <div class="mt-6 pt-6 border-t border-gray-200">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="text-sm text-gray-500">
                    <i class="fas fa-info-circle mr-1"></i>
                    Last updated: <?php echo date('M j, Y g:i A', strtotime($notice['updated_at'])); ?>
                </div>
                
                <div class="flex items-center gap-3">
                    <a href="view_student_notice.php" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors duration-200 inline-flex items-center gap-2">
                        <i class="fas fa-list"></i>
                        View All Notices
                    </a>
                    
                    <button onclick="window.print()" class="px-4 py-2 bg-blue-50 text-blue-600 rounded-lg hover:bg-blue-100 transition-colors duration-200 inline-flex items-center gap-2">
                        <i class="fas fa-print"></i>
                        Print Notice
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
</main>
<?php
include 'include/footer.php';
ob_end_flush();
?>