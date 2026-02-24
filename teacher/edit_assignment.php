<?php
ob_start();
include 'include/header.php';
include '../config/conn.php';

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'teacher') {
    header("Location: ../login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$assignment_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Initialize variables
$assignment = null;
$success = '';
$error = '';

// Fetch assignment details
if ($assignment_id > 0) {
    $assignment_query = "SELECT a.*, c.class_name, s.section_name, sub.subject_name, 
                                CONCAT(c.class_name, ' - ', s.section_name) as class_section_name
                         FROM assignments a
                         JOIN classes c ON a.class_id = c.id
                         JOIN sections s ON a.section_id = s.id
                         JOIN subjects sub ON a.subject_id = sub.id
                         WHERE a.id = $assignment_id AND a.teacher_id = $teacher_id";
    
    $assignment_result = mysqli_query($conn, $assignment_query);
    
    if ($assignment_result && mysqli_num_rows($assignment_result) > 0) {
        $assignment = mysqli_fetch_assoc($assignment_result);
    } else {
        $error = "Assignment not found or you don't have permission to edit it.";
    }
} else {
    $error = "Invalid assignment ID.";
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_assignment'])) {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $due_date = mysqli_real_escape_string($conn, $_POST['due_date']);
    $max_marks = !empty($_POST['max_marks']) ? floatval($_POST['max_marks']) : null;
    
    // Validate inputs
    if (empty($title) || empty($due_date)) {
        $error = "Please fill in all required fields.";
    } else {
        // Check if new file is uploaded
        if (isset($_FILES['assignment_file']) && $_FILES['assignment_file']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['assignment_file'];
            
            // Validate file type
            $allowed_types = [
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'text/plain',
                'image/jpeg',
                'image/jpg',
                'image/png'
            ];
            
            if (!in_array($file['type'], $allowed_types)) {
                $error = "Invalid file type. Allowed: PDF, DOC, DOCX, TXT, JPG, PNG";
            } else if ($file['size'] > 5 * 1024 * 1024) { // 5MB
                $error = "File size must be less than 5MB";
            } else {
                // Generate unique filename
                $file_ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = 'assignment_' . time() . '_' . uniqid() . '.' . $file_ext;
                $upload_dir = '../uploads/assignments/';
                
                // Create directory if it doesn't exist
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                // Delete old file if exists
                if (!empty($assignment['file_path'])) {
                    $old_file = '../uploads/assignments/' . $assignment['file_path'];
                    if (file_exists($old_file)) {
                        unlink($old_file);
                    }
                }
                
                // Move uploaded file
                if (move_uploaded_file($file['tmp_name'], $upload_dir . $filename)) {
                    $file_path = $filename;
                } else {
                    $error = "Failed to upload file.";
                }
            }
        } else {
            // Keep existing file
            $file_path = $assignment['file_path'] ?? null;
        }
        
        if (empty($error)) {
            // Update assignment
            $update_query = "UPDATE assignments SET 
                            title = '$title',
                            description = " . ($description ? "'$description'" : "NULL") . ",
                            due_date = '$due_date',
                            max_marks = " . ($max_marks ? "'$max_marks'" : "NULL") . ",
                            file_path = " . ($file_path ? "'$file_path'" : "NULL") . ",
                            updated_at = NOW()
                            WHERE id = $assignment_id AND teacher_id = $teacher_id";
            
            if (mysqli_query($conn, $update_query)) {
                $success = "Assignment updated successfully!";
                
                // Refresh assignment data
                $assignment_result = mysqli_query($conn, $assignment_query);
                if ($assignment_result && mysqli_num_rows($assignment_result) > 0) {
                    $assignment = mysqli_fetch_assoc($assignment_result);
                }
            } else {
                $error = "Failed to update assignment. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Assignment - Teacher Portal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
	<main class="main">
<div class="container mx-auto px-4 py-8">
    <!-- Header -->
    <div class="flex justify-between items-center mb-8">
        <div>
            <h1 class="text-2xl md:text-3xl font-bold text-gray-900 mb-2">Edit Assignment</h1>
            <p class="text-gray-600">Update assignment details and content</p>
        </div>
        <div class="flex gap-2">
            <a href="view_assignment.php?id=<?php echo $assignment_id; ?>" class="btn-secondary">
                <i class="fas fa-eye mr-2"></i> View Assignment
            </a>
            <a href="assignment.php" class="btn-secondary">
                <i class="fas fa-arrow-left mr-2"></i> Back to Assignments
            </a>
        </div>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert-error mb-6">
            <i class="fas fa-exclamation-circle mr-2"></i>
            <?php echo $error; ?>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($success)): ?>
        <div class="alert-success mb-6">
            <i class="fas fa-check-circle mr-2"></i>
            <?php echo $success; ?>
        </div>
    <?php endif; ?>

    <?php if ($assignment): ?>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Left Column: Edit Form -->
        <div class="lg:col-span-2">
            <div class="dashboard-card">
                <div class="border-b border-gray-200 pb-4 mb-6">
                    <h2 class="text-xl font-bold text-gray-900">Edit Assignment Details</h2>
                    <p class="text-gray-600 text-sm">Update the assignment information below</p>
                </div>

                <form method="POST" action="" enctype="multipart/form-data" class="space-y-6">
                    <!-- Title -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Assignment Title <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="title" id="title" class="form-input" 
                               value="<?php echo htmlspecialchars($assignment['title']); ?>" 
                               placeholder="Enter assignment title" required>
                    </div>

                    <!-- Class & Subject (Read-only) -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Class & Section
                            </label>
                            <div class="form-input bg-gray-50">
                                <?php echo htmlspecialchars($assignment['class_section_name']); ?>
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Subject
                            </label>
                            <div class="form-input bg-gray-50">
                                <?php echo htmlspecialchars($assignment['subject_name']); ?>
                            </div>
                        </div>
                    </div>

                    <!-- Due Date & Max Marks -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Due Date <span class="text-red-500">*</span>
                            </label>
                            <input type="datetime-local" name="due_date" id="due_date" class="form-input" 
                                   value="<?php echo date('Y-m-d\TH:i', strtotime($assignment['due_date'])); ?>" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Maximum Marks (Optional)
                            </label>
                            <input type="number" name="max_marks" id="max_marks" min="0" step="0.5" class="form-input" 
                                   value="<?php echo $assignment['max_marks']; ?>" placeholder="e.g., 100">
                        </div>
                    </div>

                    <!-- Description -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Description (Optional)
                        </label>
                        <textarea name="description" id="description" rows="6" class="form-input" 
                                  placeholder="Provide detailed instructions for the assignment..."><?php echo htmlspecialchars($assignment['description'] ?? ''); ?></textarea>
                    </div>

                    <!-- File Upload -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Assignment File (Optional)
                        </label>
                        
                        <?php if (!empty($assignment['file_path'])): ?>
                        <div class="mb-4">
                            <div class="flex items-center justify-between p-3 bg-blue-50 rounded-lg border border-blue-200">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 bg-blue-100 rounded flex items-center justify-center">
                                        <i class="fas fa-file text-blue-600"></i>
                                    </div>
                                    <div>
                                        <p class="font-medium text-gray-900">Current File</p>
                                        <p class="text-sm text-gray-600">Upload new file to replace this</p>
                                    </div>
                                </div>
                                <a href="../uploads/assignments/<?php echo htmlspecialchars($assignment['file_path']); ?>" 
                                   class="btn-secondary" target="_blank">
                                    <i class="fas fa-eye mr-2"></i> View
                                </a>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <div class="border-2 border-dashed border-gray-300 rounded-lg p-6 text-center">
                            <div class="space-y-3">
                                <div class="mx-auto w-12 h-12 text-gray-400">
                                    <i class="fas fa-cloud-upload-alt text-3xl"></i>
                                </div>
                                <div>
                                    <label class="cursor-pointer">
                                        <span class="text-blue-600 hover:text-blue-500 font-medium">Click to upload</span>
                                        <input type="file" name="assignment_file" id="assignment_file" class="sr-only">
                                    </label>
                                    <p class="text-gray-500 text-sm">or drag and drop</p>
                                </div>
                                <p class="text-xs text-gray-500">
                                    PDF, DOC, DOCX, TXT, JPG, PNG up to 5MB
                                </p>
                            </div>
                        </div>
                        <div id="filePreview" class="mt-2 hidden">
                            <div class="flex items-center justify-between p-2 bg-gray-100 rounded">
                                <div class="flex items-center">
                                    <i class="fas fa-file text-gray-400 mr-2"></i>
                                    <span id="fileName" class="text-sm text-gray-700"></span>
                                </div>
                                <button type="button" onclick="removeFile()" class="text-red-500 hover:text-red-700">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="pt-4 border-t border-gray-200">
                        <div class="flex justify-between items-center">
                            <div class="text-sm text-gray-600">
                                <i class="fas fa-info-circle mr-1"></i>
                                Last updated: <?php echo date('M j, Y g:i A', strtotime($assignment['updated_at'] ?? $assignment['created_at'])); ?>
                            </div>
                            <div class="flex gap-3">
                                <button type="button" onclick="if(confirm('Are you sure? Any unsaved changes will be lost.')) window.location.href='view_assignment.php?id=<?php echo $assignment_id; ?>';" 
                                        class="btn-secondary">
                                    <i class="fas fa-times mr-2"></i> Cancel
                                </button>
                                <button type="submit" name="update_assignment" class="btn-primary">
                                    <i class="fas fa-save mr-2"></i> Update Assignment
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Right Column: Preview & Info -->
        <div class="space-y-8">
            <!-- Assignment Preview -->
            <div class="dashboard-card">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Live Preview</h3>
                <div id="assignmentPreview" class="space-y-4 text-sm text-gray-600">
                    <!-- Preview will be updated by JavaScript -->
                </div>
            </div>

            <!-- Submission Status -->
            <div class="dashboard-card">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Submission Status</h3>
                <?php
                // Get submission stats
                $submissions_query = "SELECT COUNT(*) as submitted_count,
                                        SUM(CASE WHEN grade IS NOT NULL THEN 1 ELSE 0 END) as graded_count
                                     FROM assignment_submissions 
                                     WHERE assignment_id = $assignment_id";
                $submissions_result = mysqli_query($conn, $submissions_query);
                $stats = $submissions_result ? mysqli_fetch_assoc($submissions_result) : ['submitted_count' => 0, 'graded_count' => 0];
                
                // Get total students
                $students_query = "SELECT COUNT(*) as total_students FROM students 
                                   WHERE class = {$assignment['class_id']} 
                                   AND section = {$assignment['section_id']} 
                                   AND status = 'active'";
                $students_result = mysqli_query($conn, $students_query);
                $total_students = $students_result ? mysqli_fetch_assoc($students_result)['total_students'] : 0;
                ?>
                <div class="space-y-4">
                    <div>
                        <div class="flex justify-between items-center mb-1">
                            <p class="text-sm text-gray-600">Total Students</p>
                            <p class="font-medium text-gray-900"><?php echo $total_students; ?></p>
                        </div>
                    </div>
                    
                    <div>
                        <div class="flex justify-between items-center mb-1">
                            <p class="text-sm text-gray-600">Submitted</p>
                            <p class="font-medium text-green-600"><?php echo $stats['submitted_count']; ?></p>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-2">
                            <div class="bg-green-500 h-2 rounded-full" 
                                 style="width: <?php echo $total_students > 0 ? ($stats['submitted_count'] / $total_students * 100) : 0; ?>%"></div>
                        </div>
                    </div>
                    
                    <div>
                        <div class="flex justify-between items-center mb-1">
                            <p class="text-sm text-gray-600">Graded</p>
                            <p class="font-medium text-blue-600"><?php echo $stats['graded_count']; ?></p>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-2">
                            <div class="bg-blue-500 h-2 rounded-full" 
                                 style="width: <?php echo $stats['submitted_count'] > 0 ? ($stats['graded_count'] / $stats['submitted_count'] * 100) : 0; ?>%"></div>
                        </div>
                    </div>
                    
                    <div class="pt-3 border-t border-gray-200">
                        <p class="text-sm text-gray-600 mb-2">Submission Rate</p>
                        <div class="flex items-center">
                            <div class="w-full bg-gray-200 rounded-full h-3 mr-3">
                                <div class="bg-green-500 h-3 rounded-full" 
                                     style="width: <?php echo $total_students > 0 ? ($stats['submitted_count'] / $total_students * 100) : 0; ?>%"></div>
                            </div>
                            <span class="font-medium text-gray-900">
                                <?php echo $total_students > 0 ? round($stats['submitted_count'] / $total_students * 100, 1) : 0; ?>%
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="dashboard-card">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Quick Actions</h3>
                <div class="space-y-3">
                    <a href="view_assignment.php?id=<?php echo $assignment_id; ?>" class="btn-primary w-full flex items-center justify-center gap-2">
                        <i class="fas fa-eye"></i> View Assignment
                    </a>
                    <a href="assignment.php" class="btn-secondary w-full flex items-center justify-center gap-2">
                        <i class="fas fa-list"></i> All Assignments
                    </a>
                    <?php if (!empty($assignment['file_path'])): ?>
                    <a href="../uploads/assignments/<?php echo htmlspecialchars($assignment['file_path']); ?>" 
                       class="btn-secondary w-full flex items-center justify-center gap-2" download>
                        <i class="fas fa-download"></i> Download File
                    </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Due Date Info -->
            <div class="dashboard-card">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Due Date Info</h3>
                <div class="space-y-3">
                    <div>
                        <p class="text-sm text-gray-600 mb-1">Current Due Date</p>
                        <p class="font-medium text-gray-900"><?php echo date('M j, Y g:i A', strtotime($assignment['due_date'])); ?></p>
                    </div>
                    
                    <?php
                    $now = time();
                    $due_date = strtotime($assignment['due_date']);
                    $time_left = $due_date - $now;
                    
                    if ($time_left > 0) {
                        $days_left = floor($time_left / (60 * 60 * 24));
                        $hours_left = floor(($time_left % (60 * 60 * 24)) / (60 * 60));
                        
                        echo '<div>';
                        echo '<p class="text-sm text-gray-600 mb-1">Time Remaining</p>';
                        if ($days_left > 0) {
                            echo '<p class="font-medium text-green-600">' . $days_left . ' days, ' . $hours_left . ' hours</p>';
                        } else {
                            echo '<p class="font-medium text-yellow-600">' . $hours_left . ' hours remaining</p>';
                        }
                        echo '</div>';
                    } else {
                        echo '<div>';
                        echo '<p class="text-sm text-gray-600 mb-1">Status</p>';
                        echo '<p class="font-medium text-red-600">Overdue</p>';
                        echo '</div>';
                    }
                    ?>
                    
                    <div class="pt-3 border-t border-gray-200">
                        <p class="text-sm text-gray-600 mb-1">Assignment Created</p>
                        <p class="font-medium text-gray-900"><?php echo date('M j, Y', strtotime($assignment['created_at'])); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content max-w-md">
            <div class="modal-body">
                <div class="text-center">
                    <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100 mb-4">
                        <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                    </div>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">Delete Assignment</h3>
                    <p class="text-gray-600 mb-4">
                        Are you sure you want to delete this assignment?<br>
                        <span class="text-red-600 font-medium">This action cannot be undone.</span>
                    </p>
                    <div class="flex justify-center gap-3">
                        <button type="button" onclick="closeModal('deleteModal')" class="btn-secondary">
                            Cancel
                        </button>
                        <button onclick="confirmDelete()" class="btn-primary bg-red-600 hover:bg-red-700">
                            <i class="fas fa-trash mr-2"></i> Delete
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</main>
    <script>
    // Initialize preview
    document.addEventListener('DOMContentLoaded', function() {
        setupFormPreview();
        setupEventListeners();
        updatePreview();
    });

    // Setup event listeners
    function setupEventListeners() {
        const fileInput = document.getElementById('assignment_file');
        if (fileInput) {
            fileInput.addEventListener('change', handleFileSelect);
        }
    }

    // Setup form preview
    function setupFormPreview() {
        const previewFields = ['title', 'description', 'due_date', 'max_marks'];
        
        previewFields.forEach(fieldId => {
            const element = document.getElementById(fieldId);
            if (element) {
                element.addEventListener('input', updatePreview);
                element.addEventListener('change', updatePreview);
            }
        });
    }

    // Handle file selection
    function handleFileSelect(event) {
        const file = event.target.files[0];
        if (!file) return;
        
        // Validate file size
        const maxSize = 5 * 1024 * 1024; // 5MB
        if (file.size > maxSize) {
            showAlert('File size must be less than 5MB', 'error');
            event.target.value = '';
            return;
        }
        
        showFilePreview(file);
    }

    // Show file preview
    function showFilePreview(file) {
        const previewDiv = document.getElementById('filePreview');
        const fileNameSpan = document.getElementById('fileName');
        
        if (previewDiv && fileNameSpan) {
            fileNameSpan.textContent = file.name + ' (' + formatFileSize(file.size) + ')';
            previewDiv.classList.remove('hidden');
        }
    }

    // Remove file
    function removeFile() {
        const fileInput = document.getElementById('assignment_file');
        const previewDiv = document.getElementById('filePreview');
        
        if (fileInput) fileInput.value = '';
        if (previewDiv) previewDiv.classList.add('hidden');
    }

    // Format file size
    function formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }

    // Update preview
    function updatePreview() {
        const previewDiv = document.getElementById('assignmentPreview');
        if (!previewDiv) return;
        
        const title = document.getElementById('title').value;
        const description = document.getElementById('description').value;
        const dueDate = document.getElementById('due_date').value;
        const maxMarks = document.getElementById('max_marks').value;
        
        let html = '<div class="space-y-3">';
        
        if (title) {
            html += `
                <div>
                    <h4 class="font-medium text-gray-900 mb-1">Title</h4>
                    <p class="text-gray-700">${escapeHtml(title)}</p>
                </div>
            `;
        }
        
        if (dueDate) {
            const formattedDate = new Date(dueDate).toLocaleString('en-US', {
                year: 'numeric',
                month: 'short',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
            html += `
                <div>
                    <h4 class="font-medium text-gray-900 mb-1">Due Date</h4>
                    <p class="text-gray-700">${formattedDate}</p>
                </div>
            `;
        }
        
        if (maxMarks) {
            html += `
                <div>
                    <h4 class="font-medium text-gray-900 mb-1">Maximum Marks</h4>
                    <p class="text-gray-700">${maxMarks}</p>
                </div>
            `;
        }
        
        if (description) {
            html += `
                <div>
                    <h4 class="font-medium text-gray-900 mb-1">Description</h4>
                    <p class="text-gray-700 whitespace-pre-line">${escapeHtml(description)}</p>
                </div>
            `;
        }
        
        if (!title && !description && !dueDate && !maxMarks) {
            html = '<p class="text-center py-8 text-gray-500">Make changes to see preview...</p>';
        }
        
        html += '</div>';
        previewDiv.innerHTML = html;
    }

    // Show alert
    function showAlert(message, type = 'info') {
        const alertDiv = document.createElement('div');
        alertDiv.className = `fixed top-4 right-4 z-50 p-4 rounded-lg shadow-lg text-white ${
            type === 'success' ? 'bg-green-500' : 
            type === 'error' ? 'bg-red-500' : 
            'bg-blue-500'
        }`;
        
        alertDiv.innerHTML = `
            <div class="flex items-center">
                <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'} mr-2"></i>
                <span>${escapeHtml(message)}</span>
            </div>
        `;
        
        document.body.appendChild(alertDiv);
        
        setTimeout(() => {
            alertDiv.remove();
        }, 5000);
    }

    // Open delete modal
    function openDeleteModal() {
        openModal('deleteModal');
    }

    // Confirm delete
    function confirmDelete() {
        // Redirect to delete script
        window.location.href = 'delete_assignment.php?id=<?php echo $assignment_id; ?>';
    }

    // Modal functions
    function openModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
    }

    function closeModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.remove('active');
            document.body.style.overflow = 'auto';
        }
    }

    // Escape HTML to prevent XSS
    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // Make functions globally available
    window.removeFile = removeFile;
    window.openModal = openModal;
    window.closeModal = closeModal;
    window.openDeleteModal = openDeleteModal;
    </script>

    <?php else: ?>
        <div class="dashboard-card text-center py-12">
            <div class="text-yellow-500 text-5xl mb-4">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <h2 class="text-xl font-semibold text-gray-900 mb-2">Assignment Not Found</h2>
            <p class="text-gray-600 mb-6">The assignment you're trying to edit doesn't exist or you don't have permission to edit it.</p>
            <a href="assignment.php" class="btn-primary inline-flex items-center">
                <i class="fas fa-arrow-left mr-2"></i> Back to Assignments
            </a>
        </div>
    <?php endif; ?>
</div>

<style>
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

.animate-fadeIn {
    animation: fadeIn 0.3s ease-out;
}

/* Dashboard Card */
.dashboard-card {
    background: white;
    border-radius: 0.75rem;
    padding: 1.5rem;
    box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
}

/* Alerts */
.alert-error {
    background-color: #fee2e2;
    border: 1px solid #fecaca;
    color: #991b1b;
    padding: 1rem;
    border-radius: 0.5rem;
    display: flex;
    align-items: center;
}

.alert-success {
    background-color: #d1fae5;
    border: 1px solid #a7f3d0;
    color: #065f46;
    padding: 1rem;
    border-radius: 0.5rem;
    display: flex;
    align-items: center;
}

/* Buttons */
.btn-primary {
    background-color: #3b82f6;
    color: white;
    padding: 0.625rem 1.25rem;
    border-radius: 0.375rem;
    font-weight: 500;
    border: none;
    cursor: pointer;
    transition: background-color 0.2s;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
}

.btn-primary:hover {
    background-color: #2563eb;
}

.btn-secondary {
    background-color: #6b7280;
    color: white;
    padding: 0.625rem 1.25rem;
    border-radius: 0.375rem;
    font-weight: 500;
    border: none;
    cursor: pointer;
    transition: background-color 0.2s;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
}

.btn-secondary:hover {
    background-color: #4b5563;
}

/* Form Input */
.form-input {
    display: block;
    width: 100%;
    padding: 0.625rem;
    border-radius: 0.375rem;
    border: 1px solid #d1d5db;
    background-color: white;
    color: #111827;
    font-size: 0.875rem;
    line-height: 1.25rem;
}

.form-input:focus {
    outline: none;
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

/* Modal */
.modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    z-index: 1000;
    align-items: center;
    justify-content: center;
    padding: 1rem;
}

.modal.active {
    display: flex;
}

.modal-content {
    background-color: white;
    border-radius: 0.75rem;
    max-height: 90vh;
    overflow-y: auto;
    width: 100%;
    max-width: 32rem;
}

.modal-body {
    padding: 1.5rem;
}
</style>

</body>
</html>

<?php
include 'include/footer.php';
ob_end_flush();
?>