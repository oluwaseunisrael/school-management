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

// Handle both POST and GET requests for different actions
$response = ['success' => false, 'message' => '', 'data' => []];

// Get admin info
$admin_id = $_SESSION['user_id'];
$admin_name = $_SESSION['user_name'];

try {
    if (!isset($_REQUEST['action'])) {
        throw new Exception("No action specified");
    }

    $action = $_REQUEST['action'];
    
    if ($action == 'add_time_slot') {
        // Validate required fields
        if (empty($_POST['start_time']) || empty($_POST['end_time'])) {
            throw new Exception("Start time and end time are required");
        }
        
        $start_time = mysqli_real_escape_string($conn, $_POST['start_time']);
        $end_time = mysqli_real_escape_string($conn, $_POST['end_time']);
        $period_name = mysqli_real_escape_string($conn, $_POST['period_name'] ?? '');
        
        // Check for time slot overlaps
        $check_query = "SELECT id FROM time_slots WHERE 
                      (start_time <= '$start_time' AND end_time > '$start_time') OR
                      (start_time < '$end_time' AND end_time >= '$end_time') OR
                      ('$start_time' <= start_time AND '$end_time' > start_time)";
        
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            throw new Exception("Time slot overlaps with an existing time slot");
        }
        
        // Insert into database
        $sql = "INSERT INTO time_slots (period_name, start_time, end_time, created_by) 
                VALUES ('$period_name', '$start_time', '$end_time', '$admin_id')";
        
        if (mysqli_query($conn, $sql)) {
            $time_slot_id = mysqli_insert_id($conn);
            $response['success'] = true;
            $response['message'] = "Time slot added successfully! (Added by " . $admin_name . " at " . date('Y-m-d H:i:s') . ")";
            $response['data']['time_slot_id'] = $time_slot_id;
            $response['data']['period_name'] = $period_name;
            $response['data']['start_time'] = $start_time;
            $response['data']['end_time'] = $end_time;
        } else {
            throw new Exception("Database error: " . mysqli_error($conn));
        }
    }
    elseif ($action == 'assign_schedule') {
        // Validate required fields
        $required_fields = ['class_id', 'section_id', 'subject_id', 'teacher_id', 'time_slot_id', 'day_of_week', 'term_id'];
        $missing_fields = [];
        
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                $missing_fields[] = $field;
            }
        }
        
        if (!empty($missing_fields)) {
            throw new Exception("Please fill in all required fields: " . implode(', ', $missing_fields));
        }
        
        $class_id = mysqli_real_escape_string($conn, $_POST['class_id']);
        $section_id = mysqli_real_escape_string($conn, $_POST['section_id']);
        $subject_id = mysqli_real_escape_string($conn, $_POST['subject_id']);
        $teacher_id = mysqli_real_escape_string($conn, $_POST['teacher_id']);
        $time_slot_id = mysqli_real_escape_string($conn, $_POST['time_slot_id']);
        $day_of_week = mysqli_real_escape_string($conn, $_POST['day_of_week']);
        $term_id = mysqli_real_escape_string($conn, $_POST['term_id']);
        
        // Get term information
        $term_query = "SELECT term_name, academic_year FROM terms WHERE id = '$term_id'";
        $term_result = mysqli_query($conn, $term_query);
        $term_data = mysqli_fetch_assoc($term_result);
        
        if (!$term_data) {
            throw new Exception("Invalid term selected");
        }
        
        $academic_year = $term_data['academic_year'];
        
        // Check if time slot is already assigned to this class-section-term
        $check_query = "SELECT id FROM class_schedules 
                       WHERE class_id = '$class_id' 
                       AND section_id = '$section_id' 
                       AND time_slot_id = '$time_slot_id' 
                       AND day_of_week = '$day_of_week'
                       AND term_id = '$term_id'";
        
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            throw new Exception("This time slot is already assigned to this class-section on the selected day for this term");
        }
        
        // Check if teacher is already assigned to another class at this time for the same term
        $teacher_check = "SELECT id FROM class_schedules 
                         WHERE teacher_id = '$teacher_id' 
                         AND time_slot_id = '$time_slot_id' 
                         AND day_of_week = '$day_of_week'
                         AND term_id = '$term_id'";
        
        $teacher_result = mysqli_query($conn, $teacher_check);
        
        if (mysqli_num_rows($teacher_result) > 0) {
            throw new Exception("This teacher is already assigned to another class at this time for the same term");
        }
        
        // Check if subject is already assigned to this class-section on the same day for this term
        $subject_check = "SELECT id FROM class_schedules 
                         WHERE class_id = '$class_id' 
                         AND section_id = '$section_id' 
                         AND subject_id = '$subject_id' 
                         AND day_of_week = '$day_of_week'
                         AND term_id = '$term_id'";
        
        $subject_result = mysqli_query($conn, $subject_check);
        
        if (mysqli_num_rows($subject_result) > 0) {
            throw new Exception("This subject is already assigned to this class-section on the selected day for this term");
        }
        
        // Insert schedule with term information
        $sql = "INSERT INTO class_schedules 
                (class_id, section_id, subject_id, teacher_id, time_slot_id, day_of_week, term_id, academic_year, created_by) 
                VALUES ('$class_id', '$section_id', '$subject_id', '$teacher_id', 
                        '$time_slot_id', '$day_of_week', '$term_id', '$academic_year', '$admin_id')";
        
        if (mysqli_query($conn, $sql)) {
            $schedule_id = mysqli_insert_id($conn);
            $response['success'] = true;
            $response['message'] = "Class schedule assigned successfully for " . $term_data['term_name'] . " - " . $academic_year . "!";
            $response['data']['schedule_id'] = $schedule_id;
        } else {
            throw new Exception("Database error: " . mysqli_error($conn));
        }
    }
    elseif ($action == 'edit_time_slot') {
        if (empty($_POST['time_slot_id']) || empty($_POST['start_time']) || empty($_POST['end_time'])) {
            throw new Exception("Time slot ID, start time and end time are required");
        }
        
        $time_slot_id = mysqli_real_escape_string($conn, $_POST['time_slot_id']);
        $start_time = mysqli_real_escape_string($conn, $_POST['start_time']);
        $end_time = mysqli_real_escape_string($conn, $_POST['end_time']);
        $period_name = mysqli_real_escape_string($conn, $_POST['period_name'] ?? '');
        
        // Check for time slot overlaps (excluding current time slot)
        $check_query = "SELECT id FROM time_slots WHERE 
                      id != '$time_slot_id' AND
                      ((start_time <= '$start_time' AND end_time > '$start_time') OR
                      (start_time < '$end_time' AND end_time >= '$end_time') OR
                      ('$start_time' <= start_time AND '$end_time' > start_time))";
        
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            throw new Exception("Time slot overlaps with an existing time slot");
        }
        
        // Update time slot
        $sql = "UPDATE time_slots SET 
                period_name = '$period_name', 
                start_time = '$start_time', 
                end_time = '$end_time' 
                WHERE id = '$time_slot_id'";
        
        if (mysqli_query($conn, $sql)) {
            $response['success'] = true;
            $response['message'] = "Time slot updated successfully!";
            $response['data']['time_slot_id'] = $time_slot_id;
        } else {
            throw new Exception("Database error: " . mysqli_error($conn));
        }
    }
    elseif ($action == 'delete_time_slot') {
        if (empty($_POST['time_slot_id'])) {
            throw new Exception("Time slot ID is required");
        }
        
        $time_slot_id = mysqli_real_escape_string($conn, $_POST['time_slot_id']);
        
        // Check if time slot has class assignments
        $check_assignments = "SELECT id FROM class_schedules WHERE time_slot_id = '$time_slot_id'";
        $assignment_result = mysqli_query($conn, $check_assignments);
        
        if (mysqli_num_rows($assignment_result) > 0) {
            throw new Exception("Cannot delete time slot. It has class assignments.");
        }
        
        // Delete time slot (soft delete by setting status to inactive)
        $sql = "UPDATE time_slots SET status = 'inactive' WHERE id = '$time_slot_id'";
        
        if (mysqli_query($conn, $sql)) {
            $response['success'] = true;
            $response['message'] = "Time slot deleted successfully!";
        } else {
            throw new Exception("Database error: " . mysqli_error($conn));
        }
    }
    elseif ($action == 'delete_schedule') {
        if (empty($_POST['schedule_id'])) {
            throw new Exception("Schedule ID is required");
        }
        
        $schedule_id = mysqli_real_escape_string($conn, $_POST['schedule_id']);
        
        // Delete schedule
        $sql = "DELETE FROM class_schedules WHERE id = '$schedule_id'";
        
        if (mysqli_query($conn, $sql)) {
            $response['success'] = true;
            $response['message'] = "Class schedule removed successfully!";
        } else {
            throw new Exception("Database error: " . mysqli_error($conn));
        }
    }
    elseif ($action == 'get_all_schedules') {
        // Load all schedules for timetable view
        $schedule_query = "SELECT cs.id, c.class_name, s.section_name, sub.subject_name, 
                          u.full_name AS teacher_name, ts.period_name, ts.start_time, ts.end_time, 
                          cs.day_of_week, cs.term_id, cs.academic_year, t.term_name,
                          cs.class_id, cs.section_id, cs.time_slot_id, cs.created_at
                          FROM class_schedules cs 
                          JOIN classes c ON cs.class_id = c.id 
                          JOIN sections s ON cs.section_id = s.id 
                          JOIN subjects sub ON cs.subject_id = sub.id 
                          JOIN users u ON cs.teacher_id = u.id AND u.role='teacher'
                          JOIN time_slots ts ON cs.time_slot_id = ts.id
                          LEFT JOIN terms t ON cs.term_id = t.id
                          ORDER BY cs.academic_year DESC, c.class_name, s.section_name, cs.day_of_week, ts.start_time";
        
        $schedule_result = mysqli_query($conn, $schedule_query);
        
        $schedules = [];
        while($schedule = mysqli_fetch_assoc($schedule_result)) {
            $schedules[] = $schedule;
        }
        
        $response['success'] = true;
        $response['data'] = $schedules;
    }
    elseif ($action == 'get_schedules_by_term') {
        // Get term ID from request
        $term_id = isset($_GET['term_id']) ? mysqli_real_escape_string($conn, $_GET['term_id']) : null;
        
        if (!$term_id) {
            throw new Exception("Term ID is required");
        }
        
        // Load schedules for specific term
        $schedule_query = "SELECT cs.id, c.class_name, s.section_name, sub.subject_name, 
                          u.full_name AS teacher_name, ts.period_name, ts.start_time, ts.end_time, 
                          cs.day_of_week, cs.term_id, cs.academic_year, t.term_name,
                          cs.class_id, cs.section_id, cs.time_slot_id, cs.created_at
                          FROM class_schedules cs 
                          JOIN classes c ON cs.class_id = c.id 
                          JOIN sections s ON cs.section_id = s.id 
                          JOIN subjects sub ON cs.subject_id = sub.id 
                          JOIN users u ON cs.teacher_id = u.id AND u.role='teacher'
                          JOIN time_slots ts ON cs.time_slot_id = ts.id
                          LEFT JOIN terms t ON cs.term_id = t.id
                          WHERE cs.term_id = '$term_id'
                          ORDER BY c.class_name, s.section_name, cs.day_of_week, ts.start_time";
        
        $schedule_result = mysqli_query($conn, $schedule_query);
        
        $schedules = [];
        while($schedule = mysqli_fetch_assoc($schedule_result)) {
            $schedules[] = $schedule;
        }
        
        $response['success'] = true;
        $response['data'] = $schedules;
    }
    elseif ($action == 'get_active_term_schedules') {
        // Get active term
        $active_term_query = "SELECT id, term_name, academic_year FROM terms WHERE status = 'active' LIMIT 1";
        $active_term_result = mysqli_query($conn, $active_term_query);
        $active_term = mysqli_fetch_assoc($active_term_result);
        
        if (!$active_term) {
            $response['success'] = true;
            $response['message'] = "No active term found";
            $response['data'] = [];
            $response['active_term'] = null;
            echo json_encode($response);
            exit();
        }
        
        // Load schedules for active term
        $schedule_query = "SELECT cs.id, c.class_name, s.section_name, sub.subject_name, 
                          u.full_name AS teacher_name, ts.period_name, ts.start_time, ts.end_time, 
                          cs.day_of_week, cs.term_id, cs.academic_year, t.term_name,
                          cs.class_id, cs.section_id, cs.time_slot_id, cs.created_at
                          FROM class_schedules cs 
                          JOIN classes c ON cs.class_id = c.id 
                          JOIN sections s ON cs.section_id = s.id 
                          JOIN subjects sub ON cs.subject_id = sub.id 
                          JOIN users u ON cs.teacher_id = u.id AND u.role='teacher'
                          JOIN time_slots ts ON cs.time_slot_id = ts.id
                          LEFT JOIN terms t ON cs.term_id = t.id
                          WHERE cs.term_id = '" . $active_term['id'] . "'
                          ORDER BY c.class_name, s.section_name, cs.day_of_week, ts.start_time";
        
        $schedule_result = mysqli_query($conn, $schedule_query);
        
        $schedules = [];
        while($schedule = mysqli_fetch_assoc($schedule_result)) {
            $schedules[] = $schedule;
        }
        
        $response['success'] = true;
        $response['data'] = $schedules;
        $response['active_term'] = $active_term;
    }
    elseif ($action == 'get_all_terms') {
        // Get all terms
        $term_query = "SELECT id, term_name, academic_year, status, start_date, end_date 
                      FROM terms 
                      ORDER BY academic_year DESC, start_date DESC";
        
        $term_result = mysqli_query($conn, $term_query);
        
        $terms = [];
        while($term = mysqli_fetch_assoc($term_result)) {
            $terms[] = $term;
        }
        
        $response['success'] = true;
        $response['data'] = $terms;
    }
    elseif ($action == 'get_term_details') {
        // Get term details by ID
        $term_id = isset($_GET['term_id']) ? mysqli_real_escape_string($conn, $_GET['term_id']) : null;
        
        if (!$term_id) {
            throw new Exception("Term ID is required");
        }
        
        $term_query = "SELECT id, term_name, academic_year, status, start_date, end_date 
                      FROM terms 
                      WHERE id = '$term_id'";
        
        $term_result = mysqli_query($conn, $term_query);
        
        if (mysqli_num_rows($term_result) > 0) {
            $term = mysqli_fetch_assoc($term_result);
            $response['success'] = true;
            $response['data'] = $term;
        } else {
            throw new Exception("Term not found");
        }
    }
    elseif ($action == 'get_time_slots') {
        // Get all active time slots
        $time_slot_query = "SELECT id, period_name, start_time, end_time 
                           FROM time_slots 
                           WHERE status = 'active' 
                           ORDER BY start_time";
        
        $time_slot_result = mysqli_query($conn, $time_slot_query);
        
        $time_slots = [];
        while($time_slot = mysqli_fetch_assoc($time_slot_result)) {
            // Format time for display
            $time_slot['start_time_formatted'] = date('h:i A', strtotime($time_slot['start_time']));
            $time_slot['end_time_formatted'] = date('h:i A', strtotime($time_slot['end_time']));
            $time_slots[] = $time_slot;
        }
        
        $response['success'] = true;
        $response['data'] = $time_slots;
    }
    elseif ($action == 'get_classes') {
        // Get all active classes
        $class_query = "SELECT id, class_name FROM classes WHERE status = 'active' ORDER BY id";
        $class_result = mysqli_query($conn, $class_query);
        
        $classes = [];
        while($class = mysqli_fetch_assoc($class_result)) {
            $classes[] = $class;
        }
        
        $response['success'] = true;
        $response['data'] = $classes;
    }
    elseif ($action == 'get_subjects') {
        // Get all active subjects
        $subject_query = "SELECT id, subject_name FROM subjects WHERE status = 'active' ORDER BY subject_name";
        $subject_result = mysqli_query($conn, $subject_query);
        
        $subjects = [];
        while($subject = mysqli_fetch_assoc($subject_result)) {
            $subjects[] = $subject;
        }
        
        $response['success'] = true;
        $response['data'] = $subjects;
    }
    elseif ($action == 'get_teachers') {
        // Get all active teachers
        $teacher_query = "SELECT id, full_name FROM users WHERE role = 'teacher' AND status = 'active' ORDER BY full_name";
        $teacher_result = mysqli_query($conn, $teacher_query);
        
        $teachers = [];
        while($teacher = mysqli_fetch_assoc($teacher_result)) {
            $teachers[] = $teacher;
        }
        
        $response['success'] = true;
        $response['data'] = $teachers;
    }
    else {
        throw new Exception("Unknown action: " . $action);
    }
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    error_log("Timetable AJAX Error: " . $e->getMessage());
}

echo json_encode($response);
exit();
?>