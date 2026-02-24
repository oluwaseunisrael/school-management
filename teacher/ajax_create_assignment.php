<?php
session_start();

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Log errors to a file
ini_set('log_errors', 1);
ini_set('error_log', '../logs/php_errors.log');

include '../config/conn.php';

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'teacher') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Log the incoming request for debugging
error_log("AJAX Request - Action: " . ($_POST['action'] ?? $_GET['action'] ?? 'none'));
error_log("POST data: " . print_r($_POST, true));
error_log("FILES data: " . print_r($_FILES, true));

$teacher_id = $_SESSION['user_id'];

// Handle different actions
$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'get_teacher_data':
        getTeacherData($conn, $teacher_id);
        break;
    case 'create_assignment':
        createAssignment($conn, $teacher_id);
        break;
    case 'get_recent_assignments':
        getRecentAssignments($conn, $teacher_id);
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

function getTeacherData($conn, $teacher_id) {
    // Get teacher's classes and subjects with sections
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
              ORDER BY c.class_name, sec.section_name, s.subject_name";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $teacher_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $classes = [];
    $subjects = [];
    
    while ($row = $result->fetch_assoc()) {
        // Add class-section combination
        $class_key = $row['class_id'] . '_' . $row['section_id'];
        if (!isset($classes[$class_key])) {
            $classes[$class_key] = [
                'id' => $class_key,
                'class_name' => $row['class_name'],
                'section_name' => $row['section_name'],
                'class_id' => $row['class_id'],
                'section_id' => $row['section_id']
            ];
        }
        
        // Add subjects
        if (!isset($subjects[$row['subject_id']])) {
            $subjects[$row['subject_id']] = [
                'id' => $row['subject_id'],
                'subject_name' => $row['subject_name']
            ];
        }
    }
    
    $stmt->close();
    
    echo json_encode([
        'success' => true,
        'classes' => array_values($classes),
        'subjects' => array_values($subjects)
    ]);
}

function createAssignment($conn, $teacher_id) {
    // Validate required fields
    $required_fields = ['class_id', 'section_id', 'subject_id', 'title', 'due_date'];
    foreach ($required_fields as $field) {
        if (empty($_POST[$field])) {
            echo json_encode(['success' => false, 'message' => "Please fill in all required fields: $field is missing"]);
            return;
        }
    }
    
    // Extract and sanitize data
    $class_id = intval($_POST['class_id']);
    $section_id = intval($_POST['section_id']);
    $subject_id = intval($_POST['subject_id']);
    $title = trim($_POST['title']);
    $description = trim($_POST['description'] ?? '');
    $due_date = $_POST['due_date'];
    $max_marks = !empty($_POST['max_marks']) ? floatval($_POST['max_marks']) : null;
    
    // Validate class/section belongs to teacher
    $check_query = "SELECT cs.id 
                    FROM class_schedules cs
                    WHERE cs.teacher_id = ? 
                    AND cs.class_id = ? 
                    AND cs.section_id = ?
                    AND cs.subject_id = ?";
    $check_stmt = $conn->prepare($check_query);
    $check_stmt->bind_param("iiii", $teacher_id, $class_id, $section_id, $subject_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'You are not assigned to teach this class/subject combination']);
        $check_stmt->close();
        return;
    }
    $check_stmt->close();
    
    // Handle file upload
    $file_path = null;
    if (isset($_FILES['assignment_file']) && $_FILES['assignment_file']['error'] === UPLOAD_ERR_OK) {
        $allowed_types = [
            'application/pdf' => 'pdf',
            'application/msword' => 'doc',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            'text/plain' => 'txt',
            'image/jpeg' => 'jpg',
            'image/jpg' => 'jpg',
            'image/png' => 'png'
        ];
        
        $max_size = 5 * 1024 * 1024; // 5MB
        $file = $_FILES['assignment_file'];
        
        // Check file type
        if (!isset($allowed_types[$file['type']])) {
            echo json_encode(['success' => false, 'message' => 'Invalid file type. Allowed: PDF, DOC, DOCX, TXT, JPG, PNG']);
            return;
        }
        
        // Check file size
        if ($file['size'] > $max_size) {
            echo json_encode(['success' => false, 'message' => 'File size must be less than 5MB']);
            return;
        }
        
        // Generate unique filename
        $file_ext = $allowed_types[$file['type']];
        $filename = 'assignment_' . time() . '_' . uniqid() . '.' . $file_ext;
        $upload_dir = '../uploads/assignments/';
        
        // Create directory if it doesn't exist
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_path = $upload_dir . $filename;
        
        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $file_path)) {
            echo json_encode(['success' => false, 'message' => 'Failed to upload file']);
            return;
        }
        
        // Store relative path
        $file_path = 'uploads/assignments/' . $filename;
    }
    
    // Insert assignment into database
    $query = "INSERT INTO assignments 
              (teacher_id, class_id, section_id, subject_id, title, description, 
               due_date, max_marks, file_path, created_at) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("iiiisssss", 
        $teacher_id, 
        $class_id, 
        $section_id, 
        $subject_id, 
        $title, 
        $description, 
        $due_date, 
        $max_marks, 
        $file_path
    );
    
    if ($stmt->execute()) {
        $assignment_id = $stmt->insert_id;
        
        // Log activity (optional)
        logActivity($conn, $teacher_id, "Created assignment: $title for Class $class_id, Section $section_id");
        
        echo json_encode([
            'success' => true, 
            'message' => 'Assignment created successfully!',
            'assignment_id' => $assignment_id
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error creating assignment: ' . $conn->error]);
    }
    
    $stmt->close();
}

function getRecentAssignments($conn, $teacher_id) {
    $query = "SELECT a.*, 
                     c.class_name, 
                     sec.section_name,
                     s.subject_name,
                     COUNT(DISTINCT sub.id) as submitted_count
              FROM assignments a
              JOIN classes c ON a.class_id = c.id
              JOIN sections sec ON a.section_id = sec.id
              JOIN subjects s ON a.subject_id = s.id
              LEFT JOIN assignment_submissions sub ON a.id = sub.assignment_id
              WHERE a.teacher_id = ?
              GROUP BY a.id
              ORDER BY a.created_at DESC
              LIMIT 10";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $teacher_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $html = '';
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            // Format date
            $due_date = date('M d, Y h:i A', strtotime($row['due_date']));
            $created_date = date('M d, Y', strtotime($row['created_at']));
            
            // Determine status
            $current_time = time();
            $due_time = strtotime($row['due_date']);
            
            if ($due_time < $current_time) {
                $status_class = 'bg-red-100 text-red-800';
                $status_text = 'Past Due';
            } else {
                $status_class = 'bg-green-100 text-green-800';
                $status_text = 'Active';
            }
            
            // File indicator
            $file_html = $row['file_path'] 
                ? '<a href="../' . htmlspecialchars($row['file_path']) . '" target="_blank" class="text-blue-600 hover:text-blue-800"><i class="fas fa-paperclip"></i> Has File</a>'
                : '<span class="text-gray-500"><i class="far fa-paperclip"></i> No File</span>';
            
            // Max marks
            $marks_html = $row['max_marks'] 
                ? '<span class="text-purple-600"><i class="fas fa-star"></i> ' . number_format($row['max_marks'], 1) . ' marks</span>'
                : '<span class="text-gray-500">No marks</span>';
            
            $html .= '
            <div class="bg-gray-50 p-4 rounded-lg mb-3 hover:bg-gray-100 transition duration-150 border border-gray-200">
                <div class="flex justify-between items-start">
                    <div class="flex-1">
                        <h4 class="font-semibold text-lg text-gray-800 mb-1">' . htmlspecialchars($row['title']) . '</h4>
                        <div class="flex flex-wrap gap-4 text-sm text-gray-600 mb-2">
                            <span class="inline-flex items-center"><i class="fas fa-graduation-cap mr-1"></i> ' . htmlspecialchars($row['class_name']) . '</span>
                            <span class="inline-flex items-center"><i class="fas fa-layer-group mr-1"></i> ' . htmlspecialchars($row['section_name']) . '</span>
                            <span class="inline-flex items-center"><i class="fas fa-book mr-1"></i> ' . htmlspecialchars($row['subject_name']) . '</span>
                        </div>
                        <div class="flex flex-wrap gap-4 text-sm mb-2">
                            <span class="inline-flex items-center"><i class="far fa-calendar-alt mr-1"></i> Due: ' . $due_date . '</span>
                            <span class="inline-flex items-center">' . $marks_html . '</span>
                            <span class="inline-flex items-center">' . $file_html . '</span>
                        </div>';
            
            if (!empty($row['description'])) {
                $html .= '<p class="text-gray-700 text-sm mb-2">' . nl2br(htmlspecialchars(substr($row['description'], 0, 150))) . 
                        (strlen($row['description']) > 150 ? '...' : '') . '</p>';
            }
            
            $html .= '
                        <div class="flex items-center text-sm text-gray-500">
                            <i class="fas fa-upload mr-1"></i>
                            <span>Submissions: ' . $row['submitted_count'] . '</span>
                        </div>
                    </div>
                    <div class="ml-4 text-right">
                        <span class="px-3 py-1 rounded-full text-xs font-medium ' . $status_class . '">
                            ' . $status_text . '
                        </span>
                        <p class="text-xs text-gray-500 mt-2">Created: ' . $created_date . '</p>
                    </div>
                </div>
            </div>';
        }
    } else {
        $html = '
        <div class="text-center py-12 border-2 border-dashed border-gray-300 rounded-lg">
            <div class="text-blue-400 text-5xl mb-4">
                <i class="fas fa-tasks"></i>
            </div>
            <h3 class="text-lg font-medium text-gray-600 mb-2">No Assignments Yet</h3>
            <p class="text-gray-500">Create your first assignment using the form above!</p>
        </div>';
    }
    
    $stmt->close();
    
    echo json_encode([
        'success' => true,
        'html' => $html
    ]);
}

function logActivity($conn, $teacher_id, $activity) {
    // Optional: Log activity to database
    $query = "INSERT INTO activity_logs (user_id, user_type, activity, created_at) 
              VALUES (?, 'teacher', ?, NOW())";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("is", $teacher_id, $activity);
    $stmt->execute();
    $stmt->close();
}
?>