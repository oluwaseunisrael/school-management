<?php
session_start();
include '../config/conn.php';

// Check if user is logged in and is a teacher
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['user_type'] !== 'teacher') {
    header('Location: ../portal_login.php');
    exit();
}

$teacher_id = $_SESSION['user_id'];

// Get action
$action = $_POST['action'] ?? '';

switch ($action) {
    case 'create_quiz':
        processCreateQuiz();
        break;
    case 'update_quiz':
        processUpdateQuiz();
        break;
    case 'add_question':
        processAddQuestion();
        break;
    case 'update_question':
        processUpdateQuestion();
        break;
    case 'delete_quiz':
        processDeleteQuiz();
        break;
    case 'delete_question':
        processDeleteQuestion();
        break;
    default:
        $_SESSION['quiz_message'] = 'Invalid action';
        $_SESSION['quiz_message_type'] = 'error';
        header('Location: teacher_quiz.php');
        exit();
}

function processCreateQuiz() {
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
    
    // Validate required fields
    if (empty($quiz_title) || empty($subject_id) || empty($class_id)) {
        $_SESSION['quiz_message'] = 'Please fill in all required fields.';
        $_SESSION['quiz_message_type'] = 'error';
        header('Location: teacher_quiz.php?action=create');
        exit();
    }
    
    // Validate teacher authorization for current term
    $auth_query = "SELECT COUNT(*) as count FROM class_schedules 
                  WHERE teacher_id = $teacher_id 
                  AND class_id = $class_id 
                  AND subject_id = $subject_id";
    
    if ($section_id) {
        $auth_query .= " AND section_id = $section_id";
    }
    
    // Add academic year filter
    $academic_year = '';
    if ($term_id > 0) {
        $academic_query = "SELECT academic_year FROM terms WHERE id = $term_id";
        $academic_result = mysqli_query($conn, $academic_query);
        if ($academic_row = mysqli_fetch_assoc($academic_result)) {
            $academic_year = $academic_row['academic_year'];
            $auth_query .= " AND academic_year = '$academic_year'";
        }
    }
    
    $auth_result = mysqli_query($conn, $auth_query);
    $auth_count = mysqli_fetch_assoc($auth_result)['count'];
    
    if ($auth_count == 0) {
        $_SESSION['quiz_message'] = 'You are not authorized to create quizzes for this class/subject combination.';
        $_SESSION['quiz_message_type'] = 'error';
        header('Location: teacher_quiz.php?action=create');
        exit();
    }
    
    // Insert quiz
    $insert_query = "INSERT INTO quizzes (quiz_title, subject_id, class_id, section_id, time_limit, instructions, status, start_date, end_date, created_by, created_at) 
                     VALUES ('$quiz_title', $subject_id, $class_id, " . 
                     ($section_id ? "$section_id" : "NULL") . ", $time_limit, '$instructions', '$status', " . 
                     ($start_date ? "'$start_date'" : "NULL") . ", " . 
                     ($end_date ? "'$end_date'" : "NULL") . ", 
                     $teacher_id, NOW())";
    
    if (mysqli_query($conn, $insert_query)) {
        $quiz_id = mysqli_insert_id($conn);
        $_SESSION['quiz_message'] = 'Quiz created successfully!';
        $_SESSION['quiz_message_type'] = 'success';
        header("Location: teacher_quiz.php?action=add_questions&quiz_id=$quiz_id");
        exit();
    } else {
        $_SESSION['quiz_message'] = 'Error creating quiz: ' . mysqli_error($conn);
        $_SESSION['quiz_message_type'] = 'error';
        header('Location: teacher_quiz.php?action=create');
        exit();
    }
}

function processUpdateQuiz() {
    global $conn, $teacher_id;
    
    $quiz_id = intval($_POST['quiz_id'] ?? 0);
    $quiz_title = mysqli_real_escape_string($conn, $_POST['quiz_title'] ?? '');
    $subject_id = intval($_POST['subject_id'] ?? 0);
    $class_id = intval($_POST['class_id'] ?? 0);
    $section_id = isset($_POST['section_id']) && !empty($_POST['section_id']) ? intval($_POST['section_id']) : NULL;
    $time_limit = intval($_POST['time_limit'] ?? 30);
    $instructions = mysqli_real_escape_string($conn, $_POST['instructions'] ?? '');
    $status = $_POST['status'] ?? 'draft';
    $start_date = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
    $end_date = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
    
    if ($quiz_id <= 0) {
        $_SESSION['quiz_message'] = 'Invalid quiz ID';
        $_SESSION['quiz_message_type'] = 'error';
        header('Location: teacher_quiz.php');
        exit();
    }
    
    // Validate teacher authorization for this quiz
    $quiz_auth_query = "SELECT created_by FROM quizzes WHERE id = $quiz_id";
    $quiz_auth_result = mysqli_query($conn, $quiz_auth_query);
    
    if (mysqli_num_rows($quiz_auth_result) === 0) {
        $_SESSION['quiz_message'] = 'Quiz not found.';
        $_SESSION['quiz_message_type'] = 'error';
        header('Location: teacher_quiz.php');
        exit();
    }
    
    $quiz_owner = mysqli_fetch_assoc($quiz_auth_result)['created_by'];
    if ($quiz_owner != $teacher_id) {
        $_SESSION['quiz_message'] = 'You are not authorized to edit this quiz.';
        $_SESSION['quiz_message_type'] = 'error';
        header('Location: teacher_quiz.php');
        exit();
    }
    
    if (empty($quiz_title) || empty($subject_id) || empty($class_id)) {
        $_SESSION['quiz_message'] = 'Please fill in all required fields.';
        $_SESSION['quiz_message_type'] = 'error';
        header("Location: teacher_quiz.php?action=edit&quiz_id=$quiz_id");
        exit();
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
                    end_date = " . ($end_date ? "'$end_date'" : "NULL") . "
                    WHERE id = $quiz_id";
    
    if (mysqli_query($conn, $update_query)) {
        $_SESSION['quiz_message'] = 'Quiz updated successfully!';
        $_SESSION['quiz_message_type'] = 'success';
        header("Location: teacher_quiz.php?action=edit&quiz_id=$quiz_id");
        exit();
    } else {
        $_SESSION['quiz_message'] = 'Error updating quiz: ' . mysqli_error($conn);
        $_SESSION['quiz_message_type'] = 'error';
        header("Location: teacher_quiz.php?action=edit&quiz_id=$quiz_id");
        exit();
    }
}

function processAddQuestion() {
    global $conn, $teacher_id;
    
    $quiz_id = intval($_POST['quiz_id'] ?? 0);
    $question_text = mysqli_real_escape_string($conn, $_POST['question_text'] ?? '');
    $question_type = $_POST['question_type'] ?? 'multiple_choice';
    $marks = floatval($_POST['marks'] ?? 1);
    
    if ($quiz_id <= 0) {
        $_SESSION['quiz_message'] = 'Invalid quiz ID';
        $_SESSION['quiz_message_type'] = 'error';
        header('Location: teacher_quiz.php');
        exit();
    }
    
    // Validate teacher authorization for this quiz
    $quiz_auth_query = "SELECT created_by FROM quizzes WHERE id = $quiz_id";
    $quiz_auth_result = mysqli_query($conn, $quiz_auth_query);
    
    if (mysqli_num_rows($quiz_auth_result) === 0) {
        $_SESSION['quiz_message'] = 'Quiz not found.';
        $_SESSION['quiz_message_type'] = 'error';
        header('Location: teacher_quiz.php');
        exit();
    }
    
    $quiz_owner = mysqli_fetch_assoc($quiz_auth_result)['created_by'];
    if ($quiz_owner != $teacher_id) {
        $_SESSION['quiz_message'] = 'You are not authorized to add questions to this quiz.';
        $_SESSION['quiz_message_type'] = 'error';
        header('Location: teacher_quiz.php');
        exit();
    }
    
    if (empty($question_text)) {
        $_SESSION['quiz_message'] = 'Please enter question text.';
        $_SESSION['quiz_message_type'] = 'error';
        header("Location: teacher_quiz.php?action=add_questions&quiz_id=$quiz_id");
        exit();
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
        } else if ($question_type === 'essay') {
            $guidelines = mysqli_real_escape_string($conn, $_POST['essay_guidelines'] ?? '');
            if (!empty($guidelines)) {
                $insert_option = "INSERT INTO quiz_question_options (question_id, option_text, is_correct) 
                                  VALUES ($question_id, '$guidelines', 1)";
                mysqli_query($conn, $insert_option);
            }
        }
        
        $_SESSION['quiz_message'] = 'Question added successfully!';
        $_SESSION['quiz_message_type'] = 'success';
        header("Location: teacher_quiz.php?action=add_questions&quiz_id=$quiz_id");
        exit();
    } else {
        $_SESSION['quiz_message'] = 'Error adding question: ' . mysqli_error($conn);
        $_SESSION['quiz_message_type'] = 'error';
        header("Location: teacher_quiz.php?action=add_questions&quiz_id=$quiz_id");
        exit();
    }
}

function processUpdateQuestion() {
    global $conn, $teacher_id;
    
    $question_id = intval($_POST['question_id'] ?? 0);
    $quiz_id = intval($_POST['quiz_id'] ?? 0);
    $question_text = mysqli_real_escape_string($conn, $_POST['question_text'] ?? '');
    $question_type = $_POST['question_type'] ?? 'multiple_choice';
    $marks = floatval($_POST['marks'] ?? 1);
    
    if ($question_id <= 0) {
        $_SESSION['quiz_message'] = 'Invalid question ID';
        $_SESSION['quiz_message_type'] = 'error';
        header("Location: teacher_quiz.php?action=add_questions&quiz_id=$quiz_id");
        exit();
    }
    
    // Validate teacher authorization for this question (through quiz ownership)
    $question_auth_query = "SELECT quizzes.created_by 
                           FROM quiz_questions 
                           JOIN quizzes ON quiz_questions.quiz_id = quizzes.id 
                           WHERE quiz_questions.id = $question_id";
    $question_auth_result = mysqli_query($conn, $question_auth_query);
    
    if (mysqli_num_rows($question_auth_result) === 0) {
        $_SESSION['quiz_message'] = 'Question not found.';
        $_SESSION['quiz_message_type'] = 'error';
        header("Location: teacher_quiz.php?action=add_questions&quiz_id=$quiz_id");
        exit();
    }
    
    $question_owner = mysqli_fetch_assoc($question_auth_result)['created_by'];
    if ($question_owner != $teacher_id) {
        $_SESSION['quiz_message'] = 'You are not authorized to edit this question.';
        $_SESSION['quiz_message_type'] = 'error';
        header("Location: teacher_quiz.php?action=add_questions&quiz_id=$quiz_id");
        exit();
    }
    
    if (empty($question_text)) {
        $_SESSION['quiz_message'] = 'Please enter question text.';
        $_SESSION['quiz_message_type'] = 'error';
        header("Location: teacher_quiz.php?action=add_questions&quiz_id=$quiz_id&question_id=$question_id");
        exit();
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
        } else if ($question_type === 'essay') {
            $guidelines = mysqli_real_escape_string($conn, $_POST['essay_guidelines'] ?? '');
            if (!empty($guidelines)) {
                $insert_option = "INSERT INTO quiz_question_options (question_id, option_text, is_correct) 
                                  VALUES ($question_id, '$guidelines', 1)";
                mysqli_query($conn, $insert_option);
            }
        }
        
        $_SESSION['quiz_message'] = 'Question updated successfully!';
        $_SESSION['quiz_message_type'] = 'success';
        header("Location: teacher_quiz.php?action=add_questions&quiz_id=$quiz_id");
        exit();
    } else {
        $_SESSION['quiz_message'] = 'Error updating question: ' . mysqli_error($conn);
        $_SESSION['quiz_message_type'] = 'error';
        header("Location: teacher_quiz.php?action=add_questions&quiz_id=$quiz_id&question_id=$question_id");
        exit();
    }
}

function processDeleteQuiz() {
    global $conn, $teacher_id;
    
    $quiz_id = intval($_POST['quiz_id'] ?? 0);
    
    if ($quiz_id <= 0) {
        $_SESSION['quiz_message'] = 'Invalid quiz ID';
        $_SESSION['quiz_message_type'] = 'error';
        header('Location: teacher_quiz.php');
        exit();
    }
    
    // Validate teacher authorization for this quiz
    $quiz_auth_query = "SELECT created_by FROM quizzes WHERE id = $quiz_id";
    $quiz_auth_result = mysqli_query($conn, $quiz_auth_query);
    
    if (mysqli_num_rows($quiz_auth_result) === 0) {
        $_SESSION['quiz_message'] = 'Quiz not found.';
        $_SESSION['quiz_message_type'] = 'error';
        header('Location: teacher_quiz.php');
        exit();
    }
    
    $quiz_owner = mysqli_fetch_assoc($quiz_auth_result)['created_by'];
    if ($quiz_owner != $teacher_id) {
        $_SESSION['quiz_message'] = 'You are not authorized to delete this quiz.';
        $_SESSION['quiz_message_type'] = 'error';
        header('Location: teacher_quiz.php');
        exit();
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
            $_SESSION['quiz_message'] = 'Quiz deleted successfully!';
            $_SESSION['quiz_message_type'] = 'success';
            header('Location: teacher_quiz.php');
            exit();
        } else {
            throw new Exception("Error deleting quiz: " . mysqli_error($conn));
        }
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $_SESSION['quiz_message'] = $e->getMessage();
        $_SESSION['quiz_message_type'] = 'error';
        header('Location: teacher_quiz.php');
        exit();
    }
}

function processDeleteQuestion() {
    global $conn, $teacher_id;
    
    $question_id = intval($_POST['question_id'] ?? 0);
    $quiz_id = intval($_POST['quiz_id'] ?? 0);
    
    if ($question_id <= 0) {
        $_SESSION['quiz_message'] = 'Invalid question ID';
        $_SESSION['quiz_message_type'] = 'error';
        header("Location: teacher_quiz.php?action=add_questions&quiz_id=$quiz_id");
        exit();
    }
    
    // Validate teacher authorization for this question (through quiz ownership)
    $question_auth_query = "SELECT quizzes.created_by 
                           FROM quiz_questions 
                           JOIN quizzes ON quiz_questions.quiz_id = quizzes.id 
                           WHERE quiz_questions.id = $question_id";
    $question_auth_result = mysqli_query($conn, $question_auth_query);
    
    if (mysqli_num_rows($question_auth_result) === 0) {
        $_SESSION['quiz_message'] = 'Question not found.';
        $_SESSION['quiz_message_type'] = 'error';
        header("Location: teacher_quiz.php?action=add_questions&quiz_id=$quiz_id");
        exit();
    }
    
    $question_owner = mysqli_fetch_assoc($question_auth_result)['created_by'];
    if ($question_owner != $teacher_id) {
        $_SESSION['quiz_message'] = 'You are not authorized to delete this question.';
        $_SESSION['quiz_message_type'] = 'error';
        header("Location: teacher_quiz.php?action=add_questions&quiz_id=$quiz_id");
        exit();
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
            $_SESSION['quiz_message'] = 'Question deleted successfully!';
            $_SESSION['quiz_message_type'] = 'success';
            header("Location: teacher_quiz.php?action=add_questions&quiz_id=$quiz_id");
            exit();
        } else {
            throw new Exception("Error deleting question: " . mysqli_error($conn));
        }
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $_SESSION['quiz_message'] = $e->getMessage();
        $_SESSION['quiz_message_type'] = 'error';
        header("Location: teacher_quiz.php?action=add_questions&quiz_id=$quiz_id");
        exit();
    }
}
?>