<?php
// activate_term.php
session_start();
include '../config/conn.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['set_active'])) {
    $term_id = intval($_POST['term_id']);
    
    // Get term details
    $term_query = "SELECT start_date, end_date, status, term_name FROM terms WHERE id = ?";
    $stmt = mysqli_prepare($conn, $term_query);
    mysqli_stmt_bind_param($stmt, 'i', $term_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $term_data = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    if (!$term_data) {
        $error = "Term not found!";
    } else {
        $today = date('Y-m-d');
        $term_end = $term_data['end_date'];
        
        // Check if term has ended
        if ($today > $term_end) {
            $error = "Cannot activate a term that has already ended.";
        } elseif ($term_data['status'] == 'active') {
            $error = "This term is already active.";
        } else {
            // Deactivate all terms first
            $deactivate_all = "UPDATE terms SET status = 'inactive'";
            mysqli_query($conn, $deactivate_all);
            
            // Activate the selected term
            $activate_query = "UPDATE terms SET status = 'active' WHERE id = ?";
            $stmt = mysqli_prepare($conn, $activate_query);
            mysqli_stmt_bind_param($stmt, 'i', $term_id);
            
            if (mysqli_stmt_execute($stmt)) {
                $success = "Term '{$term_data['term_name']}' activated successfully!";
            } else {
                $error = "Error activating term: " . mysqli_error($conn);
            }
            mysqli_stmt_close($stmt);
        }
    }
    
    // Store messages in session
    $_SESSION['form_message'] = [
        'success' => $success,
        'error' => $error
    ];
    
    header('Location: terms.php');
    exit();
} else {
    header('Location: terms.php');
    exit();
}

mysqli_close($conn);
?>