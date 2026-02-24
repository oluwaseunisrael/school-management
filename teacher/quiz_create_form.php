<?php
// Fetch teacher classes for dropdown
$teacher_classes = getTeacherClasses();
?>

<div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
    <!-- Page Header -->
    <div class="page-header">
        <div>
            <h2 class="text-2xl font-bold text-gray-800 dark:text-white">Create New Quiz</h2>
            <p class="text-gray-600 dark:text-gray-400 mt-1">Fill in the details below to create a new quiz</p>
        </div>
        <div>
            <a href="teacher_quiz.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left mr-2"></i> Back to List
            </a>
        </div>
    </div>
    
    <!-- Quiz Form -->
    <form method="POST" action="ajax_quizzes.php" class="space-y-6">
        <input type="hidden" name="action" value="create_quiz">
        <input type="hidden" name="term_id" value="<?php echo $current_term['id'] ?? 0; ?>">
        
        <div class="grid-form">
            <!-- Quiz Title -->
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Quiz Title <span class="text-red-500">*</span>
                </label>
                <input type="text" name="quiz_title" class="form-control" required 
                       placeholder="Enter quiz title">
            </div>
            
            <!-- Class Selection -->
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Class <span class="text-red-500">*</span>
                </label>
                <select name="class_id" id="class_id" class="form-control" required>
                    <option value="">Select Class</option>
                    <?php foreach ($teacher_classes as $class): ?>
                    <option value="<?php echo $class['id']; ?>">
                        <?php echo htmlspecialchars($class['class_name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <!-- Section Selection -->
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Section (Optional)
                </label>
                <select name="section_id" id="section_id" class="form-control" disabled>
                    <option value="">Select Section (Optional)</option>
                </select>
            </div>
            
            <!-- Subject Selection -->
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Subject <span class="text-red-500">*</span>
                </label>
                <select name="subject_id" id="subject_id" class="form-control" required disabled>
                    <option value="">Select Class first</option>
                </select>
                <div id="subject_info"></div>
            </div>
            
            <!-- Time Limit -->
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Time Limit (minutes)
                </label>
                <input type="number" name="time_limit" min="1" value="30" 
                       class="form-control" placeholder="Time in minutes">
            </div>
            
            <!-- Status -->
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Status
                </label>
                <select name="status" class="form-control">
                    <option value="draft">Draft</option>
                    <option value="active">Active</option>
                </select>
            </div>
            
            <!-- Start Date -->
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Start Date (Optional)
                </label>
                <input type="datetime-local" name="start_date" class="form-control">
            </div>
            
            <!-- End Date -->
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    End Date (Optional)
                </label>
                <input type="datetime-local" name="end_date" class="form-control">
            </div>
        </div>
        
        <!-- Instructions -->
        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                Instructions (Optional)
            </label>
            <textarea name="instructions" rows="4" class="form-control" 
                      placeholder="Enter quiz instructions for students"></textarea>
        </div>
        
        <!-- Form Actions -->
        <div class="flex justify-end gap-3 pt-6 border-t border-gray-200 dark:border-gray-700">
            <a href="teacher_quiz.php" class="btn btn-secondary">
                Cancel
            </a>
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save mr-2"></i> Create Quiz
            </button>
        </div>
    </form>
</div>