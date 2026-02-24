<?php
// Set timezone
date_default_timezone_set('Africa/Lagos');
ob_start();

include 'include/header.php';
include '../config/conn.php';

// Add PHPMailer for email functionality
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../vendor/autoload.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$admin_id = $_SESSION['user_id'];
$admin_name = $_SESSION['user_name'];

$success = '';
$error = '';

// Function to send email notifications
function sendEventNotifications($conn, $event_id, $title, $description, $event_date, $start_time, $end_time, $location) {
    // Get event details for the email
    $formatted_date = date('F j, Y', strtotime($event_date));
    $formatted_time = date('g:i A', strtotime($start_time)) . ' - ' . date('g:i A', strtotime($end_time));
    
    // Determine recipients based on audience type
    $recipients = getEventRecipients($conn, $event_id);
    
    if (empty($recipients)) {
        return false;
    }
    
    // Email content
    $subject = "New School Event: $title";
    $message = "
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background-color: #3b82f6; color: white; padding: 15px; text-align: center; border-radius: 5px 5px 0 0; }
            .content { background-color: #f9fafb; padding: 20px; border: 1px solid #e5e7eb; }
            .footer { background-color: #f3f4f6; padding: 15px; text-align: center; font-size: 12px; color: #6b7280; border-radius: 0 0 5px 5px; }
            .event-details { background-color: white; padding: 15px; border-radius: 5px; margin-bottom: 15px; border: 1px solid #e5e7eb; }
            .button { display: inline-block; padding: 10px 20px; background-color: #3b82f6; color: white; text-decoration: none; border-radius: 5px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>New School Event</h1>
            </div>
            <div class='content'>
                <h2>$title</h2>
                <div class='event-details'>
                    <p><strong>Date:</strong> $formatted_date</p>
                    <p><strong>Time:</strong> $formatted_time</p>
    ";
    
    if (!empty($location)) {
        $message .= "<p><strong>Location:</strong> $location</p>";
    }
    
    if (!empty($description)) {
        $message .= "<p><strong>Description:</strong><br>" . nl2br(htmlspecialchars($description)) . "</p>";
    }
    
    $message .= "
                </div>
                <p>Please mark your calendar and plan to attend this event.</p>
                <p>For more details, please visit the school portal or contact the administration.</p>
            </div>
            <div class='footer'>
                <p>This is an automated notification from School Event System. Please do not reply to this email.</p>
                <p>&copy; " . date('Y') . " School Name. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    // Send emails
    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'holuwaseunisrael@gmail.com';
        $mail->Password   = 'ceae tepn tfyx oxjn';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = 465;
        
        $mail->setFrom('noreply@yourschool.com', 'School Event System');
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $message;
        $mail->AltBody = strip_tags($message);
        
        // Add all recipients
        foreach ($recipients as $email => $name) {
            $mail->addAddress($email, $name);
        }
        
        return $mail->send();
        
    } catch (Exception $e) {
        error_log("Email could not be sent. Mailer Error: {$mail->ErrorInfo}");
        return false;
    }
}

// Function to get recipients based on event audience
function getEventRecipients($conn, $event_id) {
    $recipients = [];
    
    // Get event details
    $event_query = "SELECT audience_type, target_id FROM events WHERE id = '$event_id'";
    $event_result = mysqli_query($conn, $event_query);
    $event = mysqli_fetch_assoc($event_result);
    
    if (!$event) return $recipients;
    
    $audience_type = $event['audience_type'];
    $target_id = $event['target_id'];
    
    if ($audience_type === 'all') {
        // Get all teachers
        $teachers_query = "SELECT email, full_name FROM users WHERE role='teacher' AND status='active' AND email != ''";
        $teachers_result = mysqli_query($conn, $teachers_query);
        while ($teacher = mysqli_fetch_assoc($teachers_result)) {
            $recipients[$teacher['email']] = $teacher['full_name'];
        }
        
        // Get all students and their parents
        $students_query = "SELECT s.email as student_email, s.full_name as student_name, 
                          p.email as parent_email, p.fullname as parent_name 
                          FROM students s 
                          LEFT JOIN parents p ON s.parent_id = p.id 
                          WHERE s.status='active' AND (s.email != '' OR p.email != '')";
        $students_result = mysqli_query($conn, $students_query);
        while ($student = mysqli_fetch_assoc($students_result)) {
            if (!empty($student['student_email'])) {
                $recipients[$student['student_email']] = $student['student_name'];
            }
            if (!empty($student['parent_email'])) {
                $recipients[$student['parent_email']] = $student['parent_name'];
            }
        }
        
    } elseif ($audience_type === 'class') {
        // Get class-specific recipients
        $class_id = str_replace('class_', '', $target_id);
        
        // Get students in this class and their parents
        $class_query = "SELECT s.email as student_email, s.full_name as student_name, 
                       p.email as parent_email, p.fullname as parent_name 
                       FROM students s 
                       LEFT JOIN parents p ON s.parent_id = p.id 
                       WHERE s.class = '$class_id' AND s.status='active' 
                       AND (s.email != '' OR p.email != '')";
        $class_result = mysqli_query($conn, $class_query);
        while ($student = mysqli_fetch_assoc($class_result)) {
            if (!empty($student['student_email'])) {
                $recipients[$student['student_email']] = $student['student_name'];
            }
            if (!empty($student['parent_email'])) {
                $recipients[$student['parent_email']] = $student['parent_name'];
            }
        }
        
        // Get class teacher if any
        $teacher_query = "SELECT u.email, u.full_name 
                         FROM users u 
                         WHERE u.role='teacher' AND u.status='active' 
                         AND u.id IN (SELECT teacher_id FROM classes WHERE id='$class_id')";
        $teacher_result = mysqli_query($conn, $teacher_query);
        if ($teacher = mysqli_fetch_assoc($teacher_result)) {
            $recipients[$teacher['email']] = $teacher['full_name'];
        }
        
    } elseif ($audience_type === 'teacher') {
        // Get specific teacher
        $teacher_id = str_replace('teacher_', '', $target_id);
        $teacher_query = "SELECT email, full_name FROM users WHERE id='$teacher_id' AND status='active'";
        $teacher_result = mysqli_query($conn, $teacher_query);
        if ($teacher = mysqli_fetch_assoc($teacher_result)) {
            $recipients[$teacher['email']] = $teacher['full_name'];
        }
    }
    
    return $recipients;
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Add Event
    if (isset($_POST['add_event'])) {
        $title = mysqli_real_escape_string($conn, $_POST['title']);
        $description = mysqli_real_escape_string($conn, $_POST['description']);
        $event_date = mysqli_real_escape_string($conn, $_POST['event_date']);
        $start_time = mysqli_real_escape_string($conn, $_POST['start_time']);
        $end_time = mysqli_real_escape_string($conn, $_POST['end_time']);
        $location = mysqli_real_escape_string($conn, $_POST['location']);
        $audience_type = mysqli_real_escape_string($conn, $_POST['audience_type']);
        $target_id = mysqli_real_escape_string($conn, $_POST['target_id']);
        
        if (empty($title) || empty($event_date) || empty($start_time) || empty($end_time)) {
            $error = "Please fill in all required fields";
        } else {
            // Handle image upload
            $image_path = '';
            if (isset($_FILES['event_image']) && $_FILES['event_image']['error'] == 0) {
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
                $file_name = $_FILES['event_image']['name'];
                $file_size = $_FILES['event_image']['size'];
                $file_tmp = $_FILES['event_image']['tmp_name'];
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                
                if (!in_array($file_ext, $allowed_extensions)) {
                    $error = "Invalid file type. Allowed: JPG, JPEG, PNG, GIF";
                } elseif ($file_size > 5242880) {
                    $error = "File size must be less than 5MB";
                } else {
                    $new_file_name = uniqid() . '_' . time() . '.' . $file_ext;
                    $upload_path = '../uploads/events/' . $new_file_name;
                    
                    if (!file_exists('../uploads/events/')) {
                        mkdir('../uploads/events/', 0777, true);
                    }
                    
                    if (move_uploaded_file($file_tmp, $upload_path)) {
                        $image_path = mysqli_real_escape_string($conn, $new_file_name);
                    } else {
                        $error = "Error uploading file";
                    }
                }
            }
            
            if (empty($error)) {
                $insert_query = "INSERT INTO events (title, description, event_date, start_time, end_time, 
                                location, audience_type, target_id, image_path, created_by) 
                                VALUES ('$title', '$description', '$event_date', '$start_time', '$end_time', 
                                        '$location', '$audience_type', '$target_id', '$image_path', '$admin_id')";
                
                if (mysqli_query($conn, $insert_query)) {
                    $event_id = mysqli_insert_id($conn);
                    $email_sent = sendEventNotifications($conn, $event_id, $title, $description, $event_date, $start_time, $end_time, $location);
                    $success = "Event created successfully!" . ($email_sent ? " Email notifications sent." : "");
                } else {
                    $error = "Error: " . mysqli_error($conn);
                    
                    if (!empty($image_path) && file_exists('../uploads/events/' . $image_path)) {
                        unlink('../uploads/events/' . $image_path);
                    }
                }
            }
        }
    }
    
    // Edit Event
    if (isset($_POST['edit_event'])) {
        $event_id = mysqli_real_escape_string($conn, $_POST['event_id']);
        $title = mysqli_real_escape_string($conn, $_POST['title']);
        $description = mysqli_real_escape_string($conn, $_POST['description']);
        $event_date = mysqli_real_escape_string($conn, $_POST['event_date']);
        $start_time = mysqli_real_escape_string($conn, $_POST['start_time']);
        $end_time = mysqli_real_escape_string($conn, $_POST['end_time']);
        $location = mysqli_real_escape_string($conn, $_POST['location']);
        $audience_type = mysqli_real_escape_string($conn, $_POST['audience_type']);
        $target_id = mysqli_real_escape_string($conn, $_POST['target_id']);
        
        if (empty($title) || empty($event_date) || empty($start_time) || empty($end_time)) {
            $error = "Please fill in all required fields";
        } else {
            // Get current image path
            $current_image_query = "SELECT image_path FROM events WHERE id = '$event_id'";
            $current_image_result = mysqli_query($conn, $current_image_query);
            $current_image = mysqli_fetch_assoc($current_image_result)['image_path'];
            
            // Handle new image upload
            $image_path = $current_image;
            if (isset($_FILES['event_image']) && $_FILES['event_image']['error'] == 0) {
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
                $file_name = $_FILES['event_image']['name'];
                $file_size = $_FILES['event_image']['size'];
                $file_tmp = $_FILES['event_image']['tmp_name'];
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                
                if (!in_array($file_ext, $allowed_extensions)) {
                    $error = "Invalid file type. Allowed: JPG, JPEG, PNG, GIF";
                } elseif ($file_size > 5242880) {
                    $error = "File size must be less than 5MB";
                } else {
                    $new_file_name = uniqid() . '_' . time() . '.' . $file_ext;
                    $upload_path = '../uploads/events/' . $new_file_name;
                    
                    if (!file_exists('../uploads/events/')) {
                        mkdir('../uploads/events/', 0777, true);
                    }
                    
                    if (move_uploaded_file($file_tmp, $upload_path)) {
                        $image_path = mysqli_real_escape_string($conn, $new_file_name);
                        
                        if (!empty($current_image) && file_exists('../uploads/events/' . $current_image)) {
                            unlink('../uploads/events/' . $current_image);
                        }
                    } else {
                        $error = "Error uploading file";
                    }
                }
            }
            
            if (empty($error)) {
                $update_query = "UPDATE events SET 
                                title = '$title',
                                description = '$description',
                                event_date = '$event_date',
                                start_time = '$start_time',
                                end_time = '$end_time',
                                location = '$location',
                                audience_type = '$audience_type',
                                target_id = '$target_id',
                                image_path = '$image_path',
                                updated_at = NOW()
                                WHERE id = '$event_id'";
                
                if (mysqli_query($conn, $update_query)) {
                    $success = "Event updated successfully!";
                    header("Location: events.php?success=Event+updated+successfully");
                    exit();
                } else {
                    $error = "Error: " . mysqli_error($conn);
                    
                    if ($image_path !== $current_image && file_exists('../uploads/events/' . $image_path)) {
                        unlink('../uploads/events/' . $image_path);
                    }
                }
            }
        }
    }
}

// Handle delete actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $id = mysqli_real_escape_string($conn, $_GET['id']);
    
    if ($action == 'delete') {
        // Get image path before deleting
        $image_query = "SELECT image_path FROM events WHERE id = '$id'";
        $image_result = mysqli_query($conn, $image_query);
        $image_data = mysqli_fetch_assoc($image_result);
        $image_path = $image_data['image_path'];
        
        $delete_query = "DELETE FROM events WHERE id = '$id'";
        if (mysqli_query($conn, $delete_query)) {
            if (!empty($image_path) && file_exists('../uploads/events/' . $image_path)) {
                unlink('../uploads/events/' . $image_path);
            }
            $success = "Event deleted successfully!";
            header("Location: events.php?success=Event+deleted+successfully");
            exit();
        } else {
            $error = "Error: " . mysqli_error($conn);
        }
    } elseif ($action == 'view') {
        // View event details
        $view_query = "SELECT e.*, u.full_name as created_by_name 
                      FROM events e 
                      LEFT JOIN users u ON e.created_by = u.id 
                      WHERE e.id = '$id'";
        $view_result = mysqli_query($conn, $view_query);
        $event = mysqli_fetch_assoc($view_result);
    }
}

// Pagination setup
$limit = 9;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Get total number of events
$count_query = "SELECT COUNT(*) as total FROM events";
$count_result = mysqli_query($conn, $count_query);
$count_data = mysqli_fetch_assoc($count_result);
$total_events = $count_data['total'];
$total_pages = ceil($total_events / $limit);

// Fetch events with pagination
$events_query = "SELECT e.*, u.full_name as created_by_name 
                FROM events e 
                LEFT JOIN users u ON e.created_by = u.id 
                ORDER BY e.event_date DESC, e.start_time DESC
                LIMIT $limit OFFSET $offset";
$events_result = mysqli_query($conn, $events_query);

// Fetch classes for audience selection
$classes_query = "SELECT id, class_name FROM classes WHERE status='active' ORDER BY class_name";
$classes_result = mysqli_query($conn, $classes_query);

// Fetch teachers for audience selection
$teachers_query = "SELECT id, full_name FROM users WHERE role='teacher' AND status='active' ORDER BY full_name";
$teachers_result = mysqli_query($conn, $teachers_query);

// Check for success message from redirect
if (isset($_GET['success'])) {
    $success = urldecode($_GET['success']);
}

ob_end_flush();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Management - <?php echo $_SESSION['user_name'] ?? 'Administrator'; ?></title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .dashboard-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            transition: all 0.3s ease;
            border: 1px solid #e5e7eb;
        }
        
        .dashboard-card:hover {
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
        }
        
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            position: relative;
            transition: all 0.3s ease;
            border-left: 4px solid;
            border: 1px solid #e5e7eb;
        }
        
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
        }
        
        .stat-card.upcoming { border-left-color: #3b82f6; }
        .stat-card.past { border-left-color: #6b7280; }
        .stat-card.today { border-left-color: #10b981; }
        .stat-card.total { border-left-color: #8b5cf6; }
        
        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        
        .stat-icon.upcoming { background: rgba(59, 130, 246, 0.1); color: #3b82f6; }
        .stat-icon.past { background: rgba(107, 114, 128, 0.1); color: #6b7280; }
        .stat-icon.today { background: rgba(16, 185, 129, 0.1); color: #10b981; }
        .stat-icon.total { background: rgba(139, 92, 246, 0.1); color: #8b5cf6; }
        
        .quick-action-card {
            transition: all 0.2s ease;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 1.25rem;
            text-align: center;
            background: white;
        }
        
        .quick-action-card:hover {
            border-color: #3b82f6;
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -5px rgba(59, 130, 246, 0.1);
        }
        
        .gradient-text {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .event-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .badge-upcoming {
            background: #dbeafe;
            color: #1e40af;
        }
        
        .badge-past {
            background: #f3f4f6;
            color: #374151;
        }
        
        .badge-today {
            background: #dcfce7;
            color: #166534;
        }
        
        .badge-all {
            background: #f3e8ff;
            color: #5b21b6;
        }
        
        .badge-class {
            background: #fef3c7;
            color: #92400e;
        }
        
        .badge-teacher {
            background: #dbeafe;
            color: #1e40af;
        }
        
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        @keyframes fade-in-up {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .animate-fade-in-up {
            animation: fade-in-up 0.5s ease-out forwards;
        }
        
        .tab-btn {
            padding: 12px 24px;
            font-weight: 500;
            border-bottom: 2px solid transparent;
            transition: all 0.3s ease;
        }
        
        .tab-btn.active {
            color: #3b82f6;
            border-bottom-color: #3b82f6;
        }
        
        .tab-btn:hover:not(.active) {
            color: #4b5563;
            border-bottom-color: #d1d5db;
        }
        
        .form-card {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            border: 1px solid #e5e7eb;
        }
        
        .event-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 8px;
        }
        
        .event-card {
            transition: all 0.3s ease;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            overflow: hidden;
        }
        
        .event-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
        }
        
        .pagination-btn {
            padding: 8px 16px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            transition: all 0.3s ease;
        }
        
        .pagination-btn:hover {
            background: #f3f4f6;
        }
        
        .pagination-btn.active {
            background: #3b82f6;
            color: white;
            border-color: #3b82f6;
        }
        
        .no-data {
            padding: 4rem 2rem;
            text-align: center;
            color: #6b7280;
        }
        
        .no-data-icon {
            font-size: 3rem;
            opacity: 0.5;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body class="bg-gray-50">
<main class="main">
    <div class="container mx-auto px-2 py-2">
        <!-- Header Section -->
        <div class="mb-8">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div>
                    <h1 class="text-2xl md:text-3xl font-bold text-gray-800">Event Management System</h1>
                    <p class="text-gray-600 mt-1">Create and manage school events with automated notifications</p>
                </div>
                <div class="flex items-center gap-4">
                    <div class="text-right hidden md:block">
                        <p class="text-sm text-gray-600"><?php echo date('l, F j, Y'); ?></p>
                        <p class="text-sm text-gray-600 font-medium" id="current-time"><?php echo date('H:i:s'); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stats Overview -->
        <?php
        // Calculate event statistics
        $today = date('Y-m-d');
        $upcoming_query = "SELECT COUNT(*) as count FROM events WHERE event_date > '$today'";
        $past_query = "SELECT COUNT(*) as count FROM events WHERE event_date < '$today'";
        $today_query = "SELECT COUNT(*) as count FROM events WHERE event_date = '$today'";
        
        $upcoming_result = mysqli_query($conn, $upcoming_query);
        $past_result = mysqli_query($conn, $past_query);
        $today_result = mysqli_query($conn, $today_query);
        
        $upcoming_count = mysqli_fetch_assoc($upcoming_result)['count'] ?? 0;
        $past_count = mysqli_fetch_assoc($past_result)['count'] ?? 0;
        $today_count = mysqli_fetch_assoc($today_result)['count'] ?? 0;
        ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
            <div class="stat-card total">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-2xl font-bold text-gray-800"><?php echo $total_events; ?></h3>
                        <p class="text-gray-600 text-sm mt-1">Total Events</p>
                    </div>
                    <div class="stat-icon total">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-t border-gray-100">
                    <div class="text-sm text-purple-600 flex items-center gap-1">
                        <i class="fas fa-chart-bar"></i>
                        <span>All time events</span>
                    </div>
                </div>
            </div>
            
            <div class="stat-card upcoming">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-2xl font-bold text-gray-800"><?php echo $upcoming_count; ?></h3>
                        <p class="text-gray-600 text-sm mt-1">Upcoming</p>
                    </div>
                    <div class="stat-icon upcoming">
                        <i class="fas fa-calendar-plus"></i>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-t border-gray-100">
                    <div class="text-sm text-blue-600 flex items-center gap-1">
                        <i class="fas fa-arrow-up"></i>
                        <span>Future events scheduled</span>
                    </div>
                </div>
            </div>
            
            <div class="stat-card today">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-2xl font-bold text-gray-800"><?php echo $today_count; ?></h3>
                        <p class="text-gray-600 text-sm mt-1">Today's Events</p>
                    </div>
                    <div class="stat-icon today">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-t border-gray-100">
                    <div class="text-sm text-green-600 flex items-center gap-1">
                        <i class="fas fa-bell"></i>
                        <span>Happening today</span>
                    </div>
                </div>
            </div>
            
            <div class="stat-card past">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-2xl font-bold text-gray-800"><?php echo $past_count; ?></h3>
                        <p class="text-gray-600 text-sm mt-1">Past Events</p>
                    </div>
                    <div class="stat-icon past">
                        <i class="fas fa-history"></i>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-t border-gray-100">
                    <div class="text-sm text-gray-600 flex items-center gap-1">
                        <i class="fas fa-archive"></i>
                        <span>Completed events</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Messages -->
        <?php if (!empty($success)): ?>
            <div id="success-message" class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4 animate-fade-in-up">
                <div class="flex items-center">
                    <i class="fas fa-check-circle mr-2"></i>
                    <span><?php echo $success; ?></span>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div id="error-message" class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4 animate-fade-in-up">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    <span><?php echo $error; ?></span>
                </div>
            </div>
        <?php endif; ?>

        <!-- Main Content Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
            <!-- Left Column - Event Cards -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Quick Actions -->
                <div class="dashboard-card">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-bolt text-blue-600"></i>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-800">Quick Actions</h3>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-3">
                        <button onclick="openTab('events-tab')" 
                                class="quick-action-card group text-left cursor-pointer">
                            <div class="w-10 h-10 bg-blue-50 rounded-lg flex items-center justify-center mb-3 group-hover:bg-blue-100 transition-colors">
                                <i class="fas fa-calendar-alt text-blue-600 text-lg"></i>
                            </div>
                            <p class="text-sm font-medium text-gray-800">View All Events</p>
                        </button>
                        
                        <button onclick="openTab('add-event-tab')" 
                                class="quick-action-card group text-left cursor-pointer">
                            <div class="w-10 h-10 bg-green-50 rounded-lg flex items-center justify-center mb-3 group-hover:bg-green-100 transition-colors">
                                <i class="fas fa-plus-circle text-green-600 text-lg"></i>
                            </div>
                            <p class="text-sm font-medium text-gray-800">Create New Event</p>
                        </button>
                        
                        <a href="event_reports.php" 
                           class="quick-action-card group">
                            <div class="w-10 h-10 bg-purple-50 rounded-lg flex items-center justify-center mb-3 group-hover:bg-purple-100 transition-colors">
                                <i class="fas fa-chart-bar text-purple-600 text-lg"></i>
                            </div>
                            <p class="text-sm font-medium text-gray-800">Event Reports</p>
                        </a>
                        
                        <a href="#" 
                           class="quick-action-card group">
                            <div class="w-10 h-10 bg-orange-50 rounded-lg flex items-center justify-center mb-3 group-hover:bg-orange-100 transition-colors">
                                <i class="fas fa-envelope text-orange-600 text-lg"></i>
                            </div>
                            <p class="text-sm font-medium text-gray-800">Notification Settings</p>
                        </a>
                    </div>
                </div>

                <!-- Events List -->
                <div id="events-tab" class="tab-content">
                    <div class="dashboard-card">
                        <div class="flex justify-between items-center mb-6">
                            <h3 class="text-xl font-bold text-gray-800">All Events</h3>
                            <div class="flex items-center gap-2">
                                <button onclick="openTab('add-event-tab')" 
                                        class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
                                    <i class="fas fa-plus"></i> New Event
                                </button>
                            </div>
                        </div>
                        
                        <?php if (mysqli_num_rows($events_result) > 0): ?>
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-2 gap-6">
                                <?php while($event = mysqli_fetch_assoc($events_result)): 
                                    $event_date = new DateTime($event['event_date']);
                                    $start_time = new DateTime($event['start_time']);
                                    $end_time = new DateTime($event['end_time']);
                                    $is_past = $event_date < new DateTime();
                                    $is_today = $event_date->format('Y-m-d') == date('Y-m-d');
                                    
                                    // Determine audience badge
                                    $audience_badge = '';
                                    $audience_text = '';
                                    if ($event['audience_type'] == 'all') {
                                        $audience_badge = 'badge-all';
                                        $audience_text = 'All';
                                    } elseif ($event['audience_type'] == 'class') {
                                        $audience_badge = 'badge-class';
                                        $audience_text = 'Class';
                                    } elseif ($event['audience_type'] == 'teacher') {
                                        $audience_badge = 'badge-teacher';
                                        $audience_text = 'Teacher';
                                    }
                                ?>
                                    <div class="event-card animate-fade-in-up">
                                        <?php if (!empty($event['image_path'])): ?>
                                            <img src="../uploads/events/<?php echo $event['image_path']; ?>" 
                                                 alt="<?php echo htmlspecialchars($event['title']); ?>" 
                                                 class="w-full h-48 object-cover">
                                        <?php else: ?>
                                            <div class="w-full h-48 bg-gradient-to-r from-blue-500 to-indigo-600 flex items-center justify-center">
                                                <i class="fas fa-calendar-day text-white text-4xl"></i>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div class="p-4">
                                            <div class="flex justify-between items-start mb-3">
                                                <h4 class="text-lg font-semibold text-gray-800 line-clamp-1">
                                                    <?php echo htmlspecialchars($event['title']); ?>
                                                </h4>
                                                <div class="flex items-center gap-2">
                                                    <span class="event-badge <?php echo $is_today ? 'badge-today' : ($is_past ? 'badge-past' : 'badge-upcoming'); ?>">
                                                        <?php echo $is_today ? 'Today' : ($is_past ? 'Past' : 'Upcoming'); ?>
                                                    </span>
                                                    <span class="event-badge <?php echo $audience_badge; ?>">
                                                        <?php echo $audience_text; ?>
                                                    </span>
                                                </div>
                                            </div>
                                            
                                            <div class="space-y-2 mb-4">
                                                <div class="flex items-center text-sm text-gray-600">
                                                    <i class="fas fa-calendar-day w-5 mr-2"></i>
                                                    <span><?php echo $event_date->format('F j, Y'); ?></span>
                                                </div>
                                                <div class="flex items-center text-sm text-gray-600">
                                                    <i class="fas fa-clock w-5 mr-2"></i>
                                                    <span><?php echo $start_time->format('g:i A') . ' - ' . $end_time->format('g:i A'); ?></span>
                                                </div>
                                                <?php if (!empty($event['location'])): ?>
                                                    <div class="flex items-center text-sm text-gray-600">
                                                        <i class="fas fa-map-marker-alt w-5 mr-2"></i>
                                                        <span><?php echo htmlspecialchars($event['location']); ?></span>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <?php if (!empty($event['description'])): ?>
                                                <p class="text-sm text-gray-700 mb-4 line-clamp-2">
                                                    <?php echo htmlspecialchars($event['description']); ?>
                                                </p>
                                            <?php endif; ?>
                                            
                                            <div class="flex justify-between items-center mt-4 pt-4 border-t border-gray-100">
                                                <div class="text-xs text-gray-500">
                                                    <i class="fas fa-user mr-1"></i>
                                                    <?php echo htmlspecialchars($event['created_by_name']); ?>
                                                </div>
                                                <div class="flex gap-2">
                                                    <a href="?action=view&id=<?php echo $event['id']; ?>" 
                                                       class="text-blue-600 hover:text-blue-800 p-2 rounded-full hover:bg-blue-50 transition-colors"
                                                       title="View">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="?action=edit&id=<?php echo $event['id']; ?>" 
                                                       class="text-yellow-600 hover:text-yellow-800 p-2 rounded-full hover:bg-yellow-50 transition-colors"
                                                       title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="?action=delete&id=<?php echo $event['id']; ?>" 
                                                       class="text-red-600 hover:text-red-800 p-2 rounded-full hover:bg-red-50 transition-colors"
                                                       onclick="return confirm('Are you sure you want to delete this event?')"
                                                       title="Delete">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                            
                            <!-- Pagination -->
                            <?php if ($total_pages > 1): ?>
                            <div class="flex justify-center mt-8">
                                <nav class="flex items-center space-x-2">
                                    <?php if ($page > 1): ?>
                                        <a href="?page=<?php echo $page - 1; ?>" 
                                           class="pagination-btn hover:bg-gray-100">
                                            <i class="fas fa-chevron-left"></i>
                                        </a>
                                    <?php endif; ?>
                                    
                                    <?php 
                                    $start_page = max(1, $page - 2);
                                    $end_page = min($total_pages, $start_page + 4);
                                    
                                    if ($end_page - $start_page < 4) {
                                        $start_page = max(1, $end_page - 4);
                                    }
                                    
                                    for ($i = $start_page; $i <= $end_page; $i++): 
                                    ?>
                                        <a href="?page=<?php echo $i; ?>" 
                                           class="pagination-btn <?php echo $i == $page ? 'active' : ''; ?>">
                                            <?php echo $i; ?>
                                        </a>
                                    <?php endfor; ?>
                                    
                                    <?php if ($page < $total_pages): ?>
                                        <a href="?page=<?php echo $page + 1; ?>" 
                                           class="pagination-btn hover:bg-gray-100">
                                            <i class="fas fa-chevron-right"></i>
                                        </a>
                                    <?php endif; ?>
                                </nav>
                            </div>
                            <?php endif; ?>
                            
                        <?php else: ?>
                            <div class="no-data">
                                <div class="no-data-icon">
                                    <i class="fas fa-calendar-times"></i>
                                </div>
                                <h3 class="text-lg font-medium mb-2">No Events Found</h3>
                                <p class="text-gray-500 mb-4">No events have been created yet.</p>
                                <button onclick="openTab('add-event-tab')" 
                                        class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg flex items-center gap-2 mx-auto">
                                    <i class="fas fa-plus-circle"></i> Create Your First Event
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Add Event Form -->
                <div id="add-event-tab" class="tab-content hidden">
                    <div class="form-card">
                        <div class="flex items-center gap-3 mb-6">
                            <div class="w-10 h-10 bg-gradient-to-r from-green-500 to-emerald-600 rounded-lg flex items-center justify-center">
                                <i class="fas fa-plus-circle text-white"></i>
                            </div>
                            <h3 class="text-xl font-bold text-gray-800">Create New Event</h3>
                        </div>
                        
                        <form method="POST" enctype="multipart/form-data" class="space-y-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        <span class="text-red-500">*</span> Event Title
                                    </label>
                                    <input type="text" name="title" required 
                                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors"
                                           placeholder="Enter event title">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        <span class="text-red-500">*</span> Event Date
                                    </label>
                                    <input type="date" name="event_date" required 
                                           min="<?php echo date('Y-m-d'); ?>"
                                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        <span class="text-red-500">*</span> Start Time
                                    </label>
                                    <input type="time" name="start_time" required 
                                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        <span class="text-red-500">*</span> End Time
                                    </label>
                                    <input type="time" name="end_time" required 
                                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        Location
                                    </label>
                                    <input type="text" name="location" 
                                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors"
                                           placeholder="Enter event location">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        Audience Type
                                    </label>
                                    <select name="audience_type" 
                                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors"
                                            onchange="toggleTargetField(this.value)">
                                        <option value="all">Everyone</option>
                                        <option value="class">Specific Class</option>
                                        <option value="teacher">Specific Teacher</option>
                                    </select>
                                </div>
                                
                                <div id="target-field" class="hidden">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        Select Target
                                    </label>
                                    <select name="target_id" 
                                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
                                        <option value="">Select Target</option>
                                        <optgroup label="Classes">
                                            <?php 
                                            mysqli_data_seek($classes_result, 0);
                                            while($class = mysqli_fetch_assoc($classes_result)): ?>
                                                <option value="class_<?php echo $class['id']; ?>">
                                                    <?php echo htmlspecialchars($class['class_name']); ?>
                                                </option>
                                            <?php endwhile; ?>
                                        </optgroup>
                                        <optgroup label="Teachers">
                                            <?php 
                                            mysqli_data_seek($teachers_result, 0);
                                            while($teacher = mysqli_fetch_assoc($teachers_result)): ?>
                                                <option value="teacher_<?php echo $teacher['id']; ?>">
                                                    <?php echo htmlspecialchars($teacher['full_name']); ?>
                                                </option>
                                            <?php endwhile; ?>
                                        </optgroup>
                                    </select>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        Event Image (Max 5MB)
                                    </label>
                                    <div class="border-2 border-dashed border-gray-300 rounded-lg p-4 text-center hover:border-blue-500 transition-colors">
                                        <input type="file" name="event_image" accept="image/*" 
                                               class="hidden" id="event-image-input">
                                        <label for="event-image-input" class="cursor-pointer">
                                            <div class="flex flex-col items-center">
                                                <i class="fas fa-cloud-upload-alt text-3xl text-gray-400 mb-2"></i>
                                                <p class="text-sm text-gray-600">Click to upload image</p>
                                                <p class="text-xs text-gray-500 mt-1">JPG, JPEG, PNG, GIF (Max 5MB)</p>
                                            </div>
                                        </label>
                                    </div>
                                    <div id="image-preview" class="mt-2 hidden">
                                        <img id="preview-image" class="w-32 h-32 object-cover rounded-lg">
                                    </div>
                                </div>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Description
                                </label>
                                <textarea name="description" rows="4" 
                                          class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors"
                                          placeholder="Enter event description"></textarea>
                            </div>
                            
                            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                                <div class="flex items-start gap-3">
                                    <i class="fas fa-info-circle text-blue-600 mt-1"></i>
                                    <div>
                                        <p class="text-sm font-medium text-blue-800">Notification Information</p>
                                        <p class="text-xs text-blue-700">Email notifications will be automatically sent to all selected audience members when this event is created.</p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="flex justify-center gap-4">
                                <button type="button" onclick="openTab('events-tab')" 
                                        class="px-6 py-3 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors flex items-center gap-2">
                                    <i class="fas fa-times"></i> Cancel
                                </button>
                                <button type="submit" name="add_event" 
                                        class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-8 py-3 rounded-lg font-medium flex items-center gap-2 shadow-lg hover:shadow-xl transition-all">
                                    <i class="fas fa-calendar-plus"></i> Create Event
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- View Event Tab -->
                <?php if (isset($_GET['action']) && $_GET['action'] == 'view' && isset($event)): ?>
                <div id="view-event-tab" class="tab-content">
                    <div class="form-card">
                        <div class="flex justify-between items-start mb-6">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-gradient-to-r from-blue-500 to-indigo-600 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-calendar-day text-white"></i>
                                </div>
                                <h3 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($event['title']); ?></h3>
                            </div>
                            <div class="flex gap-2">
                                <a href="?action=edit&id=<?php echo $event['id']; ?>" 
                                   class="bg-gradient-to-r from-yellow-500 to-amber-600 hover:from-yellow-600 hover:to-amber-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <button onclick="openTab('events-tab')" 
                                        class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
                                    <i class="fas fa-arrow-left"></i> Back
                                </button>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
                            <?php if (!empty($event['image_path'])): ?>
                                <div class="lg:col-span-2">
                                    <img src="../uploads/events/<?php echo $event['image_path']; ?>" 
                                         alt="<?php echo htmlspecialchars($event['title']); ?>" 
                                         class="w-full h-64 object-cover rounded-lg shadow-lg">
                                </div>
                            <?php endif; ?>
                            
                            <div class="bg-gray-50 p-6 rounded-lg">
                                <h4 class="text-lg font-semibold text-gray-800 mb-4">Event Details</h4>
                                <div class="space-y-4">
                                    <div class="flex items-center">
                                        <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center mr-3">
                                            <i class="fas fa-calendar-day text-blue-600"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm text-gray-600">Date</p>
                                            <p class="font-medium"><?php echo date('F j, Y', strtotime($event['event_date'])); ?></p>
                                        </div>
                                    </div>
                                    
                                    <div class="flex items-center">
                                        <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center mr-3">
                                            <i class="fas fa-clock text-blue-600"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm text-gray-600">Time</p>
                                            <p class="font-medium">
                                                <?php echo date('g:i A', strtotime($event['start_time'])) . ' - ' . date('g:i A', strtotime($event['end_time'])); ?>
                                            </p>
                                        </div>
                                    </div>
                                    
                                    <?php if (!empty($event['location'])): ?>
                                        <div class="flex items-center">
                                            <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center mr-3">
                                                <i class="fas fa-map-marker-alt text-blue-600"></i>
                                            </div>
                                            <div>
                                                <p class="text-sm text-gray-600">Location</p>
                                                <p class="font-medium"><?php echo htmlspecialchars($event['location']); ?></p>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="flex items-center">
                                        <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center mr-3">
                                            <i class="fas fa-users text-blue-600"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm text-gray-600">Audience</p>
                                            <p class="font-medium">
                                                <?php 
                                                if ($event['audience_type'] == 'all') {
                                                    echo 'Everyone';
                                                } elseif ($event['audience_type'] == 'class') {
                                                    echo 'Specific Class';
                                                } elseif ($event['audience_type'] == 'teacher') {
                                                    echo 'Specific Teacher';
                                                }
                                                ?>
                                            </p>
                                        </div>
                                    </div>
                                    
                                    <div class="flex items-center">
                                        <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center mr-3">
                                            <i class="fas fa-user text-blue-600"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm text-gray-600">Created by</p>
                                            <p class="font-medium"><?php echo htmlspecialchars($event['created_by_name']); ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <?php if (!empty($event['description'])): ?>
                                <div class="bg-white p-6 rounded-lg border border-gray-200">
                                    <h4 class="text-lg font-semibold text-gray-800 mb-3">Description</h4>
                                    <div class="text-gray-700 leading-relaxed">
                                        <?php echo nl2br(htmlspecialchars($event['description'])); ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Edit Event Tab -->
                <?php if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])): 
                    $edit_id = mysqli_real_escape_string($conn, $_GET['id']);
                    $edit_query = "SELECT * FROM events WHERE id = '$edit_id'";
                    $edit_result = mysqli_query($conn, $edit_query);
                    
                    if (mysqli_num_rows($edit_result) > 0) {
                        $edit_event = mysqli_fetch_assoc($edit_result);
                    } else {
                        $error = "Event not found!";
                    }
                ?>
                    <?php if (isset($edit_event)): ?>
                    <div id="edit-event-tab" class="tab-content">
                        <div class="form-card">
                            <div class="flex items-center gap-3 mb-6">
                                <div class="w-10 h-10 bg-gradient-to-r from-yellow-500 to-amber-600 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-edit text-white"></i>
                                </div>
                                <h3 class="text-xl font-bold text-gray-800">Edit Event</h3>
                            </div>
                            
                            <form method="POST" enctype="multipart/form-data" class="space-y-6">
                                <input type="hidden" name="event_id" value="<?php echo $edit_event['id']; ?>">
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            <span class="text-red-500">*</span> Event Title
                                        </label>
                                        <input type="text" name="title" value="<?php echo htmlspecialchars($edit_event['title']); ?>" required 
                                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
                                    </div>
                                    
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            <span class="text-red-500">*</span> Event Date
                                        </label>
                                        <input type="date" name="event_date" value="<?php echo $edit_event['event_date']; ?>" required 
                                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
                                    </div>
                                    
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            <span class="text-red-500">*</span> Start Time
                                        </label>
                                        <input type="time" name="start_time" value="<?php echo $edit_event['start_time']; ?>" required 
                                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
                                    </div>
                                    
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            <span class="text-red-500">*</span> End Time
                                        </label>
                                        <input type="time" name="end_time" value="<?php echo $edit_event['end_time']; ?>" required 
                                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
                                    </div>
                                    
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            Location
                                        </label>
                                        <input type="text" name="location" value="<?php echo htmlspecialchars($edit_event['location']); ?>" 
                                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
                                    </div>
                                    
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            Audience Type
                                        </label>
                                        <select name="audience_type" 
                                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors"
                                                onchange="toggleTargetField(this.value)">
                                            <option value="all" <?php echo $edit_event['audience_type'] == 'all' ? 'selected' : ''; ?>>Everyone</option>
                                            <option value="class" <?php echo $edit_event['audience_type'] == 'class' ? 'selected' : ''; ?>>Specific Class</option>
                                            <option value="teacher" <?php echo $edit_event['audience_type'] == 'teacher' ? 'selected' : ''; ?>>Specific Teacher</option>
                                        </select>
                                    </div>
                                    
                                    <div id="edit-target-field" class="<?php echo empty($edit_event['target_id']) ? 'hidden' : ''; ?>">
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            Select Target
                                        </label>
                                        <select name="target_id" 
                                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
                                            <option value="">Select Target</option>
                                            <optgroup label="Classes">
                                                <?php 
                                                mysqli_data_seek($classes_result, 0);
                                                while($class = mysqli_fetch_assoc($classes_result)): 
                                                    $value = "class_{$class['id']}";
                                                    $selected = $edit_event['target_id'] == $value ? 'selected' : '';
                                                ?>
                                                    <option value="<?php echo $value; ?>" <?php echo $selected; ?>>
                                                        <?php echo htmlspecialchars($class['class_name']); ?>
                                                    </option>
                                                <?php endwhile; ?>
                                            </optgroup>
                                            <optgroup label="Teachers">
                                                <?php 
                                                mysqli_data_seek($teachers_result, 0);
                                                while($teacher = mysqli_fetch_assoc($teachers_result)): 
                                                    $value = "teacher_{$teacher['id']}";
                                                    $selected = $edit_event['target_id'] == $value ? 'selected' : '';
                                                ?>
                                                    <option value="<?php echo $value; ?>" <?php echo $selected; ?>>
                                                        <?php echo htmlspecialchars($teacher['full_name']); ?>
                                                    </option>
                                                <?php endwhile; ?>
                                            </optgroup>
                                        </select>
                                    </div>
                                    
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            Event Image (Max 5MB)
                                        </label>
                                        <div class="border-2 border-dashed border-gray-300 rounded-lg p-4 text-center hover:border-blue-500 transition-colors">
                                            <input type="file" name="event_image" accept="image/*" 
                                                   class="hidden" id="edit-event-image-input">
                                            <label for="edit-event-image-input" class="cursor-pointer">
                                                <div class="flex flex-col items-center">
                                                    <i class="fas fa-cloud-upload-alt text-3xl text-gray-400 mb-2"></i>
                                                    <p class="text-sm text-gray-600">Click to upload new image</p>
                                                    <p class="text-xs text-gray-500 mt-1">JPG, JPEG, PNG, GIF (Max 5MB)</p>
                                                </div>
                                            </label>
                                        </div>
                                        <?php if (!empty($edit_event['image_path'])): ?>
                                            <div class="mt-2">
                                                <p class="text-sm text-gray-600 mb-1">Current Image:</p>
                                                <img src="../uploads/events/<?php echo $edit_event['image_path']; ?>" 
                                                     alt="Current event image" class="w-32 h-32 object-cover rounded-lg shadow">
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        Description
                                    </label>
                                    <textarea name="description" rows="4" 
                                              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors"><?php echo htmlspecialchars($edit_event['description']); ?></textarea>
                                </div>
                                
                                <div class="flex justify-center gap-4">
                                    <a href="events.php" 
                                       class="px-6 py-3 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors flex items-center gap-2">
                                        <i class="fas fa-times"></i> Cancel
                                    </a>
                                    <button type="submit" name="edit_event" 
                                            class="bg-gradient-to-r from-yellow-500 to-amber-600 hover:from-yellow-600 hover:to-amber-700 text-white px-8 py-3 rounded-lg font-medium flex items-center gap-2 shadow-lg hover:shadow-xl transition-all">
                                        <i class="fas fa-save"></i> Update Event
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <!-- Right Column - Info & Filters -->
            <div class="space-y-6">
                <!-- Notification Info -->
                <div class="dashboard-card">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-bell text-green-600"></i>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-800">Notification System</h3>
                    </div>
                    
                    <div class="space-y-3">
                        <div class="flex items-start gap-2">
                            <i class="fas fa-check-circle text-green-500 mt-1"></i>
                            <div>
                                <p class="text-sm font-medium text-gray-800">Automatic Emails</p>
                                <p class="text-xs text-gray-600">Notifications sent to selected audience</p>
                            </div>
                        </div>
                        
                        <div class="flex items-start gap-2">
                            <i class="fas fa-users text-blue-500 mt-1"></i>
                            <div>
                                <p class="text-sm font-medium text-gray-800">Audience Targeting</p>
                                <p class="text-xs text-gray-600">Send to specific classes, teachers, or everyone</p>
                            </div>
                        </div>
                        
                        <div class="flex items-start gap-2">
                            <i class="fas fa-image text-purple-500 mt-1"></i>
                            <div>
                                <p class="text-sm font-medium text-gray-800">Rich Media Support</p>
                                <p class="text-xs text-gray-600">Add images to make events more engaging</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Event Calendar -->
                <div class="dashboard-card">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold text-gray-800">Event Calendar</h3>
                        <span class="text-sm text-gray-500"><?php echo date('F Y'); ?></span>
                    </div>
                    
                    <div class="grid grid-cols-7 gap-1 mb-2">
                        <?php 
                        $days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
                        foreach ($days as $day): 
                        ?>
                            <div class="text-center text-xs font-medium text-gray-500 py-1">
                                <?php echo $day; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="grid grid-cols-7 gap-1">
                        <?php
                        $first_day_of_month = date('N', strtotime(date('Y-m-01')));
                        $days_in_month = date('t');
                        $today = date('j');
                        
                        // Fill empty days
                        for ($i = 1; $i < $first_day_of_month; $i++) {
                            echo '<div class="h-8"></div>';
                        }
                        
                        // Fill days
                        for ($day = 1; $day <= $days_in_month; $day++) {
                            $is_today = ($day == $today);
                            $has_event = false; // You can implement event checking here
                            
                            $classes = "h-8 flex items-center justify-center text-sm rounded ";
                            $classes .= $is_today ? 'bg-blue-600 text-white font-medium' : 'text-gray-700';
                            $classes .= $has_event ? ' ring-2 ring-blue-300' : '';
                            
                            echo '<div class="' . $classes . '">' . $day . '</div>';
                        }
                        ?>
                    </div>
                </div>

                <!-- Upcoming Events -->
                <?php
                $upcoming_query = "SELECT id, title, event_date, start_time 
                                  FROM events 
                                  WHERE event_date >= CURDATE() 
                                  ORDER BY event_date ASC, start_time ASC 
                                  LIMIT 3";
                $upcoming_result = mysqli_query($conn, $upcoming_query);
                ?>
                <div class="dashboard-card">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-calendar-check text-blue-600"></i>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-800">Upcoming Events</h3>
                    </div>
                    
                    <?php if (mysqli_num_rows($upcoming_result) > 0): ?>
                        <div class="space-y-3">
                            <?php while($upcoming = mysqli_fetch_assoc($upcoming_result)): ?>
                                <a href="?action=view&id=<?php echo $upcoming['id']; ?>" 
                                   class="flex items-center gap-3 p-3 rounded-lg hover:bg-blue-50 transition-colors group">
                                    <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center flex-shrink-0 group-hover:bg-blue-200 transition-colors">
                                        <i class="fas fa-calendar-day text-blue-600"></i>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-medium text-gray-800 truncate"><?php echo htmlspecialchars($upcoming['title']); ?></p>
                                        <p class="text-xs text-gray-600">
                                            <?php echo date('M j', strtotime($upcoming['event_date'])); ?> • 
                                            <?php echo date('g:i A', strtotime($upcoming['start_time'])); ?>
                                        </p>
                                    </div>
                                    <i class="fas fa-chevron-right text-gray-400 group-hover:text-blue-600 transition-colors"></i>
                                </a>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4 text-gray-500">
                            <i class="fas fa-calendar-times text-2xl mb-2 opacity-50"></i>
                            <p class="text-sm">No upcoming events</p>
                        </div>
                    <?php endif; ?>
                    
                    <div class="mt-4 pt-4 border-t border-gray-100">
                        <a href="#" onclick="openTab('add-event-tab')" 
                           class="text-blue-600 hover:text-blue-800 text-sm font-medium flex items-center gap-2">
                            <i class="fas fa-plus"></i> Schedule New Event
                        </a>
                    </div>
                </div>

                <!-- Event Statistics -->
                <div class="dashboard-card">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-chart-pie text-purple-600"></i>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-800">Event Statistics</h3>
                    </div>
                    
                    <div class="space-y-3">
                        <div class="flex justify-between items-center">
                            <span class="text-sm text-gray-600">Total Events</span>
                            <span class="text-sm font-medium text-gray-800"><?php echo $total_events; ?></span>
                        </div>
                        
                        <div class="flex justify-between items-center">
                            <span class="text-sm text-gray-600">This Month</span>
                            <span class="text-sm font-medium text-gray-800">
                                <?php
                                $month_start = date('Y-m-01');
                                $month_end = date('Y-m-t');
                                $month_query = "SELECT COUNT(*) as count FROM events 
                                               WHERE event_date BETWEEN '$month_start' AND '$month_end'";
                                $month_result = mysqli_query($conn, $month_query);
                                $month_count = mysqli_fetch_assoc($month_result)['count'] ?? 0;
                                echo $month_count;
                                ?>
                            </span>
                        </div>
                        
                        <div class="flex justify-between items-center">
                            <span class="text-sm text-gray-600">Email Notifications</span>
                            <span class="text-sm font-medium text-gray-800">Enabled</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
// ==================================================
// EVENT MANAGEMENT JAVASCRIPT
// ==================================================

$(document).ready(function() {
    console.log('Event management system initialized');
    
    // Update time every second
    updateCurrentTime();
    setInterval(updateCurrentTime, 1000);
    
    // Initialize tab based on URL
    initializeTabs();
    
    // Initialize image preview
    initializeImagePreview();
    
    // Add animation to cards
    animateCards();
});

// Update current time
function updateCurrentTime() {
    const now = new Date();
    const timeString = now.toLocaleTimeString('en-US', { 
        hour12: false,
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit'
    });
    $('#current-time').text(timeString);
}

// Initialize tabs
function initializeTabs() {
    const urlParams = new URLSearchParams(window.location.search);
    const action = urlParams.get('action');
    
    if (action === 'view') {
        openTab('view-event-tab');
    } else if (action === 'edit') {
        openTab('edit-event-tab');
    } else if (urlParams.has('action') && urlParams.has('id')) {
        // Do nothing - let the specific tab show
    } else {
        openTab('events-tab');
    }
}

// Tab navigation
function openTab(tabId) {
    console.log('Opening tab:', tabId);
    
    // Hide all tab contents
    $('.tab-content').addClass('hidden');
    
    // Show the selected tab content
    $('#' + tabId).removeClass('hidden');
    
    // Remove URL parameters if switching to main tab
    if (tabId === 'events-tab') {
        const url = new URL(window.location);
        url.searchParams.delete('action');
        url.searchParams.delete('id');
        window.history.replaceState({}, '', url);
    }
}

// Toggle target field based on audience type
function toggleTargetField(audienceType) {
    const targetField = $('#target-field');
    if (audienceType === 'class' || audienceType === 'teacher') {
        targetField.removeClass('hidden');
    } else {
        targetField.addClass('hidden');
    }
}

// Initialize image preview
function initializeImagePreview() {
    $('#event-image-input').on('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                $('#preview-image').attr('src', e.target.result);
                $('#image-preview').removeClass('hidden');
            }
            reader.readAsDataURL(file);
        }
    });
}

// Animate cards
function animateCards() {
    const statCards = $('.stat-card');
    statCards.each((index, card) => {
        $(card).css('animation-delay', `${index * 0.1}s`);
        $(card).addClass('animate-fade-in-up');
    });
}

// Form validation
$(document).on('submit', 'form', function(e) {
    const form = $(this);
    const requiredFields = form.find('[required]');
    let valid = true;
    
    requiredFields.each(function() {
        if (!$(this).val().trim()) {
            valid = false;
            $(this).addClass('border-red-500');
            $(this).removeClass('border-gray-300');
        } else {
            $(this).removeClass('border-red-500');
            $(this).addClass('border-gray-300');
        }
    });
    
    if (!valid) {
        e.preventDefault();
        showMessage('❌ Please fill in all required fields', 'error');
    }
});

// Show message function
function showMessage(message, type = 'success') {
    // Remove existing messages
    $('#success-message, #error-message').addClass('hidden');
    
    if (type === 'success') {
        $('#success-message').html(`
            <div class="flex items-center">
                <i class="fas fa-check-circle mr-2"></i>
                <span>${message}</span>
            </div>
        `).removeClass('hidden');
    } else {
        $('#error-message').html(`
            <div class="flex items-center">
                <i class="fas fa-exclamation-circle mr-2"></i>
                <span>${message}</span>
            </div>
        `).removeClass('hidden');
    }
    
    // Auto-hide after 5 seconds
    setTimeout(() => {
        $('#success-message, #error-message').addClass('hidden');
    }, 5000);
}

// Confirm delete
$(document).on('click', 'a[href*="action=delete"]', function(e) {
    if (!confirm('Are you sure you want to delete this event? This action cannot be undone.')) {
        e.preventDefault();
    }
});

// Keyboard shortcuts
$(document).on('keydown', function(e) {
    // Ctrl + N for new event
    if (e.ctrlKey && e.key === 'n') {
        e.preventDefault();
        openTab('add-event-tab');
    }
    
    // Ctrl + L for event list
    if (e.ctrlKey && e.key === 'l') {
        e.preventDefault();
        openTab('events-tab');
    }
});
</script>
</body>
</html>

<?php
include 'include/footer.php';
mysqli_close($conn);
?>