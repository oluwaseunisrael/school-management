<?php
session_start();
include '../config/conn.php';

// Check if user is logged in and is a teacher
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['user_type'] !== 'teacher') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

$teacher_id = $_SESSION['user_id'];

// Handle different actions
$action = $_POST['action'] ?? $_GET['action'] ?? '';

// Parse action for filter parameters
if (strpos($action, 'list?') === 0) {
    parse_str(substr($action, 5), $filterParams);
    $action = 'list';
    $_GET = array_merge($_GET, $filterParams);
}

switch ($action) {
    case 'get_teacher_schedule':
        getTeacherSchedule();
        break;
    case 'get_teacher_classes':
        getTeacherClasses();
        break;
    case 'get_teacher_sections':
        getTeacherSections();
        break;
    case 'get_teacher_subjects':
        getTeacherSubjects();
        break;
    case 'list':
        getQuizList();
        break;
    case 'create':
        getCreateForm();
        break;
    case 'edit':
        getEditForm();
        break;
    case 'add_questions':
        getQuestionsView();
        break;
    case 'save_quiz':
        saveQuiz();
        break;
    case 'delete_quiz':
        deleteQuiz();
        break;
    case 'add_question':
        addQuestion();
        break;
    case 'update_question':
        updateQuestion();
        break;
    case 'delete_question':
        deleteQuestion();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}

function getTeacherSchedule() {
    global $conn, $teacher_id;
    
    $term_id = isset($_GET['term_id']) ? intval($_GET['term_id']) : 0;
    $academic_year = isset($_GET['academic_year']) ? mysqli_real_escape_string($conn, $_GET['academic_year']) : '';
    
    // Get current active term if not specified
    if ($term_id == 0 || empty($academic_year)) {
        $current_term_query = "SELECT id, academic_year FROM terms WHERE status = 'active' LIMIT 1";
        $current_term_result = mysqli_query($conn, $current_term_query);
        if ($current_term = mysqli_fetch_assoc($current_term_result)) {
            $term_id = $current_term['id'];
            $academic_year = $current_term['academic_year'];
        }
    }
    
    // Get teacher's classes for the current term/year
    $classes_query = "SELECT DISTINCT c.id, c.class_name, 
                     COUNT(DISTINCT cs.section_id) as sections_count
                     FROM class_schedules cs
                     JOIN classes c ON cs.class_id = c.id
                     WHERE cs.teacher_id = $teacher_id";
    
    if ($term_id > 0) {
        $classes_query .= " AND cs.term_id = $term_id";
    }
    if (!empty($academic_year)) {
        $classes_query .= " AND cs.academic_year = '$academic_year'";
    }
    
    $classes_query .= " GROUP BY c.id, c.class_name
                       ORDER BY c.class_name";
    
    $classes_result = mysqli_query($conn, $classes_query);
    $classes = [];
    while ($class = mysqli_fetch_assoc($classes_result)) {
        $classes[] = $class;
    }
    
    // Get teacher's subjects for the current term/year
    $subjects_query = "SELECT DISTINCT s.id, s.subject_name
                      FROM class_schedules cs
                      JOIN subjects s ON cs.subject_id = s.id
                      WHERE cs.teacher_id = $teacher_id";
    
    if ($term_id > 0) {
        $subjects_query .= " AND cs.term_id = $term_id";
    }
    if (!empty($academic_year)) {
        $subjects_query .= " AND cs.academic_year = '$academic_year'";
    }
    
    $subjects_query .= " GROUP BY s.id, s.subject_name
                        ORDER BY s.subject_name";
    
    $subjects_result = mysqli_query($conn, $subjects_query);
    $subjects = [];
    while ($subject = mysqli_fetch_assoc($subjects_result)) {
        $subjects[] = $subject;
    }
    
    echo json_encode([
        'success' => true,
        'schedule' => [
            'classes' => $classes,
            'subjects' => $subjects,
            'term_id' => $term_id,
            'academic_year' => $academic_year
        ]
    ]);
}

function getTeacherClasses() {
    global $conn, $teacher_id;
    
    $term_id = isset($_GET['term_id']) ? intval($_GET['term_id']) : 0;
    $academic_year = isset($_GET['academic_year']) ? mysqli_real_escape_string($conn, $_GET['academic_year']) : '';
    
    $query = "SELECT DISTINCT c.id, c.class_name 
              FROM class_schedules cs
              JOIN classes c ON cs.class_id = c.id
              WHERE cs.teacher_id = $teacher_id";
    
    if ($term_id > 0) {
        $query .= " AND cs.term_id = $term_id";
    }
    if (!empty($academic_year)) {
        $query .= " AND cs.academic_year = '$academic_year'";
    }
    
    $query .= " ORDER BY c.class_name";
    
    $result = mysqli_query($conn, $query);
    $classes = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $classes[] = $row;
    }
    
    echo json_encode(['success' => true, 'classes' => $classes]);
}

function getTeacherSections() {
    global $conn, $teacher_id;
    
    $class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
    $term_id = isset($_GET['term_id']) ? intval($_GET['term_id']) : 0;
    $academic_year = isset($_GET['academic_year']) ? mysqli_real_escape_string($conn, $_GET['academic_year']) : '';
    
    if ($class_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid class ID']);
        return;
    }
    
    // Get sections that teacher teaches for this class in the current term/year
    $query = "SELECT DISTINCT s.id, s.section_name
              FROM class_schedules cs
              JOIN sections s ON cs.section_id = s.id
              WHERE cs.teacher_id = $teacher_id
              AND cs.class_id = $class_id";
    
    if ($term_id > 0) {
        $query .= " AND cs.term_id = $term_id";
    }
    if (!empty($academic_year)) {
        $query .= " AND cs.academic_year = '$academic_year'";
    }
    
    $query .= " ORDER BY s.section_name";
    
    $result = mysqli_query($conn, $query);
    $sections = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $sections[] = $row;
    }
    
    echo json_encode(['success' => true, 'sections' => $sections]);
}

function getTeacherSubjects() {
    global $conn, $teacher_id;
    
    $class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
    $section_id = isset($_GET['section_id']) ? intval($_GET['section_id']) : 0;
    $term_id = isset($_GET['term_id']) ? intval($_GET['term_id']) : 0;
    $academic_year = isset($_GET['academic_year']) ? mysqli_real_escape_string($conn, $_GET['academic_year']) : '';
    
    if ($class_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid class ID']);
        return;
    }
    
    // Get subjects that teacher teaches for this class/section in the current term/year
    $query = "SELECT DISTINCT s.id, s.subject_name
              FROM class_schedules cs
              JOIN subjects s ON cs.subject_id = s.id
              WHERE cs.teacher_id = $teacher_id
              AND cs.class_id = $class_id";
    
    if ($section_id > 0) {
        $query .= " AND cs.section_id = $section_id";
    }
    
    if ($term_id > 0) {
        $query .= " AND cs.term_id = $term_id";
    }
    if (!empty($academic_year)) {
        $query .= " AND cs.academic_year = '$academic_year'";
    }
    
    $query .= " ORDER BY s.subject_name";
    
    $result = mysqli_query($conn, $query);
    $subjects = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $subjects[] = $row;
    }
    
    echo json_encode(['success' => true, 'subjects' => $subjects]);
}

function getQuizList() {
    global $conn, $teacher_id;
    
    // Get filter parameters
    $class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
    $section_id = isset($_GET['section_id']) ? intval($_GET['section_id']) : 0;
    $subject_id = isset($_GET['subject_id']) ? intval($_GET['subject_id']) : 0;
    $term_id = isset($_GET['term_id']) ? intval($_GET['term_id']) : 0;
    $academic_year = isset($_GET['academic_year']) ? mysqli_real_escape_string($conn, $_GET['academic_year']) : '';
    
    // Get current term/year if not provided
    if ($term_id == 0 || empty($academic_year)) {
        $current_term_query = "SELECT id, academic_year FROM terms WHERE status = 'active' LIMIT 1";
        $current_term_result = mysqli_query($conn, $current_term_query);
        if ($current_term = mysqli_fetch_assoc($current_term_result)) {
            $term_id = $current_term['id'];
            $academic_year = $current_term['academic_year'];
        }
    }
    
    // Get teacher classes and subjects for current term
    $teacher_classes = getTeacherClassesList($term_id, $academic_year);
    $teacher_subjects = getTeacherSubjectsList($term_id, $academic_year);
    
    // Get sections for selected class
    $sections = [];
    if ($class_id > 0) {
        $sections = getTeacherSectionsList($class_id, $term_id, $academic_year);
    }
    
    // Build filter form HTML
    $filter_html = '
        <div class="mb-6 bg-gray-50 p-4 rounded-lg border border-gray-200">
            <form id="filterForm" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <input type="hidden" name="term_id" value="' . $term_id . '">
                <input type="hidden" name="academic_year" value="' . htmlspecialchars($academic_year) . '">
                
                <!-- Class Filter -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Select Class</label>
                    <select name="class_id" id="class_filter" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">All Classes</option>';
    
    foreach ($teacher_classes as $class) {
        $selected = $class_id == $class['id'] ? 'selected' : '';
        $filter_html .= '<option value="' . $class['id'] . '" ' . $selected . '>' . htmlspecialchars($class['class_name']) . '</option>';
    }
    
    $filter_html .= '
                    </select>
                </div>
                
                <!-- Section Filter -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Select Section</label>
                    <select name="section_id" id="section_filter" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" ' . ($class_id == 0 ? 'disabled' : '') . '>
                        <option value="">All Sections</option>';
    
    foreach ($sections as $section) {
        $selected = $section_id == $section['id'] ? 'selected' : '';
        $filter_html .= '<option value="' . $section['id'] . '" ' . $selected . '>' . htmlspecialchars($section['section_name']) . '</option>';
    }
    
    $filter_html .= '
                    </select>
                </div>
                
                <!-- Subject Filter -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Select Subject</label>
                    <select name="subject_id" id="subject_filter" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">All Subjects</option>';
    
    foreach ($teacher_subjects as $subject) {
        $selected = $subject_id == $subject['id'] ? 'selected' : '';
        $filter_html .= '<option value="' . $subject['id'] . '" ' . $selected . '>' . htmlspecialchars($subject['subject_name']) . '</option>';
    }
    
    $filter_html .= '
                    </select>
                </div>
                
                <!-- Buttons -->
                <div class="flex items-end space-x-2">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center h-10 transition duration-200">
                        <i class="fas fa-filter mr-2"></i> Filter
                    </button>
                    <button type="button" id="clearFilters" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg flex items-center h-10 transition duration-200">
                        <i class="fas fa-times mr-2"></i> Clear
                    </button>
                </div>
            </form>
        </div>';

    // Fetch quizzes with term/year filtering
    $quizzes = getTeacherQuizzes($teacher_id, $class_id, $section_id, $subject_id, $term_id, $academic_year);
    
    $table_html = '
        <div class="bg-white p-4 rounded-lg border border-gray-200">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold text-gray-800">My Quizzes</h3>
                <button type="button" id="newQuizBtn" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg transition duration-200">
                    <i class="fas fa-plus mr-2"></i> New Quiz
                </button>
            </div>';
    
    if (!empty($quizzes)) {
        $table_html .= '
            <div class="overflow-x-auto">
                <table id="quizTable" class="min-w-full bg-white">
                    <thead class="bg-gray-200 text-gray-700">
                        <tr>
                            <th class="py-3 px-4 text-left">Title</th>
                            <th class="py-3 px-4 text-left">Subject</th>
                            <th class="py-3 px-4 text-left">Class</th>
                            <th class="py-3 px-4 text-left">Section</th>
                            <th class="py-3 px-4 text-left">Questions</th>
                            <th class="py-3 px-4 text-left">Time Limit</th>
                            <th class="py-3 px-4 text-left">Status</th>
                            <th class="py-3 px-4 text-left">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="text-gray-600">';
        
        foreach ($quizzes as $quiz) {
            // Count questions for this quiz
            $question_count = getQuestionCount($quiz['id']);
            
            $status_class = $quiz['status'] === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800';
            
            $table_html .= '
                <tr class="border-b border-gray-200 hover:bg-gray-50">
                    <td class="py-3 px-4">' . htmlspecialchars($quiz['quiz_title']) . '</td>
                    <td class="py-3 px-4">' . htmlspecialchars($quiz['subject_name']) . '</td>
                    <td class="py-3 px-4">' . htmlspecialchars($quiz['class_name']) . '</td>
                    <td class="py-3 px-4">' . ($quiz['section_name'] ?: 'All') . '</td>
                    <td class="py-3 px-4">' . $question_count . '</td>
                    <td class="py-3 px-4">' . $quiz['time_limit'] . ' mins</td>
                    <td class="py-3 px-4">
                        <span class="px-2 py-1 text-xs font-medium rounded-full ' . $status_class . '">
                            ' . ucfirst($quiz['status']) . '
                        </span>
                    </td>
                    <td class="py-3 px-4">
                        <div class="flex space-x-2">
                            <button class="add-questions-btn text-blue-600 hover:text-blue-800 p-1 rounded" data-quiz-id="' . $quiz['id'] . '" title="Add Questions">
                                <i class="fas fa-question-circle"></i>
                            </button>
                            <button class="edit-quiz-btn text-yellow-600 hover:text-yellow-800 p-1 rounded" data-quiz-id="' . $quiz['id'] . '" title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="delete-quiz-btn text-red-600 hover:text-red-800 p-1 rounded" data-quiz-id="' . $quiz['id'] . '" title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>';
        }
        
        $table_html .= '
                    </tbody>
                </table>
            </div>';
    } else {
        $table_html .= '
            <div class="text-center py-8 text-gray-500">
                <i class="fas fa-file-alt text-4xl mb-3 text-gray-400"></i>
                <p class="text-lg mb-2">No quizzes found</p>
                <p class="text-sm">Get started by creating your first quiz</p>
                <button id="newQuizBtn2" class="mt-4 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">
                    <i class="fas fa-plus mr-2"></i> Create New Quiz
                </button>
            </div>';
    }
    
    $table_html .= '</div>';

    $html = $filter_html . $table_html;
    
    echo json_encode(['success' => true, 'html' => $html]);
}

function getCreateForm() {
    global $teacher_id;
    
    $term_id = isset($_GET['term_id']) ? intval($_GET['term_id']) : 0;
    $academic_year = isset($_GET['academic_year']) ? mysqli_real_escape_string($GLOBALS['conn'], $_GET['academic_year']) : '';
    
    // Get teacher classes for current term
    $teacher_classes = getTeacherClassesList($term_id, $academic_year);
    
    $html = '
        <div class="mb-6 bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-xl font-semibold text-gray-800 mb-4">Create New Quiz</h3>
            
            <form id="quizForm" method="POST">
                <input type="hidden" name="action" value="save_quiz">
                <input type="hidden" name="term_id" value="' . $term_id . '">
                <input type="hidden" name="academic_year" value="' . htmlspecialchars($academic_year) . '">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Quiz Title *</label>
                        <input type="text" name="quiz_title" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Class *</label>
                        <select name="class_id" id="class_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                            <option value="">Select Class</option>';
    
    foreach ($teacher_classes as $class) {
        $html .= '<option value="' . $class['id'] . '">' . htmlspecialchars($class['class_name']) . '</option>';
    }
    
    $html .= '
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Section</label>
                        <select name="section_id" id="section_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" disabled>
                            <option value="">Select Section (Optional)</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Subject *</label>
                        <select name="subject_id" id="subject_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required disabled>
                            <option value="">Select Subject</option>
                        </select>
                        <div id="subject_info" class="mt-2 text-sm text-gray-500"></div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Time Limit (minutes)</label>
                        <input type="number" name="time_limit" min="1" value="30" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                        <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="draft">Draft</option>
                            <option value="active">Active</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                        <input type="datetime-local" name="start_date" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                        <input type="datetime-local" name="end_date" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Instructions</label>
                        <textarea name="instructions" rows="3" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                    </div>
                </div>
                
                <div class="mt-6 flex justify-end space-x-3">
                    <button type="button" id="cancelBtn" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition duration-200">
                        Cancel
                    </button>
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition duration-200">
                        Create Quiz
                    </button>
                </div>
            </form>
        </div>';

    echo json_encode(['success' => true, 'html' => $html]);
}

function getEditForm() {
    global $conn, $teacher_id;
    
    $quiz_id = isset($_GET['quiz_id']) ? intval($_GET['quiz_id']) : 0;
    $term_id = isset($_GET['term_id']) ? intval($_GET['term_id']) : 0;
    $academic_year = isset($_GET['academic_year']) ? mysqli_real_escape_string($conn, $_GET['academic_year']) : '';
    
    if ($quiz_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid quiz ID']);
        return;
    }
    
    // Fetch quiz details
    $quiz = getQuizDetails($quiz_id);
    
    if (!$quiz || $quiz['created_by'] != $teacher_id) {
        echo json_encode(['success' => false, 'message' => 'Quiz not found or unauthorized']);
        return;
    }
    
    // Use quiz's term/year if available, otherwise use provided/default
    if ($quiz['term_id'] > 0) {
        $term_id = $quiz['term_id'];
        $academic_year = $quiz['academic_year'];
    }
    
    $teacher_classes = getTeacherClassesList($term_id, $academic_year);
    $teacher_subjects = getTeacherSubjectsList($term_id, $academic_year);
    $sections = getClassSections($quiz['class_id']);
    
    $html = '
        <div class="mb-6 bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-xl font-semibold text-gray-800 mb-4">Edit Quiz: ' . htmlspecialchars($quiz['quiz_title']) . '</h3>
            
            <form id="quizForm" method="POST">
                <input type="hidden" name="action" value="save_quiz">
                <input type="hidden" name="quiz_id" value="' . $quiz_id . '">
                <input type="hidden" name="term_id" value="' . $term_id . '">
                <input type="hidden" name="academic_year" value="' . htmlspecialchars($academic_year) . '">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Quiz Title *</label>
                        <input type="text" name="quiz_title" value="' . htmlspecialchars($quiz['quiz_title']) . '" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Subject *</label>
                        <select name="subject_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>';
    
    foreach ($teacher_subjects as $subject) {
        $selected = $quiz['subject_id'] == $subject['id'] ? 'selected' : '';
        $html .= '<option value="' . $subject['id'] . '" ' . $selected . '>' . htmlspecialchars($subject['subject_name']) . '</option>';
    }
    
    $html .= '
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Class *</label>
                        <select name="class_id" id="class_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>';
    
    foreach ($teacher_classes as $class) {
        $selected = $quiz['class_id'] == $class['id'] ? 'selected' : '';
        $html .= '<option value="' . $class['id'] . '" ' . $selected . '>' . htmlspecialchars($class['class_name']) . '</option>';
    }
    
    $html .= '
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Section</label>
                        <select name="section_id" id="section_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">';
    
    $html .= '<option value="">Select Section (Optional)</option>';
    foreach ($sections as $section) {
        $selected = $quiz['section_id'] == $section['id'] ? 'selected' : '';
        $html .= '<option value="' . $section['id'] . '" ' . $selected . '>' . htmlspecialchars($section['section_name']) . '</option>';
    }
    
    $html .= '
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Time Limit (minutes)</label>
                        <input type="number" name="time_limit" min="1" value="' . $quiz['time_limit'] . '" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                        <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="draft" ' . ($quiz['status'] == 'draft' ? 'selected' : '') . '>Draft</option>
                            <option value="active" ' . ($quiz['status'] == 'active' ? 'selected' : '') . '>Active</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                        <input type="datetime-local" name="start_date" value="' . ($quiz['start_date'] ? date('Y-m-d\TH:i', strtotime($quiz['start_date'])) : '') . '" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                        <input type="datetime-local" name="end_date" value="' . ($quiz['end_date'] ? date('Y-m-d\TH:i', strtotime($quiz['end_date'])) : '') . '" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Instructions</label>
                        <textarea name="instructions" rows="3" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">' . htmlspecialchars($quiz['instructions']) . '</textarea>
                    </div>
                </div>
                
                <div class="mt-6 flex justify-end space-x-3">
                    <button type="button" id="cancelBtn" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition duration-200">
                        Cancel
                    </button>
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition duration-200">
                        Update Quiz
                    </button>
                </div>
            </form>
        </div>';

    echo json_encode(['success' => true, 'html' => $html]);
}

function getQuestionsView() {
    global $conn, $teacher_id;
    
    $quiz_id = isset($_GET['quiz_id']) ? intval($_GET['quiz_id']) : 0;
    $question_id = isset($_GET['question_id']) ? intval($_GET['question_id']) : 0;
    
    if ($quiz_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid quiz ID']);
        return;
    }
    
    // Fetch quiz details
    $quiz = getQuizDetails($quiz_id);
    
    if (!$quiz || $quiz['created_by'] != $teacher_id) {
        echo json_encode(['success' => false, 'message' => 'Quiz not found or unauthorized']);
        return;
    }
    
    // Fetch questions for this quiz
    $questions = getQuizQuestions($quiz_id);
    
    // Fetch question details if editing
    $question_details = [];
    if ($question_id > 0) {
        $question_details = getQuestionDetails($question_id);
        if (!$question_details || $question_details['quiz_id'] != $quiz_id) {
            $question_id = 0;
            $question_details = [];
        }
    }
    
    $html = '
        <div class="mb-6 bg-white rounded-lg border border-gray-200 p-6">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-xl font-semibold text-gray-800">
                    ' . (isset($question_details['id']) ? "Edit Question" : "Add Questions to: " . htmlspecialchars($quiz['quiz_title'])) . '
                </h3>
                <div class="flex space-x-2">
                    <button id="editQuizBtn" class="bg-yellow-600 hover:bg-yellow-700 text-white px-4 py-2 rounded-lg transition duration-200">
                        Edit Quiz
                    </button>
                    <button id="finishBtn" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition duration-200">
                        Finish
                    </button>
                </div>
            </div>
            
            <!-- Question Form -->
            <div class="mb-8 p-4 bg-gray-50 rounded-lg border border-gray-200">
                <h4 class="text-lg font-medium text-gray-700 mb-3">' . (isset($question_details['id']) ? "Edit Question" : "Add New Question") . '</h4>
                
                <form id="questionForm" method="POST">
                    <input type="hidden" name="quiz_id" value="' . $quiz_id . '">';
    
    if (isset($question_details['id'])) {
        $html .= '<input type="hidden" name="action" value="update_question">';
        $html .= '<input type="hidden" name="question_id" value="' . $question_details['id'] . '">';
    } else {
        $html .= '<input type="hidden" name="action" value="add_question">';
    }
    
    $html .= '
                    <div class="grid grid-cols-1 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Question Type</label>
                            <select name="question_type" id="question_type" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                                <option value="multiple_choice" ' . (isset($question_details['question_type']) && $question_details['question_type'] === 'multiple_choice' ? 'selected' : '') . '>Multiple Choice</option>
                                <option value="true_false" ' . (isset($question_details['question_type']) && $question_details['question_type'] === 'true_false' ? 'selected' : '') . '>True/False</option>
                                <option value="short_answer" ' . (isset($question_details['question_type']) && $question_details['question_type'] === 'short_answer' ? 'selected' : '') . '>Short Answer</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Question Text *</label>
                            <textarea name="question_text" rows="3" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>' . (isset($question_details['question_text']) ? htmlspecialchars($question_details['question_text']) : '') . '</textarea>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Marks</label>
                            <input type="number" name="marks" min="0" step="0.5" value="' . (isset($question_details['marks']) ? $question_details['marks'] : '1') . '" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>';
    
    // Multiple Choice Options
    $html .= '
        <div id="multiple_choice_options" class="question-type-section mb-4" style="display: ' . (isset($question_details['question_type']) && $question_details['question_type'] === 'multiple_choice' ? 'block' : 'none') . ';">
            <label class="block text-sm font-medium text-gray-700 mb-2">Options</label>
            <div class="space-y-3">';
    
    $options = isset($question_details['options']) ? $question_details['options'] : array_fill(0, 4, ['option_text' => '', 'is_correct' => 0]);
    $correct_index = -1;
    
    for ($i = 0; $i < 4; $i++) { 
        if (isset($options[$i]) && $options[$i]['is_correct'] == 1) {
            $correct_index = $i;
        }
        $checked = ($correct_index === $i || ($correct_index === -1 && $i === 0)) ? 'checked' : '';
        $value = isset($options[$i]) ? htmlspecialchars($options[$i]['option_text']) : '';
        
        $html .= '
            <div class="flex items-start">
                <input type="radio" name="correct_answer" value="' . $i . '" class="mt-2 mr-3" ' . $checked . '>
                <textarea name="options[]" placeholder="Option ' . ($i+1) . '" rows="2" class="flex-1 px-3 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-blue-500">' . $value . '</textarea>
            </div>';
    }
    
    $html .= '
            </div>
        </div>';
    
    // True/False Options
    $true_checked = 'checked';
    $false_checked = '';
    
    if (isset($question_details['options'])) {
        foreach ($question_details['options'] as $option) {
            if ($option['is_correct'] == 1) {
                if ($option['option_text'] == 'True') {
                    $true_checked = 'checked';
                    $false_checked = '';
                } else {
                    $true_checked = '';
                    $false_checked = 'checked';
                }
                break;
            }
        }
    }
    
    $html .= '
        <div id="true_false_options" class="question-type-section mb-4" style="display: ' . (isset($question_details['question_type']) && $question_details['question_type'] === 'true_false' ? 'block' : 'none') . ';">
            <label class="block text-sm font-medium text-gray-700 mb-2">Correct Answer</label>
            <div class="flex space-x-4">
                <label class="inline-flex items-center">
                    <input type="radio" name="true_false_answer" value="true" class="mr-2" ' . $true_checked . '>
                    <span>True</span>
                </label>
                <label class="inline-flex items-center">
                    <input type="radio" name="true_false_answer" value="false" class="mr-2" ' . $false_checked . '>
                    <span>False</span>
                </label>
            </div>
        </div>';
    
    // Short Answer Options
    $value = '';
    if (isset($question_details['options']) && !empty($question_details['options'])) {
        $value = htmlspecialchars($question_details['options'][0]['option_text']);
    }
    
    $html .= '
        <div id="short_answer_options" class="question-type-section mb-4" style="display: ' . (isset($question_details['question_type']) && $question_details['question_type'] === 'short_answer' ? 'block' : 'none') . ';">
            <label class="block text-sm font-medium text-gray-700 mb-2">Expected Answer (Optional)</label>
            <input type="text" name="short_answer" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" value="' . $value . '">
        </div>';
    
    $html .= '
                    <div class="mt-4">
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition duration-200">
                            ' . (isset($question_details['id']) ? 'Update Question' : 'Add Question') . '
                        </button>';
    
    if (isset($question_details['id'])) {
        $html .= '
                        <button type="button" id="cancelEditBtn" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg ml-2 transition duration-200">
                            Cancel
                        </button>';
    }
    
    $html .= '
                    </div>
                </form>
            </div>
            
            <!-- Existing Questions -->
            <h4 class="text-lg font-medium text-gray-700 mb-3">Existing Questions (' . count($questions) . ')</h4>';
    
    if (!empty($questions)) {
        $html .= '<div class="space-y-4">';
        
        foreach ($questions as $index => $question) {
            $html .= '
                <div class="p-4 border border-gray-200 rounded-lg quiz-card" data-quiz-id="' . $quiz_id . '">
                    <div class="flex justify-between items-start mb-3">
                        <div class="flex-1">
                            <p class="font-medium text-gray-800">Q' . ($index + 1) . ': ' . htmlspecialchars($question['question_text']) . '</p>
                        </div>
                        <span class="bg-gray-200 text-gray-700 text-xs font-medium px-2 py-1 rounded ml-2 whitespace-nowrap">
                            ' . ucfirst(str_replace('_', ' ', $question['question_type'])) . ' (' . $question['marks'] . ' marks)
                        </span>
                    </div>';
            
            // Display options based on question type
            if ($question['question_type'] === 'multiple_choice' && !empty($question['options'])) {
                $html .= '<div class="ml-4 mt-2">';
                foreach ($question['options'] as $option) {
                    $html .= '
                        <div class="flex items-center mb-1">
                            <input type="radio" ' . ($option['is_correct'] ? 'checked' : '') . ' disabled class="mr-2">
                            <span class="' . ($option['is_correct'] ? 'text-green-600 font-medium' : 'text-gray-600') . '">
                                ' . htmlspecialchars($option['option_text']) . '
                                ' . ($option['is_correct'] ? '<span class="text-green-500 ml-2"><i class="fas fa-check"></i> Correct</span>' : '') . '
                            </span>
                        </div>';
                }
                $html .= '</div>';
            } elseif ($question['question_type'] === 'true_false' && !empty($question['options'])) {
                $html .= '<div class="ml-4 mt-2">';
                foreach ($question['options'] as $option) {
                    $html .= '
                        <div class="flex items-center mb-1">
                            <input type="radio" ' . ($option['is_correct'] ? 'checked' : '') . ' disabled class="mr-2">
                            <span class="' . ($option['is_correct'] ? 'text-green-600 font-medium' : 'text-gray-600') . '">
                                ' . htmlspecialchars($option['option_text']) . '
                                ' . ($option['is_correct'] ? '<span class="text-green-500 ml-2"><i class="fas fa-check"></i> Correct</span>' : '') . '
                            </span>
                        </div>';
                }
                $html .= '</div>';
            } elseif ($question['question_type'] === 'short_answer' && !empty($question['options'])) {
                $html .= '<div class="ml-4 mt-2">';
                foreach ($question['options'] as $option) {
                    $html .= '
                        <div class="mb-1">
                            <span class="text-sm font-medium">Expected answer:</span>
                            <p class="text-sm text-gray-600 bg-yellow-50 p-2 rounded mt-1">' . htmlspecialchars($option['option_text']) . '</p>
                        </div>';
                }
                $html .= '</div>';
            }
            
            $html .= '
                    <div class="mt-3 flex justify-end space-x-2 pt-2 border-t border-gray-200">
                        <button class="edit-question-btn text-yellow-600 hover:text-yellow-800 text-sm" data-question-id="' . $question['id'] . '">
                            <i class="fas fa-edit mr-1"></i> Edit
                        </button>
                        <button class="delete-question-btn text-red-600 hover:text-red-800 text-sm" data-question-id="' . $question['id'] . '">
                            <i class="fas fa-trash mr-1"></i> Delete
                        </button>
                    </div>
                </div>';
        }
        
        $html .= '</div>';
    } else {
        $html .= '<p class="text-center py-8 text-gray-500">No questions added yet.</p>';
    }
    
    $html .= '</div>';

    echo json_encode(['success' => true, 'html' => $html]);
}

function saveQuiz() {
    global $conn, $teacher_id;
    
    $quiz_title = mysqli_real_escape_string($conn, $_POST['quiz_title'] ?? '');
    $subject_id = intval($_POST['subject_id'] ?? 0);
    $class_id = intval($_POST['class_id'] ?? 0);
    $section_id = isset($_POST['section_id']) && !empty($_POST['section_id']) ? intval($_POST['section_id']) : NULL;
    $time_limit = intval($_POST['time_limit'] ?? 30);
    $instructions = mysqli_real_escape_string($conn, $_POST['instructions'] ?? '');
    $status = $_POST['status'] ?? 'draft';
    $start_date = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
    $end_date = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
    $term_id = intval($_POST['term_id'] ?? 0);
    $academic_year = mysqli_real_escape_string($conn, $_POST['academic_year'] ?? '');
    $quiz_id = isset($_POST['quiz_id']) ? intval($_POST['quiz_id']) : 0;
    
    // Validate required fields
    if (empty($quiz_title) || empty($subject_id) || empty($class_id)) {
        echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
        return;
    }
    
    // Validate that teacher is authorized to teach this subject for the class/section in the current term
    $auth_query = "SELECT COUNT(*) as count FROM class_schedules 
                  WHERE teacher_id = $teacher_id 
                  AND class_id = $class_id 
                  AND subject_id = $subject_id";
    
    if ($section_id) {
        $auth_query .= " AND section_id = $section_id";
    }
    
    if ($term_id > 0) {
        $auth_query .= " AND term_id = $term_id";
    }
    if (!empty($academic_year)) {
        $auth_query .= " AND academic_year = '$academic_year'";
    }
    
    $auth_result = mysqli_query($conn, $auth_query);
    $auth_count = mysqli_fetch_assoc($auth_result)['count'];
    
    if ($auth_count == 0) {
        echo json_encode(['success' => false, 'message' => 'You are not authorized to create quizzes for this class/subject combination. Please select a valid class/subject from your teaching schedule.']);
        return;
    }
    
    if ($quiz_id > 0) {
        // Update existing quiz
        // Validate teacher authorization for this quiz
        $quiz_auth_query = "SELECT created_by FROM quizzes WHERE id = $quiz_id";
        $quiz_auth_result = mysqli_query($conn, $quiz_auth_query);
        
        if (mysqli_num_rows($quiz_auth_result) === 0) {
            echo json_encode(['success' => false, 'message' => 'Quiz not found.']);
            return;
        }
        
        $quiz_owner = mysqli_fetch_assoc($quiz_auth_result)['created_by'];
        if ($quiz_owner != $teacher_id) {
            echo json_encode(['success' => false, 'message' => 'You are not authorized to edit this quiz.']);
            return;
        }
        
        $update_query = "UPDATE quizzes SET 
                        quiz_title = '$quiz_title', 
                        subject_id = $subject_id, 
                        class_id = $class_id, 
                        section_id = " . ($section_id ? "$section_id" : "NULL") . ", 
                        time_limit = $time_limit, 
                        instructions = '$instructions', 
                        status = '$status',
                        start_date = " . ($start_date ? "'$start_date'" : "NULL") . ",
                        end_date = " . ($end_date ? "'$end_date'" : "NULL") . ",
                        term_id = $term_id,
                        academic_year = '$academic_year'
                        WHERE id = $quiz_id";
        
        if (mysqli_query($conn, $update_query)) {
            echo json_encode([
                'success' => true, 
                'message' => 'Quiz updated successfully!',
                'next_action' => 'list'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error updating quiz: ' . mysqli_error($conn)]);
        }
    } else {
        // Insert new quiz
        $insert_query = "INSERT INTO quizzes (quiz_title, subject_id, class_id, section_id, time_limit, 
                         instructions, status, start_date, end_date, term_id, academic_year, created_by, created_at) 
                         VALUES ('$quiz_title', $subject_id, $class_id, " . 
                         ($section_id ? "$section_id" : "NULL") . ", $time_limit, '$instructions', '$status', " . 
                         ($start_date ? "'$start_date'" : "NULL") . ", " . 
                         ($end_date ? "'$end_date'" : "NULL") . ", 
                         $term_id, '$academic_year', $teacher_id, NOW())";
        
        if (mysqli_query($conn, $insert_query)) {
            $quiz_id = mysqli_insert_id($conn);
            echo json_encode([
                'success' => true, 
                'message' => 'Quiz created successfully!',
                'quiz_id' => $quiz_id,
                'next_action' => 'add_questions'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error creating quiz: ' . mysqli_error($conn)]);
        }
    }
}

function addQuestion() {
    global $conn, $teacher_id;
    
    $quiz_id = intval($_POST['quiz_id'] ?? 0);
    $question_text = mysqli_real_escape_string($conn, $_POST['question_text'] ?? '');
    $question_type = $_POST['question_type'] ?? 'multiple_choice';
    $marks = floatval($_POST['marks'] ?? 1);
    
    if ($quiz_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid quiz ID']);
        return;
    }
    
    // Validate teacher authorization for this quiz
    $quiz_auth_query = "SELECT created_by FROM quizzes WHERE id = $quiz_id";
    $quiz_auth_result = mysqli_query($conn, $quiz_auth_query);
    
    if (mysqli_num_rows($quiz_auth_result) === 0) {
        echo json_encode(['success' => false, 'message' => 'Quiz not found.']);
        return;
    }
    
    $quiz_owner = mysqli_fetch_assoc($quiz_auth_result)['created_by'];
    if ($quiz_owner != $teacher_id) {
        echo json_encode(['success' => false, 'message' => 'You are not authorized to add questions to this quiz.']);
        return;
    }
    
    if (empty($question_text)) {
        echo json_encode(['success' => false, 'message' => 'Please enter question text.']);
        return;
    }
    
    // Insert question
    $insert_question = "INSERT INTO quiz_questions (quiz_id, question_text, question_type, marks, created_at) 
                        VALUES ($quiz_id, '$question_text', '$question_type', $marks, NOW())";
    
    if (mysqli_query($conn, $insert_question)) {
        $question_id = mysqli_insert_id($conn);
        
        // Handle options based on question type
        if ($question_type === 'multiple_choice') {
            $options = $_POST['options'] ?? [];
            $correct_answer = intval($_POST['correct_answer'] ?? 0);
            
            foreach ($options as $index => $option_text) {
                if (!empty(trim($option_text))) {
                    $is_correct = ($index == $correct_answer) ? 1 : 0;
                    $option_text = mysqli_real_escape_string($conn, $option_text);
                    
                    $insert_option = "INSERT INTO quiz_question_options (question_id, option_text, is_correct) 
                                      VALUES ($question_id, '$option_text', $is_correct)";
                    mysqli_query($conn, $insert_option);
                }
            }
        } else if ($question_type === 'true_false') {
            $correct_answer = $_POST['true_false_answer'] ?? 'true';
            
            // Add both True and False options, mark the correct one
            $true_option = "INSERT INTO quiz_question_options (question_id, option_text, is_correct) 
                            VALUES ($question_id, 'True', " . ($correct_answer === 'true' ? 1 : 0) . ")";
            mysqli_query($conn, $true_option);
            
            $false_option = "INSERT INTO quiz_question_options (question_id, option_text, is_correct) 
                             VALUES ($question_id, 'False', " . ($correct_answer === 'false' ? 1 : 0) . ")";
            mysqli_query($conn, $false_option);
        } else if ($question_type === 'short_answer') {
            $expected_answer = mysqli_real_escape_string($conn, $_POST['short_answer'] ?? '');
            if (!empty($expected_answer)) {
                $insert_option = "INSERT INTO quiz_question_options (question_id, option_text, is_correct) 
                                  VALUES ($question_id, '$expected_answer', 1)";
                mysqli_query($conn, $insert_option);
            }
        }
        
        echo json_encode(['success' => true, 'message' => 'Question added successfully!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error adding question: ' . mysqli_error($conn)]);
    }
}

function updateQuestion() {
    global $conn, $teacher_id;
    
    $question_id = intval($_POST['question_id'] ?? 0);
    $quiz_id = intval($_POST['quiz_id'] ?? 0);
    $question_text = mysqli_real_escape_string($conn, $_POST['question_text'] ?? '');
    $question_type = $_POST['question_type'] ?? 'multiple_choice';
    $marks = floatval($_POST['marks'] ?? 1);
    
    if ($question_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid question ID']);
        return;
    }
    
    if ($quiz_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid quiz ID']);
        return;
    }
    
    // Validate teacher authorization for this quiz
    $quiz_auth_query = "SELECT created_by FROM quizzes WHERE id = $quiz_id";
    $quiz_auth_result = mysqli_query($conn, $quiz_auth_query);
    
    if (mysqli_num_rows($quiz_auth_result) === 0) {
        echo json_encode(['success' => false, 'message' => 'Quiz not found.']);
        return;
    }
    
    $quiz_owner = mysqli_fetch_assoc($quiz_auth_result)['created_by'];
    if ($quiz_owner != $teacher_id) {
        echo json_encode(['success' => false, 'message' => 'You are not authorized to edit questions in this quiz.']);
        return;
    }
    
    if (empty($question_text)) {
        echo json_encode(['success' => false, 'message' => 'Please enter question text.']);
        return;
    }
    
    // Update question
    $update_question = "UPDATE quiz_questions SET 
                        question_text = '$question_text', 
                        question_type = '$question_type', 
                        marks = $marks 
                        WHERE id = $question_id";
    
    if (mysqli_query($conn, $update_question)) {
        // Delete existing options
        $delete_options = "DELETE FROM quiz_question_options WHERE question_id = $question_id";
        mysqli_query($conn, $delete_options);
        
        // Handle options based on question type
        if ($question_type === 'multiple_choice') {
            $options = $_POST['options'] ?? [];
            $correct_answer = intval($_POST['correct_answer'] ?? 0);
            
            foreach ($options as $index => $option_text) {
                if (!empty(trim($option_text))) {
                    $is_correct = ($index == $correct_answer) ? 1 : 0;
                    $option_text = mysqli_real_escape_string($conn, $option_text);
                    
                    $insert_option = "INSERT INTO quiz_question_options (question_id, option_text, is_correct) 
                                      VALUES ($question_id, '$option_text', $is_correct)";
                    mysqli_query($conn, $insert_option);
                }
            }
        } else if ($question_type === 'true_false') {
            $correct_answer = $_POST['true_false_answer'] ?? 'true';
            
            // Add both True and False options, mark the correct one
            $true_option = "INSERT INTO quiz_question_options (question_id, option_text, is_correct) 
                            VALUES ($question_id, 'True', " . ($correct_answer === 'true' ? 1 : 0) . ")";
            mysqli_query($conn, $true_option);
            
            $false_option = "INSERT INTO quiz_question_options (question_id, option_text, is_correct) 
                             VALUES ($question_id, 'False', " . ($correct_answer === 'false' ? 1 : 0) . ")";
            mysqli_query($conn, $false_option);
        } else if ($question_type === 'short_answer') {
            $expected_answer = mysqli_real_escape_string($conn, $_POST['short_answer'] ?? '');
            if (!empty($expected_answer)) {
                $insert_option = "INSERT INTO quiz_question_options (question_id, option_text, is_correct) 
                                  VALUES ($question_id, '$expected_answer', 1)";
                mysqli_query($conn, $insert_option);
            }
        }
        
        echo json_encode(['success' => true, 'message' => 'Question updated successfully!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error updating question: ' . mysqli_error($conn)]);
    }
}

function deleteQuiz() {
    global $conn, $teacher_id;
    
    $quiz_id = intval($_POST['quiz_id'] ?? 0);
    
    if ($quiz_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid quiz ID']);
        return;
    }
    
    // Validate teacher authorization for this quiz
    $quiz_auth_query = "SELECT created_by FROM quizzes WHERE id = $quiz_id";
    $quiz_auth_result = mysqli_query($conn, $quiz_auth_query);
    
    if (mysqli_num_rows($quiz_auth_result) === 0) {
        echo json_encode(['success' => false, 'message' => 'Quiz not found.']);
        return;
    }
    
    $quiz_owner = mysqli_fetch_assoc($quiz_auth_result)['created_by'];
    if ($quiz_owner != $teacher_id) {
        echo json_encode(['success' => false, 'message' => 'You are not authorized to delete this quiz.']);
        return;
    }
    
    // Start transaction
    mysqli_begin_transaction($conn);
    
    try {
        // First delete related answers
        $delete_answers_query = "DELETE FROM quiz_answers WHERE option_id IN (
            SELECT id FROM quiz_question_options WHERE question_id IN (
                SELECT id FROM quiz_questions WHERE quiz_id = $quiz_id
            )
        )";
        mysqli_query($conn, $delete_answers_query);
        
        // Then delete related options
        $delete_options_query = "DELETE FROM quiz_question_options WHERE question_id IN (
            SELECT id FROM quiz_questions WHERE quiz_id = $quiz_id
        )";
        mysqli_query($conn, $delete_options_query);
        
        // Then delete related questions
        $delete_questions_query = "DELETE FROM quiz_questions WHERE quiz_id = $quiz_id";
        mysqli_query($conn, $delete_questions_query);
        
        // Delete quiz results
        $delete_results_query = "DELETE FROM quiz_results WHERE quiz_id = $quiz_id";
        mysqli_query($conn, $delete_results_query);
        
        // Finally delete the quiz
        $delete_query = "DELETE FROM quizzes WHERE id = $quiz_id";
        if (mysqli_query($conn, $delete_query)) {
            mysqli_commit($conn);
            echo json_encode(['success' => true, 'message' => 'Quiz deleted successfully!']);
        } else {
            throw new Exception("Error deleting quiz: " . mysqli_error($conn));
        }
    } catch (Exception $e) {
        mysqli_rollback($conn);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function deleteQuestion() {
    global $conn, $teacher_id;
    
    $question_id = intval($_POST['question_id'] ?? 0);
    
    if ($question_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid question ID']);
        return;
    }
    
    // Validate teacher authorization for this question (through quiz ownership)
    $question_auth_query = "SELECT quizzes.created_by 
                           FROM quiz_questions 
                           JOIN quizzes ON quiz_questions.quiz_id = quizzes.id 
                           WHERE quiz_questions.id = $question_id";
    $question_auth_result = mysqli_query($conn, $question_auth_query);
    
    if (mysqli_num_rows($question_auth_result) === 0) {
        echo json_encode(['success' => false, 'message' => 'Question not found.']);
        return;
    }
    
    $question_owner = mysqli_fetch_assoc($question_auth_result)['created_by'];
    if ($question_owner != $teacher_id) {
        echo json_encode(['success' => false, 'message' => 'You are not authorized to delete this question.']);
        return;
    }
    
    // Start transaction
    mysqli_begin_transaction($conn);
    
    try {
        // First delete related answers
        $delete_answers_query = "DELETE FROM quiz_answers WHERE option_id IN (
            SELECT id FROM quiz_question_options WHERE question_id = $question_id
        )";
        mysqli_query($conn, $delete_answers_query);
        
        // Then delete related options
        $delete_options_query = "DELETE FROM quiz_question_options WHERE question_id = $question_id";
        mysqli_query($conn, $delete_options_query);
        
        // Then delete the question
        $delete_query = "DELETE FROM quiz_questions WHERE id = $question_id";
        if (mysqli_query($conn, $delete_query)) {
            mysqli_commit($conn);
            echo json_encode(['success' => true, 'message' => 'Question deleted successfully!']);
        } else {
            throw new Exception("Error deleting question: " . mysqli_error($conn));
        }
    } catch (Exception $e) {
        mysqli_rollback($conn);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

// Helper functions
function getTeacherClassesList($term_id = 0, $academic_year = '') {
    global $conn, $teacher_id;
    
    $query = "SELECT DISTINCT c.id, c.class_name 
              FROM class_schedules cs
              JOIN classes c ON cs.class_id = c.id
              WHERE cs.teacher_id = $teacher_id";
    
    if ($term_id > 0) {
        $query .= " AND cs.term_id = $term_id";
    }
    if (!empty($academic_year)) {
        $query .= " AND cs.academic_year = '$academic_year'";
    }
    
    $query .= " ORDER BY c.class_name";
    
    $result = mysqli_query($conn, $query);
    $classes = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $classes[] = $row;
    }
    return $classes;
}

function getTeacherSubjectsList($term_id = 0, $academic_year = '') {
    global $conn, $teacher_id;
    
    $query = "SELECT DISTINCT s.id, s.subject_name
              FROM class_schedules cs
              JOIN subjects s ON cs.subject_id = s.id
              WHERE cs.teacher_id = $teacher_id";
    
    if ($term_id > 0) {
        $query .= " AND cs.term_id = $term_id";
    }
    if (!empty($academic_year)) {
        $query .= " AND cs.academic_year = '$academic_year'";
    }
    
    $query .= " ORDER BY s.subject_name";
    
    $result = mysqli_query($conn, $query);
    $subjects = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $subjects[] = $row;
    }
    return $subjects;
}

function getTeacherSectionsList($class_id, $term_id = 0, $academic_year = '') {
    global $conn, $teacher_id;
    
    $query = "SELECT DISTINCT s.id, s.section_name
              FROM class_schedules cs
              JOIN sections s ON cs.section_id = s.id
              WHERE cs.teacher_id = $teacher_id
              AND cs.class_id = $class_id";
    
    if ($term_id > 0) {
        $query .= " AND cs.term_id = $term_id";
    }
    if (!empty($academic_year)) {
        $query .= " AND cs.academic_year = '$academic_year'";
    }
    
    $query .= " ORDER BY s.section_name";
    
    $result = mysqli_query($conn, $query);
    $sections = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $sections[] = $row;
    }
    return $sections;
}

function getTeacherQuizzes($teacher_id, $class_id = 0, $section_id = 0, $subject_id = 0, $term_id = 0, $academic_year = '') {
    global $conn;
    
    $query = "SELECT q.*, s.subject_name, c.class_name, sec.section_name 
              FROM quizzes q 
              LEFT JOIN subjects s ON q.subject_id = s.id 
              LEFT JOIN classes c ON q.class_id = c.id 
              LEFT JOIN sections sec ON q.section_id = sec.id 
              WHERE q.created_by = $teacher_id";
    
    if ($class_id > 0) $query .= " AND q.class_id = $class_id";
    if ($section_id > 0) $query .= " AND q.section_id = $section_id";
    if ($subject_id > 0) $query .= " AND q.subject_id = $subject_id";
    
    // Filter by term and academic year if specified
    if ($term_id > 0) $query .= " AND q.term_id = $term_id";
    if (!empty($academic_year)) $query .= " AND q.academic_year = '$academic_year'";
    
    $query .= " ORDER BY q.created_at DESC";
    $result = mysqli_query($conn, $query);
    
    $quizzes = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $quizzes[] = $row;
    }
    return $quizzes;
}

function getQuizDetails($quiz_id) {
    global $conn;
    
    $query = "SELECT q.*, s.subject_name, c.class_name, sec.section_name 
              FROM quizzes q 
              LEFT JOIN subjects s ON q.subject_id = s.id 
              LEFT JOIN classes c ON q.class_id = c.id 
              LEFT JOIN sections sec ON q.section_id = sec.id 
              WHERE q.id = $quiz_id";
    $result = mysqli_query($conn, $query);
    
    return mysqli_fetch_assoc($result);
}

function getQuizQuestions($quiz_id) {
    global $conn;
    
    $query = "SELECT * FROM quiz_questions WHERE quiz_id = $quiz_id ORDER BY created_at";
    $result = mysqli_query($conn, $query);
    
    $questions = [];
    while ($question = mysqli_fetch_assoc($result)) {
        // Fetch options for all question types
        $options = [];
        $options_query = "SELECT * FROM quiz_question_options WHERE question_id = {$question['id']}";
        $options_result = mysqli_query($conn, $options_query);
        while ($option = mysqli_fetch_assoc($options_result)) {
            $options[] = $option;
        }
        $question['options'] = $options;
        $questions[] = $question;
    }
    return $questions;
}

function getQuestionDetails($question_id) {
    global $conn;
    
    $query = "SELECT * FROM quiz_questions WHERE id = $question_id";
    $result = mysqli_query($conn, $query);
    
    if (!$result || mysqli_num_rows($result) === 0) {
        return null;
    }
    
    $question = mysqli_fetch_assoc($result);
    
    // Fetch options for the question
    $options = [];
    $options_query = "SELECT * FROM quiz_question_options WHERE question_id = $question_id";
    $options_result = mysqli_query($conn, $options_query);
    while ($option = mysqli_fetch_assoc($options_result)) {
        $options[] = $option;
    }
    $question['options'] = $options;
    
    return $question;
}

function getQuestionCount($quiz_id) {
    global $conn;
    
    $query = "SELECT COUNT(*) as count FROM quiz_questions WHERE quiz_id = $quiz_id";
    $result = mysqli_query($conn, $query);
    $row = mysqli_fetch_assoc($result);
    return $row['count'];
}

function getClassSections($class_id) {
    global $conn;
    
    $query = "SELECT id, section_name FROM sections 
              WHERE class_id = $class_id AND status = 'active' 
              ORDER BY section_name";
    $result = mysqli_query($conn, $query);
    
    $sections = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $sections[] = $row;
    }
    return $sections;
}
?>