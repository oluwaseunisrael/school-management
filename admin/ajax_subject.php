<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include '../config/conn.php';

// Set JSON header first
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access. Please log in.']);
    exit();
}

// Only handle POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit();
}

// Get admin info
$admin_id = $_SESSION['user_id'];
$admin_name = $_SESSION['user_name'];

$response = ['success' => false, 'message' => '', 'data' => []];

// Function to generate unique subject code
function generateUniqueSubjectCode($subject_name, $conn) {
    // Extract first letters of each word
    $words = preg_split('/\s+/', trim($subject_name));
    $code = '';
    
    foreach ($words as $word) {
        // Get first letter of each word
        $code .= strtoupper(substr($word, 0, 1));
    }
    
    // If code is too short, add more letters from first word
    if (strlen($code) < 3) {
        $first_word = preg_replace('/[^A-Za-z]/', '', $words[0]);
        $first_word = strtoupper($first_word);
        $needed_chars = 3 - strlen($code);
        $code .= substr($first_word, 1, $needed_chars);
    }
    
    // Ensure code is exactly 6 characters
    if (strlen($code) < 6) {
        // Pad with numbers from subject name
        $numbers = preg_replace('/[^0-9]/', '', $subject_name);
        if (!empty($numbers)) {
            $code .= substr($numbers, 0, 6 - strlen($code));
        }
        
        // If still less than 6, pad with 'X'
        if (strlen($code) < 6) {
            $code = str_pad($code, 6, 'X', STR_PAD_RIGHT);
        }
    } elseif (strlen($code) > 6) {
        $code = substr($code, 0, 6);
    }
    
    // Check for duplicates and generate unique code if needed
    $counter = 1;
    $original_code = $code;
    
    while (true) {
        $check_query = "SELECT id FROM subjects WHERE subject_code = '$code' AND status = 'active'";
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) === 0) {
            break; // Code is unique
        }
        
        // Append number to make it unique
        if ($counter < 10) {
            $code = substr($original_code, 0, 5) . $counter;
        } elseif ($counter < 100) {
            $code = substr($original_code, 0, 4) . $counter;
        } else {
            $code = substr($original_code, 0, 3) . $counter;
        }
        
        $counter++;
        
        // Safety break
        if ($counter > 999) {
            $code = $original_code . time(); // Use timestamp as fallback
            break;
        }
    }
    
    return $code;
}

// Function to check if table exists
function tableExists($conn, $table_name) {
    $result = mysqli_query($conn, "SHOW TABLES LIKE '$table_name'");
    return mysqli_num_rows($result) > 0;
}

// Function to check if column exists in table
function columnExists($conn, $table_name, $column_name) {
    $result = mysqli_query($conn, "SHOW COLUMNS FROM $table_name LIKE '$column_name'");
    return mysqli_num_rows($result) > 0;
}

// Function to get all tables that reference subjects
function getTablesReferencingSubjects($conn) {
    $tables = [];
    
    // Get all tables with subject_id column
    $query = "SELECT DISTINCT TABLE_NAME 
              FROM INFORMATION_SCHEMA.COLUMNS 
              WHERE TABLE_SCHEMA = DATABASE() 
              AND COLUMN_NAME = 'subject_id'
              AND TABLE_NAME != 'subjects'";
    
    $result = mysqli_query($conn, $query);
    while ($row = mysqli_fetch_assoc($result)) {
        $tables[] = $row['TABLE_NAME'];
    }
    
    return $tables;
}

// Function to count records in related tables
function countRelatedRecords($conn, $subject_id) {
    $counts = [];
    $tables = getTablesReferencingSubjects($conn);
    
    foreach ($tables as $table) {
        $count_query = "SELECT COUNT(*) as count FROM $table WHERE subject_id = '$subject_id'";
        $count_result = mysqli_query($conn, $count_query);
        if ($count_result) {
            $count_data = mysqli_fetch_assoc($count_result);
            if ($count_data['count'] > 0) {
                $counts[$table] = $count_data['count'];
            }
        }
    }
    
    return $counts;
}

try {
    if (!isset($_POST['action'])) {
        throw new Exception("No action specified");
    }

    $action = $_POST['action'];
    
    if ($action == 'add_subject') {
        // Validate required fields
        if (empty($_POST['subject_name'])) {
            throw new Exception("Subject name is required");
        }
        
        $subject_name = mysqli_real_escape_string($conn, trim($_POST['subject_name']));
        $description = mysqli_real_escape_string($conn, trim($_POST['description'] ?? ''));
        
        // Check if subject name already exists
        $check_query = "SELECT id FROM subjects WHERE subject_name = '$subject_name' AND status = 'active'";
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            throw new Exception("Subject name already exists");
        }
        
        // Generate unique subject code
        $subject_code = generateUniqueSubjectCode($subject_name, $conn);
        
        // Insert into database
        $sql = "INSERT INTO subjects (subject_code, subject_name, description, created_by) 
                VALUES ('$subject_code', '$subject_name', '$description', '$admin_id')";
        
        if (mysqli_query($conn, $sql)) {
            $subject_id = mysqli_insert_id($conn);
            $response['success'] = true;
            $response['message'] = "Subject added successfully!";
            $response['data']['subject_id'] = $subject_id;
            $response['data']['subject_name'] = $subject_name;
            $response['data']['subject_code'] = $subject_code;
            $response['data']['description'] = $description;
        } else {
            // Check for duplicate entry error
            if (strpos(mysqli_error($conn), 'Duplicate entry') !== false) {
                // Regenerate code and try again
                $subject_code = generateUniqueSubjectCode($subject_name . time(), $conn);
                $sql = "INSERT INTO subjects (subject_code, subject_name, description, created_by) 
                        VALUES ('$subject_code', '$subject_name', '$description', '$admin_id')";
                
                if (mysqli_query($conn, $sql)) {
                    $subject_id = mysqli_insert_id($conn);
                    $response['success'] = true;
                    $response['message'] = "Subject added successfully!";
                    $response['data']['subject_id'] = $subject_id;
                    $response['data']['subject_name'] = $subject_name;
                    $response['data']['subject_code'] = $subject_code;
                    $response['data']['description'] = $description;
                } else {
                    throw new Exception("Database error: " . mysqli_error($conn));
                }
            } else {
                throw new Exception("Database error: " . mysqli_error($conn));
            }
        }
    }
    elseif ($action == 'assign_teacher') {
        // Validate required fields
        if (empty($_POST['subject_id']) || empty($_POST['teacher_id'])) {
            throw new Exception("Please select both subject and teacher");
        }
        
        $subject_id = mysqli_real_escape_string($conn, $_POST['subject_id']);
        $teacher_id = mysqli_real_escape_string($conn, $_POST['teacher_id']);
        
        // Check if teacher is already assigned to this subject
        $check_query = "SELECT id FROM subject_teachers WHERE subject_id = '$subject_id' AND teacher_id = '$teacher_id'";
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            throw new Exception("This teacher is already assigned to this subject");
        }
        
        // Get subject name for response
        $subject_query = "SELECT subject_name FROM subjects WHERE id = '$subject_id'";
        $subject_result = mysqli_query($conn, $subject_query);
        $subject_data = mysqli_fetch_assoc($subject_result);
        
        // Get teacher name for response
        $teacher_query = "SELECT full_name FROM users WHERE id = '$teacher_id'";
        $teacher_result = mysqli_query($conn, $teacher_query);
        $teacher_data = mysqli_fetch_assoc($teacher_result);
        
        // Insert assignment
        $sql = "INSERT INTO subject_teachers (subject_id, teacher_id, assigned_by) 
                VALUES ('$subject_id', '$teacher_id', '$admin_id')";
        
        if (mysqli_query($conn, $sql)) {
            $assignment_id = mysqli_insert_id($conn);
            $assigned_date = date('Y-m-d H:i:s');
            
            $response['success'] = true;
            $response['message'] = "Teacher assigned to subject successfully!";
            $response['data']['assignment_id'] = $assignment_id;
            $response['data']['subject_name'] = $subject_data['subject_name'] ?? '';
            $response['data']['teacher_name'] = $teacher_data['full_name'] ?? '';
            $response['data']['assigned_date'] = $assigned_date;
        } else {
            throw new Exception("Database error: " . mysqli_error($conn));
        }
    }
    elseif ($action == 'edit_subject') {
        if (empty($_POST['subject_id']) || empty($_POST['subject_name'])) {
            throw new Exception("Subject ID and name are required");
        }
        
        $subject_id = mysqli_real_escape_string($conn, $_POST['subject_id']);
        $subject_name = mysqli_real_escape_string($conn, trim($_POST['subject_name']));
        $description = mysqli_real_escape_string($conn, trim($_POST['description'] ?? ''));
        
        // Check if subject name already exists (excluding current subject)
        $check_query = "SELECT id FROM subjects WHERE subject_name = '$subject_name' AND id != '$subject_id' AND status = 'active'";
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            throw new Exception("Subject name already exists");
        }
        
        // Get current subject code (we don't change the code when editing)
        $current_query = "SELECT subject_code FROM subjects WHERE id = '$subject_id'";
        $current_result = mysqli_query($conn, $current_query);
        $current_data = mysqli_fetch_assoc($current_result);
        $subject_code = $current_data['subject_code'];
        
        // Update subject
        $sql = "UPDATE subjects SET subject_name = '$subject_name', description = '$description' WHERE id = '$subject_id'";
        
        if (mysqli_query($conn, $sql)) {
            $response['success'] = true;
            $response['message'] = "Subject updated successfully!";
            $response['data']['subject_id'] = $subject_id;
            $response['data']['subject_name'] = $subject_name;
            $response['data']['subject_code'] = $subject_code;
            $response['data']['description'] = $description;
        } else {
            throw new Exception("Database error: " . mysqli_error($conn));
        }
    }
    elseif ($action == 'delete_subject') {
        if (empty($_POST['subject_id'])) {
            throw new Exception("Subject ID is required");
        }
        
        $subject_id = mysqli_real_escape_string($conn, $_POST['subject_id']);
        
        // Start transaction
        mysqli_begin_transaction($conn);
        
        try {
            // 1. Get subject details for logging
            $subject_query = "SELECT subject_name, subject_code FROM subjects WHERE id = '$subject_id'";
            $subject_result = mysqli_query($conn, $subject_query);
            
            if (mysqli_num_rows($subject_result) === 0) {
                throw new Exception("Subject not found");
            }
            
            $subject_data = mysqli_fetch_assoc($subject_result);
            $subject_name = $subject_data['subject_name'] ?? '';
            $subject_code = $subject_data['subject_code'] ?? '';
            
            // 2. Get all tables that reference subjects
            $referencing_tables = getTablesReferencingSubjects($conn);
            
            // 3. TEMPORARILY DISABLE FOREIGN KEY CHECKS
            mysqli_query($conn, "SET FOREIGN_KEY_CHECKS = 0");
            
            // 4. Delete from all referencing tables
            $deleted_from = [];
            
            foreach ($referencing_tables as $table) {
                $delete_sql = "DELETE FROM $table WHERE subject_id = '$subject_id'";
                if (mysqli_query($conn, $delete_sql)) {
                    $affected_rows = mysqli_affected_rows($conn);
                    if ($affected_rows > 0) {
                        $deleted_from[$table] = $affected_rows;
                    }
                }
            }
            
            // 5. Delete the subject itself
            $delete_subject_sql = "DELETE FROM subjects WHERE id = '$subject_id'";
            if (!mysqli_query($conn, $delete_subject_sql)) {
                throw new Exception("Failed to delete subject: " . mysqli_error($conn));
            }
            
            // 6. RE-ENABLE FOREIGN KEY CHECKS
            mysqli_query($conn, "SET FOREIGN_KEY_CHECKS = 1");
            
            // 7. Commit transaction
            mysqli_commit($conn);
            
            // 8. Prepare success message
            $message = "✅ Subject '$subject_name' (Code: $subject_code) has been permanently deleted!";
            
            if (!empty($deleted_from)) {
                $message .= "\n\nThe following related records were also deleted:";
                foreach ($deleted_from as $table => $count) {
                    $message .= "\n• $table: $count record(s)";
                }
            } else {
                $message .= "\n\nNo related records were found to delete.";
            }
            
            $response['success'] = true;
            $response['message'] = $message;
            $response['data']['subject_name'] = $subject_name;
            $response['data']['subject_code'] = $subject_code;
            $response['data']['deleted_from'] = $deleted_from;
            
            // 9. Log the deletion
            error_log("Subject deleted - ID: $subject_id, Name: $subject_name, Code: $subject_code, Deleted by: $admin_name");
            
        } catch (Exception $e) {
            // Make sure to re-enable foreign key checks even on error
            mysqli_query($conn, "SET FOREIGN_KEY_CHECKS = 1");
            
            // Rollback transaction on error
            mysqli_rollback($conn);
            throw new Exception("Deletion failed: " . $e->getMessage());
        }
    }
    elseif ($action == 'delete_assignment') {
        if (empty($_POST['assignment_id'])) {
            throw new Exception("Assignment ID is required");
        }
        
        $assignment_id = mysqli_real_escape_string($conn, $_POST['assignment_id']);
        
        // Get assignment details before deletion for logging
        $assignment_query = "SELECT st.id, s.subject_name, u.full_name as teacher_name 
                             FROM subject_teachers st 
                             JOIN subjects s ON st.subject_id = s.id 
                             JOIN users u ON st.teacher_id = u.id 
                             WHERE st.id = '$assignment_id'";
        $assignment_result = mysqli_query($conn, $assignment_query);
        $assignment_data = mysqli_fetch_assoc($assignment_result);
        $subject_name = $assignment_data['subject_name'] ?? '';
        $teacher_name = $assignment_data['teacher_name'] ?? '';
        
        // Delete assignment
        $sql = "DELETE FROM subject_teachers WHERE id = '$assignment_id'";
        
        if (mysqli_query($conn, $sql)) {
            $response['success'] = true;
            $response['message'] = "Teacher '$teacher_name' has been removed from subject '$subject_name'!";
        } else {
            throw new Exception("Database error: " . mysqli_error($conn));
        }
    }
    else {
        throw new Exception("Unknown action: " . $action);
    }
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    error_log("Subject AJAX Error: " . $e->getMessage());
}

echo json_encode($response);
exit();
?>