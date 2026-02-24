<?php
// Get filter parameters
$class_filter = $_GET['class_id'] ?? '';
$section_filter = $_GET['section_id'] ?? '';
$subject_filter = $_GET['subject_id'] ?? '';

// Fetch teacher classes and subjects
$teacher_classes = getTeacherClasses();
$teacher_subjects = getTeacherSubjects();
$sections = [];

if ($class_filter) {
    $sections = getClassSections($class_filter);
}

// Fetch quizzes with filters
$quizzes = getQuizzes($class_filter, $section_filter, $subject_filter);
?>

<div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
    <!-- Page Header -->
    <div class="page-header">
        <div>
            <h2 class="text-2xl font-bold text-gray-800 dark:text-white">Quiz Management</h2>
            <p class="text-gray-600 dark:text-gray-400 mt-1">Create and manage quizzes for your classes</p>
        </div>
        <div>
            <a href="teacher_quiz.php?action=create" class="btn btn-primary">
                <i class="fas fa-plus mr-2"></i> New Quiz
            </a>
        </div>
    </div>
    
    <!-- Filter Form -->
    <div class="filter-form">
        <form method="GET" action="teacher_quiz.php" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <input type="hidden" name="action" value="list">
            
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Class</label>
                <select name="class_id" id="class_filter" class="form-control">
                    <option value="">All Classes</option>
                    <?php foreach ($teacher_classes as $class): ?>
                    <option value="<?php echo $class['id']; ?>" <?php echo $class_filter == $class['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($class['class_name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Section</label>
                <select name="section_id" id="section_filter" class="form-control" <?php echo !$class_filter ? 'disabled' : ''; ?>>
                    <option value="">All Sections</option>
                    <?php foreach ($sections as $section): ?>
                    <option value="<?php echo $section['id']; ?>" <?php echo $section_filter == $section['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($section['section_name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Subject</label>
                <select name="subject_id" id="subject_filter" class="form-control">
                    <option value="">All Subjects</option>
                    <?php foreach ($teacher_subjects as $subject): ?>
                    <option value="<?php echo $subject['id']; ?>" <?php echo $subject_filter == $subject['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($subject['subject_name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="flex items-end gap-2">
                <button type="submit" class="btn btn-primary w-full">
                    <i class="fas fa-filter mr-2"></i> Filter
                </button>
                <a href="teacher_quiz.php" class="btn btn-secondary">
                    <i class="fas fa-times mr-2"></i> Clear
                </a>
            </div>
        </form>
    </div>
    
    <!-- Quizzes List -->
    <?php if (!empty($quizzes)): ?>
    <div class="space-y-4">
        <?php foreach ($quizzes as $quiz): 
            $question_count = getQuestionCount($quiz['id']);
            $date_range = formatDateRange($quiz['start_date'], $quiz['end_date']);
            $status_class = $quiz['status'] === 'active' ? 'badge-success' : 
                           ($quiz['status'] === 'draft' ? 'badge-warning' : 'badge-info');
        ?>
        <div class="quiz-card">
            <div class="quiz-card-header">
                <div class="flex-1">
                    <h3 class="quiz-card-title text-lg font-semibold">
                        <?php echo htmlspecialchars($quiz['quiz_title']); ?>
                    </h3>
                    <div class="quiz-card-meta mt-2">
                        <span class="<?php echo $status_class; ?>">
                            <?php echo ucfirst($quiz['status']); ?>
                        </span>
                        <span class="badge badge-info">
                            <i class="fas fa-book mr-1"></i> <?php echo htmlspecialchars($quiz['subject_name']); ?>
                        </span>
                        <span class="badge badge-info">
                            <i class="fas fa-users mr-1"></i> <?php echo htmlspecialchars($quiz['class_name']); ?>
                            <?php if ($quiz['section_name']): ?>
                            - <?php echo htmlspecialchars($quiz['section_name']); ?>
                            <?php endif; ?>
                        </span>
                        <span class="badge badge-info">
                            <i class="fas fa-clock mr-1"></i> <?php echo $quiz['time_limit']; ?> mins
                        </span>
                        <span class="badge badge-info">
                            <i class="fas fa-question-circle mr-1"></i> <?php echo $question_count; ?> questions
                        </span>
                    </div>
                    
                    <?php if ($date_range !== 'No date restriction'): ?>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mt-2">
                        <i class="far fa-calendar mr-1"></i> <?php echo $date_range; ?>
                    </p>
                    <?php endif; ?>
                    
                    <?php if ($quiz['instructions']): ?>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mt-2">
                        <?php echo htmlspecialchars(substr($quiz['instructions'], 0, 100)); ?>
                        <?php if (strlen($quiz['instructions']) > 100): ?>...<?php endif; ?>
                    </p>
                    <?php endif; ?>
                </div>
                
                <div class="action-buttons">
                    <a href="teacher_quiz.php?action=add_questions&quiz_id=<?php echo $quiz['id']; ?>" 
                       class="action-btn action-btn-questions" title="Manage Questions">
                        <i class="fas fa-question-circle"></i>
                        <span class="hidden sm:inline">Questions</span>
                    </a>
                    <a href="teacher_quiz.php?action=edit&quiz_id=<?php echo $quiz['id']; ?>" 
                       class="action-btn action-btn-edit" title="Edit Quiz">
                        <i class="fas fa-edit"></i>
                        <span class="hidden sm:inline">Edit</span>
                    </a>
                    <a href="teacher_quiz.php?action=view_results&quiz_id=<?php echo $quiz['id']; ?>" 
                       class="action-btn action-btn-view" title="View Results">
                        <i class="fas fa-chart-bar"></i>
                        <span class="hidden sm:inline">Results</span>
                    </a>
                    <a href="#" 
                       onclick="confirmDelete('Are you sure you want to delete this quiz? All questions and results will also be deleted.', 'teacher_quiz.php?action=delete&quiz_id=<?php echo $quiz['id']; ?>')"
                       class="action-btn action-btn-delete" title="Delete Quiz">
                        <i class="fas fa-trash"></i>
                        <span class="hidden sm:inline">Delete</span>
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="no-data">
        <i class="fas fa-clipboard-list text-4xl text-gray-400 dark:text-gray-600 mb-4"></i>
        <h3 class="text-lg font-medium text-gray-600 dark:text-gray-400 mb-2">No quizzes found</h3>
        <p class="text-gray-500 dark:text-gray-500 mb-4">
            <?php if ($class_filter || $section_filter || $subject_filter): ?>
            No quizzes match your filters. Try different criteria or 
            <a href="teacher_quiz.php" class="text-blue-600 dark:text-blue-400 hover:underline">clear filters</a>.
            <?php else: ?>
            You haven't created any quizzes yet. Create your first quiz to get started!
            <?php endif; ?>
        </p>
        <a href="teacher_quiz.php?action=create" class="btn btn-primary">
            <i class="fas fa-plus mr-2"></i> Create First Quiz
        </a>
    </div>
    <?php endif; ?>
</div>

<script>
// Update sections when class filter changes
document.getElementById('class_filter').addEventListener('change', function() {
    const classId = this.value;
    const sectionFilter = document.getElementById('section_filter');
    
    if (!classId) {
        sectionFilter.innerHTML = '<option value="">All Sections</option>';
        sectionFilter.disabled = true;
    } else {
        sectionFilter.disabled = false;
        sectionFilter.innerHTML = '<option value="">Loading sections...</option>';
        
        fetch(`ajax_quizzes.php?action=get_sections&class_id=${classId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    let options = '<option value="">All Sections</option>';
                    data.sections.forEach(section => {
                        options += `<option value="${section.id}">${section.section_name}</option>`;
                    });
                    sectionFilter.innerHTML = options;
                }
            })
            .catch(error => {
                console.error('Error loading sections:', error);
                sectionFilter.innerHTML = '<option value="">Error loading sections</option>';
            });
    }
});
</script>