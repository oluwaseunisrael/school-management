<?php
// ERROR DETECTION AND HANDLING
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Custom error handler
function customErrorHandler($errno, $errstr, $errfile, $errline) {
    if (error_reporting() === 0) return false;
    
    echo "<div style='background: #ffebee; border: 2px solid #f44336; padding: 15px; margin: 10px; border-radius: 5px;'>";
    echo "<h3 style='color: #c62828; margin-top: 0;'>PHP Error Detected</h3>";
    echo "<p><strong>Error:</strong> $errstr</p>";
    echo "<p><strong>File:</strong> $errfile</p>";
    echo "<p><strong>Line:</strong> $errline</p>";
    echo "</div>";
    
    return true;
}

// Custom fatal error handler
function customFatalErrorHandler() {
    $error = error_get_last();
    if ($error !== NULL && in_array($error['type'], [E_ERROR, E_PARSE, E_COMPILE_ERROR, E_CORE_ERROR])) {
        echo "<div style='background: #ffebee; border: 2px solid #f44336; padding: 15px; margin: 10px; border-radius: 5px;'>";
        echo "<h3 style='color: #c62828; margin-top: 0;'>FATAL PHP ERROR</h3>";
        echo "<p><strong>Error:</strong> {$error['message']}</p>";
        echo "<p><strong>File:</strong> {$error['file']}</p>";
        echo "<p><strong>Line:</strong> {$error['line']}</p>";
        echo "</div>";
    }
}

// Set error handlers
set_error_handler("customErrorHandler", E_ALL);
register_shutdown_function("customFatalErrorHandler");

ob_start();
include 'include/header.php';
include '../config/conn.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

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

// Initialize variables
$class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
$section_id = isset($_GET['section_id']) ? intval($_GET['section_id']) : 0;
$term_id = isset($_GET['term_id']) ? intval($_GET['term_id']) : 0;
$academic_year = isset($_GET['academic_year']) ? $_GET['academic_year'] : '';
$student_id = isset($_GET['student_id']) ? intval($_GET['student_id']) : 0;
$success = '';
$error = '';

// Function to get academic year from term_id
function getAcademicYear($term_id, $conn) {
    if (!$term_id) return '';
    
    $query = "SELECT academic_year FROM terms WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    if (!$stmt) return '';
    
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

// Function to get student subjects based on term - FIXED VERSION
function getStudentSubjects($student_id, $class_id, $section_id, $term_id, $academic_year, $conn) {
    $subjects = [];
    if (!$term_id) return $subjects;
    
    // Get term details first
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
    $term_order = $term_data['term_order'];
    $term_academic_year = $term_data['academic_year'];
    
    error_log("DEBUG: Getting subjects for Term ID: $term_id, Order: $term_order, Year: $term_academic_year");
    
 // STRATEGY 1: Check subjects in the timetable for THIS TERM'S academic year
// This ensures we get subjects from the correct academic year AND term
$current_term_query = "SELECT DISTINCT s.id, s.subject_name, s.subject_code 
                      FROM subjects s 
                      INNER JOIN class_schedules cs ON s.id = cs.subject_id 
                      WHERE cs.class_id = ? 
                      AND cs.section_id = ? 
                      AND cs.academic_year = ? 
                      AND cs.term_id = ?
                      AND s.status = 'active' 
                      ORDER BY s.subject_name";

$current_stmt = mysqli_prepare($conn, $current_term_query);
if (!$current_stmt) {
    error_log("ERROR: Failed to prepare current term query");
    return $subjects;
}

mysqli_stmt_bind_param($current_stmt, 'iisi', $class_id, $section_id, $term_academic_year, $term_id);
mysqli_stmt_execute($current_stmt);
$current_result = mysqli_stmt_get_result($current_stmt);

if ($current_result && mysqli_num_rows($current_result) > 0) {
    error_log("DEBUG: Found subjects in timetable for academic year: $term_academic_year, term: $term_id");
    while ($row = mysqli_fetch_assoc($current_result)) {
        $subjects[] = $row;
    }
    mysqli_stmt_close($current_stmt);
    
    error_log("DEBUG: Found " . count($subjects) . " subjects for academic year: $term_academic_year, term: $term_id");
    return $subjects;
} else {
    error_log("DEBUG: No subjects found in timetable for academic year: $term_academic_year, term: $term_id");
}
    
    // STRATEGY 2: If no subjects found for this academic year, check if we should look at previous terms
    // This is only for Term 2 and 3 - they should show subjects from previous terms in same academic year
    if (empty($subjects) && $term_order > 1) {
        error_log("DEBUG: Checking previous term scores for term order: $term_order");
        
        if ($term_order == 2) {
            // Get First Term ID in the SAME academic year
            $first_term_query = "SELECT id FROM terms WHERE academic_year = ? AND term_order = 1 LIMIT 1";
            $first_stmt = mysqli_prepare($conn, $first_term_query);
            if ($first_stmt) {
                mysqli_stmt_bind_param($first_stmt, 's', $term_academic_year);
                mysqli_stmt_execute($first_stmt);
                $first_result = mysqli_stmt_get_result($first_stmt);
                
                if ($first_result && mysqli_num_rows($first_result) > 0) {
                    $first_term = mysqli_fetch_assoc($first_result);
                    $first_term_id = $first_term['id'];
                    
                    $scored_subjects_query = "SELECT DISTINCT er.subject_id, s.subject_name, s.subject_code 
                                             FROM exam_results er
                                             INNER JOIN subjects s ON er.subject_id = s.id
                                             WHERE er.student_id = ? 
                                             AND er.class_id = ? 
                                             AND er.section_id = ? 
                                             AND er.term_id = ?
                                             AND s.status = 'active'
                                             ORDER BY s.subject_name";
                    $scored_stmt = mysqli_prepare($conn, $scored_subjects_query);
                    if ($scored_stmt) {
                        mysqli_stmt_bind_param($scored_stmt, 'iiii', $student_id, $class_id, $section_id, $first_term_id);
                        mysqli_stmt_execute($scored_stmt);
                        $scored_result = mysqli_stmt_get_result($scored_stmt);
                        
                        if ($scored_result && mysqli_num_rows($scored_result) > 0) {
                            error_log("DEBUG: Found " . mysqli_num_rows($scored_result) . " subjects from First Term scores");
                            while ($scored_row = mysqli_fetch_assoc($scored_result)) {
                                $subjects[] = $scored_row;
                            }
                        } else {
                            error_log("DEBUG: No subjects found in First Term scores");
                        }
                        mysqli_stmt_close($scored_stmt);
                    }
                }
                mysqli_stmt_close($first_stmt);
            }
        }
        elseif ($term_order == 3) {
            // Get First and Second Term IDs in the SAME academic year
            $prev_terms_query = "SELECT id FROM terms WHERE academic_year = ? AND term_order IN (1, 2) ORDER BY term_order";
            $prev_stmt = mysqli_prepare($conn, $prev_terms_query);
            if ($prev_stmt) {
                mysqli_stmt_bind_param($prev_stmt, 's', $term_academic_year);
                mysqli_stmt_execute($prev_stmt);
                $prev_result = mysqli_stmt_get_result($prev_stmt);
                
                $term_ids = [];
                if ($prev_result) {
                    while ($term_row = mysqli_fetch_assoc($prev_result)) {
                        $term_ids[] = $term_row['id'];
                    }
                }
                
                if (!empty($term_ids)) {
                    $placeholders = str_repeat('?,', count($term_ids) - 1) . '?';
                    $scored_subjects_query = "SELECT DISTINCT er.subject_id, s.subject_name, s.subject_code 
                                             FROM exam_results er
                                             INNER JOIN subjects s ON er.subject_id = s.id
                                             WHERE er.student_id = ? 
                                             AND er.class_id = ? 
                                             AND er.section_id = ? 
                                             AND er.term_id IN ($placeholders)
                                             AND s.status = 'active'
                                             ORDER BY s.subject_name";
                    
                    $types = 'iii' . str_repeat('i', count($term_ids));
                    $params = array_merge([$student_id, $class_id, $section_id], $term_ids);
                    
                    $scored_stmt = mysqli_prepare($conn, $scored_subjects_query);
                    if ($scored_stmt) {
                        mysqli_stmt_bind_param($scored_stmt, $types, ...$params);
                        mysqli_stmt_execute($scored_stmt);
                        $scored_result = mysqli_stmt_get_result($scored_stmt);
                        
                        if ($scored_result && mysqli_num_rows($scored_result) > 0) {
                            error_log("DEBUG: Found " . mysqli_num_rows($scored_result) . " subjects from previous term scores");
                            while ($scored_row = mysqli_fetch_assoc($scored_result)) {
                                $subjects[] = $scored_row;
                            }
                        } else {
                            error_log("DEBUG: No subjects found in previous term scores");
                        }
                        mysqli_stmt_close($scored_stmt);
                    }
                } else {
                    error_log("DEBUG: No previous term IDs found for academic year: $term_academic_year");
                }
                mysqli_stmt_close($prev_stmt);
            }
        }
    }
    
    // STRATEGY 3: If still no subjects, check ANY academic year as last resort
    if (empty($subjects)) {
        error_log("DEBUG: Trying fallback - check any academic year");
        $fallback_query = "SELECT DISTINCT s.id, s.subject_name, s.subject_code 
                          FROM subjects s 
                          INNER JOIN class_schedules cs ON s.id = cs.subject_id 
                          WHERE cs.class_id = ? 
                          AND cs.section_id = ? 
                          AND s.status = 'active' 
                          ORDER BY cs.academic_year DESC, s.subject_name
                          LIMIT 10";
        
        $fallback_stmt = mysqli_prepare($conn, $fallback_query);
        if ($fallback_stmt) {
            mysqli_stmt_bind_param($fallback_stmt, 'ii', $class_id, $section_id);
            mysqli_stmt_execute($fallback_stmt);
            $fallback_result = mysqli_stmt_get_result($fallback_stmt);
            
            if ($fallback_result && mysqli_num_rows($fallback_result) > 0) {
                error_log("DEBUG: Found " . mysqli_num_rows($fallback_result) . " subjects in fallback (any academic year)");
                while ($row = mysqli_fetch_assoc($fallback_result)) {
                    $subjects[] = $row;
                }
            } else {
                error_log("DEBUG: No subjects found in any academic year");
            }
            mysqli_stmt_close($fallback_stmt);
        }
    }
    
    error_log("DEBUG: Final subjects count: " . count($subjects));
    return $subjects;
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

// Function to get previous term total score (for display only, not for adding)
function getPreviousTermTotal($student_id, $subject_id, $class_id, $section_id, $current_term_id, $conn) {
    if (!$subject_id) return 0;
    
    $query = "SELECT term_order, academic_year FROM terms WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    if (!$stmt) return 0;
    
    mysqli_stmt_bind_param($stmt, 'i', $current_term_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $current_term = mysqli_fetch_assoc($result);
        $current_order = $current_term['term_order'];
        $academic_year = $current_term['academic_year'];
        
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

// Function to get First Term total for Third Term display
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

// Function to get Second Term total for Third Term display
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

// Function to get subject scores
function getSubjectScores($student_id, $subject_id, $class_id, $section_id, $term_id, $conn) {
    if (!$subject_id) return [];
    
    // Check if remark column exists
    $check_remark_query = "SHOW COLUMNS FROM exam_results LIKE 'remark'";
    $remark_result = mysqli_query($conn, $check_remark_query);
    $has_remark_column = ($remark_result && mysqli_num_rows($remark_result) > 0);
    
    // Check for ca_score1 columns (your database structure)
    $column_check = "SHOW COLUMNS FROM exam_results LIKE 'ca_score1'";
    $column_result = mysqli_query($conn, $column_check);
    
    if ($column_result && mysqli_num_rows($column_result) > 0) {
        // Your database has ca_score1, ca_score2, ca_score3, ca_score4 columns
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
        // Check for ca1_score columns (alternative naming)
        $column_check2 = "SHOW COLUMNS FROM exam_results LIKE 'ca1_score'";
        $column_result2 = mysqli_query($conn, $column_check2);
        
        if ($column_result2 && mysqli_num_rows($column_result2) > 0) {
            // Has ca1_score, ca2_score, ca3_score, ca4_score columns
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
            // Fallback to just ca_score (old schema)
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
        error_log("Failed to prepare statement: " . mysqli_error($conn));
        return [];
    }
    
    mysqli_stmt_bind_param($stmt, 'iiiii', $student_id, $subject_id, $class_id, $section_id, $term_id);
    
    if (!mysqli_stmt_execute($stmt)) {
        error_log("Failed to execute statement: " . mysqli_stmt_error($stmt));
        return [];
    }
    
    $result = mysqli_stmt_get_result($stmt);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        
        // Handle different column naming
        if (isset($row['ca_score1'])) {
            // Your database structure: ca_score1, ca_score2, ca_score3, ca_score4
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
            // Alternative naming: ca1_score, ca2_score, ca3_score, ca4_score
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
            // Old schema with just ca_score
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
    
    // Return default values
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

// Fetch all classes
$classes_query = "SELECT id, class_name FROM classes WHERE status = 'active' ORDER BY class_name";
$classes_result = mysqli_query($conn, $classes_query);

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

// Fetch sections
$sections = [];
if ($class_id > 0) {
    $sections_query = "SELECT id, section_name FROM sections WHERE class_id = $class_id AND status = 'active' ORDER BY section_name";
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
}

// Get selected student details
$selected_student = null;
$student_subjects = [];
$student_trait_comments = [];
$student_scores = [];
$term_order = 0;

if ($student_id > 0 && $class_id > 0 && $section_id > 0 && $term_id > 0) {
    $term_order = getTermOrder($term_id, $conn);
    
    $student_query = "SELECT * FROM students WHERE id = $student_id AND status = 'active'";
    $student_result = mysqli_query($conn, $student_query);
    if ($student_result && mysqli_num_rows($student_result) > 0) {
        $selected_student = mysqli_fetch_assoc($student_result);
    }
    
    if ($selected_student) {
        $student_subjects = getStudentSubjects($student_id, $class_id, $section_id, $term_id, $academic_year, $conn);
        $student_trait_comments = getStudentTraitComments($student_id, $class_id, $section_id, $term_id, $conn);
        
        // Debug the subjects array
        error_log("DEBUG: Student subjects array structure: " . print_r($student_subjects, true));
        
        foreach ($student_subjects as $subject) {
            // Debug each subject
            error_log("DEBUG: Subject array: " . print_r($subject, true));
            
            // Get subject ID - check all possible keys
            $subject_id = null;
            if (isset($subject['id']) && !empty($subject['id'])) {
                $subject_id = $subject['id'];
            } elseif (isset($subject['subject_id']) && !empty($subject['subject_id'])) {
                $subject_id = $subject['subject_id'];
            } elseif (isset($subject['ID']) && !empty($subject['ID'])) {
                $subject_id = $subject['ID'];
            }
            
            if ($subject_id) {
                $student_scores[$subject_id] = getSubjectScores(
                    $student_id, 
                    $subject_id, 
                    $class_id, 
                    $section_id, 
                    $term_id, 
                    $conn
                );
            } else {
                error_log("WARNING: No valid subject ID found for subject: " . print_r($subject, true));
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Student Scores - <?php echo $_SESSION['user_name'] ?? 'Administrator'; ?></title>
    <style>
        .dashboard-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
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
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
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
        
        .message-alert {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
            max-width: 400px;
            animation: fadeIn 0.3s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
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
        
        .debug-info {
            background-color: #f3f4f6;
            border-left: 4px solid #3b82f6;
            padding: 10px;
            margin: 10px 0;
            font-size: 12px;
            color: #4b5563;
        }
        
        .year-info {
            background-color: #e0f2fe;
            border: 1px solid #38bdf8;
            border-radius: 6px;
            padding: 8px 12px;
            margin: 10px 0;
            font-size: 14px;
        }
        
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
    </style>
</head>
<body class="bg-gray-50">
    <main class="main">
        <div class="container mx-auto px-4 py-6">
            <!-- Header -->
            <div class="mb-8">
                <h1 class="text-2xl md:text-3xl font-bold text-gray-800">Student Scores Management</h1>
                <p class="text-gray-600 mt-1">Manage student scores and traits for all academic years</p>
            </div>
            
            <!-- Debug Information -->
            <?php if (isset($_GET['debug']) && $_GET['debug'] == 1): ?>
            <div class="debug-info">
                <strong>Debug Information:</strong><br>
                Selected Academic Year: <?php echo $academic_year; ?><br>
                Current Academic Year (Default): <?php echo $current_academic_year; ?><br>
                Term ID: <?php echo $term_id; ?><br>
                Term Order: <?php echo $term_order; ?><br>
                Term's Actual Academic Year: <?php 
                    if ($term_id > 0) {
                        $term_year_query = "SELECT academic_year FROM terms WHERE id = $term_id";
                        $term_year_result = mysqli_query($conn, $term_year_query);
                        if ($term_year_result && mysqli_num_rows($term_year_result) > 0) {
                            $term_year = mysqli_fetch_assoc($term_year_result);
                            echo $term_year['academic_year'];
                        }
                    }
                ?><br>
                Subjects Found: <?php echo count($student_subjects); ?><br>
            </div>
            <?php endif; ?>
            
            <!-- Year Information -->
            <?php if ($term_id > 0): ?>
                <?php 
                $term_year_query = "SELECT academic_year FROM terms WHERE id = $term_id";
                $term_year_result = mysqli_query($conn, $term_year_query);
                if ($term_year_result && mysqli_num_rows($term_year_result) > 0) {
                    $term_year = mysqli_fetch_assoc($term_year_result);
                    $actual_term_year = $term_year['academic_year'];
                    
                    if ($academic_year != $actual_term_year) {
                        echo '<div class="year-info">';
                        echo '<strong>Note:</strong> You are viewing scores for <strong>' . $actual_term_year . '</strong> ';
                        echo 'but filtering by <strong>' . $academic_year . '</strong>. ';
                        echo 'Subjects will be loaded from the term\'s actual academic year.';
                        echo '</div>';
                    }
                }
                ?>
            <?php endif; ?>
            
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
                                        
                                        // If no year is selected yet, select current year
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
                            <p class="text-xs text-gray-500 mt-1">
                                <?php 
                                $count_query = "SELECT COUNT(DISTINCT academic_year) as count FROM terms";
                                $count_result = mysqli_query($conn, $count_query);
                                if ($count_result) {
                                    $count = mysqli_fetch_assoc($count_result);
                                    echo $count['count'] . ' academic years available';
                                }
                                ?>
                            </p>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Class</label>
                            <select name="class_id" id="class_filter" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                                <option value="">Select Class</option>
                                <?php 
                                if ($classes_result) {
                                    mysqli_data_seek($classes_result, 0);
                                    while ($class = mysqli_fetch_assoc($classes_result)): 
                                ?>
                                    <option value="<?php echo $class['id']; ?>" <?php echo ($class_id == $class['id']) ? 'selected' : ''; ?>>
                                        <?php echo $class['class_name']; ?>
                                    </option>
                                <?php endwhile; 
                                } ?>
                            </select>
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
                                    <option value="<?php echo $term['id']; ?>" <?php echo ($term_id == $term['id']) ? 'selected' : ''; ?> data-order="<?php echo $term['term_order']; ?>" data-year="<?php echo $term['academic_year']; ?>">
                                        <?php echo $term_display; ?> - <?php echo $term['academic_year']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="text-xs text-gray-500 mt-1">
                                <?php echo count($terms); ?> terms available for <?php echo htmlspecialchars($academic_year); ?>
                            </p>
                        </div>
                        
                        <div class="flex items-end">
                            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
                                Load
                            </button>
                            <a href="add_score.php" class="ml-2 bg-gray-600 hover:bg-gray-700 text-white px-6 py-2 rounded-lg font-medium">
                                Clear
                            </a>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['debug' => 1])); ?>" class="ml-2 bg-yellow-600 hover:bg-yellow-700 text-white px-4 py-2 rounded-lg font-medium text-sm">
                                Debug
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
                                        // Skip if $student is not an array
                                        if (!is_array($student) || empty($student)) {
                                            continue;
                                        }
                                        
                                        // Check multiple possible key names
                                        if (isset($student['id'])) {
                                            $student_id_value = $student['id'];
                                        } elseif (isset($student['student_id'])) {
                                            $student_id_value = $student['student_id'];
                                        } elseif (isset($student['student_db_id'])) {
                                            $student_id_value = $student['student_db_id'];
                                        } else {
                                            // If no ID found, skip this student
                                            continue;
                                        }
                                        
                                        $is_active = ($student_id == $student_id_value);
                                        
                                        // Get display values with fallbacks
                                        $roll_number = isset($student['roll_number']) ? $student['roll_number'] : '';
                                        $full_name = isset($student['full_name']) ? $student['full_name'] : 'Unknown Student';
                                        $student_display_id = isset($student['student_id']) ? $student['student_id'] : '';
                                    ?>
                                        <a href="?class_id=<?php echo $class_id; ?>&section_id=<?php echo $section_id; ?>&term_id=<?php echo $term_id; ?>&academic_year=<?php echo $academic_year; ?>&student_id=<?php echo $student_id_value; ?>"
                                           class="block student-card <?php echo $is_active ? 'active' : ''; ?>">
                                            <div class="flex items-center">
                                                <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center mr-3">
                                                    <span class="font-bold text-blue-700"><?php echo htmlspecialchars($roll_number); ?></span>
                                                </div>
                                                <div class="flex-1">
                                                    <h4 class="font-medium text-gray-900"><?php echo htmlspecialchars($full_name); ?></h4>
                                                    <p class="text-xs text-gray-500">ID: <?php echo htmlspecialchars($student_display_id); ?></p>
                                                </div>
                                                <?php if ($is_active): ?>
                                                    <i class="fas fa-chevron-right text-blue-600"></i>
                                                <?php endif; ?>
                                            </div>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="text-gray-500 text-center py-4">No students found in this class/section.</p>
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
                                                    Current: 
                                                    <?php 
                                                    if ($term_order == 1) echo 'First Term';
                                                    elseif ($term_order == 2) echo 'Second Term';
                                                    else echo 'Third Term';
                                                    ?>
                                                </span>
                                                <span class="text-sm bg-purple-100 text-purple-800 px-2 py-1 rounded">
                                                    Year: <?php echo htmlspecialchars($academic_year); ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <?php 
                                        $term_year_query = "SELECT academic_year FROM terms WHERE id = $term_id";
                                        $term_year_result = mysqli_query($conn, $term_year_query);
                                        $actual_term_year = '';
                                        if ($term_year_result && mysqli_num_rows($term_year_result) > 0) {
                                            $term_year = mysqli_fetch_assoc($term_year_result);
                                            $actual_term_year = $term_year['academic_year'];
                                        }
                                        ?>
                                        <p class="text-sm text-gray-600">Academic Year</p>
                                        <p class="font-semibold text-gray-800"><?php echo $actual_term_year ?: $academic_year; ?></p>
                                        <p class="text-xs text-gray-500 mt-1">
                                            <?php if ($term_order == 1): ?>
                                                Enter First Term scores
                                            <?php elseif ($term_order == 2): ?>
                                                Enter Second Term scores (First Term shown for reference)
                                            <?php elseif ($term_order == 3): ?>
                                                Enter Third Term scores (Previous terms shown for reference)
                                            <?php else: ?>
                                                Term Order: <?php echo $term_order; ?>
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Subjects & Scores -->
                            <div class="dashboard-card mb-6">
                                <div class="flex items-center justify-between mb-4">
                                    <h3 class="text-lg font-semibold text-gray-800">
                                        Subject Scores 
                                        <span class="text-sm font-normal text-gray-600">
                                            (<?php echo count($student_subjects); ?> subjects)
                                        </span>
                                    </h3>
                                    <button onclick="saveAllSubjectScores()" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg font-medium flex items-center">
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
                                                    <th class="px-3 py-3 text-center text-xs font-medium text-gray-500 uppercase">CA1</th>
                                                    <th class="px-3 py-3 text-center text-xs font-medium text-gray-500 uppercase">CA2</th>
                                                    <th class="px-3 py-3 text-center text-xs font-medium text-gray-500 uppercase">CA3</th>
                                                    <th class="px-3 py-3 text-center text-xs font-medium text-gray-500 uppercase">CA4</th>
                                                    <th class="px-3 py-3 text-center text-xs font-medium text-gray-500 uppercase">Exam</th>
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
                                                    // Get subject ID - check multiple possible keys
                                                    $subject_id = null;
                                                    if (isset($subject['id']) && !empty($subject['id'])) {
                                                        $subject_id = $subject['id'];
                                                    } elseif (isset($subject['subject_id']) && !empty($subject['subject_id'])) {
                                                        $subject_id = $subject['subject_id'];
                                                    } elseif (isset($subject['ID']) && !empty($subject['ID'])) {
                                                        $subject_id = $subject['ID'];
                                                    }
                                                    
                                                    // If no subject ID found, skip this subject
                                                    if (!$subject_id) {
                                                        error_log("WARNING: Skipping subject with no ID: " . print_r($subject, true));
                                                        continue;
                                                    }
                                                    
                                                    // Get subject name and code with fallbacks
                                                    $subject_name = isset($subject['subject_name']) ? $subject['subject_name'] : 
                                                                   (isset($subject['name']) ? $subject['name'] : 'Unknown Subject');
                                                    $subject_code = isset($subject['subject_code']) ? $subject['subject_code'] : 
                                                                   (isset($subject['code']) ? $subject['code'] : 'N/A');
                                                    
                                                    $scores = isset($student_scores[$subject_id]) ? $student_scores[$subject_id] : [];
                                                    $ca1 = isset($scores['ca1_score']) ? $scores['ca1_score'] : 0;
                                                    $ca2 = isset($scores['ca2_score']) ? $scores['ca2_score'] : 0;
                                                    $ca3 = isset($scores['ca3_score']) ? $scores['ca3_score'] : 0;
                                                    $ca4 = isset($scores['ca4_score']) ? $scores['ca4_score'] : 0;
                                                    $exam = isset($scores['exam_score']) ? $scores['exam_score'] : 0;
                                                    
                                                    // Current term total (only current term scores)
                                                    $term_total = $ca1 + $ca2 + $ca3 + $ca4 + $exam;
                                                    $total_term_score += $term_total;
                                                    $subject_count++;
                                                    
                                                    // Get previous term totals for display only
                                                    $previous_total = 0;
                                                    $first_term_total = 0;
                                                    $second_term_total = 0;
                                                    $all_terms_total = 0;
                                                    $average_score = 0;
                                                    
                                                    if ($term_order == 2) {
                                                        // Second Term: Show First Term total
                                                        $previous_total = getPreviousTermTotal($student_id, $subject_id, $class_id, $section_id, $term_id, $conn);
                                                        $total_previous_score += $previous_total;
                                                        $all_terms_total = $previous_total + $term_total; // For Third Term calculation later
                                                    } elseif ($term_order == 3) {
                                                        // Third Term: Show First and Second Term totals
                                                        $first_term_total = getFirstTermTotal($student_id, $subject_id, $class_id, $section_id, $academic_year, $conn);
                                                        $second_term_total = getSecondTermTotal($student_id, $subject_id, $class_id, $section_id, $academic_year, $conn);
                                                        $all_terms_total = $first_term_total + $second_term_total + $term_total;
                                                        $average_score = $all_terms_total / 3;
                                                        $total_previous_score += $first_term_total;
                                                        $total_second_term_score += $second_term_total;
                                                        $total_all_terms += $all_terms_total;
                                                    }
                                                    
                                                    // Calculate grade based on current term only
                                                    $grade = isset($scores['grade']) && !empty($scores['grade']) ? $scores['grade'] : calculateGrade($term_total);
                                                ?>
                                                    <tr class="hover:bg-gray-50" data-subject-id="<?php echo $subject_id; ?>">
                                                        <td class="px-3 py-3 whitespace-nowrap">
                                                            <div class="font-medium text-gray-900"><?php echo htmlspecialchars($subject_name); ?></div>
                                                            <div class="text-xs text-gray-500"><?php echo htmlspecialchars($subject_code); ?></div>
                                                        </td>
                                                        
                                                        <?php if ($term_order == 2): ?>
                                                        <td class="px-3 py-3 whitespace-nowrap text-center">
                                                            <div class="previous-term-score" data-subject-id="<?php echo $subject_id; ?>">
                                                                <?php echo number_format($previous_total, 1); ?>
                                                            </div>
                                                            <div class="text-xs text-gray-500">First Term</div>
                                                        </td>
                                                        <?php endif; ?>
                                                        
                                                        <?php if ($term_order == 3): ?>
                                                        <td class="px-3 py-3 whitespace-nowrap text-center">
                                                            <div class="previous-term-score" data-subject-id="<?php echo $subject_id; ?>">
                                                                <?php echo number_format($first_term_total, 1); ?>
                                                            </div>
                                                            <div class="text-xs text-gray-500">First Term</div>
                                                        </td>
                                                        <td class="px-3 py-3 whitespace-nowrap text-center">
                                                            <div class="previous-term-score" data-subject-id="<?php echo $subject_id; ?>">
                                                                <?php echo number_format($second_term_total, 1); ?>
                                                            </div>
                                                            <div class="text-xs text-gray-500">Second Term</div>
                                                        </td>
                                                        <?php endif; ?>
                                                        
                                                        <td class="px-3 py-3 whitespace-nowrap text-center">
                                                            <input type="number" class="score-input-small ca1-score" 
                                                                   data-subject-id="<?php echo $subject_id; ?>"
                                                                   value="<?php echo $ca1; ?>"
                                                                   min="0" max="10" step="0.5"
                                                                   title="Continuous Assessment 1 (Max: 10)">
                                                        </td>
                                                        <td class="px-3 py-3 whitespace-nowrap text-center">
                                                            <input type="number" class="score-input-small ca2-score" 
                                                                   data-subject-id="<?php echo $subject_id; ?>"
                                                                   value="<?php echo $ca2; ?>"
                                                                   min="0" max="10" step="0.5"
                                                                   title="Continuous Assessment 2 (Max: 10)">
                                                        </td>
                                                        <td class="px-3 py-3 whitespace-nowrap text-center">
                                                            <input type="number" class="score-input-small ca3-score" 
                                                                   data-subject-id="<?php echo $subject_id; ?>"
                                                                   value="<?php echo $ca3; ?>"
                                                                   min="0" max="5" step="0.5"
                                                                   title="Continuous Assessment 3 (Max: 5)">
                                                        </td>
                                                        <td class="px-3 py-3 whitespace-nowrap text-center">
                                                            <input type="number" class="score-input-small ca4-score" 
                                                                   data-subject-id="<?php echo $subject_id; ?>"
                                                                   value="<?php echo $ca4; ?>"
                                                                   min="0" max="5" step="0.5"
                                                                   title="Continuous Assessment 4 (Max: 5)">
                                                        </td>
                                                        <td class="px-3 py-3 whitespace-nowrap text-center">
                                                            <input type="number" class="score-input-small exam-score" 
                                                                   data-subject-id="<?php echo $subject_id; ?>"
                                                                   value="<?php echo $exam; ?>"
                                                                   min="0" max="70" step="0.5"
                                                                   title="Exam Score (Max: 70)">
                                                        </td>
                                                        <td class="px-3 py-3 whitespace-nowrap text-center font-semibold text-blue-700">
                                                            <span class="term-total" data-subject-id="<?php echo $subject_id; ?>">
                                                                <?php echo number_format($term_total, 1); ?>
                                                            </span>
                                                        </td>
                                                        <?php if ($term_order == 3): ?>
                                                        <td class="px-3 py-3 whitespace-nowrap text-center font-bold text-green-700">
                                                            <span class="overall-total" data-subject-id="<?php echo $subject_id; ?>">
                                                                <?php echo number_format($all_terms_total, 1); ?>
                                                            </span>
                                                            <div class="average-score">
                                                                Average: <?php echo number_format($average_score, 1); ?> (÷3)
                                                            </div>
                                                        </td>
                                                        <?php endif; ?>
                                                        <td class="px-3 py-3 whitespace-nowrap text-center">
                                                            <span class="grade-badge grade-<?php echo strtolower($grade); ?>">
                                                                <?php echo $grade; ?>
                                                            </span>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                                
                                                <!-- Totals Row -->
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
                                                            Average: <?php echo number_format($total_all_terms / 3, 1); ?> (÷3)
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
                                                <li><strong>Second Term</strong>: Shows First Term total (for reference) + Input Second Term scores</li>
                                            <?php elseif ($term_order == 3): ?>
                                                <li><strong>Third Term</strong>: Shows First & Second Term totals (for reference) + Input Third Term scores</li>
                                                <li>Total shows sum of all 3 terms + Average (÷3) <strong>per subject</strong></li>
                                            <?php else: ?>
                                                <li>Term Order <?php echo $term_order; ?>: Standard scoring</li>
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
                                            <?php 
                                            $term_year_query = "SELECT academic_year FROM terms WHERE id = $term_id";
                                            $term_year_result = mysqli_query($conn, $term_year_query);
                                            $actual_term_year = '';
                                            if ($term_year_result && mysqli_num_rows($term_year_result) > 0) {
                                                $term_year = mysqli_fetch_assoc($term_year_result);
                                                $actual_term_year = $term_year['academic_year'];
                                            }
                                            ?>
                                            No subjects found for <strong><?php echo $actual_term_year ?: $academic_year; ?></strong>.<br>
                                            <span class="text-sm">
                                                <?php if ($term_order == 1): ?>
                                                    Please check if subjects are assigned in the timetable for First Term.
                                                <?php elseif ($term_order == 2): ?>
                                                    Please check if subjects are assigned in the timetable for Second Term.
                                                <?php elseif ($term_order == 3): ?>
                                                    Please check if subjects are assigned in the timetable for Third Term.
                                                <?php else: ?>
                                                    Please check the timetable setup.
                                                <?php endif; ?>
                                            </span>
                                        </p>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Student Traits -->
                            <div class="dashboard-card">
                                <div class="flex items-center justify-between mb-4">
                                    <h3 class="text-lg font-semibold text-gray-800">Student Traits & Comments</h3>
                                    <button onclick="saveStudentTraits()" class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg font-medium flex items-center">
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
                                                <select class="w-full p-1 border border-gray-300 rounded text-sm affective-trait-select" 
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
                                                <select class="w-full p-1 border border-gray-300 rounded text-sm psychomotor-trait-select" 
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
                                        <textarea class="w-full h-32 p-3 border border-gray-300 rounded-lg teacher-comment" placeholder="Enter teacher's comment here..."><?php echo htmlspecialchars($student_trait_comments['teacher_comment']); ?></textarea>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Headmaster's Comment</label>
                                        <textarea class="w-full h-32 p-3 border border-gray-300 rounded-lg headmaster-comment" placeholder="Enter headmaster's comment here..."><?php echo htmlspecialchars($student_trait_comments['headmaster_comment']); ?></textarea>
                                    </div>
                                </div>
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
                        <strong>All academic years are available:</strong> You can select any year from the dropdown list.
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </main>
    
    <!-- JavaScript -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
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
            const subjectId = $(this).data('subject-id');
            calculateSubjectTotals(subjectId);
        });
        
        // Initialize if year is already selected
        if ($('#year_filter').val()) {
            loadTerms($('#year_filter').val());
        }
        
        // Initialize if class is already selected
        if ($('#class_filter').val()) {
            loadSections($('#class_filter').val());
        }
        
        // Auto-calculate all subjects on page load
        $('tr[data-subject-id]').each(function() {
            const subjectId = $(this).data('subject-id');
            calculateSubjectTotals(subjectId);
        });
    });
    
    function loadTerms(year) {
        const termFilter = $('#term_filter');
        
        if (!year) {
            termFilter.prop('disabled', true).html('<option value="">Select Term</option>');
            return;
        }
        
        termFilter.prop('disabled', true).html('<option value="">Loading terms...</option>');
        
        $.ajax({
            url: 'get_terms_by_year.php', // Create this file
            type: 'GET',
            data: { 
                academic_year: year 
            },
            dataType: 'json',
            success: function(terms) {
                let options = '<option value="">Select Term</option>';
                
                if (terms && terms.length > 0) {
                    terms.forEach(term => {
                        const selected = term.id == <?php echo $term_id; ?> ? 'selected' : '';
                        let termName = term.term_name;
                        if (term.term_order == 1) termName += ' (First Term)';
                        else if (term.term_order == 2) termName += ' (Second Term)';
                        else if (term.term_order == 3) termName += ' (Third Term)';
                        else termName += ' (Order: ' + term.term_order + ')';
                        
                        options += `<option value="${term.id}" ${selected} data-order="${term.term_order}" data-year="${term.academic_year}">
                                   ${termName}
                                   </option>`;
                    });
                    termFilter.html(options).prop('disabled', false);
                } else {
                    termFilter.html('<option value="">No terms found for this year</option>').prop('disabled', false);
                }
            },
            error: function() {
                termFilter.html('<option value="">Error loading terms</option>').prop('disabled', false);
            }
        });
    }
    
    function loadSections(classId) {
        const sectionFilter = $('#section_filter');
        
        if (!classId) {
            sectionFilter.prop('disabled', true).html('<option value="">Select Section</option>');
            return;
        }
        
        sectionFilter.prop('disabled', true).html('<option value="">Loading...</option>');
        
        $.ajax({
            url: 'get_sectionss.php',
            type: 'GET',
            data: { class_id: classId },
            dataType: 'json',
            success: function(sections) {
                let options = '<option value="">Select Section</option>';
                
                if (sections && sections.length > 0) {
                    sections.forEach(section => {
                        const selected = section.id == <?php echo $section_id; ?> ? 'selected' : '';
                        options += `<option value="${section.id}" ${selected}>${section.section_name}</option>`;
                    });
                    sectionFilter.html(options).prop('disabled', false);
                } else {
                    sectionFilter.html('<option value="">No sections found</option>').prop('disabled', false);
                }
            },
            error: function() {
                sectionFilter.html('<option value="">Error loading sections</option>').prop('disabled', false);
            }
        });
    }
    
    function calculateSubjectTotals(subjectId) {
        const ca1 = parseFloat($(`.ca1-score[data-subject-id="${subjectId}"]`).val()) || 0;
        const ca2 = parseFloat($(`.ca2-score[data-subject-id="${subjectId}"]`).val()) || 0;
        const ca3 = parseFloat($(`.ca3-score[data-subject-id="${subjectId}"]`).val()) || 0;
        const ca4 = parseFloat($(`.ca4-score[data-subject-id="${subjectId}"]`).val()) || 0;
        const exam = parseFloat($(`.exam-score[data-subject-id="${subjectId}"]`).val()) || 0;
        
        // Validate maximums
        if (ca1 > 10) $(`.ca1-score[data-subject-id="${subjectId}"]`).val(10);
        if (ca2 > 10) $(`.ca2-score[data-subject-id="${subjectId}"]`).val(10);
        if (ca3 > 5) $(`.ca3-score[data-subject-id="${subjectId}"]`).val(5);
        if (ca4 > 5) $(`.ca4-score[data-subject-id="${subjectId}"]`).val(5);
        if (exam > 70) $(`.exam-score[data-subject-id="${subjectId}"]`).val(70);
        
        const termTotal = ca1 + ca2 + ca3 + ca4 + exam;
        const termOrder = <?php echo $term_order; ?>;
        
        // Update displays
        $(`.term-total[data-subject-id="${subjectId}"]`).text(termTotal.toFixed(1));
        
        // For Third Term, calculate total of all 3 terms and average PER SUBJECT
        if (termOrder == 3) {
            const firstTermScore = parseFloat($(`.previous-term-score[data-subject-id="${subjectId}"]`).first().text()) || 0;
            const secondTermScore = parseFloat($(`.previous-term-score[data-subject-id="${subjectId}"]`).last().text()) || 0;
            const allTermsTotal = firstTermScore + secondTermScore + termTotal;
            const averageScore = allTermsTotal / 3;
            
            $(`.overall-total[data-subject-id="${subjectId}"]`).text(allTermsTotal.toFixed(1));
            
            // Update the average display
            const averageElement = $(`.overall-total[data-subject-id="${subjectId}"]`).siblings('.average-score');
            if (averageElement.length) {
                averageElement.text('Average: ' + averageScore.toFixed(1) + ' (÷3)');
            } else {
                $(`.overall-total[data-subject-id="${subjectId}"]`).after(
                    `<div class="average-score">Average: ${averageScore.toFixed(1)} (÷3)</div>`
                );
            }
        }
        
        // Update grade based on current term total only
        const grade = calculateGrade(termTotal);
        const gradeElement = $(`tr[data-subject-id="${subjectId}"] .grade-badge`);
        gradeElement
            .removeClass('grade-aplus grade-a grade-bplus grade-b grade-c grade-d grade-f')
            .addClass('grade-' + grade.toLowerCase())
            .text(grade);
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
    
    async function saveAllSubjectScores() {
        const subjectIds = [];
        $('tr[data-subject-id]').each(function() {
            const subjectId = $(this).data('subject-id');
            if (subjectId) {
                subjectIds.push(subjectId);
            }
        });
        
        if (subjectIds.length === 0) {
            showMessage('No subjects found to save', 'error');
            return;
        }
        
        showMessage('Saving scores...', 'info');
        
        let savedCount = 0;
        let failedCount = 0;
        
        for (const subjectId of subjectIds) {
            try {
                const success = await saveSubjectScore(subjectId);
                if (success) {
                    savedCount++;
                } else {
                    failedCount++;
                }
            } catch (error) {
                console.error('Error saving subject', subjectId, error);
                failedCount++;
            }
        }
        
        if (failedCount > 0) {
            showMessage(`Saved ${savedCount} subjects, failed to save ${failedCount} subjects`, 'warning');
        } else {
            showMessage(`Successfully saved ${savedCount} subjects!`, 'success');
        }
        
        // Refresh page after 3 seconds
        setTimeout(() => {
            window.location.reload();
        }, 3000);
    }
    
    async function saveSubjectScore(subjectId) {
        const studentId = <?php echo $student_id; ?>;
        const classId = <?php echo $class_id; ?>;
        const sectionId = <?php echo $section_id; ?>;
        const termId = <?php echo $term_id; ?>;
        
        const ca1 = parseFloat($(`.ca1-score[data-subject-id="${subjectId}"]`).val()) || 0;
        const ca2 = parseFloat($(`.ca2-score[data-subject-id="${subjectId}"]`).val()) || 0;
        const ca3 = parseFloat($(`.ca3-score[data-subject-id="${subjectId}"]`).val()) || 0;
        const ca4 = parseFloat($(`.ca4-score[data-subject-id="${subjectId}"]`).val()) || 0;
        const exam = parseFloat($(`.exam-score[data-subject-id="${subjectId}"]`).val()) || 0;
        
        const termTotal = ca1 + ca2 + ca3 + ca4 + exam;
        
        // Calculate grade based on current term only
        const grade = calculateGrade(termTotal);
        
        const formData = new FormData();
        formData.append('student_id', studentId);
        formData.append('subject_id', subjectId);
        formData.append('class_id', classId);
        formData.append('section_id', sectionId);
        formData.append('term_id', termId);
        formData.append('ca1_score', ca1);
        formData.append('ca2_score', ca2);
        formData.append('ca3_score', ca3);
        formData.append('ca4_score', ca4);
        formData.append('exam_score', exam);
        formData.append('total_score', termTotal);
        formData.append('grade', grade);
        
        try {
            const response = await fetch('ajax_save_subject_score.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            return data.success === true;
        } catch (error) {
            console.error('Error:', error);
            return false;
        }
    }
    
    async function saveStudentTraits() {
        const studentId = <?php echo $student_id; ?>;
        const classId = <?php echo $class_id; ?>;
        const sectionId = <?php echo $section_id; ?>;
        const termId = <?php echo $term_id; ?>;
        
        // Collect affective traits
        const affectiveTraits = {};
        $('.affective-trait-select').each(function() {
            const trait = $(this).data('trait');
            const value = parseInt($(this).val()) || 0;
            affectiveTraits[trait] = value;
        });
        
        // Collect psychomotor skills
        const psychomotorSkills = {};
        $('.psychomotor-trait-select').each(function() {
            const skill = $(this).data('trait');
            const value = parseInt($(this).val()) || 0;
            psychomotorSkills[skill] = value;
        });
        
        const teacherComment = $('.teacher-comment').val();
        const headmasterComment = $('.headmaster-comment').val();
        
        const formData = new FormData();
        formData.append('student_id', studentId);
        formData.append('class_id', classId);
        formData.append('section_id', sectionId);
        formData.append('term_id', termId);
        formData.append('affective_trait', JSON.stringify(affectiveTraits));
        formData.append('psychomotor_skill', JSON.stringify(psychomotorSkills));
        formData.append('teacher_comment', teacherComment);
        formData.append('headmaster_comment', headmasterComment);
        
        showMessage('Saving traits...', 'info');
        
        try {
            const response = await fetch('ajax_save_student_traits.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            if (data.success) {
                showMessage('Student traits saved successfully!', 'success');
            } else {
                showMessage('Error: ' + data.message, 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            showMessage('Network error saving traits', 'error');
        }
    }
    
    function showMessage(message, type) {
        // Remove existing messages
        $('.message-alert').remove();
        
        const alertClass = type === 'success' ? 'bg-green-50 border-green-200 text-green-800' :
                          type === 'error' ? 'bg-red-50 border-red-200 text-red-800' :
                          type === 'warning' ? 'bg-yellow-50 border-yellow-200 text-yellow-800' :
                          'bg-blue-50 border-blue-200 text-blue-800';
        
        const icon = type === 'success' ? 'fa-check-circle' :
                    type === 'error' ? 'fa-exclamation-triangle' :
                    type === 'warning' ? 'fa-exclamation-circle' :
                    'fa-info-circle';
        
        const messageHtml = `
            <div class="message-alert">
                <div class="${alertClass} border rounded-xl p-4 shadow-lg max-w-sm">
                    <div class="flex items-center gap-3">
                        <div class="flex-shrink-0">
                            <i class="fas ${icon} text-lg"></i>
                        </div> 
                        <div class="flex-1">
                            <p class="text-sm font-medium">${message}</p>
                        </div>
                        <button onclick="$(this).closest('.message-alert').remove()" class="text-gray-400 hover:text-gray-600">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            </div>
        `;
        
        $('body').append(messageHtml);
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            $('.message-alert').fadeOut(300, function() {
                $(this).remove();
            });
        }, 5000);
    }
    </script>
</body>
</html>

<?php
include 'include/footer.php';
mysqli_close($conn);
ob_end_flush();
?>