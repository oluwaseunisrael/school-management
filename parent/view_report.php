<?php
session_start();
include '../config/conn.php';

// Check if user is logged in as parent
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'parent') {
    die("Access denied. Please login as parent.");
}

$parent_id = $_SESSION['user_id'];
$requested_student_id = isset($_GET['student_id']) ? intval($_GET['student_id']) : 0;
$term_id = isset($_GET['term_id']) ? intval($_GET['term_id']) : 0;

// Verify the student belongs to this parent
$verify_query = "SELECT s.id FROM students s WHERE s.id = ? AND s.parent_id = ? AND s.status = 'active'";
$verify_stmt = $conn->prepare($verify_query);
$verify_stmt->bind_param("ii", $requested_student_id, $parent_id);
$verify_stmt->execute();
$verify_result = $verify_stmt->get_result();

if (!$verify_result || $verify_result->num_rows === 0) {
    die("Access denied. Student not found or doesn't belong to you.");
}

// Verify the student has access to this term's results
$access_query = "SELECT COUNT(*) as has_access 
                 FROM exam_results er
                 WHERE er.student_id = ? 
                 AND er.term_id = ?
                 AND er.is_released = 1";
$access_stmt = $conn->prepare($access_query);
$access_stmt->bind_param("ii", $requested_student_id, $term_id);
$access_stmt->execute();
$access_result = $access_stmt->get_result();
$access = $access_result->fetch_assoc();

if (!$access || $access['has_access'] == 0) {
    die("Access denied. Results are not available or not released yet.");
}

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
mysqli_stmt_bind_param($student_stmt, 'i', $requested_student_id);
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

// Get student photo
$student_photo = $student['photo'] ?? '';

// Get attendance
$attendance_query = "SELECT 
                     COUNT(*) as total_days,
                     SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
                     SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days
                     FROM attendance 
                     WHERE student_id = ? AND term_id = ?";
$attendance_stmt = mysqli_prepare($conn, $attendance_query);
mysqli_stmt_bind_param($attendance_stmt, 'ii', $requested_student_id, $term_id);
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
mysqli_stmt_bind_param($trait_stmt, 'iiii', $requested_student_id, $student['class'], $student['section'], $term_id);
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
mysqli_stmt_bind_param($results_stmt, 'iiii', $requested_student_id, $term_id, $student['class'], $student['section']);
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

// Function to get term score
function getTermScore($student_id, $subject_id, $academic_year, $term_order, $conn) {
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

// Function to get class teacher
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

// Get class statistics
$class_stats = getClassStatistics($student['class'], $student['section'], $term_id, $conn);
$section_stats = getSectionAverage($student['section'], $term_id, $conn);
$class_average_stats = getClassAverage($student['class'], $term_id, $conn);

// Get class teacher
$class_teacher = getClassTeacher($student['section'], $conn);

// Calculate student statistics
$total_subjects = count($results);
$total_score = 0;
$max_possible = $total_subjects * 100;

$subject_averages = [];
$overall_total_average = 0;

foreach ($results as $result) {
    $subject_id = $result['subject_id'];
    $current_term_score = $result['total_score'];
    
    if ($current_term_order == 3) {
        $first_term_score = getTermScore($requested_student_id, $subject_id, $academic_year, 1, $conn);
        $second_term_score = getTermScore($requested_student_id, $subject_id, $academic_year, 2, $conn);
        
        $term_count = 0;
        $term_total = 0;
        
        if (is_numeric($first_term_score) && $first_term_score > 0) {
            $term_total += floatval($first_term_score);
            $term_count++;
        }
        
        if (is_numeric($second_term_score) && $second_term_score > 0) {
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
    $performance_color = '#059669';
} elseif ($average_score >= 80) {
    $overall_performance = 'Very Good';
    $performance_color = '#10b981';
} elseif ($average_score >= 70) {
    $overall_performance = 'Good';
    $performance_color = '#3b82f6';
} elseif ($average_score >= 60) {
    $overall_performance = 'Fair';
    $performance_color = '#f59e0b';
} else {
    $overall_performance = 'Needs Improvement';
    $performance_color = '#ef4444';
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

// Get image paths
$logo_src = '';
$photo_src = '';

// School Logo
if (!empty($school_info['logo'])) {
    $logo_paths = [
        '../uploads/' . $school_info['logo'],
        'uploads/' . $school_info['logo'],
        '../../uploads/' . $school_info['logo']
    ];
    
    foreach ($logo_paths as $path) {
        if (file_exists($path)) {
            $logo_src = $path;
            break;
        }
    }
}

// Student Photo
if (!empty($student_photo)) {
    $photo_paths = [
        '../uploads/student_photos/' . $student_photo,
        '../uploads/student_photo/' . $student_photo,
        '../uploads/' . $student_photo,
        'uploads/student_photos/' . $student_photo
    ];
    
    foreach ($photo_paths as $path) {
        if (file_exists($path)) {
            $photo_src = $path;
            break;
        }
    }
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Card - <?php echo htmlspecialchars($student['full_name']); ?></title>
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
            font-family: "Poppins", sans-serif; 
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
        
        /* EXTREME FORCE: Add this inline style to override everything */
        style {
            display: none;
        }
        
        /* Force all text nodes to be black */
        .report-container {
            --force-black: #000000;
        }
        
        .report-container * {
            color: var(--force-black) !important;
        }
    </style>
</head>
<body style="color: #000000 !important;">
    <div class="report-container" style="color: #000000 !important;">
        <!-- Header Section -->
        <div class="header-section">
            <div class="logo-container">
                <?php if ($logo_src): ?>
                    <img src="<?php echo htmlspecialchars($logo_src); ?>" alt="School Logo" class="logo-img">
                <?php else: ?>
                    <div style="font-size: 10px; text-align: center; color: #000000 !important;">🏫<br>School Logo</div>
                <?php endif; ?>
            </div>
            <div class="school-info">
                <div class="school-name" style="color: #000000 !important;"><?php echo htmlspecialchars($school_info['school_name']); ?></div>
                <div class="school-motto" style="color: #000000 !important;"><?php echo htmlspecialchars($school_info['motto']); ?></div>
                <div class="school-address" style="color: #000000 !important;"><?php echo htmlspecialchars($school_info['address']); ?></div>
                <div class="school-address" style="color: #000000 !important;">Email: <?php echo htmlspecialchars($school_info['email']); ?></div>
                <div class="term-title" style="color: #000000 !important;"><?php echo $term_text; ?> REPORT (<?php echo $academic_year; ?> SESSION)</div>
            </div>
            <div class="photo-container">
                <?php if ($photo_src): ?>
                    <img src="<?php echo htmlspecialchars($photo_src); ?>" alt="Student Photo" class="photo-img">
                <?php else: ?>
                    <div style="font-size: 18px; text-align: center; color: #000000 !important;">👤<br>Photo</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Student Information -->
        <div class="student-info-grid">
            <div class="info-item">
                <span class="info-label" style="color: #000000 !important;">Student Name:</span><br>
                <span class="info-value" style="color: #000000 !important;"><?php echo htmlspecialchars($student['full_name']); ?></span>
            </div>
            <div class="info-item">
                <span class="info-label" style="color: #000000 !important;">Reg. No:</span><br>
                <span class="info-value" style="color: #000000 !important;"><?php echo htmlspecialchars($student['student_id']); ?></span>
            </div>
            <div class="info-item">
                <span class="info-label" style="color: #000000 !important;">Class:</span><br>
                <span class="info-value" style="color: #000000 !important;"><?php echo htmlspecialchars($student['class_name']); ?></span>
            </div>
            <div class="info-item">
                <span class="info-label" style="color: #000000 !important;">Section:</span><br>
                <span class="info-value" style="color: #000000 !important;"><?php echo htmlspecialchars($student['section_name']); ?></span>
            </div>
            <div class="info-item">
                <span class="info-label" style="color: #000000 !important;">Roll No:</span><br>
                <span class="info-value" style="color: #000000 !important;"><?php echo htmlspecialchars($student['roll_number']); ?></span>
            </div>
            <div class="info-item">
                <span class="info-label" style="color: #000000 !important;">Age:</span><br>
                <span class="info-value" style="color: #000000 !important;"><?php echo $age; ?></span>
            </div>
            <div class="info-item">
                <span class="info-label" style="color: #000000 !important;">Term:</span><br>
                <span class="info-value" style="color: #000000 !important;">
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
                <span class="info-label" style="color: #000000 !important;">Session:</span><br>
                <span class="info-value" style="color: #000000 !important;"><?php echo $academic_year; ?></span>
            </div>
        </div>

        <!-- Performance Summary -->
        <div class="performance-summary">
            <div class="performance-card">
                <div class="performance-value" style="color: #000000 !important;"><?php echo $total_subjects; ?></div>
                <div class="performance-label" style="color: #000000 !important;">Subjects</div>
            </div>
            <div class="performance-card">
                <div class="performance-value" style="color: #000000 !important;"><?php echo number_format($average_score, 1); ?></div>
                <div class="performance-label" style="color: #000000 !important;">Average Score</div>
            </div>
            <div class="performance-card">
                <div class="performance-value" style="color: #000000 !important;"><?php echo number_format($percentage, 1); ?>%</div>
                <div class="performance-label" style="color: #000000 !important;">Percentage</div>
            </div>
            <div class="performance-card">
                <div class="performance-value" style="color: #000000 !important;"><?php echo $overall_performance; ?></div>
                <div class="performance-label" style="color: #000000 !important;">Performance</div>
            </div>
        </div>

        <!-- Class Statistics - 3 items per row -->
        <div class="section-title" style="color: #000000 !important;">
            CLASS/SECTION STATISTICS
        </div>
        <div class="stats-grid">
            <?php 
            $stat_items = [
                ['Total Students in Section', $class_stats['total_students']],
                ['Students with Results', ($class_stats['passed_count'] + $class_stats['failed_count'])],
                ['Section Average Score', number_format($section_stats['average'], 1)],
                ['Class Average Score', number_format($class_average_stats['average'], 1)],
                ['Highest Score in Section', number_format($class_stats['highest_score'], 1)],
                ['Lowest Score in Section', number_format($class_stats['lowest_score'], 1)],
                ['Students Passed (≥40%)', $class_stats['passed_count']],
                ['Students Failed (<40%)', $class_stats['failed_count']],
                ['Pass Percentage', ($class_stats['passed_count'] + $class_stats['failed_count'] > 0 ? 
                    number_format(($class_stats['passed_count'] / ($class_stats['passed_count'] + $class_stats['failed_count'])) * 100, 1) : 0) . '%']
            ];
            
            foreach ($stat_items as $item):
            ?>
                <div class="stat-item">
                    <span class="stat-label" style="color: #000000 !important;"><?php echo $item[0]; ?></span>
                    <span class="stat-value" style="color: #000000 !important;"><?php echo $item[1]; ?></span>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Attendance and Class Teacher -->
        <div class="attendance-section">
            <div class="attendance-item">
                <div class="attendance-label" style="color: #000000 !important;">School Days</div>
                <div class="attendance-value" style="color: #000000 !important;"><?php echo $attendance['total_days']; ?></div>
            </div>
            <div class="attendance-item">
                <div class="attendance-label" style="color: #000000 !important;">Days Present</div>
                <div class="attendance-value" style="color: #000000 !important;"><?php echo $attendance['present_days']; ?></div>
            </div>
            <div class="attendance-item">
                <div class="attendance-label" style="color: #000000 !important;">Days Absent</div>
                <div class="attendance-value" style="color: #000000 !important;"><?php echo $attendance['absent_days']; ?></div>
            </div>
            <div class="attendance-item" style="flex: 2;">
                <div class="attendance-label" style="color: #000000 !important;">Class Teacher</div>
                <div style="font-weight: bold; font-size: 9px; color: #000000 !important;"><?php echo $class_teacher; ?></div>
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
                        $first_term_score = getTermScore($requested_student_id, $result['subject_id'], $academic_year, 1, $conn);
                    }
                    
                    if ($current_term_order == 3) {
                        $second_term_score = getTermScore($requested_student_id, $result['subject_id'], $academic_year, 2, $conn);
                    }
                ?>
                    <tr style="<?php echo $row_bg; ?>">
                        <td class="subject-name" style="color: #000000 !important;"><?php echo htmlspecialchars($result['subject_name']); ?></td>
                        <td style="color: #000000 !important;"><?php echo number_format($result['ca1_score'], 1); ?></td>
                        <td style="color: #000000 !important;"><?php echo number_format($result['ca2_score'], 1); ?></td>
                        <td style="color: #000000 !important;"><?php echo number_format($result['ca3_score'], 1); ?></td>
                        <td style="color: #000000 !important;"><?php echo number_format($result['ca4_score'], 1); ?></td>
                        <td style="color: #000000 !important;"><?php echo number_format($result['exam_score'], 1); ?></td>
                        <?php if ($current_term_order == 3 && isset($subject_averages[$result['subject_id']])): ?>
                            <td class="total-score" style="color: #000000 !important;"><?php echo number_format($subject_averages[$result['subject_id']], 1); ?></td>
                        <?php else: ?>
                            <td class="total-score" style="color: #000000 !important;"><?php echo number_format($display_score, 1); ?></td>
                        <?php endif; ?>
                        <td style="font-weight: bold; color: #000000 !important;"><?php echo $display_grade; ?></td>
                        <?php if ($current_term_order == 2): ?>
                            <td style="color: #000000 !important;"><?php echo $first_term_score; ?></td>
                        <?php elseif ($current_term_order == 3): ?>
                            <td style="color: #000000 !important;"><?php echo $first_term_score; ?></td>
                            <td style="color: #000000 !important;"><?php echo $second_term_score; ?></td>
                        <?php endif; ?>
                        <td style="color: #000000 !important;"><?php echo $remark; ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if ($current_term_order == 3): ?>
            <div class="note-text" style="color: #000000 !important;">
                Note: For Third Term, TOTAL shows average of First Term, Second Term, and Third Term scores.
            </div>
        <?php endif; ?>

        <!-- Affective Traits Grid - 4 items per row -->
        <div class="traits-grid">
            <div class="traits-section-title" style="color: #000000 !important;">AFFECTIVE TRAITS</div>
            <?php foreach ($affective_display as $trait => $rating): ?>
                <div class="trait-item">
                    <span class="trait-label" style="color: #000000 !important;"><?php echo $trait; ?></span>
                    <span class="trait-value" style="color: #000000 !important;"><?php echo $rating; ?></span>
                </div>
            <?php endforeach; ?>
            
            <div class="traits-section-title" style="color: #000000 !important;">PSYCHOMOTOR SKILLS</div>
            <?php foreach ($psychomotor_display as $skill => $rating): ?>
                <div class="trait-item">
                    <span class="trait-label" style="color: #000000 !important;"><?php echo $skill; ?></span>
                    <span class="trait-value" style="color: #000000 !important;"><?php echo $rating; ?></span>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Comments Section -->
        <div class="comments-section">
            <div class="comment-box">
                <div class="comment-title" style="color: #000000 !important;">Class Teacher's Comment:</div>
                <div class="comment-text" style="color: #000000 !important;"><?php echo nl2br(htmlspecialchars($comments['teacher_comment'] ?: 'No comment provided.')); ?></div>
            </div>
            <div class="comment-box">
                <div class="comment-title" style="color: #000000 !important;">Head Teacher's Comment:</div>
                <div class="comment-text" style="color: #000000 !important;"><?php echo nl2br(htmlspecialchars($comments['headmaster_comment'] ?: 'No comment provided.')); ?></div>
            </div>
        </div>

        <!-- Grading Key -->
        <div class="grading-key">
            <table>
                <tr>
                    <th colspan="2">GRADING KEY</th>
                </tr>
                <tr>
                    <td width="20%" style="color: #000000 !important;">5</td>
                    <td style="color: #000000 !important;">Excellent</td>
                </tr>
                <tr>
                    <td style="color: #000000 !important;">4</td>
                    <td style="color: #000000 !important;">Very Good</td>
                </tr>
                <tr>
                    <td style="color: #000000 !important;">3</td>
                    <td style="color: #000000 !important;">Good</td>
                </tr>
                <tr>
                    <td style="color: #000000 !important;">2</td>
                    <td style="color: #000000 !important;">Fair</td>
                </tr>
                <tr>
                    <td style="color: #000000 !important;">1</td>
                    <td style="color: #000000 !important;">Poor</td>
                </tr>
            </table>
        </div>

        <!-- Signatures -->
        <div class="signatures-section">
            <div class="signature-box">
                <div class="signature-line"></div>
                <div class="signature-name" style="color: #000000 !important;">Class Teacher's Signature</div>
                <div class="signature-date" style="color: #000000 !important;">Date: <?php echo $current_date; ?></div>
            </div>
            
            <div class="signature-box">
                <div class="stamp-area">SCHOOL STAMP</div>
                <div class="signature-name" style="color: #000000 !important;">Official Stamp</div>
            </div>
            
            <div class="signature-box">
                <div class="signature-line"></div>
                <div class="signature-name" style="color: #000000 !important;">Head Teacher's Signature</div>
                <div class="signature-date" style="color: #000000 !important;">Date: <?php echo $current_date; ?></div>
            </div>
        </div>
    </div>

    <!-- Action Buttons (for screen only) -->
    <div class="action-buttons">
        <button onclick="window.print()" class="print-btn">🖨️ Print Report</button>
        <a href="result.php?student_id=<?php echo $requested_student_id; ?>" class="back-btn">← Back to Results</a>
        <button onclick="window.close()" class="close-btn">✕ Close Window</button>
    </div>

    <script>
        // Force all text to black on page load
        document.addEventListener('DOMContentLoaded', function() {
            // Get all elements in the report container
            var allElements = document.querySelectorAll('.report-container, .report-container *');
            
            // Force black color on all elements
            allElements.forEach(function(element) {
                element.style.color = '#000000 !important';
                element.style.borderColor = '#000000 !important';
            });
            
            // Also force it on text nodes (if needed)
            document.body.style.color = '#000000 !important';
        });
        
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
$conn->close();
?>