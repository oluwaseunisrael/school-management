<?php
// create_term.php
session_start();
include '../config/conn.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if (isset($_POST['add_term'])) {
    $term_name = mysqli_real_escape_string($conn, $_POST['term_name']);
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $academic_year = mysqli_real_escape_string($conn, $_POST['academic_year']);
    
    // Validate dates
    if ($start_date >= $end_date) {
        $_SESSION['form_message'] = [
            'error' => 'End date must be after start date',
            'form_data' => $_POST
        ];
        header('Location: terms.php');
        exit();
    }
    
    // Check for overlapping terms in same academic year
    $check_query = "SELECT * FROM terms WHERE academic_year = ? 
                    AND ((start_date <= ? AND end_date >= ?) 
                    OR (start_date <= ? AND end_date >= ?))";
    $stmt = mysqli_prepare($conn, $check_query);
    mysqli_stmt_bind_param($stmt, 'sssss', $academic_year, $end_date, $start_date, $start_date, $end_date);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($result) > 0) {
        $_SESSION['form_message'] = [
            'error' => 'Term dates overlap with existing term in the same academic year',
            'form_data' => $_POST
        ];
        header('Location: terms.php');
        exit();
    }
    
    // Calculate term_order based on term name
    $term_order = 1; // Default
    
    if (strpos(strtolower($term_name), 'first') !== false) {
        $term_order = 1;
    } elseif (strpos(strtolower($term_name), 'second') !== false) {
        $term_order = 2;
    } elseif (strpos(strtolower($term_name), 'third') !== false) {
        $term_order = 3;
    } elseif (strpos(strtolower($term_name), 'summer') !== false) {
        $term_order = 4;
    } else {
        // If term name doesn't match patterns, find the next available order
        $order_query = "SELECT MAX(term_order) as max_order FROM terms WHERE academic_year = ?";
        $stmt = mysqli_prepare($conn, $order_query);
        mysqli_stmt_bind_param($stmt, 's', $academic_year);
        mysqli_stmt_execute($stmt);
        $order_result = mysqli_stmt_get_result($stmt);
        $order_data = mysqli_fetch_assoc($order_result);
        $term_order = $order_data['max_order'] ? $order_data['max_order'] + 1 : 1;
    }
    
    // Check if term order already exists for this academic year
    $check_order_query = "SELECT id FROM terms WHERE academic_year = ? AND term_order = ?";
    $stmt = mysqli_prepare($conn, $check_order_query);
    mysqli_stmt_bind_param($stmt, 'si', $academic_year, $term_order);
    mysqli_stmt_execute($stmt);
    $check_result = mysqli_stmt_get_result($stmt);
    
    // If order exists, increment existing orders
    if (mysqli_num_rows($check_result) > 0) {
        $update_order_query = "UPDATE terms SET term_order = term_order + 1 
                              WHERE academic_year = ? AND term_order >= ?";
        $stmt = mysqli_prepare($conn, $update_order_query);
        mysqli_stmt_bind_param($stmt, 'si', $academic_year, $term_order);
        mysqli_stmt_execute($stmt);
    }
    
    // Insert the new term
    $insert_query = "INSERT INTO terms (term_name, start_date, end_date, academic_year, term_order, status) 
                     VALUES (?, ?, ?, ?, ?, 'inactive')";
    $stmt = mysqli_prepare($conn, $insert_query);
    mysqli_stmt_bind_param($stmt, 'ssssi', $term_name, $start_date, $end_date, $academic_year, $term_order);
    
    if (mysqli_stmt_execute($stmt)) {
        $new_term_id = mysqli_insert_id($conn);
        
        // If this is the first term for this academic year, activate it
        $count_query = "SELECT COUNT(*) as term_count FROM terms WHERE academic_year = ?";
        $stmt = mysqli_prepare($conn, $count_query);
        mysqli_stmt_bind_param($stmt, 's', $academic_year);
        mysqli_stmt_execute($stmt);
        $count_result = mysqli_stmt_get_result($stmt);
        $count_data = mysqli_fetch_assoc($count_result);
        
        if ($count_data['term_count'] == 1) {
            $activate_query = "UPDATE terms SET status = 'active' WHERE id = ?";
            $stmt = mysqli_prepare($conn, $activate_query);
            mysqli_stmt_bind_param($stmt, 'i', $new_term_id);
            mysqli_stmt_execute($stmt);
        }
        
        $_SESSION['form_message'] = [
            'success' => 'Term added successfully!',
            'form_data' => []
        ];
    } else {
        $_SESSION['form_message'] = [
            'error' => 'Error adding term: ' . mysqli_error($conn),
            'form_data' => $_POST
        ];
    }
    
    header('Location: terms.php');
    exit();
}
?>