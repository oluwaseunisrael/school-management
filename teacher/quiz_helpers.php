<?php
// Helper functions for the quiz system

// Database helper functions
function getTeacherClasses() {
    global $conn, $teacher_id;
    
    $query = "SELECT DISTINCT c.id, c.class_name 
             FROM classes c 
             JOIN class_schedules cs ON c.id = cs.class_id 
             WHERE cs.teacher_id = $teacher_id 
             AND c.status = 'active' 
             ORDER BY c.class_name";
    $result = mysqli_query($conn, $query);
    
    $classes = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $classes[] = $row;
    }
    return $classes;
}

function getTeacherSubjects() {
    global $conn, $teacher_id;
    
    $term_query = "SELECT academic_year FROM terms WHERE status = 'active' LIMIT 1";
    $term_result = mysqli_query($conn, $term_query);
    $term = mysqli_fetch_assoc($term_result);
    
    $query = "SELECT DISTINCT s.id, s.subject_name 
             FROM subjects s 
             JOIN class_schedules cs ON s.id = cs.subject_id 
             WHERE cs.teacher_id = $teacher_id";
    
    if ($term) {
        $query .= " AND cs.academic_year = '{$term['academic_year']}'";
    }
    
    $query .= " AND s.status = 'active' 
               ORDER BY s.subject_name";
    
    $result = mysqli_query($conn, $query);
    
    $subjects = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $subjects[] = $row;
    }
    return $subjects;
}

function getTeacherSubjectsForClass($class_id, $section_id = 0, $term_id = 0) {
    global $conn, $teacher_id;
    
    $academic_year = '';
    if ($term_id > 0) {
        $academic_query = "SELECT academic_year FROM terms WHERE id = $term_id";
        $academic_result = mysqli_query($conn, $academic_query);
        if ($academic_row = mysqli_fetch_assoc($academic_result)) {
            $academic_year = $academic_row['academic_year'];
        }
    } else {
        $current_term_query = "SELECT id, academic_year FROM terms WHERE status = 'active' LIMIT 1";
        $current_term_result = mysqli_query($conn, $current_term_query);
        if ($current_term = mysqli_fetch_assoc($current_term_result)) {
            $academic_year = $current_term['academic_year'];
            $term_id = $current_term['id'];
        }
    }
    
    $query = "SELECT DISTINCT s.id, s.subject_name 
             FROM subjects s 
             JOIN class_schedules cs ON s.id = cs.subject_id 
             WHERE cs.teacher_id = $teacher_id 
             AND cs.class_id = $class_id";
    
    if ($section_id > 0) {
        $query .= " AND cs.section_id = $section_id";
    }
    
    if (!empty($academic_year)) {
        $query .= " AND cs.academic_year = '$academic_year'";
        
        $check_column = "SHOW COLUMNS FROM class_schedules LIKE 'term_id'";
        $check_result = mysqli_query($conn, $check_column);
        $has_term_id = mysqli_num_rows($check_result) > 0;
        
        if ($has_term_id && $term_id > 0) {
            $query .= " AND cs.term_id = $term_id";
        }
    }
    
    $query .= " AND s.status = 'active' 
               ORDER BY s.subject_name";
    
    $result = mysqli_query($conn, $query);
    
    $subjects = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $subjects[] = $row;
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
    while ($row = mysqli_fetch_assoc($result)) {
        $sections[] = $row;
    }
    return $sections;
}

function getQuizzes($class_id = 0, $section_id = 0, $subject_id = 0) {
    global $conn, $teacher_id;
    
    $query = "SELECT q.*, s.subject_name, c.class_name, sec.section_name 
             FROM quizzes q 
             LEFT JOIN subjects s ON q.subject_id = s.id 
             LEFT JOIN classes c ON q.class_id = c.id 
             LEFT JOIN sections sec ON q.section_id = sec.id 
             WHERE q.created_by = $teacher_id";
             
    if ($class_id > 0) $query .= " AND q.class_id = $class_id";
    if ($section_id > 0) $query .= " AND q.section_id = $section_id";
    if ($subject_id > 0) $query .= " AND q.subject_id = $subject_id";
    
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

function formatDateRange($start_date, $end_date) {
    if ($start_date && $end_date) {
        return date('M j, Y', strtotime($start_date)) . ' to ' . date('M j, Y', strtotime($end_date));
    } elseif ($start_date) {
        return 'From ' . date('M j, Y', strtotime($start_date));
    } elseif ($end_date) {
        return 'Until ' . date('M j, Y', strtotime($end_date));
    } else {
        return 'No date restriction';
    }
}

// Question option display functions
function getMultipleChoiceOptions($question_details = []) {
    $html = '<div id="multiple_choice_options" class="mb-4" style="display: none;">
                <label class="block text-sm font-medium text-gray-700 mb-2">Options</label>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">';
    
    $options = isset($question_details['options']) ? $question_details['options'] : array_fill(0, 4, ['option_text' => '', 'is_correct' => 0]);
    $correct_index = -1;
    
    for ($i = 0; $i < 4; $i++) { 
        if (isset($options[$i]) && $options[$i]['is_correct'] == 1) {
            $correct_index = $i;
        }
        $checked = ($correct_index === $i || ($correct_index === -1 && $i === 0)) ? 'checked' : '';
        $value = isset($options[$i]) ? htmlspecialchars($options[$i]['option_text']) : '';
        
        $html .= '<div class="flex items-center">
                    <input type="radio" name="correct_answer" value="' . $i . '" class="mr-2" ' . $checked . '>
                    <input type="text" name="options[]" placeholder="Option ' . ($i+1) . '" value="' . $value . '" class="w-full px-3 py-1 border border-gray-300 rounded">
                  </div>';
    }
    
    $html .= '</div></div>';
    return $html;
}

function getTrueFalseOptions($question_details = []) {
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
    
    return '<div id="true_false_options" class="mb-4" style="display: none;">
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
}

function getShortAnswerOptions($question_details = []) {
    $value = '';
    if (isset($question_details['options']) && !empty($question_details['options'])) {
        $value = htmlspecialchars($question_details['options'][0]['option_text']);
    }
    
    return '<div id="short_answer_options" class="mb-4" style="display: none;">
                <label class="block text-sm font-medium text-gray-700 mb-2">Expected Answer (Optional)</label>
                <input type="text" name="short_answer" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" value="' . $value . '">
            </div>';
}

function getEssayOptions($question_details = []) {
    $value = '';
    if (isset($question_details['options']) && !empty($question_details['options'])) {
        $value = htmlspecialchars($question_details['options'][0]['option_text']);
    }
    
    return '<div id="essay_options" class="mb-4" style="display: none;">
                <label class="block text-sm font-medium text-gray-700 mb-2">Answer Guidelines (Optional)</label>
                <textarea name="essay_guidelines" rows="3" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">' . $value . '</textarea>
            </div>';
}
?>