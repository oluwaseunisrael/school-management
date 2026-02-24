<?php
require_once '../config/conn.php';

header('Content-Type: application/json');

$response = [
    'success' => false,
    'sections' => [],
    'message' => ''
];

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['class_id'])) {
    $class_id = mysqli_real_escape_string($conn, $_POST['class_id']);
    
    // Removed status check from query
    $sql = "SELECT id, section_name FROM sections WHERE class_id = '$class_id' ORDER BY section_name";
    $result = mysqli_query($conn, $sql);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $response['success'] = true;
        while ($row = mysqli_fetch_assoc($result)) {
            $response['sections'][] = $row;
        }
    } else {
        $response['message'] = 'No sections found';
    }
} else {
    $response['message'] = 'Invalid request';
}

echo json_encode($response);
?>