<?php
date_default_timezone_set('Africa/Lagos');
session_start();

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', 'attendance_debug.log');

// Create a debug log file
$debug_log = 'attendance_debug_' . date('Y-m-d') . '.log';

function writeDebug($message, $data = null) {
    global $debug_log;
    $timestamp = date('Y-m-d H:i:s');
    $log_message = "[$timestamp] $message";
    if ($data !== null) {
        $log_message .= " - " . print_r($data, true);
    }
    $log_message .= "\n";
    file_put_contents($debug_log, $log_message, FILE_APPEND);
    error_log($log_message);
}

writeDebug("========== Attendance Script Started ==========");
writeDebug("Request Method: " . $_SERVER['REQUEST_METHOD']);
writeDebug("GET Parameters: ", $_GET);
writeDebug("POST Parameters: ", $_POST);

// Check if required files exist
if (!file_exists('config/conn.php')) {
    writeDebug("ERROR: config/conn.php not found");
    die("Configuration file not found. Please contact administrator.");
}

include 'config/conn.php';

// Check database connection
if (!$conn) {
    writeDebug("ERROR: Database connection failed - " . mysqli_connect_error());
    die("Database connection failed. Please try again later.");
}
writeDebug("Database connection successful");

// Include PHPMailer
require 'vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Check if token is provided
if (!isset($_GET['token'])) {
    writeDebug("ERROR: No token provided in URL");
    die("Invalid access. No token provided.");
}

$token = mysqli_real_escape_string($conn, $_GET['token']);
writeDebug("Processing token: " . $token);

$success = '';
$error = '';

// TOKEN VERIFICATION
$token_query = "SELECT qt.*, 
                       c.class_name, 
                       s.section_name,
                       t.term_name,
                       t.start_date as term_start,
                       t.end_date as term_end
                FROM qr_attendance_tokens qt 
                LEFT JOIN classes c ON qt.class_id = c.id 
                LEFT JOIN sections s ON qt.section_id = s.id 
                LEFT JOIN terms t ON qt.term_id = t.id 
                WHERE qt.token = '$token' 
                AND qt.expiry_time > NOW() 
                AND qt.is_active = 1";

writeDebug("Token Query: " . $token_query);
$token_result = mysqli_query($conn, $token_query);

if (!$token_result) {
    $error = "Database error: " . mysqli_error($conn);
    writeDebug("ERROR: Token query failed - " . mysqli_error($conn));
} elseif (mysqli_num_rows($token_result) === 0) {
    writeDebug("Token query returned 0 rows - checking why...");
    
    // Check if token exists at all
    $check_query = "SELECT * FROM qr_attendance_tokens WHERE token = '$token'";
    $check_result = mysqli_query($conn, $check_query);
    
    if (mysqli_num_rows($check_result) > 0) {
        $token_data = mysqli_fetch_assoc($check_result);
        $current_time = date('Y-m-d H:i:s');
        writeDebug("Token found in database: ", $token_data);
        writeDebug("Current time: " . $current_time);
        writeDebug("Token expiry: " . $token_data['expiry_time']);
        
        if ($token_data['expiry_time'] <= $current_time) {
            $error = "QR code expired on " . date('M j, Y g:i A', strtotime($token_data['expiry_time']));
            writeDebug("ERROR: Token expired");
        } elseif ($token_data['is_active'] == 0) {
            $error = "QR code has been deactivated";
            writeDebug("ERROR: Token deactivated");
        } else {
            $error = "QR code exists but validation failed";
            writeDebug("ERROR: Token validation failed for unknown reason");
        }
    } else {
        $error = "QR code not found in database";
        writeDebug("ERROR: Token not found in database");
    }
} else {
    $token_data = mysqli_fetch_assoc($token_result);
    writeDebug("Token validated successfully: ", $token_data);
    
    $class_id = $token_data['class_id'];
    $section_id = $token_data['section_id'];
    $class_name = $token_data['class_name'] ?? 'Unknown Class';
    $section_name = $token_data['section_name'] ?? 'Unknown Section';
    $term_name = $token_data['term_name'] ?? 'Current Term';
    $is_yearly = $token_data['is_yearly'] ?? 0;
    $attendance_date = $token_data['attendance_date'] ?? date('Y-m-d');
    $attendance_year = $token_data['attendance_year'] ?? date('Y');
    
    writeDebug("Token details - Class: $class_name, Section: $section_name, Term: $term_name, Is Yearly: $is_yearly");
    
    // Check if we're within term dates
    $current_date = date('Y-m-d');
    if (!empty($token_data['term_start']) && !empty($token_data['term_end'])) {
        $term_start = $token_data['term_start'];
        $term_end = $token_data['term_end'];
        writeDebug("Term period: $term_start to $term_end, Current date: $current_date");
        
        if ($current_date < $term_start || $current_date > $term_end) {
            $error = "Current date is not within the $term_name period (" . 
                     date('M j, Y', strtotime($term_start)) . " to " . 
                     date('M j, Y', strtotime($term_end)) . ")";
            writeDebug("ERROR: Date outside term period");
        }
    }
    
    // For non-yearly QR codes, check if the date matches
    if ($is_yearly == 0 && $attendance_date != date('Y-m-d')) {
        $error = "This QR code is only valid for " . date('M j, Y', strtotime($attendance_date));
        writeDebug("ERROR: Date mismatch - QR date: $attendance_date, Today: " . date('Y-m-d'));
    }
}

// Function to get parent information
function getParentInfo($student_id) {
    global $conn;
    writeDebug("Getting parent info for student ID: $student_id");
    
    $query = "SELECT p.id as parent_id, p.email, p.fullname as parent_name, p.contact as parent_phone
              FROM parents p
              INNER JOIN students s ON p.id = s.parent_id
              WHERE s.student_id = '$student_id' AND s.status = 'active'";
    
    writeDebug("Parent query: " . $query);
    $result = mysqli_query($conn, $query);
    
    if (!$result) {
        writeDebug("ERROR in parent query: " . mysqli_error($conn));
        return null;
    }
    
    if (mysqli_num_rows($result) > 0) {
        $parent = mysqli_fetch_assoc($result);
        writeDebug("Parent found: ", $parent);
        return $parent;
    }
    
    writeDebug("No parent found for student ID: $student_id");
    return null;
}

// Function to send email notification
function sendEmailNotification($student_name, $student_email, $attendance_date, $status, $time, $class_name, $section_name, $parent_email = null, $parent_name = null) {
    writeDebug("Attempting to send email notification for: $student_name");
    
    global $conn;
    $admin_query = "SELECT email FROM users WHERE role = 'admin' LIMIT 1";
    $admin_result = mysqli_query($conn, $admin_query);
    
    if (mysqli_num_rows($admin_result) === 0) {
        writeDebug("ERROR: No admin found in database");
        return false;
    }
    
    $admin = mysqli_fetch_assoc($admin_result);
    $admin_email = $admin['email'];
    writeDebug("Admin email: $admin_email");
    
    $mail = new PHPMailer(true);
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'omstechnexus@gmail.com';
        $mail->Password   = 'xlcf cdha base itrb';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = 465;

        // Recipients
        $mail->setFrom('attendance@adinoheightschool.com', 'Adinoheightschool Attendance System');
        $mail->addAddress($admin_email);
        
        if (!empty($student_email)) {
            $mail->addAddress($student_email);
            writeDebug("Added student email: $student_email");
        }
        
        if (!empty($parent_email)) {
            $mail->addAddress($parent_email);
            writeDebug("Added parent email: $parent_email");
        }
        
        $mail->addReplyTo('noreply@adinoheightschool.com', 'Adinoheightschool No Reply');

        // Content
        $mail->isHTML(true);
        $mail->Subject = "Adinoheightschool Attendance - $student_name - $attendance_date";
        
        $parent_greeting = $parent_name ? "<p><strong>Parent:</strong> $parent_name</p>" : "";
        
        $mail->Body = "
        <html>
        <head>
            <title>Adinoheightschool Attendance Notification</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .header { background-color: #3b82f6; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; }
                .footer { background-color: #f3f4f6; padding: 15px; text-align: center; font-size: 12px; }
                .school-name { font-weight: bold; color: #1e40af; }
                .status-badge { padding: 4px 8px; border-radius: 4px; display: inline-block; }
            </style>
        </head>
        <body>
            <div class='header'>
                <h2>Adinoheightschool Attendance System</h2>
            </div>
            <div class='content'>
                <h3>Attendance Recorded Successfully</h3>
                <p><strong>Student:</strong> $student_name</p>
                $parent_greeting
                <p><strong>Class:</strong> $class_name</p>
                <p><strong>Section:</strong> $section_name</p>
                <p><strong>Date:</strong> $attendance_date</p>
                <p><strong>Time:</strong> $time</p>
                <p><strong>Status:</strong> <span class='status-badge' style='background-color: " . 
                    ($status == 'present' ? '#d1fae5' : ($status == 'late' ? '#fef3c7' : '#fee2e2')) . 
                    "; color: " . ($status == 'present' ? '#065f46' : ($status == 'late' ? '#92400e' : '#b91c1c')) . 
                    ";'>" . ucfirst($status) . "</span></p>
            </div>
            <div class='footer'>
                <p>This is an automated notification from <span class='school-name'>Adinoheightschool</span></p>
                <p>Please do not reply to this email</p>
            </div>
        </body>
        </html>";
        
        $result = $mail->send();
        writeDebug("Email sent successfully: " . ($result ? 'Yes' : 'No'));
        return $result;
        
    } catch (Exception $e) {
        writeDebug("Mailer Error: {$mail->ErrorInfo}");
        return false;
    }
}

// Handle AJAX request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['student_id']) && isset($_POST['attendance_date'])) {
    writeDebug("========== Processing AJAX Request ==========");
    header('Content-Type: application/json');
    
    $student_id_input = mysqli_real_escape_string($conn, $_POST['student_id']);
    $attendance_date = mysqli_real_escape_string($conn, $_POST['attendance_date']);
    
    writeDebug("Student ID input: $student_id_input");
    writeDebug("Attendance Date: $attendance_date");
    
    $response = ['success' => false, 'message' => ''];
    
    // Check if token is still valid
    $token_check = mysqli_query($conn, "SELECT * FROM qr_attendance_tokens WHERE token = '$token' AND expiry_time > NOW() AND is_active = 1");
    
    if (!$token_check) {
        writeDebug("ERROR in token check query: " . mysqli_error($conn));
        $response['message'] = "Database error: " . mysqli_error($conn);
        echo json_encode($response);
        exit;
    }
    
    if (mysqli_num_rows($token_check) === 0) {
        writeDebug("ERROR: Token expired or invalid");
        $response['message'] = "QR code has expired. Please use a new QR code.";
        echo json_encode($response);
        exit;
    }
    
    $token_data = mysqli_fetch_assoc($token_check);
    $class_id = $token_data['class_id'];
    $section_id = $token_data['section_id'];
    $term_id = $token_data['term_id'];
    $is_yearly = $token_data['is_yearly'];
    $qr_attendance_date = $token_data['attendance_date'];
    
    writeDebug("Token data from check: ", $token_data);
    
    // For non-yearly QR codes, validate the date matches
    if ($is_yearly == 0 && $attendance_date != $qr_attendance_date) {
        writeDebug("ERROR: Date mismatch - QR date: $qr_attendance_date, Submitted: $attendance_date");
        $response['message'] = "This QR code is only valid for " . date('M j, Y', strtotime($qr_attendance_date));
        echo json_encode($response);
        exit;
    }
    
    // Get term information if term_id exists
    $term_name = '';
    if (!empty($term_id)) {
        $term_query = mysqli_query($conn, "SELECT term_name, start_date, end_date FROM terms WHERE id = $term_id");
        if ($term_query && mysqli_num_rows($term_query) > 0) {
            $term_data = mysqli_fetch_assoc($term_query);
            $term_name = $term_data['term_name'];
            writeDebug("Term data: ", $term_data);
            
            // Validate date is within term period
            if ($attendance_date < $term_data['start_date'] || $attendance_date > $term_data['end_date']) {
                writeDebug("ERROR: Date outside term period");
                $response['message'] = "Selected date is not within the term period ($term_name: " . 
                                     date('M j, Y', strtotime($term_data['start_date'])) . " - " . 
                                     date('M j, Y', strtotime($term_data['end_date'])) . ")";
                echo json_encode($response);
                exit;
            }
        }
    }
    
    // Validate date (cannot be in the future)
    if (strtotime($attendance_date) > strtotime(date('Y-m-d'))) {
        writeDebug("ERROR: Future date selected");
        $response['message'] = "Cannot record attendance for future dates";
        echo json_encode($response);
        exit;
    }
    
    // Check if student exists and is active - Get the correct database ID
    $student_query = "SELECT id, student_id, full_name, email, class, section, parent_id 
                      FROM students 
                      WHERE student_id = '$student_id_input' AND status='active' 
                      LIMIT 1";
    writeDebug("Student query: " . $student_query);
    
    $student_result = mysqli_query($conn, $student_query);
    
    if (!$student_result) {
        writeDebug("ERROR in student query: " . mysqli_error($conn));
        $response['message'] = "Database error: " . mysqli_error($conn);
        echo json_encode($response);
        exit;
    }
    
    if (mysqli_num_rows($student_result) === 0) {
        writeDebug("ERROR: No active student found with ID: $student_id_input");
        $response['message'] = "No active student found with this ID";
        echo json_encode($response);
        exit;
    }
    
    $student = mysqli_fetch_assoc($student_result);
    writeDebug("Student found: ", $student);
    
    // Get the database primary key (id) not the student_id string
    $student_db_id = $student['id']; // This is the actual foreign key needed
    $student_id_string = $student['student_id']; // This is the display ID
    $student_class_id = $student['class'];
    $student_section_id = $student['section'];
    
    // Check if student belongs to the correct class/section
    if ($student_class_id != $class_id || $student_section_id != $section_id) {
        writeDebug("ERROR: Class/Section mismatch");
        writeDebug("Student class: $student_class_id, QR class: $class_id");
        writeDebug("Student section: $student_section_id, QR section: $section_id");
        
        $class_query = mysqli_query($conn, "SELECT class_name FROM classes WHERE id = $class_id");
        $class_name = $class_query && mysqli_num_rows($class_query) > 0 ? 
            mysqli_fetch_assoc($class_query)['class_name'] : 'Unknown Class';
            
        $section_query = mysqli_query($conn, "SELECT section_name FROM sections WHERE id = $section_id");
        $section_name = $section_query && mysqli_num_rows($section_query) > 0 ? 
            mysqli_fetch_assoc($section_query)['section_name'] : 'Unknown Section';
            
        $student_class_query = mysqli_query($conn, "SELECT class_name FROM classes WHERE id = $student_class_id");
        $student_class_name = $student_class_query && mysqli_num_rows($student_class_query) > 0 ? 
            mysqli_fetch_assoc($student_class_query)['class_name'] : 'Unknown Class';
            
        $student_section_query = mysqli_query($conn, "SELECT section_name FROM sections WHERE id = $student_section_id");
        $student_section_name = $student_section_query && mysqli_num_rows($student_section_query) > 0 ? 
            mysqli_fetch_assoc($student_section_query)['section_name'] : 'Unknown Section';
            
        $response['message'] = "This QR code is for $class_name - $section_name. You belong to $student_class_name - $student_section_name.";
        echo json_encode($response);
        exit;
    }
    
    // Check if attendance already recorded for this date and term - Use database ID
    $check_query = "SELECT id FROM attendance 
                    WHERE student_id = '$student_db_id' 
                    AND attendance_date = '$attendance_date'";
    
    if (!empty($term_id)) {
        $check_query .= " AND term_id = $term_id";
    }
    
    writeDebug("Check attendance query: " . $check_query);
    $check_result = mysqli_query($conn, $check_query);
    
    if (!$check_result) {
        writeDebug("ERROR in check query: " . mysqli_error($conn));
        $response['message'] = "Database error: " . mysqli_error($conn);
        echo json_encode($response);
        exit;
    }
    
    if (mysqli_num_rows($check_result) > 0) {
        writeDebug("ERROR: Attendance already recorded");
        $term_text = !empty($term_name) ? " in $term_name" : "";
        $response['message'] = "Attendance already recorded for this date$term_text";
        echo json_encode($response);
        exit;
    }
    
    // Determine status based on time
    $current_time = date('H:i:s');
    $arrival_time_display = date('g:i A');
    $status = 'present';
    if (strtotime($current_time) > strtotime('08:30:00')) {
        $status = 'late';
    }
    
    writeDebug("Current time: $current_time, Status: $status");
    
    // Get a valid user ID for recorded_by
    $user_query = "SELECT id FROM users WHERE role IN ('admin', 'teacher') LIMIT 1";
    $user_result = mysqli_query($conn, $user_query);
    
    if ($user_result && mysqli_num_rows($user_result) > 0) {
        $user_data = mysqli_fetch_assoc($user_result);
        $recorded_by_id = $user_data['id'];
        writeDebug("Using recorded_by ID: $recorded_by_id");
    } else {
        // If no admin/teacher, try to get any user
        $user_query = "SELECT id FROM users LIMIT 1";
        $user_result = mysqli_query($conn, $user_query);
        
        if ($user_result && mysqli_num_rows($user_result) > 0) {
            $user_data = mysqli_fetch_assoc($user_result);
            $recorded_by_id = $user_data['id'];
            writeDebug("Using any user ID: $recorded_by_id");
        } else {
            writeDebug("ERROR: No users found in database");
            $response['message'] = "System configuration error. Please contact administrator.";
            echo json_encode($response);
            exit;
        }
    }
    
    // Record attendance - Use database ID for student_id
    if (!empty($term_id)) {
        $insert_query = "INSERT INTO attendance 
            (student_id, class_id, section_id, term_id, attendance_date, status, recorded_by, recorded_at)
            VALUES ('$student_db_id', '$class_id', '$section_id', '$term_id', '$attendance_date', '$status', '$recorded_by_id', NOW())";
    } else {
        $insert_query = "INSERT INTO attendance 
            (student_id, class_id, section_id, attendance_date, status, recorded_by, recorded_at)
            VALUES ('$student_db_id', '$class_id', '$section_id', '$attendance_date', '$status', '$recorded_by_id', NOW())";
    }
    
    writeDebug("Insert query: " . $insert_query);
    
    if (mysqli_query($conn, $insert_query)) {
        writeDebug("Attendance recorded successfully");
        $response['success'] = true;
        $term_text = !empty($term_name) ? " ($term_name)" : "";
        $response['message'] = "Thank you! Attendance recorded successfully for " . $student['full_name'] . $term_text;
        $response['status'] = $status;
        
        // Get parent information and send email - Use student_id_string for lookup
        $parent_info = getParentInfo($student_id_string);
        
        if ($parent_info && !empty($parent_info['email'])) {
            writeDebug("Attempting to send email to parent: " . $parent_info['email']);
            $email_sent = sendEmailNotification(
                $student['full_name'],
                $student['email'] ?? '',
                $attendance_date,
                $status,
                $arrival_time_display,
                $class_name,
                $section_name,
                $parent_info['email'],
                $parent_info['parent_name']
            );
            
            if ($email_sent) {
                $response['message'] .= " 📧 Notification sent to parent.";
                writeDebug("Email sent successfully");
            } else {
                $response['message'] .= " (Email notification failed)";
                writeDebug("Email sending failed");
            }
        } else {
            writeDebug("No parent email found for student");
        }
        
        // Mark QR code as used if it's not yearly
        if ($is_yearly == 0) {
            $update_used = mysqli_query($conn, "UPDATE qr_attendance_tokens SET used = 1 WHERE token = '$token'");
            writeDebug("Marked QR as used: " . ($update_used ? 'Yes' : 'No'));
        }
    } else {
        writeDebug("ERROR inserting attendance: " . mysqli_error($conn));
        $response['message'] = "Error saving attendance: " . mysqli_error($conn);
    }
    
    writeDebug("Sending response: ", $response);
    echo json_encode($response);
    exit;
}
writeDebug("========== End of Script ==========");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Adinoheightschool - Attendance</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
     
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 12px;
        }

        .container-custom {
            width: 100%;
            max-width: 500px;
            margin: 0 auto;
        }

        /* Modern Card Design */
        .modern-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
           
            padding: 24px;
            margin-bottom: 16px;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        /* School Header - Compact & Modern */
        .school-header {
            background: linear-gradient(135deg, #3b82f6 0%, #1e40af 100%);
            color: white;
            padding: 20px 24px;
            border-radius: 20px;
            margin-bottom: 20px;
            text-align: center;
            
            position: relative;
            overflow: hidden;
        }

        .school-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: shine 8s infinite;
        }

        @keyframes shine {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .school-header h1 {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 4px;
            letter-spacing: -0.5px;
        }

        .school-header p {
            font-size: 0.9rem;
            opacity: 0.95;
        }

        /* Compact Info Chips */
        .info-chip {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
            padding: 6px 14px;
           
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
           
            margin: 3px;
        }

        .info-chip i {
            font-size: 0.7rem;
        }

        .class-chip {
            background: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%);
            color: white;
            padding: 6px 14px;
            border-radius: 30px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            margin: 3px;
        }

        .qr-badge {
            font-size: 0.65rem;
            padding: 3px 8px;
            border-radius: 20px;
            font-weight: 600;
            margin-left: 5px;
        }

        .yearly-badge { 
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
            color: white; 
        }

        .daily-badge { 
            background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
            color: white; 
        }

        /* Notification Banner - Compact */
        .notification-banner {
            background: linear-gradient(135deg, #e0f2fe 0%, #bae6fd 100%);
            border-radius: 16px;
            padding: 12px 16px;
            margin: 16px 0;
            font-size: 0.8rem;
            color: #0369a1;
            display: flex;
            align-items: center;
            gap: 10px;
            border-left: 4px solid #3b82f6;
        }

        .notification-banner i {
            color: #3b82f6;
            font-size: 1rem;
        }

        /* Form Elements - Compact */
        .form-label {
            display: block;
            font-size: 0.75rem;
            font-weight: 600;
            color: #4b5563;
            margin-bottom: 4px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .input-field {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 16px;
            font-size: 0.95rem;
            transition: all 0.2s;
            background: white;
        }

        .input-field:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2);
        }

        .input-field[readonly] {
            background-color: #f3f4f6;
            border-color: #d1d5db;
            color: #4b5563;
        }

        /* Modern Button */
        .btn-modern {
            display: block;
            width: 100%;
            padding: 14px 20px;
            border-radius: 50px;
            font-weight: 600;
            text-align: center;
            border: none;
            cursor: pointer;
            transition: all 0.3s;
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
            font-size: 1rem;
            box-shadow: 0 4px 6px rgba(37, 99, 235, 0.3);
        }

        .btn-modern:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(37, 99, 235, 0.4);
        }

        .btn-modern:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }

        /* Alert Messages - Compact */
        .alert {
            padding: 12px 16px;
            border-radius: 16px;
            margin-bottom: 16px;
            display: none;
            align-items: flex-start;
            gap: 10px;
            font-size: 0.85rem;
            border-left: 4px solid;
        }

        .alert-success {
            background-color: #d1fae5;
            color: #065f46;
            border-left-color: #10b981;
        }

        .alert-error {
            background-color: #fee2e2;
            color: #b91c1c;
            border-left-color: #ef4444;
        }

        /* Status Badge */
        .status-chip {
            padding: 3px 10px;
            border-radius: 30px;
            font-size: 0.7rem;
            font-weight: 600;
            display: inline-block;
            margin-left: 6px;
        }

        .status-present { 
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
            color: white; 
        }

        .status-late { 
            background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
            color: white; 
        }

        /* Expiry Footer - Compact */
        .expiry-footer {
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(5px);
            border-radius: 30px;
            padding: 10px 16px;
            margin-top: 16px;
            font-size: 0.75rem;
            color: #4b5563;
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.5);
        }

        /* Error Card - Compact */
        .error-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 24px;
            padding: 32px 24px;
            text-align: center;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
        }

        .error-icon {
            width: 56px;
            height: 56px;
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 16px;
            color: #ef4444;
            font-size: 1.5rem;
        }

        .error-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 8px;
        }

        .error-message {
            color: #6b7280;
            margin-bottom: 16px;
            font-size: 0.9rem;
        }

        .contact-chip {
            background: #f3f4f6;
            border-radius: 30px;
            padding: 10px 16px;
            font-size: 0.8rem;
            color: #4b5563;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        /* Footer */
        .footer {
            text-align: center;
            margin-top: 20px;
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.7rem;
        }

        /* Help Text */
        .help-text {
            font-size: 0.65rem;
            color: #6b7280;
            margin-top: 4px;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        /* Form Group */
        .form-group {
            margin-bottom: 16px;
        }

        /* Spinner */
        .spinner {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid #ffffff;
            border-radius: 50%;
            border-top-color: transparent;
            animation: spin 1s linear infinite;
            margin-right: 6px;
        }

        /* Compact Layout */
        .chips-container {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 6px;
            margin: 12px 0 8px;
        }

        /* Debug Info */
        .debug-info {
            display: none;
            background: #1f2937;
            color: #10b981;
            padding: 12px;
            border-radius: 16px;
            margin-top: 16px;
            font-family: monospace;
            font-size: 0.7rem;
            white-space: pre-wrap;
            word-wrap: break-word;
        }

        /* Responsive adjustments */
        @media (max-width: 640px) {
            body { padding: 8px; }
            .school-header h1 { font-size: 1.5rem; }
            .modern-card { padding: 20px; }
            .btn-modern { padding: 12px 16px; }
        }
    </style>
</head>
<body>
    <div class="container-custom">
        <!-- School Header - Compact -->
        <div class="school-header">
            <h1>Adinoheightschool</h1>
            <p><i class="fas fa-qrcode mr-1"></i> QR Attendance System</p>
        </div>

        <!-- Alert Container -->
        <div id="alertBox" class="alert" style="display: none;">
            <i class="fas alert-icon" id="alertIcon"></i>
            <div class="alert-content" id="alertMessage"></div>
        </div>

        <?php if (isset($token_data) && empty($error)): ?>
            <!-- Main Card -->
            <div class="modern-card">
                <!-- Compact Info Chips -->
                <div class="chips-container">
                    <?php if (!empty($term_name)): ?>
                        <span class="info-chip">
                            <i class="fas fa-calendar-alt"></i> <?php echo $term_name; ?>
                        </span>
                    <?php endif; ?>
                    
                    <span class="class-chip">
                        <i class="fas fa-users"></i> <?php echo $class_name . ' - ' . $section_name; ?>
                    </span>
                    
                    <?php if ($is_yearly == 1): ?>
                        <span class="info-chip">
                            <i class="fas fa-clock"></i> Yearly 
                            <span class="qr-badge yearly-badge">YEAR</span>
                        </span>
                    <?php else: ?>
                        <span class="info-chip">
                            <i class="fas fa-calendar-day"></i> Daily 
                            <span class="qr-badge daily-badge">DAY</span>
                        </span>
                    <?php endif; ?>
                </div>

                <!-- Date Info -->
                <?php if (!empty($term_start) && !empty($term_end)): ?>
                    <p class="text-center text-xs text-gray-500 mb-3">
                        <i class="fas fa-calendar-week text-blue-500 mr-1"></i>
                        <?php echo date('M j', strtotime($term_start)); ?> - <?php echo date('M j, Y', strtotime($term_end)); ?>
                    </p>
                <?php endif; ?>

                <!-- Notification Banner - Compact -->
                <div class="notification-banner">
                    <i class="fas fa-envelope"></i>
                    <div>
                        <strong>Email Notifications ON</strong>
                        <span class="text-xs block">Parents get instant arrival alerts</span>
                    </div>
                </div>

                <!-- Attendance Form -->
                <form id="attendanceForm">
                    <!-- Student ID Field -->
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-id-card text-blue-500 mr-1"></i> STUDENT ID
                        </label>
                        <input type="text" id="student_id" name="student_id" 
                            class="input-field" placeholder="e.g., ADH-2024-001" 
                            required autocomplete="off" autofocus>
                        <p class="help-text">
                            <i class="fas fa-info-circle text-blue-500"></i>
                            Enter the ID on your student card
                        </p>
                    </div>
                    
                    <!-- Date Field -->
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-calendar-alt text-blue-500 mr-1"></i> DATE
                        </label>
                        <input type="date" id="attendance_date" name="attendance_date" 
                            class="input-field" 
                            value="<?php echo $is_yearly == 1 ? date('Y-m-d') : $attendance_date; ?>"
                            min="<?php echo !empty($term_start) ? $term_start : date('Y-m-d'); ?>"
                            max="<?php echo !empty($term_end) ? $term_end : date('Y-m-d'); ?>"
                            <?php echo $is_yearly == 0 ? 'readonly' : ''; ?>
                            required>
                        <p class="help-text">
                            <i class="fas fa-info-circle text-blue-500"></i>
                            <?php if ($is_yearly == 0): ?>
                                Fixed: <?php echo date('M j, Y', strtotime($attendance_date)); ?>
                            <?php else: ?>
                                Select within term dates
                            <?php endif; ?>
                        </p>
                    </div>
                    
                    <!-- Submit Button -->
                    <button type="submit" id="submitBtn" class="btn-modern">
                        <i class="fas fa-check-circle mr-2"></i> MARK ATTENDANCE
                    </button>
                </form>

                <!-- Expiry Info -->
                <div class="expiry-footer">
                    <i class="fas fa-hourglass-half text-blue-500 mr-1"></i>
                    Valid until <?php echo date('M j, Y g:i A', strtotime($token_data['expiry_time'])); ?>
                </div>
            </div>

            <!-- Debug Info -->
            <?php if (isset($_GET['debug']) && $_GET['debug'] == 1): ?>
            <div class="debug-info" style="display: block;">
                <strong>🔍 Debug:</strong><br>
                Token: <?php echo substr($token, 0, 20); ?>...<br>
                Class: <?php echo $class_name; ?><br>
                Term: <?php echo $term_name; ?><br>
                Type: <?php echo $is_yearly ? 'Yearly' : 'Daily'; ?>
            </div>
            <?php endif; ?>

        <?php elseif (!empty($error)): ?>
            <!-- Error Card - Compact -->
            <div class="error-card">
                <div class="error-icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <h2 class="error-title">Invalid QR Code</h2>
                <p class="error-message"><?php echo $error; ?></p>
                <div class="contact-chip">
                    <i class="fas fa-phone-alt text-blue-500"></i>
                    Contact School Admin
                </div>
            </div>
        <?php endif; ?>

        <!-- Footer -->
        <div class="footer">
            <p>Adinoheightschool © <?php echo date('Y'); ?> • v2.0</p>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('attendanceForm');
            const alertBox = document.getElementById('alertBox');
            const alertIcon = document.getElementById('alertIcon');
            const alertMessage = document.getElementById('alertMessage');
            const submitBtn = document.getElementById('submitBtn');
            const studentIdInput = document.getElementById('student_id');
            
            if (form) {
                // Auto-capitalize student ID
                if (studentIdInput) {
                    studentIdInput.addEventListener('input', function() {
                        this.value = this.value.toUpperCase();
                    });
                    studentIdInput.focus();
                }

                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    if (!studentIdInput.value.trim()) {
                        studentIdInput.style.borderColor = '#ef4444';
                        showAlert('Please enter your student ID', 'error');
                        return;
                    } else {
                        studentIdInput.style.borderColor = '#e5e7eb';
                    }
                    
                    // Loading state
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<span class="spinner"></span> PROCESSING...';
                    
                    const formData = new FormData();
                    formData.append('student_id', studentIdInput.value.trim());
                    formData.append('attendance_date', document.getElementById('attendance_date').value);
                    
                    fetch(window.location.href, {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            let statusBadge = '';
                            if (data.status) {
                                statusBadge = `<span class="status-chip status-${data.status}">${data.status.toUpperCase()}</span>`;
                            }
                            showAlert(data.message + ' ' + statusBadge, 'success');
                            
                            // Reset form
                            form.reset();
                            const dateField = document.getElementById('attendance_date');
                            if (dateField && dateField.readOnly) {
                                dateField.value = '<?php echo $is_yearly == 0 ? $attendance_date : date("Y-m-d"); ?>';
                            } else {
                                dateField.value = '<?php echo date("Y-m-d"); ?>';
                            }
                        } else {
                            showAlert(data.message, 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showAlert('Connection error. Please try again.', 'error');
                    })
                    .finally(() => {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = '<i class="fas fa-check-circle mr-2"></i> MARK ATTENDANCE';
                        
                        setTimeout(() => {
                            alertBox.style.display = 'none';
                        }, 6000);
                    });
                });
            }
            
            function showAlert(message, type) {
                alertBox.className = `alert alert-${type}`;
                alertIcon.className = `fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'} alert-icon`;
                alertMessage.innerHTML = message;
                alertBox.style.display = 'flex';
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        });
    </script>
</body>
</html>
<?php
mysqli_close($conn);
?>