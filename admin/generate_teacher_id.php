<?php
include '../config/conn.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

header('Content-Type: application/json');

// Function to generate random teacher ID
function generateRandomTeacherId($conn) {
    $current_year = date('Y'); // Get current year
    
    // Keep trying until we find a unique ID
    $max_attempts = 10;
    $attempt = 0;
    
    while ($attempt < $max_attempts) {
        // Generate random 4-digit number (0000-9999)
        $random_number = str_pad(mt_rand(0, 9999), 4, '0', STR_PAD_LEFT);
        
        // Format: TCH + Year + Random 4-digit number
        $teacher_id = 'TCH' . $current_year . $random_number;
        
        // Check if ID already exists in database
        $check_query = "SELECT id FROM users WHERE teacher_id = '$teacher_id'";
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) === 0) {
            return $teacher_id;
        }
        
        $attempt++;
    }
    
    // If we can't find a unique ID after max attempts, add timestamp
    $timestamp = time() % 10000; // Last 4 digits of timestamp
    return 'TCH' . $current_year . str_pad($timestamp, 4, '0', STR_PAD_LEFT);
}

try {
    $new_id = generateRandomTeacherId($conn);
    echo json_encode(['success' => true, 'teacher_id' => $new_id]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

mysqli_close($conn);
?>