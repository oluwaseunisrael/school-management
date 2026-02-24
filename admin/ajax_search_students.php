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
$class_filter = isset($_POST['class_filter']) ? mysqli_real_escape_string($conn, $_POST['class_filter']) : '';
$section_filter = isset($_POST['section_filter']) ? mysqli_real_escape_string($conn, $_POST['section_filter']) : '';
$page = isset($_POST['page']) ? (int)$_POST['page'] : 1;
$per_page = 10;

if ($page < 1) $page = 1;

// Build base query
$base_query = "FROM students s 
               LEFT JOIN classes c ON s.class = c.id 
               LEFT JOIN sections sec ON s.section = sec.id 
               WHERE 1=1";
               
if (!empty($search)) {
    $base_query .= " AND (s.full_name LIKE '%$search%' OR s.student_id LIKE '%$search%' OR s.email LIKE '%$search%' OR s.phone LIKE '%$search%' OR c.class_name LIKE '%$search%' OR sec.section_name LIKE '%$search%')";
}

if (!empty($class_filter)) {
    $base_query .= " AND s.class = '$class_filter'";
}

if (!empty($section_filter)) {
    $base_query .= " AND s.section = '$section_filter'";
}

// Get total records
$count_query = "SELECT COUNT(*) as total $base_query";
$count_result = mysqli_query($conn, $count_query);
$total_records = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_records / $per_page);

// Ensure page is within valid range
if ($page > $total_pages && $total_pages > 0) $page = $total_pages;

// Calculate offset
$offset = max(0, ($page - 1) * $per_page);

// Build the main query with pagination
$query = "SELECT s.*, c.class_name, sec.section_name $base_query ORDER BY s.created_at DESC LIMIT $offset, $per_page";
$result = mysqli_query($conn, $query);

// Generate HTML for table rows
$html = '';
if (mysqli_num_rows($result) > 0) {
    while ($student = mysqli_fetch_assoc($result)) {
        $html .= '<tr id="studentRow_' . $student['id'] . '" class="border-b border-gray-200 hover:bg-gray-50">';
        $html .= '<td class="py-3 px-4">' . $student['student_id'] . '</td>';
        $html .= '<td class="py-3 px-4">' . $student['full_name'] . '</td>';
        $html .= '<td class="py-3 px-4">' . $student['class_name'] . '</td>';
        $html .= '<td class="py-3 px-4">' . $student['section_name'] . '</td>';
        $html .= '<td class="py-3 px-4">' . $student['roll_number'] . '</td>';
        $html .= '<td class="py-3 px-4">' . $student['email'] . '</td>';
        $html .= '<td class="py-3 px-4">' . $student['phone'] . '</td>';
        $html .= '<td class="py-3 px-4">';
        
        // Status badge
        if ($student['status'] == 'active') {
            $html .= '<span class="bg-green-100 text-green-800 text-xs font-medium px-2.5 py-0.5 rounded">Active</span>';
        } elseif ($student['status'] == 'inactive') {
            $html .= '<span class="bg-red-100 text-red-800 text-xs font-medium px-2.5 py-0.5 rounded">Inactive</span>';
        } elseif ($student['status'] == 'graduated') {
            $html .= '<span class="bg-yellow-100 text-yellow-800 text-xs font-medium px-2.5 py-0.5 rounded">Graduated</span>';
        } elseif ($student['status'] == 'transferred') {
            $html .= '<span class="bg-indigo-100 text-indigo-800 text-xs font-medium px-2.5 py-0.5 rounded">Transferred</span>';
        }
        
        $html .= '</td>';
        $html .= '<td class="py-3 px-4">';
        $html .= '<div class="flex space-x-2">';
        $html .= '<a href="view_student.php?id=' . $student['id'] . '" class="bg-blue-500 hover:bg-blue-600 text-white px-3 py-1 rounded" title="View">';
        $html .= '<i class="fas fa-eye"></i>';
        $html .= '</a>';
        $html .= '<a href="edit_student.php?id=' . $student['id'] . '" class="bg-yellow-500 hover:bg-yellow-600 text-white px-3 py-1 rounded" title="Edit">';
        $html .= '<i class="fas fa-edit"></i>';
        $html .= '</a>';
        $html .= '<button class="btn-delete bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded" title="Delete"';
        $html .= ' data-student-id="' . $student['id'] . '"';
        $html .= ' data-student-name="' . htmlspecialchars($student['full_name']) . '">';
        $html .= '<i class="fas fa-trash"></i>';
        $html .= '</button>';
        $html .= '</div>';
        $html .= '</td>';
        $html .= '</tr>';
    }
} else {
    $html .= '<tr id="noResultsRow">';
    $html .= '<td colspan="9" class="py-4 px-4 text-center">';
    if (!empty($search) || !empty($class_filter) || !empty($section_filter)) {
        $html .= 'No students found with the current filters.';
        $html .= ' <a href="student_table.php" class="text-blue-600 hover:underline">View all students</a>';
    } else {
        $html .= 'No students found. <a href="add_student.php" class="text-blue-600 hover:underline">Add a new student</a>.';
    }
    $html .= '</td>';
    $html .= '</tr>';
}

// Generate pagination HTML
$pagination = '';
if ($total_pages > 1) {
    $pagination .= '<div class="flex justify-center mt-6">';
    $pagination .= '<nav class="inline-flex rounded-md shadow">';
    
    // Previous Page Link
    if ($page > 1) {
        $pagination .= '<a href="javascript:void(0)" onclick="loadPage(' . ($page - 1) . ')" class="py-2 px-4 border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50 rounded-l-md">';
        $pagination .= '<i class="fas fa-chevron-left"></i>';
        $pagination .= '</a>';
    } else {
        $pagination .= '<span class="py-2 px-4 border border-gray-300 bg-gray-100 text-sm font-medium text-gray-400 rounded-l-md">';
        $pagination .= '<i class="fas fa-chevron-left"></i>';
        $pagination .= '</span>';
    }

    // Page Numbers
    $start = max(1, $page - 2);
    $end = min($total_pages, $start + 4);
    $start = max(1, $end - 4);
    
    for ($i = $start; $i <= $end; $i++) {
        if ($i == $page) {
            $pagination .= '<span class="py-2 px-4 border border-gray-300 bg-blue-600 text-white text-sm font-medium">';
            $pagination .= $i;
            $pagination .= '</span>';
        } else {
            $pagination .= '<a href="javascript:void(0)" onclick="loadPage(' . $i . ')" class="py-2 px-4 border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">';
            $pagination .= $i;
            $pagination .= '</a>';
        }
    }

    // Next Page Link
    if ($page < $total_pages) {
        $pagination .= '<a href="javascript:void(0)" onclick="loadPage(' . ($page + 1) . ')" class="py-2 px-4 border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50 rounded-r-md">';
        $pagination .= '<i class="fas fa-chevron-right"></i>';
        $pagination .= '</a>';
    } else {
        $pagination .= '<span class="py-2 px-4 border border-gray-300 bg-gray-100 text-sm font-medium text-gray-400 rounded-r-md">';
        $pagination .= '<i class="fas fa-chevron-right"></i>';
        $pagination .= '</span>';
    }
    
    $pagination .= '</nav>';
    $pagination .= '</div>';
}

// Return JSON response
echo json_encode([
    'success' => true,
    'html' => $html,
    'pagination' => $pagination,
    'total_records' => $total_records,
    'total_pages' => $total_pages,
    'current_page' => $page
]);

mysqli_close($conn);
?>