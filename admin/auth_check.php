<?php
// Enable output buffering
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}



error_reporting(E_ALL);

// Debug logging - remove after fixing
error_log("AUTH.PHP - User ID: " . (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'none'));
error_log("AUTH.PHP - User Role: " . (isset($_SESSION['user_role']) ? $_SESSION['user_role'] : 'none'));

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit(); // CRITICAL: Stop execution after redirect
}

// Restrict to admin only
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php?access=denied");
    exit(); // CRITICAL: Stop execution after redirect
}

// Check session expiry (1 hour)
$inactive = 3600;
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $inactive)) {
    session_unset();
    session_destroy();
    header("Location: ../login.php?timeout=1");
    exit();
}
$_SESSION['last_activity'] = time();

// ✅ Fetch admin details from database
include '../config/conn.php';
$user_id = $_SESSION['user_id'];

// Fetch name, role, and image (admin column)
$query = "SELECT full_name, role, image FROM users WHERE id = ? AND role = 'admin' LIMIT 1";
$stmt = $conn->prepare($query);

if (!$stmt) {
    error_log("Database error: " . $conn->error);
    // Don't redirect here to avoid loops, just continue
    $user_name = "Admin";
    $user_role = "admin";
    $user_image = 'default.png';
} else {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $admin = $result->fetch_assoc();
        $user_name  = $admin['full_name'];
        $user_role  = $admin['role'];
        $user_image = !empty($admin['image']) ? $admin['image'] : 'default.png';
        
        // Update session with correct data for consistency
        $_SESSION['user_name'] = $user_name;
    } else {
        // Admin not found in database, force logout
        session_unset();
        session_destroy();
        header("Location: ../login.php?error=invalid_account");
        exit();
    }
    $stmt->close();
}

ob_end_flush();
?>