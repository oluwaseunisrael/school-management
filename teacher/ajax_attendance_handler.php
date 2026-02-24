<?php
include '../config/conn.php';
session_start();

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'teacher') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$teacher_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

if ($action === 'get_attendance') {
    $term = $_POST['term'] ?? 'all';
    $class = $_POST['class'] ?? 'all';
    $section = $_POST['section'] ?? 'all';
    $date = $_POST['date'] ?? date('Y-m-d');
    $month = $_POST['month'] ?? date('Y-m');
    $tab = $_POST['tab'] ?? 'marking';
    
    // Get teacher's assigned sections
    $teacher_sections = [];
    $section_query = "SELECT s.id, s.section_name, c.class_name, c.id as class_id
                     FROM sections s 
                     JOIN classes c ON s.class_id = c.id 
                     WHERE s.section_teacher_id = ? AND s.status = 'active'";
    $section_stmt = $conn->prepare($section_query);
    $section_stmt->bind_param("i", $teacher_id);
    $section_stmt->execute();
    $section_result = $section_stmt->get_result();
    
    while ($section = $section_result->fetch_assoc()) {
        $teacher_sections[] = $section;
    }
    $section_stmt->close();
    
    if (empty($teacher_sections)) {
        echo json_encode([
            'success' => true,
            'html' => '<div class="dashboard-card p-8 text-center">
                <div class="text-blue-400 text-4xl mb-3">
                    <i class="fas fa-user-clock"></i>
                </div>
                <p class="text-blue-600 dark:text-blue-400 font-medium">No sections assigned yet</p>
                <p class="text-blue-500 dark:text-blue-300 text-sm mt-1">Contact administrator for section assignments</p>
            </div>'
        ]);
        exit();
    }
    
    // Filter sections based on selection
    $filtered_sections = $teacher_sections;
    if ($section !== 'all') {
        $filtered_sections = array_filter($teacher_sections, function($s) use ($section) {
            return $s['id'] == $section;
        });
    } elseif ($class !== 'all') {
        $filtered_sections = array_filter($teacher_sections, function($s) use ($class) {
            return $s['class_id'] == $class;
        });
    }
    
    // Get term ID
    $term_id = $term;
    if ($term === 'all') {
        $term_id = 0;
    } elseif ($term === 'current') {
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
    
    // Generate content based on tab - IMPORTANT: Pass variables to included files
    if ($tab === 'marking') {
        ob_start();
        // Pass variables to the included file
        $filter_term = $term_id;
        $filter_class = $class;
        $filter_section = $section;
        $filter_date = $date;
        include 'ajax_mark_attendance_content_initial.php';
        $html = ob_get_clean();
    } elseif ($tab === 'calendar') {
        ob_start();
        // Pass variables to the included file
        $filter_month = $month;
        $filter_term = $term_id;
        $filter_class = $class;
        $filter_section = $section;
        include 'ajax_calendar_content_initial.php';
        $html = ob_get_clean();
    } elseif ($tab === 'reports') {
        ob_start();
        // Pass ALL required variables to the reports file
        $filter_term = $term_id;
        $filter_class = $class;
        $filter_section = $section;
        $filter_date = $date;
        $filter_month = $month;
        // This is the critical variable that was missing
        include 'ajax_reports_content_initial.php';
        $html = ob_get_clean();
    } else {
        $html = '<div class="dashboard-card p-8 text-center">
                    <div class="text-gray-300 dark:text-gray-600 text-6xl mb-4">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <h3 class="text-lg font-medium text-gray-600 dark:text-gray-300 mb-2">Invalid tab selected</h3>
                    <p class="text-gray-500 dark:text-gray-400">Please select a valid tab</p>
                </div>';
    }
    
    echo json_encode(['success' => true, 'html' => $html]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
?>