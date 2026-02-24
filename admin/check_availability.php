<?php
include '../config/conn.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $field = $_POST['field'] ?? '';
    $value = $_POST['value'] ?? '';
    
    $response = ['available' => true];
    
    if ($field && $value) {
        $value = mysqli_real_escape_string($conn, trim($value));
        
        if ($field == 'email') {
            $sql = "SELECT student_id FROM students WHERE email = '$value'";
        } elseif ($field == 'username') {
            $sql = "SELECT student_id FROM students WHERE username = '$value'";
        } else {
            echo json_encode($response);
            exit();
        }
        
        $result = mysqli_query($conn, $sql);
        if ($result && mysqli_num_rows($result) > 0) {
            $response['available'] = false;
        }
    }
    
    echo json_encode($response);
} else {
    echo json_encode(['available' => true]);
}
?>