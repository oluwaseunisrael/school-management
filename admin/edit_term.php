<?php
// edit_term.php
session_start();
include '../config/conn.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if (isset($_POST['edit_term'])) {
    $term_id = $_POST['term_id'];
    $term_name = mysqli_real_escape_string($conn, $_POST['term_name']);
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $academic_year = mysqli_real_escape_string($conn, $_POST['academic_year']);
    
    // Get old term data
    $old_query = "SELECT * FROM terms WHERE id = ?";
    $stmt = mysqli_prepare($conn, $old_query);
    mysqli_stmt_bind_param($stmt, 'i', $term_id);
    mysqli_stmt_execute($stmt);
    $old_result = mysqli_stmt_get_result($stmt);
    $old_data = mysqli_fetch_assoc($old_result);
    
    // Calculate new term_order based on term name
    $term_order = 1;
    if (strpos(strtolower($term_name), 'first') !== false) {
        $term_order = 1;
    } elseif (strpos(strtolower($term_name), 'second') !== false) {
        $term_order = 2;
    } elseif (strpos(strtolower($term_name), 'third') !== false) {
        $term_order = 3;
    } elseif (strpos(strtolower($term_name), 'summer') !== false) {
        $term_order = 4;
    } else {
        $order_query = "SELECT MAX(term_order) as max_order FROM terms WHERE academic_year = ? AND id != ?";
        $stmt = mysqli_prepare($conn, $order_query);
        mysqli_stmt_bind_param($stmt, 'si', $academic_year, $term_id);
        mysqli_stmt_execute($stmt);
        $order_result = mysqli_stmt_get_result($stmt);
        $order_data = mysqli_fetch_assoc($order_result);
        $term_order = $order_data['max_order'] ? $order_data['max_order'] + 1 : 1;
    }
    
    // Check if order exists for this academic year (excluding current term)
    $check_order_query = "SELECT id FROM terms WHERE academic_year = ? AND term_order = ? AND id != ?";
    $stmt = mysqli_prepare($conn, $check_order_query);
    mysqli_stmt_bind_param($stmt, 'sii', $academic_year, $term_order, $term_id);
    mysqli_stmt_execute($stmt);
    $check_result = mysqli_stmt_get_result($stmt);
    
    // If order exists, handle reordering
    if (mysqli_num_rows($check_result) > 0) {
        // Temporarily set to NULL to avoid constraint issues
        $temp_query = "UPDATE terms SET term_order = NULL WHERE id = ?";
        $stmt = mysqli_prepare($conn, $temp_query);
        mysqli_stmt_bind_param($stmt, 'i', $term_id);
        mysqli_stmt_execute($stmt);
        
        // Shift other terms
        if ($old_data['academic_year'] == $academic_year && $old_data['term_order'] < $term_order) {
            // Moving down in order
            $update_query = "UPDATE terms SET term_order = term_order - 1 
                            WHERE academic_year = ? AND term_order > ? AND term_order <= ? AND id != ?";
            $stmt = mysqli_prepare($conn, $update_query);
            mysqli_stmt_bind_param($stmt, 'siii', $academic_year, $old_data['term_order'], $term_order, $term_id);
        } else {
            // Moving up in order or different year
            $update_query = "UPDATE terms SET term_order = term_order + 1 
                            WHERE academic_year = ? AND term_order >= ? AND id != ?";
            $stmt = mysqli_prepare($conn, $update_query);
            mysqli_stmt_bind_param($stmt, 'sii', $academic_year, $term_order, $term_id);
        }
        mysqli_stmt_execute($stmt);
    }
    
    // Update the term
    $update_query = "UPDATE terms SET 
                     term_name = ?, 
                     start_date = ?, 
                     end_date = ?, 
                     academic_year = ?, 
                     term_order = ? 
                     WHERE id = ?";
    $stmt = mysqli_prepare($conn, $update_query);
    mysqli_stmt_bind_param($stmt, 'ssssii', $term_name, $start_date, $end_date, $academic_year, $term_order, $term_id);
    
    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['form_message'] = [
            'success' => 'Term updated successfully!',
            'form_data' => []
        ];
    } else {
        $_SESSION['form_message'] = [
            'error' => 'Error updating term: ' . mysqli_error($conn),
            'form_data' => $_POST
        ];
    }
    
    header('Location: terms.php');
    exit();
}
?>