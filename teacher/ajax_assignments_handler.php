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

if ($action === 'get_teacher_data') {
    getTeacherData($conn, $teacher_id);
} elseif ($action === 'get_assignments') {
    getAssignments($conn, $teacher_id);
} elseif ($action === 'delete_assignment') {
    deleteAssignment($conn, $teacher_id);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}

function getTeacherData($conn, $teacher_id) {
    // Get teacher's classes and subjects
    $query = "SELECT DISTINCT 
                c.id as class_id, 
                c.class_name,
                s.id as subject_id,
                s.subject_name,
                sec.id as section_id,
                sec.section_name
              FROM class_schedules cs
              JOIN classes c ON cs.class_id = c.id
              JOIN subjects s ON cs.subject_id = s.id
              JOIN sections sec ON cs.section_id = sec.id
              WHERE cs.teacher_id = ?
              AND c.status = 'active'
              AND s.status = 'active'
              AND sec.status = 'active'
              ORDER BY c.class_name, s.subject_name";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $teacher_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $classes = [];
    $subjects = [];
    $sections = [];
    
    while ($row = $result->fetch_assoc()) {
        if (!isset($classes[$row['class_id']])) {
            $classes[$row['class_id']] = [
                'id' => $row['class_id'],
                'name' => $row['class_name']
            ];
        }
        
        if (!isset($subjects[$row['subject_id']])) {
            $subjects[$row['subject_id']] = [
                'id' => $row['subject_id'],
                'name' => $row['subject_name']
            ];
        }
        
        if (!isset($sections[$row['section_id']])) {
            $sections[$row['section_id']] = [
                'id' => $row['section_id'],
                'name' => $row['section_name'],
                'class_id' => $row['class_id']
            ];
        }
    }
    
    $stmt->close();
    
    echo json_encode([
        'success' => true,
        'classes' => array_values($classes),
        'subjects' => array_values($subjects),
        'sections' => array_values($sections)
    ]);
}

function getAssignments($conn, $teacher_id) {
    $class_id = $_GET['class_id'] ?? 0;
    $section_id = $_GET['section_id'] ?? 0;
    $subject_id = $_GET['subject_id'] ?? 0;
    $status = $_GET['status'] ?? 'all';
    $search = $_GET['search'] ?? '';
    
    // Build WHERE clause
    $where_conditions = ["a.teacher_id = ?"];
    $params = [$teacher_id];
    $types = "i";
    
    if ($class_id > 0) {
        $where_conditions[] = "a.class_id = ?";
        $params[] = $class_id;
        $types .= "i";
    }
    
    if ($section_id > 0) {
        $where_conditions[] = "a.section_id = ?";
        $params[] = $section_id;
        $types .= "i";
    }
    
    if ($subject_id > 0) {
        $where_conditions[] = "a.subject_id = ?";
        $params[] = $subject_id;
        $types .= "i";
    }
    
    if (!empty($search)) {
        $where_conditions[] = "(a.title LIKE ? OR a.description LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $types .= "ss";
    }
    
    // Status filtering
    $current_date = date('Y-m-d H:i:s');
    if ($status === 'active') {
        $where_conditions[] = "a.due_date >= ?";
        $params[] = $current_date;
        $types .= "s";
    } elseif ($status === 'past_due') {
        $where_conditions[] = "a.due_date < ?";
        $params[] = $current_date;
        $types .= "s";
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    // Get assignments
    $query = "SELECT a.*, 
                     c.class_name, 
                     sec.section_name,
                     s.subject_name,
                     COUNT(DISTINCT sub.id) as submitted_count,
                     (SELECT COUNT(*) FROM students st WHERE st.class = a.class_id AND st.section = a.section_id) as total_students
              FROM assignments a
              JOIN classes c ON a.class_id = c.id
              JOIN sections sec ON a.section_id = sec.id
              JOIN subjects s ON a.subject_id = s.id
              LEFT JOIN assignment_submissions sub ON a.id = sub.assignment_id
              WHERE $where_clause
              GROUP BY a.id
              ORDER BY a.created_at DESC
              LIMIT 50";
    
    $stmt = $conn->prepare($query);
    
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    $assignments = [];
    while ($row = $result->fetch_assoc()) {
        // Determine status
        $due_date = strtotime($row['due_date']);
        $current_time = time();
        
        if ($due_date < $current_time) {
            $row['status'] = 'past_due';
        } elseif ($due_date > $current_time) {
            $row['status'] = 'active';
        } else {
            $row['status'] = 'active';
        }
        
        $assignments[] = $row;
    }
    
    $stmt->close();
    
    // Get statistics
    $stats = getAssignmentStats($conn, $teacher_id);
    
    echo json_encode([
        'success' => true,
        'assignments' => $assignments,
        'stats' => $stats
    ]);
}

function getAssignmentStats($conn, $teacher_id) {
    $query = "SELECT 
                COUNT(*) as total_assignments,
                SUM(CASE WHEN due_date >= NOW() THEN 1 ELSE 0 END) as active_assignments,
                SUM(CASE WHEN due_date < NOW() THEN 1 ELSE 0 END) as past_due_assignments
              FROM assignments 
              WHERE teacher_id = ?";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $teacher_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats = $result->fetch_assoc();
    $stmt->close();
    
    return $stats;
}

function deleteAssignment($conn, $teacher_id) {
    $assignment_id = $_POST['assignment_id'] ?? 0;
    
    if ($assignment_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid assignment ID']);
        return;
    }
    
    // Verify assignment belongs to teacher
    $check_query = "SELECT id FROM assignments WHERE id = ? AND teacher_id = ?";
    $check_stmt = $conn->prepare($check_query);
    $check_stmt->bind_param("ii", $assignment_id, $teacher_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Assignment not found or unauthorized']);
        $check_stmt->close();
        return;
    }
    $check_stmt->close();
    
    // Delete assignment
    $delete_query = "DELETE FROM assignments WHERE id = ?";
    $delete_stmt = $conn->prepare($delete_query);
    $delete_stmt->bind_param("i", $assignment_id);
    
    if ($delete_stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Assignment deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error deleting assignment: ' . $conn->error]);
    }
    
    $delete_stmt->close();
}
?>