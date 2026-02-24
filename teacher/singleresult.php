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

// Function to get subjects allocated to this teacher
function getTeacherSubjects($teacher_id, $class_id, $section_id, $term_id, $conn) {
    $subjects = [];
    
    if (!$teacher_id || !$class_id || !$section_id || !$term_id) {
        return $subjects;
    }
    
    // SIMPLIFIED: Get subjects where this teacher is assigned in class_schedules
    $query = "SELECT DISTINCT s.id, s.subject_name, s.subject_code 
              FROM subjects s 
              INNER JOIN class_schedules cs ON s.id = cs.subject_id 
              WHERE cs.teacher_id = ? 
              AND cs.class_id = ? 
              AND cs.section_id = ? 
              AND cs.term_id = ? 
              AND s.status = 'active' 
              ORDER BY s.subject_name";
    
    $stmt = mysqli_prepare($conn, $query);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'iiii', $teacher_id, $class_id, $section_id, $term_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $subjects[] = $row;
            }
        }
        mysqli_stmt_close($stmt);
    }
    
    return $subjects;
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

// SIMPLIFIED: Get classes where this teacher has subjects assigned
$classes = [];
if ($academic_year) {
    // Get all term IDs for this academic year
    $term_ids = [];
    $term_ids_query = "SELECT id FROM terms WHERE academic_year = ?";
    $term_ids_stmt = mysqli_prepare($conn, $term_ids_query);
    if ($term_ids_stmt) {
        mysqli_stmt_bind_param($term_ids_stmt, 's', $academic_year);
        mysqli_stmt_execute($term_ids_stmt);
        $term_ids_result = mysqli_stmt_get_result($term_ids_stmt);
        while ($term_row = mysqli_fetch_assoc($term_ids_result)) {
            $term_ids[] = $term_row['id'];
        }
        mysqli_stmt_close($term_ids_stmt);
    }
    
    if (!empty($term_ids)) {
        $term_list = implode(',', $term_ids);
        
        // SIMPLIFIED: Get distinct classes
        $classes_query = "SELECT DISTINCT c.id, c.class_name 
                         FROM classes c 
                         INNER JOIN class_schedules cs ON c.id = cs.class_id 
                         WHERE cs.teacher_id = $teacher_id 
                         AND cs.term_id IN ($term_list)
                         AND c.status = 'active'
                         ORDER BY c.class_name";
        
        $classes_result = mysqli_query($conn, $classes_query);
        if ($classes_result) {
            while ($class = mysqli_fetch_assoc($classes_result)) {
                $classes[] = $class;
            }
        }
    }
}

// SIMPLIFIED: Get sections for selected class
$sections = [];
if ($class_id > 0 && $academic_year) {
    // Get all term IDs for this academic year
    $term_ids = [];
    $term_ids_query = "SELECT id FROM terms WHERE academic_year = ?";
    $term_ids_stmt = mysqli_prepare($conn, $term_ids_query);
    if ($term_ids_stmt) {
        mysqli_stmt_bind_param($term_ids_stmt, 's', $academic_year);
        mysqli_stmt_execute($term_ids_stmt);
        $term_ids_result = mysqli_stmt_get_result($term_ids_stmt);
        while ($term_row = mysqli_fetch_assoc($term_ids_result)) {
            $term_ids[] = $term_row['id'];
        }
        mysqli_stmt_close($term_ids_stmt);
    }
    
    if (!empty($term_ids)) {
        $term_list = implode(',', $term_ids);
        
        // SIMPLIFIED: Get distinct sections
        $sections_query = "SELECT DISTINCT s.id, s.section_name 
                          FROM sections s 
                          INNER JOIN class_schedules cs ON s.id = cs.section_id 
                          WHERE cs.teacher_id = $teacher_id 
                          AND cs.class_id = $class_id 
                          AND cs.term_id IN ($term_list)
                          AND s.status = 'active' 
                          ORDER BY s.section_name";
        
        $sections_result = mysqli_query($conn, $sections_query);
        if ($sections_result) {
            while ($section = mysqli_fetch_assoc($sections_result)) {
                $sections[] = $section;
            }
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
    if ($students_result) {
        while ($student = mysqli_fetch_assoc($students_result)) {
            $students[] = $student;
        }
    }
}

// Get selected student details
$selected_student = null;
$student_subjects = [];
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
        // Get subjects allocated to this teacher for this class/section/term
        $student_subjects = getTeacherSubjects($teacher_id, $class_id, $section_id, $term_id, $conn);
        
        foreach ($student_subjects as $subject) {
            $subject_id_val = $subject['id'] ?? 0;
            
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
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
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
        
        .score-input-small.error {
            border-color: #ef4444;
            background-color: #fef2f2;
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
        
        .total-score {
            font-weight: bold;
            color: #1e40af;
        }
        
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
            <!-- Toast Container -->
            <div class="toast-container"></div>
            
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
                                }
                                ?>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Class</label>
                            <select name="class_id" id="class_filter" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                                <option value="">Select Class</option>
                                <?php foreach ($classes as $class): ?>
                                    <option value="<?php echo $class['id']; ?>" <?php echo ($class_id == $class['id']) ? 'selected' : ''; ?>>
                                        <?php echo $class['class_name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="text-xs text-gray-500 mt-1">
                                <?php if (empty($classes) && $academic_year): ?>
                                    No classes found for <?php echo htmlspecialchars($academic_year); ?>
                                <?php endif; ?>
                            </p>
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
                                <?php if (empty($sections) && $class_id > 0): ?>
                                    No sections found for selected class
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
                            <select name="term_id" id="term_filter" class="w-full px-4 py-2 border border-gray-300 rounded-lg" <?php echo empty($terms) ? 'disabled' : ''; ?>>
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
                                    <option value="<?php echo $term['id']; ?>" <?php echo ($term_id == $term['id']) ? 'selected' : ''; ?>>
                                        <?php echo $term_display; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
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
                                    <?php foreach ($students as $student): 
                                        $student_id_value = $student['id'] ?? 0;
                                        $is_active = ($student_id == $student_id_value);
                                    ?>
                                        <a href="?academic_year=<?php echo urlencode($academic_year); ?>&class_id=<?php echo $class_id; ?>&section_id=<?php echo $section_id; ?>&term_id=<?php echo $term_id; ?>&student_id=<?php echo $student_id_value; ?>"
                                           class="block student-card <?php echo $is_active ? 'active' : ''; ?>">
                                            <div class="flex items-center">
                                                <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center mr-3">
                                                    <span class="font-bold text-blue-700"><?php echo htmlspecialchars($student['roll_number'] ?? ''); ?></span>
                                                </div>
                                                <div class="flex-1">
                                                    <h4 class="font-medium text-gray-900"><?php echo htmlspecialchars($student['full_name'] ?? ''); ?></h4>
                                                    <p class="text-xs text-gray-500">ID: <?php echo htmlspecialchars($student['student_id'] ?? ''); ?></p>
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
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center">
                                        <div class="w-16 h-16 bg-blue-100 rounded-xl flex items-center justify-center mr-4">
                                            <i class="fas fa-user-graduate text-blue-600 text-2xl"></i>
                                        </div>
                                        <div>
                                            <h2 class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($selected_student['full_name']); ?></h2>
                                            <div class="flex flex-wrap gap-2 mt-1">
                                                <span class="text-sm bg-blue-100 text-blue-800 px-2 py-1 rounded">Roll No: <?php echo htmlspecialchars($selected_student['roll_number']); ?></span>
                                                <span class="text-sm bg-gray-100 text-gray-800 px-2 py-1 rounded">ID: <?php echo htmlspecialchars($selected_student['student_id']); ?></span>
                                                <span class="text-sm bg-green-100 text-green-800 px-2 py-1 rounded">
                                                    Term <?php echo $term_order; ?>: 
                                                    <?php 
                                                    if ($term_order == 1) echo 'First';
                                                    elseif ($term_order == 2) echo 'Second';
                                                    else echo 'Third';
                                                    ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-sm text-gray-600">Academic Year</p>
                                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($academic_year); ?></p>
                                        <p class="text-xs text-gray-500 mt-1">
                                            <?php echo count($student_subjects); ?> subjects assigned to you
                                        </p>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Subjects & Scores -->
                            <div class="dashboard-card mb-6">
                                <div class="flex items-center justify-between mb-4">
                                    <h3 class="text-lg font-semibold text-gray-800">
                                        Your Subjects 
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
                                                        ?>
                                                    </th>
                                                    <th class="px-3 py-3 text-center text-xs font-medium text-gray-500 uppercase">Grade</th>
                                                </tr>
                                            </thead>
                                            <tbody class="bg-white divide-y divide-gray-200">
                                                <?php foreach ($student_subjects as $subject): 
                                                    $subject_id_val = $subject['id'] ?? 0;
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
                                                ?>
                                                    <tr class="hover:bg-gray-50" data-subject-id="<?php echo $subject_id_val; ?>">
                                                        <td class="px-3 py-3 whitespace-nowrap">
                                                            <div class="font-medium text-gray-900"><?php echo htmlspecialchars($subject['subject_name'] ?? ''); ?></div>
                                                        </td>
                                                        <td class="px-3 py-3 whitespace-nowrap text-center">
                                                            <input type="number" class="score-input-small ca1-score" 
                                                                   value="<?php echo $ca1; ?>"
                                                                   min="0" max="10" step="0.5" data-max="10">
                                                        </td>
                                                        <td class="px-3 py-3 whitespace-nowrap text-center">
                                                            <input type="number" class="score-input-small ca2-score" 
                                                                   value="<?php echo $ca2; ?>"
                                                                   min="0" max="10" step="0.5" data-max="10">
                                                        </td>
                                                        <td class="px-3 py-3 whitespace-nowrap text-center">
                                                            <input type="number" class="score-input-small ca3-score" 
                                                                   value="<?php echo $ca3; ?>"
                                                                   min="0" max="5" step="0.5" data-max="5">
                                                        </td>
                                                        <td class="px-3 py-3 whitespace-nowrap text-center">
                                                            <input type="number" class="score-input-small ca4-score" 
                                                                   value="<?php echo $ca4; ?>"
                                                                   min="0" max="5" step="0.5" data-max="5">
                                                        </td>
                                                        <td class="px-3 py-3 whitespace-nowrap text-center">
                                                            <input type="number" class="score-input-small exam-score" 
                                                                   value="<?php echo $exam; ?>"
                                                                   min="0" max="70" step="0.5" data-max="70">
                                                        </td>
                                                        <td class="px-3 py-3 whitespace-nowrap text-center font-semibold text-blue-700">
                                                            <span class="term-total total-score"><?php echo number_format($total, 1); ?></span>
                                                        </td>
                                                        <td class="px-3 py-3 whitespace-nowrap text-center">
                                                            <span class="grade-badge grade-<?php echo strtolower($grade); ?> grade-display">
                                                                <?php echo $grade; ?>
                                                            </span>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    
                                    <div class="mt-4 text-sm text-gray-600">
                                        <p><strong>Note:</strong> You can only record scores for subjects allocated to you in the timetable.</p>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-8">
                                        <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                            <i class="fas fa-book text-gray-400 text-2xl"></i>
                                        </div>
                                        <h4 class="text-lg font-medium text-gray-700 mb-2">No Subjects Allocated</h4>
                                        <p class="text-gray-500">
                                            You don't have any subjects allocated for this class, section, and term.<br>
                                            <span class="text-sm">Please contact the administrator to allocate subjects to you.</span>
                                        </p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <!-- No Student Selected -->
                            <div class="dashboard-card text-center py-12">
                                <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                    <i class="fas fa-user text-gray-400 text-3xl"></i>
                                </div>
                                <h3 class="text-lg font-medium text-gray-700 mb-2">Select a Student</h3>
                                <p class="text-gray-500">Click on a student from the list to record their scores.</p>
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
                        Please select an academic year, class, section, and term to view students.
                        <br><br>
                        <strong>You can only see:</strong>
                        <br>
                        ✓ Classes where you have subjects allocated
                        <br>
                        ✓ Sections where you teach
                        <br>
                        ✓ Your allocated subjects only
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </main>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
    // Toast Notification System
    class Toast {
        static show(message, type = 'info') {
            const types = {
                'success': { icon: 'fa-check-circle', title: 'Success!' },
                'error': { icon: 'fa-times-circle', title: 'Error!' },
                'warning': { icon: 'fa-exclamation-triangle', title: 'Warning!' },
                'info': { icon: 'fa-info-circle', title: 'Info' }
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
                    <button class="toast-close" onclick="document.getElementById('${toastId}').remove()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;
            
            $('.toast-container').append(toastHtml);
            setTimeout(() => $(`#${toastId}`).fadeOut(300, function() { $(this).remove(); }), 5000);
        }
    }
    
    $(document).ready(function() {
        // Auto-submit when year changes
        $('#year_filter').change(function() {
            const year = $(this).val();
            if (year) {
                window.location.href = '?academic_year=' + encodeURIComponent(year);
            }
        });
        
        // Auto-submit when class changes
        $('#class_filter').change(function() {
            const year = $('#year_filter').val();
            const classId = $(this).val();
            if (year && classId) {
                window.location.href = '?academic_year=' + encodeURIComponent(year) + '&class_id=' + classId;
            }
        });
        
        // Auto-submit when section changes
        $('#section_filter').change(function() {
            const year = $('#year_filter').val();
            const classId = $('#class_filter').val();
            const sectionId = $(this).val();
            if (year && classId && sectionId) {
                window.location.href = '?academic_year=' + encodeURIComponent(year) + 
                                      '&class_id=' + classId + 
                                      '&section_id=' + sectionId;
            }
        });
        
        // Auto-submit when term changes
        $('#term_filter').change(function() {
            const year = $('#year_filter').val();
            const classId = $('#class_filter').val();
            const sectionId = $('#section_filter').val();
            const termId = $(this).val();
            if (year && classId && sectionId && termId) {
                window.location.href = '?academic_year=' + encodeURIComponent(year) + 
                                      '&class_id=' + classId + 
                                      '&section_id=' + sectionId + 
                                      '&term_id=' + termId;
            }
        });
        
        // Calculate totals when scores change
        $(document).on('input', '.score-input-small', function() {
            const row = $(this).closest('tr');
            calculateRowTotals(row);
        });
        
        // Save All Scores button
        $('#saveAllScoresBtn').click(saveAllSubjectScores);
        
        // Initialize calculations
        $('tr').each(function() { calculateRowTotals($(this)); });
    });
    
    function calculateRowTotals(row) {
        if (!row.length) return;
        
        const ca1 = parseFloat(row.find('.ca1-score').val()) || 0;
        const ca2 = parseFloat(row.find('.ca2-score').val()) || 0;
        const ca3 = parseFloat(row.find('.ca3-score').val()) || 0;
        const ca4 = parseFloat(row.find('.ca4-score').val()) || 0;
        const exam = parseFloat(row.find('.exam-score').val()) || 0;
        
        // Validate maximums
        if (ca1 > 10) row.find('.ca1-score').val(10);
        if (ca2 > 10) row.find('.ca2-score').val(10);
        if (ca3 > 5) row.find('.ca3-score').val(5);
        if (ca4 > 5) row.find('.ca4-score').val(5);
        if (exam > 70) row.find('.exam-score').val(70);
        
        const total = Math.min(ca1 + ca2 + ca3 + ca4 + exam, 100);
        row.find('.term-total').text(total.toFixed(1));
        
        const grade = calculateGrade(total);
        const gradeElement = row.find('.grade-display');
        gradeElement.removeClass().addClass('grade-badge grade-display grade-' + grade.toLowerCase()).text(grade);
    }
    
    function calculateGrade(total) {
        if (total >= 90) return 'A+';
        if (total >= 80) return 'A';
        if (total >= 70) return 'B+';
        if (total >= 60) return 'B';
        if (total >= 50) return 'C';
        if (total >= 40) return 'D';
        return 'F';
    }
    
    function saveAllSubjectScores() {
        const subjectsData = [];
        let hasErrors = false;
        
        $('tr[data-subject-id]').each(function() {
            const subjectId = $(this).data('subject-id');
            const ca1 = parseFloat($(this).find('.ca1-score').val()) || 0;
            const ca2 = parseFloat($(this).find('.ca2-score').val()) || 0;
            const ca3 = parseFloat($(this).find('.ca3-score').val()) || 0;
            const ca4 = parseFloat($(this).find('.ca4-score').val()) || 0;
            const exam = parseFloat($(this).find('.exam-score').val()) || 0;
            
            if (ca1 > 10 || ca2 > 10 || ca3 > 5 || ca4 > 5 || exam > 70) {
                hasErrors = true;
                return false;
            }
            
            const total = ca1 + ca2 + ca3 + ca4 + exam;
            if (total > 100) {
                hasErrors = true;
                return false;
            }
            
            subjectsData.push({
                subject_id: subjectId,
                ca1_score: ca1,
                ca2_score: ca2,
                ca3_score: ca3,
                ca4_score: ca4,
                exam_score: exam,
                total_score: total,
                grade: calculateGrade(total)
            });
        });
        
        if (hasErrors) {
            Toast.show('Please fix scores that exceed maximum limits', 'error');
            return;
        }
        
        if (subjectsData.length === 0) {
            Toast.show('No scores to save', 'warning');
            return;
        }
        
        const saveBtn = $('#saveAllScoresBtn');
        saveBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-2"></i> Saving...');
        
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
                    Toast.show(`${response.saved_count || subjectsData.length} scores saved!`, 'success');
                    setTimeout(() => location.reload(), 2000);
                } else {
                    Toast.show(response.message || 'Failed to save scores', 'error');
                }
            },
            error: function() {
                Toast.show('Error saving scores', 'error');
            },
            complete: function() {
                saveBtn.prop('disabled', false).html('<i class="fas fa-save mr-2"></i> Save All Scores');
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