<?php
ob_start();
include "include/header.php";
include '../config/conn.php';

// Check if user is logged in and is a student
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'student') {
    header('Location: login.php');
    exit();
}

$student_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Get student details for header
$student_query = "SELECT s.*, c.class_name, sec.section_name 
                  FROM students s 
                  JOIN classes c ON s.class = c.id 
                  JOIN sections sec ON s.section = sec.id 
                  WHERE s.id = $student_id";
$student_result = mysqli_query($conn, $student_query);
$student = mysqli_fetch_assoc($student_result);

// Handle AJAX submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_submission'])) {
    header('Content-Type: application/json');
    
    $response = ['success' => false, 'message' => 'Unknown error occurred'];
    
    try {
        if (!isset($_POST['assignment_id']) || empty($_POST['assignment_id'])) {
            throw new Exception('Assignment ID is required');
        }

        $assignment_id = intval($_POST['assignment_id']);
        $submission_text = mysqli_real_escape_string($conn, $_POST['submission_text'] ?? '');

        // Validate assignment exists and is for student's class
        $assignment_query = "SELECT a.*, s.class, s.section 
                            FROM assignments a 
                            JOIN students s ON a.class_id = s.class AND a.section_id = s.section 
                            WHERE a.id = $assignment_id AND s.id = $student_id";
        $assignment_result = mysqli_query($conn, $assignment_query);

        if (!$assignment_result || mysqli_num_rows($assignment_result) === 0) {
            throw new Exception('Assignment not found or not assigned to you');
        }

        $assignment = mysqli_fetch_assoc($assignment_result);
        $is_overdue = strtotime($assignment['due_date']) < time();

        // Check if overdue and no submission exists
        $existing_query = "SELECT * FROM assignment_submissions 
                          WHERE assignment_id = $assignment_id AND student_id = $student_id";
        $existing_result = mysqli_query($conn, $existing_query);
        $has_existing = mysqli_num_rows($existing_result) > 0;

        if ($is_overdue && !$has_existing) {
            throw new Exception('Cannot submit: assignment is overdue');
        }

        // Handle file upload
        $submission_file = '';
        if (isset($_FILES['submission_file']) && $_FILES['submission_file']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['submission_file'];
            $allowed_types = ['pdf', 'doc', 'docx', 'txt', 'jpg', 'jpeg', 'png', 'zip', 'rar'];
            $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            
            if (!in_array($file_ext, $allowed_types)) {
                throw new Exception('Invalid file type. Allowed: ' . implode(', ', $allowed_types));
            }
            
            if ($file['size'] > 10 * 1024 * 1024) {
                throw new Exception('File too large. Maximum size: 10MB');
            }
            
            // Create uploads directory if it doesn't exist
            $upload_dir = '../uploads/assignment_answers/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $filename = 'submission_' . $student_id . '_' . $assignment_id . '_' . time() . '.' . $file_ext;
            $upload_path = $upload_dir . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                $submission_file = $filename;
            } else {
                throw new Exception('Failed to upload file. Please try again.');
            }
        }

        if ($has_existing) {
            // Update existing submission
            $update_query = "UPDATE assignment_submissions SET 
                            submission_text = '$submission_text',
                            submitted_at = NOW()";
            
            if ($submission_file) {
                // Get old file to delete it
                mysqli_data_seek($existing_result, 0);
                $old_submission = mysqli_fetch_assoc($existing_result);
                if ($old_submission['submission_file']) {
                    $old_file_path = $upload_dir . $old_submission['submission_file'];
                    if (file_exists($old_file_path)) {
                        unlink($old_file_path);
                    }
                }
                $update_query .= ", submission_file = '$submission_file'";
            }
            
            $update_query .= " WHERE assignment_id = $assignment_id AND student_id = $student_id";
            
            if (mysqli_query($conn, $update_query)) {
                $response = [
                    'success' => true, 
                    'message' => 'Submission updated successfully',
                    'submission' => [
                        'submitted_at' => date('M j, Y g:i A'),
                        'submission_text' => $submission_text,
                        'submission_file' => $submission_file ?: ($old_submission['submission_file'] ?? '')
                    ]
                ];
            } else {
                throw new Exception('Error updating submission: ' . mysqli_error($conn));
            }
        } else {
            // Insert new submission
            $insert_query = "INSERT INTO assignment_submissions 
                            (assignment_id, student_id, submission_text, submission_file, submitted_at) 
                            VALUES ($assignment_id, $student_id, '$submission_text', '$submission_file', NOW())";
            
            if (mysqli_query($conn, $insert_query)) {
                $response = [
                    'success' => true, 
                    'message' => 'Assignment submitted successfully',
                    'submission' => [
                        'submitted_at' => date('M j, Y g:i A'),
                        'submission_text' => $submission_text,
                        'submission_file' => $submission_file
                    ]
                ];
            } else {
                throw new Exception('Error submitting assignment: ' . mysqli_error($conn));
            }
        }
    } catch (Exception $e) {
        $response = ['success' => false, 'message' => $e->getMessage()];
    }
    
    echo json_encode($response);
    exit();
}

// Normal page load - get student data and assignments
$class_id = $student['class'];
$section_id = $student['section'];
$class_name = $student['class_name'];
$section_name = $student['section_name'];

// Get statistics
$stats_query = "SELECT 
                COUNT(*) as total_assignments,
                SUM(CASE WHEN a.due_date < NOW() THEN 1 ELSE 0 END) as overdue_count,
                SUM(CASE WHEN asub.id IS NOT NULL THEN 1 ELSE 0 END) as submitted_count
                FROM assignments a
                LEFT JOIN assignment_submissions asub ON a.id = asub.assignment_id AND asub.student_id = $student_id
                WHERE a.class_id = $class_id AND a.section_id = $section_id";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);

// Pagination setup
$limit = 10;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Get total number of assignments for pagination
$count_query = "SELECT COUNT(*) as total FROM assignments 
                WHERE class_id = $class_id AND section_id = $section_id";
$count_result = mysqli_query($conn, $count_query);
$total_assignments = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_assignments / $limit);

// Fetch assignments for this student's class and section with pagination
$assignments_query = "SELECT a.*, c.class_name, s.section_name, sub.subject_name, u.full_name as teacher_name
                     FROM assignments a
                     JOIN classes c ON a.class_id = c.id
                     JOIN sections s ON a.section_id = s.id
                     JOIN subjects sub ON a.subject_id = sub.id
                     JOIN users u ON a.teacher_id = u.id
                     WHERE a.class_id = $class_id AND a.section_id = $section_id
                     ORDER BY a.due_date DESC
                     LIMIT $limit OFFSET $offset";
$assignments_result = mysqli_query($conn, $assignments_query);

// Get submission status for each assignment
$submission_status = [];
if ($assignments_result && mysqli_num_rows($assignments_result) > 0) {
    mysqli_data_seek($assignments_result, 0);
    while ($assignment = mysqli_fetch_assoc($assignments_result)) {
        $assignment_id = $assignment['id'];
        $submission_query = "SELECT * FROM assignment_submissions 
                             WHERE assignment_id = $assignment_id AND student_id = $student_id";
        $submission_result = mysqli_query($conn, $submission_query);
        
        if ($submission_result && mysqli_num_rows($submission_result) > 0) {
            $submission_status[$assignment_id] = mysqli_fetch_assoc($submission_result);
        }
    }
}
?>

<style>
    .assignments-card {
        background: white;
      
        
        padding: 1.5rem;
        transition: all 0.3s ease;
    }
    
 
    .stat-card {
        background: white;
        
       
        padding: 1.5rem;
        border-left: 4px solid;
    }
    
    .stat-card.total { border-left-color: #3b82f6; }
    .stat-card.submitted { border-left-color: #10b981; }
    .stat-card.overdue { border-left-color: #ef4444; }
    .stat-card.pending { border-left-color: #f59e0b; }
    
    .assignment-item {
        background: white;
        border-radius: 12px;
        border: 1px solid #e5e7eb;
        padding: 1.5rem;
        transition: all 0.3s ease;
    }
    
    .assignment-item:hover {
        border-color: #3b82f6;
        transform: translateY(-2px);
    }
    
    .status-badge {
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 500;
    }
    
    .badge-submitted { background: #dcfce7; color: #166534; }
    .badge-pending { background: #fef3c7; color: #92400e; }
    .badge-overdue { background: #fee2e2; color: #991b1b; }
    
    .due-date {
        font-size: 0.875rem;
        font-weight: 500;
    }
    
    .due-date.overdue { color: #ef4444; }
    .due-date.upcoming { color: #10b981; }
    .due-date.today { color: #f59e0b; }
    
    .submission-card {
        background: #f0f9ff;
        border: 1px solid #bae6fd;
        border-radius: 8px;
        padding: 1rem;
    }
    
    .file-download {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #eff6ff;
        color: #1d4ed8;
        padding: 8px 12px;
        border-radius: 6px;
        text-decoration: none;
        transition: all 0.3s ease;
    }
    
    .file-download:hover {
        background: #dbeafe;
        transform: translateY(-1px);
    }
    
    .form-input {
        width: 100%;
        padding: 0.75rem;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        background: white;
        transition: all 0.3s ease;
    }
    
    .form-input:focus {
        outline: none;
        border-color: #3b82f6;
      
    }
    
    .btn-primary {
        background: #3b82f6;
        color: white;
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 500;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
    }
    
    .btn-primary:hover {
        background: #2563eb;
        transform: translateY(-2px);
    }
    
    .btn-secondary {
        background: #6b7280;
        color: white;
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 500;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
    }
    
    .btn-secondary:hover {
        background: #4b5563;
        transform: translateY(-2px);
    }
    
    .alert-success {
        background: #dcfce7;
        border: 1px solid #86efac;
        color: #166534;
        padding: 1rem;
        border-radius: 8px;
        margin-bottom: 1.5rem;
    }
    
    .alert-error {
        background: #fee2e2;
        border: 1px solid #fca5a5;
        color: #991b1b;
        padding: 1rem;
        border-radius: 8px;
        margin-bottom: 1.5rem;
    }
</style>

<main class="main">
<body class="bg-gray-50">
    <div class="container mx-auto px-4 py-6">
        <!-- Header Section -->
        <div class="mb-8">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div>
                    <h1 class="text-2xl md:text-3xl font-bold text-gray-800">My Assignments</h1>
                    <p class="text-gray-600 mt-1"><?php echo $class_name . ' - ' . $section_name; ?></p>
                </div>
                <div class="flex items-center gap-4">
                    <div class="text-right hidden md:block">
                        <p class="text-sm text-gray-600">Student: <?php echo $student['full_name']; ?></p>
                        <p class="text-sm text-gray-600 font-medium"><?php echo date('l, F j, Y'); ?></p>
                    </div>
                    <div class="relative">
                        <?php if (!empty($student['photo'])): ?>
                            <img src="../uploads/<?php echo $student['photo']; ?>" 
                                 alt="Profile" 
                                 class="w-12 h-12 rounded-full border-2 border-white shadow-md object-cover">
                        <?php else: ?>
                            <div class="w-12 h-12 rounded-full border-2 border-white shadow-md bg-gradient-to-r from-blue-500 to-purple-600 flex items-center justify-center text-white font-bold text-lg">
                                <?php echo substr($student['full_name'], 0, 1); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Status Messages -->
        <div id="status-message"></div>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="stat-card total">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-2xl font-bold text-gray-800"><?php echo $stats['total_assignments']; ?></h3>
                        <p class="text-gray-600 text-sm mt-1">Total Assignments</p>
                    </div>
                    <div class="w-10 h-10 rounded-lg bg-blue-100 flex items-center justify-center">
                        <i class="fas fa-tasks text-blue-600"></i>
                    </div>
                </div>
            </div>
            
            <div class="stat-card submitted">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-2xl font-bold text-gray-800"><?php echo $stats['submitted_count']; ?></h3>
                        <p class="text-gray-600 text-sm mt-1">Submitted</p>
                    </div>
                    <div class="w-10 h-10 rounded-lg bg-green-100 flex items-center justify-center">
                        <i class="fas fa-check-circle text-green-600"></i>
                    </div>
                </div>
            </div>
            
            <div class="stat-card overdue">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-2xl font-bold text-gray-800"><?php echo $stats['overdue_count']; ?></h3>
                        <p class="text-gray-600 text-sm mt-1">Overdue</p>
                    </div>
                    <div class="w-10 h-10 rounded-lg bg-red-100 flex items-center justify-center">
                        <i class="fas fa-exclamation-circle text-red-600"></i>
                    </div>
                </div>
            </div>
            
            <div class="stat-card pending">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-2xl font-bold text-gray-800"><?php echo max(0, $stats['total_assignments'] - $stats['submitted_count'] - $stats['overdue_count']); ?></h3>
                        <p class="text-gray-600 text-sm mt-1">Pending</p>
                    </div>
                    <div class="w-10 h-10 rounded-lg bg-yellow-100 flex items-center justify-center">
                        <i class="fas fa-clock text-yellow-600"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Assignments Section -->
        <div class="assignments-card">
            <div class="flex flex-col md:flex-row md:items-center justify-between mb-6">
                <h2 class="text-lg font-semibold text-gray-800">All Assignments</h2>
                <div class="text-sm text-gray-600 mt-2 md:mt-0">
                    Page <?php echo $page; ?> of <?php echo $total_pages; ?> • 
                    <?php echo $total_assignments; ?> assignment(s) total
                </div>
            </div>
            
            <?php if (isset($assignments_result) && $assignments_result && mysqli_num_rows($assignments_result) > 0): ?>
                <div class="space-y-4">
                    <?php 
                    mysqli_data_seek($assignments_result, 0);
                    while ($assignment = mysqli_fetch_assoc($assignments_result)): 
                        $is_overdue = strtotime($assignment['due_date']) < time();
                        $has_submission = isset($submission_status[$assignment['id']]);
                        $submission = $has_submission ? $submission_status[$assignment['id']] : null;
                        
                        // Determine due date color
                        $due_date_class = 'text-gray-800';
                        if ($is_overdue) {
                            $due_date_class = 'overdue';
                        } elseif (date('Y-m-d', strtotime($assignment['due_date'])) == date('Y-m-d')) {
                            $due_date_class = 'today';
                        } elseif (strtotime($assignment['due_date']) > time()) {
                            $due_date_class = 'upcoming';
                        }
                    ?>
                        <div id="assignment-<?php echo $assignment['id']; ?>" class="assignment-item" data-id="<?php echo $assignment['id']; ?>">
                            <div class="flex flex-col md:flex-row md:items-start justify-between mb-4">
                                <div>
                                    <h3 class="text-lg font-semibold text-gray-800 mb-2"><?php echo $assignment['title']; ?></h3>
                                    <div class="flex flex-wrap gap-3 mb-2">
                                        <div class="flex items-center gap-1 text-sm text-gray-600">
                                            <i class="fas fa-book text-blue-500"></i>
                                            <span><?php echo $assignment['subject_name']; ?></span>
                                        </div>
                                        <div class="flex items-center gap-1 text-sm text-gray-600">
                                            <i class="fas fa-user text-green-500"></i>
                                            <span><?php echo $assignment['teacher_name']; ?></span>
                                        </div>
                                        <?php if ($assignment['max_marks'] > 0): ?>
                                            <div class="flex items-center gap-1 text-sm text-gray-600">
                                                <i class="fas fa-star text-yellow-500"></i>
                                                <span><?php echo $assignment['max_marks']; ?> marks</span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="flex flex-col items-end gap-2 mt-2 md:mt-0">
                                    <span class="status-badge badge-<?php echo $has_submission ? 'submitted' : ($is_overdue ? 'overdue' : 'pending'); ?>">
                                        <?php echo $has_submission ? 'Submitted' : ($is_overdue ? 'Overdue' : 'Pending'); ?>
                                    </span>
                                    <div class="text-right">
                                        <p class="text-xs text-gray-500">Due Date</p>
                                        <p class="due-date <?php echo $due_date_class; ?>">
                                            <?php echo date('M j, Y g:i A', strtotime($assignment['due_date'])); ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                            
                            <?php if (!empty($assignment['description'])): ?>
                                <div class="mb-4">
                                    <p class="text-sm text-gray-600 mb-1">Description</p>
                                    <p class="text-gray-800"><?php echo nl2br($assignment['description']); ?></p>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($assignment['file_path'])): ?>
                                <div class="mb-4">
                                    <p class="text-sm text-gray-600 mb-2">Assignment File</p>
                                    <a href="../uploads/assignments/<?php echo $assignment['file_path']; ?>" 
                                       class="file-download" download>
                                        <i class="fas fa-download"></i>
                                        <span>Download Assignment File</span>
                                    </a>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($has_submission): ?>
                                <div class="submission-card mb-4">
                                    <div class="flex items-center gap-2 mb-2">
                                        <i class="fas fa-check-circle text-green-500"></i>
                                        <p class="text-green-800 font-medium">Submitted on <?php echo date('M j, Y g:i A', strtotime($submission['submitted_at'])); ?></p>
                                    </div>
                                    
                                    <?php if (!empty($submission['submission_text'])): ?>
                                        <div class="mb-3">
                                            <p class="text-sm text-gray-600 mb-1">Your Answer:</p>
                                            <p class="text-gray-800 bg-white p-3 rounded border border-gray-100"><?php echo nl2br($submission['submission_text']); ?></p>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($submission['submission_file'])): ?>
                                        <div>
                                            <p class="text-sm text-gray-600 mb-1">Your File:</p>
                                            <a href="../uploads/assignment_answers/<?php echo $submission['submission_file']; ?>" 
                                               class="file-download" download>
                                                <i class="fas fa-download"></i>
                                                <span>Download your submission</span>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Submission Form -->
                            <?php if (!$is_overdue || ($is_overdue && !$has_submission)): ?>
                                <div class="flex gap-3">
                                    <button type="button" onclick="toggleSubmissionForm(<?php echo $assignment['id']; ?>)" 
                                            class="btn-primary inline-flex items-center gap-2">
                                        <i class="fas fa-paper-plane"></i>
                                        <span><?php echo $has_submission ? 'Update Submission' : 'Submit Assignment'; ?></span>
                                    </button>
                                </div>
                                
                                <div id="submission-form-<?php echo $assignment['id']; ?>" class="mt-4 hidden">
                                    <form method="POST" enctype="multipart/form-data" class="bg-gray-50 p-4 border border-gray-200 rounded submission-form">
                                        <input type="hidden" name="assignment_id" value="<?php echo $assignment['id']; ?>">
                                        <input type="hidden" name="ajax_submission" value="1">
                                        
                                        <div class="mb-4">
                                            <label class="block text-sm font-medium text-gray-700 mb-2">Your Answer</label>
                                            <textarea name="submission_text" rows="4" class="form-input"><?php echo $submission['submission_text'] ?? ''; ?></textarea>
                                        </div>
                                        
                                        <div class="mb-4">
                                            <label class="block text-sm font-medium text-gray-700 mb-2">Upload File (optional)</label>
                                            <input type="file" name="submission_file" class="form-input">
                                            <p class="text-xs text-gray-500 mt-2">
                                                Allowed formats: PDF, DOC, DOCX, TXT, JPG, PNG, ZIP, RAR (Max 10MB)
                                            </p>
                                            
                                            <?php if (!empty($submission['submission_file'])): ?>
                                                <div class="mt-3">
                                                    <p class="text-sm text-gray-600 mb-1">Current file:</p>
                                                    <a href="../uploads/assignment_answers/<?php echo $submission['submission_file']; ?>" 
                                                       class="file-download" download>
                                                        <i class="fas fa-download"></i>
                                                        <span>Download current file</span>
                                                    </a>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="flex justify-end gap-3">
                                            <button type="button" onclick="toggleSubmissionForm(<?php echo $assignment['id']; ?>)" 
                                                    class="btn-secondary">
                                                Cancel
                                            </button>
                                            <button type="submit" class="btn-primary submit-btn inline-flex items-center gap-2">
                                                <i class="fas fa-paper-plane"></i>
                                                <span><?php echo $has_submission ? 'Update Submission' : 'Submit Assignment'; ?></span>
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            <?php elseif ($is_overdue && $has_submission): ?>
                                <div class="flex items-center gap-2 text-red-600 bg-red-50 p-3 rounded-lg">
                                    <i class="fas fa-exclamation-triangle"></i>
                                    <span class="text-sm">The due date has passed. You can no longer update your submission.</span>
                                </div>
                            <?php else: ?>
                                <div class="flex items-center gap-2 text-red-600 bg-red-50 p-3 rounded-lg">
                                    <i class="fas fa-exclamation-triangle"></i>
                                    <span class="text-sm">The due date has passed. You can no longer submit this assignment.</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; ?>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <div class="mt-8 flex justify-center">
                    <nav class="inline-flex rounded-md shadow">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page - 1; ?>" class="px-3 py-2 rounded-l-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50 inline-flex items-center gap-1">
                                <i class="fas fa-chevron-left text-xs"></i>
                                <span>Previous</span>
                            </a>
                        <?php endif; ?>
                        
                        <?php 
                        // Show page numbers
                        $start_page = max(1, $page - 2);
                        $end_page = min($total_pages, $start_page + 4);
                        
                        if ($end_page - $start_page < 4) {
                            $start_page = max(1, $end_page - 4);
                        }
                        
                        for ($i = $start_page; $i <= $end_page; $i++): 
                        ?>
                            <a href="?page=<?php echo $i; ?>" class="<?php echo $i == $page ? 'bg-blue-50 border-blue-500 text-blue-600' : 'bg-white border-gray-300 text-gray-500 hover:bg-gray-50'; ?> px-3 py-2 border-t border-b text-sm font-medium">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <a href="?page=<?php echo $page + 1; ?>" class="px-3 py-2 rounded-r-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50 inline-flex items-center gap-1">
                                <span>Next</span>
                                <i class="fas fa-chevron-right text-xs"></i>
                            </a>
                        <?php endif; ?>
                    </nav>
                </div>
                <?php endif; ?>
                
            <?php else: ?>
                <div class="text-center py-12">
                    <div class="text-gray-300 mb-4">
                        <i class="fas fa-tasks text-6xl"></i>
                    </div>
                    <h3 class="text-lg font-medium text-gray-800 mb-2">No Assignments</h3>
                    <p class="text-gray-600">No assignments have been given to your class yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
    function toggleSubmissionForm(assignmentId) {
        const form = document.getElementById('submission-form-' + assignmentId);
        form.classList.toggle('hidden');
    }

    // AJAX form submission
    $(document).ready(function() {
        $('.submission-form').on('submit', function(e) {
            e.preventDefault();
            
            const form = $(this);
            const formData = new FormData(this);
            const submitBtn = form.find('.submit-btn');
            const assignmentId = form.find('input[name="assignment_id"]').val();
            const assignmentItem = $('.assignment-item[data-id="' + assignmentId + '"]');
            
            // Show loading state
            submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-2"></i> Processing...');
            
            $.ajax({
                url: '', // Submit to same page
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                timeout: 30000,
                success: function(response) {
                    if (response.success) {
                        showStatusMessage(response.message, 'success');
                        $('#submission-form-' + assignmentId).addClass('hidden');
                        updateAssignmentStatus(assignmentItem, response);
                        
                        // Reload the page after 2 seconds to show updated data
                        setTimeout(() => {
                            window.location.reload();
                        }, 2000);
                    } else {
                        showStatusMessage(response.message, 'error');
                    }
                },
                error: function(xhr, status, error) {
                    let errorMessage = 'Network error. Please check your connection and try again.';
                    
                    if (xhr.status === 0) {
                        errorMessage = 'Network connection failed. Please check your internet connection.';
                    } else if (xhr.status === 404) {
                        errorMessage = 'Request failed: Page not found.';
                    } else if (xhr.status === 500) {
                        errorMessage = 'Server error. Please try again later.';
                    } else if (status === 'timeout') {
                        errorMessage = 'Request timeout. Please try again.';
                    }
                    
                    showStatusMessage(errorMessage, 'error');
                },
                complete: function() {
                    // Reset button state
                    const hasSubmission = assignmentItem.find('.submission-card').length > 0;
                    submitBtn.prop('disabled', false).html(
                        '<i class="fas fa-paper-plane mr-2"></i> ' + 
                        (hasSubmission ? 'Update Submission' : 'Submit Assignment')
                    );
                }
            });
        });
    });

    function showStatusMessage(message, type) {
        const bgClass = type === 'success' ? 'alert-success' : 'alert-error';
        const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
        
        $('#status-message').html(
            '<div class="' + bgClass + ' flex items-center gap-3">' +
            '<i class="fas ' + icon + ' text-xl"></i>' +
            '<div>' + message + '</div>' +
            '</div>'
        ).show();
        
        // Auto-hide success messages after 5 seconds
        if (type === 'success') {
            setTimeout(function() {
                $('#status-message').fadeOut();
            }, 5000);
        }
    }

    function updateAssignmentStatus(assignmentItem, result) {
        const statusSpan = assignmentItem.find('.status-badge');
        statusSpan.removeClass('badge-pending badge-overdue')
                  .addClass('badge-submitted')
                  .text('Submitted');
        
        if (result.submission) {
            let submissionHtml = 
                '<div class="submission-card mb-4">' +
                '<div class="flex items-center gap-2 mb-2">' +
                '<i class="fas fa-check-circle text-green-500"></i>' +
                '<p class="text-green-800 font-medium">Submitted on ' + result.submission.submitted_at + '</p>' +
                '</div>';
            
            if (result.submission.submission_text) {
                submissionHtml += 
                    '<div class="mb-3">' +
                    '<p class="text-sm text-gray-600 mb-1">Your Answer:</p>' +
                    '<p class="text-gray-800 bg-white p-3 rounded border border-gray-100">' + result.submission.submission_text + '</p>' +
                    '</div>';
            }
            
            if (result.submission.submission_file) {
                submissionHtml += 
                    '<div>' +
                    '<p class="text-sm text-gray-600 mb-1">Your File:</p>' +
                    '<a href="../uploads/assignment_answers/' + result.submission.submission_file + '" ' +
                    'class="file-download" download>' +
                    '<i class="fas fa-download"></i>' +
                    '<span>Download your submission</span>' +
                    '</a>' +
                    '</div>';
            }
            
            submissionHtml += '</div>';
            
            assignmentItem.find('.submission-card').remove();
            assignmentItem.find('.btn-primary').first().before(submissionHtml);
        }
    }
    </script>
</body>
</html>
</main>

<?php
include "include/footer.php";
ob_end_flush();
?>