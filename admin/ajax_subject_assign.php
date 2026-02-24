<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include '../config/conn.php';

// Set JSON header
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access. Please log in.']);
    exit();
}

$admin_id = $_SESSION['user_id'];

try {
    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    
    if (empty($action)) {
        throw new Exception("No action specified");
    }
    
    switch ($action) {
        case 'assign_multiple_subjects_to_all_terms':
            assignMultipleSubjectsToAllTerms($conn);
            break;
            
        case 'update_subject_teacher':
            updateSubjectTeacher($conn);
            break;
            
        case 'delete_subject_from_all_terms':
            deleteSubjectFromAllTerms($conn);
            break;
            
        case 'bulk_delete_subjects':
            bulkDeleteSubjects($conn);
            break;
            
        default:
            throw new Exception("Unknown action: " . $action);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

function assignMultipleSubjectsToAllTerms($conn) {
    global $admin_id;
    
    $class_id = intval($_POST['class_id'] ?? 0);
    $section_id = intval($_POST['section_id'] ?? 0);
    $teacher_id = !empty($_POST['teacher_id']) ? intval($_POST['teacher_id']) : 'NULL';
    $subjects = json_decode($_POST['subjects'] ?? '[]', true);
    
    if (!$class_id || !$section_id || empty($subjects)) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        return;
    }
    
    // Get all terms
    $terms_query = "SELECT id FROM terms";
    $terms_result = mysqli_query($conn, $terms_query);
    $terms = [];
    while($term = mysqli_fetch_assoc($terms_result)) {
        $terms[] = $term['id'];
    }
    
    if (empty($terms)) {
        echo json_encode(['success' => false, 'message' => 'No terms found. Please create terms first.']);
        return;
    }
    
    $success_count = 0;
    $skipped_count = 0;
    $subject_names = [];
    
    // Get subject names for response
    $subject_ids = implode(',', array_map('intval', $subjects));
    $names_query = "SELECT id, subject_name FROM subjects WHERE id IN ($subject_ids)";
    $names_result = mysqli_query($conn, $names_query);
    while($row = mysqli_fetch_assoc($names_result)) {
        $subject_names[$row['id']] = $row['subject_name'];
    }
    
    mysqli_begin_transaction($conn);
    
    try {
        foreach($subjects as $subject_id) {
            $subject_id = intval($subject_id);
            
            foreach($terms as $term_id) {
                // Check if exists
                $check_query = "SELECT id FROM class_schedules 
                               WHERE class_id = $class_id 
                               AND section_id = $section_id 
                               AND subject_id = $subject_id 
                               AND term_id = $term_id";
                $check_result = mysqli_query($conn, $check_query);
                
                if (mysqli_num_rows($check_result) == 0) {
                    $teacher_value = ($teacher_id === 'NULL') ? 'NULL' : $teacher_id;
                    $insert_query = "INSERT INTO class_schedules 
                                    (class_id, section_id, subject_id, teacher_id, term_id, created_by, created_at) 
                                    VALUES ($class_id, $section_id, $subject_id, $teacher_value, $term_id, $admin_id, NOW())";
                    
                    if (mysqli_query($conn, $insert_query)) {
                        $success_count++;
                    }
                } else {
                    $skipped_count++;
                }
            }
        }
        
        mysqli_commit($conn);
        
        $subject_list = array_slice(array_values($subject_names), 0, 3);
        $subject_text = implode(', ', $subject_list);
        if (count($subject_names) > 3) {
            $subject_text .= ' and ' . (count($subject_names) - 3) . ' more';
        }
        
        $message = "✅ Successfully assigned <strong>" . count($subject_names) . " subjects</strong> to all " . count($terms) . " terms.<br>";
        $message .= "<strong>Subjects:</strong> " . $subject_text;
        
        if ($skipped_count > 0) {
            $message .= "<br><span class='text-yellow-600'>⚠️ $skipped_count existing assignments were skipped</span>";
        }
        
        echo json_encode([
            'success' => true,
            'message' => $message
        ]);
        
    } catch (Exception $e) {
        mysqli_rollback($conn);
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function updateSubjectTeacher($conn) {
    $class_id = intval($_POST['class_id'] ?? 0);
    $section_id = intval($_POST['section_id'] ?? 0);
    $subject_id = intval($_POST['subject_id'] ?? 0);
    $teacher_id = !empty($_POST['teacher_id']) ? intval($_POST['teacher_id']) : 'NULL';
    
    if (!$class_id || !$section_id || !$subject_id) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        return;
    }
    
    $teacher_value = ($teacher_id === 'NULL') ? 'NULL' : $teacher_id;
    $update_query = "UPDATE class_schedules 
                    SET teacher_id = $teacher_value 
                    WHERE class_id = $class_id 
                    AND section_id = $section_id 
                    AND subject_id = $subject_id";
    
    if (mysqli_query($conn, $update_query)) {
        $affected = mysqli_affected_rows($conn);
        
        // Get teacher name for response
        $teacher_name = 'No Teacher';
        if ($teacher_id !== 'NULL') {
            $teacher_query = "SELECT full_name FROM users WHERE id = $teacher_id";
            $teacher_result = mysqli_query($conn, $teacher_query);
            if ($row = mysqli_fetch_assoc($teacher_result)) {
                $teacher_name = $row['full_name'];
            }
        }
        
        echo json_encode([
            'success' => true,
            'message' => "Teacher updated to <strong>$teacher_name</strong> for <strong>$affected term(s)</strong>"
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Update failed: ' . mysqli_error($conn)]);
    }
}

function deleteSubjectFromAllTerms($conn) {
    $class_id = intval($_POST['class_id'] ?? 0);
    $section_id = intval($_POST['section_id'] ?? 0);
    $subject_id = intval($_POST['subject_id'] ?? 0);
    
    if (!$class_id || !$section_id || !$subject_id) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        return;
    }
    
    $delete_query = "DELETE FROM class_schedules 
                    WHERE class_id = $class_id 
                    AND section_id = $section_id 
                    AND subject_id = $subject_id";
    
    if (mysqli_query($conn, $delete_query)) {
        $affected = mysqli_affected_rows($conn);
        
        echo json_encode([
            'success' => true,
            'message' => "Successfully removed subject from <strong>$affected term(s)</strong>"
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Delete failed: ' . mysqli_error($conn)]);
    }
}

function bulkDeleteSubjects($conn) {
    $assignment_ids = json_decode($_POST['assignment_ids'] ?? '[]', true);
    
    if (empty($assignment_ids)) {
        echo json_encode(['success' => false, 'message' => 'No assignments selected']);
        return;
    }
    
    $ids = implode(',', array_map('intval', $assignment_ids));
    $delete_query = "DELETE FROM class_schedules WHERE id IN ($ids)";
    
    if (mysqli_query($conn, $delete_query)) {
        $deleted = mysqli_affected_rows($conn);
        echo json_encode([
            'success' => true,
            'message' => "Successfully deleted <strong>$deleted assignments</strong>"
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Delete failed: ' . mysqli_error($conn)]);
    }
}
?>