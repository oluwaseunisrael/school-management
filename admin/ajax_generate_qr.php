<?php
// Set timezone for Nigeria (UTC+1)
date_default_timezone_set('Africa/Lagos');
// Start output buffering to catch any accidental output
ob_start();

session_start();

// Set JSON header immediately
header('Content-Type: application/json; charset=utf-8');

// Turn off all error reporting to prevent HTML output
error_reporting(0);
ini_set('display_errors', 0);

// Simple response function
function json_response($success, $message, $data = []) {
    $response = ['success' => $success, 'message' => $message];
    if (!empty($data)) {
        $response = array_merge($response, $data);
    }
    
    // Clear any previous output
    if (ob_get_length()) {
        ob_clean();
    }
    
    echo json_encode($response);
    exit;
}

// Check session
if (!isset($_SESSION['user_id'])) {
    json_response(false, 'Not authorized. Please log in.');
}

// Check request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Invalid request method.');
}

// Check if required files are included
try {
    include '../config/conn.php';
} catch (Exception $e) {
    json_response(false, 'Database configuration error.');
}

try {
    require '../vendor/autoload.php';
} catch (Exception $e) {
    json_response(false, 'Composer dependencies not loaded.');
}

use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;

// Validate required parameters
$required_params = ['qr_class_id', 'qr_section_id', 'qr_term_id'];
foreach ($required_params as $param) {
    if (!isset($_POST[$param]) || empty($_POST[$param])) {
        json_response(false, "Missing required parameter: $param");
    }
}

try {
    // Get parameters
    $qr_class_id = intval($_POST['qr_class_id']);
    $qr_section_id = intval($_POST['qr_section_id']);
    $qr_term_id = intval($_POST['qr_term_id']);
    $is_yearly = isset($_POST['is_yearly']) ? intval($_POST['is_yearly']) : 1;
    $attendance_date = isset($_POST['attendance_date']) ? $_POST['attendance_date'] : date('Y-m-d');
    $attendance_year = date('Y');
    
    // Validate IDs
    if ($qr_class_id <= 0 || $qr_section_id <= 0 || $qr_term_id <= 0) {
        json_response(false, 'Invalid class, section, or term ID provided.');
    }
    
    // Check database connection
    if (!$conn) {
        json_response(false, 'Database connection failed.');
    }
    
    // Verify class exists
    $class_check = mysqli_query($conn, "SELECT class_name FROM classes WHERE id = $qr_class_id AND status = 'active'");
    if (!$class_check || mysqli_num_rows($class_check) === 0) {
        json_response(false, 'Invalid class selected.');
    }
    $class_data = mysqli_fetch_assoc($class_check);
    
    // Verify section exists
    $section_check = mysqli_query($conn, "SELECT section_name FROM sections WHERE id = $qr_section_id AND status = 'active'");
    if (!$section_check || mysqli_num_rows($section_check) === 0) {
        json_response(false, 'Invalid section selected.');
    }
    $section_data = mysqli_fetch_assoc($section_check);
    
    // Verify term exists
    $term_check = mysqli_query($conn, "SELECT term_name FROM terms WHERE id = $qr_term_id AND status = 'active'");
    if (!$term_check || mysqli_num_rows($term_check) === 0) {
        json_response(false, 'Invalid term selected.');
    }
    $term_data = mysqli_fetch_assoc($term_check);
    
    // Generate unique token
    $qr_token = bin2hex(random_bytes(16)); // 32 characters to match your varchar(32)
    
    // Set expiry time based on type
    if ($is_yearly == 1) {
        $expiry_time = date('Y-m-d H:i:s', strtotime('+1 year'));
    } else {
        // For daily codes, expire at end of the day
        $expiry_time = date('Y-m-d 23:59:59', strtotime($attendance_date));
    }
    
    // Insert token into database - MATCHING YOUR SCHEMA
    $insert_query = "INSERT INTO qr_attendance_tokens 
                    (token, attendance_year, attendance_date, class_id, section_id, term_id, expiry_time, created_by, is_yearly, is_active) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)";
    
    $stmt = mysqli_prepare($conn, $insert_query);
    if (!$stmt) {
        throw new Exception('Database statement preparation failed: ' . mysqli_error($conn));
    }
    
    mysqli_stmt_bind_param($stmt, 'sisiiissi', 
        $qr_token, 
        $attendance_year, 
        $attendance_date, 
        $qr_class_id, 
        $qr_section_id, 
        $qr_term_id, 
        $expiry_time, 
        $_SESSION['user_id'],
        $is_yearly
    );
    
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception('Failed to save QR token to database: ' . mysqli_stmt_error($stmt));
    }
    
    $inserted_id = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);
    
    // Generate URLs
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
    $host = $_SERVER['HTTP_HOST'];
    
    // Generate mobile attendance URL
    $target_url = $protocol . "://" . $host . "/mobile_attendances.php?token=" . urlencode($qr_token);
    
    // Generate QR code
    $qr_code = new QrCode($target_url);
    $qr_code->setSize(300);
    $qr_code->setMargin(10);
    
    $writer = new PngWriter();
    $qr_result = $writer->write($qr_code);
    
    // Ensure QR code directory exists
    $qr_dir = __DIR__ . '/qr_codes';
    if (!file_exists($qr_dir)) {
        if (!mkdir($qr_dir, 0755, true)) {
            throw new Exception('Could not create QR code directory: ' . $qr_dir);
        }
    }
    
    // Check if directory is writable
    if (!is_writable($qr_dir)) {
        throw new Exception('QR directory is not writable: ' . $qr_dir);
    }
    
    // Save QR code
    $qr_filename = $qr_dir . '/' . $qr_token . '.png';
    $file_result = file_put_contents($qr_filename, $qr_result->getString());
    
    if ($file_result === false) {
        throw new Exception('Could not save QR code file: ' . $qr_filename);
    }
    
    // Generate absolute URL for the QR code image
    $qr_image_url = $protocol . "://" . $host . "/admin/qr_codes/" . $qr_token . '.png';
    
    // Prepare response data
    $response_data = [
        'qr_filename' => $qr_image_url,
        'expiry_time' => $expiry_time,
        'alternative_url' => $target_url,
        'term_name' => $term_data['term_name'],
        'class_name' => $class_data['class_name'],
        'section_name' => $section_data['section_name'],
        'qr_type' => $is_yearly == 1 ? 'Yearly' : 'Daily',
        'valid_date' => $attendance_date,
        'token' => $qr_token
    ];
    
    // Return success with absolute URLs
    json_response(true, 
        'QR code generated successfully! ' . 
        ($is_yearly == 1 ? 'This yearly code will be valid for 1 year.' : 'This daily code is valid for ' . date('M j, Y', strtotime($attendance_date))), 
        $response_data
    );
    
} catch (Exception $e) {
    // Log the actual error for debugging
    error_log("QR Generation Error: " . $e->getMessage());
    // Return generic error message to user
    json_response(false, 'Unable to generate QR code: ' . $e->getMessage());
}

// Close connection
if (isset($conn)) {
    mysqli_close($conn);
}

// Clean any output buffer
ob_end_flush();
?>