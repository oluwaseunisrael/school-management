<?php
ob_start();
include 'include/header.php';
include '../config/conn.php';

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'teacher') {
    header("Location: ../login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$assignment_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Initialize variables
$assignment = null;
$submissions = [];
$success = '';
$error = '';

// Fetch assignment details
if ($assignment_id > 0) {
    $assignment_query = "SELECT a.*, c.class_name, s.section_name, sub.subject_name, u.full_name as teacher_name
                         FROM assignments a
                         JOIN classes c ON a.class_id = c.id
                         JOIN sections s ON a.section_id = s.id
                         JOIN subjects sub ON a.subject_id = sub.id
                         JOIN users u ON a.teacher_id = u.id
                         WHERE a.id = $assignment_id AND a.teacher_id = $teacher_id";
    
    $assignment_result = mysqli_query($conn, $assignment_query);
    
    if ($assignment_result && mysqli_num_rows($assignment_result) > 0) {
        $assignment = mysqli_fetch_assoc($assignment_result);
        
        // Fetch submissions for this assignment
        $submissions_query = "SELECT asub.*, s.full_name as student_name, s.student_id
                              FROM assignment_submissions asub
                              JOIN students s ON asub.student_id = s.id
                              WHERE asub.assignment_id = $assignment_id
                              ORDER BY asub.submitted_at DESC";
        $submissions_result = mysqli_query($conn, $submissions_query);
        
        if ($submissions_result && mysqli_num_rows($submissions_result) > 0) {
            while ($submission = mysqli_fetch_assoc($submissions_result)) {
                $submissions[] = $submission;
            }
        }
    } else {
        $error = "Assignment not found or you don't have permission to view it.";
    }
} else {
    $error = "Invalid assignment ID.";
}

// Handle grading submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['grade_assignment'])) {
    $submission_id = intval($_POST['submission_id']);
    $grade = floatval($_POST['grade']);
    $feedback = mysqli_real_escape_string($conn, $_POST['feedback']);
    
    // Validate grade
    if ($grade < 0 || $grade > $assignment['max_marks']) {
        $error = "Grade must be between 0 and " . $assignment['max_marks'];
    } else {
        $update_query = "UPDATE assignment_submissions 
                         SET grade = $grade, feedback = '$feedback', graded_at = NOW() 
                         WHERE id = $submission_id";
        
        if (mysqli_query($conn, $update_query)) {
            $success = "Assignment graded successfully!";
            
            // Refresh submissions data
            $submissions_result = mysqli_query($conn, $submissions_query);
            $submissions = [];
            if ($submissions_result && mysqli_num_rows($submissions_result) > 0) {
                while ($submission = mysqli_fetch_assoc($submissions_result)) {
                    $submissions[] = $submission;
                }
            }
        } else {
            $error = "Failed to grade assignment. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Assignment - Teacher Portal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <main class="main">
<div class="container mx-auto px-4 py-8">
    <!-- Header -->
    <div class="flex justify-between items-center mb-8">
        <div>
            <h1 class="text-2xl md:text-3xl font-bold text-gray-900 mb-2">Assignment Details</h1>
            <p class="text-gray-600">View and grade student submissions</p>
        </div>
        <div class="flex gap-2">
            <a href="assignment.php" class="btn-secondary">
                <i class="fas fa-arrow-left mr-2"></i> Back to Assignments
            </a>
            <?php if ($assignment): ?>
            <a href="edit_assignment.php?id=<?php echo $assignment_id; ?>" class="btn-primary">
                <i class="fas fa-edit mr-2"></i> Edit Assignment
            </a>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert-error mb-6">
            <i class="fas fa-exclamation-circle mr-2"></i>
            <?php echo $error; ?>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($success)): ?>
        <div class="alert-success mb-6">
            <i class="fas fa-check-circle mr-2"></i>
            <?php echo $success; ?>
        </div>
    <?php endif; ?>

    <?php if ($assignment): ?>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Left Column: Assignment Info -->
        <div class="lg:col-span-2 space-y-8">
            <!-- Assignment Header Card -->
            <div class="dashboard-card">
                <div class="flex items-start gap-4 mb-4">
                    <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-file-alt text-blue-600 text-xl"></i>
                    </div>
                    <div class="flex-1">
                        <h2 class="text-xl font-bold text-gray-900"><?php echo htmlspecialchars($assignment['title']); ?></h2>
                        <div class="flex flex-wrap gap-3 mt-2">
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm bg-blue-100 text-blue-800">
                                <i class="fas fa-book mr-1"></i> <?php echo htmlspecialchars($assignment['subject_name']); ?>
                            </span>
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm bg-green-100 text-green-800">
                                <i class="fas fa-graduation-cap mr-1"></i> <?php echo htmlspecialchars($assignment['class_name']); ?>
                            </span>
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm bg-purple-100 text-purple-800">
                                <i class="fas fa-layer-group mr-1"></i> <?php echo htmlspecialchars($assignment['section_name']); ?>
                            </span>
                        </div>
                    </div>
                    <?php if (strtotime($assignment['due_date']) < time()): ?>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-red-100 text-red-800">
                        <i class="fas fa-clock mr-1"></i> Overdue
                    </span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Assignment Details Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Due Date & Marks -->
                <div class="dashboard-card">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Timeline & Marks</h3>
                    <div class="space-y-4">
                        <div>
                            <p class="text-sm text-gray-600 mb-1">Due Date</p>
                            <div class="flex items-center gap-2">
                                <i class="fas fa-calendar-alt text-blue-500"></i>
                                <p class="font-medium text-gray-900"><?php echo date('M j, Y g:i A', strtotime($assignment['due_date'])); ?></p>
                            </div>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600 mb-1">Created On</p>
                            <div class="flex items-center gap-2">
                                <i class="fas fa-clock text-blue-500"></i>
                                <p class="font-medium text-gray-900"><?php echo date('M j, Y g:i A', strtotime($assignment['created_at'])); ?></p>
                            </div>
                        </div>
                        <?php if ($assignment['max_marks'] > 0): ?>
                        <div>
                            <p class="text-sm text-gray-600 mb-1">Maximum Marks</p>
                            <div class="flex items-center gap-2">
                                <i class="fas fa-star text-yellow-500"></i>
                                <p class="font-medium text-gray-900"><?php echo $assignment['max_marks']; ?> marks</p>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Submission Stats -->
                <div class="dashboard-card">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Submission Statistics</h3>
                    <div class="space-y-4">
                        <?php
                        // Get total students in the class
                        $total_students_query = "SELECT COUNT(*) as total FROM students 
                                                WHERE class = {$assignment['class_id']} 
                                                AND section = {$assignment['section_id']} 
                                                AND status = 'active'";
                        $total_students_result = mysqli_query($conn, $total_students_query);
                        $total_students = mysqli_fetch_assoc($total_students_result)['total'];
                        
                        $submitted_count = count($submissions);
                        $graded_count = 0;
                        $pending_count = $total_students - $submitted_count;
                        
                        foreach ($submissions as $submission) {
                            if (!is_null($submission['grade'])) {
                                $graded_count++;
                            }
                        }
                        
                        $submission_rate = $total_students > 0 ? round(($submitted_count / $total_students) * 100, 1) : 0;
                        $grading_rate = $submitted_count > 0 ? round(($graded_count / $submitted_count) * 100, 1) : 0;
                        ?>
                        
                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <p class="text-sm text-gray-600">Total Students</p>
                                <p class="font-medium text-gray-900"><?php echo $total_students; ?></p>
                            </div>
                        </div>
                        
                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <p class="text-sm text-gray-600">Submitted</p>
                                <p class="font-medium text-gray-900"><?php echo $submitted_count; ?> (<?php echo $submission_rate; ?>%)</p>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2">
                                <div class="bg-green-500 h-2 rounded-full" style="width: <?php echo $submission_rate; ?>%"></div>
                            </div>
                        </div>
                        
                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <p class="text-sm text-gray-600">Graded</p>
                                <p class="font-medium text-gray-900"><?php echo $graded_count; ?> (<?php echo $grading_rate; ?>%)</p>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2">
                                <div class="bg-blue-500 h-2 rounded-full" style="width: <?php echo $grading_rate; ?>%"></div>
                            </div>
                        </div>
                        
                        <?php if ($pending_count > 0): ?>
                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <p class="text-sm text-gray-600">Pending</p>
                                <p class="font-medium text-gray-900"><?php echo $pending_count; ?></p>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2">
                                <div class="bg-yellow-500 h-2 rounded-full" style="width: <?php echo round(($pending_count / $total_students) * 100, 1); ?>%"></div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Description & Files -->
            <div class="dashboard-card">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Assignment Content</h3>
                
                <?php if (!empty($assignment['description'])): ?>
                <div class="mb-6">
                    <h4 class="font-medium text-gray-900 mb-2">Description</h4>
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <p class="text-gray-800 whitespace-pre-line"><?php echo nl2br(htmlspecialchars($assignment['description'])); ?></p>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($assignment['file_path'])): ?>
                <div>
                    <h4 class="font-medium text-gray-900 mb-2">Attached Files</h4>
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-blue-100 rounded flex items-center justify-center">
                                <i class="fas fa-file text-blue-600"></i>
                            </div>
                            <div>
                                <p class="font-medium text-gray-900">Assignment File</p>
                                <p class="text-sm text-gray-600">Click to download</p>
                            </div>
                        </div>
                        <a href="../<?php echo htmlspecialchars($assignment['file_path']); ?>" 
                           class="btn-primary" download>
                            <i class="fas fa-download mr-2"></i> Download
                        </a>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Student Submissions -->
            <div class="dashboard-card">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-lg font-semibold text-gray-900">Student Submissions</h3>
                    <div class="text-sm text-gray-600">
                        <?php echo $submitted_count; ?> of <?php echo $total_students; ?> submitted
                    </div>
                </div>

                <?php if (count($submissions) > 0): ?>
                    <div class="space-y-4">
                        <?php foreach ($submissions as $submission): ?>
                        <div class="border border-gray-200 rounded-lg p-4 hover:bg-gray-50 transition duration-150">
                            <div class="flex justify-between items-start mb-3">
                                <div>
                                    <h4 class="font-medium text-gray-900"><?php echo htmlspecialchars($submission['student_name']); ?></h4>
                                    <p class="text-sm text-gray-600">ID: <?php echo htmlspecialchars($submission['student_id']); ?></p>
                                </div>
                                <div class="text-right">
                                    <p class="text-sm text-gray-600">Submitted</p>
                                    <p class="font-medium text-gray-900"><?php echo date('M j, g:i A', strtotime($submission['submitted_at'])); ?></p>
                                </div>
                            </div>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-3">
                                <?php if (!empty($submission['submission_text'])): ?>
                                <div>
                                    <p class="text-sm font-medium text-gray-900 mb-1">Text Answer</p>
                                    <div class="bg-gray-50 p-3 rounded">
                                        <p class="text-gray-800"><?php echo nl2br(htmlspecialchars(substr($submission['submission_text'], 0, 200))); ?><?php echo strlen($submission['submission_text']) > 200 ? '...' : ''; ?></p>
                                        <?php if (strlen($submission['submission_text']) > 200): ?>
                                        <button onclick="toggleAnswer(<?php echo $submission['id']; ?>)" 
                                                class="text-blue-600 hover:text-blue-800 text-sm mt-2">
                                            View Full Answer
                                        </button>
                                        <div id="answer-<?php echo $submission['id']; ?>" class="hidden mt-2">
                                            <div class="bg-gray-100 p-3 rounded">
                                                <?php echo nl2br(htmlspecialchars($submission['submission_text'])); ?>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($submission['submission_file'])): ?>
                                <div>
                                    <p class="text-sm font-medium text-gray-900 mb-1">Submitted File</p>
                                    <a href="../uploads/assignment_answers/<?php echo htmlspecialchars($submission['submission_file']); ?>" 
                                       class="inline-flex items-center gap-2 text-blue-600 hover:text-blue-800" download>
                                        <i class="fas fa-download"></i>
                                        <span>Download File</span>
                                    </a>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="flex justify-between items-center pt-3 border-t border-gray-200">
                                <div>
                                    <?php if (!is_null($submission['grade'])): ?>
                                    <div>
                                        <p class="text-sm font-medium text-gray-900">Grade: 
                                            <span class="text-green-600"><?php echo $submission['grade']; ?>/<?php echo $assignment['max_marks']; ?></span>
                                        </p>
                                        <?php if (!empty($submission['feedback'])): ?>
                                        <button onclick="toggleFeedback(<?php echo $submission['id']; ?>)" 
                                                class="text-blue-600 hover:text-blue-800 text-sm">
                                            View Feedback
                                        </button>
                                        <div id="feedback-<?php echo $submission['id']; ?>" class="hidden mt-2">
                                            <div class="bg-blue-50 p-3 rounded border border-blue-200">
                                                <p class="text-gray-800"><?php echo nl2br(htmlspecialchars($submission['feedback'])); ?></p>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    <?php else: ?>
                                    <span class="text-yellow-600 font-medium">Not graded yet</span>
                                    <?php endif; ?>
                                </div>
                                
                                <button onclick="openGradeModal(<?php echo $submission['id']; ?>, '<?php echo htmlspecialchars($submission['student_name']); ?>', <?php echo $submission['grade'] ?? 'null'; ?>, `<?php echo isset($submission['feedback']) ? htmlspecialchars($submission['feedback']) : ''; ?>`)" 
                                        class="btn-primary">
                                    <i class="fas fa-edit mr-2"></i> Grade
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-12">
                        <div class="text-gray-400 text-5xl mb-4">
                            <i class="fas fa-inbox"></i>
                        </div>
                        <h3 class="text-lg font-medium text-gray-600 mb-2">No submissions yet</h3>
                        <p class="text-gray-500">Students haven't submitted their work for this assignment.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right Column: Quick Actions & Info -->
        <div class="space-y-8">
            <!-- Teacher Info -->
            <div class="dashboard-card">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Created By</h3>
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-user-tie text-blue-600"></i>
                    </div>
                    <div>
                        <p class="font-medium text-gray-900"><?php echo htmlspecialchars($assignment['teacher_name']); ?></p>
                        <p class="text-sm text-gray-600">Teacher</p>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="dashboard-card">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Quick Actions</h3>
                <div class="space-y-3">
                    <a href="edit_assignment.php?id=<?php echo $assignment_id; ?>" class="btn-secondary w-full flex items-center justify-center gap-2">
                        <i class="fas fa-edit"></i> Edit Assignment
                    </a>
                    <a href="assignment.php" class="btn-secondary w-full flex items-center justify-center gap-2">
                        <i class="fas fa-list"></i> View All Assignments
                    </a>
                    <?php if (!empty($assignment['file_path'])): ?>
                    <a href="../<?php echo htmlspecialchars($assignment['file_path']); ?>" 
                       class="btn-primary w-full flex items-center justify-center gap-2" download>
                        <i class="fas fa-download"></i> Download Assignment
                    </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Due Date Status -->
            <div class="dashboard-card">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Due Date Status</h3>
                <div class="text-center">
                    <?php
                    $now = time();
                    $due_date = strtotime($assignment['due_date']);
                    $time_left = $due_date - $now;
                    
                    if ($time_left > 0) {
                        $days_left = floor($time_left / (60 * 60 * 24));
                        $hours_left = floor(($time_left % (60 * 60 * 24)) / (60 * 60));
                        
                        if ($days_left > 0) {
                            echo '<div class="text-3xl font-bold text-green-600 mb-2">' . $days_left . '</div>';
                            echo '<p class="text-gray-600">Days Remaining</p>';
                        } else {
                            echo '<div class="text-3xl font-bold text-yellow-600 mb-2">' . $hours_left . '</div>';
                            echo '<p class="text-gray-600">Hours Remaining</p>';
                        }
                    } else {
                        echo '<div class="text-3xl font-bold text-red-600 mb-2">Overdue</div>';
                        echo '<p class="text-gray-600">Assignment is past due</p>';
                    }
                    ?>
                    <p class="text-sm text-gray-500 mt-4">Due: <?php echo date('M j, Y', $due_date); ?></p>
                </div>
            </div>

            <!-- Stats Summary -->
            <div class="dashboard-card">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Summary</h3>
                <div class="space-y-3">
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600">Total Students</span>
                        <span class="font-medium text-gray-900"><?php echo $total_students; ?></span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600">Submitted</span>
                        <span class="font-medium text-green-600"><?php echo $submitted_count; ?></span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600">Graded</span>
                        <span class="font-medium text-blue-600"><?php echo $graded_count; ?></span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600">Pending</span>
                        <span class="font-medium text-yellow-600"><?php echo $submitted_count - $graded_count; ?></span>
                    </div>
                    <div class="pt-3 border-t border-gray-200">
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600">Submission Rate</span>
                            <span class="font-medium text-gray-900"><?php echo $submission_rate; ?>%</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Grading Modal -->
    <div id="gradeModal" class="modal">
        <div class="modal-content max-w-lg">
            <div class="modal-header">
                <h3 class="text-lg font-bold text-gray-900">Grade Assignment</h3>
                <button onclick="closeGradeModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <p class="text-gray-600 mb-4">Grade submission for <span id="modalStudentName" class="font-medium text-gray-900"></span></p>
                
                <form method="POST" action="" class="space-y-4">
                    <input type="hidden" name="submission_id" id="modalSubmissionId">
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Grade (out of <?php echo $assignment['max_marks']; ?>)
                        </label>
                        <input type="number" name="grade" id="modalGrade" step="0.01" min="0" 
                               max="<?php echo $assignment['max_marks']; ?>" class="form-input" required>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Feedback (Optional)</label>
                        <textarea name="feedback" id="modalFeedback" rows="4" class="form-input" 
                                  placeholder="Provide constructive feedback for the student..."></textarea>
                    </div>
                    
                    <div class="flex justify-end gap-3 pt-4 border-t border-gray-200">
                        <button type="button" onclick="closeGradeModal()" class="btn-secondary">
                            Cancel
                        </button>
                        <button type="submit" name="grade_assignment" class="btn-primary">
                            <i class="fas fa-save mr-2"></i> Save Grade
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
</main>
    <script>
    function toggleAnswer(submissionId) {
        const answerDiv = document.getElementById('answer-' + submissionId);
        answerDiv.classList.toggle('hidden');
    }
    
    function toggleFeedback(submissionId) {
        const feedbackDiv = document.getElementById('feedback-' + submissionId);
        feedbackDiv.classList.toggle('hidden');
    }
    
    function openGradeModal(submissionId, studentName, currentGrade, currentFeedback) {
        document.getElementById('modalSubmissionId').value = submissionId;
        document.getElementById('modalStudentName').textContent = studentName;
        document.getElementById('modalGrade').value = currentGrade !== null ? currentGrade : '';
        document.getElementById('modalFeedback').value = currentFeedback !== null ? currentFeedback : '';
        document.getElementById('gradeModal').classList.add('active');
        document.body.style.overflow = 'hidden';
    }
    
    function closeGradeModal() {
        document.getElementById('gradeModal').classList.remove('active');
        document.body.style.overflow = 'auto';
    }
    
    // Close modal when clicking outside
    document.getElementById('gradeModal').addEventListener('click', function(e) {
        if (e.target.id === 'gradeModal') {
            closeGradeModal();
        }
    });
    </script>

    <?php else: ?>
        <div class="dashboard-card text-center py-12">
            <div class="text-yellow-500 text-5xl mb-4">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <h2 class="text-xl font-semibold text-gray-900 mb-2">Assignment Not Found</h2>
            <p class="text-gray-600 mb-6">The assignment you're looking for doesn't exist or you don't have permission to view it.</p>
            <a href="assignment.php" class="btn-primary inline-flex items-center">
                <i class="fas fa-arrow-left mr-2"></i> Back to Assignments
            </a>
        </div>
    <?php endif; ?>
</div>

<script>
// Close modal when clicking outside
document.querySelectorAll('.modal').forEach(modal => {
    modal.addEventListener('click', function(e) {
        if (e.target === this) {
            modal.classList.remove('active');
            document.body.style.overflow = 'auto';
        }
    });
});

// Make functions globally available
window.toggleAnswer = toggleAnswer;
window.toggleFeedback = toggleFeedback;
window.openGradeModal = openGradeModal;
window.closeGradeModal = closeGradeModal;
</script>

<style>
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

@keyframes spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

.animate-fadeIn {
    animation: fadeIn 0.3s ease-out;
}

.animate-spin {
    animation: spin 1s linear infinite;
}

/* Dashboard Card */
.dashboard-card {
    background: white;
    border-radius: 0.75rem;
    padding: 1.5rem;
    box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
}

/* Alerts */
.alert-error {
    background-color: #fee2e2;
    border: 1px solid #fecaca;
    color: #991b1b;
    padding: 1rem;
    border-radius: 0.5rem;
    display: flex;
    align-items: center;
}

.alert-success {
    background-color: #d1fae5;
    border: 1px solid #a7f3d0;
    color: #065f46;
    padding: 1rem;
    border-radius: 0.5rem;
    display: flex;
    align-items: center;
}

/* Buttons */
.btn-primary {
    background-color: #3b82f6;
    color: white;
    padding: 0.625rem 1.25rem;
    border-radius: 0.375rem;
    font-weight: 500;
    border: none;
    cursor: pointer;
    transition: background-color 0.2s;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
}

.btn-primary:hover {
    background-color: #2563eb;
}

.btn-secondary {
    background-color: #6b7280;
    color: white;
    padding: 0.625rem 1.25rem;
    border-radius: 0.375rem;
    font-weight: 500;
    border: none;
    cursor: pointer;
    transition: background-color 0.2s;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
}

.btn-secondary:hover {
    background-color: #4b5563;
}

/* Form Input */
.form-input {
    display: block;
    width: 100%;
    padding: 0.625rem;
    border-radius: 0.375rem;
    border: 1px solid #d1d5db;
    background-color: white;
    color: #111827;
    font-size: 0.875rem;
    line-height: 1.25rem;
}

.form-input:focus {
    outline: none;
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

/* Modal */
.modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    z-index: 1000;
    align-items: center;
    justify-content: center;
    padding: 1rem;
}

.modal.active {
    display: flex;
}

.modal-content {
    background-color: white;
    border-radius: 0.75rem;
    max-height: 90vh;
    overflow-y: auto;
    width: 100%;
    max-width: 32rem;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1.5rem;
    border-bottom: 1px solid #e5e7eb;
}

.modal-body {
    padding: 1.5rem;
}
</style>

</body>
</html>

<?php
include 'include/footer.php';
ob_end_flush();
?>