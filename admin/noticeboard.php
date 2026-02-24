<?php
ob_start();
include 'include/header.php';
include '../config/conn.php';

// PHPMailer autoload
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require '../vendor/autoload.php';

// ✅ Ensure only admin can access
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// Debug function
function writeDebug($message) {
    error_log("[NoticeBoard] " . $message);
}

// Function to send email using PHPMailer
function sendParentEmail($parent_email, $parent_name, $subject, $message) {
    writeDebug("Attempting to send email to: $parent_email");
    
    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'omstechnexus@gmail.com';
        $mail->Password   = 'xlcf cdha base itrb'; // Use the app password you provided
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; // Use SMTPS for port 465
        $mail->Port       = 465;
        
        // Enable debug output
        $mail->SMTPDebug = 0; // Set to 2 for debugging, 0 for production
        
        // Recipients
        $mail->setFrom('omstechnexus@gmail.com', 'School Management System');
        $mail->addAddress($parent_email, $parent_name);
        $mail->addReplyTo('omstechnexus@gmail.com', 'School Admin');
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $message;
        $mail->AltBody = strip_tags($message);
        
        $mail->send();
        writeDebug("Email sent successfully to: $parent_email");
        return true;
        
    } catch (Exception $e) {
        writeDebug("Email could not be sent. Error: {$mail->ErrorInfo}");
        return false;
    }
}

// Function to send SMS (optional - using Africa's Talking or similar)
function sendParentSMS($phone_number, $message) {
    // This is a placeholder for SMS integration
    // You can integrate with Africa's Talking, Twilio, etc.
    
    if (empty($phone_number)) {
        writeDebug("No phone number provided for SMS");
        return false;
    }
    
    writeDebug("SMS would be sent to: $phone_number");
    writeDebug("SMS Message: " . substr($message, 0, 50) . "...");
    
    // Example with Africa's Talking (commented out)
    /*
    $username = 'sandbox';
    $apiKey = 'your-api-key';
    $at = new AfricasTalking\SDK\AfricasTalking($username, $apiKey);
    $sms = $at->sms();
    $result = $sms->send([
        'to' => $phone_number,
        'message' => $message,
        'from' => 'SCHOOL'
    ]);
    */
    
    return true; // Return true for now
}

// Initialize variables
$success = '';
$error = '';
$notice_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$action = isset($_GET['action']) ? $_GET['action'] : '';

// Handle Add Notice
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_notice'])) {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $content = mysqli_real_escape_string($conn, $_POST['content']);
    $priority = mysqli_real_escape_string($conn, $_POST['priority']);
    $expiry_date = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : null;
    $send_email = isset($_POST['send_email']) ? 1 : 0;
    $send_sms = isset($_POST['send_sms']) ? 1 : 0;
    
    writeDebug("Adding new notice: $title");
    writeDebug("Send Email: " . ($send_email ? 'Yes' : 'No'));
    writeDebug("Send SMS: " . ($send_sms ? 'Yes' : 'No'));
    
    // Insert notice into database
    $query = "INSERT INTO notices (title, content, audience_type, priority, expiry_date, created_by) 
              VALUES ('$title', '$content', 'parent', '$priority', " . 
              ($expiry_date ? "'$expiry_date'" : "NULL") . ", {$_SESSION['user_id']})";
    
    if (mysqli_query($conn, $query)) {
        $notice_id = mysqli_insert_id($conn);
        writeDebug("Notice inserted with ID: $notice_id");
        
        // Get all parents from the database
        $parents_query = "SELECT id, fullname, email, contact FROM parents WHERE 1";
        $parents_result = mysqli_query($conn, $parents_query);
        
        if (!$parents_result) {
            writeDebug("Error fetching parents: " . mysqli_error($conn));
            $error = "Error fetching parents: " . mysqli_error($conn);
        } else {
            $parent_count = mysqli_num_rows($parents_result);
            writeDebug("Found $parent_count parents in database");
            
            // Prepare email content
            $email_subject = "School Notice: $title";
            $email_body = "
            <!DOCTYPE html>
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                    .header { background-color: #4CAF50; color: white; padding: 10px 20px; text-align: center; }
                    .content { padding: 20px; background-color: #f9f9f9; }
                    .footer { text-align: center; padding: 10px; font-size: 12px; color: #666; }
                    .priority { display: inline-block; padding: 3px 10px; border-radius: 3px; font-weight: bold; }
                    .priority-normal { background-color: #e3f2fd; color: #1976d2; }
                    .priority-high { background-color: #fff3e0; color: #f57c00; }
                    .priority-urgent { background-color: #ffebee; color: #c62828; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h2>School Notice</h2>
                    </div>
                    <div class='content'>
                        <h3>" . htmlspecialchars($title) . "</h3>
                        <p><strong>Priority:</strong> 
                            <span class='priority priority-" . $priority . "'>" . ucfirst($priority) . "</span>
                        </p>
                        <div style='margin: 20px 0; padding: 15px; background: white; border-left: 4px solid #4CAF50;'>
                            " . nl2br(htmlspecialchars($content)) . "
                        </div>
                        <p><em>This is an official communication from the school.</em></p>
                    </div>
                    <div class='footer'>
                        <p>© " . date('Y') . " School Management System. All rights reserved.</p>
                    </div>
                </div>
            </body>
            </html>
            ";
            
            $sms_message = "SCHOOL NOTICE: $title - " . substr($content, 0, 100) . "... Check your email for details.";
            
            $email_sent = 0;
            $email_failed = 0;
            $sms_sent = 0;
            $sms_failed = 0;
            
            // Loop through each parent
            while ($parent = mysqli_fetch_assoc($parents_result)) {
                writeDebug("Processing parent: {$parent['fullname']} - Email: {$parent['email']}");
                
                // Insert notification in database
                $notif_query = "INSERT INTO notifications 
                    (user_id, user_type, title, message, related_id, type, is_read, created_at) 
                    VALUES ({$parent['id']}, 'parent', '$title', '$content', $notice_id, 'notice', 0, NOW())";
                
                if (!mysqli_query($conn, $notif_query)) {
                    writeDebug("Failed to insert notification for parent {$parent['id']}: " . mysqli_error($conn));
                }
                
                // Send email if enabled
                if ($send_email && !empty($parent['email'])) {
                    if (sendParentEmail($parent['email'], $parent['fullname'], $email_subject, $email_body)) {
                        $email_sent++;
                    } else {
                        $email_failed++;
                        writeDebug("Failed to send email to: {$parent['email']}");
                    }
                }
                
                // Send SMS if enabled
                if ($send_sms && !empty($parent['contact'])) {
                    if (sendParentSMS($parent['contact'], $sms_message)) {
                        $sms_sent++;
                    } else {
                        $sms_failed++;
                    }
                }
            }
            
            // Build success message
            $success = "Notice published successfully!";
            if ($send_email) {
                $success .= " Email: $email_sent sent, $email_failed failed.";
            }
            if ($send_sms) {
                $success .= " SMS: $sms_sent sent, $sms_failed failed.";
            }
            
            writeDebug($success);
        }
    } else {
        $error = "Error adding notice: " . mysqli_error($conn);
        writeDebug($error);
    }
}

// Handle Edit Notice
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_notice'])) {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $content = mysqli_real_escape_string($conn, $_POST['content']);
    $priority = mysqli_real_escape_string($conn, $_POST['priority']);
    $expiry_date = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : null;
    $notice_id = intval($_POST['notice_id']);

    $query = "UPDATE notices SET 
              title = '$title', 
              content = '$content', 
              priority = '$priority', 
              expiry_date = " . ($expiry_date ? "'$expiry_date'" : "NULL") . "
              WHERE id = $notice_id";

    if (mysqli_query($conn, $query)) {
        $success = "Notice updated successfully!";
        writeDebug("Notice updated: $notice_id");
    } else {
        $error = "Error updating notice: " . mysqli_error($conn);
        writeDebug($error);
    }
}

// Handle Delete
if ($action === 'delete' && $notice_id > 0) {
    $query = "DELETE FROM notices WHERE id = $notice_id";
    if (mysqli_query($conn, $query)) {
        $success = "Notice deleted successfully!";
        writeDebug("Notice deleted: $notice_id");
    } else {
        $error = "Error deleting notice: " . mysqli_error($conn);
        writeDebug($error);
    }
}

// Fetch notices
$notices_result = mysqli_query($conn, "SELECT n.*, u.full_name as created_by_name 
                                       FROM notices n 
                                       LEFT JOIN users u ON n.created_by = u.id 
                                       ORDER BY n.created_at DESC");

$edit_notice = null;
if ($action === 'edit' && $notice_id > 0) {
    $edit_query = "SELECT * FROM notices WHERE id = $notice_id";
    $edit_result = mysqli_query($conn, $edit_query);
    if (mysqli_num_rows($edit_result) > 0) {
        $edit_notice = mysqli_fetch_assoc($edit_result);
    }
}

// Get parent count for display
$parent_count_query = "SELECT COUNT(*) as total FROM parents";
$parent_count_result = mysqli_query($conn, $parent_count_query);
$parent_count = mysqli_fetch_assoc($parent_count_result)['total'];

ob_end_flush();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parent Notice Board Management</title>
    
    
    <style>
        .dashboard-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            transition: all 0.3s ease;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }
        
        .dashboard-card:hover {
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }
        
        .input-field {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            transition: all 0.2s ease;
        }
        
        .input-field:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        
        .btn-icon {
            padding: 0.5rem;
            border-radius: 8px;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        
        .btn-icon-edit {
            background: rgba(59, 130, 246, 0.1);
            color: #3b82f6;
        }
        
        .btn-icon-edit:hover {
            background: #3b82f6;
            color: white;
        }
        
        .btn-icon-delete {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
        }
        
        .btn-icon-delete:hover {
            background: #ef4444;
            color: white;
        }
        
        .btn-icon-view {
            background: rgba(16, 185, 129, 0.1);
            color: #10b981;
        }
        
        .btn-icon-view:hover {
            background: #10b981;
            color: white;
        }
        
        .priority-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.875rem;
            font-weight: 500;
        }
        
        .priority-normal {
            background: #dbeafe;
            color: #1e40af;
        }
        
        .priority-high {
            background: #fef3c7;
            color: #92400e;
        }
        
        .priority-urgent {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
        }
        
        .empty-state-icon {
            width: 64px;
            height: 64px;
            background: #f8fafc;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            color: #9ca3af;
            font-size: 1.5rem;
        }
        
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.5);
            align-items: center;
            justify-content: center;
            z-index: 50;
            animation: fadeIn 0.3s ease;
            display: none;
        }
        
        .modal-overlay.visible {
            display: flex;
        }
        
        .modal-content {
            background: white;
            border-radius: 12px;
            max-width: 90%;
            width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            animation: slideUp 0.3s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideUp {
            from { transform: translateY(20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        .table-container {
            overflow-x: auto;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
        }
        
        .table {
            min-width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }
        
        .table th {
            background: #f9fafb;
            padding: 0.875rem 1.5rem;
            text-align: left;
            font-weight: 600;
            color: #374151;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .table td {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .table tbody tr:hover {
            background: #f8fafc;
        }
        
        .table tbody tr:last-child td {
            border-bottom: none;
        }
        
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 12px;
            padding: 1.5rem;
        }
        
        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
        }
        
        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .toggle-slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 24px;
        }
        
        .toggle-slider:before {
            position: absolute;
            content: "";
            height: 20px;
            width: 20px;
            left: 2px;
            bottom: 2px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        
        input:checked + .toggle-slider {
            background-color: #2196F3;
        }
        
        input:checked + .toggle-slider:before {
            transform: translateX(26px);
        }
        
        .notification-option {
            background: #f8fafc;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 1rem;
            transition: all 0.2s ease;
        }
        
        .notification-option:hover {
            background: #f1f5f9;
        }
    </style>
</head>
<body class="bg-gray-50">
<main class="main">
    <div class="container mx-auto px-4 py-6">
        <!-- Header Section -->
        <div class="mb-8">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div>
                    <h1 class="text-2xl md:text-3xl font-bold text-gray-800">Parent Notice Board</h1>
                    <p class="text-gray-600 mt-1">Send notices to all parents via email and SMS</p>
                </div>
                <div class="flex items-center gap-4">
                    <div class="stats-card">
                        <div class="text-sm opacity-90">Total Parents</div>
                        <div class="text-2xl font-bold"><?php echo $parent_count; ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Messages Container -->
        <?php if (!empty($success)): ?>
            <div class="mb-6 p-4 bg-green-50 border border-green-200 rounded-lg">
                <div class="flex items-center gap-3">
                    <div class="flex-shrink-0 w-8 h-8 bg-green-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-check text-green-600"></i>
                    </div>
                    <div>
                        <p class="text-green-800 font-medium"><?php echo $success; ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg">
                <div class="flex items-center gap-3">
                    <div class="flex-shrink-0 w-8 h-8 bg-red-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-exclamation-triangle text-red-600"></i>
                    </div>
                    <div>
                        <p class="text-red-800 font-medium"><?php echo $error; ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Add Notice Button -->
        <div class="mb-6 flex justify-end">
            <button onclick="toggleNoticeForm()" 
                    class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2.5 rounded-lg font-medium flex items-center gap-2 transition-colors">
                <i class="fas fa-plus"></i> Send New Notice to Parents
            </button>
        </div>

        <!-- Notice Form -->
        <div id="noticeForm" class="dashboard-card mb-8 <?php echo !$edit_notice ? 'hidden' : ''; ?>">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-xl font-semibold text-gray-800 flex items-center gap-2">
                    <i class="fas fa-<?php echo $edit_notice ? 'edit' : 'paper-plane'; ?> text-blue-500"></i>
                    <?php echo $edit_notice ? 'Edit Notice' : 'Send Notice to Parents'; ?>
                </h2>
                <span class="text-sm text-gray-500 bg-gray-100 px-2 py-1 rounded">
                    <i class="fas fa-users mr-1"></i> Will be sent to <?php echo $parent_count; ?> parents
                </span>
            </div>
            
            <form method="POST" action="" onsubmit="return validateForm()">
                <?php if ($edit_notice): ?>
                    <input type="hidden" name="notice_id" value="<?php echo $edit_notice['id']; ?>">
                <?php endif; ?>
                
                <div class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Title <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="title" 
                                   value="<?php echo $edit_notice ? htmlspecialchars($edit_notice['title']) : ''; ?>" 
                                   class="input-field" required
                                   placeholder="Enter notice title">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Priority
                            </label>
                            <select name="priority" class="input-field">
                                <option value="normal" <?php echo ($edit_notice && $edit_notice['priority'] == 'normal') ? 'selected' : ''; ?>>
                                    Normal
                                </option>
                                <option value="high" <?php echo ($edit_notice && $edit_notice['priority'] == 'high') ? 'selected' : ''; ?>>
                                    High
                                </option>
                                <option value="urgent" <?php echo ($edit_notice && $edit_notice['priority'] == 'urgent') ? 'selected' : ''; ?>>
                                    Urgent
                                </option>
                            </select>
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Content <span class="text-red-500">*</span>
                        </label>
                        <textarea name="content" rows="6" 
                                  class="input-field" required
                                  placeholder="Enter notice content..."><?php echo $edit_notice ? htmlspecialchars($edit_notice['content']) : ''; ?></textarea>
                    </div>
                    
                    <!-- Notification Options -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="notification-option">
                            <label class="flex items-center justify-between cursor-pointer">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-envelope text-blue-600"></i>
                                    </div>
                                    <div>
                                        <p class="font-medium text-gray-800">Email Notification</p>
                                      
                                    </div>
                                </div>
                                <label class="toggle-switch">
                                    <input type="checkbox" name="send_email" value="1" checked>
                                    <span class="toggle-slider"></span>
                                </label>
                            </label>
                        </div>
                        
                        <div class="notification-option">
                            <label class="flex items-center justify-between cursor-pointer">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-phone-alt text-green-600"></i>
                                    </div>
                                    <div>
                                        <p class="font-medium text-gray-800">SMS Notification</p>
                                        
                                    </div>
                                </div>
                                <label class="toggle-switch">
                                    <input type="checkbox" name="send_sms" value="1">
                                    <span class="toggle-slider"></span>
                                </label>
                            </label>
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Expiry Date (Optional)
                        </label>
                        <input type="date" name="expiry_date" 
                               value="<?php echo $edit_notice ? $edit_notice['expiry_date'] : ''; ?>" 
                               class="input-field">
                        <p class="text-xs text-gray-500 mt-1">
                            <i class="fas fa-info-circle"></i> Leave empty for notices that never expire
                        </p>
                    </div>
                    
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                        <div class="flex items-start gap-3">
                            <i class="fas fa-info-circle text-blue-500 mt-1"></i>
                            <div>
                                <p class="text-sm font-medium text-blue-800">Notice Distribution</p>
                               
                            </div>
                        </div>
                    </div>
                    
                    <div class="flex justify-end gap-3 pt-4">
                        <button type="button" onclick="cancelEdit()" 
                                class="bg-gray-100 hover:bg-gray-200 text-gray-800 px-4 py-2 rounded-lg font-medium transition-colors">
                            <i class="fas fa-times mr-2"></i> Cancel
                        </button>
                        <button type="submit" name="<?php echo $edit_notice ? 'edit_notice' : 'add_notice'; ?>" 
                                class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium flex items-center gap-2 transition-colors">
                            <i class="fas fa-<?php echo $edit_notice ? 'save' : 'paper-plane'; ?>"></i>
                            <?php echo $edit_notice ? 'Update Notice' : 'Send to All Parents'; ?>
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Notices List -->
        <div class="dashboard-card">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-xl font-semibold text-gray-800 flex items-center gap-2">
                    <i class="fas fa-list text-gray-500"></i>
                    Previous Notices
                </h2>
                <span class="text-sm text-gray-500 bg-gray-100 px-2 py-1 rounded">
                    <?php echo mysqli_num_rows($notices_result); ?> notices
                </span>
            </div>
            
            <?php if (mysqli_num_rows($notices_result) > 0): ?>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Priority</th>
                                <th>Created</th>
                                <th>Expires</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($notice = mysqli_fetch_assoc($notices_result)): 
                                // Priority badge class
                                $priority_class = '';
                                switch ($notice['priority']) {
                                    case 'high':
                                        $priority_class = 'priority-high';
                                        break;
                                    case 'urgent':
                                        $priority_class = 'priority-urgent';
                                        break;
                                    default:
                                        $priority_class = 'priority-normal';
                                }
                            ?>
                                <tr>
                                    <td class="font-medium text-gray-900">
                                        <?php echo htmlspecialchars($notice['title']); ?>
                                    </td>
                                    <td>
                                        <span class="priority-badge <?php echo $priority_class; ?>">
                                            <?php echo ucfirst($notice['priority']); ?>
                                        </span>
                                    </td>
                                    <td class="text-gray-600">
                                        <?php echo date('M j, Y', strtotime($notice['created_at'])); ?>
                                    </td>
                                    <td class="text-gray-600">
                                        <?php echo $notice['expiry_date'] ? date('M j, Y', strtotime($notice['expiry_date'])) : 'Never'; ?>
                                    </td>
                                    <td>
                                        <div class="flex gap-2">
                                            <a href="?action=edit&id=<?php echo $notice['id']; ?>" 
                                               class="btn-icon btn-icon-edit"
                                               title="Edit Notice">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="?action=delete&id=<?php echo $notice['id']; ?>" 
                                               class="btn-icon btn-icon-delete"
                                               title="Delete Notice"
                                               onclick="return confirm('Are you sure you want to delete this notice?');">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                            <button onclick="viewNotice(<?php echo $notice['id']; ?>)" 
                                                    class="btn-icon btn-icon-view"
                                                    title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <i class="fas fa-bullhorn"></i>
                    </div>
                    <h4 class="text-lg font-medium text-gray-600 mb-2">No Notices Found</h4>
                    <p class="text-gray-500 mb-6">Start by sending your first notice to parents using the button above.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<!-- Notice View Modal -->
<div id="noticeModal" class="modal-overlay">
    <div class="modal-content">
        <div class="border-b border-gray-200 px-6 py-4">
            <div class="flex justify-between items-center">
                <h3 id="modalTitle" class="text-xl font-semibold text-gray-800"></h3>
                <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
        
        <div class="p-6">
            <div class="flex items-center gap-3 mb-4">
                <span id="modalPriority" class="priority-badge"></span>
            </div>
            
            <div id="modalContent" class="prose max-w-none mb-6 p-4 bg-gray-50 rounded-lg"></div>
            
            <div class="grid grid-cols-2 gap-4 text-sm text-gray-600">
                <div class="flex items-center gap-2">
                    <i class="fas fa-user text-gray-400"></i>
                    <span>Posted by: <span id="modalAuthor" class="font-medium"></span></span>
                </div>
                <div class="flex items-center gap-2">
                    <i class="fas fa-calendar text-gray-400"></i>
                    <span>Date: <span id="modalDate" class="font-medium"></span></span>
                </div>
                <div class="flex items-center gap-2">
                    <i class="fas fa-clock text-gray-400"></i>
                    <span>Expires: <span id="modalExpiry" class="font-medium"></span></span>
                </div>
            </div>
        </div>
        
        <div class="border-t border-gray-200 px-6 py-4 flex justify-end">
            <button onclick="closeModal()" 
                    class="bg-gray-100 hover:bg-gray-200 text-gray-800 px-4 py-2 rounded-lg font-medium">
                Close
            </button>
        </div>
    </div>
</div>

<!-- get_notice.php - Create this file separately -->
<script>
// Toggle notice form visibility
function toggleNoticeForm() {
    const form = document.getElementById('noticeForm');
    form.classList.toggle('hidden');
    
    if (!form.classList.contains('hidden')) {
        form.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

// Cancel edit and hide form
function cancelEdit() {
    window.location.href = 'noticeboard.php';
}

// Validate form before submission
function validateForm() {
    const title = document.querySelector('input[name="title"]').value.trim();
    const content = document.querySelector('textarea[name="content"]').value.trim();
    
    if (!title || !content) {
        alert('Please fill in all required fields');
        return false;
    }
    
    return confirm('This notice will be sent to all parents. Continue?');
}

// View notice in modal
function viewNotice(noticeId) {
    fetch('get_notice.php?id=' + noticeId)
        .then(response => response.json())
        .then(notice => {
            document.getElementById('modalTitle').textContent = notice.title;
            
            // Set priority badge
            const prioritySpan = document.getElementById('modalPriority');
            prioritySpan.textContent = notice.priority;
            prioritySpan.className = 'priority-badge ';
            switch(notice.priority.toLowerCase()) {
                case 'high':
                    prioritySpan.className += 'priority-high';
                    break;
                case 'urgent':
                    prioritySpan.className += 'priority-urgent';
                    break;
                default:
                    prioritySpan.className += 'priority-normal';
            }
            
            document.getElementById('modalContent').innerHTML = notice.content.replace(/\n/g, '<br>');
            document.getElementById('modalAuthor').textContent = notice.author;
            document.getElementById('modalDate').textContent = notice.created_at;
            document.getElementById('modalExpiry').textContent = notice.expiry_date || 'Never';
            
            document.getElementById('noticeModal').classList.add('visible');
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error loading notice details');
        });
}

// Close modal
function closeModal() {
    document.getElementById('noticeModal').classList.remove('visible');
}

// Animation on page load
document.addEventListener('DOMContentLoaded', function() {
    const cards = document.querySelectorAll('.dashboard-card');
    cards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 100);
    });
});
</script>

<?php
include 'include/footer.php';
?>