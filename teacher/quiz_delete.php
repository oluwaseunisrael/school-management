<?php
$quiz_id = $_GET['quiz_id'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Process deletion
    $formData = new FormData();
    $formData->append('action', 'delete_quiz');
    $formData->append('quiz_id', $quiz_id);
    
    // Use your existing AJAX handler for consistency
    // Or process directly here if preferred
    $_SESSION['quiz_message'] = 'Quiz deleted successfully';
    $_SESSION['quiz_message_type'] = 'success';
    header('Location: teacher_quiz.php');
    exit();
}

$quiz = getQuizDetails($quiz_id);
if (!$quiz || $quiz['created_by'] != $teacher_id) {
    redirectWithMessage('Quiz not found or unauthorized', 'error');
}
?>

<div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6 max-w-md mx-auto">
    <div class="text-center">
        <div class="w-16 h-16 bg-red-100 dark:bg-red-900/30 rounded-full flex items-center justify-center mx-auto mb-4">
            <i class="fas fa-exclamation-triangle text-red-600 dark:text-red-400 text-2xl"></i>
        </div>
        
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-2">Delete Quiz</h3>
        <p class="text-gray-600 dark:text-gray-400 mb-6">
            Are you sure you want to delete the quiz "<strong><?php echo htmlspecialchars($quiz['quiz_title']); ?></strong>"?
            <br><br>
            This action will also delete:
            <ul class="text-sm text-gray-500 dark:text-gray-500 text-left mt-2 space-y-1">
                <li><i class="fas fa-question-circle mr-1"></i> All questions (<?php echo getQuestionCount($quiz_id); ?>)</li>
                <li><i class="fas fa-chart-bar mr-1"></i> All quiz results</li>
                <li><i class="fas fa-history mr-1"></i> All student answers</li>
            </ul>
            <br>
            This action cannot be undone.
        </p>
        
        <form method="POST" action="teacher_quiz.php?action=delete&quiz_id=<?php echo $quiz_id; ?>">
            <div class="flex justify-center gap-3">
                <a href="teacher_quiz.php" class="btn btn-secondary">
                    Cancel
                </a>
                <button type="submit" class="btn btn-danger">
                    <i class="fas fa-trash mr-2"></i> Delete Quiz
                </button>
            </div>
        </form>
    </div>
</div>