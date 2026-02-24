<?php
session_start();
include '../config/conn.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Set JSON header
header('Content-Type: application/json');

// Get search parameters
$search = isset($_POST['search']) ? mysqli_real_escape_string($conn, $_POST['search']) : '';
$page = isset($_POST['page']) ? (int)$_POST['page'] : 1;
$per_page = 10;

if ($page < 1) $page = 1;

// Build base query
$base_query = "FROM users WHERE role='teacher'";
if (!empty($search)) {
    $base_query .= " AND (full_name LIKE '%$search%' OR teacher_id LIKE '%$search%' OR email LIKE '%$search%' OR phone LIKE '%$search%' OR subjects LIKE '%$search%')";
}

// Get total records
$count_query = "SELECT COUNT(*) as total $base_query";
$count_result = mysqli_query($conn, $count_query);
$total_records = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_records / $per_page);

if ($page > $total_pages && $total_pages > 0) $page = $total_pages;
$offset = max(0, ($page - 1) * $per_page);

// Fetch teachers
$query = "SELECT * $base_query ORDER BY created_at DESC LIMIT $offset, $per_page";
$result = mysqli_query($conn, $query);

$html = '';
$pagination = '';

if (mysqli_num_rows($result) > 0) {
    while ($teacher = mysqli_fetch_assoc($result)) {
        $status_class = '';
        $status_text = '';
        
        if ($teacher['status'] == 'active') {
            $status_class = 'bg-green-100 text-green-800';
            $status_text = 'Active';
        } elseif ($teacher['status'] == 'banned') {
            $status_class = 'bg-red-100 text-red-800';
            $status_text = 'Banned';
        } else {
            $status_class = 'bg-gray-100 text-gray-800';
            $status_text = ucfirst($teacher['status']);
        }
        
        $html .= '
        <tr id="teacherRow_' . $teacher['id'] . '" class="border-b border-gray-200 hover:bg-gray-50">
            <td class="py-3 px-4">' . $teacher['teacher_id'] . '</td>
            <td class="py-3 px-4">' . $teacher['full_name'] . '</td>
            <td class="py-3 px-4">' . $teacher['email'] . '</td>
            <td class="py-3 px-4">' . $teacher['phone'] . '</td>
            <td class="py-3 px-4">' . $teacher['subjects'] . '</td>
            <td class="py-3 px-4">
                <span class="' . $status_class . ' text-xs font-medium px-2.5 py-0.5 rounded">' . $status_text . '</span>
            </td>
            <td class="py-3 px-4">
                <div class="flex space-x-2">
                    <a href="view_teacher.php?id=' . $teacher['id'] . '" class="bg-blue-500 hover:bg-blue-600 text-white px-3 py-1 rounded" title="View">
                        <i class="fas fa-eye"></i>
                    </a>
                    <a href="edit_teacher.php?id=' . $teacher['id'] . '" class="bg-yellow-500 hover:bg-yellow-600 text-white px-3 py-1 rounded" title="Edit">
                        <i class="fas fa-edit"></i>
                    </a>
                    <button class="btn-delete bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded" 
                            title="Delete"
                            data-teacher-id="' . $teacher['id'] . '"
                            data-teacher-name="' . htmlspecialchars($teacher['full_name']) . '">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </td>
        </tr>';
    }
} else {
    if (!empty($search)) {
        $html = '<tr><td colspan="7" class="py-4 px-4 text-center">No teachers found matching "' . htmlspecialchars($search) . '". <a href="teachers.php" class="text-blue-600 hover:underline">View all teachers</a></td></tr>';
    } else {
        $html = '<tr><td colspan="7" class="py-4 px-4 text-center">No teachers found. <a href="add_teacher.php" class="text-blue-600 hover:underline">Add a new teacher</a></td></tr>';
    }
}

// Generate pagination
if ($total_pages > 1) {
    $pagination .= '<div class="flex justify-center mt-6"><nav class="inline-flex rounded-md shadow">';
    
    // Previous page
    if ($page > 1) {
        $pagination .= '<a href="?page=' . ($page - 1) . (!empty($search) ? '&search=' . urlencode($search) : '') . '" class="py-2 px-4 border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50 rounded-l-md"><i class="fas fa-chevron-left"></i></a>';
    } else {
        $pagination .= '<span class="py-2 px-4 border border-gray-300 bg-gray-100 text-sm font-medium text-gray-400 rounded-l-md"><i class="fas fa-chevron-left"></i></span>';
    }
    
    // Page numbers
    $start = max(1, $page - 2);
    $end = min($total_pages, $start + 4);
    $start = max(1, $end - 4);
    
    for ($i = $start; $i <= $end; $i++) {
        if ($i == $page) {
            $pagination .= '<span class="py-2 px-4 border border-gray-300 bg-blue-600 text-white text-sm font-medium">' . $i . '</span>';
        } else {
            $pagination .= '<a href="?page=' . $i . (!empty($search) ? '&search=' . urlencode($search) : '') . '" class="py-2 px-4 border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">' . $i . '</a>';
        }
    }
    
    // Next page
    if ($page < $total_pages) {
        $pagination .= '<a href="?page=' . ($page + 1) . (!empty($search) ? '&search=' . urlencode($search) : '') . '" class="py-2 px-4 border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50 rounded-r-md"><i class="fas fa-chevron-right"></i></a>';
    } else {
        $pagination .= '<span class="py-2 px-4 border border-gray-300 bg-gray-100 text-sm font-medium text-gray-400 rounded-r-md"><i class="fas fa-chevron-right"></i></span>';
    }
    
    $pagination .= '</nav></div>';
}

echo json_encode([
    'success' => true,
    'html' => $html,
    'pagination' => $pagination,
    'total_records' => $total_records
]);

mysqli_close($conn);
?>