<?php
session_start();
include '../config/conn.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$action = $_POST['action'] ?? '';
$student_ids = json_decode($_POST['student_ids'] ?? '[]', true);

if (empty($action) || empty($student_ids)) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit();
}

$ids = implode(',', array_map('intval', $student_ids));

try {
    if ($action === 'delete') {
        // Delete student
        $delete_query = "DELETE FROM students WHERE id IN ($ids)";
        mysqli_query($conn, $delete_query);
        $message = "Successfully deleted " . mysqli_affected_rows($conn) . " student(s)";
    } else {
        // Update status
        $valid_status = ['active', 'inactive', 'graduated', 'transferred'];
        if (in_array($action, $valid_status)) {
            $update_query = "UPDATE students SET status = '$action' WHERE id IN ($ids)";
            mysqli_query($conn, $update_query);
            $message = "Successfully updated status for " . mysqli_affected_rows($conn) . " student(s)";
        } else {
            throw new Exception('Invalid status');
        }
    }
    
    echo json_encode(['success' => true, 'message' => $message]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>