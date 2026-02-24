<?php
// delete_term.php - Simplified version without checking related records
session_start();
include '../config/conn.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_term'])) {
    $term_id = intval($_POST['term_id']);
    
    // Check if term exists and get its data
    $check_query = "SELECT term_name, status FROM terms WHERE id = ?";
    $stmt = mysqli_prepare($conn, $check_query);
    mysqli_stmt_bind_param($stmt, 'i', $term_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $term_data = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    if (!$term_data) {
        $_SESSION['form_message'] = [
            'error' => "Term not found!"
        ];
    } elseif ($term_data['status'] == 'active') {
        $_SESSION['form_message'] = [
            'error' => "Cannot delete an active term. Please deactivate it first."
        ];
    } else {
        // Directly delete the term without checking for related records
        $delete_query = "DELETE FROM terms WHERE id = ?";
        $stmt = mysqli_prepare($conn, $delete_query);
        mysqli_stmt_bind_param($stmt, 'i', $term_id);
        
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['form_message'] = [
                'success' => "Term '{$term_data['term_name']}' deleted successfully!"
            ];
        } else {
            $_SESSION['form_message'] = [
                'error' => "Error deleting term: " . mysqli_error($conn)
            ];
        }
        mysqli_stmt_close($stmt);
    }
}

header('Location: terms.php');
exit();
?>