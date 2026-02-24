<?php
session_start();
include '../config/conn.php';

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'teacher') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

$teacher_id = $_SESSION['user_id'];

// Handle different actions
$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'list':
    case 'get_lesson_list':
        getLessonList();
        break;
    case 'create':
        getCreateForm();
        break;
    case 'edit':
        getEditForm();
        break;
    case 'view':
        getLessonView();
        break;
    case 'get_sections':
        getSections();
        break;
    case 'get_class_subjects':
        getClassSubjects();
        break;
    case 'get_teacher_classes':
        getTeacherClassesByTerm();
        break;
    case 'get_schedule':
        getSchedule();
        break;
    case 'create_lesson':
        createLesson();
        break;
    case 'update_lesson':
        updateLesson();
        break;
    case 'delete_lesson':
        deleteLesson();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

// ==================== MAIN FUNCTIONS ====================

function getLessonList() {
    global $conn, $teacher_id;
    
    try {
        // Get filter parameters
        $class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
        $section_id = isset($_GET['section_id']) ? intval($_GET['section_id']) : 0;
        $subject_id = isset($_GET['subject_id']) ? intval($_GET['subject_id']) : 0;

        // Fetch teacher classes and subjects
        $teacher_classes = getTeacherClasses();
        $teacher_subjects = getTeacherSubjects();
        $sections = [];

        if ($class_id > 0) {
            $sections = getClassSections($class_id);
        }

        // Build filter form HTML
        $filter_html = '
            <div class="mb-6 bg-gray-50 p-4 rounded-lg">
                <form id="filterForm" class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        <!-- Class Filter -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Class</label>
                            <select name="class_id" id="class_filter" class="form-input">
                                <option value="">All Classes</option>';
        
        foreach ($teacher_classes as $class) {
            $selected = $class_id == $class['id'] ? 'selected' : '';
            $filter_html .= '<option value="' . $class['id'] . '" ' . $selected . '>' . 
                           htmlspecialchars($class['class_name']) . '</option>';
        }
        
        $filter_html .= '
                            </select>
                        </div>
                        
                        <!-- Section Filter -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Section</label>
                            <select name="section_id" id="section_filter" class="form-input" ' . ($class_id == 0 ? 'disabled' : '') . '>
                                <option value="">All Sections</option>';
        
        foreach ($sections as $section) {
            $selected = $section_id == $section['id'] ? 'selected' : '';
            $filter_html .= '<option value="' . $section['id'] . '" ' . $selected . '>' . 
                           htmlspecialchars($section['section_name']) . '</option>';
        }
        
        $filter_html .= '
                            </select>
                        </div>
                        
                        <!-- Subject Filter -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Subject</label>
                            <select name="subject_id" id="subject_filter" class="form-input">
                                <option value="">All Subjects</option>';
        
        foreach ($teacher_subjects as $subject) {
            $selected = $subject_id == $subject['id'] ? 'selected' : '';
            $filter_html .= '<option value="' . $subject['id'] . '" ' . $selected . '>' . 
                           htmlspecialchars($subject['subject_name']) . '</option>';
        }
        
        $filter_html .= '
                            </select>
                        </div>
                        
                        <!-- Buttons -->
                        <div class="flex items-end space-x-2">
                            <button type="submit" class="btn-primary h-10">
                                <i class="fas fa-filter mr-2"></i> Filter
                            </button>
                            <button type="button" id="clearFilters" class="btn-secondary h-10">
                                <i class="fas fa-times mr-2"></i> Clear
                            </button>
                        </div>
                    </div>
                </form>
            </div>';

        // Add create button separately
        $filter_html .= '
            <div class="flex justify-between items-center mb-6">
                <div class="text-lg font-semibold text-gray-900">Lesson Notes</div>
                <button id="newLessonBtn" class="btn-primary bg-green-600 hover:bg-green-700">
                    <i class="fas fa-plus mr-2"></i> New Lesson Note
                </button>
            </div>';

        // Fetch lesson notes
        $lesson_notes = getLessonNotes($class_id, $section_id, $subject_id);
        
        $table_html = '
            <div class="bg-white p-4 rounded-lg border border-gray-200">
                <div class="overflow-x-auto">
                    <table class="min-w-full bg-white divide-y divide-gray-200">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Topic</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Subject</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Class/Section</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">';
        
        if (!empty($lesson_notes)) {
            foreach ($lesson_notes as $lesson) {
                $status_class = $lesson['status'] === 'completed' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800';
                
                $table_html .= '
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">' . htmlspecialchars($lesson['topic']) . '</div>
                            <div class="text-sm text-gray-500">' . htmlspecialchars(substr($lesson['objectives'], 0, 100)) . '...</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">' . htmlspecialchars($lesson['subject_name']) . '</div>
                            <button class="view-schedule-btn text-xs text-blue-600 hover:text-blue-800 mt-1" 
                                    data-class-id="' . $lesson['class_id'] . '" 
                                    data-section-id="' . $lesson['section_id'] . '"
                                    data-subject-id="' . $lesson['subject_id'] . '">
                                
                            </button>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">' . htmlspecialchars($lesson['class_name']) . '</div>
                            <div class="text-sm text-gray-500">' . ($lesson['section_name'] ?: 'All Sections') . '</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            ' . date('M j, Y', strtotime($lesson['date_taught'])) . '
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full ' . $status_class . '">
                                ' . ucfirst($lesson['status']) . '
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <div class="flex space-x-2">
                                <button class="view-btn text-blue-600 hover:text-blue-900" data-lesson-id="' . $lesson['id'] . '" title="View">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="edit-btn text-yellow-600 hover:text-yellow-900" data-lesson-id="' . $lesson['id'] . '" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="delete-btn text-red-600 hover:text-red-900" data-lesson-id="' . $lesson['id'] . '" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>';
            }
        } else {
            $table_html .= '
                    <tr>
                        <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                            <div class="flex flex-col items-center justify-center">
                                <i class="fas fa-book text-4xl text-gray-300 mb-4"></i>
                                <p class="text-lg font-medium text-gray-600 mb-2">No lesson notes found</p>
                                <p class="text-gray-500">Create your first lesson note to get started</p>
                                <button id="newLessonBtn2" class="btn-primary mt-4">
                                    <i class="fas fa-plus mr-2"></i> Create Lesson Note
                                </button>
                            </div>
                        </td>
                    </tr>';
        }
        
        $table_html .= '
                        </tbody>
                    </table>
                </div>
            </div>';

        $html = $filter_html . $table_html;
        
        echo json_encode(['success' => true, 'html' => $html]);
        
    } catch (Exception $e) {
        error_log("Error in getLessonList: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error loading lesson list: ' . $e->getMessage()]);
    }
}

function getCreateForm() {
    global $teacher_id;
    
    try {
        // Get current term
        $current_term = getCurrentTerm();
        
        $html = '
            <div class="mb-6 bg-white rounded-lg border border-gray-200 p-6">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-xl font-semibold text-gray-900">Create New Lesson Note</h3>';
        
        if ($current_term) {
            $html .= '<div class="text-sm text-gray-600 bg-blue-50 px-3 py-1 rounded">
                        Current Term: ' . htmlspecialchars($current_term['term_name']) . ' ' . htmlspecialchars($current_term['academic_year']) . '
                      </div>';
        }
        
        $html .= '<button id="viewScheduleBtn" class="btn-secondary">
                        <i class="fas fa-calendar-alt mr-2"></i> View Timetable
                    </button>
                </div>
                
                <form id="lessonForm" method="POST" class="space-y-6">
                    <input type="hidden" name="term_id" value="' . ($current_term ? $current_term['id'] : '0') . '">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Topic/Title <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="topic" class="form-input" placeholder="Enter lesson topic/title" required>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Class <span class="text-red-500">*</span>
                            </label>
                            <select name="class_id" id="class_id" class="form-input" required>
                                <option value="">Select Class</option>';
        
        // Load classes for current term
        $teacher_classes = getTeacherClasses();
        foreach ($teacher_classes as $class) {
            $html .= '<option value="' . $class['id'] . '">' . htmlspecialchars($class['class_name']) . '</option>';
        }
        
        $html .= '
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Section (Optional)
                            </label>
                            <select name="section_id" id="section_id" class="form-input" disabled>
                                <option value="">All Sections</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Subject <span class="text-red-500">*</span>
                            </label>
                            <select name="subject_id" id="subject_id" class="form-input" required disabled>
                                <option value="">Select Subject</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Date Taught <span class="text-red-500">*</span>
                            </label>
                            <input type="date" name="date_taught" value="' . date('Y-m-d') . '" class="form-input" required>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Duration (minutes)
                            </label>
                            <input type="number" name="duration" min="1" value="40" class="form-input">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Status
                            </label>
                            <select name="status" class="form-input">
                                <option value="draft">Draft</option>
                                <option value="completed">Completed</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Lesson Plan Sections -->
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Learning Objectives</label>
                            <textarea name="objectives" rows="3" class="form-input" placeholder="What should students be able to do after this lesson?"></textarea>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Teaching Materials/Resources</label>
                            <textarea name="materials" rows="2" class="form-input" placeholder="Textbooks, charts, multimedia, etc."></textarea>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Introduction (Set Induction)</label>
                            <textarea name="introduction" rows="3" class="form-input" placeholder="How will you introduce the lesson and engage students?"></textarea>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Presentation (Lesson Development)</label>
                            <textarea name="presentation" rows="4" class="form-input" placeholder="Step-by-step explanation of the main content"></textarea>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Practice (Guided & Independent)</label>
                            <textarea name="practice" rows="3" class="form-input" placeholder="Activities, exercises, or questions for students"></textarea>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Evaluation/Assessment</label>
                            <textarea name="evaluation" rows="2" class="form-input" placeholder="How will you assess student understanding?"></textarea>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Conclusion</label>
                            <textarea name="conclusion" rows="2" class="form-input" placeholder="Summary and reinforcement of key points"></textarea>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Homework/Assignment</label>
                            <textarea name="homework" rows="2" class="form-input" placeholder="Follow-up work for students"></textarea>
                        </div>
                    </div>
                    
                    <div class="pt-4 border-t border-gray-200">
                        <div class="flex justify-end gap-3">
                            <button type="button" id="cancelBtn" class="btn-secondary">
                                Cancel
                            </button>
                            <button type="submit" class="btn-primary">
                                Create Lesson Note
                            </button>
                        </div>
                    </div>
                </form>
            </div>';

        echo json_encode(['success' => true, 'html' => $html]);
        
    } catch (Exception $e) {
        error_log("Error in getCreateForm: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error loading create form: ' . $e->getMessage()]);
    }
}

function getEditForm() {
    global $conn, $teacher_id;
    
    try {
        $lesson_id = isset($_GET['lesson_id']) ? intval($_GET['lesson_id']) : 0;
        
        if ($lesson_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid lesson ID']);
            return;
        }
        
        // Fetch lesson details
        $lesson = getLessonDetails($lesson_id);
        
        if (!$lesson || $lesson['created_by'] != $teacher_id) {
            echo json_encode(['success' => false, 'message' => 'Lesson note not found or unauthorized']);
            return;
        }
        
        // Get current term
        $current_term = getCurrentTerm();
        
        $html = '
            <div class="mb-6 bg-white rounded-lg border border-gray-200 p-6">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-xl font-semibold text-gray-900">Edit Lesson Note: ' . htmlspecialchars($lesson['topic']) . '</h3>';
        
        if ($current_term) {
            $html .= '<div class="text-sm text-gray-600 bg-blue-50 px-3 py-1 rounded">
                        Current Term: ' . htmlspecialchars($current_term['term_name']) . ' ' . htmlspecialchars($current_term['academic_year']) . '
                      </div>';
        }
        
        $html .= '<button id="viewScheduleBtn" class="btn-secondary">
                        <i class="fas fa-calendar-alt mr-2"></i> View Timetable
                    </button>
                </div>
                
                <form id="lessonForm" method="POST" class="space-y-6">
                    <input type="hidden" name="lesson_id" value="' . $lesson_id . '">
                    <input type="hidden" name="term_id" value="' . ($current_term ? $current_term['id'] : '0') . '">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Topic/Title <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="topic" value="' . htmlspecialchars($lesson['topic']) . '" class="form-input" required>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Class <span class="text-red-500">*</span>
                            </label>
                            <select name="class_id" id="class_id" class="form-input" required>
                                <option value="">Select Class</option>';
        
        $teacher_classes = getTeacherClasses();
        foreach ($teacher_classes as $class) {
            $selected = $lesson['class_id'] == $class['id'] ? 'selected' : '';
            $html .= '<option value="' . $class['id'] . '" ' . $selected . '>' . htmlspecialchars($class['class_name']) . '</option>';
        }
        
        $html .= '
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Section (Optional)
                            </label>
                            <select name="section_id" id="section_id" class="form-input">
                                <option value="">All Sections</option>';
        
        $sections = getClassSections($lesson['class_id']);
        foreach ($sections as $section) {
            $selected = $lesson['section_id'] == $section['id'] ? 'selected' : '';
            $html .= '<option value="' . $section['id'] . '" ' . $selected . '>' . htmlspecialchars($section['section_name']) . '</option>';
        }
        
        $html .= '
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Subject <span class="text-red-500">*</span>
                            </label>
                            <select name="subject_id" id="subject_id" class="form-input" required>
                                <option value="">Select Subject</option>';
        
        $teacher_subjects = getTeacherSubjects();
        foreach ($teacher_subjects as $subject) {
            $selected = $lesson['subject_id'] == $subject['id'] ? 'selected' : '';
            $html .= '<option value="' . $subject['id'] . '" ' . $selected . '>' . htmlspecialchars($subject['subject_name']) . '</option>';
        }
        
        $html .= '
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Date Taught <span class="text-red-500">*</span>
                            </label>
                            <input type="date" name="date_taught" value="' . $lesson['date_taught'] . '" class="form-input" required>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Duration (minutes)
                            </label>
                            <input type="number" name="duration" min="1" value="' . $lesson['duration'] . '" class="form-input">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Status
                            </label>
                            <select name="status" class="form-input">
                                <option value="draft" ' . ($lesson['status'] == 'draft' ? 'selected' : '') . '>Draft</option>
                                <option value="completed" ' . ($lesson['status'] == 'completed' ? 'selected' : '') . '>Completed</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Lesson Plan Sections -->
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Learning Objectives</label>
                            <textarea name="objectives" rows="3" class="form-input">' . htmlspecialchars($lesson['objectives']) . '</textarea>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Teaching Materials/Resources</label>
                            <textarea name="materials" rows="2" class="form-input">' . htmlspecialchars($lesson['materials']) . '</textarea>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Introduction (Set Induction)</label>
                            <textarea name="introduction" rows="3" class="form-input">' . htmlspecialchars($lesson['introduction']) . '</textarea>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Presentation (Lesson Development)</label>
                            <textarea name="presentation" rows="4" class="form-input">' . htmlspecialchars($lesson['presentation']) . '</textarea>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Practice (Guided & Independent)</label>
                            <textarea name="practice" rows="3" class="form-input">' . htmlspecialchars($lesson['practice']) . '</textarea>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Evaluation/Assessment</label>
                            <textarea name="evaluation" rows="2" class="form-input">' . htmlspecialchars($lesson['evaluation']) . '</textarea>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Conclusion</label>
                            <textarea name="conclusion" rows="2" class="form-input">' . htmlspecialchars($lesson['conclusion']) . '</textarea>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Homework/Assignment</label>
                            <textarea name="homework" rows="2" class="form-input">' . htmlspecialchars($lesson['homework']) . '</textarea>
                        </div>
                    </div>
                    
                    <div class="pt-4 border-t border-gray-200">
                        <div class="flex justify-end gap-3">
                            <button type="button" id="cancelBtn" class="btn-secondary">
                                Cancel
                            </button>
                            <button type="submit" class="btn-primary">
                                Update Lesson Note
                            </button>
                        </div>
                    </div>
                </form>
            </div>';

        echo json_encode(['success' => true, 'html' => $html]);
        
    } catch (Exception $e) {
        error_log("Error in getEditForm: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error loading edit form: ' . $e->getMessage()]);
    }
}

function getLessonView() {
    global $conn, $teacher_id;
    
    try {
        $lesson_id = isset($_GET['lesson_id']) ? intval($_GET['lesson_id']) : 0;
        
        if ($lesson_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid lesson ID']);
            return;
        }
        
        // Fetch lesson details
        $lesson = getLessonDetails($lesson_id);
        
        if (!$lesson || $lesson['created_by'] != $teacher_id) {
            echo json_encode(['success' => false, 'message' => 'Lesson note not found or unauthorized']);
            return;
        }
        
        $status_class = $lesson['status'] === 'completed' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800';
        
        $html = '
            <div class="mb-6 bg-white rounded-lg border border-gray-200 p-6">
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h3 class="text-xl font-semibold text-gray-900">' . htmlspecialchars($lesson['topic']) . '</h3>
                        <p class="text-gray-600">' . htmlspecialchars($lesson['subject_name']) . ' • ' . 
                          htmlspecialchars($lesson['class_name']) . '</p>
                    </div>
                    <div class="flex gap-2">
                        <button id="editBtn" class="btn-primary">
                            <i class="fas fa-edit mr-2"></i> Edit
                        </button>
                        <button id="backBtn" class="btn-secondary">
                            <i class="fas fa-arrow-left mr-2"></i> Back
                        </button>
                    </div>
                </div>
                
                <input type="hidden" id="lessonId" value="' . $lesson_id . '">
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <h4 class="font-medium text-gray-700 mb-2">Basic Information</h4>
                        <div class="space-y-2">
                            <p><span class="font-semibold">Class:</span> ' . htmlspecialchars($lesson['class_name']) . '</p>
                            <p><span class="font-semibold">Section:</span> ' . ($lesson['section_name'] ?: 'All Sections') . '</p>
                            <p><span class="font-semibold">Date:</span> ' . date('F j, Y', strtotime($lesson['date_taught'])) . '</p>
                            <p><span class="font-semibold">Duration:</span> ' . $lesson['duration'] . ' minutes</p>
                            <p><span class="font-semibold">Status:</span> 
                                <span class="px-2 py-1 text-xs font-medium rounded-full ' . $status_class . '">
                                    ' . ucfirst($lesson['status']) . '
                                </span>
                            </p>
                        </div>
                    </div>
                    
                    <div class="md:col-span-2 bg-gray-50 p-4 rounded-lg">
                        <h4 class="font-medium text-gray-700 mb-2">Learning Objectives</h4>
                        <p class="text-gray-800">' . nl2br(htmlspecialchars($lesson['objectives'])) . '</p>
                    </div>
                </div>
                
                <div class="space-y-4">
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <h4 class="font-medium text-gray-700 mb-2">Teaching Materials/Resources</h4>
                        <p class="text-gray-800">' . nl2br(htmlspecialchars($lesson['materials'])) . '</p>
                    </div>
                    
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <h4 class="font-medium text-gray-700 mb-2">Introduction (Set Induction)</h4>
                        <p class="text-gray-800">' . nl2br(htmlspecialchars($lesson['introduction'])) . '</p>
                    </div>
                    
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <h4 class="font-medium text-gray-700 mb-2">Presentation (Lesson Development)</h4>
                        <p class="text-gray-800">' . nl2br(htmlspecialchars($lesson['presentation'])) . '</p>
                    </div>
                    
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <h4 class="font-medium text-gray-700 mb-2">Practice (Guided & Independent)</h4>
                        <p class="text-gray-800">' . nl2br(htmlspecialchars($lesson['practice'])) . '</p>
                    </div>
                    
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <h4 class="font-medium text-gray-700 mb-2">Evaluation/Assessment</h4>
                        <p class="text-gray-800">' . nl2br(htmlspecialchars($lesson['evaluation'])) . '</p>
                    </div>
                    
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <h4 class="font-medium text-gray-700 mb-2">Conclusion</h4>
                        <p class="text-gray-800">' . nl2br(htmlspecialchars($lesson['conclusion'])) . '</p>
                    </div>
                    
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <h4 class="font-medium text-gray-700 mb-2">Homework/Assignment</h4>
                        <p class="text-gray-800">' . nl2br(htmlspecialchars($lesson['homework'])) . '</p>
                    </div>
                </div>
            </div>';

        echo json_encode(['success' => true, 'html' => $html]);
        
    } catch (Exception $e) {
        error_log("Error in getLessonView: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error loading lesson view: ' . $e->getMessage()]);
    }
}

function getSections() {
    global $conn;
    
    try {
        $class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
        
        if ($class_id <= 0) {
            echo json_encode(['success' => true, 'sections' => []]);
            return;
        }
        
        $sections = getClassSections($class_id);
        echo json_encode(['success' => true, 'sections' => $sections]);
        
    } catch (Exception $e) {
        error_log("Error in getSections: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error loading sections: ' . $e->getMessage()]);
    }
}

function getClassSubjects() {
    global $conn, $teacher_id;
    
    try {
        $class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
        $term_id = isset($_GET['term_id']) ? intval($_GET['term_id']) : getCurrentTermId();
        
        if ($class_id <= 0) {
            echo json_encode(['success' => true, 'subjects' => []]);
            return;
        }
        
        $query = "SELECT DISTINCT s.id, s.subject_name 
                  FROM subjects s 
                  JOIN class_schedules cs ON s.id = cs.subject_id 
                  WHERE cs.teacher_id = $teacher_id 
                  AND cs.class_id = $class_id 
                  AND s.status = 'active'";
        
        if ($term_id > 0) {
            $query .= " AND cs.term_id = $term_id";
        }
        
        $query .= " ORDER BY s.subject_name";
        
        $result = mysqli_query($conn, $query);
        
        $subjects = [];
        while ($subject = mysqli_fetch_assoc($result)) {
            $subjects[] = $subject;
        }
        
        echo json_encode(['success' => true, 'subjects' => $subjects]);
        
    } catch (Exception $e) {
        error_log("Error in getClassSubjects: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error loading subjects: ' . $e->getMessage()]);
    }
}

function getTeacherClassesByTerm() {
    global $conn, $teacher_id;
    
    try {
        $term_id = isset($_GET['term_id']) ? intval($_GET['term_id']) : getCurrentTermId();
        
        $classes = getTeacherClasses($term_id);
        echo json_encode(['success' => true, 'classes' => $classes]);
        
    } catch (Exception $e) {
        error_log("Error in getTeacherClassesByTerm: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error loading classes: ' . $e->getMessage()]);
    }
}
function getSchedule() {
    global $conn, $teacher_id;
    
    try {
        $class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
        $section_id = isset($_GET['section_id']) ? intval($_GET['section_id']) : 0;
        $subject_id = isset($_GET['subject_id']) ? intval($_GET['subject_id']) : 0;
        
        // Start building the response
        $html = '<div class="space-y-6">';
        
        if ($class_id > 0) {
            // Get basic class info
            $class_info = getClassInfo($class_id);
            
            $html .= '<div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-4">';
            $html .= '<h4 class="font-semibold text-blue-800 mb-2">Schedule Information</h4>';
            $html .= '<p class="text-blue-700">';
            if ($class_info) {
                $html .= 'Class: <span class="font-medium">' . htmlspecialchars($class_info['class_name']) . '</span>';
            } else {
                $html .= 'Class ID: ' . $class_id;
            }
            
            if ($section_id > 0) {
                $section_info = getSectionInfo($section_id);
                $html .= ' • Section: <span class="font-medium">' . 
                        ($section_info ? htmlspecialchars($section_info['section_name']) : 'Section ' . $section_id) . '</span>';
            }
            
            if ($subject_id > 0) {
                $subject_info = getSubjectInfo($subject_id);
                $html .= ' • Subject: <span class="font-medium">' . 
                        ($subject_info ? htmlspecialchars($subject_info['subject_name']) : 'Subject ' . $subject_id) . '</span>';
            }
            $html .= '</p>';
            $html .= '</div>';
            
            // Try to get schedule from class_schedules table
            $query = "SELECT cs.*, s.subject_name, sec.section_name, 
                             c.class_name, t.term_name, 
                             CASE cs.day_of_week 
                                 WHEN 1 THEN 'Monday'
                                 WHEN 2 THEN 'Tuesday' 
                                 WHEN 3 THEN 'Wednesday'
                                 WHEN 4 THEN 'Thursday'
                                 WHEN 5 THEN 'Friday'
                                 WHEN 6 THEN 'Saturday'
                                 WHEN 7 THEN 'Sunday'
                                 ELSE 'Unknown'
                             END as day_name
                      FROM class_schedules cs
                      LEFT JOIN subjects s ON cs.subject_id = s.id
                      LEFT JOIN sections sec ON cs.section_id = sec.id
                      LEFT JOIN classes c ON cs.class_id = c.id
                      LEFT JOIN terms t ON cs.term_id = t.id
                      WHERE cs.teacher_id = $teacher_id 
                      AND cs.class_id = $class_id 
                      AND cs.status = 'active'";
            
            // Add filters
            if ($section_id > 0) {
                $query .= " AND (cs.section_id = $section_id OR cs.section_id IS NULL)";
            }
            
            if ($subject_id > 0) {
                $query .= " AND cs.subject_id = $subject_id";
            }
            
            // Get current term ID for filtering
            $current_term_id = getCurrentTermId();
            if ($current_term_id > 0) {
                $query .= " AND cs.term_id = $current_term_id";
            }
            
            $query .= " ORDER BY cs.day_of_week, cs.time_slot_id";
            
            $result = mysqli_query($conn, $query);
            
            if (!$result) {
                error_log("Database error in getSchedule: " . mysqli_error($conn));
                $html .= '<div class="bg-red-50 border border-red-200 rounded-lg p-6 text-center">';
                $html .= '<i class="fas fa-exclamation-triangle text-red-400 text-3xl mb-3"></i>';
                $html .= '<p class="text-red-700 font-medium">Database Error</p>';
                $html .= '<p class="text-red-600 text-sm mt-1">Unable to fetch schedule data</p>';
                $html .= '</div>';
            } elseif (mysqli_num_rows($result) > 0) {
                $html .= '<div class="overflow-x-auto">';
                $html .= '<table class="min-w-full bg-white border border-gray-200">';
                $html .= '<thead class="bg-gray-100">';
                $html .= '<tr>';
                $html .= '<th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Day</th>';
                $html .= '<th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Subject</th>';
                $html .= '<th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Section</th>';
                $html .= '<th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Time Slot</th>';
                $html .= '<th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Term</th>';
                $html .= '</tr>';
                $html .= '</thead>';
                $html .= '<tbody class="divide-y divide-gray-200">';
                
                while ($row = mysqli_fetch_assoc($result)) {
                    $html .= '<tr class="hover:bg-gray-50">';
                    $html .= '<td class="px-4 py-3 whitespace-nowrap text-sm font-medium text-gray-900">' . 
                            htmlspecialchars($row['day_name']) . '</td>';
                    $html .= '<td class="px-4 py-3 whitespace-nowrap text-sm text-gray-800">' . 
                            htmlspecialchars($row['subject_name']) . '</td>';
                    $html .= '<td class="px-4 py-3 whitespace-nowrap text-sm text-gray-600">' . 
                            ($row['section_name'] ? htmlspecialchars($row['section_name']) : 'All Sections') . '</td>';
                    $html .= '<td class="px-4 py-3 whitespace-nowrap text-sm text-gray-600">' . 
                            'Period ' . ($row['time_slot_id'] ?? 'N/A') . '</td>';
                    $html .= '<td class="px-4 py-3 whitespace-nowrap text-sm text-gray-600">' . 
                            htmlspecialchars($row['term_name'] ?? 'Current Term') . '</td>';
                    $html .= '</tr>';
                }
                
                $html .= '</tbody>';
                $html .= '</table>';
                $html .= '</div>';
            } else {
                $html .= '<div class="bg-yellow-50 border border-yellow-200 rounded-lg p-8 text-center">';
                $html .= '<i class="fas fa-calendar-alt text-yellow-400 text-4xl mb-4"></i>';
                $html .= '<h5 class="text-lg font-medium text-yellow-800 mb-2">No Schedule Found</h5>';
                $html .= '<p class="text-yellow-700">No timetable schedule has been set up for this selection.</p>';
                $html .= '<p class="text-yellow-600 text-sm mt-2">Please contact the school administration to set up your timetable.</p>';
                $html .= '</div>';
            }
        } else {
            $html .= '<div class="bg-gray-100 border border-gray-300 rounded-lg p-8 text-center">';
            $html .= '<i class="fas fa-calendar-plus text-gray-400 text-4xl mb-4"></i>';
            $html .= '<h5 class="text-lg font-medium text-gray-700 mb-2">Select a Class</h5>';
            $html .= '<p class="text-gray-600">Please select a class to view the timetable schedule.</p>';
            $html .= '</div>';
        }
        
        $html .= '</div>';
        
        echo json_encode(['success' => true, 'html' => $html]);
        
    } catch (Exception $e) {
        error_log("Error in getSchedule: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error loading schedule: ' . $e->getMessage()]);
    }
}

// Add these helper functions if they don't exist
function getClassInfo($class_id) {
    global $conn;
    $query = "SELECT class_name FROM classes WHERE id = $class_id";
    $result = mysqli_query($conn, $query);
    return mysqli_fetch_assoc($result);
}

function getSectionInfo($section_id) {
    global $conn;
    $query = "SELECT section_name FROM sections WHERE id = $section_id";
    $result = mysqli_query($conn, $query);
    return mysqli_fetch_assoc($result);
}

function getSubjectInfo($subject_id) {
    global $conn;
    $query = "SELECT subject_name FROM subjects WHERE id = $subject_id";
    $result = mysqli_query($conn, $query);
    return mysqli_fetch_assoc($result);
}

function createLesson() {
    global $conn, $teacher_id;
    
    try {
        // Get form data - term_id is in POST but not used in lesson_notes table
        $topic = mysqli_real_escape_string($conn, $_POST['topic'] ?? '');
        $subject_id = intval($_POST['subject_id'] ?? 0);
        $class_id = intval($_POST['class_id'] ?? 0);
        $section_id = isset($_POST['section_id']) && !empty($_POST['section_id']) ? intval($_POST['section_id']) : NULL;
        $date_taught = $_POST['date_taught'] ?? '';
        $duration = intval($_POST['duration'] ?? 40);
        $objectives = mysqli_real_escape_string($conn, $_POST['objectives'] ?? '');
        $materials = mysqli_real_escape_string($conn, $_POST['materials'] ?? '');
        $introduction = mysqli_real_escape_string($conn, $_POST['introduction'] ?? '');
        $presentation = mysqli_real_escape_string($conn, $_POST['presentation'] ?? '');
        $practice = mysqli_real_escape_string($conn, $_POST['practice'] ?? '');
        $evaluation = mysqli_real_escape_string($conn, $_POST['evaluation'] ?? '');
        $conclusion = mysqli_real_escape_string($conn, $_POST['conclusion'] ?? '');
        $homework = mysqli_real_escape_string($conn, $_POST['homework'] ?? '');
        $status = $_POST['status'] ?? 'draft';
        $term_id = intval($_POST['term_id'] ?? 0); // For validation only
        
        // Validate required fields
        if (empty($topic) || empty($subject_id) || empty($class_id) || empty($date_taught)) {
            echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
            return;
        }
        
        // Check if teacher is assigned to this class/subject/term
        $auth_query = "SELECT COUNT(*) as count FROM class_schedules 
                      WHERE teacher_id = $teacher_id 
                      AND class_id = $class_id 
                      AND subject_id = $subject_id";
        
        if ($term_id > 0) {
            $auth_query .= " AND term_id = $term_id";
        }
        
        if ($section_id) {
            $auth_query .= " AND (section_id = $section_id OR section_id IS NULL)";
        }
        
        $auth_result = mysqli_query($conn, $auth_query);
        $auth_count = mysqli_fetch_assoc($auth_result)['count'];
        
        if ($auth_count == 0) {
            $message = 'You are not assigned to teach this subject in the selected class';
            if ($term_id > 0) {
                $message .= ' for this term';
            }
            echo json_encode(['success' => false, 'message' => $message]);
            return;
        }
        
        // Insert lesson note (without term_id since it doesn't exist in the table)
        $insert_query = "INSERT INTO lesson_notes (topic, subject_id, class_id, section_id, 
                         date_taught, duration, objectives, materials, introduction, presentation, 
                         practice, evaluation, conclusion, homework, status, created_by, created_at) 
                         VALUES ('$topic', $subject_id, $class_id, " . 
                         ($section_id ? "$section_id" : "NULL") . ", '$date_taught', $duration, 
                         '$objectives', '$materials', '$introduction', '$presentation', '$practice', 
                         '$evaluation', '$conclusion', '$homework', '$status', 
                         $teacher_id, NOW())";
        
        if (mysqli_query($conn, $insert_query)) {
            $lesson_id = mysqli_insert_id($conn);
            echo json_encode([
                'success' => true, 
                'message' => 'Lesson note created successfully!',
                'lesson_id' => $lesson_id
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error creating lesson note: ' . mysqli_error($conn)]);
        }
        
    } catch (Exception $e) {
        error_log("Error in createLesson: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error creating lesson: ' . $e->getMessage()]);
    }
}

function updateLesson() {
    global $conn, $teacher_id;
    
    try {
        $lesson_id = intval($_POST['lesson_id'] ?? 0);
        $topic = mysqli_real_escape_string($conn, $_POST['topic'] ?? '');
        $subject_id = intval($_POST['subject_id'] ?? 0);
        $class_id = intval($_POST['class_id'] ?? 0);
        $section_id = isset($_POST['section_id']) && !empty($_POST['section_id']) ? intval($_POST['section_id']) : NULL;
        $date_taught = $_POST['date_taught'] ?? '';
        $duration = intval($_POST['duration'] ?? 40);
        $objectives = mysqli_real_escape_string($conn, $_POST['objectives'] ?? '');
        $materials = mysqli_real_escape_string($conn, $_POST['materials'] ?? '');
        $introduction = mysqli_real_escape_string($conn, $_POST['introduction'] ?? '');
        $presentation = mysqli_real_escape_string($conn, $_POST['presentation'] ?? '');
        $practice = mysqli_real_escape_string($conn, $_POST['practice'] ?? '');
        $evaluation = mysqli_real_escape_string($conn, $_POST['evaluation'] ?? '');
        $conclusion = mysqli_real_escape_string($conn, $_POST['conclusion'] ?? '');
        $homework = mysqli_real_escape_string($conn, $_POST['homework'] ?? '');
        $status = $_POST['status'] ?? 'draft';
        $term_id = intval($_POST['term_id'] ?? 0); // For validation only
        
        if ($lesson_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid lesson ID']);
            return;
        }
        
        // Validate teacher authorization for this lesson
        $lesson_auth_query = "SELECT created_by FROM lesson_notes WHERE id = $lesson_id";
        $lesson_auth_result = mysqli_query($conn, $lesson_auth_query);
        
        if (mysqli_num_rows($lesson_auth_result) === 0) {
            echo json_encode(['success' => false, 'message' => 'Lesson note not found.']);
            return;
        }
        
        $lesson_owner = mysqli_fetch_assoc($lesson_auth_result)['created_by'];
        if ($lesson_owner != $teacher_id) {
            echo json_encode(['success' => false, 'message' => 'You are not authorized to edit this lesson note.']);
            return;
        }
        
        // Validate required fields
        if (empty($topic) || empty($subject_id) || empty($class_id) || empty($date_taught)) {
            echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
            return;
        }
        
        // Check if teacher is assigned to this class/subject/term
        $auth_query = "SELECT COUNT(*) as count FROM class_schedules 
                      WHERE teacher_id = $teacher_id 
                      AND class_id = $class_id 
                      AND subject_id = $subject_id";
        
        if ($term_id > 0) {
            $auth_query .= " AND term_id = $term_id";
        }
        
        if ($section_id) {
            $auth_query .= " AND (section_id = $section_id OR section_id IS NULL)";
        }
        
        $auth_result = mysqli_query($conn, $auth_query);
        $auth_count = mysqli_fetch_assoc($auth_result)['count'];
        
        if ($auth_count == 0) {
            $message = 'You are not assigned to teach this subject in the selected class';
            if ($term_id > 0) {
                $message .= ' for this term';
            }
            echo json_encode(['success' => false, 'message' => $message]);
            return;
        }
        
        // Update lesson note (without term_id since it doesn't exist in the table)
        $update_query = "UPDATE lesson_notes SET 
                        topic = '$topic', 
                        subject_id = $subject_id, 
                        class_id = $class_id, 
                        section_id = " . ($section_id ? "$section_id" : "NULL") . ", 
                        date_taught = '$date_taught', 
                        duration = $duration, 
                        objectives = '$objectives', 
                        materials = '$materials', 
                        introduction = '$introduction', 
                        presentation = '$presentation', 
                        practice = '$practice', 
                        evaluation = '$evaluation', 
                        conclusion = '$conclusion', 
                        homework = '$homework', 
                        status = '$status',
                        updated_at = NOW()
                        WHERE id = $lesson_id";
        
        if (mysqli_query($conn, $update_query)) {
            echo json_encode([
                'success' => true, 
                'message' => 'Lesson note updated successfully!',
                'lesson_id' => $lesson_id
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error updating lesson note: ' . mysqli_error($conn)]);
        }
        
    } catch (Exception $e) {
        error_log("Error in updateLesson: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error updating lesson: ' . $e->getMessage()]);
    }
}

function deleteLesson() {
    global $conn, $teacher_id;
    
    try {
        $lesson_id = intval($_POST['lesson_id'] ?? 0);
        
        if ($lesson_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid lesson ID']);
            return;
        }
        
        // Validate teacher authorization for this lesson
        $lesson_auth_query = "SELECT created_by FROM lesson_notes WHERE id = $lesson_id";
        $lesson_auth_result = mysqli_query($conn, $lesson_auth_query);
        
        if (mysqli_num_rows($lesson_auth_result) === 0) {
            echo json_encode(['success' => false, 'message' => 'Lesson note not found.']);
            return;
        }
        
        $lesson_owner = mysqli_fetch_assoc($lesson_auth_result)['created_by'];
        if ($lesson_owner != $teacher_id) {
            echo json_encode(['success' => false, 'message' => 'You are not authorized to delete this lesson note.']);
            return;
        }
        
        // Delete lesson note
        $delete_query = "DELETE FROM lesson_notes WHERE id = $lesson_id";
        if (mysqli_query($conn, $delete_query)) {
            echo json_encode(['success' => true, 'message' => 'Lesson note deleted successfully!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error deleting lesson note: ' . mysqli_error($conn)]);
        }
        
    } catch (Exception $e) {
        error_log("Error in deleteLesson: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error deleting lesson: ' . $e->getMessage()]);
    }
}

// ==================== HELPER FUNCTIONS ====================

function getAcademicTerms() {
    global $conn;
    $query = "SELECT id, term_name, start_date, end_date, academic_year, term_order, status, created_at 
              FROM terms 
              WHERE status IN ('active', 'completed') 
              ORDER BY academic_year DESC, term_order ASC";
    $result = mysqli_query($conn, $query);
    $terms = [];
    while ($term = mysqli_fetch_assoc($result)) {
        $terms[] = $term;
    }
    return $terms;
}

function getCurrentTerm() {
    global $conn;
    $query = "SELECT * FROM terms WHERE status = 'active' AND NOW() BETWEEN start_date AND end_date LIMIT 1";
    $result = mysqli_query($conn, $query);
    if (mysqli_num_rows($result) > 0) {
        return mysqli_fetch_assoc($result);
    }
    return null;
}

function getCurrentTermId() {
    $term = getCurrentTerm();
    return $term ? $term['id'] : 0;
}

function getTeacherClasses($term_id = 0) {
    global $conn, $teacher_id;
    
    // Get classes for specified term
    $query = "SELECT DISTINCT c.id, c.class_name 
              FROM classes c 
              JOIN class_schedules cs ON c.id = cs.class_id 
              WHERE cs.teacher_id = $teacher_id 
              AND c.status = 'active'";
    
    if ($term_id > 0) {
        $query .= " AND cs.term_id = $term_id";
    }
    
    $query .= " ORDER BY c.class_name";
    
    $result = mysqli_query($conn, $query);
    
    if (mysqli_num_rows($result) === 0) {
        // Fallback: get all active classes
        $query = "SELECT id, class_name FROM classes WHERE status = 'active' ORDER BY class_name";
        $result = mysqli_query($conn, $query);
    }
    
    $classes = [];
    while ($class = mysqli_fetch_assoc($result)) {
        $classes[] = $class;
    }
    return $classes;
}

function getTeacherSubjects($term_id = 0) {
    global $conn, $teacher_id;
    
    // Get subjects for specified term
    $query = "SELECT DISTINCT s.id, s.subject_name 
              FROM subjects s 
              JOIN class_schedules cs ON s.id = cs.subject_id 
              WHERE cs.teacher_id = $teacher_id 
              AND s.status = 'active'";
    
    if ($term_id > 0) {
        $query .= " AND cs.term_id = $term_id";
    }
    
    $query .= " ORDER BY s.subject_name";
    
    $result = mysqli_query($conn, $query);
    
    if (mysqli_num_rows($result) === 0) {
        // Fallback: get all active subjects
        $query = "SELECT id, subject_name FROM subjects WHERE status = 'active' ORDER BY subject_name";
        $result = mysqli_query($conn, $query);
    }
    
    $subjects = [];
    while ($subject = mysqli_fetch_assoc($result)) {
        $subjects[] = $subject;
    }
    return $subjects;
}

function getClassSections($class_id) {
    global $conn;
    $query = "SELECT id, section_name FROM sections 
              WHERE class_id = $class_id AND status = 'active' 
              ORDER BY section_name";
    $result = mysqli_query($conn, $query);
    $sections = [];
    while ($section = mysqli_fetch_assoc($result)) {
        $sections[] = $section;
    }
    return $sections;
}

function getLessonDetails($lesson_id) {
    global $conn;
    $query = "SELECT ln.*, s.subject_name, c.class_name, sec.section_name
              FROM lesson_notes ln 
              LEFT JOIN subjects s ON ln.subject_id = s.id 
              LEFT JOIN classes c ON ln.class_id = c.id 
              LEFT JOIN sections sec ON ln.section_id = sec.id 
              WHERE ln.id = $lesson_id";
    $result = mysqli_query($conn, $query);
    return mysqli_fetch_assoc($result);
}

function getLessonNotes($class_id = 0, $section_id = 0, $subject_id = 0) {
    global $conn, $teacher_id;
    
    $query = "SELECT ln.*, s.subject_name, c.class_name, sec.section_name
              FROM lesson_notes ln 
              LEFT JOIN subjects s ON ln.subject_id = s.id 
              LEFT JOIN classes c ON ln.class_id = c.id 
              LEFT JOIN sections sec ON ln.section_id = sec.id 
              WHERE ln.created_by = $teacher_id";
              
    if ($class_id > 0) $query .= " AND ln.class_id = $class_id";
    if ($section_id > 0) $query .= " AND ln.section_id = $section_id";
    if ($subject_id > 0) $query .= " AND ln.subject_id = $subject_id";
    
    $query .= " ORDER BY ln.date_taught DESC, ln.created_at DESC";
    
    $result = mysqli_query($conn, $query);
    $lessons = [];
    while ($lesson = mysqli_fetch_assoc($result)) {
        $lessons[] = $lesson;
    }
    return $lessons;
}

function checkTableExists($table_name) {
    global $conn;
    $check_query = "SHOW TABLES LIKE '$table_name'";
    $check_result = mysqli_query($conn, $check_query);
    return mysqli_num_rows($check_result) > 0;
}
?>