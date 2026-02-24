<?php
require_once 'config/conn.php';

$token = $_GET['token'] ?? '';

if (empty($token)) {
    die('Invalid confirmation link.');
}

// Verify token and confirm subscription
$sql = "SELECT id, email FROM newsletter_subscribers WHERE confirmation_token = ? AND confirmed = 0";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "s", $token);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$subscriber = mysqli_fetch_assoc($result);

if ($subscriber) {
    // Update to confirmed
    $update_sql = "UPDATE newsletter_subscribers SET 
                   confirmed = 1, 
                   confirmed_at = NOW(),
                   confirmation_token = NULL 
                   WHERE id = ?";
    $update_stmt = mysqli_prepare($conn, $update_sql);
    mysqli_stmt_bind_param($update_stmt, "i", $subscriber['id']);
    
    if (mysqli_stmt_execute($update_stmt)) {
        $message = "Thank you! Your email has been confirmed successfully.";
    } else {
        $message = "An error occurred. Please try again.";
    }
} else {
    $message = "Invalid or expired confirmation link.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Confirmation - Adinoheight College</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .confirmation-container {
            max-width: 500px;
            width: 90%;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            text-align: center;
        }
        
        .header {
            background: linear-gradient(135deg, #1d4ed8 0%, #3b82f6 100%);
            color: white;
            padding: 40px 30px;
        }
        
        .header i {
            font-size: 60px;
            margin-bottom: 20px;
        }
        
        .header h1 {
            font-size: 28px;
            font-weight: 700;
        }
        
        .content {
            padding: 40px 30px;
        }
        
        .message {
            font-size: 18px;
            color: #475569;
            margin-bottom: 30px;
            line-height: 1.6;
        }
        
        .success-icon {
            color: #10b981;
            font-size: 48px;
            margin-bottom: 20px;
        }
        
        .error-icon {
            color: #ef4444;
            font-size: 48px;
            margin-bottom: 20px;
        }
        
        .actions {
            margin-top: 30px;
        }
        
        .home-link {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: #2563eb;
            color: white;
            padding: 12px 30px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .home-link:hover {
            background: #1d4ed8;
            transform: translateY(-2px);
        }
        
        .footer {
            padding: 20px;
            background: #f8fafc;
            color: #64748b;
            font-size: 14px;
        }
        
        @media (max-width: 480px) {
            .header {
                padding: 30px 20px;
            }
            
            .content {
                padding: 30px 20px;
            }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="confirmation-container">
        <div class="header">
            <i class="fas fa-envelope-open-text"></i>
            <h1>Email Confirmation</h1>
        </div>
        
        <div class="content">
            <?php if (isset($subscriber) && $message != "An error occurred. Please try again."): ?>
                <div class="success-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
            <?php else: ?>
                <div class="error-icon">
                    <i class="fas fa-exclamation-circle"></i>
                </div>
            <?php endif; ?>
            
            <div class="message">
                <?php echo $message; ?>
            </div>
            
            <div class="actions">
                <a href="index.php" class="home-link">
                    <i class="fas fa-home"></i>
                    Back to Homepage
                </a>
            </div>
        </div>
        
        <div class="footer">
            <p>&copy; <?php echo date('Y'); ?> Adinoheight College. All rights reserved.</p>
        </div>
    </div>
</body>
</html>