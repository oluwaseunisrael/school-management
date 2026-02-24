<?php
include '../config/conn.php';

$student_id = intval($_GET['student_id'] ?? 0);
$subject_id = intval($_GET['subject_id'] ?? 0);
$term_id = intval($_GET['term_id'] ?? 0);
$class_id = intval($_GET['class_id'] ?? 0);
$section_id = intval($_GET['section_id'] ?? 0);

// Get student, subject, and term info
$student_query = "SELECT full_name, roll_number FROM students WHERE id = $student_id";
$student_result = mysqli_query($conn, $student_query);
$student = mysqli_fetch_assoc($student_result);

$subject_query = "SELECT subject_name FROM subjects WHERE id = $subject_id";
$subject_result = mysqli_query($conn, $subject_query);
$subject = mysqli_fetch_assoc($subject_result);

$term_query = "SELECT term_name, academic_year FROM terms WHERE id = $term_id";
$term_result = mysqli_query($conn, $term_query);
$term = mysqli_fetch_assoc($term_result);

// Check which columns exist
function columnExists($table, $column, $conn) {
    $query = "SHOW COLUMNS FROM $table LIKE '$column'";
    $result = mysqli_query($conn, $query);
    return mysqli_num_rows($result) > 0;
}

$has_ca_score_columns = columnExists('exam_results', 'ca_score1', $conn);

// Get existing score
$select_fields = [];
if ($has_ca_score_columns) {
    $select_fields[] = 'ca_score1 as ca1_score';
    $select_fields[] = 'ca_score2 as ca2_score';
    $select_fields[] = 'ca_score3 as ca3_score';
    $select_fields[] = 'ca_score4 as ca4_score';
} else {
    $select_fields[] = 'ca1_score';
    $select_fields[] = 'ca2_score';
    $select_fields[] = 'ca3_score';
    $select_fields[] = 'ca4_score';
}

$select_fields[] = 'exam_score';
$select_fields[] = 'total_score';
$select_fields[] = 'grade';
$select_fields[] = 'remark';

$select_string = implode(', ', $select_fields);

$score_query = "SELECT $select_string FROM exam_results 
               WHERE student_id = $student_id 
               AND subject_id = $subject_id
               AND class_id = $class_id 
               AND section_id = $section_id 
               AND term_id = $term_id 
               LIMIT 1";

$score_result = mysqli_query($conn, $score_query);
$score = mysqli_fetch_assoc($score_result) ?? [
    'ca1_score' => 0,
    'ca2_score' => 0,
    'ca3_score' => 0,
    'ca4_score' => 0,
    'exam_score' => 0,
    'total_score' => 0,
    'grade' => '',
    'remark' => ''
];
?>

<form id="editScoreForm" onsubmit="event.preventDefault(); updateTermScore();">
    <input type="hidden" name="student_id" value="<?php echo $student_id; ?>">
    <input type="hidden" name="subject_id" value="<?php echo $subject_id; ?>">
    <input type="hidden" name="term_id" value="<?php echo $term_id; ?>">
    <input type="hidden" name="class_id" value="<?php echo $class_id; ?>">
    <input type="hidden" name="section_id" value="<?php echo $section_id; ?>">
    
    <div class="mb-4">
        <p class="text-sm text-gray-600 mb-2">
            Student: <span class="font-medium"><?php echo $student['full_name']; ?></span> (Roll: <?php echo $student['roll_number']; ?>)
        </p>
        <p class="text-sm text-gray-600">
            Subject: <span class="font-medium"><?php echo $subject['subject_name']; ?></span>
        </p>
        <p class="text-sm text-gray-600">
            Term: <span class="font-medium"><?php echo $term['term_name']; ?> (<?php echo $term['academic_year']; ?>)</span>
        </p>
    </div>
    
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">CA1 (0-10)</label>
            <input type="number" name="ca1_score" value="<?php echo $score['ca1_score']; ?>" 
                   class="score-input-modal" min="0" max="10" step="0.5" required>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">CA2 (0-10)</label>
            <input type="number" name="ca2_score" value="<?php echo $score['ca2_score']; ?>" 
                   class="score-input-modal" min="0" max="10" step="0.5" required>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">CA3 (0-5)</label>
            <input type="number" name="ca3_score" value="<?php echo $score['ca3_score']; ?>" 
                   class="score-input-modal" min="0" max="5" step="0.5" required>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">CA4 (0-5)</label>
            <input type="number" name="ca4_score" value="<?php echo $score['ca4_score']; ?>" 
                   class="score-input-modal" min="0" max="5" step="0.5" required>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Exam (0-70)</label>
            <input type="number" name="exam_score" value="<?php echo $score['exam_score']; ?>" 
                   class="score-input-modal" min="0" max="70" step="0.5" required>
        </div>
    </div>
    
    <div class="mb-4">
        <label class="block text-sm font-medium text-gray-700 mb-1">Remark</label>
        <textarea name="remark" class="w-full p-2 border border-gray-300 rounded" 
                  rows="3"><?php echo htmlspecialchars($score['remark']); ?></textarea>
    </div>
    
    <div class="modal-actions">
        <button type="button" onclick="closeModal()" class="px-4 py-2 border border-gray-300 rounded text-gray-700 hover:bg-gray-50">
            Cancel
        </button>
        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
            Update Score
        </button>
    </div>
</form>