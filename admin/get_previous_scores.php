<?php
session_start();
include '../config/conn.php';

header('Content-Type: application/json');

// Get parameters
$class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
$section_id = isset($_GET['section_id']) ? intval($_GET['section_id']) : 0;
$current_term_id = isset($_GET['term_id']) ? intval($_GET['term_id']) : 0;

$response = ['success' => false, 'message' => '', 'data' => []];

try {
    // Validate input
    if ($class_id <= 0 || $section_id <= 0) {
        throw new Exception("Please select both class and section");
    }

    // Get the academic year and term name for the current term
    $current_academic_year = '';
    $current_term_name = '';
    
    if ($current_term_id > 0) {
        $term_query = "SELECT academic_year, term_name FROM terms WHERE id = ?";
        $term_stmt = mysqli_prepare($conn, $term_query);
        mysqli_stmt_bind_param($term_stmt, 'i', $current_term_id);
        mysqli_stmt_execute($term_stmt);
        $term_result = mysqli_stmt_get_result($term_stmt);
        
        if ($term_row = mysqli_fetch_assoc($term_result)) {
            $current_academic_year = $term_row['academic_year'];
            $current_term_name = strtolower(trim($term_row['term_name']));
        }
        mysqli_stmt_close($term_stmt);
    }

    // Get subjects based on class schedule for the same academic year
    $subjects = [];
    
    if (!empty($current_academic_year)) {
        // Query 1: Get subjects from class schedules for this academic year
        $query1 = "SELECT DISTINCT s.id, s.subject_name 
                  FROM class_schedules cs
                  JOIN subjects s ON cs.subject_id = s.id
                  WHERE cs.class_id = ? 
                  AND cs.section_id = ?
                  AND cs.academic_year = ?
                  AND s.status = 'active'
                  ORDER BY s.subject_name";
        
        $stmt1 = mysqli_prepare($conn, $query1);
        mysqli_stmt_bind_param($stmt1, 'iis', $class_id, $section_id, $current_academic_year);
        mysqli_stmt_execute($stmt1);
        $result1 = mysqli_stmt_get_result($stmt1);
        
        while ($row = mysqli_fetch_assoc($result1)) {
            $subjects[$row['id']] = $row;
        }
        mysqli_stmt_close($stmt1);
        
        // If no subjects found for this academic year, check if there are any subjects
        // assigned to this class-section without academic year filter
        if (empty($subjects)) {
            $query2 = "SELECT DISTINCT s.id, s.subject_name 
                      FROM class_schedules cs
                      JOIN subjects s ON cs.subject_id = s.id
                      WHERE cs.class_id = ? 
                      AND cs.section_id = ?
                      AND s.status = 'active'
                      ORDER BY s.subject_name";
            
            $stmt2 = mysqli_prepare($conn, $query2);
            mysqli_stmt_bind_param($stmt2, 'ii', $class_id, $section_id);
            mysqli_stmt_execute($stmt2);
            $result2 = mysqli_stmt_get_result($stmt2);
            
            while ($row = mysqli_fetch_assoc($result2)) {
                $subjects[$row['id']] = $row;
            }
            mysqli_stmt_close($stmt2);
        }
    } else {
        // If no term selected or no academic year, get all subjects for this class-section
        $query3 = "SELECT DISTINCT s.id, s.subject_name 
                  FROM class_schedules cs
                  JOIN subjects s ON cs.subject_id = s.id
                  WHERE cs.class_id = ? 
                  AND cs.section_id = ?
                  AND s.status = 'active'
                  ORDER BY s.subject_name";
        
        $stmt3 = mysqli_prepare($conn, $query3);
        mysqli_stmt_bind_param($stmt3, 'ii', $class_id, $section_id);
        mysqli_stmt_execute($stmt3);
        $result3 = mysqli_stmt_get_result($stmt3);
        
        while ($row = mysqli_fetch_assoc($result3)) {
            $subjects[$row['id']] = $row;
        }
        mysqli_stmt_close($stmt3);
    }
    
    // Convert associative array to indexed array
    $subjects = array_values($subjects);
    
    // If still no subjects found, get all active subjects as fallback
    if (empty($subjects)) {
        $fallback_query = "SELECT id, subject_name FROM subjects WHERE status = 'active' ORDER BY subject_name";
        $fallback_result = mysqli_query($conn, $fallback_query);
        
        while ($row = mysqli_fetch_assoc($fallback_result)) {
            $subjects[] = $row;
        }
        
        $response['message'] = 'No subjects assigned to this class-section. Showing all active subjects.';
    } else {
        $subject_count = count($subjects);
        $response['message'] = "Found {$subject_count} subject(s) for this class-section";
    }
    
    $response['success'] = true;
    $response['data'] = $subjects;
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    error_log("Error in get_timetable_subjects.php: " . $e->getMessage());
}

echo json_encode($response);
exit();
?>