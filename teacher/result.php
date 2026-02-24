<?php
ob_start();
include 'include/header.php';
include '../config/conn.php';

$teacher_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Initialize variables
$class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
$section_id = isset($_GET['section_id']) ? intval($_GET['section_id']) : 0;
$term_id = isset($_GET['term_id']) ? intval($_GET['term_id']) : 0;
$student_id = isset($_GET['student_id']) ? intval($_GET['student_id']) : 0;
$academic_year = isset($_GET['academic_year']) ? $_GET['academic_year'] : '';

// Define affective traits
$affective_traits = [
    'Punctuality' => 'Arrives on time for classes and activities',
    'Regularity' => 'Consistently attends classes without unnecessary absence',
    'Attentiveness' => 'Pays attention during lessons and instructions',
    'Politeness' => 'Shows respect and good manners to teachers and peers',
    'Honesty' => 'Demonstrates truthfulness and integrity',
    'Neatness' => 'Maintains clean and tidy appearance',
    'Perseverance' => 'Shows determination and persistence in tasks',
    'Self-Control' => 'Manages emotions and behavior appropriately',
    'Cooperation' => 'Works well with others in group activities',
    'Leadership' => 'Takes initiative and guides others positively',
    'Responsibility' => 'Takes ownership of tasks and commitments',
    'Initiative' => 'Proactively starts tasks without being prompted',
    'Respect for Property' => 'Treats school and others\' belongings with care',
    'Obedience' => 'Follows school rules and instructions',
    'Courtesy' => 'Uses polite language and shows consideration',
    'Empathy' => 'Shows understanding and concern for others'
];

// Define psychomotor skills
$psychomotor_skills = [
    'Handwriting' => 'Legibility and neatness of written work',
    'Verbal Expression' => 'Clarity and confidence in speech',
    'Practical Skills' => 'Ability to perform hands-on tasks',
    'Artistic Ability' => 'Creativity and skill in artistic activities',
    'Physical Coordination' => 'Control and coordination in physical activities',
    'Manual Dexterity' => 'Skill in using hands for precise tasks',
    'Sports Performance' => 'Participation and skill in sports activities',
    'Laboratory Skills' => 'Competence in conducting experiments'
];

// Function to get academic year for a term
function getAcademicYear($term_id, $conn) {
    if (!$term_id) return '';
    
    $query = "SELECT academic_year FROM terms WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 'i', $term_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $term = mysqli_fetch_assoc($result);
        return $term['academic_year'];
    }
    return '';
}

// Function to get terms by academic year
function getTermsByAcademicYear($academic_year, $conn) {
    $terms = [];
    if (!$academic_year) return $terms;
    
    $query = "SELECT * FROM terms WHERE academic_year = ? ORDER BY term_order";
    $stmt = mysqli_prepare($conn, $query);
    if (!$stmt) return $terms;
    
    mysqli_stmt_bind_param($stmt, 's', $academic_year);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $terms[] = $row;
        }
    }
    
    return $terms;
}

// Function to get current term order
function getTermOrder($term_id, $conn) {
    if (!$term_id) return 0;
    
    $query = "SELECT term_order FROM terms WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    if (!$stmt) return 0;
    
    mysqli_stmt_bind_param($stmt, 'i', $term_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $term = mysqli_fetch_assoc($result);
        return $term['term_order'];
    }
    return 0;
}

// Function to get student subjects based on term
function getStudentSubjects($student_id, $class_id, $section_id, $term_id, $academic_year, $conn) {
    $subjects = [];
    if (!$term_id || !$class_id || !$section_id) return $subjects;
    
    // Get term details
    $term_query = "SELECT term_order, academic_year FROM terms WHERE id = ?";
    $term_stmt = mysqli_prepare($conn, $term_query);
    if (!$term_stmt) return $subjects;
    
    mysqli_stmt_bind_param($term_stmt, 'i', $term_id);
    mysqli_stmt_execute($term_stmt);
    $term_result = mysqli_stmt_get_result($term_stmt);
    
    if (!$term_result || mysqli_num_rows($term_result) == 0) {
        return $subjects;
    }
    
    $term_data = mysqli_fetch_assoc($term_result);
    $term_academic_year = $term_data['academic_year'];
    
    // Get subjects from class_schedules for this specific term
    $timetable_query = "SELECT DISTINCT s.id, s.subject_name, s.subject_code 
                       FROM subjects s 
                       INNER JOIN class_schedules cs ON s.id = cs.subject_id 
                       WHERE cs.class_id = ? 
                       AND cs.section_id = ? 
                       AND cs.term_id = ? 
                       AND s.status = 'active' 
                       ORDER BY s.subject_name";
    
    $stmt = mysqli_prepare($conn, $timetable_query);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'iii', $class_id, $section_id, $term_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($result && mysqli_num_rows($result) > 0) {
            while ($row = mysqli_fetch_assoc($result)) {
                $subjects[] = $row;
            }
        }
        mysqli_stmt_close($stmt);
    }
    
    return $subjects;
}

// Function to get previous term total (for display only)
function getPreviousTermTotal($student_id, $subject_id, $class_id, $section_id, $current_term_id, $conn) {
    if (!$subject_id) return 0;
    
    // Get current term details
    $term_query = "SELECT term_order, academic_year FROM terms WHERE id = ?";
    $term_stmt = mysqli_prepare($conn, $term_query);
    if (!$term_stmt) return 0;
    
    mysqli_stmt_bind_param($term_stmt, 'i', $current_term_id);
    mysqli_stmt_execute($term_stmt);
    $term_result = mysqli_stmt_get_result($term_stmt);
    
    if ($term_result && mysqli_num_rows($term_result) > 0) {
        $current_term = mysqli_fetch_assoc($term_result);
        $current_order = $current_term['term_order'];
        $academic_year = $current_term['academic_year'];
        
        // For Second Term, get First Term total
        if ($current_order == 2) {
            $prev_query = "SELECT id FROM terms WHERE academic_year = ? AND term_order = 1 LIMIT 1";
            $prev_stmt = mysqli_prepare($conn, $prev_query);
            if ($prev_stmt) {
                mysqli_stmt_bind_param($prev_stmt, 's', $academic_year);
                mysqli_stmt_execute($prev_stmt);
                $prev_result = mysqli_stmt_get_result($prev_stmt);
                
                if ($prev_result && mysqli_num_rows($prev_result) > 0) {
                    $prev_term = mysqli_fetch_assoc($prev_result);
                    $prev_term_id = $prev_term['id'];
                    
                    $score_query = "SELECT total_score FROM exam_results 
                                   WHERE student_id = ? 
                                   AND subject_id = ? 
                                   AND class_id = ? 
                                   AND section_id = ? 
                                   AND term_id = ? 
                                   LIMIT 1";
                    $score_stmt = mysqli_prepare($conn, $score_query);
                    if ($score_stmt) {
                        mysqli_stmt_bind_param($score_stmt, 'iiiii', $student_id, $subject_id, $class_id, $section_id, $prev_term_id);
                        mysqli_stmt_execute($score_stmt);
                        $score_result = mysqli_stmt_get_result($score_stmt);
                        
                        if ($score_result && mysqli_num_rows($score_result) > 0) {
                            $score_row = mysqli_fetch_assoc($score_result);
                            return $score_row['total_score'] ?? 0;
                        }
                    }
                }
            }
        }
    }
    return 0;
}

// Function to get First Term total (for Third Term display)
function getFirstTermTotal($student_id, $subject_id, $class_id, $section_id, $academic_year, $conn) {
    if (!$subject_id) return 0;
    
    $first_term_query = "SELECT id FROM terms WHERE academic_year = ? AND term_order = 1 LIMIT 1";
    $first_stmt = mysqli_prepare($conn, $first_term_query);
    if ($first_stmt) {
        mysqli_stmt_bind_param($first_stmt, 's', $academic_year);
        mysqli_stmt_execute($first_stmt);
        $first_result = mysqli_stmt_get_result($first_stmt);
        
        if ($first_result && mysqli_num_rows($first_result) > 0) {
            $first_term = mysqli_fetch_assoc($first_result);
            $first_term_id = $first_term['id'];
            
            $score_query = "SELECT total_score FROM exam_results 
                           WHERE student_id = ? 
                           AND subject_id = ? 
                           AND class_id = ? 
                           AND section_id = ? 
                           AND term_id = ? 
                           LIMIT 1";
            $score_stmt = mysqli_prepare($conn, $score_query);
            if ($score_stmt) {
                mysqli_stmt_bind_param($score_stmt, 'iiiii', $student_id, $subject_id, $class_id, $section_id, $first_term_id);
                mysqli_stmt_execute($score_stmt);
                $score_result = mysqli_stmt_get_result($score_stmt);
                
                if ($score_result && mysqli_num_rows($score_result) > 0) {
                    $score_row = mysqli_fetch_assoc($score_result);
                    return $score_row['total_score'] ?? 0;
                }
            }
        }
    }
    return 0;
}

// Function to get Second Term total (for Third Term display)
function getSecondTermTotal($student_id, $subject_id, $class_id, $section_id, $academic_year, $conn) {
    if (!$subject_id) return 0;
    
    $second_term_query = "SELECT id FROM terms WHERE academic_year = ? AND term_order = 2 LIMIT 1";
    $second_stmt = mysqli_prepare($conn, $second_term_query);
    if ($second_stmt) {
        mysqli_stmt_bind_param($second_stmt, 's', $academic_year);
        mysqli_stmt_execute($second_stmt);
        $second_result = mysqli_stmt_get_result($second_stmt);
        
        if ($second_result && mysqli_num_rows($second_result) > 0) {
            $second_term = mysqli_fetch_assoc($second_result);
            $second_term_id = $second_term['id'];
            
            $score_query = "SELECT total_score FROM exam_results 
                           WHERE student_id = ? 
                           AND subject_id = ? 
                           AND class_id = ? 
                           AND section_id = ? 
                           AND term_id = ? 
                           LIMIT 1";
            $score_stmt = mysqli_prepare($conn, $score_query);
            if ($score_stmt) {
                mysqli_stmt_bind_param($score_stmt, 'iiiii', $student_id, $subject_id, $class_id, $section_id, $second_term_id);
                mysqli_stmt_execute($score_stmt);
                $score_result = mysqli_stmt_get_result($score_stmt);
                
                if ($score_result && mysqli_num_rows($score_result) > 0) {
                    $score_row = mysqli_fetch_assoc($score_result);
                    return $score_row['total_score'] ?? 0;
                }
            }
        }
    }
    return 0;
}

// Function to get student trait comments
function getStudentTraitComments($student_id, $class_id, $section_id, $term_id, $conn) {
    $table_check = "SHOW TABLES LIKE 'student_trait_comments'";
    $table_result = mysqli_query($conn, $table_check);
    
    if ($table_result && mysqli_num_rows($table_result) > 0) {
        $query = "SELECT affective_trait, psychomotor_skill, teacher_comment, headmaster_comment 
                  FROM student_trait_comments 
                  WHERE student_id = ? 
                  AND class_id = ? 
                  AND section_id = ? 
                  AND term_id = ? 
                  LIMIT 1";
        
        $stmt = mysqli_prepare($conn, $query);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'iiii', $student_id, $class_id, $section_id, $term_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            
            if ($result && mysqli_num_rows($result) > 0) {
                $row = mysqli_fetch_assoc($result);
                return [
                    'affective_trait' => !empty($row['affective_trait']) ? json_decode($row['affective_trait'], true) : [],
                    'psychomotor_skill' => !empty($row['psychomotor_skill']) ? json_decode($row['psychomotor_skill'], true) : [],
                    'teacher_comment' => $row['teacher_comment'] ?? '',
                    'headmaster_comment' => $row['headmaster_comment'] ?? ''
                ];
            }
        }
    }
    
    return [
        'affective_trait' => [],
        'psychomotor_skill' => [],
        'teacher_comment' => '',
        'headmaster_comment' => ''
    ];
}

// Function to get subject scores
function getSubjectScores($student_id, $subject_id, $class_id, $section_id, $term_id, $conn) {
    if (!$subject_id) return [];
    
    // Check if remark column exists
    $check_remark_query = "SHOW COLUMNS FROM exam_results LIKE 'remark'";
    $remark_result = mysqli_query($conn, $check_remark_query);
    $has_remark_column = ($remark_result && mysqli_num_rows($remark_result) > 0);
    
    // Check for ca_score1 columns
    $column_check = "SHOW COLUMNS FROM exam_results LIKE 'ca_score1'";
    $column_result = mysqli_query($conn, $column_check);
    
    if ($column_result && mysqli_num_rows($column_result) > 0) {
        if ($has_remark_column) {
            $query = "SELECT ca_score1, ca_score2, ca_score3, ca_score4, exam_score, 
                             total_score, grade, remark 
                      FROM exam_results 
                      WHERE student_id = ? 
                      AND subject_id = ? 
                      AND class_id = ? 
                      AND section_id = ? 
                      AND term_id = ? 
                      LIMIT 1";
        } else {
            $query = "SELECT ca_score1, ca_score2, ca_score3, ca_score4, exam_score, 
                             total_score, grade 
                      FROM exam_results 
                      WHERE student_id = ? 
                      AND subject_id = ? 
                      AND class_id = ? 
                      AND section_id = ? 
                      AND term_id = ? 
                      LIMIT 1";
        }
    } else {
        $column_check2 = "SHOW COLUMNS FROM exam_results LIKE 'ca1_score'";
        $column_result2 = mysqli_query($conn, $column_check2);
        
        if ($column_result2 && mysqli_num_rows($column_result2) > 0) {
            if ($has_remark_column) {
                $query = "SELECT ca1_score, ca2_score, ca3_score, ca4_score, exam_score, 
                                 total_score, grade, remark 
                          FROM exam_results 
                          WHERE student_id = ? 
                          AND subject_id = ? 
                          AND class_id = ? 
                          AND section_id = ? 
                          AND term_id = ? 
                          LIMIT 1";
            } else {
                $query = "SELECT ca1_score, ca2_score, ca3_score, ca4_score, exam_score, 
                                 total_score, grade 
                          FROM exam_results 
                          WHERE student_id = ? 
                          AND subject_id = ? 
                          AND class_id = ? 
                          AND section_id = ? 
                          AND term_id = ? 
                          LIMIT 1";
            }
        } else {
            if ($has_remark_column) {
                $query = "SELECT ca_score, exam_score, total_score, grade, remark 
                          FROM exam_results 
                          WHERE student_id = ? 
                          AND subject_id = ? 
                          AND class_id = ? 
                          AND section_id = ? 
                          AND term_id = ? 
                          LIMIT 1";
            } else {
                $query = "SELECT ca_score, exam_score, total_score, grade 
                          FROM exam_results 
                          WHERE student_id = ? 
                          AND subject_id = ? 
                          AND class_id = ? 
                          AND section_id = ? 
                          AND term_id = ? 
                          LIMIT 1";
            }
        }
    }
    
    $stmt = mysqli_prepare($conn, $query);
    if (!$stmt) {
        return [];
    }
    
    mysqli_stmt_bind_param($stmt, 'iiiii', $student_id, $subject_id, $class_id, $section_id, $term_id);
    
    if (!mysqli_stmt_execute($stmt)) {
        return [];
    }
    
    $result = mysqli_stmt_get_result($stmt);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        
        if (isset($row['ca_score1'])) {
            return [
                'ca1_score' => $row['ca_score1'] ?? 0,
                'ca2_score' => $row['ca_score2'] ?? 0,
                'ca3_score' => $row['ca_score3'] ?? 0,
                'ca4_score' => $row['ca_score4'] ?? 0,
                'exam_score' => $row['exam_score'] ?? 0,
                'total_score' => $row['total_score'] ?? 0,
                'grade' => $row['grade'] ?? '',
                'remark' => $row['remark'] ?? ''
            ];
        } elseif (isset($row['ca1_score'])) {
            return [
                'ca1_score' => $row['ca1_score'] ?? 0,
                'ca2_score' => $row['ca2_score'] ?? 0,
                'ca3_score' => $row['ca3_score'] ?? 0,
                'ca4_score' => $row['ca4_score'] ?? 0,
                'exam_score' => $row['exam_score'] ?? 0,
                'total_score' => $row['total_score'] ?? 0,
                'grade' => $row['grade'] ?? '',
                'remark' => $row['remark'] ?? ''
            ];
        } else {
            $ca_score = $row['ca_score'] ?? 0;
            return [
                'ca1_score' => $ca_score,
                'ca2_score' => 0,
                'ca3_score' => 0,
                'ca4_score' => 0,
                'exam_score' => $row['exam_score'] ?? 0,
                'total_score' => $row['total_score'] ?? 0,
                'grade' => $row['grade'] ?? '',
                'remark' => $row['remark'] ?? ''
            ];
        }
    }
    
    return [
        'ca1_score' => 0,
        'ca2_score' => 0,
        'ca3_score' => 0,
        'ca4_score' => 0,
        'exam_score' => 0,
        'total_score' => 0,
        'grade' => '',
        'remark' => ''
    ];
}

// Grade calculation function
function calculateGrade($percentage) {
    if ($percentage >= 90) return 'A+';
    elseif ($percentage >= 80) return 'A';
    elseif ($percentage >= 70) return 'B+';
    elseif ($percentage >= 60) return 'B';
    elseif ($percentage >= 50) return 'C';
    elseif ($percentage >= 40) return 'D';
    else return 'F';
}

// Get ALL distinct academic years from terms table
$years_query = "SELECT DISTINCT academic_year FROM terms ORDER BY academic_year DESC";
$years_result = mysqli_query($conn, $years_query);

// Also get the current academic year for default selection
$current_year_query = "SELECT academic_year FROM terms WHERE status = 'active' ORDER BY id DESC LIMIT 1";
$current_year_result = mysqli_query($conn, $current_year_query);
$current_academic_year = '';

if ($current_year_result && mysqli_num_rows($current_year_result) > 0) {
    $current_year = mysqli_fetch_assoc($current_year_result);
    $current_academic_year = $current_year['academic_year'];
}

// If no academic_year is selected, use current year as default
if (!$academic_year && $current_academic_year) {
    $academic_year = $current_academic_year;
}

// Fetch classes that this teacher is assigned to (as class teacher OR section teacher)
$teacher_classes_query = "SELECT DISTINCT c.id, c.class_name 
                         FROM classes c 
                         WHERE c.status = 'active' 
                         AND (
                             c.class_teacher_id = $teacher_id
                             OR 
                             EXISTS (
                                 SELECT 1 FROM sections s 
                                 WHERE s.class_id = c.id 
                                 AND s.section_teacher_id = $teacher_id
                                 AND s.status = 'active'
                             )
                         )
                         ORDER BY c.class_name";
$teacher_classes_result = mysqli_query($conn, $teacher_classes_query);

// Get terms based on selected academic year
$terms = [];
if ($academic_year) {
    $terms = getTermsByAcademicYear($academic_year, $conn);
}

// If term_id is set but not academic_year, get the academic year
if ($term_id > 0 && !$academic_year) {
    $academic_year = getAcademicYear($term_id, $conn);
    $terms = getTermsByAcademicYear($academic_year, $conn);
}

// Fetch sections for the selected class WHERE teacher is section teacher OR class teacher
$sections = [];
if ($class_id > 0) {
    // First check if teacher is class teacher for this class
    $class_teacher_check = "SELECT id FROM classes WHERE id = $class_id AND class_teacher_id = $teacher_id";
    $class_teacher_result = mysqli_query($conn, $class_teacher_check);
    $is_class_teacher = mysqli_num_rows($class_teacher_result) > 0;
    
    if ($is_class_teacher) {
        // If teacher is class teacher, show ALL sections in this class
        $sections_query = "SELECT id, section_name FROM sections 
                          WHERE class_id = $class_id 
                          AND status = 'active' 
                          ORDER BY section_name";
    } else {
        // If not class teacher, show only sections where teacher is section teacher
        $sections_query = "SELECT id, section_name FROM sections 
                          WHERE class_id = $class_id 
                          AND section_teacher_id = $teacher_id 
                          AND status = 'active' 
                          ORDER BY section_name";
    }
    
    $sections_result = mysqli_query($conn, $sections_query);
    if ($sections_result) {
        while ($section = mysqli_fetch_assoc($sections_result)) {
            $sections[] = $section;
        }
    }
}

// Fetch students
$students = [];
if ($class_id > 0 && $section_id > 0) {
    // Check if teacher has permission to access this section
    $class_teacher_check = "SELECT id FROM classes WHERE id = $class_id AND class_teacher_id = $teacher_id";
    $class_teacher_result = mysqli_query($conn, $class_teacher_check);
    $is_class_teacher = mysqli_num_rows($class_teacher_result) > 0;
    
    $section_teacher_check = "SELECT id FROM sections WHERE id = $section_id AND section_teacher_id = $teacher_id";
    $section_teacher_result = mysqli_query($conn, $section_teacher_check);
    $is_section_teacher = mysqli_num_rows($section_teacher_result) > 0;
    
    if ($is_class_teacher || $is_section_teacher) {
        $students_query = "SELECT id, student_id, full_name, roll_number 
                           FROM students 
                           WHERE class = $class_id 
                           AND section = $section_id 
                           AND status = 'active' 
                           ORDER BY roll_number";
        
        $students_result = mysqli_query($conn, $students_query);
        
        if ($students_result && mysqli_num_rows($students_result) > 0) {
            while ($student = mysqli_fetch_assoc($students_result)) {
                $students[] = $student;
            }
        }
    } else {
        $error = "You don't have permission to access this section.";
    }
}

// Get selected student details
$selected_student = null;
$student_subjects = [];
$student_trait_comments = [];
$student_scores = [];
$term_order = 0;

if ($student_id > 0 && $class_id > 0 && $section_id > 0 && $term_id > 0) {
    // Verify teacher permission again
    $class_teacher_check = "SELECT id FROM classes WHERE id = $class_id AND class_teacher_id = $teacher_id";
    $class_teacher_result = mysqli_query($conn, $class_teacher_check);
    $is_class_teacher = mysqli_num_rows($class_teacher_result) > 0;
    
    $section_teacher_check = "SELECT id FROM sections WHERE id = $section_id AND section_teacher_id = $teacher_id";
    $section_teacher_result = mysqli_query($conn, $section_teacher_check);
    $is_section_teacher = mysqli_num_rows($section_teacher_result) > 0;
    
    if ($is_class_teacher || $is_section_teacher) {
        $term_order = getTermOrder($term_id, $conn);
        
        $student_query = "SELECT * FROM students WHERE id = $student_id AND status = 'active'";
        $student_result = mysqli_query($conn, $student_query);
        if ($student_result && mysqli_num_rows($student_result) > 0) {
            $selected_student = mysqli_fetch_assoc($student_result);
        }
        
        if ($selected_student) {
            // Get subjects for this student based on the selected term
            $student_subjects = getStudentSubjects($student_id, $class_id, $section_id, $term_id, $academic_year, $conn);
            $student_trait_comments = getStudentTraitComments($student_id, $class_id, $section_id, $term_id, $conn);
            
            foreach ($student_subjects as $subject) {
                $subject_id_val = $subject['id'] ?? $subject['subject_id'] ?? 0;
                
                if ($subject_id_val) {
                    $student_scores[$subject_id_val] = getSubjectScores(
                        $student_id, 
                        $subject_id_val, 
                        $class_id, 
                        $section_id, 
                        $term_id, 
                        $conn
                    );
                }
            }
        }
    } else {
        $error = "You don't have permission to access this class/section.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Score Management</title>
    <style>
        .dashboard-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
           
        }
        
        .student-card {
            padding: 15px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .student-card:hover {
            background-color: #f9fafb;
            border-color: #3b82f6;
        }
        
        .student-card.active {
            background-color: #eff6ff;
            border-color: #3b82f6;
        }
        
        .score-input-small {
            width: 70px;
            padding: 4px 8px;
            border: 1px solid #d1d5db;
            border-radius: 4px;
            text-align: center;
        }
        
        .score-input-small:focus {
            outline: none;
            border-color: #3b82f6;
            
        }
        
        .score-input-small.error {
            border-color: #ef4444;
            background-color: #fef2f2;
        }
        
        .trait-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 10px;
            margin-top: 10px;
        }
        
        .trait-item {
            padding: 10px;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            background: #f9fafb;
        }
        
        .grade-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-weight: bold;
            font-size: 12px;
        }
        
        .grade-aplus { background-color: #059669; color: white; }
        .grade-a { background-color: #10b981; color: white; }
        .grade-bplus { background-color: #34d399; color: white; }
        .grade-b { background-color: #60a5fa; color: white; }
        .grade-c { background-color: #f59e0b; color: white; }
        .grade-d { background-color: #f97316; color: white; }
        .grade-f { background-color: #ef4444; color: white; }
        
        .term-badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: bold;
            margin-left: 5px;
        }
        
        .term-1 { background-color: #3b82f6; color: white; }
        .term-2 { background-color: #10b981; color: white; }
        .term-3 { background-color: #8b5cf6; color: white; }
        
        .academic-year-badge {
            display: inline-block;
            background: #3b82f6;
            color: white;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
            margin-left: 5px;
        }
        
        .permission-warning {
            background: #fef3c7;
            border: 1px solid #f59e0b;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .previous-term-score {
            background-color: #f3f4f6;
            border: 1px dashed #d1d5db;
            border-radius: 4px;
            padding: 2px 6px;
            font-size: 12px;
            color: #6b7280;
            margin-bottom: 4px;
        }
        
        .total-score {
            font-weight: bold;
            color: #1e40af;
        }
        
        .cumulative-score {
            background-color: #fef3c7;
            border: 1px solid #f59e0b;
            border-radius: 4px;
            padding: 2px 6px;
            font-size: 12px;
            color: #92400e;
            font-weight: bold;
            margin-top: 4px;
        }
        
        .average-score {
            background-color: #e0e7ff;
            border: 1px solid #6366f1;
            border-radius: 4px;
            padding: 2px 6px;
            font-size: 12px;
            color: #3730a3;
            font-weight: bold;
            margin-top: 2px;
        }
        
        /* Toast Notification Styles */
        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .toast {
            background: white;
            border-radius: 8px;
            padding: 16px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            min-width: 300px;
            max-width: 400px;
            display: flex;
            align-items: flex-start;
            animation: slideInRight 0.3s ease;
            border-left: 4px solid;
        }
        
        .toast.success {
            border-left-color: #10b981;
        }
        
        .toast.error {
            border-left-color: #ef4444;
        }
        
        .toast.warning {
            border-left-color: #f59e0b;
        }
        
        .toast.info {
            border-left-color: #3b82f6;
        }
        
        .toast-content {
            flex: 1;
        }
        
        .toast-title {
            font-weight: 600;
            margin-bottom: 4px;
        }
        
        .toast-message {
            font-size: 14px;
            color: #4b5563;
        }
        
        .toast-close {
            background: none;
            border: none;
            color: #9ca3af;
            cursor: pointer;
            font-size: 18px;
            padding: 0;
            margin-left: 8px;
        }
        
        .toast-close:hover {
            color: #6b7280;
        }
        
        .toast-icon {
            margin-right: 12px;
            font-size: 20px;
        }
        
        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        @keyframes fadeOut {
            from {
                opacity: 1;
            }
            to {
                opacity: 0;
            }
        }
    </style>
</head>
<body class="bg-gray-50">
    <main class="main">
        <div class="container mx-auto px-4 py-6">
            <!-- Messages -->
            <?php if (!empty($success)): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($error)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <!-- Toast Container -->
            <div class="toast-container"></div>
            
            <!-- Filter Section -->
            <div class="dashboard-card">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Select Filters</h3>
                <form method="GET" action="" id="filterForm">
                    <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Academic Year
                                <?php if ($academic_year): ?>
                                    <span class="academic-year-badge"><?php echo htmlspecialchars($academic_year); ?></span>
                                <?php endif; ?>
                            </label>
                            <select name="academic_year" id="year_filter" class="w-full px-4 py-2 border border-gray-300 rounded-lg" required>
                                <option value="">Select Year</option>
                                <?php 
                                if ($years_result) {
                                    mysqli_data_seek($years_result, 0);
                                    while ($year = mysqli_fetch_assoc($years_result)): 
                                        $selected = ($academic_year == $year['academic_year']) ? 'selected' : '';
                                        if (!$academic_year && $year['academic_year'] == $current_academic_year) {
                                            $selected = 'selected';
                                        }
                                ?>
                                    <option value="<?php echo htmlspecialchars($year['academic_year']); ?>" <?php echo $selected; ?>>
                                        <?php echo htmlspecialchars($year['academic_year']); ?>
                                        <?php if ($year['academic_year'] == $current_academic_year): ?>
                                            (Current)
                                        <?php endif; ?>
                                    </option>
                                <?php endwhile; 
                                } else {
                                    echo '<option value="">No academic years found</option>';
                                }
                                ?>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Class</label>
                            <select name="class_id" id="class_filter" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                                <option value="">Select Class</option>
                                <?php 
                                if ($teacher_classes_result) {
                                    mysqli_data_seek($teacher_classes_result, 0);
                                    while ($class = mysqli_fetch_assoc($teacher_classes_result)): 
                                ?>
                                    <option value="<?php echo $class['id']; ?>" <?php echo ($class_id == $class['id']) ? 'selected' : ''; ?>>
                                        <?php echo $class['class_name']; ?>
                                    </option>
                                <?php endwhile; 
                                } else {
                                    echo '<option value="">No classes assigned</option>';
                                }
                                ?>
                            </select>
                            <p class="text-xs text-gray-500 mt-1">Classes you are assigned to (as class teacher or section teacher)</p>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Section</label>
                            <select name="section_id" id="section_filter" class="w-full px-4 py-2 border border-gray-300 rounded-lg" <?php echo ($class_id == 0) ? 'disabled' : ''; ?>>
                                <option value="">Select Section</option>
                                <?php foreach ($sections as $section): ?>
                                    <option value="<?php echo $section['id']; ?>" <?php echo ($section_id == $section['id']) ? 'selected' : ''; ?>>
                                        <?php echo $section['section_name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="text-xs text-gray-500 mt-1">
                                Sections in selected class where you are assigned
                                <?php if (count($sections) === 0 && $class_id > 0): ?>
                                    <span class="text-red-500">(No sections assigned to you)</span>
                                <?php endif; ?>
                            </p>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Term 
                                <?php if ($term_order > 0): ?>
                                    <span class="term-badge term-<?php echo $term_order; ?>">
                                        <?php 
                                        if ($term_order == 1) echo 'First Term';
                                        elseif ($term_order == 2) echo 'Second Term';
                                        else echo 'Third Term';
                                        ?>
                                    </span>
                                <?php endif; ?>
                            </label>
                            <select name="term_id" id="term_filter" class="w-full px-4 py-2 border border-gray-300 rounded-lg" <?php echo empty($academic_year) ? 'disabled' : ''; ?>>
                                <option value="">Select Term</option>
                                <?php foreach ($terms as $term): ?>
                                    <?php 
                                    $term_display = '';
                                    if ($term['term_order'] == 1) {
                                        $term_display = $term['term_name'] . ' (First Term)';
                                    } elseif ($term['term_order'] == 2) {
                                        $term_display = $term['term_name'] . ' (Second Term)';
                                    } elseif ($term['term_order'] == 3) {
                                        $term_display = $term['term_name'] . ' (Third Term)';
                                    } else {
                                        $term_display = $term['term_name'] . ' (Order: ' . $term['term_order'] . ')';
                                    }
                                    ?>
                                    <option value="<?php echo $term['id']; ?>" <?php echo ($term_id == $term['id']) ? 'selected' : ''; ?> data-order="<?php echo $term['term_order']; ?>">
                                        <?php echo $term_display; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="text-xs text-gray-500 mt-1">
                                <?php echo count($terms); ?> terms available
                            </p>
                        </div>
                        
                        <div class="flex items-end space-x-2">
                            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
                                Load
                            </button>
                            <a href="teacher_add_score.php" class="bg-gray-600 hover:bg-gray-700 text-white px-6 py-2 rounded-lg font-medium">
                                Clear
                            </a>
                        </div>
                    </div>
                </form>
            </div>
            
            <?php if ($class_id > 0 && $section_id > 0 && $term_id > 0): ?>
                <!-- Main Content Area -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Left Column: Students List -->
                    <div class="lg:col-span-1">
                        <div class="dashboard-card">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">
                                Students 
                                <?php if (!empty($students)): ?>
                                    <span class="text-sm font-normal text-gray-600">(<?php echo count($students); ?> found)</span>
                                <?php endif; ?>
                            </h3>
                            
                            <?php if (!empty($students)): ?>
                                <div class="space-y-2 max-h-[600px] overflow-y-auto pr-2">
                                    <?php foreach ($students as $index => $student): 
                                        if (!is_array($student) || empty($student)) continue;
                                        
                                        $student_id_value = $student['id'] ?? $student['student_id'] ?? 0;
                                        $is_active = ($student_id == $student_id_value);
                                        $roll_number = $student['roll_number'] ?? '';
                                        $full_name = $student['full_name'] ?? 'Unknown Student';
                                    ?>
                                        <a href="?class_id=<?php echo $class_id; ?>&section_id=<?php echo $section_id; ?>&term_id=<?php echo $term_id; ?>&academic_year=<?php echo $academic_year; ?>&student_id=<?php echo $student_id_value; ?>"
                                           class="block student-card <?php echo $is_active ? 'active' : ''; ?>">
                                            <div class="flex items-center">
                                                <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center mr-3">
                                                    <span class="font-bold text-blue-700"><?php echo htmlspecialchars($roll_number); ?></span>
                                                </div>
                                                <div class="flex-1">
                                                    <h4 class="font-medium text-gray-900"><?php echo htmlspecialchars($full_name); ?></h4>
                                                    <p class="text-xs text-gray-500">ID: <?php echo $student['student_id'] ?? ''; ?></p>
                                                </div>
                                                <?php if ($is_active): ?>
                                                    <i class="fas fa-chevron-right text-blue-600"></i>
                                                <?php endif; ?>
                                            </div>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="text-gray-500 text-center py-4">No students found or no permission to access this section.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Right Column: Student Details -->
                    <div class="lg:col-span-2">
                        <?php if ($selected_student): ?>
                            <!-- Student Header -->
                            <div class="dashboard-card mb-6">
                                <div class="flex items-center justify-between mb-4">
                                    <div class="flex items-center">
                                        <div class="w-16 h-16 bg-blue-100 rounded-xl flex items-center justify-center mr-4">
                                            <i class="fas fa-user-graduate text-blue-600 text-2xl"></i>
                                        </div>
                                        <div>
                                            <h2 class="text-xl font-bold text-gray-800"><?php echo $selected_student['full_name']; ?></h2>
                                            <div class="flex flex-wrap gap-2 mt-1">
                                                <span class="text-sm bg-blue-100 text-blue-800 px-2 py-1 rounded">Roll No: <?php echo $selected_student['roll_number']; ?></span>
                                                <span class="text-sm bg-gray-100 text-gray-800 px-2 py-1 rounded">ID: <?php echo $selected_student['student_id']; ?></span>
                                                <span class="text-sm bg-green-100 text-green-800 px-2 py-1 rounded">
                                                    Term <?php echo $term_order; ?>: 
                                                    <?php 
                                                    if ($term_order == 1) echo 'First';
                                                    elseif ($term_order == 2) echo 'Second';
                                                    else echo 'Third';
                                                    ?>
                                                </span>
                                                <span class="text-sm bg-purple-100 text-purple-800 px-2 py-1 rounded">
                                                    Year: <?php echo htmlspecialchars($academic_year); ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-sm text-gray-600">Academic Year</p>
                                        <p class="font-semibold text-gray-800"><?php echo $academic_year; ?></p>
                                        <p class="text-xs text-gray-500 mt-1">
                                            <?php echo count($student_subjects); ?> subjects
                                        </p>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Subjects & Scores -->
                            <div class="dashboard-card mb-6">
                                <form method="POST" id="scoresForm">
                                    <input type="hidden" name="save_all_scores" value="1">
                                    
                                    <div class="flex items-center justify-between mb-4">
                                        <h3 class="text-lg font-semibold text-gray-800">
                                            Subject Scores 
                                            <span class="text-sm font-normal text-gray-600">
                                                (<?php echo count($student_subjects); ?> subjects)
                                            </span>
                                        </h3>
                                        <button type="button" id="saveAllScoresBtn" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg font-medium flex items-center">
                                            <i class="fas fa-save mr-2"></i> Save All Scores
                                        </button>
                                    </div>
                                    
                                    <?php if (!empty($student_subjects)): ?>
                                        <div class="overflow-x-auto">
                                            <table class="min-w-full divide-y divide-gray-200">
                                                <thead>
                                                    <tr class="bg-gray-50">
                                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Subject</th>
                                                        <?php if ($term_order == 2): ?>
                                                        <th class="px-3 py-3 text-center text-xs font-medium text-gray-500 uppercase">First Term Total</th>
                                                        <?php elseif ($term_order == 3): ?>
                                                        <th class="px-3 py-3 text-center text-xs font-medium text-gray-500 uppercase">First Term</th>
                                                        <th class="px-3 py-3 text-center text-xs font-medium text-gray-500 uppercase">Second Term</th>
                                                        <?php endif; ?>
                                                        <th class="px-3 py-3 text-center text-xs font-medium text-gray-500 uppercase">CA1 (10)</th>
                                                        <th class="px-3 py-3 text-center text-xs font-medium text-gray-500 uppercase">CA2 (10)</th>
                                                        <th class="px-3 py-3 text-center text-xs font-medium text-gray-500 uppercase">CA3 (5)</th>
                                                        <th class="px-3 py-3 text-center text-xs font-medium text-gray-500 uppercase">CA4 (5)</th>
                                                        <th class="px-3 py-3 text-center text-xs font-medium text-gray-500 uppercase">Exam (70)</th>
                                                        <th class="px-3 py-3 text-center text-xs font-medium text-gray-500 uppercase">
                                                            <?php 
                                                            if ($term_order == 1) echo 'First Term Total';
                                                            elseif ($term_order == 2) echo 'Second Term Total';
                                                            elseif ($term_order == 3) echo 'Third Term Total';
                                                            else echo 'Current Term Total';
                                                            ?>
                                                        </th>
                                                        <?php if ($term_order == 3): ?>
                                                        <th class="px-3 py-3 text-center text-xs font-medium text-gray-500 uppercase">Total (All 3 Terms)</th>
                                                        <?php endif; ?>
                                                        <th class="px-3 py-3 text-center text-xs font-medium text-gray-500 uppercase">Grade</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="bg-white divide-y divide-gray-200">
                                                    <?php 
                                                    $total_term_score = 0;
                                                    $total_previous_score = 0;
                                                    $total_second_term_score = 0;
                                                    $total_all_terms = 0;
                                                    $subject_count = 0;
                                                    
                                                    foreach ($student_subjects as $subject): 
                                                        $subject_id_val = $subject['id'] ?? $subject['subject_id'] ?? 0;
                                                        if (!$subject_id_val) continue;
                                                        
                                                        $subject_name = $subject['subject_name'] ?? 'Unknown Subject';
                                                        $subject_code = $subject['subject_code'] ?? 'N/A';
                                                        
                                                        $scores = $student_scores[$subject_id_val] ?? [];
                                                        $ca1 = $scores['ca1_score'] ?? 0;
                                                        $ca2 = $scores['ca2_score'] ?? 0;
                                                        $ca3 = $scores['ca3_score'] ?? 0;
                                                        $ca4 = $scores['ca4_score'] ?? 0;
                                                        $exam = $scores['exam_score'] ?? 0;
                                                        $total = $scores['total_score'] ?? 0;
                                                        $grade = $scores['grade'] ?? '';
                                                        
                                                        if (empty($grade) && $total > 0) {
                                                            $grade = calculateGrade($total);
                                                        }
                                                        
                                                        $total_term_score += $total;
                                                        $subject_count++;
                                                        
                                                        // Get previous term totals for display
                                                        $previous_total = 0;
                                                        $first_term_total = 0;
                                                        $second_term_total = 0;
                                                        $all_terms_total = 0;
                                                        $average_score = 0;
                                                        
                                                        if ($term_order == 2) {
                                                            $previous_total = getPreviousTermTotal($student_id, $subject_id_val, $class_id, $section_id, $term_id, $conn);
                                                            $total_previous_score += $previous_total;
                                                        } elseif ($term_order == 3) {
                                                            $first_term_total = getFirstTermTotal($student_id, $subject_id_val, $class_id, $section_id, $academic_year, $conn);
                                                            $second_term_total = getSecondTermTotal($student_id, $subject_id_val, $class_id, $section_id, $academic_year, $conn);
                                                            $all_terms_total = $first_term_total + $second_term_total + $total;
                                                            $average_score = $all_terms_total / 3;
                                                            $total_previous_score += $first_term_total;
                                                            $total_second_term_score += $second_term_total;
                                                            $total_all_terms += $all_terms_total;
                                                        }
                                                    ?>
                                                        <tr class="hover:bg-gray-50" data-subject-id="<?php echo $subject_id_val; ?>">
                                                            <td class="px-3 py-3 whitespace-nowrap">
                                                                <div class="font-medium text-gray-900"><?php echo htmlspecialchars($subject_name); ?></div>
                                                                <div class="text-xs text-gray-500"><?php echo htmlspecialchars($subject_code); ?></div>
                                                            </td>
                                                            
                                                            <?php if ($term_order == 2): ?>
                                                            <td class="px-3 py-3 whitespace-nowrap text-center">
                                                                <div class="previous-term-score">
                                                                    <?php echo number_format($previous_total, 1); ?>
                                                                </div>
                                                            </td>
                                                            <?php elseif ($term_order == 3): ?>
                                                            <td class="px-3 py-3 whitespace-nowrap text-center">
                                                                <div class="previous-term-score">
                                                                    <?php echo number_format($first_term_total, 1); ?>
                                                                </div>
                                                            </td>
                                                            <td class="px-3 py-3 whitespace-nowrap text-center">
                                                                <div class="previous-term-score">
                                                                    <?php echo number_format($second_term_total, 1); ?>
                                                                </div>
                                                            </td>
                                                            <?php endif; ?>
                                                            
                                                            <td class="px-3 py-3 whitespace-nowrap text-center">
                                                                <input type="number" name="scores[<?php echo $subject_id_val; ?>][ca1]" 
                                                                       class="score-input-small ca1-score" 
                                                                       value="<?php echo $ca1; ?>"
                                                                       min="0" max="10" step="0.5"
                                                                       data-max="10">
                                                            </td>
                                                            <td class="px-3 py-3 whitespace-nowrap text-center">
                                                                <input type="number" name="scores[<?php echo $subject_id_val; ?>][ca2]" 
                                                                       class="score-input-small ca2-score" 
                                                                       value="<?php echo $ca2; ?>"
                                                                       min="0" max="10" step="0.5"
                                                                       data-max="10">
                                                            </td>
                                                            <td class="px-3 py-3 whitespace-nowrap text-center">
                                                                <input type="number" name="scores[<?php echo $subject_id_val; ?>][ca3]" 
                                                                       class="score-input-small ca3-score" 
                                                                       value="<?php echo $ca3; ?>"
                                                                       min="0" max="5" step="0.5"
                                                                       data-max="5">
                                                            </td>
                                                            <td class="px-3 py-3 whitespace-nowrap text-center">
                                                                <input type="number" name="scores[<?php echo $subject_id_val; ?>][ca4]" 
                                                                       class="score-input-small ca4-score" 
                                                                       value="<?php echo $ca4; ?>"
                                                                       min="0" max="5" step="0.5"
                                                                       data-max="5">
                                                            </td>
                                                            <td class="px-3 py-3 whitespace-nowrap text-center">
                                                                <input type="number" name="scores[<?php echo $subject_id_val; ?>][exam]" 
                                                                       class="score-input-small exam-score" 
                                                                       value="<?php echo $exam; ?>"
                                                                       min="0" max="70" step="0.5"
                                                                       data-max="70">
                                                            </td>
                                                            <td class="px-3 py-3 whitespace-nowrap text-center font-semibold text-blue-700">
                                                                <span class="term-total total-score">
                                                                    <?php echo number_format($total, 1); ?>
                                                                </span>
                                                            </td>
                                                            <?php if ($term_order == 3): ?>
                                                            <td class="px-3 py-3 whitespace-nowrap text-center font-bold text-green-700">
                                                                <span class="overall-total">
                                                                    <?php echo number_format($all_terms_total, 1); ?>
                                                                </span>
                                                                <div class="average-score">
                                                                    Avg: <?php echo number_format($average_score, 1); ?>
                                                                </div>
                                                            </td>
                                                            <?php endif; ?>
                                                            <td class="px-3 py-3 whitespace-nowrap text-center">
                                                                <span class="grade-badge grade-<?php echo strtolower($grade); ?> grade-display">
                                                                    <?php echo $grade; ?>
                                                                </span>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                    
                                                    <?php if ($subject_count > 0): ?>
                                                    <tr class="bg-gray-50 font-bold">
                                                        <td class="px-3 py-3 text-right">TOTALS:</td>
                                                        <?php if ($term_order == 2): ?>
                                                        <td class="px-3 py-3 text-center text-gray-700">
                                                            <?php echo number_format($total_previous_score, 1); ?>
                                                        </td>
                                                        <?php elseif ($term_order == 3): ?>
                                                        <td class="px-3 py-3 text-center text-gray-700">
                                                            <?php echo number_format($total_previous_score, 1); ?>
                                                        </td>
                                                        <td class="px-3 py-3 text-center text-gray-700">
                                                            <?php echo number_format($total_second_term_score, 1); ?>
                                                        </td>
                                                        <?php endif; ?>
                                                        <td colspan="4" class="px-3 py-3 text-center">-</td>
                                                        <td class="px-3 py-3 text-center text-blue-700">
                                                            <?php echo number_format($total_term_score, 1); ?>
                                                        </td>
                                                        <?php if ($term_order == 3): ?>
                                                        <td class="px-3 py-3 text-center text-green-700">
                                                            <?php echo number_format($total_all_terms, 1); ?>
                                                            <div class="average-score">
                                                                Avg: <?php echo number_format($total_all_terms / 3, 1); ?>
                                                            </div>
                                                        </td>
                                                        <?php endif; ?>
                                                        <td class="px-3 py-3 text-center">-</td>
                                                    </tr>
                                                    <?php endif; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                        
                                        <div class="mt-4 text-sm text-gray-600">
                                            <p><strong>Notes:</strong></p>
                                            <ul class="list-disc pl-5 mt-1">
                                                <li>CA1 & CA2: Maximum 10 marks each</li>
                                                <li>CA3 & CA4: Maximum 5 marks each</li>
                                                <li>Exam: Maximum 70 marks</li>
                                                <li>Total per subject: Maximum 100 marks</li>
                                                <?php if ($term_order == 1): ?>
                                                    <li><strong>First Term</strong>: Only current term scores are saved</li>
                                                <?php elseif ($term_order == 2): ?>
                                                    <li><strong>Second Term</strong>: Shows First Term total (for reference only)</li>
                                                <?php elseif ($term_order == 3): ?>
                                                    <li><strong>Third Term</strong>: Shows First & Second Term totals (for reference only)</li>
                                                    <li>Total shows sum of all 3 terms + Average</li>
                                                <?php endif; ?>
                                            </ul>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-center py-8">
                                            <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                                <i class="fas fa-book text-gray-400 text-2xl"></i>
                                            </div>
                                            <h4 class="text-lg font-medium text-gray-700 mb-2">No Subjects Found</h4>
                                            <p class="text-gray-500">
                                                No subjects found for this term.<br>
                                                <span class="text-sm">
                                                    Please check if subjects are assigned in the timetable.
                                                </span>
                                            </p>
                                        </div>
                                    <?php endif; ?>
                                </form>
                            </div>
                            
                            <!-- Student Traits -->
                            <div class="dashboard-card">
                                <form method="POST" id="traitsForm">
                                    <input type="hidden" name="student_id" value="<?php echo $student_id; ?>">
                                    <input type="hidden" name="save_traits" value="1">
                                    
                                    <div class="flex items-center justify-between mb-4">
                                        <h3 class="text-lg font-semibold text-gray-800">Student Traits & Comments</h3>
                                        <button type="button" id="saveTraitsBtn" class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg font-medium flex items-center">
                                            <i class="fas fa-save mr-2"></i> Save Traits
                                        </button>
                                    </div>
                                    
                                    <!-- Affective Traits -->
                                    <div class="mb-6">
                                        <h4 class="font-medium text-gray-800 mb-3">Affective Traits</h4>
                                        <div class="trait-grid">
                                            <?php 
                                            $affective_ratings = $student_trait_comments['affective_trait'] ?? [];
                                            foreach ($affective_traits as $trait_key => $description): 
                                                $existing_value = $affective_ratings[$trait_key] ?? 0;
                                            ?>
                                                <div class="trait-item">
                                                    <div class="font-medium text-sm mb-1"><?php echo $trait_key; ?></div>
                                                    <div class="text-xs text-gray-600 mb-2"><?php echo $description; ?></div>
                                                    <select name="affective_<?php echo $trait_key; ?>" 
                                                            class="affective-trait-select w-full p-1 border border-gray-300 rounded text-sm"
                                                            data-trait="<?php echo $trait_key; ?>">
                                                        <option value="0" <?php echo $existing_value == 0 ? 'selected' : ''; ?>>0 - Not Assessed</option>
                                                        <option value="1" <?php echo $existing_value == 1 ? 'selected' : ''; ?>>1 - Poor</option>
                                                        <option value="2" <?php echo $existing_value == 2 ? 'selected' : ''; ?>>2 - Fair</option>
                                                        <option value="3" <?php echo $existing_value == 3 ? 'selected' : ''; ?>>3 - Good</option>
                                                        <option value="4" <?php echo $existing_value == 4 ? 'selected' : ''; ?>>4 - Very Good</option>
                                                        <option value="5" <?php echo $existing_value == 5 ? 'selected' : ''; ?>>5 - Excellent</option>
                                                    </select>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    
                                    <!-- Psychomotor Skills -->
                                    <div class="mb-6">
                                        <h4 class="font-medium text-gray-800 mb-3">Psychomotor Skills</h4>
                                        <div class="trait-grid">
                                            <?php 
                                            $psychomotor_ratings = $student_trait_comments['psychomotor_skill'] ?? [];
                                            foreach ($psychomotor_skills as $skill_key => $description): 
                                                $existing_value = $psychomotor_ratings[$skill_key] ?? 0;
                                            ?>
                                                <div class="trait-item">
                                                    <div class="font-medium text-sm mb-1"><?php echo $skill_key; ?></div>
                                                    <div class="text-xs text-gray-600 mb-2"><?php echo $description; ?></div>
                                                    <select name="psychomotor_<?php echo $skill_key; ?>" 
                                                            class="psychomotor-trait-select w-full p-1 border border-gray-300 rounded text-sm"
                                                            data-trait="<?php echo $skill_key; ?>">
                                                        <option value="0" <?php echo $existing_value == 0 ? 'selected' : ''; ?>>0 - Not Assessed</option>
                                                        <option value="1" <?php echo $existing_value == 1 ? 'selected' : ''; ?>>1 - Poor</option>
                                                        <option value="2" <?php echo $existing_value == 2 ? 'selected' : ''; ?>>2 - Fair</option>
                                                        <option value="3" <?php echo $existing_value == 3 ? 'selected' : ''; ?>>3 - Good</option>
                                                        <option value="4" <?php echo $existing_value == 4 ? 'selected' : ''; ?>>4 - Very Good</option>
                                                        <option value="5" <?php echo $existing_value == 5 ? 'selected' : ''; ?>>5 - Excellent</option>
                                                    </select>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    
                                    <!-- Comments -->
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-2">Teacher's Comment</label>
                                            <textarea name="teacher_comment" class="teacher-comment w-full h-32 p-3 border border-gray-300 rounded-lg" 
                                                      placeholder="Enter teacher's comment here..."><?php echo htmlspecialchars($student_trait_comments['teacher_comment']); ?></textarea>
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-2">Headmaster's Comment</label>
                                            <textarea name="headmaster_comment" class="headmaster-comment w-full h-32 p-3 border border-gray-300 rounded-lg" 
                                                      placeholder="Enter headmaster's comment here..."><?php echo htmlspecialchars($student_trait_comments['headmaster_comment']); ?></textarea>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        <?php else: ?>
                            <!-- No Student Selected -->
                            <div class="dashboard-card text-center py-12">
                                <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                    <i class="fas fa-user text-gray-400 text-3xl"></i>
                                </div>
                                <h3 class="text-lg font-medium text-gray-700 mb-2">Select a Student</h3>
                                <p class="text-gray-500">Click on a student from the list to view and edit their scores.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php else: ?>
                <!-- No Filters Selected -->
                <div class="dashboard-card text-center py-12">
                    <div class="w-24 h-24 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-filter text-blue-400 text-4xl"></i>
                    </div>
                    <h3 class="text-xl font-medium text-gray-700 mb-3">Select Filters to Begin</h3>
                    <p class="text-gray-500 max-w-md mx-auto">
                        Please select an academic year, class, section, and term to view students and manage their scores.
                        <br><br>
                        <strong>Access Rules:</strong>
                        <br>
                        ✓ You can only access classes where you are assigned as <strong>Class Teacher</strong>
                        <br>
                        ✓ You can only access sections where you are assigned as <strong>Section Teacher</strong>
                        <br>
                        ✓ As Class Teacher, you can access ALL sections in your class
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </main>
    
    <!-- JavaScript -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
    // Toast Notification System
    class Toast {
        static show(message, type = 'info', title = '') {
            const types = {
                'success': { icon: 'fa-check-circle', title: title || 'Success!' },
                'error': { icon: 'fa-times-circle', title: title || 'Error!' },
                'warning': { icon: 'fa-exclamation-triangle', title: title || 'Warning!' },
                'info': { icon: 'fa-info-circle', title: title || 'Info' }
            };
            
            const toastType = types[type] || types.info;
            
            const toastId = 'toast-' + Date.now();
            const toastHtml = `
                <div id="${toastId}" class="toast ${type}">
                    <div class="toast-icon">
                        <i class="fas ${toastType.icon}"></i>
                    </div>
                    <div class="toast-content">
                        <div class="toast-title">${toastType.title}</div>
                        <div class="toast-message">${message}</div>
                    </div>
                    <button class="toast-close" onclick="Toast.close('${toastId}')">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;
            
            $('.toast-container').append(toastHtml);
            
            setTimeout(() => {
                Toast.close(toastId);
            }, 5000);
            
            return toastId;
        }
        
        static close(toastId) {
            const $toast = $('#' + toastId);
            $toast.css('animation', 'fadeOut 0.3s ease');
            setTimeout(() => {
                $toast.remove();
            }, 300);
        }
    }
    
    $(document).ready(function() {
        // Load terms when academic year changes
        $('#year_filter').change(function() {
            const year = $(this).val();
            loadTerms(year);
        });
        
        // Load sections when class changes
        $('#class_filter').change(function() {
            const classId = $(this).val();
            loadSections(classId);
        });
        
        // Calculate totals when scores change
        $(document).on('input', '.score-input-small', function() {
            const $input = $(this);
            validateScoreInput($input);
            const row = $input.closest('tr');
            calculateRowTotals(row);
        });
        
        // Save All Scores button
        $('#saveAllScoresBtn').click(function() {
            saveAllSubjectScores();
        });
        
        // Save Traits button
        $('#saveTraitsBtn').click(function() {
            saveStudentTraits();
        });
        
        // Initialize calculations on page load
        $('tr[data-subject-id]').each(function() {
            calculateRowTotals($(this));
        });
    });
    
    function loadTerms(year) {
        if (!year) {
            $('#term_filter').prop('disabled', true).html('<option value="">Select Term</option>');
            return;
        }
        
        $.ajax({
            url: 'ajax_get_terms_by_year.php',
            type: 'GET',
            data: { academic_year: year },
            dataType: 'json',
            success: function(terms) {
                let options = '<option value="">Select Term</option>';
                
                if (terms && terms.length > 0) {
                    terms.forEach(term => {
                        const termName = term.term_name + (term.term_order == 1 ? ' (First Term)' : 
                                          term.term_order == 2 ? ' (Second Term)' : 
                                          term.term_order == 3 ? ' (Third Term)' : 
                                          ' (Order: ' + term.term_order + ')');
                        options += `<option value="${term.id}">${termName}</option>`;
                    });
                }
                
                $('#term_filter').html(options).prop('disabled', false);
            },
            error: function() {
                Toast.show('Failed to load terms. Please try again.', 'error');
            }
        });
    }
    
    function loadSections(classId) {
        if (!classId) {
            $('#section_filter').prop('disabled', true).html('<option value="">Select Section</option>');
            return;
        }
        
        $.ajax({
            url: 'ajax_get_teacher_sections.php',
            type: 'GET',
            data: { 
                class_id: classId,
                teacher_id: <?php echo $_SESSION['user_id']; ?>
            },
            dataType: 'json',
            success: function(sections) {
                let options = '<option value="">Select Section</option>';
                
                if (sections && sections.length > 0) {
                    sections.forEach(section => {
                        options += `<option value="${section.id}">${section.section_name}</option>`;
                    });
                }
                
                $('#section_filter').html(options).prop('disabled', false);
            },
            error: function() {
                Toast.show('Failed to load sections. Please try again.', 'error');
            }
        });
    }
    
    function validateScoreInput($input) {
        const value = parseFloat($input.val()) || 0;
        const max = parseFloat($input.data('max')) || 0;
        
        $input.removeClass('error');
        
        if (value < 0) {
            $input.val(0);
            Toast.show('Score cannot be negative. Adjusted to 0.', 'warning');
            return false;
        }
        
        if (max > 0 && value > max) {
            $input.val(max);
            $input.addClass('error');
            
            const fieldName = $input.hasClass('ca1-score') || $input.hasClass('ca2-score') ? 'CA score' :
                            $input.hasClass('ca3-score') || $input.hasClass('ca4-score') ? 'CA score' :
                            $input.hasClass('exam-score') ? 'Exam score' : 'Score';
            
            Toast.show(`${fieldName} cannot exceed ${max}. Adjusted to maximum.`, 'warning');
            return false;
        }
        
        return true;
    }
    
    function calculateRowTotals(row) {
        const ca1 = parseFloat(row.find('.ca1-score').val()) || 0;
        const ca2 = parseFloat(row.find('.ca2-score').val()) || 0;
        const ca3 = parseFloat(row.find('.ca3-score').val()) || 0;
        const ca4 = parseFloat(row.find('.ca4-score').val()) || 0;
        const exam = parseFloat(row.find('.exam-score').val()) || 0;
        
        const total = ca1 + ca2 + ca3 + ca4 + exam;
        
        if (total > 100) {
            row.find('.term-total').text('100.0').css('color', '#ef4444');
        } else {
            row.find('.term-total').text(total.toFixed(1)).css('color', '#1e40af');
        }
        
        const grade = calculateGrade(total);
        const gradeElement = row.find('.grade-display');
        gradeElement
            .removeClass('grade-aplus grade-a grade-bplus grade-b grade-c grade-d grade-f')
            .addClass('grade-' + grade.toLowerCase())
            .text(grade);
        
        const termOrder = <?php echo $term_order; ?>;
        if (termOrder == 3) {
            const firstTermScore = parseFloat(row.find('.previous-term-score').first().text()) || 0;
            const secondTermScore = parseFloat(row.find('.previous-term-score').last().text()) || 0;
            const allTermsTotal = firstTermScore + secondTermScore + total;
            const averageScore = allTermsTotal / 3;
            
            row.find('.overall-total').text(allTermsTotal.toFixed(1));
            row.find('.average-score').text('Avg: ' + averageScore.toFixed(1));
        }
    }
    
    function calculateGrade(percentage) {
        if (percentage >= 90) return 'A+';
        else if (percentage >= 80) return 'A';
        else if (percentage >= 70) return 'B+';
        else if (percentage >= 60) return 'B';
        else if (percentage >= 50) return 'C';
        else if (percentage >= 40) return 'D';
        else return 'F';
    }
    
    function validateAllScores() {
        let isValid = true;
        
        $('tr[data-subject-id]').each(function() {
            const ca1 = parseFloat($(this).find('.ca1-score').val()) || 0;
            const ca2 = parseFloat($(this).find('.ca2-score').val()) || 0;
            const ca3 = parseFloat($(this).find('.ca3-score').val()) || 0;
            const ca4 = parseFloat($(this).find('.ca4-score').val()) || 0;
            const exam = parseFloat($(this).find('.exam-score').val()) || 0;
            
            if (ca1 > 10 || ca2 > 10 || ca3 > 5 || ca4 > 5 || exam > 70) {
                isValid = false;
            }
        });
        
        return isValid;
    }
    
    function saveAllSubjectScores() {
        if (!validateAllScores()) {
            Toast.show('Please fix the scores that exceed maximum limits', 'error');
            return;
        }
        
        const saveBtn = $('#saveAllScoresBtn');
        const originalText = saveBtn.html();
        saveBtn.html('<i class="fas fa-spinner fa-spin mr-2"></i> Saving...').prop('disabled', true);
        
        const subjectsData = [];
        $('tr[data-subject-id]').each(function() {
            const subjectId = $(this).data('subject-id');
            
            const ca1 = parseFloat($(this).find('.ca1-score').val()) || 0;
            const ca2 = parseFloat($(this).find('.ca2-score').val()) || 0;
            const ca3 = parseFloat($(this).find('.ca3-score').val()) || 0;
            const ca4 = parseFloat($(this).find('.ca4-score').val()) || 0;
            const exam = parseFloat($(this).find('.exam-score').val()) || 0;
            const total = ca1 + ca2 + ca3 + ca4 + exam;
            const grade = calculateGrade(total);
            
            subjectsData.push({
                subject_id: subjectId,
                ca1_score: ca1,
                ca2_score: ca2,
                ca3_score: ca3,
                ca4_score: ca4,
                exam_score: exam,
                total_score: total,
                grade: grade
            });
        });
        
        if (subjectsData.length === 0) {
            Toast.show('No scores to save', 'warning');
            saveBtn.html(originalText).prop('disabled', false);
            return;
        }
        
        $.ajax({
            url: 'ajax_save_all_scores.php',
            type: 'POST',
            data: {
                student_id: <?php echo $student_id; ?>,
                class_id: <?php echo $class_id; ?>,
                section_id: <?php echo $section_id; ?>,
                term_id: <?php echo $term_id; ?>,
                subjects_data: JSON.stringify(subjectsData)
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    Toast.show('Scores saved successfully!', 'success');
                    setTimeout(() => {
                        window.location.reload();
                    }, 2000);
                } else {
                    Toast.show('Error: ' + (response.message || 'Failed to save scores'), 'error');
                }
            },
            error: function() {
                Toast.show('Error saving scores. Please try again.', 'error');
            },
            complete: function() {
                saveBtn.html(originalText).prop('disabled', false);
            }
        });
    }
    
    function saveStudentTraits() {
        const saveBtn = $('#saveTraitsBtn');
        const originalText = saveBtn.html();
        saveBtn.html('<i class="fas fa-spinner fa-spin mr-2"></i> Saving...').prop('disabled', true);
        
        const affectiveTraits = {};
        $('.affective-trait-select').each(function() {
            const trait = $(this).data('trait');
            affectiveTraits[trait] = $(this).val();
        });
        
        const psychomotorSkills = {};
        $('.psychomotor-trait-select').each(function() {
            const skill = $(this).data('trait');
            psychomotorSkills[skill] = $(this).val();
        });
        
        $.ajax({
            url: 'ajax_save_student_traits.php',
            type: 'POST',
            data: {
                student_id: <?php echo $student_id; ?>,
                class_id: <?php echo $class_id; ?>,
                section_id: <?php echo $section_id; ?>,
                term_id: <?php echo $term_id; ?>,
                affective_traits: JSON.stringify(affectiveTraits),
                psychomotor_skills: JSON.stringify(psychomotorSkills),
                teacher_comment: $('.teacher-comment').val(),
                headmaster_comment: $('.headmaster-comment').val()
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    Toast.show('Traits saved successfully!', 'success');
                    setTimeout(() => {
                        window.location.reload();
                    }, 2000);
                } else {
                    Toast.show('Error: ' + (response.message || 'Failed to save traits'), 'error');
                }
            },
            error: function() {
                Toast.show('Error saving traits. Please try again.', 'error');
            },
            complete: function() {
                saveBtn.html(originalText).prop('disabled', false);
            }
        });
    }
    </script>
</body>
</html>

<?php
include 'include/footer.php';
mysqli_close($conn);
ob_end_flush();
?>