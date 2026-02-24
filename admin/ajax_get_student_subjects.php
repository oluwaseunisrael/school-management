<?php
session_start();
include '../config/conn.php';

if (!isset($_SESSION['user_id'])) {
    echo '<div class="error-message">Not authenticated</div>';
    exit();
}

$student_id = intval($_GET['student_id']);
$class_id = intval($_GET['class_id']);
$section_id = intval($_GET['section_id']);
$term_id = intval($_GET['term_id']);

// Get all active subjects
$subjects_query = "SELECT id, subject_name, subject_code 
                  FROM subjects 
                  WHERE status = 'active' 
                  ORDER BY subject_name";

$subjects_result = mysqli_query($conn, $subjects_query);

if (mysqli_num_rows($subjects_result) > 0) {
    while ($subject = mysqli_fetch_assoc($subjects_result)) {
        // Check if CA columns exist, use fallback if not
        $column_check = mysqli_query($conn, "SHOW COLUMNS FROM exam_results LIKE 'ca1_score'");
        
        if (mysqli_num_rows($column_check) > 0) {
            // CA columns exist
            $score_query = "SELECT ca1_score, ca2_score, ca3_score, ca4_score, 
                                   exam_score, total_score, teacher_comment 
                            FROM exam_results 
                            WHERE student_id = ? 
                            AND subject_id = ? 
                            AND class_id = ? 
                            AND section_id = ? 
                            AND term_id = ?";
        } else {
            // CA columns don't exist, use old structure
            $score_query = "SELECT 
                               0 as ca1_score, 
                               0 as ca2_score, 
                               0 as ca3_score, 
                               0 as ca4_score,
                               exam_score, 
                               total_score, 
                               teacher_comment 
                            FROM exam_results 
                            WHERE student_id = ? 
                            AND subject_id = ? 
                            AND class_id = ? 
                            AND section_id = ? 
                            AND term_id = ?";
        }
        
        $stmt = mysqli_prepare($conn, $score_query);
        mysqli_stmt_bind_param($stmt, 'iiiii', $student_id, $subject['id'], $class_id, $section_id, $term_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        $existing_scores = [];
        if ($result && mysqli_num_rows($result) > 0) {
            $existing_scores = mysqli_fetch_assoc($result);
        }
        
        $ca1 = isset($existing_scores['ca1_score']) ? floatval($existing_scores['ca1_score']) : 0;
        $ca2 = isset($existing_scores['ca2_score']) ? floatval($existing_scores['ca2_score']) : 0;
        $ca3 = isset($existing_scores['ca3_score']) ? floatval($existing_scores['ca3_score']) : 0;
        $ca4 = isset($existing_scores['ca4_score']) ? floatval($existing_scores['ca4_score']) : 0;
        $exam = isset($existing_scores['exam_score']) ? floatval($existing_scores['exam_score']) : 0;
        $total = isset($existing_scores['total_score']) ? floatval($existing_scores['total_score']) : 0;
        $ca_total = $ca1 + $ca2 + $ca3 + $ca4;
        
        // Calculate grade
        $grade = '';
        if ($total >= 90) $grade = 'A+';
        elseif ($total >= 80) $grade = 'A';
        elseif ($total >= 70) $grade = 'B+';
        elseif ($total >= 60) $grade = 'B';
        elseif ($total >= 50) $grade = 'C';
        elseif ($total >= 40) $grade = 'D';
        else $grade = 'F';
        
        ?>
        <div class="subject-card" data-subject-id="<?php echo $subject['id']; ?>">
            <div class="subject-header">
                <div>
                    <h3 class="text-lg font-semibold text-gray-800"><?php echo $subject['subject_name']; ?></h3>
                    <p class="text-sm text-gray-600"><?php echo $subject['subject_code']; ?></p>
                </div>
                <div class="text-right">
                    <span class="text-sm text-gray-500">Total: </span>
                    <span class="text-lg font-bold text-blue-600 total-display"><?php echo number_format($total, 2); ?></span>
                    <span class="grade-badge grade-<?php echo strtolower($grade); ?> ml-2"><?php echo $grade; ?></span>
                </div>
            </div>
            
            <!-- CA Scores Grid (10+10+5+5 = 30) -->
            <div class="score-inputs-grid">
                <div class="score-input-group">
                    <label>CA 1 (10 marks)</label>
                    <input type="number" class="ca-score" data-type="ca1" 
                           value="<?php echo $ca1; ?>" step="0.01" min="0" max="10" placeholder="0-10">
                </div>
                <div class="score-input-group">
                    <label>CA 2 (10 marks)</label>
                    <input type="number" class="ca-score" data-type="ca2" 
                           value="<?php echo $ca2; ?>" step="0.01" min="0" max="10" placeholder="0-10">
                </div>
                <div class="score-input-group">
                    <label>CA 3 (5 marks)</label>
                    <input type="number" class="ca-score" data-type="ca3" 
                           value="<?php echo $ca3; ?>" step="0.01" min="0" max="5" placeholder="0-5">
                </div>
                <div class="score-input-group">
                    <label>CA 4 (5 marks)</label>
                    <input type="number" class="ca-score" data-type="ca4" 
                           value="<?php echo $ca4; ?>" step="0.01" min="0" max="5" placeholder="0-5">
                </div>
                <div class="score-input-group">
                    <label>Exam (70 marks)</label>
                    <input type="number" class="ca-score" data-type="exam" 
                           value="<?php echo $exam; ?>" step="0.01" min="0" max="70" placeholder="0-70">
                </div>
            </div>
            
            <!-- Teacher Comment -->
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Teacher Comment</label>
                <textarea class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 teacher-comment" 
                          rows="2" placeholder="Enter subject-specific comment..."><?php echo htmlspecialchars($existing_scores['teacher_comment'] ?? ''); ?></textarea>
            </div>
            
            <!-- CA Total -->
            <div class="flex justify-between items-center mt-4 pt-4 border-t border-gray-200">
                <div>
                    <span class="text-sm text-gray-600">CA Total: </span>
                    <span class="font-semibold text-gray-800 ca-total-display"><?php echo number_format($ca_total, 2); ?> / 30</span>
                </div>
            </div>
            
            <!-- Status indicator -->
            <div class="subject-status text-xs mt-2"></div>
        </div>
        <?php
    }
} else {
    echo '<div class="text-center py-8 text-gray-600">
            <i class="fas fa-book text-3xl mb-4"></i>
            <p>No subjects found.</p>
          </div>';
}
?>