<?php
ob_start();
include 'include/header.php';
include '../config/conn.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Check if student ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: student_table.php');
    exit();
}

$student_id = mysqli_real_escape_string($conn, $_GET['id']);

// Fetch student data with class and section names
$sql = "SELECT s.*, c.class_name, sec.section_name, 
               p.fullname as parent_name, p.email as parent_email, p.contact as parent_phone
        FROM students s 
        LEFT JOIN classes c ON s.class = c.id 
        LEFT JOIN sections sec ON s.section = sec.id 
        LEFT JOIN parents p ON s.parent_id = p.id 
        WHERE s.id = '$student_id'";
$result = mysqli_query($conn, $sql);

if (mysqli_num_rows($result) == 0) {
    echo "<div class='bg-white p-6'><div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4'>Student not found.</div></div>";
    include 'include/footer.php';
    exit();
}

$student = mysqli_fetch_assoc($result);
ob_end_flush();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <style>
        /* Modal Styles */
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
        }
        
        .modal.active {
            display: flex;
        }
        
        .modal-content {
            background-color: white;
            border-radius: 0.5rem;
            max-width: 500px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .modal-body {
            padding: 1.5rem;
        }
        
        .modal-footer {
            padding: 1rem 1.5rem;
            border-top: 1px solid #e5e7eb;
            display: flex;
            justify-content: flex-end;
            gap: 0.5rem;
        }
        
        /* AJAX Message Styles */
        .ajax-message {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
            min-width: 300px;
            max-width: 400px;
            animation: slideIn 0.3s ease-out;
        }
        
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
        }
        
        .action-btn {
            padding: 0.5rem 1rem;
            border-radius: 0.375rem;
            border: none;
            cursor: pointer;
            font-size: 0.875rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.2s;
        }
        
        .edit-btn {
            background-color: #f59e0b;
            color: white;
        }
        
        .edit-btn:hover {
            background-color: #d97706;
        }
        
        .delete-btn {
            background-color: #ef4444;
            color: white;
        }
        
        .delete-btn:hover {
            background-color: #dc2626;
        }
        
        .back-btn {
            background-color: #6b7280;
            color: white;
        }
        
        .back-btn:hover {
            background-color: #4b5563;
        }
        
        /* Status Badges */
        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .status-active {
            background-color: #d1fae5;
            color: #065f46;
        }
        
        .status-inactive {
            background-color: #fee2e2;
            color: #991b1b;
        }
        
        .status-graduated {
            background-color: #fef3c7;
            color: #92400e;
        }
        
        .status-transferred {
            background-color: #dbeafe;
            color: #1e40af;
        }
        
        /* Loading Spinner */
        .loading-spinner {
            display: inline-block;
            width: 1rem;
            height: 1rem;
            border: 2px solid #f3f3f3;
            border-top: 2px solid #3b82f6;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* Student Header */
        .student-header {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            padding: 2rem;
            border-radius: 0.5rem;
            color: white;
            margin-bottom: 2rem;
        }
        
        .student-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid white;
            
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .info-card {
            background: white;
            border-radius: 0.5rem;
            padding: 1.5rem;
           
        }
        
        .info-title {
            font-size: 1.125rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #e5e7eb;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 0.75rem 0;
            border-bottom: 1px solid #f3f4f6;
        }
        
        .info-row:last-child {
            border-bottom: none;
        }
        
        .info-label {
            font-weight: 500;
            color: #6b7280;
        }
        
        .info-value {
            color: #111827;
            text-align: right;
            max-width: 60%;
        }
        
        .empty-value {
            color: #9ca3af;
            font-style: italic;
        }
        
        /* Quick Actions */
        .quick-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 2rem;
            flex-wrap: wrap;
        }
        
        .quick-btn {
            padding: 0.5rem 1rem;
            border-radius: 0.375rem;
            border: none;
            cursor: pointer;
            font-size: 0.875rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background-color: #e5e7eb;
            color: #374151;
            transition: all 0.2s;
        }
        
        .quick-btn:hover {
            background-color: #d1d5db;
        }
        
        @media (max-width: 768px) {
            .student-header {
                padding: 1.5rem;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .action-btn, .quick-btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <main class="main p-6">
<div class="bg-white p-6">
    <!-- AJAX Messages Container -->
    <div id="ajaxMessage" class="ajax-message hidden">
        <div id="ajaxMessageContent" class="px-4 py-3 rounded"></div>
    </div>

    <!-- Action Buttons -->
    

    <!-- Student Header -->
    <div class="student-header">
        <div class="flex flex-col md:flex-row items-center md:items-start gap-6">
            <div class="flex-shrink-0">
                <?php if (!empty($student['photo'])): ?>
                    <img src="<?php echo htmlspecialchars($student['photo']); ?>" 
                         alt="<?php echo htmlspecialchars($student['full_name']); ?>" 
                         class="student-avatar">
                <?php else: ?>
                    <div class="student-avatar bg-white/20 flex items-center justify-center">
                        <i class="fas fa-user-graduate text-white text-4xl"></i>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="flex-grow text-center md:text-left">
                <h1 class="text-3xl font-bold mb-2"><?php echo htmlspecialchars($student['full_name'] ?? 'Unknown'); ?></h1>
                <div class="space-y-2">
                    <p class="text-white/90">
                        <i class="fas fa-id-card mr-2"></i>
                        Student ID: <?php echo htmlspecialchars($student['student_id'] ?? 'N/A'); ?>
                    </p>
                    <p class="text-white/90">
                        <i class="fas fa-graduation-cap mr-2"></i>
                        <?php echo htmlspecialchars($student['class_name'] ?? 'Not assigned'); ?> - 
                        <?php echo htmlspecialchars($student['section_name'] ?? 'Not assigned'); ?>
                    </p>
                    <p class="text-white/90">
                        <i class="fas fa-hashtag mr-2"></i>
                        Roll Number: <?php echo htmlspecialchars($student['roll_number'] ?? 'N/A'); ?>
              
                </div>
            </div>
        </div>
    </div>

    <!-- Student Information Grid -->
    <div class="info-grid">
        <!-- Personal Information -->
        <div class="info-card">
            <h3 class="info-title">
                <i class="fas fa-user-circle"></i> Personal Information
            </h3>
            <div class="space-y-2">
                <div class="info-row">
                    <span class="info-label">Date of Birth</span>
                    <span class="info-value <?php echo empty($student['dob']) ? 'empty-value' : ''; ?>">
                        <?php echo !empty($student['dob']) ? date('F j, Y', strtotime($student['dob'])) : 'Not provided'; ?>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Gender</span>
                    <span class="info-value <?php echo empty($student['gender']) ? 'empty-value' : ''; ?>">
                        <?php echo !empty($student['gender']) ? ucfirst($student['gender']) : 'Not provided'; ?>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Nationality</span>
                    <span class="info-value <?php echo empty($student['nationality']) ? 'empty-value' : ''; ?>">
                        <?php echo !empty($student['nationality']) ? htmlspecialchars($student['nationality']) : 'Not provided'; ?>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">ID Number</span>
                    <span class="info-value <?php echo empty($student['id_number']) ? 'empty-value' : ''; ?>">
                        <?php echo !empty($student['id_number']) ? htmlspecialchars($student['id_number']) : 'Not provided'; ?>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Blood Group</span>
                    <span class="info-value <?php echo empty($student['blood_group']) ? 'empty-value' : ''; ?>">
                        <?php echo !empty($student['blood_group']) ? htmlspecialchars($student['blood_group']) : 'Not provided'; ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Contact Information -->
        <div class="info-card">
            <h3 class="info-title">
                <i class="fas fa-address-book"></i> Contact Information
            </h3>
            <div class="space-y-2">
                <div class="info-row">
                    <span class="info-label">Address</span>
                    <span class="info-value <?php echo empty($student['address']) ? 'empty-value' : ''; ?>">
                        <?php echo !empty($student['address']) ? htmlspecialchars($student['address']) : 'Not provided'; ?>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Phone</span>
                    <span class="info-value <?php echo empty($student['phone']) ? 'empty-value' : ''; ?>">
                        <?php echo !empty($student['phone']) ? htmlspecialchars($student['phone']) : 'Not provided'; ?>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Email</span>
                    <span class="info-value <?php echo empty($student['email']) ? 'empty-value' : ''; ?>">
                        <?php echo !empty($student['email']) ? htmlspecialchars($student['email']) : 'Not provided'; ?>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Emergency Contact</span>
                    <span class="info-value <?php echo empty($student['emergency_contact']) ? 'empty-value' : ''; ?>">
                        <?php if (!empty($student['emergency_contact'])): ?>
                            <?php echo htmlspecialchars($student['emergency_contact']); ?>
                            <?php if (!empty($student['emergency_phone'])): ?>
                                <br><small><?php echo htmlspecialchars($student['emergency_phone']); ?></small>
                            <?php endif; ?>
                        <?php else: ?>
                            Not provided
                        <?php endif; ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Academic Information -->
        <div class="info-card">
            <h3 class="info-title">
                <i class="fas fa-graduation-cap"></i> Academic Information
            </h3>
            <div class="space-y-2">
                <div class="info-row">
                    <span class="info-label">Admission Date</span>
                    <span class="info-value <?php echo empty($student['admission_date']) ? 'empty-value' : ''; ?>">
                        <?php echo !empty($student['admission_date']) ? date('F j, Y', strtotime($student['admission_date'])) : 'Not provided'; ?>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Class</span>
                    <span class="info-value">
                        <?php echo htmlspecialchars($student['class_name'] ?? 'Not assigned'); ?>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Section</span>
                    <span class="info-value">
                        <?php echo htmlspecialchars($student['section_name'] ?? 'Not assigned'); ?>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Roll Number</span>
                    <span class="info-value">
                        <?php echo htmlspecialchars($student['roll_number'] ?? 'N/A'); ?>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Previous School</span>
                    <span class="info-value <?php echo empty($student['previous_school']) ? 'empty-value' : ''; ?>">
                        <?php echo !empty($student['previous_school']) ? htmlspecialchars($student['previous_school']) : 'Not provided'; ?>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Previous Grades</span>
                    <span class="info-value <?php echo empty($student['previous_grades']) ? 'empty-value' : ''; ?>">
                        <?php echo !empty($student['previous_grades']) ? htmlspecialchars($student['previous_grades']) : 'Not provided'; ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Medical Information -->
        <div class="info-card">
            <h3 class="info-title">
                <i class="fas fa-heartbeat"></i> Medical Information
            </h3>
            <div class="space-y-2">
                <div class="info-row">
                    <span class="info-label">Medical Conditions</span>
                    <span class="info-value <?php echo empty($student['medical_conditions']) ? 'empty-value' : ''; ?>">
                        <?php echo !empty($student['medical_conditions']) ? htmlspecialchars($student['medical_conditions']) : 'None'; ?>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Allergies</span>
                    <span class="info-value <?php echo empty($student['allergies']) ? 'empty-value' : ''; ?>">
                        <?php echo !empty($student['allergies']) ? htmlspecialchars($student['allergies']) : 'None'; ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Parent Information -->
        <div class="info-card">
            <h3 class="info-title">
                <i class="fas fa-user-friends"></i> Parent Information
            </h3>
            <div class="space-y-2">
                <?php if (!empty($student['parent_name'])): ?>
                    <div class="info-row">
                        <span class="info-label">Parent Name</span>
                        <span class="info-value">
                            <?php echo htmlspecialchars($student['parent_name']); ?>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Parent Email</span>
                        <span class="info-value">
                            <?php echo !empty($student['parent_email']) ? htmlspecialchars($student['parent_email']) : 'Not provided'; ?>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Parent Phone</span>
                        <span class="info-value">
                            <?php echo !empty($student['parent_phone']) ? htmlspecialchars($student['parent_phone']) : 'Not provided'; ?>
                        </span>
                    </div>
                <?php else: ?>
                    <div class="info-row">
                        <span class="info-label">Parent</span>
                        <span class="info-value empty-value">Not assigned</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- System Information -->
        <div class="info-card">
            <h3 class="info-title">
                <i class="fas fa-info-circle"></i> System Information
            </h3>
            <div class="space-y-2">
                <div class="info-row">
                    <span class="info-label">Registered On</span>
                    <span class="info-value">
                        <?php echo date('F j, Y', strtotime($student['created_at'])); ?>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Last Updated</span>
                    <span class="info-value">
                        <?php echo date('F j, Y', strtotime($student['updated_at'])); ?>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Status</span>
                    <span class="info-value">
                        <span class="status-badge 
                            <?php 
                            $status = $student['status'] ?? 'unknown';
                            if ($status == 'active') echo 'status-active';
                            elseif ($status == 'inactive') echo 'status-inactive';
                            elseif ($status == 'graduated') echo 'status-graduated';
                            elseif ($status == 'transferred') echo 'status-transferred';
                            else echo 'bg-gray-100 text-gray-800';
                            ?>">
                            <i class="fas fa-circle mr-2 text-xs"></i>
                            <?php echo ucfirst($status); ?>
                        </span>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
   
</div>


</main>
<script>
// Show AJAX message
function showAjaxMessage(message, type = 'success') {
    const messageContainer = document.getElementById('ajaxMessage');
    const messageContent = document.getElementById('ajaxMessageContent');
    
    if (!messageContainer || !messageContent) return;
    
    messageContainer.classList.remove('hidden');
    messageContent.textContent = message;
    messageContent.className = type === 'success' 
        ? 'px-4 py-3 rounded bg-green-100 border border-green-400 text-green-700'
        : 'px-4 py-3 rounded bg-red-100 border border-red-400 text-red-700';
    
    setTimeout(() => {
        messageContainer.classList.add('hidden');
    }, 5000);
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

// Open delete modal
function openDeleteModal() {
    openModal('deleteModal');
}

// Delete student function
function deleteStudent() {
    if (!confirm('Are you absolutely sure? This will permanently delete the student.')) {
        return;
    }
    
    const deleteBtn = document.getElementById('confirmDeleteBtn');
    if (!deleteBtn) return;
    
    const originalText = deleteBtn.innerHTML;
    deleteBtn.innerHTML = '<span class="loading-spinner"></span> Deleting...';
    deleteBtn.disabled = true;
    
    fetch('ajax_delete_student.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `student_id=<?php echo $student_id; ?>`
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            showAjaxMessage('Student deleted successfully!', 'success');
            closeModal('deleteModal');
            
            // Redirect after delay
            setTimeout(() => {
                window.location.href = 'student_table.php';
            }, 1500);
        } else {
            showAjaxMessage('Error: ' + (data.message || 'Failed to delete student'), 'error');
            deleteBtn.innerHTML = originalText;
            deleteBtn.disabled = false;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAjaxMessage('Network error. Please try again.', 'error');
        deleteBtn.innerHTML = originalText;
        deleteBtn.disabled = false;
    });
}

// Print student details
function printStudentDetails() {
    const printContent = document.querySelector('.bg-white').cloneNode(true);
    
    // Remove action buttons and modals from print
    const elementsToRemove = printContent.querySelectorAll('button, .action-buttons, .quick-actions, .modal, #ajaxMessage');
    elementsToRemove.forEach(el => el.remove());
    
    const printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <html>
        <head>
            <title>Student Profile - <?php echo htmlspecialchars($student['full_name']); ?></title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                .student-header { background: #667eea; color: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
                .student-avatar { width: 100px; height: 100px; border-radius: 50%; object-fit: cover; border: 3px solid white; }
                .info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; }
                .info-card { background: white; border-radius: 8px; padding: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
                .info-title { font-size: 18px; font-weight: bold; color: #333; margin-bottom: 15px; border-bottom: 2px solid #eee; padding-bottom: 8px; }
                .info-row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #f5f5f5; }
                .info-label { font-weight: 500; color: #666; }
                .info-value { color: #333; text-align: right; }
                .print-header { text-align: center; margin-bottom: 30px; }
                @media print {
                    body { margin: 0; }
                    .student-header { background: #667eea !important; -webkit-print-color-adjust: exact; }
                }
            </style>
        </head>
        <body>
            <div class="print-header">
                <h1>Student Profile</h1>
                <p>Generated on: ${new Date().toLocaleDateString()}</p>
            </div>
            ${printContent.innerHTML}
        </body>
        </html>
    `);
    printWindow.document.close();
    printWindow.focus();
    
    setTimeout(() => {
        printWindow.print();
        printWindow.close();
    }, 250);
}

// Send email to student
function sendEmailToStudent() {
    const email = '<?php echo htmlspecialchars($student['email']); ?>';
    if (email) {
        window.location.href = `mailto:${email}?subject=Regarding Student <?php echo urlencode($student['full_name']); ?>`;
    } else {
        showAjaxMessage('No email address available for this student', 'error');
    }
}

// Send email to parent
function sendEmailToParent() {
    const parentEmail = '<?php echo htmlspecialchars($student['parent_email']); ?>';
    if (parentEmail) {
        window.location.href = `mailto:${parentEmail}?subject=Regarding Your Child <?php echo urlencode($student['full_name']); ?>`;
    } else {
        showAjaxMessage('No parent email available', 'error');
    }
}

// Generate report
function generateReport() {
    showAjaxMessage('Generating report...', 'info');
    
    // Simulate report generation
    setTimeout(() => {
        showAjaxMessage('Report generated successfully! (Simulated)', 'success');
    }, 1000);
}

// Event listeners
document.addEventListener('DOMContentLoaded', function() {
    // Close modals when clicking outside
    document.querySelectorAll('.modal').forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal(this.id);
            }
        });
    });
    
    // Keyboard shortcuts
    document.addEventListener('keydown', function(e) {
        // Escape to close modal
        if (e.key === 'Escape') {
            closeModal('deleteModal');
        }
        
        // Ctrl+E to edit
        if (e.ctrlKey && e.key === 'e') {
            e.preventDefault();
            window.location.href = 'edit_student.php?id=<?php echo $student_id; ?>';
        }
        
        // Ctrl+P to print
        if (e.ctrlKey && e.key === 'p') {
            e.preventDefault();
            printStudentDetails();
        }
        
        // Ctrl+D to delete
        if (e.ctrlKey && e.key === 'd') {
            e.preventDefault();
            openDeleteModal();
        }
    });
});
</script>

<?php include 'include/footer.php'; ?>