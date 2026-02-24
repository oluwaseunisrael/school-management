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

if ($action === 'get_filters') {
    getFilters();
} elseif ($action === 'get_data') {
    getData();
} elseif ($action === 'delete_leave') {
    deleteLeave();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}

function getFilters() {
    global $conn, $teacher_id;
    
    // Get available years for filter
    $years_query = "SELECT DISTINCT YEAR(applied_at) as year 
                    FROM leave_applications 
                    WHERE teacher_id = $teacher_id 
                    ORDER BY year DESC";
    $years_result = mysqli_query($conn, $years_query);
    $years = [];
    while ($year = mysqli_fetch_assoc($years_result)) {
        $years[] = $year['year'];
    }
    
    // Add current year if not present
    $current_year = date('Y');
    if (!in_array($current_year, $years)) {
        $years[] = $current_year;
    }
    
    echo json_encode([
        'success' => true,
        'years' => $years
    ]);
}

function getData() {
    global $conn, $teacher_id;
    
    // Get filter parameters
    $status_filter = mysqli_real_escape_string($conn, $_POST['status'] ?? 'all');
    $year_filter = intval($_POST['year'] ?? date('Y'));
    $month_filter = intval($_POST['month'] ?? 0);
    $search = trim($_POST['search'] ?? '');
    
    // Build query with filters
    $where_conditions = ["la.teacher_id = $teacher_id"];
    if ($status_filter !== 'all') {
        $where_conditions[] = "la.status = '$status_filter'";
    }
    if ($year_filter) {
        $where_conditions[] = "YEAR(la.applied_at) = $year_filter";
    }
    if ($month_filter > 0) {
        $where_conditions[] = "MONTH(la.applied_at) = $month_filter";
    }
    if (!empty($search)) {
        $search_condition = "(la.reason LIKE '%" . mysqli_real_escape_string($conn, $search) . "%' OR lt.type_name LIKE '%" . mysqli_real_escape_string($conn, $search) . "%')";
        $where_conditions[] = $search_condition;
    }

    $where_clause = implode(' AND ', $where_conditions);

    // Get leave history
    $leave_query = "SELECT la.*, lt.type_name, lt.type_code,
                           COALESCE(rev.full_name, 'Not reviewed') as reviewed_by_name
                    FROM leave_applications la
                    JOIN leave_types lt ON la.leave_type_id = lt.id
                    LEFT JOIN users rev ON la.reviewed_by = rev.id
                    WHERE $where_clause
                    ORDER BY la.applied_at DESC";
    $leave_result = mysqli_query($conn, $leave_query);
    $leave_history = [];
    while ($leave = mysqli_fetch_assoc($leave_result)) {
        $leave_history[] = $leave;
    }

    // Get statistics
    $stats_query = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
                    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
                    SUM(working_days) as total_days
                    FROM leave_applications
                    WHERE teacher_id = $teacher_id";
    $stats_result = mysqli_query($conn, $stats_query);
    $stats = mysqli_fetch_assoc($stats_result);

    // Generate stats HTML
    $stats_html = '
        <div class="bg-white p-4 rounded-lg shadow-sm card card-total">
            <div class="text-2xl font-bold text-gray-800">' . $stats['total'] . '</div>
            <div class="text-sm text-gray-600">Total Applications</div>
        </div>
        <div class="bg-white p-4 rounded-lg shadow-sm card card-pending">
            <div class="text-2xl font-bold text-gray-800">' . $stats['pending'] . '</div>
            <div class="text-sm text-gray-600">Pending</div>
        </div>
        <div class="bg-white p-4 rounded-lg shadow-sm card card-approved">
            <div class="text-2xl font-bold text-gray-800">' . $stats['approved'] . '</div>
            <div class="text-sm text-gray-600">Approved</div>
        </div>
        <div class="bg-white p-4 rounded-lg shadow-sm card card-rejected">
            <div class="text-2xl font-bold text-gray-800">' . $stats['rejected'] . '</div>
            <div class="text-sm text-gray-600">Rejected</div>
        </div>';

    // Generate history HTML
    $history_html = '';

    if (!empty($leave_history)) {
        $history_html .= '
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead class="bg-gray-200 text-gray-700">
                        <tr>
                            <th class="py-3 px-4 text-left">Leave Type</th>
                            <th class="py-3 px-4 text-left">Dates</th>
                            <th class="py-3 px-4 text-left">Days</th>
                            <th class="py-3 px-4 text-left">Reason</th>
                            <th class="py-3 px-4 text-left">Status</th>
                            <th class="py-3 px-4 text-left">Applied On</th>
                            <th class="py-3 px-4 text-left">Reviewed By</th>
                            <th class="py-3 px-4 text-left">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="text-gray-600">';
        
        foreach ($leave_history as $leave) {
            $delete_btn = '';
            // Only show delete button for pending applications
            if ($leave['status'] === 'pending') {
                $delete_btn = '
                    <button class="delete-btn bg-red-500 hover:bg-red-600 text-white px-2 py-1 rounded transition duration-200" 
                            data-leave-id="' . $leave['id'] . '" title="Delete Application">
                        <i class="fas fa-trash"></i>
                    </button>';
            }
            
            $history_html .= '
                        <tr class="border-b border-gray-200 hover:bg-gray-50">
                            <td class="py-3 px-4">' . $leave['type_name'] . '</td>
                            <td class="py-3 px-4">
                                ' . date('M j, Y', strtotime($leave['start_date'])) . ' - 
                                ' . date('M j, Y', strtotime($leave['end_date'])) . '
                            </td>
                            <td class="py-3 px-4">' . $leave['working_days'] . '</td>
                            <td class="py-3 px-4">
                                <div class="max-w-xs truncate reason-tooltip cursor-pointer" 
                                     data-reason="' . htmlspecialchars($leave['reason']) . '"
                                     title="Click to view full reason">
                                    ' . htmlspecialchars($leave['reason']) . '
                                </div>
                            </td>
                            <td class="py-3 px-4">
                                <span class="leave-status status-' . $leave['status'] . '">
                                    ' . ucfirst($leave['status']) . '
                                </span>
                            </td>
                            <td class="py-3 px-4">' . date('M j, Y', strtotime($leave['applied_at'])) . '</td>
                            <td class="py-3 px-4">
                                ' . $leave['reviewed_by_name'] . '
                                ' . ($leave['admin_notes'] ? '<br><span class="text-xs text-gray-500">Notes: ' . htmlspecialchars($leave['admin_notes']) . '</span>' : '') . '
                            </td>
                            <td class="py-3 px-4">
                                <div class="flex space-x-2">
                                    ' . $delete_btn . '
                                </div>
                            </td>
                        </tr>';
        }
        
        $history_html .= '
                    </tbody>
                </table>
            </div>';
        
        // Export button
        $history_html .= '
            <div class="mt-6 flex justify-between items-center">
                <div class="text-sm text-gray-500">
                    Showing ' . count($leave_history) . ' application(s)
                </div>
                <a href="export_leave.php?status=' . $status_filter . '&year=' . $year_filter . '&month=' . $month_filter . '&search=' . urlencode($search) . '" 
                   class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg inline-flex items-center transition duration-200">
                    <i class="fas fa-download mr-2"></i> Export to Excel
                </a>
            </div>';
    } else {
        $history_html .= '
            <div class="py-12 text-center">
                <i class="fas fa-inbox text-4xl text-gray-300 mb-3"></i>
                <p class="text-gray-500 text-lg">No leave applications found.</p>
                <p class="text-gray-400 text-sm mt-1">Try adjusting your filters or apply for a new leave.</p>
                <a href="leave.php" class="inline-block mt-4 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition duration-200">
                    Apply for Leave
                </a>
            </div>';
    }

    echo json_encode([
        'success' => true,
        'stats_html' => $stats_html,
        'history_html' => $history_html
    ]);
}

function deleteLeave() {
    global $conn, $teacher_id;
    
    $leave_id = intval($_POST['leave_id'] ?? 0);
    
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