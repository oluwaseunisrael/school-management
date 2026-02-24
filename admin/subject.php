<?php
include 'include/header.php';
include '../config/conn.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$admin_id = $_SESSION['user_id'];
$admin_name = $_SESSION['user_name'];

// Fetch data for dropdowns and tables
$subject_query = "SELECT * FROM subjects WHERE status='active' ORDER BY subject_name";
$subject_result = mysqli_query($conn, $subject_query);

$teacher_query = "SELECT id, full_name 
                  FROM users 
                  WHERE status='active' AND role='teacher' 
                  ORDER BY full_name";
$teacher_result = mysqli_query($conn, $teacher_query);

$assignment_query = "SELECT st.id, s.subject_name, u.full_name as teacher_name, st.assigned_date 
                     FROM subject_teachers st 
                     JOIN subjects s ON st.subject_id = s.id 
                     JOIN users u ON st.teacher_id = u.id 
                     WHERE u.role='teacher'
                     ORDER BY s.subject_name, u.full_name";
$assignment_result = mysqli_query($conn, $assignment_query);

// Count stats
$total_subjects = mysqli_num_rows($subject_result);
$total_teachers = mysqli_num_rows($teacher_result);
$total_assignments = mysqli_num_rows($assignment_result);
$active_subjects = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM subjects WHERE status='active'"));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subject Management - <?php echo $_SESSION['user_name'] ?? 'Administrator'; ?></title>
    
    <style>
        .dashboard-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            padding: 1.5rem;
            transition: all 0.3s ease;
        }
        
        .dashboard-card:hover {
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .stat-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            padding: 1.5rem;
            position: relative;
            transition: all 0.3s ease;
            border-left: 4px solid;
        }
        
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .stat-card.total { border-left-color: #3b82f6; }
        .stat-card.active { border-left-color: #10b981; }
        .stat-card.teachers { border-left-color: #8b5cf6; }
        .stat-card.assignments { border-left-color: #f59e0b; }
        
        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        
        .stat-icon.total { background: rgba(59, 130, 246, 0.1); color: #3b82f6; }
        .stat-icon.active { background: rgba(16, 185, 129, 0.1); color: #10b981; }
        .stat-icon.teachers { background: rgba(139, 92, 246, 0.1); color: #8b5cf6; }
        .stat-icon.assignments { background: rgba(245, 158, 11, 0.1); color: #f59e0b; }
        
        .gradient-text {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .hidden {
    display: none !important;
}
        
        .tab-btn {
            padding: 0.75rem 1.5rem;
            border: none;
            background: transparent;
            font-weight: 500;
            color: #6b7280;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .tab-btn.active {
            color: #3b82f6;
        }
        
        .tab-btn.active:after {
            content: '';
            position: absolute;
            bottom: -1px;
            left: 0;
            right: 0;
            height: 2px;
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            border-radius: 2px;
        }
        
        .tab-content {
            animation: fadeIn 0.3s ease-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .subject-card {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 1rem;
            transition: all 0.3s ease;
        }
        
        .subject-card:hover {
            border-color: #3b82f6;
            transform: translateY(-2px);
            box-shadow: 0 4px 6px rgba(59, 130, 246, 0.1);
        }
        
        .assignment-card {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 1rem;
            transition: all 0.3s ease;
        }
        
        .assignment-card:hover {
            border-color: #8b5cf6;
            transform: translateY(-2px);
            box-shadow: 0 4px 6px rgba(139, 92, 246, 0.1);
        }
        
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .badge-active { background: #dcfce7; color: #166534; }
        .badge-inactive { background: #fee2e2; color: #991b1b; }
        .badge-assigned { background: #ede9fe; color: #5b21b6; }
        
        .action-btn {
            padding: 6px 12px;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            font-size: 0.875rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            transition: all 0.2s ease;
        }
        
        .btn-edit { background: #3b82f6; color: white; }
        .btn-edit:hover { background: #2563eb; }
        
        .btn-delete { background: #ef4444; color: white; }
        .btn-delete:hover { background: #dc2626; }
        
        .btn-assign { background: #8b5cf6; color: white; }
        .btn-assign:hover { background: #7c3aed; }
        
        .btn-remove { background: #f59e0b; color: white; }
        .btn-remove:hover { background: #d97706; }
        
        .modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 50;
            animation: fadeIn 0.3s ease-out;
        }
        
        .modal-content {
            background: white;
            border-radius: 12px;
            max-width: 500px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
        }
        
        .modal-header {
            padding: 1.5rem;
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-body {
            padding: 1.5rem;
        }
        
        .modal-footer {
            padding: 1rem 1.5rem;
            border-top: 1px solid #e5e7eb;
            display: flex;
            justify-content: flex-end;
            gap: 0.75rem;
        }
        
        .ajax-message {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
            min-width: 300px;
            max-width: 400px;
            animation: slideIn 0.3s ease-out;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            border-radius: 12px;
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
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #6b7280;
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
        
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        @keyframes fade-in-up {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .animate-fade-in-up {
            animation: fade-in-up 0.5s ease-out forwards;
        }
    </style>
</head>
<body class="bg-gray-50">
    <main class="main">
        <div class="container mx-auto px-4 py-6">
            <!-- Header Section -->
            <div class="mb-8">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                    <div>
                        <h1 class="text-2xl md:text-3xl font-bold text-gray-800">Subject Management</h1>
                        <p class="text-gray-600 mt-1">Manage subjects and assign teachers to courses</p>
                    </div>
                </div>
            </div>

            <!-- Stats Overview -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
                <div class="stat-card total">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo $total_subjects; ?></h3>
                            <p class="text-gray-600 text-sm mt-1">Total Subjects</p>
                        </div>
                        <div class="stat-icon total">
                            <i class="fas fa-book"></i>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-gray-100">
                        <div class="text-sm text-blue-600 flex items-center gap-1">
                            <i class="fas fa-graduation-cap"></i>
                            <span>All academic courses</span>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card active">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo $active_subjects; ?></h3>
                            <p class="text-gray-600 text-sm mt-1">Active Subjects</p>
                        </div>
                        <div class="stat-icon active">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-gray-100">
                        <div class="text-sm text-green-600 flex items-center gap-1">
                            <i class="fas fa-school"></i>
                            <span>Currently offered</span>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card teachers">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo $total_teachers; ?></h3>
                            <p class="text-gray-600 text-sm mt-1">Available Teachers</p>
                        </div>
                        <div class="stat-icon teachers">
                            <i class="fas fa-chalkboard-teacher"></i>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-gray-100">
                        <div class="text-sm text-purple-600 flex items-center gap-1">
                            <i class="fas fa-users"></i>
                            <span>Teaching staff</span>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card assignments">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo $total_assignments; ?></h3>
                            <p class="text-gray-600 text-sm mt-1">Active Assignments</p>
                        </div>
                        <div class="stat-icon assignments">
                            <i class="fas fa-link"></i>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-gray-100">
                        <div class="text-sm text-yellow-600 flex items-center gap-1">
                            <i class="fas fa-tasks"></i>
                            <span>Teacher assignments</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab Navigation -->
            <div class="bg-white rounded-xl shadow-sm mb-6">
                <div class="flex border-b border-gray-200">
                    <button id="subject-tab-btn" class="tab-btn active">
                        <i class="fas fa-book"></i> Manage Subjects
                    </button>
                    
                </div>
                
                <!-- AJAX Messages Container -->
                <div id="ajaxMessage" class="ajax-message hidden">
                    <div id="ajaxMessageContent" class="px-4 py-3 rounded"></div>
                </div>

                <!-- Subject Management Tab -->
                <div id="subject-tab" class="tab-content p-6">
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <!-- Add Subject Form -->
                        <div class="dashboard-card">
                            <div class="flex items-center gap-3 mb-4">
                                <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-plus text-blue-600"></i>
                                </div>
                                <h3 class="text-lg font-semibold text-gray-800">Add New Subject</h3>
                            </div>
                            
                            <form id="subjectForm" method="POST" class="space-y-4">
                                <div>
                                    <label for="subject_name" class="block text-sm font-medium text-gray-700 mb-2">
                                        <i class="fas fa-book mr-1"></i> Subject Name
                                    </label>
                                    <input type="text" id="subject_name" name="subject_name" required 
                                           placeholder="e.g., Mathematics, Science, etc."
                                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                </div>
                                
                                <div>
                                    <label for="description" class="block text-sm font-medium text-gray-700 mb-2">
                                        <i class="fas fa-align-left mr-1"></i> Description
                                    </label>
                                    <textarea id="description" name="description" 
                                              placeholder="Optional subject description"
                                              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" rows="3"></textarea>
                                </div>
                                
                                <div class="pt-2">
                                    <button type="submit" id="addSubjectBtn" 
                                            class="w-full bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-6 py-3 rounded-lg font-medium flex items-center justify-center gap-2">
                                        <i class="fas fa-plus"></i> Add Subject
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- Existing Subjects -->
                        <div class="dashboard-card">
                            <div class="flex items-center gap-3 mb-4">
                                <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-list text-green-600"></i>
                                </div>
                                <h3 class="text-lg font-semibold text-gray-800">Existing Subjects</h3>
                            </div>
                            
                            <?php if (mysqli_num_rows($subject_result) > 0): ?>
                                <div class="space-y-3 max-h-[400px] overflow-y-auto pr-2">
                                    <?php mysqli_data_seek($subject_result, 0); while($subject = mysqli_fetch_assoc($subject_result)): ?>
                                        <div class="subject-card" id="subject-<?php echo $subject['id']; ?>">
                                            <div class="flex justify-between items-start">
                                                <div>
                                                    <div class="flex items-center gap-2 mb-1">
                                                        <h4 class="font-medium text-gray-800"><?php echo htmlspecialchars($subject['subject_name']); ?></h4>
                                                        <span class="status-badge badge-active">
                                                            <?php echo htmlspecialchars(ucfirst($subject['status'])); ?>
                                                        </span>
                                                    </div>
                                                    <p class="text-sm text-gray-600">Code: <span class="font-mono text-gray-800"><?php echo htmlspecialchars($subject['subject_code']); ?></span></p>
                                                    <?php if (!empty($subject['description'])): ?>
                                                        <p class="text-sm text-gray-500 mt-1"><?php echo htmlspecialchars($subject['description']); ?></p>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="flex space-x-1">
                                                    <button onclick="openEditSubjectModal(<?php echo $subject['id']; ?>, '<?php echo htmlspecialchars(addslashes($subject['subject_name'])); ?>', '<?php echo htmlspecialchars(addslashes($subject['description'] ?? '')); ?>')" 
                                                            class="action-btn btn-edit" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button onclick="confirmDelete('subject', <?php echo $subject['id']; ?>, '<?php echo htmlspecialchars(addslashes($subject['subject_name'])); ?>')" 
                                                            class="action-btn btn-delete" title="Delete">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                            <?php else: ?>
                                <div class="empty-state">
                                    <i class="fas fa-inbox"></i>
                                    <h3 class="text-lg font-medium text-gray-800 mb-2">No Subjects Found</h3>
                                    <p class="text-gray-600 mb-4">Add your first subject to get started</p>
                                    <button onclick="document.getElementById('subject_name').focus()" 
                                            class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-4 py-2 rounded-lg font-medium flex items-center gap-2 mx-auto">
                                        <i class="fas fa-plus"></i> Add Subject
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Assign Teacher Tab -->
                <div id="assign-tab" class="tab-content hidden p-6">
                    <div class="dashboard-card">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-link text-purple-600"></i>
                            </div>
                            <h3 class="text-lg font-semibold text-gray-800">Assign Teacher to Subject</h3>
                        </div>
                        
                        <form id="assignTeacherForm" method="POST" class="space-y-4">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label for="subject_id" class="block text-sm font-medium text-gray-700 mb-2">
                                        <i class="fas fa-book mr-1"></i> Subject
                                    </label>
                                    <select id="subject_id" name="subject_id" required 
                                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                        <option value="">Select Subject</option>
                                        <?php 
                                        $subject_assign_result = mysqli_query($conn, $subject_query);
                                        while($subject = mysqli_fetch_assoc($subject_assign_result)): ?>
                                            <option value="<?php echo $subject['id']; ?>">
                                                <?php echo htmlspecialchars($subject['subject_name']); ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                
                                <div>
                                    <label for="teacher_id" class="block text-sm font-medium text-gray-700 mb-2">
                                        <i class="fas fa-user-tie mr-1"></i> Teacher
                                    </label>
                                    <select id="teacher_id" name="teacher_id" required 
                                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                        <option value="">Select Teacher</option>
                                        <?php 
                                        $teacher_assign_result = mysqli_query($conn, $teacher_query);
                                        while($teacher = mysqli_fetch_assoc($teacher_assign_result)): ?>
                                            <option value="<?php echo $teacher['id']; ?>">
                                                <?php echo htmlspecialchars($teacher['full_name']); ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="pt-2">
                                <button type="submit" id="assignTeacherBtn" 
                                        class="w-full bg-gradient-to-r from-blue-600 to-blue-600 hover:from-purple-700 hover:to-pink-700 text-white px-6 py-3 rounded-lg font-medium flex items-center justify-center gap-2">
                                    <i class="fas fa-link"></i> Assign Teacher
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- View Assignments Tab -->
                <div id="view-tab" class="tab-content hidden p-6">
                    <div class="dashboard-card">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-10 h-10 bg-yellow-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-list-check text-yellow-600"></i>
                            </div>
                            <h3 class="text-lg font-semibold text-gray-800">Subject-Teacher Assignments</h3>
                        </div>
                        
                        <?php if (mysqli_num_rows($assignment_result) > 0): ?>
                            <div class="space-y-3 max-h-[500px] overflow-y-auto pr-2">
                                <?php mysqli_data_seek($assignment_result, 0); while($assignment = mysqli_fetch_assoc($assignment_result)): ?>
                                    <div class="assignment-card" id="assignment-<?php echo $assignment['id']; ?>">
                                        <div class="flex justify-between items-center">
                                            <div class="flex items-center gap-3">
                                                <div class="w-10 h-10 bg-blue-50 rounded-lg flex items-center justify-center">
                                                    <i class="fas fa-book text-blue-600"></i>
                                                </div>
                                                <div>
                                                    <h4 class="font-medium text-gray-800"><?php echo htmlspecialchars($assignment['subject_name']); ?></h4>
                                                    <div class="flex items-center gap-2 text-sm text-gray-600">
                                                        <i class="fas fa-user-tie"></i>
                                                        <span><?php echo htmlspecialchars($assignment['teacher_name']); ?></span>
                                                        <span class="mx-2">•</span>
                                                        <i class="fas fa-calendar"></i>
                                                        <span>Assigned: <?php echo date('M j, Y', strtotime($assignment['assigned_date'])); ?></span>
                                                    </div>
                                                </div>
                                            </div>
                                            <button onclick="confirmDeleteAssignment(<?php echo $assignment['id']; ?>, '<?php echo htmlspecialchars(addslashes($assignment['subject_name'])); ?>', '<?php echo htmlspecialchars(addslashes($assignment['teacher_name'])); ?>')" 
                                                    class="action-btn btn-remove">
                                                <i class="fas fa-unlink"></i> Remove
                                            </button>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-users-slash"></i>
                                <h3 class="text-lg font-medium text-gray-800 mb-2">No Assignments Found</h3>
                                <p class="text-gray-600 mb-4">Assign teachers to subjects to manage course allocations</p>
                                <button onclick="openTab('assign-tab')" 
                                        class="font-medium  bg-gradient-to-r from-blue-600 to-blue-600 flex items-center gap-2 mx-auto">
                                    <i class="fas fa-link"></i> Assign Teachers
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Edit Subject Modal -->
    <div id="editSubjectModal" class="modal hidden">
        <div class="modal-content">
            <div class="modal-header">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-edit text-blue-600"></i>
                    </div>
                    <h3 class="text-lg font-medium text-gray-900">Edit Subject</h3>
                </div>
                <button onclick="closeModal('editSubjectModal')" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="POST" id="editSubjectForm">
                <div class="modal-body">
                    <input type="hidden" name="subject_id" id="edit_subject_id">
                    
                    <div class="mb-4">
                        <label for="edit_subject_name" class="block text-sm font-medium text-gray-700 mb-2">Subject Name</label>
                        <input type="text" id="edit_subject_name" name="subject_name" required
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>
                    
                    <div class="mb-4">
                        <label for="edit_description" class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                        <textarea id="edit_description" name="description"
                                  class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="bg-gray-300 hover:bg-gray-400 text-gray-800 px-4 py-2 rounded-lg font-medium" 
                            onclick="closeModal('editSubjectModal')">Cancel</button>
                    <button type="submit" id="updateSubjectBtn" 
                            class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-4 py-2 rounded-lg font-medium flex items-center gap-2">
                        <i class="fas fa-save"></i> Update Subject
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal hidden">
        <div class="modal-content">
            <div class="modal-header">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 bg-red-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-exclamation-triangle text-red-600"></i>
                    </div>
                    <h3 class="text-lg font-medium text-gray-900">Confirm Delete</h3>
                </div>
                <button onclick="closeModal('deleteModal')" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <p id="deleteMessage" class="text-gray-700 mb-4"></p>
                <div class="bg-red-50 border border-red-200 rounded-lg p-4">
                    <div class="flex items-start gap-2">
                        <i class="fas fa-exclamation-circle text-red-500 mt-0.5"></i>
                        <p class="text-sm text-red-700">This action cannot be undone. All related data will be permanently removed.</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="bg-gray-300 hover:bg-gray-400 text-gray-800 px-4 py-2 rounded-lg font-medium" 
                        onclick="closeModal('deleteModal')">Cancel</button>
                <button type="button" onclick="proceedDelete()" 
                        class="bg-gradient-to-r from-red-600 to-pink-600 hover:from-red-700 hover:to-pink-700 text-white px-4 py-2 rounded-lg font-medium flex items-center gap-2">
                    <i class="fas fa-trash"></i> Delete
                </button>
            </div>
        </div>
    </div>

    <!-- Delete Assignment Confirmation Modal -->
    <div id="deleteAssignmentModal" class="modal hidden">
        <div class="modal-content">
            <div class="modal-header">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 bg-orange-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-unlink text-orange-600"></i>
                    </div>
                    <h3 class="text-lg font-medium text-gray-900">Confirm Removal</h3>
                </div>
                <button onclick="closeModal('deleteAssignmentModal')" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <p id="deleteAssignmentMessage" class="text-gray-700 mb-4"></p>
                <div class="bg-orange-50 border border-orange-200 rounded-lg p-4">
                    <div class="flex items-start gap-2">
                        <i class="fas fa-info-circle text-orange-500 mt-0.5"></i>
                        <p class="text-sm text-orange-700">The teacher will be unassigned from this subject. This action can be reversed by reassigning.</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="bg-gray-300 hover:bg-gray-400 text-gray-800 px-4 py-2 rounded-lg font-medium" 
                        onclick="closeModal('deleteAssignmentModal')">Cancel</button>
                <button type="button" onclick="proceedDeleteAssignment()" 
                        class=" bg-gradient-to-r from-blue-600 to-blue-600 font-medium flex items-center gap-2">
                    <i class="fas fa-unlink"></i> Remove Assignment
                </button>
            </div>
        </div>
    </div>

    <!-- JavaScript - EXACT SAME CODE AS BEFORE -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- JavaScript - CONTINUED FROM PREVIOUS SECTION -->
    <script>
        // AJAX Functions
        function showMessage(message, type = 'success') {
            const messageContainer = document.getElementById('ajaxMessage');
            const messageContent = document.getElementById('ajaxMessageContent');
            
            messageContainer.classList.remove('hidden');
            messageContent.textContent = message;
            
            if (type === 'success') {
                messageContent.className = 'px-4 py-3 rounded bg-green-100 border border-green-400 text-green-700';
            } else {
                messageContent.className = 'px-4 py-3 rounded bg-red-100 border border-red-400 text-red-700';
            }
            
            // Auto hide after 5 seconds
            setTimeout(() => {
                messageContainer.classList.add('hidden');
            }, 5000);
        }

        // Tab navigation
        function openTab(tabId) {
            // Hide all tab contents
            const tabContents = document.querySelectorAll('.tab-content');
            tabContents.forEach(tab => tab.classList.add('hidden'));
            
            // Remove active class from all tabs
            const tabButtons = document.querySelectorAll('.tab-btn');
            tabButtons.forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Show the selected tab content and mark tab as active
            document.getElementById(tabId).classList.remove('hidden');
            
            // Update the button styles
            const activeBtn = document.getElementById(tabId + '-btn');
            if (activeBtn) {
                activeBtn.classList.add('active');
            }
        }
        
        // Initialize tabs
        document.addEventListener('DOMContentLoaded', function() {
            // Set the first tab as active
            openTab('subject-tab');
            
            // Add click events to tab buttons
            document.getElementById('subject-tab-btn').addEventListener('click', function() {
                openTab('subject-tab');
            });
            
            document.getElementById('assign-tab-btn').addEventListener('click', function() {
                openTab('assign-tab');
            });
            
            document.getElementById('view-tab-btn').addEventListener('click', function() {
                openTab('view-tab');
            });
            
            // Add animation to stat cards
            const statCards = document.querySelectorAll('.stat-card');
            statCards.forEach((card, index) => {
                card.style.animationDelay = `${index * 0.1}s`;
                card.classList.add('animate-fade-in-up');
            });
        });
        
        // Add Subject Form Submission
        document.getElementById('subjectForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const submitBtn = document.getElementById('addSubjectBtn');
            const originalText = submitBtn.innerHTML;
            
            // Show loading state
            submitBtn.innerHTML = '<span class="loading"></span> Adding Subject...';
            submitBtn.disabled = true;
            
            const formData = new FormData(this);
            formData.append('action', 'add_subject');
            
            fetch('ajax_subject.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showMessage(data.message, 'success');
                    // Reset form
                    this.reset();
                    // Add new subject to list
                    addSubjectToList(data.data.subject_id, data.data.subject_name, data.data.subject_code, data.data.description);
                    // Update stats
                    updateStats();
                } else {
                    showMessage(data.message, 'error');
                }
            })
            .catch(error => {
                showMessage('Network error occurred: ' + error.message, 'error');
                console.error('Error:', error);
            })
            .finally(() => {
                // Restore button state
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        });
        
        // Assign Teacher Form Submission
        document.getElementById('assignTeacherForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const submitBtn = document.getElementById('assignTeacherBtn');
            const originalText = submitBtn.innerHTML;
            
            // Show loading state
            submitBtn.innerHTML = '<span class="loading"></span> Assigning...';
            submitBtn.disabled = true;
            
            const formData = new FormData(this);
            formData.append('action', 'assign_teacher');
            
            fetch('ajax_subject.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showMessage(data.message, 'success');
                    // Reset form
                    this.reset();
                    // Add new assignment to list
                    addAssignmentToList(data.data.assignment_id, data.data.subject_name, data.data.teacher_name, data.data.assigned_date);
                    // Update stats
                    updateStats();
                } else {
                    showMessage(data.message, 'error');
                }
            })
            .catch(error => {
                showMessage('Network error occurred: ' + error.message, 'error');
                console.error('Error:', error);
            })
            .finally(() => {
                // Restore button state
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        });
        
        // Edit Subject Form Submission
        document.getElementById('editSubjectForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const submitBtn = document.getElementById('updateSubjectBtn');
            const originalText = submitBtn.innerHTML;
            
            // Show loading state
            submitBtn.innerHTML = '<span class="loading"></span> Updating...';
            submitBtn.disabled = true;
            
            const formData = new FormData(this);
            formData.append('action', 'edit_subject');
            
            fetch('ajax_subject.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showMessage(data.message, 'success');
                    closeModal('editSubjectModal');
                    // Update subject in list
                    updateSubjectInList(data.data.subject_id, data.data.subject_name, data.data.description);
                } else {
                    showMessage(data.message, 'error');
                }
            })
            .catch(error => {
                showMessage('Network error occurred: ' + error.message, 'error');
                console.error('Error:', error);
            })
            .finally(() => {
                // Restore button state
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        });
        
        // Helper functions for dynamic updates
        function addSubjectToList(subjectId, subjectName, subjectCode, description) {
            const subjectList = document.querySelector('.space-y-3.max-h-\\[400px\\]');
            const emptyState = document.querySelector('.empty-state');
            
            // Remove empty state if it exists
            if (emptyState) {
                emptyState.remove();
            }
            
            // Create new subject card
            const subjectCard = document.createElement('div');
            subjectCard.className = 'subject-card animate-fade-in-up';
            subjectCard.id = 'subject-' + subjectId;
            subjectCard.innerHTML = `
                <div class="flex justify-between items-start">
                    <div>
                        <div class="flex items-center gap-2 mb-1">
                            <h4 class="font-medium text-gray-800">${subjectName}</h4>
                            <span class="status-badge badge-active">
                                Active
                            </span>
                        </div>
                        <p class="text-sm text-gray-600">Code: <span class="font-mono text-gray-800">${subjectCode}</span></p>
                        ${description ? `<p class="text-sm text-gray-500 mt-1">${description}</p>` : ''}
                    </div>
                    <div class="flex space-x-1">
                        <button onclick="openEditSubjectModal(${subjectId}, '${subjectName.replace(/'/g, "\\'")}', '${description ? description.replace(/'/g, "\\'") : ''}')" 
                                class="action-btn btn-edit" title="Edit">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button onclick="confirmDelete('subject', ${subjectId}, '${subjectName.replace(/'/g, "\\'")}')" 
                                class="action-btn btn-delete" title="Delete">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            `;
            
            subjectList.appendChild(subjectCard);
        }
        
        function updateSubjectInList(subjectId, subjectName, description) {
            const subjectCard = document.getElementById('subject-' + subjectId);
            if (subjectCard) {
                const subjectNameElement = subjectCard.querySelector('h4');
                const descriptionElement = subjectCard.querySelector('.text-gray-500');
                
                if (subjectNameElement) {
                    subjectNameElement.textContent = subjectName;
                }
                
                if (descriptionElement) {
                    descriptionElement.textContent = description || '';
                } else if (description) {
                    // If there was no description before, add it
                    const codeElement = subjectCard.querySelector('.text-gray-600');
                    const descriptionP = document.createElement('p');
                    descriptionP.className = 'text-sm text-gray-500 mt-1';
                    descriptionP.textContent = description;
                    codeElement.after(descriptionP);
                }
            }
        }
        
        function addAssignmentToList(assignmentId, subjectName, teacherName, assignedDate) {
            const assignmentList = document.querySelector('#view-tab .space-y-3');
            const emptyState = document.querySelector('#view-tab .empty-state');
            
            // Remove empty state if it exists
            if (emptyState) {
                emptyState.remove();
            }
            
            // Format date
            const date = new Date(assignedDate);
            const formattedDate = date.toLocaleDateString('en-US', { 
                month: 'short', 
                day: 'numeric', 
                year: 'numeric' 
            });
            
            // Create new assignment card
            const assignmentCard = document.createElement('div');
            assignmentCard.className = 'assignment-card animate-fade-in-up';
            assignmentCard.id = 'assignment-' + assignmentId;
            assignmentCard.innerHTML = `
                <div class="flex justify-between items-center">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-blue-50 rounded-lg flex items-center justify-center">
                            <i class="fas fa-book text-blue-600"></i>
                        </div>
                        <div>
                            <h4 class="font-medium text-gray-800">${subjectName}</h4>
                            <div class="flex items-center gap-2 text-sm text-gray-600">
                                <i class="fas fa-user-tie"></i>
                                <span>${teacherName}</span>
                                <span class="mx-2">•</span>
                                <i class="fas fa-calendar"></i>
                                <span>Assigned: ${formattedDate}</span>
                            </div>
                        </div>
                    </div>
                    <button onclick="confirmDeleteAssignment(${assignmentId}, '${subjectName.replace(/'/g, "\\'")}', '${teacherName.replace(/'/g, "\\'")}')" 
                            class="action-btn btn-remove">
                        <i class="fas fa-unlink"></i> Remove
                    </button>
                </div>
            `;
            
            assignmentList.appendChild(assignmentCard);
        }
        
        function updateStats() {
            // In a real application, you would fetch updated stats from the server
            // For now, we'll update the numbers by incrementing them
            const totalSubjects = document.querySelector('.stat-card.total h3');
            const activeSubjects = document.querySelector('.stat-card.active h3');
            const totalAssignments = document.querySelector('.stat-card.assignments h3');
            
            if (totalSubjects) {
                const current = parseInt(totalSubjects.textContent);
                totalSubjects.textContent = current + 1;
            }
            
            if (activeSubjects) {
                const current = parseInt(activeSubjects.textContent);
                activeSubjects.textContent = current + 1;
            }
            
            if (totalAssignments) {
                const current = parseInt(totalAssignments.textContent);
                totalAssignments.textContent = current + 1;
            }
        }
        
        // Modal functions
        function openEditSubjectModal(id, name, description) {
            document.getElementById('edit_subject_id').value = id;
            document.getElementById('edit_subject_name').value = name;
            document.getElementById('edit_description').value = description || '';
            
            document.getElementById('editSubjectModal').classList.remove('hidden');
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).classList.add('hidden');
        }
        
        // Delete confirmation
        let deleteType = '';
        let deleteId = 0;
        let deleteName = '';
        
        function confirmDelete(type, id, name) {
            deleteType = type;
            deleteId = id;
            deleteName = name;
            
            const message = `Are you sure you want to delete the subject "${name}"? This action cannot be undone.`;
            document.getElementById('deleteMessage').textContent = message;
            document.getElementById('deleteModal').classList.remove('hidden');
        }
        
        function proceedDelete() {
            const formData = new FormData();
            formData.append('action', 'delete_' + deleteType);
            formData.append(deleteType + '_id', deleteId);
            
            fetch('ajax_subject.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showMessage(data.message, 'success');
                    // Remove from list
                    const element = document.getElementById(deleteType + '-' + deleteId);
                    if (element) {
                        element.remove();
                        
                        // Check if list is empty and show empty state
                        const subjectList = document.querySelector('.space-y-3.max-h-\\[400px\\]');
                        if (subjectList && subjectList.children.length === 0) {
                            showEmptyState('subject');
                        }
                        
                        // Update stats
                        const totalSubjects = document.querySelector('.stat-card.total h3');
                        const activeSubjects = document.querySelector('.stat-card.active h3');
                        
                        if (totalSubjects) {
                            const current = parseInt(totalSubjects.textContent);
                            totalSubjects.textContent = current - 1;
                        }
                        
                        if (activeSubjects) {
                            const current = parseInt(activeSubjects.textContent);
                            activeSubjects.textContent = current - 1;
                        }
                    }
                } else {
                    showMessage(data.message, 'error');
                }
            })
            .catch(error => {
                showMessage('Network error occurred: ' + error.message, 'error');
                console.error('Error:', error);
            });
            
            closeModal('deleteModal');
        }
        
        // Assignment deletion
        let assignmentId = 0;
        
        function confirmDeleteAssignment(id, subjectName, teacherName) {
            assignmentId = id;
            
            const message = `Are you sure you want to remove ${teacherName} from teaching ${subjectName}?`;
            document.getElementById('deleteAssignmentMessage').textContent = message;
            document.getElementById('deleteAssignmentModal').classList.remove('hidden');
        }
        
        function proceedDeleteAssignment() {
            const formData = new FormData();
            formData.append('action', 'delete_assignment');
            formData.append('assignment_id', assignmentId);
            
            fetch('ajax_subject.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showMessage(data.message, 'success');
                    // Remove from list
                    const element = document.getElementById('assignment-' + assignmentId);
                    if (element) {
                        element.remove();
                        
                        // Check if list is empty and show empty state
                        const assignmentList = document.querySelector('#view-tab .space-y-3');
                        if (assignmentList && assignmentList.children.length === 0) {
                            showEmptyState('assignment');
                        }
                        
                        // Update stats
                        const totalAssignments = document.querySelector('.stat-card.assignments h3');
                        if (totalAssignments) {
                            const current = parseInt(totalAssignments.textContent);
                            totalAssignments.textContent = current - 1;
                        }
                    }
                } else {
                    showMessage(data.message, 'error');
                }
            })
            .catch(error => {
                showMessage('Network error occurred: ' + error.message, 'error');
                console.error('Error:', error);
            });
            
            closeModal('deleteAssignmentModal');
        }
        
        function showEmptyState(type) {
            if (type === 'subject') {
                const subjectContainer = document.querySelector('#subject-tab .dashboard-card:nth-child(2)');
                const emptyState = document.createElement('div');
                emptyState.className = 'empty-state';
                emptyState.innerHTML = `
                    <i class="fas fa-inbox"></i>
                    <h3 class="text-lg font-medium text-gray-800 mb-2">No Subjects Found</h3>
                    <p class="text-gray-600 mb-4">Add your first subject to get started</p>
                    <button onclick="document.getElementById('subject_name').focus()" 
                            class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-4 py-2 rounded-lg font-medium flex items-center gap-2 mx-auto">
                        <i class="fas fa-plus"></i> Add Subject
                    </button>
                `;
                subjectContainer.appendChild(emptyState);
            } else if (type === 'assignment') {
                const assignmentContainer = document.querySelector('#view-tab .dashboard-card');
                const emptyState = document.createElement('div');
                emptyState.className = 'empty-state';
                emptyState.innerHTML = `
                    <i class="fas fa-users-slash"></i>
                    <h3 class="text-lg font-medium text-gray-800 mb-2">No Assignments Found</h3>
                    <p class="text-gray-600 mb-4">Assign teachers to subjects to manage course allocations</p>
                    <button onclick="openTab('assign-tab')" 
                            class="bg-gradient-to-r from-purple-600 to-pink-600 hover:from-purple-700 hover:to-pink-700 text-white px-4 py-2 rounded-lg font-medium flex items-center gap-2 mx-auto">
                        <i class="fas fa-link"></i> Assign Teachers
                    </button>
                `;
                assignmentContainer.appendChild(emptyState);
            }
        }
        
        // Close modals when clicking outside
        document.addEventListener('click', function(event) {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                if (event.target === modal) {
                    modal.classList.add('hidden');
                }
            });
        });
        
        // Close modals with Escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                const modals = document.querySelectorAll('.modal');
                modals.forEach(modal => {
                    if (!modal.classList.contains('hidden')) {
                        modal.classList.add('hidden');
                    }
                });
            }
        });
    </script>
</body>
</html>

<?php
include 'include/footer.php';
// Close database connection
mysqli_close($conn);
?>