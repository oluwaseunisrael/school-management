<?php
session_start();
include '../config/conn.php';

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'teacher') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

$teacher_id = $_SESSION['user_id'];

// Handle different actions
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'get_leave_types') {
    getLeaveTypes();
} elseif ($action === 'get_recent_applications') {
    getRecentApplications();
} elseif ($action === 'get_quick_stats') {
    getQuickStats();
} elseif ($action === 'get_mini_calendar') {
    getMiniCalendar();
} elseif ($action === 'apply_leave') {
    applyLeave();
} elseif ($action === 'delete_leave') {
    deleteLeave();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}

function getLeaveTypes() {
    global $conn;
    
    $leave_types_query = "SELECT * FROM leave_types WHERE status = 'active'";
    $leave_types_result = mysqli_query($conn, $leave_types_query);
    $leave_types = [];
    while ($type = mysqli_fetch_assoc($leave_types_result)) {
        $leave_types[] = $type;
    }
    
    echo json_encode([
        'success' => true,
        'leave_types' => $leave_types
    ]);
}

function getRecentApplications() {
    global $conn, $teacher_id;
    
    $leave_history_query = "SELECT la.*, lt.type_name, lt.type_code
                           FROM leave_applications la
                           JOIN leave_types lt ON la.leave_type_id = lt.id
                           WHERE la.teacher_id = $teacher_id
                           ORDER BY la.applied_at DESC
                           LIMIT 10";
    $leave_history_result = mysqli_query($conn, $leave_history_query);
    $leave_history = [];
    while ($leave = mysqli_fetch_assoc($leave_history_result)) {
        $leave_history[] = $leave;
    }
    
    $html = '';
    
    if (!empty($leave_history)) {
        $html .= '<div class="space-y-3">';
        foreach ($leave_history as $leave) {
            $delete_btn = '';
            if ($leave['status'] === 'pending') {
                $delete_btn = '
                    <div class="mt-2 flex justify-end">
                        <button class="delete-btn text-red-600 hover:text-red-800 text-sm" 
                                data-leave-id="' . $leave['id'] . '">
                            <i class="fas fa-trash mr-1"></i> Delete
                        </button>
                    </div>';
            }
            
            $html .= '
                <div class="p-3 border border-gray-200 rounded-lg">
                    <div class="flex justify-between items-center mb-2">
                        <span class="font-medium">' . $leave['type_name'] . '</span>
                        <span class="leave-status status-' . $leave['status'] . '">
                            ' . ucfirst($leave['status']) . '
                        </span>
                    </div>
                    
                    <div class="text-sm text-gray-600 mb-2">
                        ' . date('M j, Y', strtotime($leave['start_date'])) . ' 
                        to 
                        ' . date('M j, Y', strtotime($leave['end_date'])) . '
                        (' . $leave['working_days'] . ' days)
                    </div>
                    
                    <div class="text-xs text-gray-500">
                        Applied: ' . date('M j, Y g:i A', strtotime($leave['applied_at'])) . '
                    </div>
                    ' . $delete_btn . '
                </div>';
        }
        $html .= '</div>';
    } else {
        $html = '<p class="text-gray-500 text-sm">No leave applications yet.</p>';
    }
    
    echo json_encode([
        'success' => true,
        'html' => $html
    ]);
}

function getQuickStats() {
    global $conn, $teacher_id;
    
    $pending_query = "SELECT COUNT(*) as count FROM leave_applications WHERE teacher_id = $teacher_id AND status = 'pending'";
    $pending_result = mysqli_query($conn, $pending_query);
    $pending = mysqli_fetch_assoc($pending_result)['count'];
    
    $approved_query = "SELECT COUNT(*) as count FROM leave_applications WHERE teacher_id = $teacher_id AND status = 'approved'";
    $approved_result = mysqli_query($conn, $approved_query);
    $approved = mysqli_fetch_assoc($approved_result)['count'];
    
    $html = '
        <div class="text-center p-3 bg-blue-50 rounded-lg">
            <div class="text-2xl font-bold text-blue-600">' . $pending . '</div>
            <div class="text-sm text-blue-800">Pending</div>
        </div>
        <div class="text-center p-3 bg-green-50 rounded-lg">
            <div class="text-2xl font-bold text-green-600">' . $approved . '</div>
            <div class="text-sm text-green-800">Approved</div>
        </div>';
    
    echo json_encode([
        'success' => true,
        'html' => $html
    ]);
}

function getMiniCalendar() {
    $currentMonth = date('Y-m');
    $daysInMonth = date('t', strtotime($currentMonth));
    $firstDay = date('N', strtotime($currentMonth . '-01'));
    
    // Day headers
    $dayNames = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
    
    $html = '';
    foreach ($dayNames as $day) {
        $html .= '<div class="text-center text-xs font-medium text-gray-500 py-1">' . $day . '</div>';
    }
    
    // Empty cells for days before the first day of the month
    for ($i = 1; $i < $firstDay; $i++) {
        $html .= '<div class="calendar-day day-future"></div>';
    }
    
    // Days of the month
    for ($day = 1; $day <= $daysInMonth; $day++) {
        $currentDate = date('Y-m-d', strtotime($currentMonth . '-' . sprintf('%02d', $day)));
        $isWeekend = (date('N', strtotime($currentDate)) >= 6);
        $isFuture = (strtotime($currentDate) > time());
        
        $dayClass = $isWeekend ? 'day-weekend' : ($isFuture ? 'day-future' : 'day-present');
        
        $html .= '<div class="calendar-day ' . $dayClass . '">' . $day . '</div>';
    }
    
    echo json_encode([
        'success' => true,
        'html' => $html
    ]);
}

function applyLeave() {
    global $conn, $teacher_id;
    
    $leave_type_id = intval($_POST['leave_type_id']);
    $start_date = mysqli_real_escape_string($conn, $_POST['start_date']);
    $end_date = mysqli_real_escape_string($conn, $_POST['end_date']);
    $reason = mysqli_real_escape_string($conn, $_POST['reason']);
    $emergency_contact = mysqli_real_escape_string($conn, $_POST['emergency_contact']);
    
    // Validate inputs
    if (empty($leave_type_id) || empty($start_date) || empty($end_date) || empty($reason)) {
        echo json_encode(['success' => false, 'message' => 'Please fill all required fields.']);
        return;
    }
    
    // Validate dates
    if (strtotime($start_date) > strtotime($end_date)) {
        echo json_encode(['success' => false, 'message' => 'End date cannot be before start date.']);
        return;
    }
    
    // Calculate number of days (excluding weekends)
    $start = new DateTime($start_date);
    $end = new DateTime($end_date);
    $end->modify('+1 day'); // Include end date in calculation
    $interval = $start->diff($end);
    $days = $interval->days;
    
    // Subtract weekends
    $weekendDays = 0;
    for ($i = 0; $i < $days; $i++) {
        $modDate = $start->format('N');
        if ($modDate == 6 || $modDate == 7) { // 6=Saturday, 7=Sunday
            $weekendDays++;
        }
        $start->modify('+1 day');
    }
    $working_days = $days - $weekendDays;
    
    // Insert leave application
    $insert_query = "INSERT INTO leave_applications 
                    (teacher_id, leave_type_id, start_date, end_date, working_days, reason, emergency_contact, status, applied_at) 
                    VALUES ($teacher_id, $leave_type_id, '$start_date', '$end_date', $working_days, '$reason', '$emergency_contact', 'pending', NOW())";
    
    if (mysqli_query($conn, $insert_query)) {
        echo json_encode(['success' => true, 'message' => 'Leave application submitted successfully!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error submitting leave application: ' . mysqli_error($conn)]);
    }
}

function deleteLeave() {
    global $conn, $teacher_id;
    
    $leave_id = intval($_POST['leave_id']);
    
    if ($leave_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid leave application ID']);
        return;
    }
    
    // Verify that the leave application belongs to the teacher and is pending
    $check_query = "SELECT id FROM leave_applications WHERE id = $leave_id AND teacher_id = $teacher_id AND status = 'pending'";
    $check_result = mysqli_query($conn, $check_query);
    
    if (mysqli_num_rows($check_result) === 0) {
        echo json_encode(['success' => false, 'message' => 'Leave application not found or cannot be deleted']);
        return;
    }
    
    // Delete the leave application
    $delete_query = "DELETE FROM leave_applications WHERE id = $leave_id";
    if (mysqli_query($conn, $delete_query)) {
        echo json_encode(['success' => true, 'message' => 'Leave application deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error deleting leave application: ' . mysqli_error($conn)]);
    }
}
?>