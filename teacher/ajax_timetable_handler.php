<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include '../config/conn.php';

// Set JSON header
header('Content-Type: application/json');

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'teacher') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access. Please login as teacher.']);
    exit();
}

$teacher_id = $_SESSION['user_id'];
$response = ['success' => false, 'message' => ''];

// Get action
$action = $_GET['action'] ?? '';

try {
    switch($action) {
        case 'get_stats':
            // Get teacher's statistics
            $stats = [];
            
            // Get current active term
            $term_query = "SELECT id FROM terms WHERE status = 'active' LIMIT 1";
            $term_result = mysqli_query($conn, $term_query);
            $current_term = mysqli_fetch_assoc($term_result);
            $term_id = $current_term ? $current_term['id'] : 0;
            
            // Total classes taught by this teacher
            $query = "SELECT COUNT(DISTINCT CONCAT(class_id, '-', section_id)) as total 
                     FROM class_schedules 
                     WHERE teacher_id = ? AND term_id = ?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "ii", $teacher_id, $term_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $row = mysqli_fetch_assoc($result);
            $stats['total_classes'] = $row['total'] ?? 0;
            
            // Total subjects taught
            $query = "SELECT COUNT(DISTINCT subject_id) as total 
                     FROM class_schedules 
                     WHERE teacher_id = ? AND term_id = ?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "ii", $teacher_id, $term_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $row = mysqli_fetch_assoc($result);
            $stats['total_subjects'] = $row['total'] ?? 0;
            
            // Weekly periods
            $query = "SELECT COUNT(*) as total 
                     FROM class_schedules 
                     WHERE teacher_id = ? AND term_id = ?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "ii", $teacher_id, $term_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $row = mysqli_fetch_assoc($result);
            $stats['weekly_periods'] = $row['total'] ?? 0;
            
            // Today's classes
            $today = date('l'); // Monday, Tuesday, etc.
            $query = "SELECT COUNT(*) as total 
                     FROM class_schedules 
                     WHERE teacher_id = ? AND term_id = ? AND day_of_week = ?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "iis", $teacher_id, $term_id, $today);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $row = mysqli_fetch_assoc($result);
            $stats['todays_classes'] = $row['total'] ?? 0;
            
            $response['success'] = true;
            $response['data'] = $stats;
            break;
            
        case 'get_timetable':
            $start_date = $_GET['start_date'] ?? date('Y-m-d');
            $end_date = $_GET['end_date'] ?? date('Y-m-d', strtotime('+6 days'));
            
            // Get current active term
            $term_query = "SELECT id FROM terms WHERE status = 'active' LIMIT 1";
            $term_result = mysqli_query($conn, $term_query);
            $current_term = mysqli_fetch_assoc($term_result);
            $term_id = $current_term ? $current_term['id'] : 0;
            
            if ($term_id == 0) {
                throw new Exception("No active term found. Please contact administrator.");
            }
            
            // CORRECTED QUERY - Using actual column names from your table
            $query = "SELECT 
                        cs.id,
                        cs.day_of_week,
                        cs.class_id,
                        cs.section_id,
                        cs.subject_id,
                        cs.teacher_id,
                        cs.time_slot_id,
                        cs.term_id,
                        cs.academic_year,
                        s.subject_name,
                        s.subject_code,
                        c.class_name,
                        sec.section_name,
                        ts.start_time,
                        ts.end_time,
                        ts.period_name,
                        t.term_name
                      FROM class_schedules cs
                      LEFT JOIN subjects s ON cs.subject_id = s.id
                      LEFT JOIN classes c ON cs.class_id = c.id
                      LEFT JOIN sections sec ON cs.section_id = sec.id
                      LEFT JOIN time_slots ts ON cs.time_slot_id = ts.id
                      LEFT JOIN terms t ON cs.term_id = t.id
                      WHERE cs.teacher_id = ? 
                      AND cs.term_id = ?
                      ORDER BY 
                        CASE cs.day_of_week
                            WHEN 'Monday' THEN 1
                            WHEN 'Tuesday' THEN 2
                            WHEN 'Wednesday' THEN 3
                            WHEN 'Thursday' THEN 4
                            WHEN 'Friday' THEN 5
                            WHEN 'Saturday' THEN 6
                            WHEN 'Sunday' THEN 7
                        END,
                        ts.start_time";
            
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "ii", $teacher_id, $term_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            
            $timetable = [];
            while ($row = mysqli_fetch_assoc($result)) {
                // Format the data
                $row['day'] = $row['day_of_week'];
                $row['formatted_start_time'] = date('H:i', strtotime($row['start_time']));
                $row['formatted_end_time'] = date('H:i', strtotime($row['end_time']));
                $row['subject_name'] = $row['subject_name'] ?? 'No Subject';
                $row['class_name'] = $row['class_name'] ?? 'No Class';
                $row['section_name'] = $row['section_name'] ?? 'No Section';
                $row['room_number'] = ''; // Not in your table
                $row['notes'] = ''; // Not in your table
                $timetable[] = $row;
            }
            
            $response['success'] = true;
            $response['timetable'] = $timetable;
            
            if (empty($timetable)) {
                $response['message'] = 'No classes scheduled for this term.';
            }
            break;
            
        case 'get_teacher_classes':
            // Get current active term
            $term_query = "SELECT id FROM terms WHERE status = 'active' LIMIT 1";
            $term_result = mysqli_query($conn, $term_query);
            $current_term = mysqli_fetch_assoc($term_result);
            $term_id = $current_term ? $current_term['id'] : 0;
            
            // Get unique classes taught by this teacher
            $query = "SELECT DISTINCT 
                        c.id,
                        c.class_name,
                        sec.section_name
                      FROM class_schedules cs
                      LEFT JOIN classes c ON cs.class_id = c.id
                      LEFT JOIN sections sec ON cs.section_id = sec.id
                      WHERE cs.teacher_id = ? 
                      AND cs.term_id = ?
                      ORDER BY c.class_name, sec.section_name";
            
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "ii", $teacher_id, $term_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            
            $classes = [];
            while ($row = mysqli_fetch_assoc($result)) {
                $classes[] = [
                    'id' => $row['id'],
                    'class_name' => $row['class_name'] ?? 'Unknown',
                    'section_name' => $row['section_name'] ?? 'Unknown'
                ];
            }
            
            $response['success'] = true;
            $response['classes'] = $classes;
            break;
            
        default:
            throw new Exception("Invalid action specified");
    }
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
exit();
?>