<?php
session_start();
include '../config/conn.php';

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'teacher') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

$teacher_id = $_SESSION['user_id'];

// Get POST data
$action = $_POST['action'] ?? '';
$search = trim($_POST['search'] ?? '');
$status = $_POST['status'] ?? 'all';
$section_filter = $_POST['section'] ?? 'all';
$page = isset($_POST['page']) ? (int)$_POST['page'] : 1;
if ($page < 1) $page = 1;

// Get teacher's assigned sections only (not classes)
$teacher_sections = [];

// Query to get sections where this teacher is the section teacher
$section_query = "SELECT s.id, s.section_name, c.class_name 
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

// Build the base query to get students
$base_query = "SELECT s.*, c.class_name, sec.section_name 
               FROM students s 
               LEFT JOIN classes c ON s.class = c.id 
               LEFT JOIN sections sec ON s.section = sec.id 
               WHERE 1=1";

$count_base_query = "SELECT COUNT(*) as total 
                     FROM students s 
                     LEFT JOIN classes c ON s.class = c.id 
                     LEFT JOIN sections sec ON s.section = sec.id 
                     WHERE 1=1";

$conditions = [];
$params = [];
$types = "";

// Add status condition
if ($status !== 'all') {
    $conditions[] = "s.status = ?";
    $params[] = $status;
    $types .= "s";
} else {
    // If status is 'all', only show active by default or add your logic
    $conditions[] = "s.status = 'active'";
}

// Add section filter condition
if ($section_filter !== 'all') {
    // Check if teacher has access to this section
    $has_access = false;
    foreach ($teacher_sections as $section) {
        if ($section['id'] == $section_filter) {
            $has_access = true;
            break;
        }
    }
    
    if ($has_access) {
        $conditions[] = "s.section = ?";
        $params[] = $section_filter;
        $types .= "i";
    } else {
        // If teacher doesn't have access to this section, show no results
        echo json_encode([
            'success' => true,
            'html' => '<div class="dashboard-card p-8"><div class="text-center py-12"><div class="text-red-400 text-6xl mb-4"><i class="fas fa-exclamation-triangle"></i></div><h3 class="text-xl font-semibold text-red-600 mb-2">Access Denied</h3><p class="text-red-500 max-w-md mx-auto mb-6">You do not have access to this section.</p></div></div>',
            'total_records' => 0,
            'current_page' => 1,
            'total_pages' => 0
        ]);
        exit();
    }
} else {
    // If section is 'all', show all sections teacher has access to
    if (!empty($teacher_sections)) {
        $section_ids = array_column($teacher_sections, 'id');
        $placeholders = implode(',', array_fill(0, count($section_ids), '?'));
        $conditions[] = "s.section IN ($placeholders)";
        $params = array_merge($params, $section_ids);
        $types .= str_repeat('i', count($section_ids));
    } else {
        // If teacher has no sections, show empty result
        echo json_encode([
            'success' => true,
            'html' => '<div class="dashboard-card p-8"><div class="text-center py-12"><div class="text-blue-400 text-6xl mb-4"><i class="fas fa-user-clock"></i></div><h3 class="text-xl font-semibold text-blue-600 mb-2">No Sections Assigned</h3><p class="text-blue-500 max-w-md mx-auto mb-6">You are not currently assigned to any sections.</p></div></div>',
            'total_records' => 0,
            'current_page' => 1,
            'total_pages' => 0
        ]);
        exit();
    }
}

// Add search condition
if (!empty($search)) {
    $conditions[] = "(s.full_name LIKE ? OR s.student_id LIKE ? OR s.email LIKE ? OR s.phone LIKE ?)";
    $search_param = "%" . $search . "%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ssss";
}

// Build WHERE clause
$where_clause = "";
if (!empty($conditions)) {
    $where_clause = " AND " . implode(" AND ", $conditions);
}

$query = $base_query . $where_clause;
$count_query = $count_base_query . $where_clause;

// Add ordering
$query .= " ORDER BY c.class_name, sec.section_name, s.roll_number, s.full_name";

// Pagination setup
$per_page = 10;

// Get total number of records
$count_stmt = $conn->prepare($count_query);
if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_row = $count_result->fetch_assoc();
$total_records = $total_row['total'];
$total_pages = ceil($total_records / $per_page);

// Ensure page is within valid range
if ($page > $total_pages && $total_pages > 0) $page = $total_pages;

// Calculate offset
$offset = max(0, ($page - 1) * $per_page);

// Add pagination to the main query
$query .= " LIMIT ?, ?";
$params[] = $offset;
$params[] = $per_page;
$types .= "ii";

// Prepare and execute the query
$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Generate HTML response
$html = '';

if ($result->num_rows > 0) {
    $html .= '
        <div class="overflow-x-auto">
            <table class="w-full border-collapse">
                <thead>
                    <tr class="bg-gray-100 dark:bg-gray-800">
                        <th class="p-4 text-left text-sm font-medium text-gray-700 dark:text-gray-300">Student</th>
                        <th class="p-4 text-left text-sm font-medium text-gray-700 dark:text-gray-300">Class & Section</th>
                        <th class="p-4 text-left text-sm font-medium text-gray-700 dark:text-gray-300">Contact</th>
                        <th class="p-4 text-left text-sm font-medium text-gray-700 dark:text-gray-300">Status</th>
                        <th class="p-4 text-left text-sm font-medium text-gray-700 dark:text-gray-300">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">';
    
    while ($student = $result->fetch_assoc()) {
        // Generate avatar with initials
        $name_parts = explode(' ', $student['full_name']);
        $initials = '';
        if (count($name_parts) >= 2) {
            $initials = strtoupper(substr($name_parts[0], 0, 1) . substr($name_parts[count($name_parts)-1], 0, 1));
        } else {
            $initials = strtoupper(substr($student['full_name'], 0, 2));
        }
        
        // Determine avatar color based on student ID
        $colors = ['from-blue-500 to-blue-600', 'from-green-500 to-green-600', 'from-purple-500 to-purple-600', 'from-yellow-500 to-yellow-600'];
        $color_index = crc32($student['student_id']) % count($colors);
        $avatar_color = $colors[$color_index];
        
        $status_class = $student['status'] === 'active' ? 'badge-success' : 'badge-danger';
        $status_text = ucfirst($student['status']);
        
        $html .= '
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                        <td class="p-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-gradient-to-br ' . $avatar_color . ' rounded-full flex items-center justify-center text-white font-medium">
                                    ' . $initials . '
                                </div>
                                <div>
                                    <p class="font-medium text-gray-900 dark:text-white">' . htmlspecialchars($student['full_name']) . '</p>
                                    <p class="text-sm text-gray-500 dark:text-gray-400">ID: ' . htmlspecialchars($student['student_id']) . '</p>
                                </div>
                            </div>
                        </td>
                        <td class="p-4">
                            <div>
                                <p class="font-medium text-gray-900 dark:text-white">' . htmlspecialchars($student['class_name'] ?? 'N/A') . '</p>
                                <p class="text-sm text-gray-500 dark:text-gray-400">Section: ' . htmlspecialchars($student['section_name'] ?? 'N/A') . '</p>
                                <p class="text-sm text-gray-500 dark:text-gray-400">Roll: ' . htmlspecialchars($student['roll_number'] ?? 'N/A') . '</p>
                            </div>
                        </td>
                        <td class="p-4">
                            <div>
                                <p class="text-sm text-gray-900 dark:text-white">' . htmlspecialchars($student['email'] ?? 'N/A') . '</p>
                                <p class="text-sm text-gray-500 dark:text-gray-400">' . htmlspecialchars($student['phone'] ?? 'N/A') . '</p>
                            </div>
                        </td>
                        <td class="p-4">
                            <span class="badge ' . $status_class . '">' . $status_text . '</span>
                        </td>
                        <td class="p-4">
                            <div class="flex items-center gap-2">
                                <a href="view_student.php?id=' . $student['id'] . '" 
                                   class="p-2 bg-blue-100 dark:bg-blue-900/30 hover:bg-blue-200 dark:hover:bg-blue-800 rounded-lg text-blue-600 dark:text-blue-400 transition-colors" 
                                   title="View Profile">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </div>
                        </td>
                    </tr>';
    }
    
    $html .= '
                </tbody>
            </table>
        </div>';
    
    // Results count and pagination
    $html .= '
        <div class="mt-6 flex flex-col sm:flex-row justify-between items-center gap-4">
            <div class="text-sm text-gray-600 dark:text-gray-400">';
    
    if (!empty($search)) {
        $showing_start = ($page - 1) * $per_page + 1;
        $showing_end = min($page * $per_page, $total_records);
        $html .= 'Found ' . $total_records . ' student(s) matching "' . htmlspecialchars($search) . '"';
        if ($total_records > 0) {
            $html .= ' (Showing ' . $showing_start . '-' . $showing_end . ')';
        }
    } else {
        $showing_start = ($page - 1) * $per_page + 1;
        $showing_end = min($page * $per_page, $total_records);
        
        // Get current filter info
        if ($section_filter !== 'all') {
            $section_name = '';
            foreach ($teacher_sections as $section) {
                if ($section['id'] == $section_filter) {
                    $section_name = $section['class_name'] . ' - ' . $section['section_name'];
                    break;
                }
            }
            $html .= 'Showing students in ' . htmlspecialchars($section_name);
        } else {
            $html .= 'Showing students from all your sections';
        }
        
        if ($total_records > 0) {
            $html .= ' (' . $showing_start . '-' . $showing_end . ' of ' . $total_records . ')';
        }
    }
    
    $html .= '</div>';
    
    // Pagination
    if ($total_pages > 1) {
        $html .= '
            <div class="flex gap-1">
                <!-- Previous Page -->
                <button class="pagination-link p-2 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 hover:bg-gray-100 dark:hover:bg-gray-700 disabled:opacity-50 disabled:cursor-not-allowed ' . ($page <= 1 ? 'disabled' : '') . '" 
                        data-page="' . ($page - 1) . '"
                        ' . ($page <= 1 ? 'disabled' : '') . '>
                    <i class="fas fa-chevron-left"></i>
                </button>';
        
        // Page Numbers
        $start = max(1, $page - 2);
        $end = min($total_pages, $start + 4);
        $start = max(1, $end - 4);
        
        for ($i = $start; $i <= $end; $i++) {
            if ($i == $page) {
                $html .= '
                <button class="pagination-link p-2 px-3 rounded-lg bg-blue-600 text-white border border-blue-600" 
                        data-page="' . $i . '">
                    ' . $i . '
                </button>';
            } else {
                $html .= '
                <button class="pagination-link p-2 px-3 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 hover:bg-gray-100 dark:hover:bg-gray-700" 
                        data-page="' . $i . '">
                    ' . $i . '
                </button>';
            }
        }
        
        // Next Page
        $html .= '
                <button class="pagination-link p-2 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 hover:bg-gray-100 dark:hover:bg-gray-700 disabled:opacity-50 disabled:cursor-not-allowed ' . ($page >= $total_pages ? 'disabled' : '') . '" 
                        data-page="' . ($page + 1) . '"
                        ' . ($page >= $total_pages ? 'disabled' : '') . '>
                    <i class="fas fa-chevron-right"></i>
                </button>
            </div>';
    }
    
    $html .= '</div>';
    
} else {
    $html .= '
        <div class="text-center py-12">
            <div class="text-gray-400 dark:text-gray-500 text-6xl mb-4">
                <i class="fas fa-user-graduate"></i>
            </div>
            <h3 class="text-xl font-semibold text-gray-600 dark:text-gray-300 mb-2">';
    
    if (!empty($search)) {
        $html .= 'No Students Found';
    } else {
        $html .= 'No Students in Selected Section';
    }
    
    $html .= '</h3>
            <p class="text-gray-500 dark:text-gray-400 max-w-md mx-auto mb-6">';
    
    if (!empty($search)) {
        $html .= 'No students found matching "' . htmlspecialchars($search) . '". Try a different search term.';
    } elseif ($section_filter !== 'all') {
        $section_name = '';
        foreach ($teacher_sections as $section) {
            if ($section['id'] == $section_filter) {
                $section_name = $section['class_name'] . ' - ' . $section['section_name'];
                break;
            }
        }
        $html .= 'No students found in ' . htmlspecialchars($section_name) . '.';
    } else {
        $html .= 'No students found in your assigned sections.';
    }
    
    $html .= '</p>';
    
    if (!empty($search)) {
        $html .= '
            <button id="clearSearch" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg transition duration-200 font-medium">
                <i class="fas fa-times mr-2"></i>
                Clear Search
            </button>';
    }
    
    $html .= '</div>';
}

// Close connections
$count_stmt->close();
$stmt->close();
$conn->close();

// Return JSON response
echo json_encode([
    'success' => true,
    'html' => $html,
    'total_records' => $total_records,
    'current_page' => $page,
    'total_pages' => $total_pages
]);
?>