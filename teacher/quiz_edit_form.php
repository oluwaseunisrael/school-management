<?php
$quiz_id = $_GET['quiz_id'] ?? 0;
$quiz = getQuizDetails($quiz_id);

if (!$quiz || $quiz['created_by'] != $teacher_id) {
    redirectWithMessage('Quiz not found or unauthorized', 'error');
}

$teacher_classes = getTeacherClasses();
$teacher_subjects = getTeacherSubjectsForClass($quiz['class_id'], $quiz['section_id']);
$sections = getClassSections($quiz['class_id']);
?>

<div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
    <!-- Page Header -->
    <div class="page-header">
        <div>
            <h2 class="text-2xl font-bold text-gray-800 dark:text-white">Edit Quiz</h2>
            <p class="text-gray-600 dark:text-gray-400 mt-1">Update quiz details</p>
        </div>
        <div class="flex gap-2">
            <a href="teacher_quiz.php?action=add_questions&quiz_id=<?php echo $quiz_id; ?>" 
               class="btn btn-success">
                <i class="fas fa-question-circle mr-2"></i> Manage Questions
            </a>
            <a href="teacher_quiz.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left mr-2"></i> Back to List
            </a>
        </div>
    </div>
    
    <!-- Quiz Form -->
    <form method="POST" action="ajax_quizzes.php" class="space-y-6">
        <input type="hidden" name="action" value="update_quiz">
        <input type="hidden" name="quiz_id" value="<?php echo $quiz_id; ?>">
        
        <div class="grid-form">
            <!-- Quiz Title -->
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Quiz Title <span class="text-red-500">*</span>
                </label>
                <input type="text" name="quiz_title" class="form-control" required 
                       value="<?php echo htmlspecialchars($quiz['quiz_title']); ?>">
            </div>
            
            <!-- Subject -->
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Subject <span class="text-red-500">*</span>
                </label>
                <select name="subject_id" class="form-control" required>
                    <option value="">Select Subject</option>
                    <?php foreach ($teacher_subjects as $subject): ?>
                    <option value="<?php echo $subject['id']; ?>" 
                        <?php echo $quiz['subject_id'] == $subject['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($subject['subject_name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <!-- Class -->
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Class <span class="text-red-500">*</span>
                </label>
                <select name="class_id" id="class_id" class="form-control" required>
                    <option value="">Select Class</option>
                    <?php foreach ($teacher_classes as $class): ?>
                    <option value="<?php echo $class['id']; ?>" 
                        <?php echo $quiz['class_id'] == $class['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($class['class_name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <!-- Section -->
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Section (Optional)
                </label>
                <select name="section_id" id="section_id" class="form-control">
                    <option value="">Select Section (Optional)</option>
                    <?php foreach ($sections as $section): ?>
                    <option value="<?php echo $section['id']; ?>" 
                        <?php echo $quiz['section_id'] == $section['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($section['section_name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <!-- Time Limit -->
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Time Limit (minutes)
                </label>
                <input type="number" name="time_limit" min="1" value="<?php echo $quiz['time_limit']; ?>" 
                       class="form-control">
            </div>
            
            <!-- Status -->
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Status
                </label>
                <select name="status" class="form-control">
                    <option value="draft" <?php echo $quiz['status'] == 'draft' ? 'selected' : ''; ?>>Draft</option>
                    <option value="active" <?php echo $quiz['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                </select>
            </div>
            
            <!-- Start Date -->
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Start Date (Optional)
                </label>
                <input type="datetime-local" name="start_date" class="form-control"
                       value="<?php echo $quiz['start_date'] ? date('Y-m-d\TH:i', strtotime($quiz['start_date'])) : ''; ?>">
            </div>
            
            <!-- End Date -->
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    End Date (Optional)
                </label>
                <input type="datetime-local" name="end_date" class="form-control"
                       value="<?php echo $quiz['end_date'] ? date('Y-m-d\TH:i', strtotime($quiz['end_date'])) : ''; ?>">
            </div>
        </div>
        
        <!-- Instructions -->
        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                Instructions (Optional)
            </label>
            <textarea name="instructions" rows="4" class="form-control"><?php echo htmlspecialchars($quiz['instructions']); ?></textarea>
        </div>
        
        <!-- Form Actions -->
        <div class="flex justify-end gap-3 pt-6 border-t border-gray-200 dark:border-gray-700">
            <a href="teacher_quiz.php" class="btn btn-secondary">
                Cancel
            </a>
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save mr-2"></i> Update Quiz
            </button>
        </div>
    </form>
</div>