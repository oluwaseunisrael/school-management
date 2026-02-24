<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
ob_start();

include '../config/conn.php';
include 'include/header.php';

// Check if logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Initialize variables
$class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
$section_id = isset($_GET['section_id']) ? intval($_GET['section_id']) : 0;
$term_id = isset($_GET['term_id']) ? intval($_GET['term_id']) : 0;
$subject_id = isset($_GET['subject_id']) ? intval($_GET['subject_id']) : 0;
$report_type = isset($_GET['report_type']) ? $_GET['report_type'] : 'class_summary';
$academic_year = isset($_GET['academic_year']) ? $_GET['academic_year'] : '';
$student_id = isset($_GET['student_id']) ? intval($_GET['student_id']) : 0;

// Get current term
$current_term_query = "SELECT id, term_name FROM terms WHERE status = 'active' ORDER BY start_date DESC LIMIT 1";
$current_term_result = mysqli_query($conn, $current_term_query);
$current_term = $current_term_result ? mysqli_fetch_assoc($current_term_result) : null;
$current_term_id = $current_term ? $current_term['id'] : 0;

// If no term selected, use current term
if ($term_id == 0 && $current_term_id > 0) {
    $term_id = $current_term_id;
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

// Fetch subjects
$subjects_query = "SELECT id, subject_name FROM subjects WHERE status = 'active' ORDER BY subject_name";
$subjects_result = mysqli_query($conn, $subjects_query);

// Fetch students for dropdown
$students = [];
if ($class_id > 0 && $section_id > 0) {
    $students_query = "SELECT id, student_id, full_name, roll_number 
                       FROM students 
                       WHERE class = $class_id AND section = $section_id AND status = 'active' 
                       ORDER BY roll_number";
    $students_result = mysqli_query($conn, $students_query);
    while ($student = mysqli_fetch_assoc($students_result)) {
        $students[] = $student;
    }
}

// Get class, section, and term names for display
$class_name = '';
$section_name = '';
$term_name = '';
$subject_name = '';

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

if ($subject_id > 0) {
    $subject_name_query = "SELECT subject_name FROM subjects WHERE id = $subject_id";
    $subject_name_result = mysqli_query($conn, $subject_name_query);
    if ($subject_name_result && mysqli_num_rows($subject_name_result) > 0) {
        $subject_name = mysqli_fetch_assoc($subject_name_result)['subject_name'];
    }
}

// Function to get grade distribution
function getGradeDistribution($conn, $class_id, $section_id, $term_id, $subject_id = 0) {
    $grades = [
        'A+' => ['count' => 0, 'percentage' => 0, 'min' => 90, 'max' => 100],
        'A' => ['count' => 0, 'percentage' => 0, 'min' => 80, 'max' => 89],
        'B+' => ['count' => 0, 'percentage' => 0, 'min' => 70, 'max' => 79],
        'B' => ['count' => 0, 'percentage' => 0, 'min' => 60, 'max' => 69],
        'C' => ['count' => 0, 'percentage' => 0, 'min' => 50, 'max' => 59],
        'D' => ['count' => 0, 'percentage' => 0, 'min' => 40, 'max' => 49],
        'F' => ['count' => 0, 'percentage' => 0, 'min' => 0, 'max' => 39]
    ];
    
    $total_students = 0;
    
    // Get all students in class/section
    $students_query = "SELECT id FROM students 
                       WHERE class = $class_id AND section = $section_id AND status = 'active'";
    $students_result = mysqli_query($conn, $students_query);
    $total_students = mysqli_num_rows($students_result);
    
    if ($total_students == 0) {
        return ['grades' => $grades, 'total_students' => 0];
    }
    
    if ($subject_id > 0) {
        // Subject-specific grades
        $grades_query = "SELECT er.student_id, er.total_score 
                         FROM exam_results er
                         WHERE er.class_id = $class_id 
                         AND er.section_id = $section_id 
                         AND er.term_id = $term_id
                         AND er.subject_id = $subject_id";
    } else {
        // Overall grades (average of all subjects)
        $grades_query = "SELECT er.student_id, AVG(er.total_score) as avg_score 
                         FROM exam_results er
                         WHERE er.class_id = $class_id 
                         AND er.section_id = $section_id 
                         AND er.term_id = $term_id
                         GROUP BY er.student_id";
    }
    
    $grades_result = mysqli_query($conn, $grades_query);
    
    while ($row = mysqli_fetch_assoc($grades_result)) {
        $score = $subject_id > 0 ? $row['total_score'] : $row['avg_score'];
        
        if ($score >= 90) {
            $grades['A+']['count']++;
        } elseif ($score >= 80) {
            $grades['A']['count']++;
        } elseif ($score >= 70) {
            $grades['B+']['count']++;
        } elseif ($score >= 60) {
            $grades['B']['count']++;
        } elseif ($score >= 50) {
            $grades['C']['count']++;
        } elseif ($score >= 40) {
            $grades['D']['count']++;
        } else {
            $grades['F']['count']++;
        }
    }
    
    // Calculate percentages
    foreach ($grades as $grade => $data) {
        $grades[$grade]['percentage'] = $total_students > 0 ? round(($data['count'] / $total_students) * 100, 2) : 0;
    }
    
    return ['grades' => $grades, 'total_students' => $total_students];
}

// Function to get class summary
function getClassSummary($conn, $class_id, $section_id, $term_id) {
    $summary = [
        'total_students' => 0,
        'students_with_results' => 0,
        'average_score' => 0,
        'highest_score' => 0,
        'lowest_score' => 100,
        'pass_count' => 0,
        'fail_count' => 0,
        'subject_stats' => []
    ];
    
    // Get total students
    $students_query = "SELECT COUNT(*) as total FROM students 
                       WHERE class = $class_id AND section = $section_id AND status = 'active'";
    $students_result = mysqli_query($conn, $students_query);
    $students_data = mysqli_fetch_assoc($students_result);
    $summary['total_students'] = $students_data['total'];
    
    // Get students with results
    $results_query = "SELECT COUNT(DISTINCT student_id) as count FROM exam_results 
                      WHERE class_id = $class_id AND section_id = $section_id AND term_id = $term_id";
    $results_result = mysqli_query($conn, $results_query);
    $results_data = mysqli_fetch_assoc($results_result);
    $summary['students_with_results'] = $results_data['count'];
    
    // Get subject statistics
    $subjects_query = "SELECT s.id, s.subject_name, 
                       COUNT(er.id) as students_taken,
                       AVG(er.total_score) as avg_score,
                       MAX(er.total_score) as max_score,
                       MIN(er.total_score) as min_score,
                       SUM(CASE WHEN er.total_score >= 40 THEN 1 ELSE 0 END) as pass_count
                       FROM subjects s
                       LEFT JOIN exam_results er ON s.id = er.subject_id 
                       AND er.class_id = $class_id 
                       AND er.section_id = $section_id 
                       AND er.term_id = $term_id
                       WHERE s.status = 'active'
                       GROUP BY s.id, s.subject_name
                       ORDER BY s.subject_name";
    
    $subjects_result = mysqli_query($conn, $subjects_query);
    $total_avg = 0;
    $subject_count = 0;
    
    while ($subject = mysqli_fetch_assoc($subjects_result)) {
        $summary['subject_stats'][] = $subject;
        
        if ($subject['avg_score'] !== null) {
            $total_avg += $subject['avg_score'];
            $subject_count++;
            
            if ($subject['max_score'] > $summary['highest_score']) {
                $summary['highest_score'] = $subject['max_score'];
            }
            if ($subject['min_score'] < $summary['lowest_score'] && $subject['min_score'] > 0) {
                $summary['lowest_score'] = $subject['min_score'];
            }
            
            // Count passes and fails
            $summary['pass_count'] += $subject['pass_count'];
            $summary['fail_count'] += ($subject['students_taken'] - $subject['pass_count']);
        }
    }
    
    if ($subject_count > 0) {
        $summary['average_score'] = round($total_avg / $subject_count, 2);
    }
    
    return $summary;
}

// Function to get subject performance
function getSubjectPerformance($conn, $class_id, $section_id, $term_id, $subject_id) {
    $performance = [
        'subject_name' => '',
        'total_students' => 0,
        'students_taken' => 0,
        'average_score' => 0,
        'highest_score' => 0,
        'lowest_score' => 100,
        'pass_count' => 0,
        'fail_count' => 0,
        'grade_distribution' => [],
        'top_students' => [],
        'bottom_students' => []
    ];
    
    // Get subject name
    $subject_query = "SELECT subject_name FROM subjects WHERE id = $subject_id";
    $subject_result = mysqli_query($conn, $subject_query);
    if ($subject_result && mysqli_num_rows($subject_result) > 0) {
        $subject_data = mysqli_fetch_assoc($subject_result);
        $performance['subject_name'] = $subject_data['subject_name'];
    }
    
    // Get total students
    $students_query = "SELECT COUNT(*) as total FROM students 
                       WHERE class = $class_id AND section = $section_id AND status = 'active'";
    $students_result = mysqli_query($conn, $students_query);
    $students_data = mysqli_fetch_assoc($students_result);
    $performance['total_students'] = $students_data['total'];
    
    // Get subject results
    $results_query = "SELECT er.*, s.full_name, s.roll_number, s.student_id 
                      FROM exam_results er
                      JOIN students s ON er.student_id = s.id
                      WHERE er.class_id = $class_id 
                      AND er.section_id = $section_id 
                      AND er.term_id = $term_id
                      AND er.subject_id = $subject_id
                      ORDER BY er.total_score DESC";
    
    $results_result = mysqli_query($conn, $results_query);
    $performance['students_taken'] = mysqli_num_rows($results_result);
    
    $total_score = 0;
    $student_count = 0;
    
    while ($row = mysqli_fetch_assoc($results_result)) {
        $score = $row['total_score'];
        $total_score += $score;
        $student_count++;
        
        if ($score > $performance['highest_score']) {
            $performance['highest_score'] = $score;
        }
        if ($score < $performance['lowest_score']) {
            $performance['lowest_score'] = $score;
        }
        
        if ($score >= 40) {
            $performance['pass_count']++;
        } else {
            $performance['fail_count']++;
        }
        
        // Determine grade
        if ($score >= 90) $grade = 'A+';
        elseif ($score >= 80) $grade = 'A';
        elseif ($score >= 70) $grade = 'B+';
        elseif ($score >= 60) $grade = 'B';
        elseif ($score >= 50) $grade = 'C';
        elseif ($score >= 40) $grade = 'D';
        else $grade = 'F';
        
        if (!isset($performance['grade_distribution'][$grade])) {
            $performance['grade_distribution'][$grade] = 0;
        }
        $performance['grade_distribution'][$grade]++;
        
        // Store for top/bottom lists
        $student_data = [
            'student_id' => $row['student_id'],
            'full_name' => $row['full_name'],
            'roll_number' => $row['roll_number'],
            'score' => $score,
            'grade' => $grade,
            'ca_score' => $row['ca_score'],
            'exam_score' => $row['exam_score']
        ];
        
        if (count($performance['top_students']) < 5) {
            $performance['top_students'][] = $student_data;
        }
        
        // Store bottom students (reverse order)
        $performance['bottom_students'][] = $student_data;
    }
    
    if ($student_count > 0) {
        $performance['average_score'] = round($total_score / $student_count, 2);
        // Get last 5 for bottom students
        $performance['bottom_students'] = array_slice($performance['bottom_students'], -5);
        $performance['bottom_students'] = array_reverse($performance['bottom_students']);
    }
    
    return $performance;
}

// Function to get student progress
function getStudentProgress($conn, $student_id, $term_id) {
    $progress = [
        'student_info' => [],
        'term_results' => [],
        'subject_progress' => [],
        'overall_progress' => []
    ];
    
    // Get student info
    $student_query = "SELECT s.*, c.class_name, sec.section_name 
                      FROM students s 
                      LEFT JOIN classes c ON s.class = c.id 
                      LEFT JOIN sections sec ON s.section = sec.id 
                      WHERE s.id = $student_id";
    $student_result = mysqli_query($conn, $student_query);
    if ($student_result && mysqli_num_rows($student_result) > 0) {
        $progress['student_info'] = mysqli_fetch_assoc($student_result);
    }
    
    // Get current term results
    $term_query = "SELECT er.*, s.subject_name 
                   FROM exam_results er
                   JOIN subjects s ON er.subject_id = s.id
                   WHERE er.student_id = $student_id 
                   AND er.term_id = $term_id
                   ORDER BY s.subject_name";
    
    $term_result = mysqli_query($conn, $term_query);
    $total_score = 0;
    $subject_count = 0;
    
    while ($row = mysqli_fetch_assoc($term_result)) {
        $progress['term_results'][] = $row;
        $total_score += $row['total_score'];
        $subject_count++;
    }
    
    if ($subject_count > 0) {
        $progress['current_average'] = round($total_score / $subject_count, 2);
    }
    
    // Get academic year
    $year_query = "SELECT academic_year FROM terms WHERE id = $term_id";
    $year_result = mysqli_query($conn, $year_query);
    if ($year_result && mysqli_num_rows($year_result) > 0) {
        $year_data = mysqli_fetch_assoc($year_result);
        $academic_year = $year_data['academic_year'];
        
        // Get all terms in academic year for progress tracking
        $terms_query = "SELECT id, term_name FROM terms 
                        WHERE academic_year = '$academic_year' 
                        ORDER BY start_date";
        $terms_result = mysqli_query($conn, $terms_query);
        
        while ($term = mysqli_fetch_assoc($terms_result)) {
            $term_id_val = $term['id'];
            $term_avg_query = "SELECT AVG(total_score) as avg_score 
                               FROM exam_results 
                               WHERE student_id = $student_id 
                               AND term_id = $term_id_val";
            $term_avg_result = mysqli_query($conn, $term_avg_query);
            $term_avg_data = mysqli_fetch_assoc($term_avg_result);
            
            $progress['overall_progress'][] = [
                'term_id' => $term_id_val,
                'term_name' => $term['term_name'],
                'average_score' => $term_avg_data['avg_score'] ? round($term_avg_data['avg_score'], 2) : 0
            ];
        }
    }
    
    return $progress;
}

// Generate reports based on report type
$report_data = [];
$grade_distribution = [];

if ($class_id > 0 && $section_id > 0 && $term_id > 0) {
    switch ($report_type) {
        case 'class_summary':
            $report_data = getClassSummary($conn, $class_id, $section_id, $term_id);
            $grade_distribution = getGradeDistribution($conn, $class_id, $section_id, $term_id);
            break;
            
        case 'subject_performance':
            if ($subject_id > 0) {
                $report_data = getSubjectPerformance($conn, $class_id, $section_id, $term_id, $subject_id);
            }
            break;
            
        case 'student_progress':
            if ($student_id > 0) {
                $report_data = getStudentProgress($conn, $student_id, $term_id);
            }
            break;
            
        case 'grade_distribution':
            $grade_distribution = getGradeDistribution($conn, $class_id, $section_id, $term_id);
            break;
    }
}

ob_end_flush();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Result Reports - <?php echo $_SESSION['user_name'] ?? 'Administrator'; ?></title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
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
        .stat-card.average { border-left-color: #10b981; }
        .stat-card.highest { border-left-color: #f59e0b; }
        .stat-card.lowest { border-left-color: #ef4444; }
        .stat-card.pass { border-left-color: #10b981; }
        .stat-card.fail { border-left-color: #ef4444; }
        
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
        .stat-icon.average { background: rgba(16, 185, 129, 0.1); color: #10b981; }
        .stat-icon.highest { background: rgba(245, 158, 11, 0.1); color: #f59e0b; }
        .stat-icon.lowest { background: rgba(239, 68, 68, 0.1); color: #ef4444; }
        .stat-icon.pass { background: rgba(16, 185, 129, 0.1); color: #10b981; }
        .stat-icon.fail { background: rgba(239, 68, 68, 0.1); color: #ef4444; }
        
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
        
        .grade-badge {
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
        }
        
        .grade-a-plus { background: #059669; color: white; }
        .grade-a { background: #10b981; color: white; }
        .grade-b-plus { background: #34d399; color: white; }
        .grade-b { background: #60a5fa; color: white; }
        .grade-c { background: #f59e0b; color: white; }
        .grade-d { background: #f97316; color: white; }
        .grade-f { background: #ef4444; color: white; }
        
        .report-tab {
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .report-tab.active {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            color: white;
        }
        
        .report-tab:not(.active):hover {
            background: #f3f4f6;
        }
        
        .progress-bar {
            height: 8px;
            border-radius: 4px;
            background: #e5e7eb;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            border-radius: 4px;
            transition: width 0.3s ease;
        }
        
        .subject-card {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 1rem;
            transition: all 0.2s;
        }
        
        .subject-card:hover {
            border-color: #3b82f6;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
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
        
        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }
        
        .performance-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 6px;
        }
        
        .excellent { background: #059669; }
        .good { background: #10b981; }
        .average { background: #f59e0b; }
        .below-average { background: #f97316; }
        .poor { background: #ef4444; }
    </style>
</head>
<body class="bg-gray-50">
    <main class="main">
        <div class="container mx-auto px-2 py-2">
            <!-- Header Section -->
            <div class="mb-8">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                    <div>
                        <h1 class="text-2xl md:text-3xl font-bold ">Result Reports & Analytics</h1>
                        <p class="text-gray-600 mt-1">Comprehensive analysis and reports for student performance</p>
                    </div>
                    <div class="flex items-center gap-4">
                        <div class="text-right hidden md:block">
                            <p class="text-sm text-gray-600"><?php echo date('l, F j, Y'); ?></p>
                            <p class="text-sm text-gray-600 font-medium" id="current-time"><?php echo date('H:i:s'); ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Report Type Tabs -->
            <div class="mb-6">
                <div class="flex flex-wrap gap-2 mb-4">
                    <div class="report-tab <?php echo $report_type == 'class_summary' ? 'active' : ''; ?>" 
                         onclick="changeReportType('class_summary')">
                        <i class="fas fa-chart-bar mr-2"></i> Class Summary
                    </div>
                    <div class="report-tab <?php echo $report_type == 'subject_performance' ? 'active' : ''; ?>" 
                         onclick="changeReportType('subject_performance')">
                        <i class="fas fa-book-open mr-2"></i> Subject Performance
                    </div>
                    <div class="report-tab <?php echo $report_type == 'student_progress' ? 'active' : ''; ?>" 
                         onclick="changeReportType('student_progress')">
                        <i class="fas fa-user-graduate mr-2"></i> Student Progress
                    </div>
                    <div class="report-tab <?php echo $report_type == 'grade_distribution' ? 'active' : ''; ?>" 
                         onclick="changeReportType('grade_distribution')">
                        <i class="fas fa-chart-pie mr-2"></i> Grade Distribution
                    </div>
                </div>
            </div>

            <!-- Filter Section -->
            <div class="dashboard-card mb-6">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-filter text-blue-600"></i>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-800">Report Filters</h3>
                    </div>
                    <?php if ($class_id > 0 && $section_id > 0 && $term_id > 0): ?>
                    <div class="text-sm text-gray-600">
                        <i class="fas fa-info-circle mr-1"></i>
                        <?php echo $class_name . ' - ' . $section_name . ' - ' . $term_name; ?>
                    </div>
                    <?php endif; ?>
                </div>
                
                <form id="filter-form" method="GET" action="" class="space-y-4">
                    <input type="hidden" name="report_type" id="report_type" value="<?php echo $report_type; ?>">
                    
                    <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                        <!-- Year Filter -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-calendar-alt mr-1"></i> Academic Year
                            </label>
                            <select name="academic_year" 
                                    class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">All Years</option>
                                <?php foreach ($academic_years as $year): ?>
                                    <option value="<?php echo htmlspecialchars($year); ?>" <?php echo ($academic_year == $year) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($year); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- Class Filter -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-school mr-1"></i> Class
                            </label>
                            <select name="class_id" id="class_filter" 
                                    class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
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
                        
                        <!-- Section Filter -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-layer-group mr-1"></i> Section
                            </label>
                            <select name="section_id" id="section_filter" 
                                    class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" 
                                    <?php echo ($class_id == 0) ? 'disabled' : ''; ?> required>
                                <option value="">Select Section</option>
                                <?php foreach ($sections as $section): ?>
                                    <option value="<?php echo $section['id']; ?>" <?php echo ($section_id == $section['id']) ? 'selected' : ''; ?>>
                                        <?php echo $section['section_name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- Term Filter -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-graduation-cap mr-1"></i> Term
                            </label>
                            <select name="term_id" 
                                    class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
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
                        
                        <!-- Additional Filter based on Report Type -->
                        <?php if ($report_type == 'subject_performance'): ?>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-book mr-1"></i> Subject
                            </label>
                            <select name="subject_id" 
                                    class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                                <option value="">Select Subject</option>
                                <?php 
                                mysqli_data_seek($subjects_result, 0);
                                while ($subject = mysqli_fetch_assoc($subjects_result)): 
                                ?>
                                    <option value="<?php echo $subject['id']; ?>" <?php echo ($subject_id == $subject['id']) ? 'selected' : ''; ?>>
                                        <?php echo $subject['subject_name']; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <?php elseif ($report_type == 'student_progress'): ?>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-user mr-1"></i> Student
                            </label>
                            <select name="student_id" 
                                    class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" 
                                    <?php echo ($class_id == 0 || $section_id == 0) ? 'disabled' : ''; ?> required>
                                <option value="">Select Student</option>
                                <?php foreach ($students as $student): ?>
                                    <option value="<?php echo $student['id']; ?>" <?php echo ($student_id == $student['id']) ? 'selected' : ''; ?>>
                                        <?php echo $student['full_name'] . ' (' . $student['roll_number'] . ')'; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="flex justify-center mt-4 space-x-3">
                        <button type="submit" id="generate-report-btn" 
                                class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-6 py-2 rounded-lg font-medium flex items-center gap-2">
                            <i class="fas fa-chart-bar"></i> Generate Report
                        </button>
                        <a href="result_report.php" 
                           class="bg-gradient-to-r from-gray-600 to-slate-600 hover:from-gray-700 hover:to-slate-700 text-white px-6 py-2 rounded-lg font-medium flex items-center gap-2">
                            <i class="fas fa-times"></i> Clear Filters
                        </a>
                    </div>
                </form>
            </div>

            <!-- Report Content -->
            <?php if ($class_id > 0 && $section_id > 0 && $term_id > 0): ?>
                <?php if ($report_type == 'class_summary'): ?>
                    <!-- Class Summary Report -->
                    <div class="space-y-6">
                        <!-- Stats Overview -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                            <div class="stat-card total">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h3 class="text-2xl font-bold text-gray-800"><?php echo $report_data['total_students']; ?></h3>
                                        <p class="text-gray-600 text-sm mt-1">Total Students</p>
                                    </div>
                                    <div class="stat-icon total">
                                        <i class="fas fa-users"></i>
                                    </div>
                                </div>
                                <div class="mt-4 pt-3 border-t border-gray-100">
                                    <div class="text-sm text-blue-600 flex items-center gap-1">
                                        <i class="fas fa-check-circle"></i>
                                        <span><?php echo $report_data['students_with_results']; ?> with results</span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="stat-card average">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h3 class="text-2xl font-bold text-gray-800"><?php echo $report_data['average_score']; ?></h3>
                                        <p class="text-gray-600 text-sm mt-1">Class Average</p>
                                    </div>
                                    <div class="stat-icon average">
                                        <i class="fas fa-chart-line"></i>
                                    </div>
                                </div>
                                <div class="mt-4 pt-3 border-t border-gray-100">
                                    <div class="text-sm text-green-600 flex items-center gap-1">
                                        <i class="fas fa-percentage"></i>
                                        <span>Overall performance</span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="stat-card highest">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h3 class="text-2xl font-bold text-gray-800"><?php echo $report_data['highest_score']; ?></h3>
                                        <p class="text-gray-600 text-sm mt-1">Highest Score</p>
                                    </div>
                                    <div class="stat-icon highest">
                                        <i class="fas fa-trophy"></i>
                                    </div>
                                </div>
                                <div class="mt-4 pt-3 border-t border-gray-100">
                                    <div class="text-sm text-yellow-600 flex items-center gap-1">
                                        <i class="fas fa-arrow-up"></i>
                                        <span>Top performance</span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="stat-card lowest">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h3 class="text-2xl font-bold text-gray-800"><?php echo $report_data['lowest_score']; ?></h3>
                                        <p class="text-gray-600 text-sm mt-1">Lowest Score</p>
                                    </div>
                                    <div class="stat-icon lowest">
                                        <i class="fas fa-chart-line"></i>
                                    </div>
                                </div>
                                <div class="mt-4 pt-3 border-t border-gray-100">
                                    <div class="text-sm text-red-600 flex items-center gap-1">
                                        <i class="fas fa-arrow-down"></i>
                                        <span>Needs improvement</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Pass/Fail Stats -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="stat-card pass">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h3 class="text-2xl font-bold text-gray-800"><?php echo $report_data['pass_count']; ?></h3>
                                        <p class="text-gray-600 text-sm mt-1">Passed Students</p>
                                    </div>
                                    <div class="stat-icon pass">
                                        <i class="fas fa-check-circle"></i>
                                    </div>
                                </div>
                                <div class="mt-4">
                                    <div class="progress-bar">
                                        <div class="progress-fill bg-green-500" style="width: <?php echo $report_data['total_students'] > 0 ? ($report_data['pass_count'] / $report_data['total_students']) * 100 : 0; ?>%"></div>
                                    </div>
                                    <div class="text-sm text-green-600 mt-2">
                                        <?php echo $report_data['total_students'] > 0 ? round(($report_data['pass_count'] / $report_data['total_students']) * 100, 1) : 0; ?>% pass rate
                                    </div>
                                </div>
                            </div>
                            
                            <div class="stat-card fail">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h3 class="text-2xl font-bold text-gray-800"><?php echo $report_data['fail_count']; ?></h3>
                                        <p class="text-gray-600 text-sm mt-1">Failed Students</p>
                                    </div>
                                    <div class="stat-icon fail">
                                        <i class="fas fa-times-circle"></i>
                                    </div>
                                </div>
                                <div class="mt-4">
                                    <div class="progress-bar">
                                        <div class="progress-fill bg-red-500" style="width: <?php echo $report_data['total_students'] > 0 ? ($report_data['fail_count'] / $report_data['total_students']) * 100 : 0; ?>%"></div>
                                    </div>
                                    <div class="text-sm text-red-600 mt-2">
                                        <?php echo $report_data['total_students'] > 0 ? round(($report_data['fail_count'] / $report_data['total_students']) * 100, 1) : 0; ?>% fail rate
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Grade Distribution Chart -->
                        <div class="dashboard-card">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">Grade Distribution</h3>
                            <div class="chart-container">
                                <canvas id="gradeDistributionChart"></canvas>
                            </div>
                            <div class="grid grid-cols-2 md:grid-cols-7 gap-2 mt-4">
                                <?php foreach ($grade_distribution['grades'] as $grade => $data): ?>
                                <div class="text-center p-2 rounded-lg bg-gray-50">
                                    <div class="text-sm font-semibold mb-1"><?php echo $grade; ?></div>
                                    <div class="text-lg font-bold"><?php echo $data['count']; ?></div>
                                    <div class="text-xs text-gray-600"><?php echo $data['percentage']; ?>%</div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <!-- Subject Performance -->
                        <div class="dashboard-card">
                            <div class="flex items-center justify-between mb-4">
                                <h3 class="text-lg font-semibold text-gray-800">Subject-wise Performance</h3>
                                <span class="text-sm text-gray-600"><?php echo count($report_data['subject_stats']); ?> subjects</span>
                            </div>
                            
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase">Subject</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase">Students</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase">Average Score</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase">Highest</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase">Lowest</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase">Pass Rate</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase">Performance</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-200">
                                        <?php foreach ($report_data['subject_stats'] as $subject): 
                                            if ($subject['students_taken'] > 0):
                                                $pass_rate = round(($subject['pass_count'] / $subject['students_taken']) * 100, 1);
                                                $performance_color = '';
                                                if ($pass_rate >= 80) $performance_color = 'excellent';
                                                elseif ($pass_rate >= 60) $performance_color = 'good';
                                                elseif ($pass_rate >= 40) $performance_color = 'average';
                                                elseif ($pass_rate >= 20) $performance_color = 'below-average';
                                                else $performance_color = 'poor';
                                        ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-4 py-3">
                                                <div class="text-sm font-medium text-gray-900"><?php echo $subject['subject_name']; ?></div>
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="text-sm text-gray-900"><?php echo $subject['students_taken']; ?></div>
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="text-sm font-bold text-gray-900"><?php echo round($subject['avg_score'], 1); ?></div>
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="text-sm text-green-600 font-bold"><?php echo round($subject['max_score'], 1); ?></div>
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="text-sm text-red-600 font-bold"><?php echo round($subject['min_score'], 1); ?></div>
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="text-sm font-medium"><?php echo $pass_rate; ?>%</div>
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="flex items-center">
                                                    <span class="performance-indicator <?php echo $performance_color; ?>"></span>
                                                    <span class="text-sm"><?php echo ucfirst($performance_color); ?></span>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endif; endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    
                <?php elseif ($report_type == 'subject_performance' && $subject_id > 0): ?>
                    <!-- Subject Performance Report -->
                    <div class="space-y-6">
                        <!-- Subject Header -->
                        <div class="dashboard-card">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-4">
                                    <div class="w-16 h-16 bg-blue-100 rounded-xl flex items-center justify-center">
                                        <i class="fas fa-book text-blue-600 text-2xl"></i>
                                    </div>
                                    <div>
                                        <h2 class="text-2xl font-bold text-gray-800"><?php echo $report_data['subject_name']; ?></h2>
                                        <p class="text-gray-600">Performance Analysis - <?php echo $class_name . ' - ' . $section_name; ?></p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-3xl font-bold text-blue-600"><?php echo $report_data['average_score']; ?></div>
                                    <div class="text-sm text-gray-600">Class Average</div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Subject Stats -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                            <div class="stat-card total">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h3 class="text-2xl font-bold text-gray-800"><?php echo $report_data['total_students']; ?></h3>
                                        <p class="text-gray-600 text-sm mt-1">Total Students</p>
                                    </div>
                                    <div class="stat-icon total">
                                        <i class="fas fa-users"></i>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="stat-card pass">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h3 class="text-2xl font-bold text-gray-800"><?php echo $report_data['pass_count']; ?></h3>
                                        <p class="text-gray-600 text-sm mt-1">Passed</p>
                                    </div>
                                    <div class="stat-icon pass">
                                        <i class="fas fa-check-circle"></i>
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <div class="text-sm text-green-600">
                                        <?php echo $report_data['students_taken'] > 0 ? round(($report_data['pass_count'] / $report_data['students_taken']) * 100, 1) : 0; ?>% pass rate
                                    </div>
                                </div>
                            </div>
                            
                            <div class="stat-card highest">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h3 class="text-2xl font-bold text-gray-800"><?php echo $report_data['highest_score']; ?></h3>
                                        <p class="text-gray-600 text-sm mt-1">Highest Score</p>
                                    </div>
                                    <div class="stat-icon highest">
                                        <i class="fas fa-trophy"></i>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="stat-card lowest">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h3 class="text-2xl font-bold text-gray-800"><?php echo $report_data['lowest_score']; ?></h3>
                                        <p class="text-gray-600 text-sm mt-1">Lowest Score</p>
                                    </div>
                                    <div class="stat-icon lowest">
                                        <i class="fas fa-chart-line"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Grade Distribution -->
                        <div class="dashboard-card">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">Grade Distribution</h3>
                            <div class="chart-container">
                                <canvas id="subjectGradeChart"></canvas>
                            </div>
                            <div class="grid grid-cols-2 md:grid-cols-7 gap-2 mt-4">
                                <?php 
                                $total_grades = array_sum($report_data['grade_distribution']);
                                foreach ($report_data['grade_distribution'] as $grade => $count): 
                                    $percentage = $total_grades > 0 ? round(($count / $total_grades) * 100, 1) : 0;
                                ?>
                                <div class="text-center p-2 rounded-lg bg-gray-50">
                                    <div class="text-sm font-semibold mb-1"><?php echo $grade; ?></div>
                                    <div class="text-lg font-bold"><?php echo $count; ?></div>
                                    <div class="text-xs text-gray-600"><?php echo $percentage; ?>%</div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <!-- Top Performers -->
                        <div class="dashboard-card">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">Top 5 Performers</h3>
                            <div class="space-y-3">
                                <?php foreach ($report_data['top_students'] as $index => $student): ?>
                                <div class="flex items-center justify-between p-3 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 bg-white rounded-full flex items-center justify-center font-bold text-blue-600">
                                            <?php echo $index + 1; ?>
                                        </div>
                                        <div>
                                            <div class="font-medium text-gray-900"><?php echo $student['full_name']; ?></div>
                                            <div class="text-sm text-gray-600">Roll No: <?php echo $student['roll_number']; ?></div>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-xl font-bold text-blue-600"><?php echo $student['score']; ?></div>
                                        <div class="text-sm">
                                            <span class="grade-badge grade-<?php echo strtolower($student['grade']); ?>"><?php echo $student['grade']; ?></span>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <!-- Bottom Performers (if any) -->
                        <?php if (count($report_data['bottom_students']) > 0): ?>
                        <div class="dashboard-card">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">Needs Improvement</h3>
                            <div class="space-y-3">
                                <?php foreach ($report_data['bottom_students'] as $student): ?>
                                <div class="flex items-center justify-between p-3 bg-gradient-to-r from-red-50 to-orange-50 rounded-lg">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 bg-white rounded-full flex items-center justify-center">
                                            <i class="fas fa-exclamation-triangle text-red-500"></i>
                                        </div>
                                        <div>
                                            <div class="font-medium text-gray-900"><?php echo $student['full_name']; ?></div>
                                            <div class="text-sm text-gray-600">Roll No: <?php echo $student['roll_number']; ?></div>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-xl font-bold text-red-600"><?php echo $student['score']; ?></div>
                                        <div class="text-sm">
                                            <span class="grade-badge grade-<?php echo strtolower($student['grade']); ?>"><?php echo $student['grade']; ?></span>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                <?php elseif ($report_type == 'student_progress' && $student_id > 0): ?>
                    <!-- Student Progress Report -->
                    <div class="space-y-6">
                        <!-- Student Header -->
                        <div class="dashboard-card">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-4">
                                    <div class="w-16 h-16 bg-gradient-to-r from-blue-500 to-indigo-500 rounded-xl flex items-center justify-center">
                                        <i class="fas fa-user-graduate text-white text-2xl"></i>
                                    </div>
                                    <div>
                                        <h2 class="text-2xl font-bold text-gray-800"><?php echo $report_data['student_info']['full_name']; ?></h2>
                                        <p class="text-gray-600">
                                            <?php echo $report_data['student_info']['class_name']; ?> - 
                                            <?php echo $report_data['student_info']['section_name']; ?> | 
                                            Roll No: <?php echo $report_data['student_info']['roll_number']; ?>
                                        </p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-3xl font-bold text-blue-600"><?php echo $report_data['current_average'] ?? 'N/A'; ?></div>
                                    <div class="text-sm text-gray-600">Current Term Average</div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Current Term Results -->
                        <div class="dashboard-card">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">Current Term Results</h3>
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase">Subject</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase">Test 1 (10%)</th>
                                             <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase">Test 2(10%)</th>
                                              <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase">Oral(5%)</th>
                                               <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase">Project (5%)</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase">Exam (60%)</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase">Total</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase">Grade</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-200">
                                        <?php foreach ($report_data['term_results'] as $result): 
                                            $grade = '';
                                            if ($result['total_score'] >= 90) $grade = 'A+';
                                            elseif ($result['total_score'] >= 80) $grade = 'A';
                                            elseif ($result['total_score'] >= 70) $grade = 'B+';
                                            elseif ($result['total_score'] >= 60) $grade = 'B';
                                            elseif ($result['total_score'] >= 50) $grade = 'C';
                                            elseif ($result['total_score'] >= 40) $grade = 'D';
                                            else $grade = 'F';
                                            
                                            $status = $result['total_score'] >= 40 ? 'Pass' : 'Fail';
                                            $status_color = $status == 'Pass' ? 'text-green-600 bg-green-50' : 'text-red-600 bg-red-50';
                                        ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-4 py-3">
                                                <div class="text-sm font-medium text-gray-900"><?php echo $result['subject_name']; ?></div>
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="text-sm text-gray-900"><?php echo $result['ca_score1']; ?></div>
                                            </td>   <td class="px-4 py-3">
                                                <div class="text-sm text-gray-900"><?php echo $result['ca_score2']; ?></div>
                                            </td>   <td class="px-4 py-3">
                                                <div class="text-sm text-gray-900"><?php echo $result['ca_score3']; ?></div>
                                            </td>   <td class="px-4 py-3">
                                                <div class="text-sm text-gray-900"><?php echo $result['ca_score4']; ?></div>
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="text-sm text-gray-900"><?php echo $result['exam_score']; ?></div>
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="text-xl font-bold text-blue-600"><?php echo $result['total_score']; ?></div>
                                            </td>
                                            <td class="px-4 py-3">
                                                <span class="grade-badge grade-<?php echo strtolower($grade); ?>"><?php echo $grade; ?></span>
                                            </td>
                                            <td class="px-4 py-3">
                                                <span class="px-3 py-1 rounded-full text-xs font-medium <?php echo $status_color; ?>">
                                                    <?php echo $status; ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        
                        <!-- Progress Chart -->
                        <?php if (count($report_data['overall_progress']) > 1): ?>
                        <div class="dashboard-card">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">Academic Progress</h3>
                            <div class="chart-container">
                                <canvas id="progressChart"></canvas>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Summary Stats -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <?php 
                            $passed_subjects = 0;
                            $total_subjects = count($report_data['term_results']);
                            foreach ($report_data['term_results'] as $result) {
                                if ($result['total_score'] >= 40) {
                                    $passed_subjects++;
                                }
                            }
                            $pass_percentage = $total_subjects > 0 ? round(($passed_subjects / $total_subjects) * 100, 1) : 0;
                            ?>
                            
                            <div class="stat-card total">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h3 class="text-2xl font-bold text-gray-800"><?php echo $total_subjects; ?></h3>
                                        <p class="text-gray-600 text-sm mt-1">Total Subjects</p>
                                    </div>
                                    <div class="stat-icon total">
                                        <i class="fas fa-book"></i>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="stat-card pass">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h3 class="text-2xl font-bold text-gray-800"><?php echo $passed_subjects; ?></h3>
                                        <p class="text-gray-600 text-sm mt-1">Passed Subjects</p>
                                    </div>
                                    <div class="stat-icon pass">
                                        <i class="fas fa-check-circle"></i>
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <div class="text-sm text-green-600"><?php echo $pass_percentage; ?>% pass rate</div>
                                </div>
                            </div>
                            
                            <div class="stat-card average">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h3 class="text-2xl font-bold text-gray-800"><?php echo $report_data['current_average'] ?? 'N/A'; ?></h3>
                                        <p class="text-gray-600 text-sm mt-1">Overall Average</p>
                                    </div>
                                    <div class="stat-icon average">
                                        <i class="fas fa-chart-line"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                <?php elseif ($report_type == 'grade_distribution'): ?>
                    <!-- Grade Distribution Report -->
                    <div class="space-y-6">
                        <!-- Grade Distribution Overview -->
                        <div class="dashboard-card">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">Detailed Grade Distribution</h3>
                            <div class="chart-container">
                                <canvas id="detailedGradeChart"></canvas>
                            </div>
                        </div>
                        
                        <!-- Grade Statistics -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="dashboard-card">
                                <h4 class="font-semibold text-gray-800 mb-3">Grade Statistics</h4>
                                <div class="space-y-3">
                                    <?php 
                                    $total_students = $grade_distribution['total_students'];
                                    foreach ($grade_distribution['grades'] as $grade => $data): 
                                    ?>
                                    <div>
                                        <div class="flex justify-between mb-1">
                                            <span class="text-sm font-medium text-gray-700"><?php echo $grade; ?> (<?php echo $data['min']; ?>-<?php echo $data['max']; ?>%)</span>
                                            <span class="text-sm font-bold text-gray-900"><?php echo $data['count']; ?> (<?php echo $data['percentage']; ?>%)</span>
                                        </div>
                                        <div class="progress-bar">
                                            <div class="progress-fill bg-blue-500" style="width: <?php echo $data['percentage']; ?>%"></div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            
                            <div class="dashboard-card">
                                <h4 class="font-semibold text-gray-800 mb-3">Performance Summary</h4>
                                <div class="space-y-4">
                                    <?php 
                                    $excellent = $grade_distribution['grades']['A+']['count'] + $grade_distribution['grades']['A']['count'];
                                    $good = $grade_distribution['grades']['B+']['count'] + $grade_distribution['grades']['B']['count'];
                                    $average = $grade_distribution['grades']['C']['count'];
                                    $below_average = $grade_distribution['grades']['D']['count'];
                                    $poor = $grade_distribution['grades']['F']['count'];
                                    ?>
                                    
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center">
                                            <span class="performance-indicator excellent"></span>
                                            <span class="text-sm">Excellent (A+, A)</span>
                                        </div>
                                        <span class="font-bold"><?php echo $excellent; ?> students</span>
                                    </div>
                                    
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center">
                                            <span class="performance-indicator good"></span>
                                            <span class="text-sm">Good (B+, B)</span>
                                        </div>
                                        <span class="font-bold"><?php echo $good; ?> students</span>
                                    </div>
                                    
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center">
                                            <span class="performance-indicator average"></span>
                                            <span class="text-sm">Average (C)</span>
                                        </div>
                                        <span class="font-bold"><?php echo $average; ?> students</span>
                                    </div>
                                    
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center">
                                            <span class="performance-indicator below-average"></span>
                                            <span class="text-sm">Below Average (D)</span>
                                        </div>
                                        <span class="font-bold"><?php echo $below_average; ?> students</span>
                                    </div>
                                    
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center">
                                            <span class="performance-indicator poor"></span>
                                            <span class="text-sm">Poor (F)</span>
                                        </div>
                                        <span class="font-bold"><?php echo $poor; ?> students</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                <?php endif; ?>
            <?php else: ?>
                <!-- Empty State -->
                <div class="dashboard-card">
                    <div class="text-center py-12">
                        <i class="fas fa-chart-bar text-4xl text-gray-300 mb-4"></i>
                        <h3 class="text-lg font-medium text-gray-600 mb-2">No Report Generated</h3>
                        <p class="text-sm text-gray-500 mb-4">Select filters and generate a report to view analytics</p>
                    </div>
                </div>
            <?php endif; ?>

        
        </div>
    </main>

    <!-- JavaScript -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
    // Initialize when document is ready
    $(document).ready(function() {
        console.log('Result reports system initialized');
        
        // Update time every second
        updateCurrentTime();
        setInterval(updateCurrentTime, 1000);
        
        // Initialize sections based on selected class
        initializeSections();
        
        // Initialize charts if data exists
        initializeCharts();
        
        // Update student dropdown when class/section changes
        updateStudentDropdown();
    });
    
    // Update current time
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
    
    // Change report type
    function changeReportType(type) {
        $('#report_type').val(type);
        $('#filter-form').submit();
    }
    
    // Initialize sections
    function initializeSections() {
        const classFilter = $('#class_filter');
        if (classFilter.val()) {
            loadSections(classFilter.val());
        }
    }
    
    // Load sections when class changes
    $(document).on('change', '#class_filter', function() {
        const classId = $(this).val();
        loadSections(classId);
        updateStudentDropdown();
    });
    
    // Load sections when section changes
    $(document).on('change', '#section_filter', function() {
        updateStudentDropdown();
    });
    
    // Function to load sections
    function loadSections(classId) {
        const sectionFilter = $('#section_filter');
        
        if (!classId) {
            sectionFilter.prop('disabled', true).html('<option value="">Select Section</option>');
            return;
        }
        
        sectionFilter.prop('disabled', false);
        sectionFilter.html('<option value="">Loading sections...</option>');
        
        $.ajax({
            url: 'get_sectionss.php', // Use the same file as other pages
            type: 'GET',
            data: { class_id: classId },
            dataType: 'json',
            success: function(sections) {
                console.log('Sections loaded:', sections);
                let options = '<option value="">Select Section</option>';
                
                if (sections && sections.length > 0) {
                    sections.forEach(section => {
                        const selected = section.id == <?php echo $section_id; ?> ? 'selected' : '';
                        options += `<option value="${section.id}" ${selected}>${section.section_name}</option>`;
                    });
                } else {
                    options = '<option value="">No sections found</option>';
                }
                
                sectionFilter.html(options);
            },
            error: function(xhr, status, error) {
                console.error('Error loading sections:', error);
                sectionFilter.html('<option value="">Error loading sections</option>');
                showMessage('Error loading sections. Please try again.', 'error');
            }
        });
    }
    
    // Update student dropdown
    function updateStudentDropdown() {
        const classId = $('#class_filter').val();
        const sectionId = $('#section_filter').val();
        const studentSelect = $('select[name="student_id"]');
        
        if (!classId || !sectionId || !studentSelect.length) {
            return;
        }
        
        studentSelect.prop('disabled', false);
        studentSelect.html('<option value="">Loading students...</option>');
        
        $.ajax({
            url: 'get_students.php',
            type: 'GET',
            data: { 
                class_id: classId,
                section_id: sectionId 
            },
            dataType: 'json',
            success: function(students) {
                console.log('Students loaded:', students);
                let options = '<option value="">Select Student</option>';
                
                if (students && students.length > 0) {
                    students.forEach(student => {
                        const selected = student.id == <?php echo $student_id; ?> ? 'selected' : '';
                        options += `<option value="${student.id}" ${selected}>${student.full_name} (${student.roll_number})</option>`;
                    });
                } else {
                    options = '<option value="">No students found</option>';
                }
                
                studentSelect.html(options);
            },
            error: function(xhr, status, error) {
                console.error('Error loading students:', error);
                studentSelect.html('<option value="">Error loading students</option>');
            }
        });
    }
    
    // Show message
    function showMessage(message, type = 'success') {
        // You can implement a toast notification here
        alert(message);
    }
    
    // Initialize charts
    function initializeCharts() {
        <?php if ($report_type == 'class_summary' && !empty($grade_distribution)): ?>
        // Grade Distribution Chart for Class Summary
        const gradeCtx = document.getElementById('gradeDistributionChart').getContext('2d');
        const gradeLabels = [];
        const gradeData = [];
        const gradeColors = [];
        
        <?php foreach ($grade_distribution['grades'] as $grade => $data): ?>
        gradeLabels.push('<?php echo $grade; ?>');
        gradeData.push(<?php echo $data['count']; ?>);
        
        <?php 
        // Assign colors based on grade
        $color = '';
        switch($grade) {
            case 'A+': $color = '#059669'; break;
            case 'A': $color = '#10b981'; break;
            case 'B+': $color = '#34d399'; break;
            case 'B': $color = '#60a5fa'; break;
            case 'C': $color = '#f59e0b'; break;
            case 'D': $color = '#f97316'; break;
            case 'F': $color = '#ef4444'; break;
            default: $color = '#6b7280';
        }
        ?>
        gradeColors.push('<?php echo $color; ?>');
        <?php endforeach; ?>
        
        new Chart(gradeCtx, {
            type: 'bar',
            data: {
                labels: gradeLabels,
                datasets: [{
                    label: 'Number of Students',
                    data: gradeData,
                    backgroundColor: gradeColors,
                    borderColor: gradeColors.map(color => color.replace('0.8', '1')),
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const total = <?php echo $grade_distribution['total_students']; ?>;
                                const percentage = total > 0 ? ((context.parsed.y / total) * 100).toFixed(1) : 0;
                                return `${context.parsed.y} students (${percentage}%)`;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Number of Students'
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: 'Grades'
                        }
                    }
                }
            }
        });
        <?php endif; ?>
        
        <?php if ($report_type == 'subject_performance' && !empty($report_data['grade_distribution'])): ?>
        // Subject Grade Distribution Chart
        const subjectGradeCtx = document.getElementById('subjectGradeChart').getContext('2d');
        const subjectGradeLabels = [];
        const subjectGradeData = [];
        const subjectGradeColors = [];
        
        <?php 
        $total = array_sum($report_data['grade_distribution']);
        foreach ($report_data['grade_distribution'] as $grade => $count): 
            // Assign colors based on grade
            $color = '';
            switch($grade) {
                case 'A+': $color = '#059669'; break;
                case 'A': $color = '#10b981'; break;
                case 'B+': $color = '#34d399'; break;
                case 'B': $color = '#60a5fa'; break;
                case 'C': $color = '#f59e0b'; break;
                case 'D': $color = '#f97316'; break;
                case 'F': $color = '#ef4444'; break;
                default: $color = '#6b7280';
            }
        ?>
        subjectGradeLabels.push('<?php echo $grade; ?>');
        subjectGradeData.push(<?php echo $count; ?>);
        subjectGradeColors.push('<?php echo $color; ?>');
        <?php endforeach; ?>
        
        new Chart(subjectGradeCtx, {
            type: 'pie',
            data: {
                labels: subjectGradeLabels,
                datasets: [{
                    data: subjectGradeData,
                    backgroundColor: subjectGradeColors,
                    borderColor: '#ffffff',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right',
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const percentage = (context.parsed / <?php echo $total; ?> * 100).toFixed(1);
                                return `${context.label}: ${context.parsed} (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        });
        <?php endif; ?>
        
        <?php if ($report_type == 'student_progress' && count($report_data['overall_progress']) > 1): ?>
        // Student Progress Chart
        const progressCtx = document.getElementById('progressChart').getContext('2d');
        const progressLabels = [];
        const progressData = [];
        
        <?php foreach ($report_data['overall_progress'] as $progress): ?>
        progressLabels.push('<?php echo $progress['term_name']; ?>');
        progressData.push(<?php echo $progress['average_score']; ?>);
        <?php endforeach; ?>
        
        new Chart(progressCtx, {
            type: 'line',
            data: {
                labels: progressLabels,
                datasets: [{
                    label: 'Average Score',
                    data: progressData,
                    borderColor: '#3b82f6',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: false,
                        min: 0,
                        max: 100,
                        title: {
                            display: true,
                            text: 'Average Score (%)'
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: 'Academic Terms'
                        }
                    }
                }
            }
        });
        <?php endif; ?>
        
        <?php if ($report_type == 'grade_distribution' && !empty($grade_distribution)): ?>
        // Detailed Grade Distribution Chart
        const detailedGradeCtx = document.getElementById('detailedGradeChart').getContext('2d');
        const detailedLabels = [];
        const detailedData = [];
        const detailedColors = [];
        
        <?php foreach ($grade_distribution['grades'] as $grade => $data): ?>
        detailedLabels.push('<?php echo $grade; ?>');
        detailedData.push(<?php echo $data['percentage']; ?>);
        
        <?php 
        // Assign colors based on grade
        $color = '';
        switch($grade) {
            case 'A+': $color = '#059669'; break;
            case 'A': $color = '#10b981'; break;
            case 'B+': $color = '#34d399'; break;
            case 'B': $color = '#60a5fa'; break;
            case 'C': $color = '#f59e0b'; break;
            case 'D': $color = '#f97316'; break;
            case 'F': $color = '#ef4444'; break;
            default: $color = '#6b7280';
        }
        ?>
        detailedColors.push('<?php echo $color; ?>');
        <?php endforeach; ?>
        
        new Chart(detailedGradeCtx, {
            type: 'doughnut',
            data: {
                labels: detailedLabels,
                datasets: [{
                    data: detailedData,
                    backgroundColor: detailedColors,
                    borderColor: '#ffffff',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '60%',
                plugins: {
                    legend: {
                        position: 'right',
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return `${context.label}: ${context.parsed}%`;
                            }
                        }
                    }
                }
            }
        });
        <?php endif; ?>
    }
    
    // Add loading state to generate button
    $(document).on('submit', '#filter-form', function() {
        const btn = $('#generate-report-btn');
        const originalText = btn.html();
        btn.html('<span class="loading mr-2"></span> Generating...').prop('disabled', true);
        
        setTimeout(() => {
            btn.html(originalText).prop('disabled', false);
        }, 2000);
    });
    
    // When year changes, update terms
    $(document).on('change', 'select[name="academic_year"]', function() {
        // This will trigger form submission when year changes
        $(this).closest('form').submit();
    });
    </script>
</body>
</html>

<?php include 'include/footer.php'; ?>