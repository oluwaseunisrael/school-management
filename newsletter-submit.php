<?php
session_start();
require_once 'config/conn.php'; // Adjust path as needed

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Initialize variables
$message = '';
$message_type = '';

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['subscribe_email'])) {
    $email = trim($_POST['subscribe_email']);
    
    // Validate email
    if (empty($email)) {
        $message = 'Please enter your email address.';
        $message_type = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address.';
        $message_type = 'error';
    } else {
        // Check if email already exists
        $check_sql = "SELECT id, status FROM newsletter_subscribers WHERE email = ?";
        $check_stmt = mysqli_prepare($conn, $check_sql);
        mysqli_stmt_bind_param($check_stmt, "s", $email);
        mysqli_stmt_execute($check_stmt);
        $check_result = mysqli_stmt_get_result($check_stmt);
        $existing_subscriber = mysqli_fetch_assoc($check_result);
        
        if ($existing_subscriber) {
            if ($existing_subscriber['status'] == 'unsubscribed') {
                // Reactivate unsubscribed user
                $update_sql = "UPDATE newsletter_subscribers SET 
                               status = 'active', 
                               subscribed_at = NOW(),
                               ip_address = ?,
                               user_agent = ?
                               WHERE id = ?";
                $update_stmt = mysqli_prepare($conn, $update_sql);
                $ip = $_SERVER['REMOTE_ADDR'];
                $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
                mysqli_stmt_bind_param($update_stmt, "ssi", $ip, $user_agent, $existing_subscriber['id']);
                
                if (mysqli_stmt_execute($update_stmt)) {
                    $message = 'Welcome back! Your subscription has been reactivated.';
                    $message_type = 'success';
                } else {
                    $message = 'An error occurred. Please try again.';
                    $message_type = 'error';
                }
            } else {
                $message = 'This email is already subscribed to our newsletter.';
                $message_type = 'warning';
            }
        } else {
            // Insert new subscriber
            $insert_sql = "INSERT INTO newsletter_subscribers 
                          (email, ip_address, user_agent, confirmation_token, subscribed_at) 
                          VALUES (?, ?, ?, ?, NOW())";
            $insert_stmt = mysqli_prepare($conn, $insert_sql);
            
            // Generate confirmation token
            $confirmation_token = bin2hex(random_bytes(32));
            $ip = $_SERVER['REMOTE_ADDR'];
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
            
            mysqli_stmt_bind_param($insert_stmt, "ssss", $email, $ip, $user_agent, $confirmation_token);
            
            if (mysqli_stmt_execute($insert_stmt)) {
                // Send welcome email (optional)
                send_welcome_email($email, $confirmation_token);
                
                $message = 'Thank you for subscribing! Please check your email to confirm your subscription.';
                $message_type = 'success';
            } else {
                $message = 'An error occurred. Please try again.';
                $message_type = 'error';
            }
        }
    }
    
    // Store message in session for display
    $_SESSION['newsletter_message'] = $message;
    $_SESSION['newsletter_message_type'] = $message_type;
    $_SESSION['submitted_email'] = $email;
    
    // Redirect back to the page
    header('Location: ' . $_SERVER['HTTP_REFERER']);
    exit();
}

// Function to send welcome email
function send_welcome_email($email, $token) {
    $to = $email;
    $subject = 'Confirm Your Newsletter Subscription - Adinoheight College';
    $confirm_url = "https://" . $_SERVER['HTTP_HOST'] . "/confirm-subscription.php?token=" . $token;
    
    $message = '
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #1d4ed8; color: white; padding: 20px; text-align: center; }
            .content { padding: 30px; background: #f8fafc; }
            .button { display: inline-block; padding: 12px 30px; background: #2563eb; 
                     color: white; text-decoration: none; border-radius: 5px; margin: 20px 0; }
            .footer { text-align: center; padding: 20px; color: #64748b; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>Welcome to Adinoheight College Newsletter</h1>
            </div>
            <div class="content">
                <p>Hello,</p>
                <p>Thank you for subscribing to our newsletter! You\'ll receive updates about:</p>
                <ul>
                    <li>Latest news and events</li>
                    <li>School announcements</li>
                    <li>Academic achievements</li>
                    <li>Important dates</li>
                    <li>Educational resources</li>
                </ul>
                <p>To complete your subscription and start receiving our updates, please confirm your email address by clicking the button below:</p>
                <p style="text-align: center;">
                    <a href="' . $confirm_url . '" class="button">Confirm Subscription</a>
                </p>
                <p>If the button doesn\'t work, copy and paste this link into your browser:</p>
                <p style="word-break: break-all; color: #2563eb;">' . $confirm_url . '</p>
                <p>If you didn\'t request this subscription, you can safely ignore this email.</p>
            </div>
            <div class="footer">
                <p>&copy; ' . date('Y') . ' Adinoheight College. All rights reserved.</p>
                <p>Ogun, Nigeria | info@adinoheightschool.com</p>
            </div>
        </div>
    </body>
    </html>
    ';
    
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: Adinoheight College <newsletter@adinoheightschool.com>" . "\r\n";
    $headers .= "Reply-To: info@adinoheightschool.com" . "\r\n";
    
    return mail($to, $subject, $message, $headers);
}

// If accessed directly, redirect to home
header('Location: index.php');
exit();
?>