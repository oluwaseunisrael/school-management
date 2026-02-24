<?php
$quiz_id = $_GET['quiz_id'] ?? 0;
$question_id = $_GET['question_id'] ?? 0;

$quiz = getQuizDetails($quiz_id);
if (!$quiz || $quiz['created_by'] != $teacher_id) {
    redirectWithMessage('Quiz not found or unauthorized', 'error');
}

$questions = getQuizQuestions($quiz_id);
$question_details = [];

if ($question_id > 0) {
    $question_details = getQuestionDetails($question_id);
    if (!$question_details || $question_details['quiz_id'] != $quiz_id) {
        $question_id = 0;
    }
}
?>

<div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
    <!-- Page Header -->
    <div class="page-header">
        <div>
            <h2 class="text-2xl font-bold text-gray-800 dark:text-white">
                <?php echo $question_id > 0 ? 'Edit Question' : 'Manage Questions'; ?>
            </h2>
            <p class="text-gray-600 dark:text-gray-400 mt-1">
                Quiz: <?php echo htmlspecialchars($quiz['quiz_title']); ?>
            </p>
        </div>
        <div class="flex gap-2">
            <a href="teacher_quiz.php?action=edit&quiz_id=<?php echo $quiz_id; ?>" 
               class="btn btn-secondary">
                <i class="fas fa-edit mr-2"></i> Edit Quiz
            </a>
            <a href="teacher_quiz.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left mr-2"></i> Back to List
            </a>
        </div>
    </div>
    
    <!-- Question Count -->
    <div class="mb-6 p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-blue-600 dark:text-blue-400">Quiz Information</p>
                <div class="flex items-center gap-4 mt-2">
                    <span class="text-sm text-gray-600 dark:text-gray-400">
                        <i class="fas fa-question-circle mr-1"></i> 
                        <?php echo count($questions); ?> questions
                    </span>
                    <span class="text-sm text-gray-600 dark:text-gray-400">
                        <i class="fas fa-book mr-1"></i> 
                        <?php echo htmlspecialchars($quiz['subject_name']); ?>
                    </span>
                    <span class="text-sm text-gray-600 dark:text-gray-400">
                        <i class="fas fa-users mr-1"></i> 
                        <?php echo htmlspecialchars($quiz['class_name']); ?>
                        <?php if ($quiz['section_name']): ?>
                        - <?php echo htmlspecialchars($quiz['section_name']); ?>
                        <?php endif; ?>
                    </span>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Question Form -->
    <div class="mb-8 p-6 bg-gray-50 dark:bg-gray-900 rounded-lg border border-gray-200 dark:border-gray-700">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
            <?php echo $question_id > 0 ? 'Edit Question' : 'Add New Question'; ?>
        </h3>
        
        <form method="POST" action="ajax_quizzes.php" id="questionForm">
            <input type="hidden" name="quiz_id" value="<?php echo $quiz_id; ?>">
            <?php if ($question_id > 0): ?>
            <input type="hidden" name="action" value="update_question">
            <input type="hidden" name="question_id" value="<?php echo $question_id; ?>">
            <?php else: ?>
            <input type="hidden" name="action" value="add_question">
            <?php endif; ?>
            
            <div class="grid grid-cols-1 gap-4 mb-4">
                <!-- Question Type -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Question Type
                    </label>
                    <select name="question_type" id="question_type" class="form-control" required>
                        <option value="multiple_choice" <?php echo (isset($question_details['question_type']) && $question_details['question_type'] === 'multiple_choice') ? 'selected' : ''; ?>>Multiple Choice</option>
                        <option value="true_false" <?php echo (isset($question_details['question_type']) && $question_details['question_type'] === 'true_false') ? 'selected' : ''; ?>>True/False</option>
                        <option value="short_answer" <?php echo (isset($question_details['question_type']) && $question_details['question_type'] === 'short_answer') ? 'selected' : ''; ?>>Short Answer</option>
                        <option value="essay" <?php echo (isset($question_details['question_type']) && $question_details['question_type'] === 'essay') ? 'selected' : ''; ?>>Essay</option>
                    </select>
                </div>
                
                <!-- Question Text -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Question Text <span class="text-red-500">*</span>
                    </label>
                    <textarea name="question_text" rows="3" class="form-control" required><?php 
                        echo isset($question_details['question_text']) ? htmlspecialchars($question_details['question_text']) : '';
                    ?></textarea>
                </div>
                
                <!-- Marks -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Marks
                    </label>
                    <input type="number" name="marks" min="0" step="0.5" class="form-control"
                           value="<?php echo isset($question_details['marks']) ? $question_details['marks'] : '1'; ?>">
                </div>
            </div>
            
            <!-- Multiple Choice Options -->
            <?php echo getMultipleChoiceOptions($question_details); ?>
            
            <!-- True/False Options -->
            <?php echo getTrueFalseOptions($question_details); ?>
            
            <!-- Short Answer Options -->
            <?php echo getShortAnswerOptions($question_details); ?>
            
            <!-- Essay Options -->
            <?php echo getEssayOptions($question_details); ?>
            
            <!-- Form Actions -->
            <div class="mt-6">
                <button type="submit" class="btn btn-primary">
                    <?php echo $question_id > 0 ? 'Update Question' : 'Add Question'; ?>
                </button>
                <?php if ($question_id > 0): ?>
                <a href="teacher_quiz.php?action=add_questions&quiz_id=<?php echo $quiz_id; ?>" 
                   class="btn btn-secondary ml-2">
                    Cancel
                </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
    
    <!-- Existing Questions -->
    <div>
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Existing Questions</h3>
        
        <?php if (!empty($questions)): ?>
        <div class="space-y-4">
            <?php foreach ($questions as $index => $question): ?>
            <div class="question-card">
                <div class="flex justify-between items-start mb-3">
                    <div class="flex-1">
                        <div class="flex items-center gap-2 mb-2">
                            <span class="font-semibold text-gray-800 dark:text-white">
                                Q<?php echo $index + 1; ?>:
                            </span>
                            <span class="question-type-badge">
                                <?php echo ucfirst(str_replace('_', ' ', $question['question_type'])); ?>
                            </span>
                            <span class="text-sm text-gray-600 dark:text-gray-400">
                                (<?php echo $question['marks']; ?> marks)
                            </span>
                        </div>
                        <p class="text-gray-800 dark:text-gray-200 mb-3">
                            <?php echo htmlspecialchars($question['question_text']); ?>
                        </p>
                        
                        <!-- Display options based on question type -->
                        <?php if ($question['question_type'] === 'multiple_choice' && !empty($question['options'])): ?>
                        <div class="option-list">
                            <?php foreach ($question['options'] as $opt_index => $option): ?>
                            <div class="mb-1 p-2 <?php echo $option['is_correct'] ? 'correct-option' : ''; ?>">
                                <div class="flex items-center">
                                    <span class="w-6 h-6 flex items-center justify-center rounded-full border border-gray-300 dark:border-gray-600 mr-2">
                                        <?php echo chr(65 + $opt_index); ?>
                                    </span>
                                    <span><?php echo htmlspecialchars($option['option_text']); ?></span>
                                    <?php if ($option['is_correct']): ?>
                                    <span class="ml-2 text-green-600 dark:text-green-400">
                                        <i class="fas fa-check"></i> Correct
                                    </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php elseif ($question['question_type'] === 'true_false' && !empty($question['options'])): ?>
                        <div class="option-list">
                            <?php foreach ($question['options'] as $option): ?>
                            <div class="mb-1 p-2 <?php echo $option['is_correct'] ? 'correct-option' : ''; ?>">
                                <div class="flex items-center">
                                    <input type="radio" <?php echo $option['is_correct'] ? 'checked' : ''; ?> disabled class="mr-2">
                                    <span><?php echo htmlspecialchars($option['option_text']); ?></span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php elseif ($question['question_type'] === 'short_answer' && !empty($question['options'])): ?>
                        <div class="option-list">
                            <div class="p-2 bg-yellow-50 dark:bg-yellow-900/20 rounded">
                                <p class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                    Expected Answer:
                                </p>
                                <p class="text-sm text-gray-600 dark:text-gray-400">
                                    <?php echo htmlspecialchars($question['options'][0]['option_text']); ?>
                                </p>
                            </div>
                        </div>
                        <?php elseif ($question['question_type'] === 'essay' && !empty($question['options'])): ?>
                        <div class="option-list">
                            <div class="p-2 bg-purple-50 dark:bg-purple-900/20 rounded">
                                <p class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                    Guidelines:
                                </p>
                                <p class="text-sm text-gray-600 dark:text-gray-400">
                                    <?php echo htmlspecialchars($question['options'][0]['option_text']); ?>
                                </p>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="action-buttons ml-4">
                        <a href="teacher_quiz.php?action=add_questions&quiz_id=<?php echo $quiz_id; ?>&question_id=<?php echo $question['id']; ?>" 
                           class="action-btn action-btn-edit" title="Edit">
                            <i class="fas fa-edit"></i>
                        </a>
                        <a href="#" 
                           onclick="confirmDelete('Are you sure you want to delete this question?', 'teacher_quiz.php?action=delete_question&question_id=<?php echo $question['id']; ?>&quiz_id=<?php echo $quiz_id; ?>')"
                           class="action-btn action-btn-delete" title="Delete">
                            <i class="fas fa-trash"></i>
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="no-data p-8">
            <i class="fas fa-question-circle text-4xl text-gray-400 dark:text-gray-600 mb-4"></i>
            <p class="text-gray-600 dark:text-gray-400">No questions added yet. Add your first question above.</p>
        </div>
        <?php endif; ?>
    </div>
</div>