<?php
// get_sections.php
session_start();
include '../config/conn.php';

// Debug: Log request
error_log("GET SECTIONS REQUEST: " . json_encode($_REQUEST));

if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

// Accept both GET and POST for flexibility
$class_id = $_POST['class_id'] ?? $_GET['class_id'] ?? 0;
$class_id = intval($class_id);

error_log("Class ID: " . $class_id);

$sections = [];

if ($class_id > 0) {
    // Check if the class exists and is active
    $class_check = "SELECT id, class_name FROM classes WHERE id = ? AND status = 'active'";
    $stmt = mysqli_prepare($conn, $class_check);
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $class_id);
        mysqli_stmt_execute($stmt);
        $class_result = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($class_result) > 0) {
            $class_data = mysqli_fetch_assoc($class_result);
            error_log("Class found: " . $class_data['class_name']);
            
            // Get sections for this class
            $query = "SELECT id, section_name FROM sections WHERE class_id = ? AND status = 'active' ORDER BY section_name";
            $stmt = mysqli_prepare($conn, $query);
            
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'i', $class_id);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                
                $section_count = mysqli_num_rows($result);
                error_log("Found sections: " . $section_count);
                
                while ($row = mysqli_fetch_assoc($result)) {
                    $sections[] = [
                        'id' => $row['id'],
                        'section_name' => $row['section_name']
                    ];
                    error_log("Section: " . $row['section_name']);
                }
                
                mysqli_stmt_close($stmt);
                
                if ($section_count === 0) {
                    error_log("No active sections found for class ID: " . $class_id);
                }
            } else {
                error_log("Failed to prepare sections query: " . mysqli_error($conn));
            }
        } else {
            error_log("Class not found or inactive: " . $class_id);
        }
    } else {
        error_log("Failed to prepare class check query: " . mysqli_error($conn));
    }
} else {
    error_log("Invalid class ID: " . $class_id);
}

// Always return JSON with consistent structure
header('Content-Type: application/json');

// Return format compatible with both AJAX calls
if (isset($_GET['simple']) && $_GET['simple'] == '1') {
    // Simple format for legacy compatibility
    echo json_encode($sections);
} else {
    // Enhanced format with success status
    echo json_encode([
        'success' => true,
        'sections' => $sections,
        'count' => count($sections),
        'class_id' => $class_id
    ]);
}

// Close connection if needed
if (isset($conn)) {
    mysqli_close($conn);
}

error_log("Returning sections response: " . json_encode(['count' => count($sections)]));
?>