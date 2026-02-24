<?php
include '../config/conn.php';

if (!isset($_GET['quiz_id'])) {
    die('Quiz ID required');
}

$quiz_id = intval($_GET['quiz_id']);

// Fetch questions for this quiz
$questions_query = "SELECT * FROM quiz_questions WHERE quiz_id = $quiz_id ORDER BY created_at";
$questions_result = mysqli_query($conn, $questions_query);
$quiz_questions = [];

while ($question = mysqli_fetch_assoc($questions_result)) {
    // Fetch options for all question types
    $options = [];
    $options_query = "SELECT * FROM quiz_question_options WHERE question_id = {$question['id']}";
    $options_result = mysqli_query($conn, $options_query);
    while ($option = mysqli_fetch_assoc($options_result)) {
        $options[] = $option;
    }
    $question['options'] = $options;
    $quiz_questions[] = $question;
}

if (!empty($quiz_questions)): ?>
    <div class="space-y-4">
        <?php foreach ($quiz_questions as $index => $question): ?>
            <div class="p-4 border rounded-lg bg-white shadow-sm">
                <div class="flex justify-between items-start mb-3">
                    <div class="flex-1">
                        <p class="font-medium text-gray-800">Q<?php echo $index + 1; ?>: <?php echo $question['question_text']; ?></p>
                    </div>
                    <span class="bg-gray-200 text-gray-700 text-xs font-medium px-2 py-1 rounded ml-2 whitespace-nowrap">
                        <?php echo ucfirst(str_replace('_', ' ', $question['question_type'])); ?> (<?php echo $question['marks']; ?> marks)
                    </span>
                </div>
                
                <!-- Display Options Based on Question Type -->
                <?php if ($question['question_type'] === 'multiple_choice' && !empty($question['options'])): ?>
                    <div class="ml-4 mt-2">
                        <p class="text-sm font-medium text-gray-700 mb-2">Options:</p>
                        <?php foreach ($question['options'] as $option): ?>
                            <div class="flex items-center mb-1">
                                <input type="radio" <?php echo $option['is_correct'] ? 'checked' : ''; ?> disabled class="mr-2">
                                <span class="<?php echo $option['is_correct'] ? 'text-green-600 font-medium' : 'text-gray-600'; ?>">
                                    <?php echo $option['option_text']; ?>
                                    <?php if ($option['is_correct']): ?>
                                        <span class="text-green-500 ml-2"><i class="fas fa-check"></i> Correct</span>
                                    <?php endif; ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php elseif ($question['question_type'] === 'true_false' && !empty($question['options'])): ?>
                    <div class="ml-4 mt-2">
                        <p class="text-sm font-medium text-gray-700 mb-2">Options:</p>
                        <?php foreach ($question['options'] as $option): ?>
                            <div class="flex items-center mb-1">
                                <input type="radio" <?php echo $option['is_correct'] ? 'checked' : ''; ?> disabled class="mr-2">
                                <span class="<?php echo $option['is_correct'] ? 'text-green-600 font-medium' : 'text-gray-600'; ?>">
                                    <?php echo $option['option_text']; ?>
                                    <?php if ($option['is_correct']): ?>
                                        <span class="text-green-500 ml-2"><i class="fas fa-check"></i> Correct</span>
                                    <?php endif; ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php elseif ($question['question_type'] === 'short_answer' && !empty($question['options'])): ?>
                    <div class="ml-4 mt-2">
                        <p class="text-sm font-medium text-gray-700">Expected Answer:</p>
                        <p class="text-sm text-gray-600 bg-yellow-50 p-2 rounded mt-1"><?php echo $question['options'][0]['option_text']; ?></p>
                    </div>
                <?php endif; ?>
                
                <div class="mt-3 flex justify-end space-x-2 pt-2 border-t border-gray-200">
                    <a href="quiz.php?action=add_questions&quiz_id=<?php echo $quiz_id; ?>&question_id=<?php echo $question['id']; ?>" 
                       class="text-yellow-600 hover:text-yellow-800 text-sm bg-yellow-50 hover:bg-yellow-100 px-3 py-1 rounded">
                        <i class="fas fa-edit mr-1"></i> Edit
                    </a>
                    <a href="quiz.php?action=add_questions&quiz_id=<?php echo $quiz_id; ?>&delete_question=<?php echo $question['id']; ?>" 
                       class="text-red-600 hover:text-red-800 text-sm bg-red-50 hover:bg-red-100 px-3 py-1 rounded" 
                       onclick="return confirm('Are you sure you want to delete this question? This action cannot be undone.');">
                        <i class="fas fa-trash mr-1"></i> Delete
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="text-center py-8 text-gray-500 bg-gray-50 rounded-lg">
        <i class="fas fa-question-circle text-4xl mb-3 text-gray-400"></i>
        <p class="text-lg">No questions added yet.</p>
        <p class="text-sm mt-2">Use the form above to add your first question.</p>
    </div>
<?php endif; ?>