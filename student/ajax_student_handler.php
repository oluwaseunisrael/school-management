<?php
session_start();
include '../config/conn.php';

// Check if AJAX request
if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest') {
    die('Invalid request');
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Session expired. Please login again.']);
    exit();
}

$action = $_POST['action'] ?? '';

if ($action === 'load_student_results') {
    $student_id = intval($_POST['student_id']);
    $academic_year = mysqli_real_escape_string($conn, $_POST['academic_year']);
    $term_id = intval($_POST['term_id']);
    $class_id = intval($_POST['class_id']);
    $section_id = intval($_POST['section_id']);
    
    // Verify student owns this data
    if ($student_id !== $_SESSION['user_id']) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
        exit();
    }
    
    // Check if results are released
    $check_query = "SELECT COUNT(*) as result_count FROM exam_results 
                    WHERE student_id = $student_id AND term_id = $term_id AND is_released = 1";
    $check_result = mysqli_query($conn, $check_query);
    $check_data = mysqli_fetch_assoc($check_result);
    
    if (!$check_data || $check_data['result_count'] == 0) {
        // No results available
        $term_query = "SELECT * FROM terms WHERE id = $term_id";
        $term_result = mysqli_query($conn, $term_query);
        $term_details = mysqli_fetch_assoc($term_result);
        
        $html = '
        <div class="dashboard-card">
            <div class="text-center py-8">
                <div class="w-20 h-20 bg-yellow-100 dark:bg-yellow-900/30 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-exclamation-triangle text-yellow-600 dark:text-yellow-400 text-3xl"></i>
                </div>
                <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">Results Not Available</h3>
                <p class="text-gray-600 dark:text-gray-400 mb-4">Results for <strong>' . htmlspecialchars($term_details['term_name']) . '</strong> are not available or have not been released yet.</p>
                <div class="bg-blue-50 dark:bg-blue-900/30 border border-blue-200 dark:border-blue-800 text-blue-700 dark:text-blue-400 px-4 py-3 rounded-lg inline-block">
                    <div class="flex items-center gap-2">
                        <i class="fas fa-info-circle"></i>
                        <span>Please check back later or contact your teacher</span>
                    </div>
                </div>
            </div>
        </div>';
        
        echo json_encode(['success' => true, 'html' => $html]);
        exit();
    }
    
    // Get term details
    $term_query = "SELECT * FROM terms WHERE id = $term_id";
    $term_result = mysqli_query($conn, $term_query);
    $term_details = mysqli_fetch_assoc($term_result);
    
    // Build HTML response
    $html = '
    <!-- Results Actions -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
        <!-- View Report Card -->
        <div class="dashboard-card">
            <div class="flex items-center gap-4 mb-4">
                <div class="w-16 h-16 bg-blue-100 dark:bg-blue-900/30 rounded-full flex items-center justify-center">
                    <i class="fas fa-eye text-blue-600 dark:text-blue-400 text-2xl"></i>
                </div>
                <div>
                    <h3 class="text-xl font-semibold text-gray-900 dark:text-white">View Report Card</h3>
                    <p class="text-gray-600 dark:text-gray-400">Open in new window</p>
                </div>
            </div>
            <p class="text-gray-600 dark:text-gray-400 mb-4">View your complete report card with all subjects and grades.</p>
            <button onclick="openReportInNewWindow()" class="btn-primary w-full flex items-center justify-center gap-2">
                <i class="fas fa-external-link-alt"></i>
                Open Report Card
            </button>
        </div>
        
        <!-- Download PDF -->
        <div class="dashboard-card">
            <div class="flex items-center gap-4 mb-4">
                <div class="w-16 h-16 bg-green-100 dark:bg-green-900/30 rounded-full flex items-center justify-center">
                    <i class="fas fa-file-pdf text-green-600 dark:text-green-400 text-2xl"></i>
                </div>
                <div>
                    <h3 class="text-xl font-semibold text-gray-900 dark:text-white">Download PDF</h3>
                    <p class="text-gray-600 dark:text-gray-400">Save for offline viewing</p>
                </div>
            </div>
            <p class="text-gray-600 dark:text-gray-400 mb-4">Download your report card as a printable PDF document.</p>
            <a href="result.php?action=download&term_id=' . $term_id . '" class="btn-success w-full flex items-center justify-center gap-2">
                <i class="fas fa-download"></i>
                Download PDF Report
            </a>
        </div>
    </div>
    
    <!-- Term Information -->
    <div class="dashboard-card mb-6">
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
            <i class="fas fa-info-circle text-blue-600 dark:text-blue-400"></i>
            Report Information
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-100 dark:border-blue-800/30 rounded-lg p-4">
                <div class="text-blue-600 dark:text-blue-400 font-bold text-2xl mb-1">' . htmlspecialchars($term_details['term_name']) . '</div>
                <div class="text-blue-800 dark:text-blue-300 font-medium">Term</div>
            </div>
            <div class="bg-green-50 dark:bg-green-900/20 border border-green-100 dark:border-green-800/30 rounded-lg p-4">
                <div class="text-green-600 dark:text-green-400 font-bold text-2xl mb-1">' . htmlspecialchars($term_details['academic_year']) . '</div>
                <div class="text-green-800 dark:text-green-300 font-medium">Academic Year</div>
            </div>
            <div class="bg-purple-50 dark:bg-purple-900/20 border border-purple-100 dark:border-purple-800/30 rounded-lg p-4">
                <div class="text-purple-600 dark:text-purple-400 font-bold text-2xl mb-1">' . date('M j, Y', strtotime($term_details['start_date'])) . '</div>
                <div class="text-purple-800 dark:text-purple-300 font-medium">Start Date</div>
            </div>
            <div class="bg-orange-50 dark:bg-orange-900/20 border border-orange-100 dark:border-orange-800/30 rounded-lg p-4">
                <div class="text-orange-600 dark:text-orange-400 font-bold text-2xl mb-1">' . date('M j, Y', strtotime($term_details['end_date'])) . '</div>
                <div class="text-orange-800 dark:text-orange-300 font-medium">End Date</div>
            </div>
        </div>
    </div>';
    
    echo json_encode(['success' => true, 'html' => $html]);
    
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
?>