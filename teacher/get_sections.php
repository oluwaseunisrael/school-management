<?php
// get_sections.php
include '../config/conn.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['class_id'])) {
        $class_id = mysqli_real_escape_string($conn, $_POST['class_id']);
        
        // Query to fetch active sections for the selected class
        $query = "SELECT id, section_name FROM sections 
                  WHERE class_id = '$class_id' AND status = 'active' 
                  ORDER BY section_name";
        
        $result = mysqli_query($conn, $query);
        
        if ($result && mysqli_num_rows($result) > 0) {
            $sections = [];
            while ($row = mysqli_fetch_assoc($result)) {
                $sections[] = [
                    'id' => $row['id'],
                    'section_name' => $row['section_name']
                ];
            }
            echo json_encode([
                'success' => true,
                'sections' => $sections
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'No sections found for this class'
            ]);
        }
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Class ID is required'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
}
?>