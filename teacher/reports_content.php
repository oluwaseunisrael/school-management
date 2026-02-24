<?php
// This file works when included directly (not via AJAX)
// It gets data from $_GET parameters when included in report.php

// Get filter parameters
$academic_year = $_GET['academic_year'] ?? '';
$term_id = $_GET['term_id'] ?? 'all';
$class_id = $_GET['class_id'] ?? 'all';
$section_id = $_GET['section_id'] ?? 'all';


$teacher_id = $_SESSION['user_id'] ?? 0;

if ($teacher_id == 0) {
    echo '<div class="dashboard-card p-8 text-center">
            <div class="text-red-400 text-6xl mb-3">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <h3 class="text-lg font-medium text-gray-600 dark:text-gray-300 mb-2">Session Error</h3>
            <p class="text-gray-500 dark:text-gray-400">Please log in again.</p>
          </div>';
    return;
}

// Database connection
include '../config/conn.php';

// Verify teacher has access to this class/section
function hasAccess($conn, $teacher_id, $class_id, $section_id) {
    // Check if teacher is class teacher
    $query = "SELECT id FROM classes WHERE id = ? AND class_teacher_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $class_id, $teacher_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) return true;
    
    // Check if teacher is section teacher
    $query = "SELECT id FROM sections WHERE id = ? AND section_teacher_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $section_id, $teacher_id);
    $stmt->execute();
    return $stmt->get_result()->num_rows > 0;
}

if (!hasAccess($conn, $teacher_id, $class_id, $section_id)) {
    echo '<div class="dashboard-card p-8 text-center">
            <div class="text-yellow-400 text-6xl mb-3">
                <i class="fas fa-lock"></i>
            </div>
            <h3 class="text-lg font-medium text-gray-600 dark:text-gray-300 mb-2">Access Denied</h3>
            <p class="text-gray-500 dark:text-gray-400">You do not have access to this class/section.</p>
          </div>';
    $conn->close();
    return;
}

// Fetch students
$students = [];
$query = "SELECT s.id, s.student_id, s.full_name, s.roll_number 
          FROM students s 
          WHERE s.class = ? AND s.section = ? AND s.status = 'active' 
          ORDER BY s.roll_number";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $class_id, $section_id);
$stmt->execute();
$result = $stmt->get_result();

while ($student = $result->fetch_assoc()) {
    $student['has_results'] = hasStudentTermResults($conn, $student['id'], $term_id);
    $students[] = $student;
}
$stmt->close();

// Get names for display
$class_name = getClassName($conn, $class_id);
$section_name = getSectionName($conn, $section_id);
$term_name = getTermName($conn, $term_id);

// Generate HTML
?>

<div class="dashboard-card">
    <div class="flex flex-col md:flex-row md:items-center justify-between mb-6 gap-4">
        <div>
            <h3 class="text-lg font-bold text-gray-900 dark:text-white">
                Students in <?php echo htmlspecialchars($class_name); ?> - <?php echo htmlspecialchars($section_name); ?>
            </h3>
            <p class="text-gray-600 dark:text-gray-300 text-sm mt-1">
                Term: <?php echo htmlspecialchars($term_name); ?>
            </p>
        </div>
        <div class="flex items-center gap-3">
            <span class="px-3 py-1 bg-blue-100 dark:bg-blue-900 text-blue-800 dark:text-blue-300 text-sm font-medium rounded-full">
                <?php echo count($students); ?> Students
            </span>
            <button onclick="loadStudents()" class="btn-secondary px-3 py-1 text-sm">
                <i class="fas fa-redo mr-1"></i> Refresh
            </button>
        </div>
    </div>
    
    <?php if (!empty($students)): ?>
        <div class="overflow-x-auto">
            <table class="min-w-full bg-white dark:bg-gray-800 rounded-lg overflow-hidden">
                <thead class="bg-gray-100 dark:bg-gray-700">
                    <tr>
                        <th class="py-3 px-4 text-left text-sm font-medium text-gray-700 dark:text-gray-300">Roll No</th>
                        <th class="py-3 px-4 text-left text-sm font-medium text-gray-700 dark:text-gray-300">Student ID</th>
                        <th class="py-3 px-4 text-left text-sm font-medium text-gray-700 dark:text-gray-300">Name</th>
                        <th class="py-3 px-4 text-left text-sm font-medium text-gray-700 dark:text-gray-300">Status</th>
                        <th class="py-3 px-4 text-left text-sm font-medium text-gray-700 dark:text-gray-300">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $student): ?>
                    <tr class="border-b border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700">
                        <td class="py-3 px-4"><?php echo htmlspecialchars($student['roll_number']); ?></td>
                        <td class="py-3 px-4"><?php echo htmlspecialchars($student['student_id']); ?></td>
                        <td class="py-3 px-4"><?php echo htmlspecialchars($student['full_name']); ?></td>
                        <td class="py-3 px-4">
                            <?php if ($student['has_results']): ?>
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300">
                                    <i class="fas fa-check-circle mr-1"></i> Results Available
                                </span>
                            <?php else: ?>
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300">
                                    <i class="fas fa-times-circle mr-1"></i> No Results
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="py-3 px-4">
                            <div class="flex gap-2">
                                <?php if ($student['has_results']): ?>
                                    <button onclick="viewReport(<?php echo $student['id']; ?>)" 
                                            class="btn-primary px-3 py-1 text-sm flex items-center">
                                        <i class="fas fa-eye mr-1"></i> View
                                    </button>
                                    <button onclick="printReport(<?php echo $student['id']; ?>)" 
                                            class="btn-secondary px-3 py-1 text-sm flex items-center">
                                        <i class="fas fa-print mr-1"></i> Print
                                    </button>
                                <?php else: ?>
                                    <span class="px-3 py-1 text-sm text-gray-500 flex items-center cursor-not-allowed">
                                        <i class="fas fa-eye-slash mr-1"></i> No Results
                                    </span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <div class="mt-6 pt-6 border-t border-gray-200 dark:border-gray-700">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="text-sm text-gray-500">
                    <i class="fas fa-info-circle mr-1"></i>
                    Click "View" to see detailed report, "Print" to generate printable version
                </div>
                <div class="flex gap-2">
                    <button onclick="exportReports()" class="btn-secondary px-4 py-2 text-sm">
                        <i class="fas fa-download mr-1"></i> Export List
                    </button>
                </div>
            </div>
        </div>
        
    <?php else: ?>
        <div class="text-center py-12">
            <div class="text-gray-400 text-6xl mb-4">
                <i class="fas fa-users-slash"></i>
            </div>
            <h3 class="text-lg font-medium text-gray-600 dark:text-gray-300 mb-2">No Students Found</h3>
            <p class="text-gray-500 dark:text-gray-400 mb-6">
                There are no active students in <?php echo htmlspecialchars($class_name); ?> - <?php echo htmlspecialchars($section_name); ?>
            </p>
            <button onclick="loadStudents()" class="btn-primary">
                <i class="fas fa-redo mr-2"></i> Try Again
            </button>
        </div>
    <?php endif; ?>
</div>

<?php
// Helper functions
function hasStudentTermResults($conn, $student_id, $term_id) {
    $query = "SELECT COUNT(*) as result_count 
              FROM exam_results 
              WHERE student_id = ? AND term_id = ? AND is_released = 1";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $student_id, $term_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return $result['result_count'] > 0;
}

function getClassName($conn, $class_id) {
    $query = "SELECT class_name FROM classes WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $class_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return $result['class_name'] ?? '';
}

function getSectionName($conn, $section_id) {
    $query = "SELECT section_name FROM sections WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $section_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return $result['section_name'] ?? '';
}

function getTermName($conn, $term_id) {
    $query = "SELECT term_name FROM terms WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $term_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return $result['term_name'] ?? '';
}

$conn->close();
?>