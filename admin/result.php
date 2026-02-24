<?php 
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
ob_start();

include '../config/conn.php';

// ==============================
// SIMPLIFIED REPORT CARD FUNCTION
// Exactly like student version
// ==============================
function generateSimpleReportCard($student_id, $term_id, $conn, $is_view = true) {
    // Fetch school information
    $school_query = "SELECT * FROM school_info LIMIT 1";
    $school_result = mysqli_query($conn, $school_query);
    $school_info = mysqli_fetch_assoc($school_result);

    if (!$school_info) {
        $school_info = [
            'school_name' => 'ADINO HEIGHTS SCHOOL, SAGAMU',
            'address' => '6, Ademuyiwa Lane off Ayepe Road, Ogunyanwo Street, Sagamu, Ogun State',
            'email' => 'adinoheightsmontessorischool@gmail.com',
            'motto' => 'Raising Role Models',
            'logo' => ''
        ];
    }

    // Get term order
    $term_order_query = "SELECT term_order, academic_year FROM terms WHERE id = ?";
    $term_stmt = mysqli_prepare($conn, $term_order_query);
    mysqli_stmt_bind_param($term_stmt, 'i', $term_id);
    mysqli_stmt_execute($term_stmt);
    $term_order_result = mysqli_stmt_get_result($term_stmt);
    $term_data = mysqli_fetch_assoc($term_order_result);
    $current_term_order = $term_data['term_order'] ?? 0;
    $academic_year = $term_data['academic_year'] ?? '';

    // Get student details
    $student_query = "SELECT s.*, c.class_name, sec.section_name 
                      FROM students s 
                      LEFT JOIN classes c ON s.class = c.id 
                      LEFT JOIN sections sec ON s.section = sec.id 
                      WHERE s.id = ?";
    $student_stmt = mysqli_prepare($conn, $student_query);
    mysqli_stmt_bind_param($student_stmt, 'i', $student_id);
    mysqli_stmt_execute($student_stmt);
    $student_result = mysqli_stmt_get_result($student_stmt);
    $student = mysqli_fetch_assoc($student_result);

    if (!$student) {
        die("Student not found");
    }

    // Get term details
    $term_query = "SELECT * FROM terms WHERE id = ?";
    $term_stmt = mysqli_prepare($conn, $term_query);
    mysqli_stmt_bind_param($term_stmt, 'i', $term_id);
    mysqli_stmt_execute($term_stmt);
    $term_result = mysqli_stmt_get_result($term_stmt);
    $term = mysqli_fetch_assoc($term_result);

    // Get student photo with multiple path checking
    $student_photo = $student['photo'] ?? '';
    $photo_src = '';
    
    if (!empty($student_photo)) {
        $photo_paths = [
            '../uploads/student_photos/' . $student_photo,
            '../uploads/student_photo/' . $student_photo,
            '../uploads/' . $student_photo,
            'uploads/student_photos/' . $student_photo,
            '../../uploads/student_photos/' . $student_photo
        ];
        
        foreach ($photo_paths as $path) {
            if (file_exists($path)) {
                $photo_src = $path;
                break;
            }
        }
    }

    // Get school logo with multiple path checking
    $logo_src = '';
    if (!empty($school_info['logo'])) {
        $logo_paths = [
            '../uploads/' . $school_info['logo'],
            'uploads/' . $school_info['logo'],
            '../../uploads/' . $school_info['logo'],
            '../' . $school_info['logo']
        ];
        
        foreach ($logo_paths as $path) {
            if (file_exists($path)) {
                $logo_src = $path;
                break;
            }
        }
    }

    // Get attendance
    $attendance_query = "SELECT 
                         COUNT(*) as total_days,
                         SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
                         SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days
                         FROM attendance 
                         WHERE student_id = ? AND term_id = ?";
    $attendance_stmt = mysqli_prepare($conn, $attendance_query);
    mysqli_stmt_bind_param($attendance_stmt, 'ii', $student_id, $term_id);
    mysqli_stmt_execute($attendance_stmt);
    $attendance_result = mysqli_stmt_get_result($attendance_stmt);
    $attendance = mysqli_fetch_assoc($attendance_result);
    if (!$attendance) {
        $attendance = ['total_days' => 0, 'present_days' => 0, 'absent_days' => 0];
    }

    // Get affective traits and psychomotor skills
    $trait_comments_query = "SELECT affective_trait, psychomotor_skill, teacher_comment, headmaster_comment 
                             FROM student_trait_comments 
                             WHERE student_id = ? AND class_id = ? AND section_id = ? AND term_id = ? 
                             LIMIT 1";
    $trait_stmt = mysqli_prepare($conn, $trait_comments_query);
    mysqli_stmt_bind_param($trait_stmt, 'iiii', $student_id, $student['class'], $student['section'], $term_id);
    mysqli_stmt_execute($trait_stmt);
    $trait_result = mysqli_stmt_get_result($trait_stmt);
    $trait_data = mysqli_fetch_assoc($trait_result);
    
    $affective_traits = $trait_data ? json_decode($trait_data['affective_trait'], true) : [];
    $psychomotor_skills = $trait_data ? json_decode($trait_data['psychomotor_skill'], true) : [];
    $comments = $trait_data ? [
        'teacher_comment' => $trait_data['teacher_comment'] ?? '',
        'headmaster_comment' => $trait_data['headmaster_comment'] ?? ''
    ] : ['teacher_comment' => '', 'headmaster_comment' => ''];

    // Get exam results for current term
    $results_query = "SELECT er.*, s.subject_name 
                      FROM exam_results er 
                      JOIN subjects s ON er.subject_id = s.id 
                      WHERE er.student_id = ? AND er.term_id = ? 
                      AND er.class_id = ? AND er.section_id = ?
                      ORDER BY s.subject_name";
    $results_stmt = mysqli_prepare($conn, $results_query);
    mysqli_stmt_bind_param($results_stmt, 'iiii', $student_id, $term_id, $student['class'], $student['section']);
    mysqli_stmt_execute($results_stmt);
    $results_result = mysqli_stmt_get_result($results_stmt);
    
    $results = [];
    while ($row = mysqli_fetch_assoc($results_result)) {
        $ca1 = $row['ca1_score'] ?? $row['ca_score1'] ?? 0;
        $ca2 = $row['ca2_score'] ?? $row['ca_score2'] ?? 0;
        $ca3 = $row['ca3_score'] ?? $row['ca_score3'] ?? 0;
        $ca4 = $row['ca4_score'] ?? $row['ca_score4'] ?? 0;
        $exam = $row['exam_score'] ?? 0;
        $total = $row['total_score'] ?? 0;
        
        if (empty($row['grade'])) {
            if ($total >= 90) $grade = 'A+';
            elseif ($total >= 80) $grade = 'A';
            elseif ($total >= 70) $grade = 'B+';
            elseif ($total >= 60) $grade = 'B';
            elseif ($total >= 50) $grade = 'C';
            elseif ($total >= 40) $grade = 'D';
            else $grade = 'F';
        } else {
            $grade = $row['grade'];
        }
        
        $results[] = [
            'subject_id' => $row['subject_id'],
            'subject_name' => $row['subject_name'],
            'ca1_score' => $ca1,
            'ca2_score' => $ca2,
            'ca3_score' => $ca3,
            'ca4_score' => $ca4,
            'exam_score' => $exam,
            'total_score' => $total,
            'grade' => $grade
        ];
    }

    // Calculate student statistics
    $total_subjects = count($results);
    $total_score = 0;
    $max_possible = $total_subjects * 100;
    
    // Function to get term score for average calculation
    function getTermScoreSimple($student_id, $subject_id, $academic_year, $term_order, $conn) {
        $query = "SELECT er.total_score 
                  FROM exam_results er
                  JOIN terms t ON er.term_id = t.id
                  WHERE er.student_id = ? 
                  AND er.subject_id = ?
                  AND t.academic_year = ?
                  AND t.term_order = ?
                  LIMIT 1";
        
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, 'iisi', $student_id, $subject_id, $academic_year, $term_order);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($result && mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result);
            $score = $row['total_score'] ?? 0;
            return is_numeric($score) && $score > 0 ? number_format($score, 1) : '0.0';
        }
        
        return '0.0';
    }
    
    $subject_averages = [];
    $overall_total_average = 0;
    
    foreach ($results as $result) {
        $subject_id = $result['subject_id'];
        $current_term_score = $result['total_score'];
        
        if ($current_term_order == 3) {
            $first_term_score = getTermScoreSimple($student_id, $subject_id, $academic_year, 1, $conn);
            $second_term_score = getTermScoreSimple($student_id, $subject_id, $academic_year, 2, $conn);
            
            $term_count = 0;
            $term_total = 0;
            
            if (is_numeric($first_term_score) && floatval($first_term_score) > 0) {
                $term_total += floatval($first_term_score);
                $term_count++;
            }
            
            if (is_numeric($second_term_score) && floatval($second_term_score) > 0) {
                $term_total += floatval($second_term_score);
                $term_count++;
            }
            
            if ($current_term_score > 0) {
                $term_total += floatval($current_term_score);
                $term_count++;
            }
            
            if ($term_count > 0) {
                $average_score = round($term_total / $term_count, 2);
                $subject_averages[$subject_id] = $average_score;
                $overall_total_average += $average_score;
                $total_score += $average_score;
            } else {
                $subject_averages[$subject_id] = 0;
                $total_score += $current_term_score;
            }
        } else {
            $total_score += $current_term_score;
        }
    }
    
    $average_score = $total_subjects > 0 ? round($total_score / $total_subjects, 2) : 0;
    $percentage = $max_possible > 0 ? round(($total_score / $max_possible) * 100, 2) : 0;

    // Determine overall performance
    if ($average_score >= 90) {
        $overall_performance = 'Excellent';
    } elseif ($average_score >= 80) {
        $overall_performance = 'Very Good';
    } elseif ($average_score >= 70) {
        $overall_performance = 'Good';
    } elseif ($average_score >= 60) {
        $overall_performance = 'Fair';
    } else {
        $overall_performance = 'Needs Improvement';
    }

    // Get current date
    $current_date = date('d/m/Y');

    // Determine term text
    $term_text = '';
    if ($current_term_order == 1) {
        $term_text = 'FIRST TERM';
    } elseif ($current_term_order == 2) {
        $term_text = 'SECOND TERM';
    } elseif ($current_term_order == 3) {
        $term_text = 'THIRD TERM';
    } else {
        $term_text = $term['term_name'] ?? 'TERM';
    }

    // Calculate age from date of birth
    $age = 'N/A';
    if (!empty($student['dob'])) {
        $dob = new DateTime($student['dob']);
        $today = new DateTime();
        $age_difference = $today->diff($dob);
        $age = $age_difference->y;
    }

    // Define affective traits array
    $affective_display = [
        'Punctuality' => $affective_traits['Punctuality'] ?? 0,
        'Regularity' => $affective_traits['Regularity'] ?? 0,
        'Attentiveness' => $affective_traits['Attentiveness'] ?? 0,
        'Politeness' => $affective_traits['Politeness'] ?? 0,
        'Honesty' => $affective_traits['Honesty'] ?? 0,
        'Neatness' => $affective_traits['Neatness'] ?? 0,
        'Perseverance' => $affective_traits['Perseverance'] ?? 0,
        'Self-Control' => $affective_traits['Self-Control'] ?? 0,
        'Cooperation' => $affective_traits['Cooperation'] ?? 0,
        'Leadership' => $affective_traits['Leadership'] ?? 0,
        'Responsibility' => $affective_traits['Responsibility'] ?? 0,
        'Initiative' => $affective_traits['Initiative'] ?? 0,
        'Respect for Property' => $affective_traits['Respect for Property'] ?? 0,
        'Obedience' => $affective_traits['Obedience'] ?? 0,
        'Courtesy' => $affective_traits['Courtesy'] ?? 0,
        'Empathy' => $affective_traits['Empathy'] ?? 0
    ];

    // Define psychomotor skills array
    $psychomotor_display = [
        'Handwriting' => $psychomotor_skills['Handwriting'] ?? 0,
        'Verbal Expression' => $psychomotor_skills['Verbal Expression'] ?? 0,
        'Practical Skills' => $psychomotor_skills['Practical Skills'] ?? 0,
        'Artistic Ability' => $psychomotor_skills['Artistic Ability'] ?? 0,
        'Physical Coordination' => $psychomotor_skills['Physical Coordination'] ?? 0,
        'Manual Dexterity' => $psychomotor_skills['Manual Dexterity'] ?? 0,
        'Sports Performance' => $psychomotor_skills['Sports Performance'] ?? 0,
        'Laboratory Skills' => $psychomotor_skills['Laboratory Skills'] ?? 0
    ];

    // Get class statistics
    function getBasicClassStats($class_id, $section_id, $term_id, $conn) {
        $stats = [
            'total_students' => 0,
            'average_score' => 0,
            'lowest_score' => 0,
            'highest_score' => 0,
            'passed_count' => 0,
            'failed_count' => 0,
            'total_score_sum' => 0,
            'student_count_with_results' => 0
        ];
        
        // Get total number of students
        $student_count_query = "SELECT COUNT(*) as total FROM students 
                               WHERE class = ? AND section = ? AND status = 'active'";
        $stmt = mysqli_prepare($conn, $student_count_query);
        mysqli_stmt_bind_param($stmt, 'ii', $class_id, $section_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $student_count = mysqli_fetch_assoc($result);
        $stats['total_students'] = $student_count['total'] ?? 0;
        
        if ($stats['total_students'] > 0) {
            // Get all students' average scores
            $scores_query = "SELECT 
                            s.id,
                            AVG(er.total_score) as avg_score
                            FROM students s
                            LEFT JOIN exam_results er ON s.id = er.student_id 
                            WHERE s.class = ? 
                            AND s.section = ? 
                            AND s.status = 'active'
                            AND er.term_id = ?
                            GROUP BY s.id
                            HAVING avg_score IS NOT NULL";
            
            $stmt2 = mysqli_prepare($conn, $scores_query);
            mysqli_stmt_bind_param($stmt2, 'iii', $class_id, $section_id, $term_id);
            mysqli_stmt_execute($stmt2);
            $scores_result = mysqli_stmt_get_result($stmt2);
            
            $scores = [];
            while ($row = mysqli_fetch_assoc($scores_result)) {
                $score = floatval($row['avg_score']);
                $scores[] = $score;
                $stats['total_score_sum'] += $score;
                $stats['student_count_with_results']++;
                
                if ($score >= 40) {
                    $stats['passed_count']++;
                } else {
                    $stats['failed_count']++;
                }
            }
            
            if (!empty($scores)) {
                $stats['average_score'] = round(array_sum($scores) / count($scores), 2);
                $stats['lowest_score'] = round(min($scores), 2);
                $stats['highest_score'] = round(max($scores), 2);
            }
        }
        
        return $stats;
    }
    
    // Get class statistics
    $class_stats = getBasicClassStats($student['class'], $student['section'], $term_id, $conn);
    
    // Get class teacher function
    function getClassTeacherSimple($section_id, $conn) {
        if (!$section_id) return 'Not Assigned';
        
        $section_query = "SHOW COLUMNS FROM sections";
        $section_result = mysqli_query($conn, $section_query);
        $has_teacher_field = false;
        $teacher_field_name = '';
        
        if ($section_result) {
            while ($column = mysqli_fetch_assoc($section_result)) {
                if (strpos($column['Field'], 'teacher') !== false) {
                    $has_teacher_field = true;
                    $teacher_field_name = $column['Field'];
                    break;
                }
            }
        }
        
        if ($has_teacher_field) {
            $query = "SELECT $teacher_field_name FROM sections WHERE id = ?";
            $stmt = mysqli_prepare($conn, $query);
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'i', $section_id);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                
                if ($result && mysqli_num_rows($result) > 0) {
                    $section = mysqli_fetch_assoc($result);
                    $teacher_id = $section[$teacher_field_name] ?? 0;
                    
                    if ($teacher_id > 0) {
                        $teacher_query = "SELECT full_name FROM users WHERE id = ? AND role = 'teacher' AND status = 'active'";
                        $teacher_stmt = mysqli_prepare($conn, $teacher_query);
                        if ($teacher_stmt) {
                            mysqli_stmt_bind_param($teacher_stmt, 'i', $teacher_id);
                            mysqli_stmt_execute($teacher_stmt);
                            $teacher_result = mysqli_stmt_get_result($teacher_stmt);
                            
                            if ($teacher_result && mysqli_num_rows($teacher_result) > 0) {
                                $teacher = mysqli_fetch_assoc($teacher_result);
                                return $teacher['full_name'];
                            }
                        }
                    }
                }
            }
        }
        
        $class_query = "SELECT c.class_teacher_id 
                        FROM sections s 
                        LEFT JOIN classes c ON s.class_id = c.id 
                        WHERE s.id = ?";
        $class_stmt = mysqli_prepare($conn, $class_query);
        if ($class_stmt) {
            mysqli_stmt_bind_param($class_stmt, 'i', $section_id);
            mysqli_stmt_execute($class_stmt);
            $class_result = mysqli_stmt_get_result($class_stmt);
            
            if ($class_result && mysqli_num_rows($class_result) > 0) {
                $class_data = mysqli_fetch_assoc($class_result);
                $class_teacher_id = $class_data['class_teacher_id'] ?? 0;
                
                if ($class_teacher_id > 0) {
                    $teacher_query = "SELECT full_name FROM users WHERE id = ? AND role = 'teacher' AND status = 'active'";
                    $teacher_stmt = mysqli_prepare($conn, $teacher_query);
                    if ($teacher_stmt) {
                        mysqli_stmt_bind_param($teacher_stmt, 'i', $class_teacher_id);
                        mysqli_stmt_execute($teacher_stmt);
                        $teacher_result = mysqli_stmt_get_result($teacher_stmt);
                        
                        if ($teacher_result && mysqli_num_rows($teacher_result) > 0) {
                            $teacher = mysqli_fetch_assoc($teacher_result);
                            return $teacher['full_name'];
                        }
                    }
                }
            }
        }
        
        $table_check = "SHOW TABLES LIKE 'section_teachers'";
        $table_result = mysqli_query($conn, $table_check);
        if ($table_result && mysqli_num_rows($table_result) > 0) {
            $section_teacher_query = "SELECT u.full_name 
                                      FROM section_teachers st 
                                      JOIN users u ON st.teacher_id = u.id 
                                      WHERE st.section_id = ? 
                                      AND u.role = 'teacher' 
                                      AND u.status = 'active'
                                      LIMIT 1";
            $section_teacher_stmt = mysqli_prepare($conn, $section_teacher_query);
            if ($section_teacher_stmt) {
                mysqli_stmt_bind_param($section_teacher_stmt, 'i', $section_id);
                mysqli_stmt_execute($section_teacher_stmt);
                $section_teacher_result = mysqli_stmt_get_result($section_teacher_stmt);
                
                if ($section_teacher_result && mysqli_num_rows($section_teacher_result) > 0) {
                    $teacher = mysqli_fetch_assoc($section_teacher_result);
                    return $teacher['full_name'];
                }
            }
        }
        
        $schedule_query = "SELECT DISTINCT u.full_name 
                           FROM class_schedules cs 
                           JOIN users u ON cs.teacher_id = u.id 
                           WHERE cs.section_id = ? 
                           AND u.role = 'teacher' 
                           AND u.status = 'active'
                           LIMIT 1";
        $schedule_stmt = mysqli_prepare($conn, $schedule_query);
        if ($schedule_stmt) {
            mysqli_stmt_bind_param($schedule_stmt, 'i', $section_id);
            mysqli_stmt_execute($schedule_stmt);
            $schedule_result = mysqli_stmt_get_result($schedule_stmt);
            
            if ($schedule_result && mysqli_num_rows($schedule_result) > 0) {
                $teacher = mysqli_fetch_assoc($schedule_result);
                return $teacher['full_name'];
            }
        }
        
        return 'Not Assigned';
    }
    
    // Get class teacher
    $class_teacher = getClassTeacherSimple($student['section'], $conn);

    // Start HTML output
    ob_clean();
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Student Report Card - <?php echo htmlspecialchars($student['full_name']); ?></title>
        <style>
            /* NUCLEAR APPROACH - FORCE EVERYTHING BLACK */
            * {
                color: #000000 !important;
                border-color: #000000 !important;
            }
            
            /* Force black text on ALL elements */
            body, div, span, p, td, th, tr, table, h1, h2, h3, h4, h5, h6, 
            .report-container, .report-container *, 
            .report-container *::before, .report-container *::after,
            .info-item, .info-label, .info-value,
            .performance-card, .performance-value, .performance-label,
            .stat-item, .stat-label, .stat-value,
            .attendance-item, .attendance-label, .attendance-value,
            .subject-name, .total-score,
            .comment-title, .comment-text,
            .signature-name, .signature-date,
            .note-text,
            .traits-section-title, .trait-label, .trait-value {
                color: #000000 !important;
            }
            
            /* Force all backgrounds to white except table headers */
            body, .report-container, 
            .info-item, .performance-card, .stat-item, 
            .attendance-item, .comment-box, .grading-key,
            .stamp-area, .traits-section-title, .trait-item,
            .subjects-table tbody tr td,
            .grading-key tbody tr td {
                background-color: #ffffff !important;
            }
            
            /* Table headers - keep black background with white text */
            .subjects-table th,
            .grading-key th {
                background-color: #000000 !important;
                color: #ffffff !important;
            }
            
            /* Basic layout styles */
            * { 
                margin: 0; 
                padding: 0; 
                box-sizing: border-box; 
            }
            
            body { 
                font-family: Arial, sans-serif; 
                background-color: #ffffff !important; 
                padding: 0 !important;
                margin: 0 !important;
                font-size: 10px;
                color: #000000 !important;
                line-height: 1.2;
            }
            
            .report-container {
                width: 210mm;
                min-height: 297mm;
                margin: 0 auto;
                background: white;
                position: relative;
                padding: 5mm;
                border: 1px solid #000;
            }
            
            /* Header Section */
            .header-section {
                display: flex;
                align-items: center;
                border-bottom: 3px solid #000;
                padding: 8px 0 12px 0;
                margin-bottom: 8px;
            }
            
            .logo-container {
                width: 70px;
                height: 70px;
                border: 1px solid #000;
                display: flex;
                align-items: center;
                justify-content: center;
                margin-right: 15px;
                background: white;
                flex-shrink: 0;
            }
            
            .logo-img {
                max-width: 100%;
                max-height: 100%;
                object-fit: contain;
            }
            
            .school-info {
                flex: 1;
                text-align: center;
            }
            
            .school-name {
                font-size: 16px;
                font-weight: bold;
                color: #000 !important;
                margin-bottom: 2px;
                letter-spacing: 0.5px;
                text-transform: uppercase;
            }
            
            .school-motto {
                font-size: 9px;
                font-weight: bold;
                margin-bottom: 2px;
                color: #000 !important;
            }
            
            .school-address {
                font-size: 8px;
                margin-bottom: 1px;
                color: #000 !important;
                line-height: 1.1;
            }
            
            .term-title {
                font-size: 11px;
                font-weight: bold;
                margin-top: 3px;
                color: #000 !important;
                text-transform: uppercase;
            }
            
            .photo-container {
                width: 80px;
                height: 100px;
                border: 1px solid #000;
                margin-left: 15px;
                display: flex;
                align-items: center;
                justify-content: center;
                overflow: hidden;
                background: white;
                flex-shrink: 0;
            }
            
            .photo-img {
                width: 100%;
                height: 100%;
                object-fit: cover;
            }
            
            /* Student Info Section */
            .student-info-grid {
                display: grid;
                grid-template-columns: repeat(4, 1fr);
                gap: 4px;
                margin-bottom: 8px;
            }
            
            .info-item {
                border: 1px solid #000;
                padding: 3px 5px;
                font-size: 9px;
                background: #ffffff !important;
            }
            
            .info-label {
                font-weight: bold;
                color: #000 !important;
            }
            
            .info-value {
                font-weight: bold;
                color: #000 !important;
            }
            
            /* Performance Summary */
            .performance-summary {
                display: flex;
                justify-content: space-between;
                margin: 8px 0;
                gap: 8px;
            }
            
            .performance-card {
                flex: 1;
                border: 1px solid #000;
                padding: 5px;
                text-align: center;
                background: #ffffff !important;
            }
            
            .performance-value {
                font-size: 14px;
                font-weight: bold;
                color: #000 !important;
            }
            
            .performance-label {
                font-size: 8px;
                color: #000 !important;
                margin-top: 2px;
            }
            
            /* Statistics Grid */
            .stats-grid {
                display: grid;
                grid-template-columns: repeat(3, 1fr);
                gap: 4px;
                margin: 8px 0;
            }
            
            .stat-item {
                border: 1px solid #000;
                padding: 3px 5px;
                font-size: 8px;
                display: flex;
                flex-direction: column;
                background: #ffffff !important;
            }
            
            .stat-label {
                color: #000 !important;
                margin-bottom: 1px;
            }
            
            .stat-value {
                font-weight: bold;
                color: #000 !important;
                text-align: center;
                font-size: 9px;
            }
            
            /* Class/Section Title */
            .section-title {
                margin: 8px 0;
                font-weight: bold;
                font-size: 9px;
                color: #000 !important;
                text-align: center;
            }
            
            /* Attendance Section */
            .attendance-section {
                display: flex;
                justify-content: space-between;
                margin: 8px 0;
                gap: 8px;
            }
            
            .attendance-item {
                flex: 1;
                border: 1px solid #000;
                padding: 4px 6px;
                text-align: center;
                background: #ffffff !important;
            }
            
            .attendance-label {
                font-weight: bold;
                font-size: 8px;
                color: #000 !important;
            }
            
            .attendance-value {
                font-weight: bold;
                font-size: 10px;
                color: #000 !important;
            }
            
            /* Subjects Table */
            .subjects-table {
                width: 100%;
                border-collapse: collapse;
                margin: 8px 0;
                font-size: 8px;
            }
            
            .subjects-table th {
                background-color: #000 !important;
                color: #fff !important;
                padding: 4px 3px;
                text-align: center;
                font-weight: bold;
                border: 1px solid #000;
            }
            
            .subjects-table td {
                border: 1px solid #000;
                padding: 3px;
                text-align: center;
                vertical-align: middle;
                color: #000 !important;
                background: #ffffff !important;
            }
            
            .subject-name {
                text-align: left;
                font-weight: bold;
                color: #000 !important;
            }
            
            .total-score {
                font-weight: bold;
                color: #000 !important;
            }
            
            /* Traits Grid */
            .traits-grid {
                display: grid;
                grid-template-columns: repeat(4, 1fr);
                gap: 4px;
                margin: 8px 0;
            }
            
            .trait-item {
                border: 1px solid #000;
                padding: 3px 5px;
                font-size: 8px;
                display: flex;
                flex-direction: column;
                background: #ffffff !important;
            }
            
            .trait-label {
                color: #000 !important;
                margin-bottom: 1px;
            }
            
            .trait-value {
                font-weight: bold;
                color: #000 !important;
                text-align: center;
                font-size: 9px;
            }
            
            .traits-section-title {
                font-weight: bold;
                font-size: 9px;
                color: #000 !important;
                text-align: center;
                margin: 10px 0 5px 0;
                grid-column: 1 / -1;
                background: #ffffff !important;
                padding: 4px;
                border: 1px solid #000;
            }
            
            /* Comments Section */
            .comments-section {
                display: flex;
                gap: 8px;
                margin: 8px 0;
            }
            
            .comment-box {
                flex: 1;
                border: 1px solid #000;
                padding: 5px;
                min-height: 50px;
                background: #ffffff !important;
            }
            
            .comment-title {
                font-weight: bold;
                color: #000 !important;
                margin-bottom: 3px;
                font-size: 9px;
            }
            
            .comment-text {
                font-size: 8px;
                line-height: 1.2;
                color: #000 !important;
            }
            
            /* Grading Key */
            .grading-key {
                margin-top: 10px;
                border: 1px solid #000;
                padding: 5px;
                font-size: 8px;
                background: #ffffff !important;
            }
            
            .grading-key table {
                width: 100%;
                border-collapse: collapse;
            }
            
            .grading-key th {
                background-color: #000 !important;
                color: #fff !important;
                padding: 3px;
                text-align: center;
                border: 1px solid #000;
                font-weight: bold;
            }
            
            .grading-key td {
                padding: 2px 3px;
                text-align: center;
                border: 1px solid #000;
                color: #000 !important;
                background: #ffffff !important;
            }
            
            /* Signatures */
            .signatures-section {
                display: flex;
                justify-content: space-between;
                margin-top: 15px;
                padding-top: 10px;
                border-top: 2px solid #000;
            }
            
            .signature-box {
                width: 30%;
                text-align: center;
            }
            
            .signature-line {
                width: 120px;
                border-top: 1px solid #000;
                margin: 20px auto 5px auto;
            }
            
            .signature-name {
                font-size: 9px;
                font-weight: bold;
                margin-top: 5px;
                color: #000 !important;
            }
            
            .signature-date {
                font-size: 8px;
                color: #000 !important;
            }
            
            .stamp-area {
                width: 100px;
                height: 50px;
                border: 1px solid #000;
                margin: 10px auto 5px auto;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 8px;
                color: #000 !important;
                background: #ffffff !important;
            }
            
            /* Note Text */
            .note-text {
                text-align: center;
                font-size: 8px;
                color: #000 !important;
                margin: 3px 0;
                font-style: italic;
            }
            
            /* Print Styles */
            @media print {
                body * {
                    visibility: hidden;
                    background: white !important;
                    color: black !important;
                }
                
                .report-container, .report-container * {
                    visibility: visible;
                    color: #000000 !important;
                }
                
                .report-container {
                    position: absolute;
                    left: 0;
                    top: 0;
                    width: 210mm;
                    min-height: 297mm;
                    margin: 0;
                    padding: 5mm;
                    border: none;
                    box-shadow: none;
                }
                
                .action-buttons {
                    display: none !important;
                }
                
                .subjects-table th,
                .grading-key th {
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                    background-color: #000000 !important;
                    color: white !important;
                }
                
                /* Force all text black in print */
                .report-container * {
                    color: #000000 !important;
                }
                
                @page {
                    margin: 5mm !important;
                    size: A4 portrait;
                }
            }
            
            /* Screen Styles */
            @media screen {
                body {
                    background-color: #f5f5f5;
                    padding: 20px;
                }
                
                .report-container {
                    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
                    border-radius: 5px;
                }
                
                .action-buttons {
                    text-align: center;
                    margin: 20px auto;
                    padding: 20px;
                    max-width: 210mm;
                }
                
                .print-btn, .back-btn {
                    background: #000;
                    color: white !important;
                    border: none;
                    padding: 10px 20px;
                    border-radius: 4px;
                    font-size: 12px;
                    font-weight: bold;
                    cursor: pointer;
                    margin: 0 10px;
                    display: inline-block;
                    text-decoration: none;
                }
                
                .back-btn {
                    background: #333;
                }
                
                .close-btn {
                    background: #ef4444;
                    color: white !important;
                    border: none;
                    padding: 10px 20px;
                    border-radius: 4px;
                    font-size: 12px;
                    font-weight: bold;
                    cursor: pointer;
                    margin: 0 10px;
                    display: inline-block;
                    text-decoration: none;
                }
            }
        </style>
    </head>
    <body>
        <div class="report-container">
            <!-- Header Section -->
            <div class="header-section">
                <div class="logo-container">
                    <?php if (!empty($logo_src)): ?>
                        <img src="<?php echo htmlspecialchars($logo_src); ?>" alt="School Logo" class="logo-img">
                    <?php else: ?>
                        <div style="font-size: 10px; text-align: center; color: #000000 !important;">🏫<br>School Logo</div>
                    <?php endif; ?>
                </div>
                <div class="school-info">
                    <div class="school-name"><?php echo htmlspecialchars($school_info['school_name']); ?></div>
                    <div class="school-motto"><?php echo htmlspecialchars($school_info['motto']); ?></div>
                    <div class="school-address"><?php echo htmlspecialchars($school_info['address']); ?></div>
                    <div class="school-address">Email: <?php echo htmlspecialchars($school_info['email']); ?></div>
                    <div class="term-title"><?php echo $term_text; ?> REPORT (<?php echo $academic_year; ?> SESSION)</div>
                </div>
                <div class="photo-container">
                    <?php if (!empty($photo_src)): ?>
                        <img src="<?php echo htmlspecialchars($photo_src); ?>" alt="Student Photo" class="photo-img">
                    <?php else: ?>
                        <div style="font-size: 18px; text-align: center; color: #000000 !important;">👤<br>Photo</div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Student Information -->
            <div class="student-info-grid">
                <div class="info-item">
                    <span class="info-label">Student Name:</span><br>
                    <span class="info-value"><?php echo htmlspecialchars($student['full_name']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Reg. No:</span><br>
                    <span class="info-value"><?php echo htmlspecialchars($student['student_id']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Class:</span><br>
                    <span class="info-value"><?php echo htmlspecialchars($student['class_name']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Section:</span><br>
                    <span class="info-value"><?php echo htmlspecialchars($student['section_name']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Roll No:</span><br>
                    <span class="info-value"><?php echo htmlspecialchars($student['roll_number']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Age:</span><br>
                    <span class="info-value"><?php echo $age; ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Term:</span><br>
                    <span class="info-value">
                        <?php 
                        if ($current_term_order == 1) {
                            echo 'FIRST TERM';
                        } elseif ($current_term_order == 2) {
                            echo 'SECOND TERM';
                        } elseif ($current_term_order == 3) {
                            echo 'THIRD TERM';
                        } else {
                            echo $term['term_name'] ?? 'TERM';
                        }
                        ?>
                    </span>
                </div>
                <div class="info-item">
                    <span class="info-label">Session:</span><br>
                    <span class="info-value"><?php echo $academic_year; ?></span>
                </div>
            </div>

            <!-- Performance Summary -->
            <div class="performance-summary">
                <div class="performance-card">
                    <div class="performance-value"><?php echo $total_subjects; ?></div>
                    <div class="performance-label">Subjects</div>
                </div>
                <div class="performance-card">
                    <div class="performance-value"><?php echo number_format($average_score, 1); ?></div>
                    <div class="performance-label">Average Score</div>
                </div>
                <div class="performance-card">
                    <div class="performance-value"><?php echo number_format($percentage, 1); ?>%</div>
                    <div class="performance-label">Percentage</div>
                </div>
                <div class="performance-card">
                    <div class="performance-value"><?php echo $overall_performance; ?></div>
                    <div class="performance-label">Performance</div>
                </div>
            </div>

            <!-- Statistics Section -->
            <div class="section-title">
                CLASS/SECTION STATISTICS
            </div>
            
            <?php
            // Calculate pass percentage
            $pass_percentage = ($class_stats['passed_count'] + $class_stats['failed_count'] > 0) ? 
                number_format(($class_stats['passed_count'] / ($class_stats['passed_count'] + $class_stats['failed_count'])) * 100, 1) : 0;
            ?>
            
            <div class="stats-grid">
                <div class="stat-item">
                    <span class="stat-label">Total Students in Section</span>
                    <span class="stat-value"><?php echo $class_stats['total_students']; ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Students with Results</span>
                    <span class="stat-value"><?php echo ($class_stats['passed_count'] + $class_stats['failed_count']); ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Section Average Score</span>
                    <span class="stat-value"><?php echo number_format($class_stats['average_score'], 1); ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Class Average Score</span>
                    <span class="stat-value"><?php echo number_format($class_stats['average_score'], 1); ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Highest Score in Section</span>
                    <span class="stat-value"><?php echo number_format($class_stats['highest_score'], 1); ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Lowest Score in Section</span>
                    <span class="stat-value"><?php echo number_format($class_stats['lowest_score'], 1); ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Students Passed (≥40%)</span>
                    <span class="stat-value"><?php echo $class_stats['passed_count']; ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Students Failed (<40%)</span>
                    <span class="stat-value"><?php echo $class_stats['failed_count']; ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Pass Percentage</span>
                    <span class="stat-value"><?php echo $pass_percentage; ?>%</span>
                </div>
            </div>

            <!-- Attendance and Class Teacher -->
            <div class="attendance-section">
                <div class="attendance-item">
                    <div class="attendance-label">School Days</div>
                    <div class="attendance-value"><?php echo $attendance['total_days']; ?></div>
                </div>
                <div class="attendance-item">
                    <div class="attendance-label">Days Present</div>
                    <div class="attendance-value"><?php echo $attendance['present_days']; ?></div>
                </div>
                <div class="attendance-item">
                    <div class="attendance-label">Days Absent</div>
                    <div class="attendance-value"><?php echo $attendance['absent_days']; ?></div>
                </div>
                <div class="attendance-item" style="flex: 2;">
                    <div class="attendance-label">Class Teacher</div>
                    <div style="font-weight: bold; font-size: 9px;"><?php echo htmlspecialchars($class_teacher); ?></div>
                </div>
            </div>

            <!-- Subjects Table -->
            <table class="subjects-table">
                <thead>
                    <tr>
                        <th width="20%">SUBJECT</th>
                        <th width="6%">CA1 (10)</th>
                        <th width="6%">CA2 (10)</th>
                        <th width="6%">PROJECT (5)</th>
                        <th width="6%">ORAL (5)</th>
                        <th width="7%">EXAM (70)</th>
                        <th width="7%">TOTAL</th>
                        <th width="6%">GRADE</th>
                        <?php if ($current_term_order == 2): ?>
                            <th width="6%">FIRST TERM</th>
                        <?php elseif ($current_term_order == 3): ?>
                            <th width="5%">FIRST TERM</th>
                            <th width="5%">SECOND TERM</th>
                        <?php endif; ?>
                        <th width="20%">REMARK</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($results as $index => $result): 
                        $row_bg = $index % 2 == 0 ? 'background-color: #ffffff !important;' : 'background-color: #ffffff !important;';
                        
                        $display_score = $result['total_score'];
                        $display_grade = $result['grade'];
                        
                        if ($current_term_order == 3 && isset($subject_averages[$result['subject_id']])) {
                            $average = $subject_averages[$result['subject_id']];
                            
                            if ($average >= 90) {
                                $display_grade = 'A+';
                                $remark = 'Excellent';
                            } elseif ($average >= 80) {
                                $display_grade = 'A';
                                $remark = 'Very Good';
                            } elseif ($average >= 70) {
                                $display_grade = 'B+';
                                $remark = 'Good';
                            } elseif ($average >= 60) {
                                $display_grade = 'B';
                                $remark = 'Fair';
                            } elseif ($average >= 50) {
                                $display_grade = 'C';
                                $remark = 'Average';
                            } elseif ($average >= 40) {
                                $display_grade = 'D';
                                $remark = 'Below Average';
                            } else {
                                $display_grade = 'F';
                                $remark = 'Needs Improvement';
                            }
                        } else {
                            if ($display_score >= 90) {
                                $remark = 'Excellent';
                            } elseif ($display_score >= 80) {
                                $remark = 'Very Good';
                            } elseif ($display_score >= 70) {
                                $remark = 'Good';
                            } elseif ($display_score >= 60) {
                                $remark = 'Fair';
                            } elseif ($display_score >= 50) {
                                $remark = 'Average';
                            } else {
                                $remark = 'Needs Improvement';
                            }
                        }
                        
                        $first_term_score = '-';
                        $second_term_score = '-';
                        
                        if ($current_term_order >= 2) {
                            $first_term_score_val = getTermScoreSimple($student_id, $result['subject_id'], $academic_year, 1, $conn);
                            $first_term_score = $first_term_score_val !== '0.0' ? $first_term_score_val : '-';
                        }
                        
                        if ($current_term_order == 3) {
                            $second_term_score_val = getTermScoreSimple($student_id, $result['subject_id'], $academic_year, 2, $conn);
                            $second_term_score = $second_term_score_val !== '0.0' ? $second_term_score_val : '-';
                        }
                    ?>
                        <tr style="<?php echo $row_bg; ?>">
                            <td class="subject-name"><?php echo htmlspecialchars($result['subject_name']); ?></td>
                            <td><?php echo number_format($result['ca1_score'], 1); ?></td>
                            <td><?php echo number_format($result['ca2_score'], 1); ?></td>
                            <td><?php echo number_format($result['ca3_score'], 1); ?></td>
                            <td><?php echo number_format($result['ca4_score'], 1); ?></td>
                            <td><?php echo number_format($result['exam_score'], 1); ?></td>
                            <?php if ($current_term_order == 3 && isset($subject_averages[$result['subject_id']])): ?>
                                <td class="total-score"><?php echo number_format($subject_averages[$result['subject_id']], 1); ?></td>
                            <?php else: ?>
                                <td class="total-score"><?php echo number_format($display_score, 1); ?></td>
                            <?php endif; ?>
                            <td style="font-weight: bold;"><?php echo $display_grade; ?></td>
                            <?php if ($current_term_order == 2): ?>
                                <td><?php echo $first_term_score; ?></td>
                            <?php elseif ($current_term_order == 3): ?>
                                <td><?php echo $first_term_score; ?></td>
                                <td><?php echo $second_term_score; ?></td>
                            <?php endif; ?>
                            <td><?php echo $remark; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <?php if ($current_term_order == 3): ?>
                <div class="note-text">
                    Note: For Third Term, TOTAL shows average of First Term, Second Term, and Third Term scores.
                </div>
            <?php endif; ?>

            <!-- Affective Traits Grid -->
            <div class="traits-grid">
                <div class="traits-section-title">AFFECTIVE TRAITS</div>
                <?php foreach ($affective_display as $trait => $rating): ?>
                    <div class="trait-item">
                        <span class="trait-label"><?php echo $trait; ?></span>
                        <span class="trait-value"><?php echo $rating; ?></span>
                    </div>
                <?php endforeach; ?>
                
                <div class="traits-section-title">PSYCHOMOTOR SKILLS</div>
                <?php foreach ($psychomotor_display as $skill => $rating): ?>
                    <div class="trait-item">
                        <span class="trait-label"><?php echo $skill; ?></span>
                        <span class="trait-value"><?php echo $rating; ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Comments Section -->
            <div class="comments-section">
                <div class="comment-box">
                    <div class="comment-title">Class Teacher's Comment:</div>
                    <div class="comment-text"><?php echo nl2br(htmlspecialchars($comments['teacher_comment'] ?: 'No comment provided.')); ?></div>
                </div>
                <div class="comment-box">
                    <div class="comment-title">Head Teacher's Comment:</div>
                    <div class="comment-text"><?php echo nl2br(htmlspecialchars($comments['headmaster_comment'] ?: 'No comment provided.')); ?></div>
                </div>
            </div>

            <!-- Grading Key -->
            <div class="grading-key">
                <table>
                    <tr>
                        <th colspan="2">GRADING KEY</th>
                    </tr>
                    <tr>
                        <td width="20%">5</td>
                        <td>Excellent</td>
                    </tr>
                    <tr>
                        <td>4</td>
                        <td>Very Good</td>
                    </tr>
                    <tr>
                        <td>3</td>
                        <td>Good</td>
                    </tr>
                    <tr>
                        <td>2</td>
                        <td>Fair</td>
                    </tr>
                    <tr>
                        <td>1</td>
                        <td>Poor</td>
                    </tr>
                </table>
            </div>

            <!-- Signatures -->
            <div class="signatures-section">
                <div class="signature-box">
                    <div class="signature-line"></div>
                    <div class="signature-name">Class Teacher's Signature</div>
                    <div class="signature-date">Date: <?php echo $current_date; ?></div>
                </div>
                
                <div class="signature-box">
                    <div class="stamp-area">SCHOOL STAMP</div>
                    <div class="signature-name">Official Stamp</div>
                </div>
                
                <div class="signature-box">
                    <div class="signature-line"></div>
                    <div class="signature-name">Head Teacher's Signature</div>
                    <div class="signature-date">Date: <?php echo $current_date; ?></div>
                </div>
            </div>
        </div>

        <!-- Action Buttons (for screen only) -->
        <div class="action-buttons">
            <button onclick="window.print()" class="print-btn">🖨️ Print Report</button>
            <button onclick="window.history.back()" class="back-btn">← Go Back</button>
            <button onclick="window.close()" class="close-btn">✕ Close Window</button>
        </div>

        <script>
            window.onbeforeprint = function() {
                document.querySelector(".action-buttons").style.display = "none";
            };
            window.onafterprint = function() {
                document.querySelector(".action-buttons").style.display = "block";
            };
        </script>
    </body>
    </html>
    <?php
    exit();
}

// ==============================
// ORIGINAL ADMIN FUNCTIONS
// ==============================
// Function to get class teacher based on section
function getClassTeacher($section_id, $conn) {
    if (!$section_id) return 'Not Assigned';
    
    $section_query = "SHOW COLUMNS FROM sections";
    $section_result = mysqli_query($conn, $section_query);
    $has_teacher_field = false;
    $teacher_field_name = '';
    
    if ($section_result) {
        while ($column = mysqli_fetch_assoc($section_result)) {
            if (strpos($column['Field'], 'teacher') !== false) {
                $has_teacher_field = true;
                $teacher_field_name = $column['Field'];
                break;
            }
        }
    }
    
    if ($has_teacher_field) {
        $query = "SELECT $teacher_field_name FROM sections WHERE id = ?";
        $stmt = mysqli_prepare($conn, $query);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $section_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            
            if ($result && mysqli_num_rows($result) > 0) {
                $section = mysqli_fetch_assoc($result);
                $teacher_id = $section[$teacher_field_name] ?? 0;
                
                if ($teacher_id > 0) {
                    $teacher_query = "SELECT full_name FROM users WHERE id = ? AND role = 'teacher' AND status = 'active'";
                    $teacher_stmt = mysqli_prepare($conn, $teacher_query);
                    if ($teacher_stmt) {
                        mysqli_stmt_bind_param($teacher_stmt, 'i', $teacher_id);
                        mysqli_stmt_execute($teacher_stmt);
                        $teacher_result = mysqli_stmt_get_result($teacher_stmt);
                        
                        if ($teacher_result && mysqli_num_rows($teacher_result) > 0) {
                            $teacher = mysqli_fetch_assoc($teacher_result);
                            return $teacher['full_name'];
                        }
                    }
                }
            }
        }
    }
    
    $class_query = "SELECT c.class_teacher_id 
                    FROM sections s 
                    LEFT JOIN classes c ON s.class_id = c.id 
                    WHERE s.id = ?";
    $class_stmt = mysqli_prepare($conn, $class_query);
    if ($class_stmt) {
        mysqli_stmt_bind_param($class_stmt, 'i', $section_id);
        mysqli_stmt_execute($class_stmt);
        $class_result = mysqli_stmt_get_result($class_stmt);
        
        if ($class_result && mysqli_num_rows($class_result) > 0) {
            $class_data = mysqli_fetch_assoc($class_result);
            $class_teacher_id = $class_data['class_teacher_id'] ?? 0;
            
            if ($class_teacher_id > 0) {
                $teacher_query = "SELECT full_name FROM users WHERE id = ? AND role = 'teacher' AND status = 'active'";
                $teacher_stmt = mysqli_prepare($conn, $teacher_query);
                if ($teacher_stmt) {
                    mysqli_stmt_bind_param($teacher_stmt, 'i', $class_teacher_id);
                    mysqli_stmt_execute($teacher_stmt);
                    $teacher_result = mysqli_stmt_get_result($teacher_stmt);
                    
                    if ($teacher_result && mysqli_num_rows($teacher_result) > 0) {
                        $teacher = mysqli_fetch_assoc($teacher_result);
                        return $teacher['full_name'];
                    }
                }
            }
        }
    }
    
    $table_check = "SHOW TABLES LIKE 'section_teachers'";
    $table_result = mysqli_query($conn, $table_check);
    if ($table_result && mysqli_num_rows($table_result) > 0) {
        $section_teacher_query = "SELECT u.full_name 
                                  FROM section_teachers st 
                                  JOIN users u ON st.teacher_id = u.id 
                                  WHERE st.section_id = ? 
                                  AND u.role = 'teacher' 
                                  AND u.status = 'active'
                                  LIMIT 1";
        $section_teacher_stmt = mysqli_prepare($conn, $section_teacher_query);
        if ($section_teacher_stmt) {
            mysqli_stmt_bind_param($section_teacher_stmt, 'i', $section_id);
            mysqli_stmt_execute($section_teacher_stmt);
            $section_teacher_result = mysqli_stmt_get_result($section_teacher_stmt);
            
            if ($section_teacher_result && mysqli_num_rows($section_teacher_result) > 0) {
                $teacher = mysqli_fetch_assoc($section_teacher_result);
                return $teacher['full_name'];
            }
        }
    }
    
    $schedule_query = "SELECT DISTINCT u.full_name 
                       FROM class_schedules cs 
                       JOIN users u ON cs.teacher_id = u.id 
                       WHERE cs.section_id = ? 
                       AND u.role = 'teacher' 
                       AND u.status = 'active'
                       LIMIT 1";
    $schedule_stmt = mysqli_prepare($conn, $schedule_query);
    if ($schedule_stmt) {
        mysqli_stmt_bind_param($schedule_stmt, 'i', $section_id);
        mysqli_stmt_execute($schedule_stmt);
        $schedule_result = mysqli_stmt_get_result($schedule_stmt);
        
        if ($schedule_result && mysqli_num_rows($schedule_result) > 0) {
            $teacher = mysqli_fetch_assoc($schedule_result);
            return $teacher['full_name'];
        }
    }
    
    $any_teacher_query = "SELECT DISTINCT u.full_name 
                          FROM class_schedules cs 
                          JOIN users u ON cs.teacher_id = u.id 
                          WHERE cs.section_id = ? 
                          AND u.role = 'teacher' 
                          AND u.status = 'active'
                          LIMIT 1";
    $any_teacher_stmt = mysqli_prepare($conn, $any_teacher_query);
    if ($any_teacher_stmt) {
        mysqli_stmt_bind_param($any_teacher_stmt, 'i', $section_id);
        mysqli_stmt_execute($any_teacher_stmt);
        $any_teacher_result = mysqli_stmt_get_result($any_teacher_stmt);
        
        if ($any_teacher_result && mysqli_num_rows($any_teacher_result) > 0) {
            $teacher = mysqli_fetch_assoc($any_teacher_result);
            return $teacher['full_name'];
        }
    }
    
    return 'Not Assigned';
}

// Function to get class statistics
function getClassStatistics($class_id, $section_id, $term_id, $conn) {
    $stats = [
        'total_students' => 0,
        'average_score' => 0,
        'lowest_score' => 0,
        'highest_score' => 0,
        'passed_count' => 0,
        'failed_count' => 0,
        'total_score_sum' => 0,
        'student_count_with_results' => 0
    ];
    
    // Get total number of students in the class/section
    $student_count_query = "SELECT COUNT(*) as total FROM students 
                           WHERE class = ? AND section = ? AND status = 'active'";
    $stmt = mysqli_prepare($conn, $student_count_query);
    mysqli_stmt_bind_param($stmt, 'ii', $class_id, $section_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $student_count = mysqli_fetch_assoc($result);
    $stats['total_students'] = $student_count['total'] ?? 0;
    
    if ($stats['total_students'] > 0) {
        // Get all students' average scores for this term
        $scores_query = "SELECT 
                        s.id,
                        s.full_name,
                        AVG(er.total_score) as avg_score
                        FROM students s
                        LEFT JOIN exam_results er ON s.id = er.student_id 
                        WHERE s.class = ? 
                        AND s.section = ? 
                        AND s.status = 'active'
                        AND er.term_id = ?
                        GROUP BY s.id
                        HAVING avg_score IS NOT NULL";
        
        $stmt2 = mysqli_prepare($conn, $scores_query);
        mysqli_stmt_bind_param($stmt2, 'iii', $class_id, $section_id, $term_id);
        mysqli_stmt_execute($stmt2);
        $scores_result = mysqli_stmt_get_result($stmt2);
        
        $scores = [];
        while ($row = mysqli_fetch_assoc($scores_result)) {
            $score = floatval($row['avg_score']);
            $scores[] = $score;
            $stats['total_score_sum'] += $score;
            $stats['student_count_with_results']++;
            
            if ($score >= 40) {
                $stats['passed_count']++;
            } else {
                $stats['failed_count']++;
            }
        }
        
        if (!empty($scores)) {
            $stats['average_score'] = round(array_sum($scores) / count($scores), 2);
            $stats['lowest_score'] = round(min($scores), 2);
            $stats['highest_score'] = round(max($scores), 2);
        }
    }
    
    return $stats;
}

// Function to get section average score
function getSectionAverage($section_id, $term_id, $conn) {
    $query = "SELECT 
              AVG(er.total_score) as section_average,
              COUNT(DISTINCT er.student_id) as student_count
              FROM exam_results er
              JOIN students s ON er.student_id = s.id
              WHERE s.section = ? 
              AND er.term_id = ?
              AND s.status = 'active'";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 'ii', $section_id, $term_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        return [
            'average' => round($row['section_average'] ?? 0, 2),
            'student_count' => $row['student_count'] ?? 0
        ];
    }
    
    return ['average' => 0, 'student_count' => 0];
}

// Function to get class average score
function getClassAverage($class_id, $term_id, $conn) {
    $query = "SELECT 
              AVG(er.total_score) as class_average,
              COUNT(DISTINCT er.student_id) as student_count
              FROM exam_results er
              JOIN students s ON er.student_id = s.id
              WHERE s.class = ? 
              AND er.term_id = ?
              AND s.status = 'active'";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 'ii', $class_id, $term_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        return [
            'average' => round($row['class_average'] ?? 0, 2),
            'student_count' => $row['student_count'] ?? 0
        ];
    }
    
    return ['average' => 0, 'student_count' => 0];
}

// Handle view action - SIMPLIFIED REPORT CARD
if (isset($_GET['action']) && $_GET['action'] == 'view' && 
    isset($_GET['student_id']) && intval($_GET['student_id']) > 0 && 
    isset($_GET['term_id']) && intval($_GET['term_id']) > 0) {
    
    generateSimpleReportCard(
        intval($_GET['student_id']),
        intval($_GET['term_id']),
        $conn,
        true
    );
    exit();
}

// Handle PDF download (keeping original)
if (isset($_GET['action']) && $_GET['action'] == 'download' && 
    isset($_GET['student_id']) && intval($_GET['student_id']) > 0 && 
    isset($_GET['term_id']) && intval($_GET['term_id']) > 0) {
    
    // ... Keep existing PDF download code ...
    // You can keep your original PDF generation code here
}

// Main page content
ob_clean();

// Initialize variables
$class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
$section_id = isset($_GET['section_id']) ? intval($_GET['section_id']) : 0;
$term_id = isset($_GET['term_id']) ? intval($_GET['term_id']) : 0;
$academic_year = isset($_GET['academic_year']) ? $_GET['academic_year'] : '';
$student_id = isset($_GET['student_id']) ? intval($_GET['student_id']) : 0;
$action = isset($_GET['action']) ? $_GET['action'] : '';
$success = '';
$error = '';

// Handle bulk actions
if (isset($_POST['bulk_action']) && isset($_POST['selected_students'])) {
    $selected_students = $_POST['selected_students'];
    $bulk_action = $_POST['bulk_action'];
    
    if (!empty($selected_students)) {
        $student_ids = implode(',', array_map('intval', $selected_students));
        
        if ($bulk_action == 'release') {
            $update_query = "UPDATE exam_results SET is_released = 1 
                             WHERE student_id IN ($student_ids) AND term_id = $term_id";
            $action_text = "released";
        } elseif ($bulk_action == 'unrelease') {
            $update_query = "UPDATE exam_results SET is_released = 0 
                             WHERE student_id IN ($student_ids) AND term_id = $term_id";
            $action_text = "unreleased";
        } elseif ($bulk_action == 'delete') {
            $update_query = "DELETE FROM exam_results 
                             WHERE student_id IN ($student_ids) AND term_id = $term_id";
            $action_text = "deleted";
        }
        
        if (isset($update_query)) {
            if (mysqli_query($conn, $update_query)) {
                $success = "Successfully $action_text results for " . count($selected_students) . " students.";
            } else {
                $error = "Error performing bulk action: " . mysqli_error($conn);
            }
        }
    } else {
        $error = "No students selected for bulk action.";
    }
}

// Handle individual actions
if ($action && $action != 'download' && $action != 'view' && $student_id > 0 && $term_id > 0) {
    if ($action == 'release') {
        $update_query = "UPDATE exam_results SET is_released = 1 
                         WHERE student_id = $student_id AND term_id = $term_id";
        $action_text = "released";
    } elseif ($action == 'unrelease') {
        $update_query = "UPDATE exam_results SET is_released = 0 
                         WHERE student_id = $student_id AND term_id = $term_id";
        $action_text = "unreleased";
    } elseif ($action == 'delete') {
        $update_query = "DELETE FROM exam_results 
                         WHERE student_id = $student_id AND term_id = $term_id";
        $action_text = "deleted";
    }
    
    if (isset($update_query)) {
        if (mysqli_query($conn, $update_query)) {
            $success = "Successfully $action_text results for the student.";
        } else {
            $error = "Error performing action: " . mysqli_error($conn);
        }
    }
}

// Fetch school information
$school_query = "SELECT * FROM school_info LIMIT 1";
$school_result = mysqli_query($conn, $school_query);
$school_info = mysqli_fetch_assoc($school_result);

if (!$school_info) {
    $school_info = [
        'school_name' => 'Adino Height School',
        'address' => '123 School Street, City, State',
        'phone' => '+1234567890',
        'email' => 'info@adinoheight.edu',
        'logo' => '',
        'motto' => 'Excellence in Education'
    ];
}

// Fetch all classes
$classes_query = "SELECT id, class_name FROM classes WHERE status = 'active' ORDER BY class_name";
$classes_result = mysqli_query($conn, $classes_query);

// Get distinct academic years from terms
$years_query = "SELECT DISTINCT academic_year FROM terms WHERE academic_year != '' ORDER BY academic_year DESC";
$years_result = mysqli_query($conn, $years_query);
$academic_years = [];
while ($year = mysqli_fetch_assoc($years_result)) {
    $academic_years[] = $year['academic_year'];
}

// Fetch terms based on selected academic year
$terms_query = "SELECT id, term_name, academic_year, start_date, end_date 
                FROM terms 
                WHERE 1=1";
if (!empty($academic_year)) {
    $terms_query .= " AND academic_year = '$academic_year'";
}
$terms_query .= " ORDER BY academic_year DESC, start_date DESC";
$terms_result = mysqli_query($conn, $terms_query);

// Fetch sections based on selected class
$sections = [];
if ($class_id > 0) {
    $sections_query = "SELECT id, section_name FROM sections WHERE class_id = $class_id AND status = 'active' ORDER BY section_name";
    $sections_result = mysqli_query($conn, $sections_query);
    while ($section = mysqli_fetch_assoc($sections_result)) {
        $sections[] = $section;
    }
}

// Fetch students based on selected class and section
$students = [];
if ($class_id > 0 && $section_id > 0) {
    $students_query = "SELECT DISTINCT s.id, s.student_id, s.full_name, s.roll_number, 
                              MAX(er.is_released) as result_released
                       FROM students s 
                       LEFT JOIN exam_results er ON s.id = er.student_id AND er.term_id = $term_id
                       WHERE s.class = $class_id AND s.section = $section_id AND s.status = 'active' 
                       GROUP BY s.id, s.student_id, s.full_name, s.roll_number
                       ORDER BY s.roll_number";
    $students_result = mysqli_query($conn, $students_query);
    while ($student = mysqli_fetch_assoc($students_result)) {
        $students[] = $student;
    }
}

// Get class, section, and term names for display
$class_name = '';
$section_name = '';
$term_name = '';

if ($class_id > 0) {
    $class_name_query = "SELECT class_name FROM classes WHERE id = $class_id";
    $class_name_result = mysqli_query($conn, $class_name_query);
    if ($class_name_result && mysqli_num_rows($class_name_result) > 0) {
        $class_name = mysqli_fetch_assoc($class_name_result)['class_name'];
    }
}

if ($section_id > 0) {
    $section_name_query = "SELECT section_name FROM sections WHERE id = $section_id";
    $section_name_result = mysqli_query($conn, $section_name_query);
    if ($section_name_result && mysqli_num_rows($section_name_result) > 0) {
        $section_name = mysqli_fetch_assoc($section_name_result)['section_name'];
    }
}

if ($term_id > 0) {
    $term_name_query = "SELECT term_name, academic_year FROM terms WHERE id = $term_id";
    $term_name_result = mysqli_query($conn, $term_name_query);
    if ($term_name_result && mysqli_num_rows($term_name_result) > 0) {
        $term_data = mysqli_fetch_assoc($term_name_result);
        $term_name = $term_data['term_name'] . ' - ' . $term_data['academic_year'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Results Management</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .dashboard-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            transition: all 0.3s ease;
        }
        
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            position: relative;
            transition: all 0.3s ease;
            border-left: 4px solid;
        }
        
        .stat-card.total { border-left-color: #3b82f6; }
        .stat-card.passed { border-left-color: #10b981; }
        .stat-card.failed { border-left-color: #ef4444; }
        .stat-card.average { border-left-color: #f59e0b; }
        
        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        
        .stat-icon.total { background: rgba(59, 130, 246, 0.1); color: #3b82f6; }
        .stat-icon.passed { background: rgba(16, 185, 129, 0.1); color: #10b981; }
        .stat-icon.failed { background: rgba(239, 68, 68, 0.1); color: #ef4444; }
        .stat-icon.average { background: rgba(245, 158, 11, 0.1); color: #f59e0b; }
        
        .quick-action-card {
            transition: all 0.2s ease;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 1.25rem;
            text-align: center;
            background: white;
        }
        
        .quick-action-card:hover {
            border-color: #3b82f6;
            transform: translateY(-2px);
        }
        
        .gradient-text {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .result-status {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 500;
        }
        
        .status-released {
            background: #dcfce7;
            color: #166534;
        }
        
        .status-not-released {
            background: #fef3c7;
            color: #92400e;
        }
        
        .status-no-result {
            background: #f5f5f5;
            color: #6b7280;
        }
        
        .grade-a-plus { background: #059669; color: white; }
        .grade-a { background: #10b981; color: white; }
        .grade-b-plus { background: #34d399; color: white; }
        .grade-b { background: #60a5fa; color: white; }
        .grade-c { background: #f59e0b; color: white; }
        .grade-d { background: #f97316; color: white; }
        .grade-f { background: #ef4444; color: white; }
        
        .grade-badge {
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
        }
        
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        @keyframes fade-in-up {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .animate-fade-in-up {
            animation: fade-in-up 0.5s ease-out forwards;
        }
    </style>
</head>
<?php include 'include/header.php';?>
<body class="bg-gray-50">
    <main class="main">
        <div class="container mx-auto px-2 py-2">
            <!-- Header Section -->
            <div class="mb-8">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                    <div>
                        <h1 class="text-2xl md:text-3xl font-bold">Student Results Management</h1>
                        <p class="text-gray-600 mt-1">Manage and generate student term reports with class statistics</p>
                    </div>
                    <div class="flex items-center gap-4">
                        <div class="text-right hidden md:block">
                            <p class="text-sm text-gray-600"><?php echo date('l, F j, Y'); ?></p>
                            <p class="text-sm text-gray-600 font-medium" id="current-time"><?php echo date('H:i:s'); ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($class_id > 0 && $section_id > 0 && $term_id > 0 && !empty($students)): 
                // Get detailed statistics for the class
                $detailed_stats = getClassStatistics($class_id, $section_id, $term_id, $conn);
                $section_avg = getSectionAverage($section_id, $term_id, $conn);
                $class_avg = getClassAverage($class_id, $term_id, $conn);
                
                // Calculate basic stats for display
                $released_count = 0;
                $not_released_count = 0;
                $no_result_count = 0;
                
                foreach ($students as $student) {
                    if (is_null($student['result_released'])) {
                        $no_result_count++;
                    } elseif ($student['result_released'] == 1) {
                        $released_count++;
                    } else {
                        $not_released_count++;
                    }
                }
                
                $total_students = count($students);
                $average_score = $total_students > 0 ? round(($released_count / $total_students) * 100, 1) : 0;
            ?>
            
            <!-- Stats Overview -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
                <div class="stat-card total">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo $total_students; ?></h3>
                            <p class="text-gray-600 text-sm mt-1">Total Students</p>
                        </div>
                        <div class="stat-icon total">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-gray-100">
                        <div class="text-sm text-blue-600 flex items-center gap-1">
                            <i class="fas fa-chart-line"></i>
                            <span><?php echo $average_score; ?>% released</span>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card passed">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo $released_count; ?></h3>
                            <p class="text-gray-600 text-sm mt-1">Results Released</p>
                        </div>
                        <div class="stat-icon passed">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-gray-100">
                        <div class="text-sm text-green-600 flex items-center gap-1">
                            <i class="fas fa-file-pdf"></i>
                            <span>Ready for download</span>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card failed">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo $not_released_count; ?></h3>
                            <p class="text-gray-600 text-sm mt-1">Not Released</p>
                        </div>
                        <div class="stat-icon failed">
                            <i class="fas fa-times-circle"></i>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-gray-100">
                        <div class="text-sm text-red-600 flex items-center gap-1">
                            <i class="fas fa-exclamation-triangle"></i>
                            <span>Pending approval</span>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card average">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo $no_result_count; ?></h3>
                            <p class="text-gray-600 text-sm mt-1">No Results</p>
                        </div>
                        <div class="stat-icon average">
                            <i class="fas fa-user-slash"></i>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-gray-100">
                        <div class="text-sm text-yellow-600 flex items-center gap-1">
                            <i class="fas fa-hourglass-half"></i>
                            <span>Results missing</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Class Performance Overview -->
            <div class="mb-8">
                <div class="dashboard-card">
                    <div class="flex items-center justify-between mb-6">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-indigo-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-chart-line text-indigo-600"></i>
                            </div>
                            <div>
                                <h2 class="text-xl font-bold text-gray-800">Class Performance Statistics</h2>
                                <p class="text-gray-600 text-sm mt-1">
                                    Statistics for <?php echo $class_name . " - " . $section_name . " - " . $term_name; ?>
                                </p>
                            </div>
                        </div>
                        <div class="text-sm text-gray-600">
                            <i class="fas fa-info-circle mr-1"></i>
                            Based on <?php echo $detailed_stats['student_count_with_results']; ?> students with results
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div class="bg-gradient-to-r from-blue-50 to-indigo-50 p-4 rounded-lg border border-blue-100">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 bg-white rounded-lg flex items-center justify-center border border-blue-200">
                                    <i class="fas fa-users text-blue-600"></i>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">Total Students</p>
                                    <p class="text-2xl font-bold text-gray-800"><?php echo $detailed_stats['total_students']; ?></p>
                                    <p class="text-xs text-gray-500">In this section</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="bg-gradient-to-r from-green-50 to-emerald-50 p-4 rounded-lg border border-green-100">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 bg-white rounded-lg flex items-center justify-center border border-green-200">
                                    <i class="fas fa-chart-bar text-green-600"></i>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">Section Average</p>
                                    <p class="text-2xl font-bold text-gray-800"><?php echo number_format($section_avg['average'], 1); ?></p>
                                    <p class="text-xs text-gray-500">Score: <?php echo $section_avg['student_count']; ?> students</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="bg-gradient-to-r from-purple-50 to-violet-50 p-4 rounded-lg border border-purple-100">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 bg-white rounded-lg flex items-center justify-center border border-purple-200">
                                    <i class="fas fa-school text-purple-600"></i>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">Class Average</p>
                                    <p class="text-2xl font-bold text-gray-800"><?php echo number_format($class_avg['average'], 1); ?></p>
                                    <p class="text-xs text-gray-500">Score: <?php echo $class_avg['student_count']; ?> students</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="bg-gradient-to-r from-orange-50 to-amber-50 p-4 rounded-lg border border-orange-100">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 bg-white rounded-lg flex items-center justify-center border border-orange-200">
                                    <i class="fas fa-percentage text-orange-600"></i>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">Pass Percentage</p>
                                    <p class="text-2xl font-bold text-gray-800">
                                        <?php echo ($detailed_stats['passed_count'] + $detailed_stats['failed_count'] > 0) ? 
                                            number_format(($detailed_stats['passed_count'] / ($detailed_stats['passed_count'] + $detailed_stats['failed_count'])) * 100, 1) : 0; ?>%
                                    </p>
                                    <p class="text-xs text-gray-500"><?php echo $detailed_stats['passed_count']; ?> passed</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                        <div class="bg-gradient-to-r from-green-50 to-emerald-50 p-4 rounded-lg border border-green-100">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 bg-white rounded-lg flex items-center justify-center border border-green-200">
                                        <i class="fas fa-arrow-up text-green-600"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-600">Highest Score</p>
                                        <p class="text-2xl font-bold text-gray-800"><?php echo number_format($detailed_stats['highest_score'], 1); ?></p>
                                    </div>
                                </div>
                                <div class="text-green-600">
                                    <i class="fas fa-trophy text-2xl"></i>
                                </div>
                            </div>
                        </div>
                        
                        <div class="bg-gradient-to-r from-red-50 to-rose-50 p-4 rounded-lg border border-red-100">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 bg-white rounded-lg flex items-center justify-center border border-red-200">
                                        <i class="fas fa-arrow-down text-red-600"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-600">Lowest Score</p>
                                        <p class="text-2xl font-bold text-gray-800"><?php echo number_format($detailed_stats['lowest_score'], 1); ?></p>
                                    </div>
                                </div>
                                <div class="text-red-600">
                                    <i class="fas fa-exclamation-circle text-2xl"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Main Content Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
                <!-- Left Column -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Filter Section -->
                    <div class="dashboard-card">
                        <div class="flex items-center justify-between mb-6">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-filter text-blue-600"></i>
                                </div>
                                <h2 class="text-xl font-bold text-gray-800 gradient-text">Filter Results</h2>
                            </div>
                        </div>
                        
                        <!-- Messages -->
                        <?php if (!empty($success)): ?>
                        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                            <i class="fas fa-check-circle mr-2"></i><?php echo $success; ?>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($error)): ?>
                        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                            <i class="fas fa-exclamation-triangle mr-2"></i><?php echo $error; ?>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Filter Form -->
                        <form id="filter-form" method="GET" action="" class="space-y-4">
                            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        <i class="fas fa-calendar-alt mr-1"></i> Academic Year
                                    </label>
                                    <select name="academic_year" 
                                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                        <option value="">All Years</option>
                                        <?php foreach ($academic_years as $year): ?>
                                            <option value="<?php echo htmlspecialchars($year); ?>" <?php echo ($academic_year == $year) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($year); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        <i class="fas fa-school mr-1"></i> Select Class
                                    </label>
                                    <select name="class_id" id="class_filter" 
                                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" required>
                                        <option value="">Select Class</option>
                                        <?php 
                                        mysqli_data_seek($classes_result, 0);
                                        while ($class = mysqli_fetch_assoc($classes_result)): 
                                        ?>
                                            <option value="<?php echo $class['id']; ?>" <?php echo ($class_id == $class['id']) ? 'selected' : ''; ?>>
                                                <?php echo $class['class_name']; ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        <i class="fas fa-layer-group mr-1"></i> Select Section
                                    </label>
                                    <select name="section_id" id="section_filter" 
                                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" <?php echo ($class_id == 0) ? 'disabled' : ''; ?> required>
                                        <option value="">Select Section</option>
                                        <?php foreach ($sections as $section): ?>
                                            <option value="<?php echo $section['id']; ?>" <?php echo ($section_id == $section['id']) ? 'selected' : ''; ?>>
                                                <?php echo $section['section_name']; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        <i class="fas fa-graduation-cap mr-1"></i> Select Term
                                    </label>
                                    <select name="term_id" 
                                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" required>
                                        <option value="">Select Term</option>
                                        <?php 
                                        mysqli_data_seek($terms_result, 0);
                                        while ($term = mysqli_fetch_assoc($terms_result)): 
                                        ?>
                                            <option value="<?php echo $term['id']; ?>" <?php echo ($term_id == $term['id']) ? 'selected' : ''; ?>>
                                                <?php echo $term['term_name'] . ' - ' . $term['academic_year']; ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="flex justify-center mt-6 space-x-3">
                                <button type="submit" id="load-students-btn" 
                                        class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-8 py-3 rounded-lg font-medium flex items-center gap-2">
                                    <i class="fas fa-filter"></i> Load Students
                                </button>
                                <a href="result.php" 
                                   class="bg-gradient-to-r from-gray-600 to-slate-600 hover:from-gray-700 hover:to-slate-700 text-white px-8 py-3 rounded-lg font-medium flex items-center gap-2">
                                    <i class="fas fa-times"></i> Clear Filters
                                </a>
                            </div>
                        </form>
                    </div>

                    <!-- Students List -->
                    <?php if ($class_id > 0 && $section_id > 0 && $term_id > 0): ?>
                    <div class="dashboard-card">
                        <div class="flex items-center justify-between mb-6">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-users text-green-600"></i>
                                </div>
                                <div>
                                    <h2 class="text-xl font-bold text-gray-800">
                                        Students in <?php echo $class_name . " - " . $section_name . " - " . $term_name; ?>
                                    </h2>
                                    <p class="text-gray-600 text-sm mt-1">
                                        Select students and use bulk actions to manage results
                                    </p>
                                </div>
                            </div>
                            <div class="text-sm text-gray-600">
                                <i class="fas fa-info-circle mr-1"></i>
                                Total: <?php echo count($students); ?> students
                            </div>
                        </div>
                        
                        <?php if (!empty($students)): ?>
                        <form method="POST" action="" id="bulkForm">
                            <div class="flex items-center mb-4 space-x-2">
                                <select name="bulk_action" class="px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                                    <option value="">Select Action</option>
                                    <option value="release">Release Results</option>
                                    <option value="unrelease">Unrelease Results</option>
                                    <option value="delete">Delete Results</option>
                                </select>
                                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg" onclick="return confirmBulkAction()">
                                    Apply to Selected
                                </button>
                            </div>
                            
                            <div class="overflow-x-auto rounded-lg border border-gray-200">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="py-3 px-4 text-left w-12">
                                                <input type="checkbox" id="select_all" class="rounded">
                                            </th>
                                            <th class="py-3 px-4 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Roll No</th>
                                            <th class="py-3 px-4 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Student ID</th>
                                            <th class="py-3 px-4 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Name</th>
                                            <th class="py-3 px-4 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Status</th>
                                            <th class="py-3 px-4 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-200">
                                        <?php foreach ($students as $student): 
                                            $has_results = !is_null($student['result_released']);
                                            $status = $has_results ? ($student['result_released'] == 1 ? 'Released' : 'Not Released') : 'No Results';
                                            $status_class = $has_results ? ($student['result_released'] == 1 ? 'status-released' : 'status-not-released') : 'status-no-result';
                                        ?>
                                            <tr class="hover:bg-gray-50">
                                                <td class="py-3 px-4">
                                                    <input type="checkbox" name="selected_students[]" value="<?php echo $student['id']; ?>" class="student-checkbox rounded">
                                                </td>
                                                <td class="py-3 px-4 whitespace-nowrap">
                                                    <span class="text-sm font-medium text-gray-900"><?php echo $student['roll_number']; ?></span>
                                                </td>
                                                <td class="py-3 px-4 whitespace-nowrap">
                                                    <span class="text-sm text-gray-600"><?php echo $student['student_id']; ?></span>
                                                </td>
                                                <td class="py-3 px-4 whitespace-nowrap">
                                                    <div class="text-sm font-medium text-gray-900"><?php echo $student['full_name']; ?></div>
                                                </td>
                                                <td class="py-3 px-4 whitespace-nowrap">
                                                    <span class="result-status <?php echo $status_class; ?>">
                                                        <?php echo $status; ?>
                                                    </span>
                                                </td>
                                                <td class="py-3 px-4 whitespace-nowrap">
                                                    <div class="flex space-x-2">
                                                        <?php if ($has_results): ?>
                                                            <!-- VIEW BUTTON - Now shows simplified report card -->
                                                            <a href="result.php?action=view&student_id=<?php echo $student['id']; ?>&term_id=<?php echo $term_id; ?>" 
                                                               class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 rounded flex items-center">
                                                                <i class="fas fa-eye mr-1"></i> View
                                                            </a>
                                                            <a href="result.php?class_id=<?php echo $class_id; ?>&section_id=<?php echo $section_id; ?>&term_id=<?php echo $term_id; ?>&student_id=<?php echo $student['id']; ?>&action=download" 
                                                               class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 rounded flex items-center">
                                                                <i class="fas fa-download mr-1"></i> PDF
                                                            </a>
                                                            <?php if ($student['result_released'] == 1): ?>
                                                                <a href="result.php?class_id=<?php echo $class_id; ?>&section_id=<?php echo $section_id; ?>&term_id=<?php echo $term_id; ?>&student_id=<?php echo $student['id']; ?>&action=unrelease" 
                                                                   class="bg-yellow-600 hover:bg-yellow-700 text-white px-3 py-1 rounded flex items-center">
                                                                    <i class="fas fa-times-circle mr-1"></i> Unrelease
                                                                </a>
                                                            <?php else: ?>
                                                                <a href="result.php?class_id=<?php echo $class_id; ?>&section_id=<?php echo $section_id; ?>&term_id=<?php echo $term_id; ?>&student_id=<?php echo $student['id']; ?>&action=release" 
                                                                   class="bg-indigo-600 hover:bg-indigo-700 text-white px-3 py-1 rounded flex items-center">
                                                                    <i class="fas fa-check-circle mr-1"></i> Release
                                                                </a>
                                                            <?php endif; ?>
                                                            <a href="result.php?class_id=<?php echo $class_id; ?>&section_id=<?php echo $section_id; ?>&term_id=<?php echo $term_id; ?>&student_id=<?php echo $student['id']; ?>&action=delete" 
                                                               class="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded flex items-center"
                                                               onclick="return confirm('Are you sure you want to delete results for <?php echo $student['full_name']; ?>? This action cannot be undone.')">
                                                                <i class="fas fa-trash mr-1"></i> Delete
                                                            </a>
                                                        <?php else: ?>
                                                            <span class="text-gray-400 text-sm">No results available</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </form>
                        <?php else: ?>
                        <div class="text-center py-12 text-gray-500">
                            <i class="fas fa-user-graduate text-4xl mb-4 opacity-50"></i>
                            <p class="text-lg font-medium mb-2">No students found</p>
                            <p class="text-sm">There are no active students in this class and section</p>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php else: ?>
                    <div class="dashboard-card">
                        <div class="text-center py-12 text-gray-500">
                            <i class="fas fa-file-pdf text-4xl mb-4 opacity-50"></i>
                            <h3 class="text-lg font-medium mb-2">Please select filters</h3>
                            <p class="text-sm">Select class, section, and term to view student results and statistics</p>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Right Column - Quick Actions -->
                <div class="space-y-6">
                    <!-- Quick Actions -->
                    <div class="dashboard-card">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-bolt text-purple-600"></i>
                            </div>
                            <h3 class="text-lg font-semibold text-gray-800">Quick Actions</h3>
                        </div>
                        
                        <div class="grid grid-cols-2 gap-3">
                            <a href="add_score.php" class="quick-action-card group">
                                <div class="w-10 h-10 bg-blue-50 rounded-lg flex items-center justify-center mx-auto mb-3 group-hover:bg-blue-100 transition-colors">
                                    <i class="fas fa-plus-circle text-blue-600 text-lg"></i>
                                </div>
                                <p class="text-sm font-medium text-gray-800">Add Results</p>
                            </a>
                            
                            <a href="manage_exam.php" class="quick-action-card group">
                                <div class="w-10 h-10 bg-green-50 rounded-lg flex items-center justify-center mx-auto mb-3 group-hover:bg-green-100 transition-colors">
                                    <i class="fas fa-calendar-alt text-green-600 text-lg"></i>
                                </div>
                                <p class="text-sm font-medium text-gray-800">Manage Exams</p>
                            </a>
                            
                            <a href="result_report.php" class="quick-action-card group">
                                <div class="w-10 h-10 bg-orange-50 rounded-lg flex items-center justify-center mx-auto mb-3 group-hover:bg-orange-100 transition-colors">
                                    <i class="fas fa-chart-bar text-orange-600 text-lg"></i>
                                </div>
                                <p class="text-sm font-medium text-gray-800">Result Reports</p>
                            </a>
                            
                            <?php if ($class_id > 0 && $section_id > 0 && $term_id > 0): ?>
                            <a href="export_results.php?term_id=<?php echo (int)$term_id; ?>&class_id=<?php echo (int)$class_id; ?>&section_id=<?php echo (int)$section_id; ?>"
                               class="quick-action-card group">
                                <div class="w-10 h-10 bg-red-50 rounded-lg flex items-center justify-center mx-auto mb-3 group-hover:bg-red-100 transition-colors">
                                    <i class="fas fa-file-excel text-red-600 text-lg"></i>
                                </div>
                                <p class="text-sm font-medium text-gray-800">Export Results</p>
                            </a>
                            <?php else: ?>
                            <a href="#" class="quick-action-card group disabled" onclick="showMessage('❌ Please select term, class, and section first', 'error'); return false;">
                                <div class="w-10 h-10 bg-gray-100 rounded-lg flex items-center justify-center mx-auto mb-3">
                                    <i class="fas fa-file-excel text-gray-400 text-lg"></i>
                                </div>
                                <p class="text-sm font-medium text-gray-400">Export Results</p>
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Grading Legend -->
                    <div class="dashboard-card">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-10 h-10 bg-indigo-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-graduation-cap text-indigo-600"></i>
                            </div>
                            <h3 class="text-lg font-semibold text-gray-800">Grading System</h3>
                        </div>
                        
                        <div class="space-y-2">
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-600">90-100%</span>
                                <span class="grade-badge grade-a-plus">A+</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-600">80-89%</span>
                                <span class="grade-badge grade-a">A</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-600">70-79%</span>
                                <span class="grade-badge grade-b-plus">B+</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-600">60-69%</span>
                                <span class="grade-badge grade-b">B</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-600">50-59%</span>
                                <span class="grade-badge grade-c">C</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-600">40-49%</span>
                                <span class="grade-badge grade-d">D</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-600">Below 40%</span>
                                <span class="grade-badge grade-f">F</span>
                            </div>
                        </div>
                    </div>

                    <!-- Status Legend -->
                    <div class="dashboard-card">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-10 h-10 bg-yellow-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-info-circle text-yellow-600"></i>
                            </div>
                            <h3 class="text-lg font-semibold text-gray-800">Status Legend</h3>
                        </div>
                        
                        <div class="space-y-3">
                            <div class="flex items-center gap-2">
                                <span class="result-status status-released">Released</span>
                                <span class="text-sm text-gray-600">Results available for download</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="result-status status-not-released">Not Released</span>
                                <span class="text-sm text-gray-600">Pending approval/release</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="result-status status-no-result">No Results</span>
                                <span class="text-sm text-gray-600">Results not entered yet</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- JavaScript -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
    $(document).ready(function() {
        console.log('Results system initialized');
        
        updateCurrentTime();
        setInterval(updateCurrentTime, 1000);
        
        initializeSections();
        animateCards();
    });
    
    function updateCurrentTime() {
        const now = new Date();
        const timeString = now.toLocaleTimeString('en-US', { 
            hour12: false,
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit'
        });
        $('#current-time').text(timeString);
    }
    
    function showMessage(message, type = 'success') {
        console.log(`[${type.toUpperCase()}] ${message}`);
        alert(message);
    }
    
    function animateCards() {
        const statCards = $('.stat-card');
        statCards.each((index, card) => {
            $(card).css('animation-delay', `${index * 0.1}s`);
            $(card).addClass('animate-fade-in-up');
        });
    }
    
    function initializeSections() {
        const classFilter = $('#class_filter');
        if (classFilter.val()) {
            loadSections(classFilter.val());
        }
    }
    
    $(document).on('change', '#class_filter', function() {
        const classId = $(this).val();
        loadSections(classId);
    });
    
    function loadSections(classId) {
        const sectionFilter = $('#section_filter');
        
        if (!classId) {
            sectionFilter.prop('disabled', true).html('<option value="">Select Section</option>');
            return;
        }
        
        sectionFilter.prop('disabled', false);
        sectionFilter.html('<option value="">Loading sections...</option>');
        
        $.ajax({
            url: 'get_sectionss.php',
            type: 'GET',
            data: { class_id: classId },
            dataType: 'json',
            success: function(sections) {
                console.log('Sections loaded successfully:', sections);
                let options = '<option value="">Select Section</option>';
                
                if (sections && sections.length > 0) {
                    sections.forEach(section => {
                        options += `<option value="${section.id}">${section.section_name}</option>`;
                    });
                } else {
                    options = '<option value="">No sections found</option>';
                }
                
                sectionFilter.html(options);
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', error);
                sectionFilter.html('<option value="">Error loading sections</option>');
                
                let errorMsg = 'Error loading sections. ';
                if (xhr.status === 404) {
                    errorMsg += 'File not found (404). Check if get_sections.php exists.';
                } else if (xhr.status === 500) {
                    errorMsg += 'Server error (500). Check PHP error logs.';
                }
                
                const errorDiv = $('<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4"></div>');
                errorDiv.html(`<strong>Error:</strong> ${errorMsg}`);
                errorDiv.insertBefore('#filter-form');
                
                setTimeout(() => errorDiv.remove(), 5000);
            }
        });
    }
    
    $(document).on('change', 'select[name="academic_year"]', function() {
        $(this).closest('form').submit();
    });
    
    $(document).on('change', '#select_all', function() {
        const checkboxes = $('.student-checkbox');
        checkboxes.prop('checked', $(this).prop('checked'));
    });
    
    function confirmBulkAction() {
        const form = $('#bulkForm');
        const actionSelect = form.find('select[name="bulk_action"]');
        const checkboxes = form.find('.student-checkbox:checked');
        
        if (actionSelect.val() === '') {
            alert('Please select a bulk action');
            return false;
        }
        
        if (checkboxes.length === 0) {
            alert('Please select at least one student');
            return false;
        }
        
        let actionText = '';
        switch(actionSelect.val()) {
            case 'release':
                actionText = 'release results';
                break;
            case 'unrelease':
                actionText = 'unrelease results';
                break;
            case 'delete':
                actionText = 'delete results';
                break;
        }
        
        return confirm(`Are you sure you want to ${actionText} for ${checkboxes.length} selected student(s)?`);
    }
    
    $(document).on('submit', '#filter-form', function() {
        const btn = $('#load-students-btn');
        const originalText = btn.html();
        btn.html('<span class="loading mr-2"></span> Loading...').prop('disabled', true);
        
        setTimeout(() => {
            btn.html(originalText).prop('disabled', false);
        }, 3000);
    });
    </script>
</body>
</html>
<?php include 'include/footer.php'; ?>