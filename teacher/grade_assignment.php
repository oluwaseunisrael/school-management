<?php
ob_start();
include 'include/header.php';
include '../config/conn.php';

$teacher_id = $_SESSION['user_id'];
$assignment_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Verify assignment belongs to teacher
$verify_query = "SELECT a.*, c.class_name, s.section_name, sub.subject_name, t.term_name
                FROM assignments a
                JOIN classes c ON a.class_id = c.id
                JOIN sections s ON a.section_id = s.id
                JOIN subjects sub ON a.subject_id = sub.id
                JOIN terms t ON a.term_id = t.id
                WHERE a.id = $assignment_id AND a.teacher_id = $teacher_id";
$verify_result = mysqli_query($conn, $verify_query);

if (mysqli_num_rows($verify_result) == 0) {
    header('Location: all_assignments.php');
    exit();
}

$assignment = mysqli_fetch_assoc($verify_result);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Grade Assignment - School Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
<div class="container mx-auto px-2 py-6">
    <div class="bg-white rounded-lg shadow-sm">
        <!-- Header -->
        <div class="p-6 border-b">
            <div class="flex justify-between items-start">
                <div>
                    <h2 class="text-2xl font-bold text-gray-800">Grade Assignment</h2>
                    <div class="mt-2 space-y-1">
                        <p class="text-gray-600">
                            <span class="font-medium">Title:</span> <?php echo htmlspecialchars($assignment['title']); ?>
                        </p>
                        <p class="text-gray-600">
                            <span class="font-medium">Class:</span> <?php echo htmlspecialchars($assignment['class_name'] . ' - ' . $assignment['section_name']); ?>
                        </p>
                        <p class="text-gray-600">
                            <span class="font-medium">Subject:</span> <?php echo htmlspecialchars($assignment['subject_name']); ?>
                        </p>
                        <p class="text-gray-600">
                            <span class="font-medium">Term:</span> <?php echo htmlspecialchars($assignment['term_name'] . ' (' . $assignment['academic_year'] . ')'); ?>
                        </p>
                    </div>
                </div>
                <a href="all_assignments.php" class="text-blue-600 hover:text-blue-800">
                    <i class="fas fa-arrow-left mr-1"></i> Back to Assignments
                </a>
            </div>
            
            <!-- Stats -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mt-6">
                <?php
                // Get submission statistics
                $stats_query = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'submitted' THEN 1 ELSE 0 END) as submitted,
                    SUM(CASE WHEN status = 'graded' THEN 1 ELSE 0 END) as graded,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending
                    FROM assignment_submissions 
                    WHERE assignment_id = $assignment_id";
                $stats_result = mysqli_query($conn, $stats_query);
                $stats = mysqli_fetch_assoc($stats_result);
                ?>
                
                <div class="bg-blue-50 p-4 rounded-lg">
                    <div class="text-blue-600 text-2xl font-bold"><?php echo $stats['total']; ?></div>
                    <div class="text-blue-700 font-medium">Total Students</div>
                </div>
                
                <div class="bg-green-50 p-4 rounded-lg">
                    <div class="text-green-600 text-2xl font-bold"><?php echo $stats['submitted']; ?></div>
                    <div class="text-green-700 font-medium">Submitted</div>
                </div>
                
                <div class="bg-purple-50 p-4 rounded-lg">
                    <div class="text-purple-600 text-2xl font-bold"><?php echo $stats['graded']; ?></div>
                    <div class="text-purple-700 font-medium">Graded</div>
                </div>
                
                <div class="bg-yellow-50 p-4 rounded-lg">
                    <div class="text-yellow-600 text-2xl font-bold"><?php echo $stats['pending']; ?></div>
                    <div class="text-yellow-700 font-medium">Pending</div>
                </div>
            </div>
        </div>

        <!-- Notification Area -->
        <div id="notificationArea" class="px-6 pt-6"></div>

        <!-- Submissions Table -->
        <div class="p-6">
            <form id="gradingForm" method="POST" action="ajax_grade_assignment.php">
                <input type="hidden" name="action" value="save_grades">
                <input type="hidden" name="assignment_id" value="<?php echo $assignment_id; ?>">
                
                <div class="overflow-x-auto">
                    <table class="min-w-full bg-white">
                        <thead class="bg-gray-200 text-gray-700">
                            <tr>
                                <th class="py-3 px-4 text-left">Student Name</th>
                                <th class="py-3 px-4 text-left">Submission Status</th>
                                <th class="py-3 px-4 text-left">Submitted File</th>
                                <th class="py-3 px-4 text-left">Submitted Date</th>
                                <th class="py-3 px-4 text-left">Marks (Max: <?php echo $assignment['max_marks'] ?: 'N/A'; ?>)</th>
                                <th class="py-3 px-4 text-left">Feedback</th>
                                <th class="py-3 px-4 text-left">Grade Status</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-600">
                            <?php
                            // Get all submissions for this assignment
                            $submissions_query = "SELECT asub.*, u.full_name, u.roll_number
                                                FROM assignment_submissions asub
                                                JOIN users u ON asub.student_id = u.id
                                                WHERE asub.assignment_id = $assignment_id
                                                ORDER BY u.full_name";
                            $submissions_result = mysqli_query($conn, $submissions_query);
                            
                            if (mysqli_num_rows($submissions_result) > 0) {
                                while ($submission = mysqli_fetch_assoc($submissions_result)) {
                                    $status_class = '';
                                    $status_text = '';
                                    
                                    switch ($submission['status']) {
                                        case 'submitted':
                                            $status_class = 'bg-blue-100 text-blue-800';
                                            $status_text = 'Submitted';
                                            break;
                                        case 'graded':
                                            $status_class = 'bg-green-100 text-green-800';
                                            $status_text = 'Graded';
                                            break;
                                        case 'late':
                                            $status_class = 'bg-red-100 text-red-800';
                                            $status_text = 'Late Submission';
                                            break;
                                        default:
                                            $status_class = 'bg-yellow-100 text-yellow-800';
                                            $status_text = 'Pending';
                                    }
                                    ?>
                                    <tr class="border-b border-gray-200 hover:bg-gray-50">
                                        <td class="py-3 px-4">
                                            <div class="font-medium"><?php echo htmlspecialchars($submission['full_name']); ?></div>
                                            <div class="text-sm text-gray-500">Roll No: <?php echo htmlspecialchars($submission['roll_number']); ?></div>
                                        </td>
                                        <td class="py-3 px-4">
                                            <span class="px-2 py-1 rounded text-xs font-medium <?php echo $status_class; ?>">
                                                <?php echo $status_text; ?>
                                            </span>
                                        </td>
                                        <td class="py-3 px-4">
                                            <?php if (!empty($submission['file_path'])): ?>
                                                <a href="../uploads/assignment_submissions/<?php echo $submission['file_path']; ?>" 
                                                   class="text-blue-600 hover:text-blue-800" download>
                                                    <i class="fas fa-download mr-1"></i> Download
                                                </a>
                                            <?php else: ?>
                                                <span class="text-gray-400">No file</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 px-4">
                                            <?php echo $submission['submitted_at'] ? date('M j, Y g:i A', strtotime($submission['submitted_at'])) : 'Not submitted'; ?>
                                        </td>
                                        <td class="py-3 px-4">
                                            <input type="number" 
                                                   name="marks[<?php echo $submission['id']; ?>]" 
                                                   value="<?php echo $submission['marks'] ?: ''; ?>"
                                                   min="0" 
                                                   max="<?php echo $assignment['max_marks'] ?: '100'; ?>"
                                                   step="0.5"
                                                   class="w-24 px-2 py-1 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        </td>
                                        <td class="py-3 px-4">
                                            <textarea name="feedback[<?php echo $submission['id']; ?>]" 
                                                      rows="2"
                                                      class="w-full px-2 py-1 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-blue-500"
                                                      placeholder="Enter feedback"><?php echo htmlspecialchars($submission['feedback'] ?? ''); ?></textarea>
                                        </td>
                                        <td class="py-3 px-4">
                                            <select name="grade_status[<?php echo $submission['id']; ?>]" 
                                                    class="px-2 py-1 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-blue-500">
                                                <option value="pending" <?php echo $submission['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                <option value="graded" <?php echo $submission['status'] == 'graded' ? 'selected' : ''; ?>>Graded</option>
                                                <option value="submitted" <?php echo $submission['status'] == 'submitted' ? 'selected' : ''; ?>>Submitted (Not Graded)</option>
                                                <option value="late" <?php echo $submission['status'] == 'late' ? 'selected' : ''; ?>>Late</option>
                                            </select>
                                        </td>
                                    </tr>
                                    <?php
                                }
                            } else {
                                echo '<tr><td colspan="7" class="py-8 text-center text-gray-500">No students found for this assignment.</td></tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Action Buttons -->
                <div class="flex justify-end space-x-3 mt-6">
                    <button type="button" onclick="window.history.back()" 
                            class="px-6 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition duration-200">
                        Cancel
                    </button>
                    <button type="submit" id="saveGradesBtn" 
                            class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition duration-200">
                        <i class="fas fa-save mr-2"></i> Save All Grades
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Loading Modal -->
<div id="loadingModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white p-6 rounded-lg shadow-xl max-w-sm w-full mx-4">
        <div class="text-center">
            <div class="inline-block animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600 mb-4"></div>
            <h3 class="text-lg font-semibold text-gray-800">Saving Grades</h3>
            <p class="text-gray-600 mt-2">Please wait while we save the grades...</p>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const gradingForm = document.getElementById('gradingForm');
    const saveGradesBtn = document.getElementById('saveGradesBtn');
    const notificationArea = document.getElementById('notificationArea');
    const loadingModal = document.getElementById('loadingModal');

    gradingForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        loadingModal.classList.remove('hidden');
        saveGradesBtn.disabled = true;

        const formData = new FormData(this);
        
        fetch('ajax_grade_assignment.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            loadingModal.classList.add('hidden');
            saveGradesBtn.disabled = false;

            if (data.success) {
                showNotification(data.message, 'success');
                // Refresh the page after 2 seconds to show updated status
                setTimeout(() => {
                    window.location.reload();
                }, 2000);
            } else {
                showNotification(data.message, 'error');
            }
        })
        .catch(error => {
            loadingModal.classList.add('hidden');
            saveGradesBtn.disabled = false;
            showNotification('Network error. Please try again.', 'error');
            console.error('Error:', error);
        });
    });

    function showNotification(message, type) {
        const notification = document.createElement('div');
        notification.className = `mb-4 p-4 rounded-lg ${
            type === 'success' 
                ? 'bg-green-100 border border-green-400 text-green-700' 
                : 'bg-red-100 border border-red-400 text-red-700'
        }`;
        notification.innerHTML = `
            <div class="flex items-center">
                <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'} mr-2"></i>
                <span>${message}</span>
            </div>
        `;
        
        notificationArea.innerHTML = '';
        notificationArea.appendChild(notification);

        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, 5000);
    }
});
</script>
</body>
</html>

<?php
include 'include/footer.php';
ob_end_flush();
?>