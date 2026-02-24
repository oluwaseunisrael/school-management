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

$response = ['success' => false, 'message' => '', 'data' => []];

try {
    if (!isset($_POST['action'])) {
        throw new Exception("No action specified");
    }

    $action = $_POST['action'];
    
    if ($action == 'get_sections') {
        if (!isset($_POST['class_id'])) {
            throw new Exception("Class ID is required");
        }
        
        $class_id = intval($_POST['class_id']);
        $sections = [];
        
        $sections_query = "SELECT id, section_name FROM sections WHERE class_id = $class_id AND status = 'active' ORDER BY section_name";
        $sections_result = mysqli_query($conn, $sections_query);
        
        if ($sections_result && mysqli_num_rows($sections_result) > 0) {
            while ($section = mysqli_fetch_assoc($sections_result)) {
                $sections[] = [
                    'id' => $section['id'],
                    'name' => $section['section_name']
                ];
            }
        }
        
        $response['success'] = true;
        $response['data']['sections'] = $sections;
    }
    elseif ($action == 'get_students') {
        if (!isset($_POST['class_id']) || !isset($_POST['section_id'])) {
            throw new Exception("Class ID and Section ID are required");
        }
        
        $class_id = intval($_POST['class_id']);
        $section_id = intval($_POST['section_id']);
        $students = [];
        
        $students_query = "SELECT id, student_id, full_name, roll_number 
                           FROM students 
                           WHERE class = $class_id AND section = $section_id AND status = 'active' 
                           ORDER BY roll_number";
        $students_result = mysqli_query($conn, $students_query);
        
        if ($students_result && mysqli_num_rows($students_result) > 0) {
            while ($student = mysqli_fetch_assoc($students_result)) {
                $students[] = [
                    'id' => $student['id'],
                    'student_id' => $student['student_id'],
                    'full_name' => $student['full_name'],
                    'roll_number' => $student['roll_number']
                ];
            }
        }
        
        $response['success'] = true;
        $response['data']['students'] = $students;
        $response['data']['count'] = count($students);
    }
    elseif ($action == 'get_payments') {
        $class_id = isset($_POST['class_id']) ? intval($_POST['class_id']) : 0;
        $section_id = isset($_POST['section_id']) ? intval($_POST['section_id']) : 0;
        $search_date = isset($_POST['search_date']) ? mysqli_real_escape_string($conn, $_POST['search_date']) : '';
        $page = isset($_POST['page']) ? intval($_POST['page']) : 1;
        $records_per_page = 10;
        $offset = ($page - 1) * $records_per_page;
        
        // Build query for payments
        $payments_query = "SELECT p.*, s.full_name, s.student_id, c.class_name, sec.section_name, i.description as invoice_description
                           FROM payments p
                           JOIN students s ON p.student_id = s.id
                           LEFT JOIN classes c ON s.class = c.id
                           LEFT JOIN sections sec ON s.section = sec.id
                           LEFT JOIN invoices i ON p.invoice_id = i.id
                           WHERE 1=1";
        
        // Add filters
        if ($class_id > 0) {
            $payments_query .= " AND s.class = $class_id";
        }
        
        if ($section_id > 0) {
            $payments_query .= " AND s.section = $section_id";
        }
        
        if (!empty($search_date)) {
            $payments_query .= " AND DATE(p.payment_date) = '$search_date'";
        }
        
        // Get total count
        $count_query = str_replace(
            "SELECT p.*, s.full_name, s.student_id, c.class_name, sec.section_name, i.description as invoice_description",
            "SELECT COUNT(*) as total",
            $payments_query
        );
        
        $count_result = mysqli_query($conn, $count_query);
        $total_records = $count_result ? mysqli_fetch_assoc($count_result)['total'] : 0;
        $total_pages = ceil($total_records / $records_per_page);
        
        // Add pagination and ordering to the main query
        $payments_query .= " ORDER BY p.payment_date DESC LIMIT $offset, $records_per_page";
        
        $payments_result = mysqli_query($conn, $payments_query);
        $payments = [];
        
        if ($payments_result && mysqli_num_rows($payments_result) > 0) {
            while ($row = mysqli_fetch_assoc($payments_result)) {
                $payments[] = $row;
            }
        }
        
        $response['success'] = true;
        $response['data']['payments'] = $payments;
        $response['data']['pagination'] = [
            'current_page' => $page,
            'total_pages' => $total_pages,
            'total_records' => $total_records,
            'records_per_page' => $records_per_page
        ];
    }
    else {
        throw new Exception("Unknown action: " . $action);
    }
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    error_log("Filter AJAX Error: " . $e->getMessage());
}

echo json_encode($response);
exit();
?>