<?php
session_start();
include '../config/conn.php';

header('Content-Type: application/json');

// Get parameters
$class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
$section_id = isset($_GET['section_id']) ? intval($_GET['section_id']) : 0;
$teacher_id = isset($_GET['teacher_id']) ? intval($_GET['teacher_id']) : 0;
$term_id = isset($_GET['term_id']) ? intval($_GET['term_id']) : 0;

error_log("get_teacher_subjects.php called with: class=$class_id, section=$section_id, teacher=$teacher_id, term=$term_id");

$response = ['success' => false, 'message' => '', 'data' => [], 'academic_year' => '', 'term_name' => ''];

try {
    // Validate input
    if ($class_id <= 0 || $section_id <= 0 || $teacher_id <= 0) {
        throw new Exception("Please select class, section, and teacher");
    }

    if ($term_id <= 0) {
        throw new Exception("Please select a term");
    }

    // Get term details including term sequence and academic year
    $term_query = "SELECT t.*, 
                  CASE 
                      WHEN LOWER(t.term_name) LIKE '%first%' OR LOWER(t.term_name) LIKE '%1%' OR LOWER(t.term_name) LIKE '%one%' THEN 1
                      WHEN LOWER(t.term_name) LIKE '%second%' OR LOWER(t.term_name) LIKE '%2%' OR LOWER(t.term_name) LIKE '%two%' THEN 2
                      WHEN LOWER(t.term_name) LIKE '%third%' OR LOWER(t.term_name) LIKE '%3%' OR LOWER(t.term_name) LIKE '%three%' THEN 3
                      ELSE 0
                  END as term_sequence
                  FROM terms t 
                  WHERE t.id = ?";
    
    $term_stmt = mysqli_prepare($conn, $term_query);
    mysqli_stmt_bind_param($term_stmt, 'i', $term_id);
    mysqli_stmt_execute($term_stmt);
    $term_result = mysqli_stmt_get_result($term_stmt);
    
    if ($term_row = mysqli_fetch_assoc($term_result)) {
        $academic_year = $term_row['academic_year'];
        $term_name = $term_row['term_name'];
        $term_sequence = $term_row['term_sequence'];
    } else {
        throw new Exception("Invalid term selected");
    }
    mysqli_stmt_close($term_stmt);
    
    $response['academic_year'] = $academic_year;
    $response['term_name'] = $term_name;
    $response['term_sequence'] = $term_sequence;

    // Check if class_schedules table has term_id column
    $check_columns_query = "SHOW COLUMNS FROM class_schedules LIKE 'term_id'";
    $check_columns_result = mysqli_query($conn, $check_columns_query);
    $has_term_id_column = mysqli_num_rows($check_columns_result) > 0;
    
    $subjects = [];
    
    if ($has_term_id_column) {
        // If class_schedules has term_id column, filter by specific term
        $query = "SELECT DISTINCT s.id, s.subject_name, s.subject_code
                  FROM class_schedules cs
                  JOIN subjects s ON cs.subject_id = s.id
                  WHERE cs.teacher_id = ? 
                  AND cs.class_id = ? 
                  AND cs.section_id = ?
                  AND cs.academic_year = ?
                  AND cs.term_id = ?
                  AND s.status = 'active'
                  ORDER BY s.subject_name";
        
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, 'iiisi', $teacher_id, $class_id, $section_id, $academic_year, $term_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        while ($row = mysqli_fetch_assoc($result)) {
            $subjects[] = $row;
        }
        mysqli_stmt_close($stmt);
        
        // If no subjects found for this specific term, check if there are subjects for the academic year
        if (empty($subjects)) {
            $query2 = "SELECT DISTINCT s.id, s.subject_name, s.subject_code
                      FROM class_schedules cs
                      JOIN subjects s ON cs.subject_id = s.id
                      WHERE cs.teacher_id = ? 
                      AND cs.class_id = ? 
                      AND cs.section_id = ?
                      AND cs.academic_year = ?
                      AND s.status = 'active'
                      ORDER BY s.subject_name";
            
            $stmt2 = mysqli_prepare($conn, $query2);
            mysqli_stmt_bind_param($stmt2, 'iiis', $teacher_id, $class_id, $section_id, $academic_year);
            mysqli_stmt_execute($stmt2);
            $result2 = mysqli_stmt_get_result($stmt2);
            
            while ($row = mysqli_fetch_assoc($result2)) {
                $subjects[] = $row;
            }
            mysqli_stmt_close($stmt2);
            
            if (!empty($subjects)) {
                $response['message'] = "Note: Showing subjects for entire academic year {$academic_year} (not term-specific)";
            }
        }
    } else {
        // If class_schedules doesn't have term_id column, filter by academic year only
        $query = "SELECT DISTINCT s.id, s.subject_name, s.subject_code
                  FROM class_schedules cs
                  JOIN subjects s ON cs.subject_id = s.id
                  WHERE cs.teacher_id = ? 
                  AND cs.class_id = ? 
                  AND cs.section_id = ?
                  AND cs.academic_year = ?
                  AND s.status = 'active'
                  ORDER BY s.subject_name";
        
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, 'iiis', $teacher_id, $class_id, $section_id, $academic_year);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        while ($row = mysqli_fetch_assoc($result)) {
            $subjects[] = $row;
        }
        mysqli_stmt_close($stmt);
        
        if (!empty($subjects)) {
            // Filter subjects by term if we have a term_sequence
            $filtered_subjects = [];
            
            // Check if there's a subject_terms table
            $check_subject_terms_query = "SHOW TABLES LIKE 'subject_terms'";
            $check_subject_terms_result = mysqli_query($conn, $check_subject_terms_query);
            $has_subject_terms_table = mysqli_num_rows($check_subject_terms_result) > 0;
            
            if ($has_subject_terms_table && $term_sequence > 0) {
                // Filter subjects by term using subject_terms table
                foreach ($subjects as $subject) {
                    $check_term_query = "SELECT * FROM subject_terms 
                                        WHERE subject_id = ? 
                                        AND term_id = ? 
                                        AND (class_id IS NULL OR class_id = ?)
                                        AND (teacher_id IS NULL OR teacher_id = ?)";
                    $check_stmt = mysqli_prepare($conn, $check_term_query);
                    mysqli_stmt_bind_param($check_stmt, 'iiii', $subject['id'], $term_id, $class_id, $teacher_id);
                    mysqli_stmt_execute($check_stmt);
                    $check_result = mysqli_stmt_get_result($check_stmt);
                    
                    if (mysqli_num_rows($check_result) > 0) {
                        $filtered_subjects[] = $subject;
                    }
                    mysqli_stmt_close($check_stmt);
                }
                
                if (!empty($filtered_subjects)) {
                    $subjects = $filtered_subjects;
                    $response['message'] = "Showing subjects scheduled for term {$term_sequence} ({$term_name})";
                } else {
                    // If no subjects found for this term, show all subjects for the academic year
                    $response['message'] = "Note: Showing all subjects for academic year {$academic_year} (not filtered by term)";
                }
            } else {
                $response['message'] = "Showing subjects for academic year {$academic_year}";
            }
        }
    }
    
    // If no subjects found at all
    if (empty($subjects)) {
        // Check if there are any subjects assigned to this teacher in this class-section in other academic years
        $check_other_years_query = "SELECT DISTINCT cs.academic_year 
                                   FROM class_schedules cs
                                   JOIN subjects s ON cs.subject_id = s.id
                                   WHERE cs.teacher_id = ? 
                                   AND cs.class_id = ? 
                                   AND cs.section_id = ?
                                   AND s.status = 'active'
                                   GROUP BY cs.academic_year
                                   ORDER BY cs.academic_year DESC";
        
        $check_stmt = mysqli_prepare($conn, $check_other_years_query);
        mysqli_stmt_bind_param($check_stmt, 'iii', $teacher_id, $class_id, $section_id);
        mysqli_stmt_execute($check_stmt);
        $year_result = mysqli_stmt_get_result($check_stmt);
        
        $other_years = [];
        while ($year_row = mysqli_fetch_assoc($year_result)) {
            $other_years[] = $year_row['academic_year'];
        }
        mysqli_stmt_close($check_stmt);
        
        if (!empty($other_years)) {
            $years_list = implode(', ', $other_years);
            throw new Exception("No subjects scheduled for {$term_name} ({$academic_year}). Subjects are available in academic years: {$years_list}");
        } else {
            throw new Exception("No subjects are scheduled for this teacher in this class-section");
        }
    } else {
        $subject_count = count($subjects);
        if (empty($response['message'])) {
            $response['message'] = "Found {$subject_count} subject(s) scheduled for {$term_name} ({$academic_year})";
        }
    }
    
    $response['success'] = true;
    $response['data'] = $subjects;
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    error_log("Error in get_teacher_subjects.php: " . $e->getMessage());
}

echo json_encode($response);
exit();
?>