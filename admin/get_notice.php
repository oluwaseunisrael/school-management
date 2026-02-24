<?php
include '../config/conn.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$notice_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($notice_id > 0) {
    $query = "SELECT n.*, u.full_name as author_name 
              FROM notices n 
              LEFT JOIN users u ON n.created_by = u.id 
              WHERE n.id = $notice_id";
    
    $result = mysqli_query($conn, $query);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $notice = mysqli_fetch_assoc($result);
        
        $response = [
            'id' => $notice['id'],
            'title' => $notice['title'],
            'content' => $notice['content'],
            'priority' => ucfirst($notice['priority']),
            'author' => $notice['author_name'] ?? 'System',
            'created_at' => date('M j, Y', strtotime($notice['created_at'])),
            'expiry_date' => $notice['expiry_date'] ? date('M j, Y', strtotime($notice['expiry_date'])) : null
        ];
        
        header('Content-Type: application/json');
        echo json_encode($response);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Notice not found']);
    }
} else {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid notice ID']);
}
?>