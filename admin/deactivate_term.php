<?php
session_start();
include '../config/conn.php';
date_default_timezone_set('Africa/Lagos');

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if (isset($_POST['deactivate_term'])) {
    $term_id = mysqli_real_escape_string($conn, $_POST['term_id']);
    
    // Check if term exists
    $check_query = "SELECT status FROM terms WHERE id = '$term_id'";
    $check_result = mysqli_query($conn, $check_query);
    
    if (mysqli_num_rows($check_result) == 0) {
        $_SESSION['form_message'] = [
            'error' => 'Term not found.',
            'form_data' => []
        ];
        header('Location: terms.php');
        exit();
    }
    
    // Deactivate the term
    $update_query = "UPDATE terms SET status = 'inactive' WHERE id = '$term_id'";
    
    if (mysqli_query($conn, $update_query)) {
        $_SESSION['form_message'] = [
            'success' => 'Term deactivated successfully! You can now delete it if needed.',
            'form_data' => []
        ];
    } else {
        $_SESSION['form_message'] = [
            'error' => 'Error deactivating term: ' . mysqli_error($conn),
            'form_data' => []
        ];
    }
    
    header('Location: terms.php');
    exit();
} else {
    header('Location: terms.php');
    exit();
}
?>