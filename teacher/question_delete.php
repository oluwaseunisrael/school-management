<?php
$question_id = $_GET['question_id'] ?? 0;
$quiz_id = $_GET['quiz_id'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Process deletion
    $formData = new FormData();
    $formData->append('action', 'delete_question');
    $formData->append('question_id', $question_id);
    
    $_SESSION['quiz_message'] = 'Question deleted successfully';
    $_SESSION['quiz_message_type'] = 'success';
    header("Location: teacher_quiz.php?action=add_questions&quiz_id=$quiz_id");
    exit();
}

$question = getQuestionDetails($question_id);
if (!$question) {
    redirectWithMessage('Question not found', 'error', "teacher_quiz.php?action=add_questions&quiz_id=$quiz_id");
}

// Check authorization through quiz ownership
$question_auth_query = "SELECT quizzes.created_by 
                       FROM quiz_questions 
                       JOIN quizzes ON quiz_questions.quiz_id = quizzes.id 
                       WHERE quiz_questions.id = $question_id";
$question_auth_result = mysqli_query($conn, $question_auth_query);
$question_owner = mysqli_fetch_assoc($question_auth_result)['created_by'];

if ($question_owner != $teacher_id) {
    redirectWithMessage('You are not authorized to delete this question', 'error', "teacher_quiz.php?action=add_questions&quiz_id=$quiz_id");
}
?>

<div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6 max-w-md mx-auto">
    <div class="text-center">
        <div class="w-16 h-16 bg-red-100 dark:bg-red-900/30 rounded-full flex items-center justify-center mx-auto mb-4">
            <i class="fas fa-exclamation-triangle text-red-600 dark:text-red-400 text-2xl"></i>
        </div>
        
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-2">Delete Question</h3>
        <p class="text-gray-600 dark:text-gray-400 mb-6">
            Are you sure you want to delete this question?
            <br><br>
            <div class="bg-gray-50 dark:bg-gray-900 p-3 rounded text-left">
                <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Question:</p>
                <p class="text-gray-600 dark:text-gray-400 mt-1"><?php echo htmlspecialchars($question['question_text']); ?></p>
                <p class="text-xs text-gray-500 dark:text-gray-500 mt-2">
                    Type: <?php echo ucfirst(str_replace('_', ' ', $question['question_type'])); ?> • 
                    Marks: <?php echo $question['marks']; ?>
                </p>
            </div>
            <br>
            This action cannot be undone.
        </p>
        
        <form method="POST" action="teacher_quiz.php?action=delete_question&question_id=<?php echo $question_id; ?>&quiz_id=<?php echo $quiz_id; ?>">
            <div class="flex justify-center gap-3">
                <a href="teacher_quiz.php?action=add_questions&quiz_id=<?php echo $quiz_id; ?>" class="btn btn-secondary">
                    Cancel
                </a>
                <button type="submit" class="btn btn-danger">
                    <i class="fas fa-trash mr-2"></i> Delete Question
                </button>
            </div>
        </form>
    </div>
</div>