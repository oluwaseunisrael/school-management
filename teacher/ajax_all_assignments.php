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

if ($action === 'get_teacher_classes') {
    getTeacherClasses();
} elseif ($action === 'get_assignments') {
    getAssignments();
} elseif ($action === 'delete_assignments') {
    deleteAssignments();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}

function getTeacherClasses() {
    global $conn, $teacher_id;
    
    // Verify the teacher exists
    $teacher_check_query = "SELECT id, full_name 
                            FROM users 
                            WHERE id = $teacher_id 
                              AND role = 'teacher' 
                              AND status = 'active'";
    $teacher_check_result = mysqli_query($conn, $teacher_check_query);

    if (mysqli_num_rows($teacher_check_result) == 0) {
        echo json_encode(['success' => false, 'message' => 'Teacher account not properly configured']);
        return;
    }

    // Fetch classes
    $classes_query = "SELECT DISTINCT c.id, c.class_name 
                     FROM classes c 
                     JOIN class_schedules cs ON c.id = cs.class_id 
                     WHERE cs.teacher_id = $teacher_id 
                     AND c.status = 'active' 
                     ORDER BY c.class_name";
    $classes_result = mysqli_query($conn, $classes_query);
    $classes = [];
    while ($class = mysqli_fetch_assoc($classes_result)) {
        $classes[] = $class;
    }

    // Fetch sections
    $sections_query = "SELECT DISTINCT s.id as section_id, s.section_name 
                      FROM sections s 
                      JOIN class_schedules cs ON s.id = cs.section_id 
                      WHERE cs.teacher_id = $teacher_id 
                      AND s.status = 'active' 
                      ORDER BY s.section_name";
    $sections_result = mysqli_query($conn, $sections_query);
    $sections = [];
    while ($section = mysqli_fetch_assoc($sections_result)) {
        $sections[] = $section;
    }

    echo json_encode([
        'success' => true,
        'classes' => $classes,
        'sections' => $sections
    ]);
}

function getAssignments() {
    global $conn, $teacher_id;
    
    // Get filter parameters
    $class_filter = isset($_GET['class_filter']) ? intval($_GET['class_filter']) : 0;
    $section_filter = isset($_GET['section_filter']) ? intval($_GET['section_filter']) : 0;
    $status_filter = isset($_GET['status_filter']) ? $_GET['status_filter'] : 'all';

    // Build query to fetch assignments
    $assignments_query = "SELECT a.*, c.class_name, s.section_name, sub.subject_name,
                         COUNT(asub.id) as submission_count,
                         CASE 
                             WHEN a.due_date < NOW() THEN 'past_due'
                             ELSE 'upcoming'
                         END as status
                         FROM assignments a
                         JOIN classes c ON a.class_id = c.id
                         JOIN sections s ON a.section_id = s.id
                         JOIN subjects sub ON a.subject_id = sub.id
                         LEFT JOIN assignment_submissions asub ON a.id = asub.assignment_id
                         WHERE a.teacher_id = $teacher_id";

    // Apply filters
    if ($class_filter > 0) {
        $assignments_query .= " AND a.class_id = $class_filter";
    }

    if ($section_filter > 0) {
        $assignments_query .= " AND a.section_id = $section_filter";
    }

    if ($status_filter !== 'all') {
        if ($status_filter === 'upcoming') {
            $assignments_query .= " AND a.due_date >= NOW()";
        } elseif ($status_filter === 'past_due') {
            $assignments_query .= " AND a.due_date < NOW()";
        }
    }

    $assignments_query .= " GROUP BY a.id ORDER BY a.created_at DESC";

    $assignments_result = mysqli_query($conn, $assignments_query);

    $html = '';

    if (mysqli_num_rows($assignments_result) > 0) {
        $html .= '
            <div class="overflow-x-auto">
                <table class="min-w-full bg-white">
                    <thead class="bg-gray-200 text-gray-700">
                        <tr>
                            <th class="py-3 px-4 text-left w-12">
                                <input type="checkbox" id="select_all" class="rounded">
                            </th>
                            <th class="py-3 px-4 text-left">Title</th>
                            <th class="py-3 px-4 text-left">Class & Section</th>
                            <th class="py-3 px-4 text-left">Subject</th>
                            <th class="py-3 px-4 text-left">Due Date</th>
                            <th class="py-3 px-4 text-left">Submissions</th>
                            <th class="py-3 px-4 text-left">Status</th>
                            <th class="py-3 px-4 text-left">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="text-gray-600">';
        
        while ($assignment = mysqli_fetch_assoc($assignments_result)) {
            $status_class = '';
            $status_text = '';
            
            if ($assignment['due_date'] < date('Y-m-d H:i:s')) {
                $status_class = 'bg-red-100 text-red-800';
                $status_text = 'Past Due';
            } else {
                $status_class = 'bg-green-100 text-green-800';
                $status_text = 'Active';
            }

            $file_download = '';
            if (!empty($assignment['file_path'])) {
                $file_download = '
                    <a href="../uploads/assignments/' . $assignment['file_path'] . '" 
                       class="text-blue-600 hover:text-blue-800 mr-2" download title="Download File">
                        <i class="fas fa-download"></i>
                    </a>';
            }
            
            $html .= '
                <tr class="border-b border-gray-200 hover:bg-gray-50">
                    <td class="py-3 px-4">
                        <input type="checkbox" name="selected_assignments[]" value="' . $assignment['id'] . '" class="assignment-checkbox rounded">
                    </td>
                    <td class="py-3 px-4 font-medium">' . htmlspecialchars($assignment['title']) . '</td>
                    <td class="py-3 px-4">' . htmlspecialchars($assignment['class_name']) . ' - ' . htmlspecialchars($assignment['section_name']) . '</td>
                    <td class="py-3 px-4">' . htmlspecialchars($assignment['subject_name']) . '</td>
                    <td class="py-3 px-4">' . date('M j, Y g:i A', strtotime($assignment['due_date'])) . '</td>
                    <td class="py-3 px-4">
                        <span class="px-2 py-1 rounded text-xs font-medium bg-blue-100 text-blue-800">
                            ' . $assignment['submission_count'] . ' submissions
                        </span>
                    </td>
                    <td class="py-3 px-4">
                        <span class="px-2 py-1 rounded text-xs font-medium ' . $status_class . '">
                            ' . $status_text . '
                        </span>
                    </td>
                    <td class="py-3 px-4">
                        <div class="flex space-x-2">
                            ' . $file_download . '
                            <a href="view_assignment.php?id=' . $assignment['id'] . '" 
                               class="text-green-600 hover:text-green-800" title="View Details">
                                <i class="fas fa-eye"></i>
                            </a>
                            <button class="delete-btn text-red-600 hover:text-red-800" 
                                    data-assignment-id="' . $assignment['id'] . '" title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>';
        }
        
        $html .= '
                    </tbody>
                </table>
            </div>';
    } else {
        $html .= '
            <div class="text-center py-8">
                <i class="fas fa-tasks text-4xl text-gray-300 mb-4"></i>
                <h3 class="text-lg font-medium text-gray-600">No assignments found</h3>
                <p class="text-gray-500 mt-2">You haven\'t created any assignments yet or no assignments match your filters.</p>
                <a href="create_assignment.php" class="inline-block mt-4 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition duration-200">
                    <i class="fas fa-plus-circle mr-2"></i> Create Your First Assignment
                </a>
            </div>';
    }

    echo json_encode([
        'success' => true,
        'html' => $html
    ]);
}

function deleteAssignments() {
    global $conn, $teacher_id;
    
    $assignment_ids_json = $_POST['assignment_ids'] ?? '[]';
    $assignment_ids = json_decode($assignment_ids_json, true);
    
    if (empty($assignment_ids)) {
        echo json_encode(['success' => false, 'message' => 'No assignments selected for deletion.']);
        return;
    }
    
    // Validate assignment IDs and ensure they belong to the teacher
    $assignment_ids_clean = array_map('intval', $assignment_ids);
    $assignment_ids_string = implode(',', $assignment_ids_clean);
    
    // Verify ownership
    $verify_query = "SELECT COUNT(*) as count FROM assignments 
                    WHERE id IN ($assignment_ids_string) AND teacher_id = $teacher_id";
    $verify_result = mysqli_query($conn, $verify_query);
    $verify_count = mysqli_fetch_assoc($verify_result)['count'];
    
    if ($verify_count != count($assignment_ids_clean)) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized to delete some assignments.']);
        return;
    }
    
    // Begin transaction
    mysqli_begin_transaction($conn);
    
    try {
        // First, delete related submissions
        $delete_submissions_query = "DELETE FROM assignment_submissions 
                                    WHERE assignment_id IN ($assignment_ids_string)";
        mysqli_query($conn, $delete_submissions_query);
        
        // Then delete assignments
        $delete_query = "DELETE FROM assignments 
                        WHERE id IN ($assignment_ids_string) AND teacher_id = $teacher_id";
        
        if (mysqli_query($conn, $delete_query)) {
            mysqli_commit($conn);
            echo json_encode([
                'success' => true, 
                'message' => 'Successfully deleted ' . count($assignment_ids_clean) . ' assignment(s).'
            ]);
        } else {
            throw new Exception("Error deleting assignments: " . mysqli_error($conn));
        }
        
    } catch (Exception $e) {
        mysqli_rollback($conn);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}
?>