<?php
// Set timezone
date_default_timezone_set('Africa/Lagos');
ob_start();

include 'include/header.php';
include '../config/conn.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$admin_id = $_SESSION['user_id'];
$admin_name = $_SESSION['user_name'];

// Fetch data for dropdowns and tables
$class_query = "SELECT c.*, u.full_name as teacher_name 
                FROM classes c 
                LEFT JOIN users u ON c.class_teacher_id = u.id AND u.role='teacher'
                WHERE c.status='active' 
                ORDER BY c.class_name";
$class_result = mysqli_query($conn, $class_query);

$teacher_query = "SELECT id, full_name 
                  FROM users 
                  WHERE status='active' AND role='teacher' 
                  ORDER BY full_name";
$teacher_result = mysqli_query($conn, $teacher_query);

$section_query = "SELECT s.*, c.class_name, u.full_name as teacher_name
                  FROM sections s 
                  LEFT JOIN classes c ON s.class_id = c.id 
                  LEFT JOIN users u ON s.section_teacher_id = u.id AND u.role='teacher'
                  WHERE s.status='active'
                  ORDER BY c.class_name, s.section_name";
$section_result = mysqli_query($conn, $section_query);

// Get classes for dropdown
$class_dropdown_query = "SELECT id, class_name 
                         FROM classes 
                         WHERE status='active' 
                         ORDER BY class_name";
$class_dropdown_result = mysqli_query($conn, $class_dropdown_query);

// Get statistics
$class_count = mysqli_num_rows($class_result);
$section_count = mysqli_num_rows($section_result);
mysqli_data_seek($class_result, 0);
mysqli_data_seek($section_result, 0);

ob_end_flush();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Class & Section Management - <?php echo $_SESSION['user_name'] ?? 'Administrator'; ?></title>
 <style>
/* Modal Overlay - Fixed to prevent auto-popup */
.modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.5);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 9999;
    animation: fadeIn 0.3s ease;
    /* Important: Ensure overlay captures clicks properly */
    pointer-events: auto;
}

/* Modal Content - Fixed to prevent click propagation */
.modal-content {
    background: white;
    border-radius: 12px;
    max-width: 90%;
    width: 500px;
    max-height: 90vh;
    overflow-y: auto;
    animation: slideUp 0.3s ease;
    /* Important: Prevent clicks inside content from closing modal */
    pointer-events: auto;
    position: relative;
}

/* Add a wrapper inside modal overlay to prevent issues */
.modal-wrapper {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
}

/* Ensure hidden class works properly */
.hidden {
    display: none !important;
    visibility: hidden !important;
    opacity: 0 !important;
}

/* Modal close button */
.modal-close-btn {
    background: none;
    border: none;
    cursor: pointer;
    padding: 8px;
    border-radius: 50%;
    transition: all 0.2s ease;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.modal-close-btn:hover {
    background: rgba(0, 0, 0, 0.05);
}

/* Modal cancel button */
.modal-cancel-btn {
    padding: 12px 24px;
    background: #f3f4f6;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    color: #374151;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s ease;
}

.modal-cancel-btn:hover {
    background: #e5e7eb;
}

/* Form validation styles */
.border-red-500 {
    border-color: #ef4444 !important;
}

.border-gray-300 {
    border-color: #d1d5db !important;
}

/* Message container */
#ajaxMessage {
    transition: all 0.3s ease;
    position: relative;
    z-index: 100;
}

#ajaxMessageContent {
    padding: 16px;
    border-radius: 8px;
    border-width: 1px;
}

/* Loading spinner */
.loading {
    display: inline-block;
    width: 20px;
    height: 20px;
    border: 3px solid rgba(255, 255, 255, 0.3);
    border-radius: 50%;
    border-top-color: #fff;
    animation: spin 1s ease-in-out infinite;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

/* Animation classes */
@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

@keyframes slideUp {
    from { 
        transform: translateY(20px); 
        opacity: 0; 
    }
    to { 
        transform: translateY(0); 
        opacity: 1; 
    }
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

/* Additional modal safety styles */
body.modal-open {
    overflow: hidden;
}

/* Prevent body scrolling when modal is open */
body:has(.modal-overlay:not(.hidden)) {
    overflow: hidden;
}

/* Modal backdrop blur effect */
.modal-overlay {
    backdrop-filter: blur(2px);
    -webkit-backdrop-filter: blur(2px);
}

/* Ensure modal is always on top */
.modal-overlay {
    z-index: 99999;
}

/* Fix for modal stacking context */
.modal-overlay > * {
    z-index: 99999;
}

/* Tab styles */
.tab-btn {
    padding: 12px 24px;
    font-weight: 500;
    border-bottom: 2px solid transparent;
    transition: all 0.3s ease;
    background: none;
    border: none;
    cursor: pointer;
}

.tab-btn.active {
    color: #3b82f6;
    border-bottom-color: #3b82f6;
}

.tab-btn:hover:not(.active) {
    color: #4b5563;
    border-bottom-color: #d1d5db;
}

/* Input field styles */
.input-field {
    width: 100%;
    padding: 12px 16px;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    transition: all 0.2s ease;
    font-size: 14px;
}

.input-field:focus {
    outline: none;
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

/* Action button styles */
.action-btn-edit {
    background: rgba(59, 130, 246, 0.1);
    color: #3b82f6;
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 0.875rem;
    font-weight: 500;
    transition: all 0.2s ease;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    border: none;
    cursor: pointer;
}

.action-btn-edit:hover {
    background: #3b82f6;
    color: white;
}

.action-btn-delete {
    background: rgba(239, 68, 68, 0.1);
    color: #ef4444;
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 0.875rem;
    font-weight: 500;
    transition: all 0.2s ease;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    border: none;
    cursor: pointer;
}

.action-btn-delete:hover {
    background: #ef4444;
    color: white;
}

/* Card styles */
.dashboard-card {
    background: white;
    border-radius: 12px;
    padding: 1.5rem;
    transition: all 0.3s ease;
    border: 1px solid #e5e7eb;
}

.stat-card {
    background: white;
    border-radius: 12px;
    padding: 1.5rem;
    position: relative;
    transition: all 0.3s ease;
    border-left: 4px solid;
    border: 1px solid #e5e7eb;
}

.class-card {
 background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
    border-radius: 12px;
    padding: 1.5rem;
    color: white;
    position: relative;
    overflow: hidden;
}

.section-card {
    background: white;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 1.5rem;
    transition: all 0.3s ease;
}
</style>
</head>
<body class="bg-gray-50">
<main class="main">
    <div class="container mx-auto px-2 py-2">
        <!-- Header Section -->
        <div class="mb-8">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div>
                    <h1 class="text-2xl md:text-3xl font-bold text-gray-800 gradient-text">Class & Section Management</h1>
                    <p class="text-gray-600 mt-1">Organize and manage academic classes and sections</p>
                </div>
                <div class="flex items-center gap-4">
                    <div class="text-right hidden md:block">
                        <p class="text-sm text-gray-600"><?php echo date('l, F j, Y'); ?></p>
                        <p class="text-sm text-gray-600 font-medium" id="current-time"><?php echo date('H:i:s'); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stats Overview -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
            <div class="stat-card classes">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-2xl font-bold text-gray-800"><?php echo $class_count; ?></h3>
                        <p class="text-gray-600 text-sm mt-1">Active Classes</p>
                    </div>
                    <div class="stat-icon classes">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-t border-gray-100">
                    <div class="text-sm text-blue-600 flex items-center gap-1">
                        <i class="fas fa-sync-alt"></i>
                        <span>Educational units</span>
                    </div>
                </div>
            </div>
            
            <div class="stat-card sections">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-2xl font-bold text-gray-800"><?php echo $section_count; ?></h3>
                        <p class="text-gray-600 text-sm mt-1">Active Sections</p>
                    </div>
                    <div class="stat-icon sections">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-t border-gray-100">
                    <div class="text-sm text-green-600 flex items-center gap-1">
                        <i class="fas fa-layer-group"></i>
                        <span>Student groups</span>
                    </div>
                </div>
            </div>
            
            <?php
            // Get teacher count
            $teacher_count_query = "SELECT COUNT(*) as count FROM users WHERE role='teacher' AND status='active'";
            $teacher_count_result = mysqli_query($conn, $teacher_count_query);
            $teacher_count = mysqli_fetch_assoc($teacher_count_result)['count'] ?? 0;
            ?>
            <div class="stat-card teachers">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-2xl font-bold text-gray-800"><?php echo $teacher_count; ?></h3>
                        <p class="text-gray-600 text-sm mt-1">Active Teachers</p>
                    </div>
                    <div class="stat-icon teachers">
                        <i class="fas fa-user-tie"></i>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-t border-gray-100">
                    <div class="text-sm text-purple-600 flex items-center gap-1">
                        <i class="fas fa-chalkboard"></i>
                        <span>Teaching staff</span>
                    </div>
                </div>
            </div>
            
            <?php
            // Get total capacity
            $capacity_query = "SELECT SUM(capacity) as total FROM sections WHERE status='active'";
            $capacity_result = mysqli_query($conn, $capacity_query);
            $total_capacity = mysqli_fetch_assoc($capacity_result)['total'] ?? 0;
            ?>
            <div class="stat-card capacity">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-2xl font-bold text-gray-800"><?php echo number_format($total_capacity); ?></h3>
                        <p class="text-gray-600 text-sm mt-1">Total Capacity</p>
                    </div>
                    <div class="stat-icon capacity">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-t border-gray-100">
                    <div class="text-sm text-yellow-600 flex items-center gap-1">
                        <i class="fas fa-chart-line"></i>
                        <span>Max students</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- AJAX Messages Container -->
        <div id="ajaxMessage" class="hidden mb-6">
            <div id="ajaxMessageContent" class="p-4"></div>
        </div>

        <!-- Main Content Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
            <!-- Left Column - Forms and Quick Actions -->
            <div class="lg:col-span-1 space-y-6">
                <!-- Quick Actions -->
                <div class="dashboard-card">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-bolt text-blue-600"></i>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-800">Quick Actions</h3>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-3">
                        <button onclick="openTab('classes-tab')" 
                                class="quick-action-card group text-left cursor-pointer">
                            <div class="w-10 h-10 bg-blue-50 rounded-lg flex items-center justify-center mb-3 group-hover:bg-blue-100 transition-colors">
                                <i class="fas fa-chalkboard-teacher text-blue-600 text-lg"></i>
                            </div>
                            <p class="text-sm font-medium text-gray-800">Manage Classes</p>
                        </button>
                        
                        <button onclick="openTab('sections-tab')" 
                                class="quick-action-card group text-left cursor-pointer">
                            <div class="w-10 h-10 bg-green-50 rounded-lg flex items-center justify-center mb-3 group-hover:bg-green-100 transition-colors">
                                <i class="fas fa-users text-green-600 text-lg"></i>
                            </div>
                            <p class="text-sm font-medium text-gray-800">Manage Sections</p>
                        </button>
                        
                        <a href="teachers" 
                           class="quick-action-card group">
                            <div class="w-10 h-10 bg-purple-50 rounded-lg flex items-center justify-center mb-3 group-hover:bg-purple-100 transition-colors">
                                <i class="fas fa-user-tie text-purple-600 text-lg"></i>
                            </div>
                            <p class="text-sm font-medium text-gray-800">Teacher Management</p>
                        </a>
                        
                        <a href="student_table" 
                           class="quick-action-card group">
                            <div class="w-10 h-10 bg-orange-50 rounded-lg flex items-center justify-center mb-3 group-hover:bg-orange-100 transition-colors">
                                <i class="fas fa-user-graduate text-orange-600 text-lg"></i>
                            </div>
                            <p class="text-sm font-medium text-gray-800">Student Management</p>
                        </a>
                    </div>
                </div>

                <!-- Add Class Form -->
                <div class="dashboard-card">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 bg-gradient-to-r from-blue-500 to-indigo-600 rounded-lg flex items-center justify-center">
                            <i class="fas fa-plus-circle text-white"></i>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-800">Add New Class</h3>
                    </div>
                    
                    <form id="classForm" method="POST" class="space-y-4">
                        <div>
                            <label for="class_name" class="block text-sm font-medium text-gray-700 mb-2">
                                Class Name <span class="text-red-500">*</span>
                            </label>
                            <input type="text" id="class_name" name="class_name" required 
                                   placeholder="e.g., Grade 1, Primary 1"
                                   class="input-field">
                        </div>
                        
                        <div>
                            <button type="submit" id="addClassBtn"
                                    class="w-full bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white py-3 px-4 rounded-lg font-medium flex items-center justify-center gap-2 shadow-lg hover:shadow-xl transition-all">
                                <i class="fas fa-plus-circle"></i> Add Class
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Add Section Form -->
                <div class="dashboard-card">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 bg-gradient-to-r from-green-500 to-emerald-600 rounded-lg flex items-center justify-center">
                            <i class="fas fa-plus-circle text-white"></i>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-800">Add New Section</h3>
                    </div>
                    
                    <form id="sectionForm" method="POST" class="space-y-4">
                        <div>
                            <label for="section_name" class="block text-sm font-medium text-gray-700 mb-2">
                                Section Name <span class="text-red-500">*</span>
                            </label>
                            <input type="text" id="section_name" name="section_name" required 
                                   placeholder="e.g., A, B, Morning"
                                   class="input-field">
                        </div>
                        
                        <div>
                            <label for="class_id" class="block text-sm font-medium text-gray-700 mb-2">
                                Class <span class="text-red-500">*</span>
                            </label>
                            <select id="class_id" name="class_id" required class="input-field">
                                <option value="">Select Class</option>
                                <?php while($class = mysqli_fetch_assoc($class_dropdown_result)): ?>
                                    <option value="<?php echo $class['id']; ?>">
                                        <?php echo htmlspecialchars($class['class_name']); ?>
                                    </option>
                                <?php endwhile; ?>
                                <?php mysqli_data_seek($class_dropdown_result, 0); ?>
                            </select>
                        </div>
                        
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label for="capacity" class="block text-sm font-medium text-gray-700 mb-2">
                                    Capacity <span class="text-red-500">*</span>
                                </label>
                                <input type="number" id="capacity" name="capacity" required 
                                       min="1" max="100" placeholder="Max"
                                       class="input-field">
                            </div>
                            
                            <div>
                                <label for="room_number" class="block text-sm font-medium text-gray-700 mb-2">
                                    Room Number
                                </label>
                                <input type="text" id="room_number" name="room_number" 
                                       placeholder="Optional"
                                       class="input-field">
                            </div>
                        </div>
                        
                        <div>
                            <label for="section_teacher_id" class="block text-sm font-medium text-gray-700 mb-2">
                                Section Teacher
                            </label>
                            <select id="section_teacher_id" name="section_teacher_id" class="input-field">
                                <option value="">Select Teacher (Optional)</option>
                                <?php 
                                $teacher_section_result = mysqli_query($conn, $teacher_query);
                                while($teacher = mysqli_fetch_assoc($teacher_section_result)): ?>
                                    <option value="<?php echo $teacher['id']; ?>">
                                        <?php echo htmlspecialchars($teacher['full_name']); ?>
                                    </option>
                                <?php endwhile; ?>
                                <?php mysqli_data_seek($teacher_section_result, 0); ?>
                            </select>
                        </div>
                        
                        <div>
                            <button type="submit" id="addSectionBtn"
                                    class="w-full bg-gradient-to-r from-blue-600 to-blue-600 hover:from-blue-700 hover:to-emerald-700 text-white py-3 px-4 rounded-lg font-medium flex items-center justify-center gap-2 shadow-lg hover:shadow-xl transition-all">
                                <i class="fas fa-plus-circle"></i> Add Section
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Right Column - Data Display -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Tab Navigation -->
                <div class="bg-white rounded-lg border border-gray-200">
                    <div class="flex border-b border-gray-200">
                        <button id="classes-tab-btn" class="tab-btn active px-6 py-4">
                            <i class="fas fa-chalkboard-teacher mr-2"></i> Classes
                        </button>
                        <button id="sections-tab-btn" class="tab-btn px-6 py-4">
                            <i class="fas fa-users mr-2"></i> Sections
                        </button>
                    </div>

                    <!-- Tab Content -->
                    <div class="p-6">
                        <!-- Classes Tab -->
                        <div id="classes-tab" class="tab-content active">
                            <div class="flex justify-between items-center mb-6">
                                <h3 class="text-xl font-bold text-gray-800">All Classes</h3>
                                <span class="text-sm text-gray-500 bg-gray-100 px-3 py-1 rounded-full">
                                    <?php echo $class_count; ?> classes
                                </span>
                            </div>
                            
                            <?php if (mysqli_num_rows($class_result) > 0): ?>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <?php while($class = mysqli_fetch_assoc($class_result)): ?>
                                        <div class="class-card animate-fade-in-up">
                                            <div class="relative z-10">
                                                <div class="flex justify-between items-start mb-4">
                                                    <div>
                                                        <h4 class="text-xl font-bold text-white mb-1"><?php echo htmlspecialchars($class['class_name']); ?></h4>
                                                        <div class="flex items-center gap-2">
                                                            <span class="px-2 py-1 bg-white/20 text-white rounded-full text-xs">
                                                                Active
                                                            </span>
                                                            <?php if ($class['teacher_name']): ?>
                                                                <span class="px-2 py-1 bg-white/20 text-white rounded-full text-xs">
                                                                    <i class="fas fa-user-tie mr-1"></i> <?php echo htmlspecialchars($class['teacher_name']); ?>
                                                                </span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                    <div class="flex gap-2">
                                                        <button onclick="openEditClassModal(<?php echo $class['id']; ?>, '<?php echo htmlspecialchars(addslashes($class['class_name'])); ?>')" 
                                                                class="action-btn-edit p-2 rounded-lg hover:bg-white/20">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <button onclick="confirmDelete('class', <?php echo $class['id']; ?>, '<?php echo htmlspecialchars(addslashes($class['class_name'])); ?>')" 
                                                                class="action-btn-delete p-2 rounded-lg hover:bg-white/20">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                                
                                                <?php
                                                // Get sections for this class
                                                $class_sections_query = "SELECT COUNT(*) as section_count, SUM(capacity) as total_capacity 
                                                                        FROM sections 
                                                                        WHERE class_id = {$class['id']} AND status='active'";
                                                $class_sections_result = mysqli_query($conn, $class_sections_query);
                                                $class_stats = mysqli_fetch_assoc($class_sections_result);
                                                ?>
                                                <div class="grid grid-cols-2 gap-4 mt-4">
                                                    <div class="bg-white/10 p-3 rounded-lg">
                                                        <p class="text-xs text-white/80 mb-1">Sections</p>
                                                        <p class="text-lg font-bold text-white"><?php echo $class_stats['section_count'] ?? 0; ?></p>
                                                    </div>
                                                    <div class="bg-white/10 p-3 rounded-lg">
                                                        <p class="text-xs text-white/80 mb-1">Capacity</p>
                                                        <p class="text-lg font-bold text-white"><?php echo $class_stats['total_capacity'] ?? 0; ?></p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                            <?php else: ?>
                                <div class="no-data">
                                    <div class="no-data-icon">
                                        <i class="fas fa-chalkboard-teacher"></i>
                                    </div>
                                    <h4 class="text-lg font-medium text-gray-600 mb-2">No Classes Found</h4>
                                    <p class="text-gray-500">Start by adding your first class using the form.</p>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Sections Tab -->
                        <div id="sections-tab" class="tab-content hidden">
                            <div class="flex justify-between items-center mb-6">
                                <h3 class="text-xl font-bold text-gray-800">All Sections</h3>
                                <span class="text-sm text-gray-500 bg-gray-100 px-3 py-1 rounded-full">
                                    <?php echo $section_count; ?> sections
                                </span>
                            </div>
                            
                            <?php if (mysqli_num_rows($section_result) > 0): ?>
                                <div class="grid grid-cols-1 gap-4">
                                    <?php while($section = mysqli_fetch_assoc($section_result)): ?>
                                        <div class="section-card animate-fade-in-up">
                                            <div class="flex justify-between items-start mb-4">
                                                <div class="flex-1">
                                                    <div class="flex items-center gap-3 mb-2">
                                                        <div class="w-12 h-12 bg-gradient-to-r from-green-500 to-emerald-600 rounded-lg flex items-center justify-center">
                                                            <i class="fas fa-users text-white"></i>
                                                        </div>
                                                        <div>
                                                            <h4 class="text-lg font-semibold text-gray-800"><?php echo htmlspecialchars($section['section_name']); ?></h4>
                                                            <p class="text-sm text-gray-600">
                                                                Class: <span class="font-medium"><?php echo htmlspecialchars($section['class_name']); ?></span>
                                                            </p>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="grid grid-cols-3 gap-3 mt-4">
                                                        <div class="bg-gray-50 p-3 rounded-lg">
                                                            <p class="text-xs text-gray-500 mb-1">Capacity</p>
                                                            <p class="text-sm font-semibold text-gray-800"><?php echo htmlspecialchars($section['capacity']); ?> students</p>
                                                        </div>
                                                        <div class="bg-gray-50 p-3 rounded-lg">
                                                            <p class="text-xs text-gray-500 mb-1">Room Number</p>
                                                            <p class="text-sm font-semibold text-gray-800"><?php echo htmlspecialchars($section['room_number'] ?? 'N/A'); ?></p>
                                                        </div>
                                                        <div class="bg-gray-50 p-3 rounded-lg">
                                                            <p class="text-xs text-gray-500 mb-1">Section Teacher</p>
                                                            <p class="text-sm font-semibold text-gray-800"><?php echo htmlspecialchars($section['teacher_name'] ?? 'Not Assigned'); ?></p>
                                                        </div>
                                                    </div>
                                                </div>
                                                
                                                <div class="flex gap-2 ml-4">
                                                    <button onclick="openEditSectionModal(<?php echo $section['id']; ?>, '<?php echo htmlspecialchars(addslashes($section['section_name'])); ?>', <?php echo $section['class_id']; ?>, <?php echo $section['capacity']; ?>, '<?php echo htmlspecialchars(addslashes($section['room_number'] ?? '')); ?>', <?php echo $section['section_teacher_id'] ? $section['section_teacher_id'] : 'null'; ?>)" 
                                                            class="action-btn-edit px-4 py-2">
                                                        <i class="fas fa-edit mr-1"></i> Edit
                                                    </button>
                                                    <button onclick="confirmDelete('section', <?php echo $section['id']; ?>, '<?php echo htmlspecialchars(addslashes($section['section_name'])); ?>')" 
                                                            class="action-btn-delete px-4 py-2">
                                                        <i class="fas fa-trash mr-1"></i> Delete
                                                    </button>
                                                </div>
                                            </div>
                                            
                                            <div class="flex items-center justify-between mt-4 pt-4 border-t border-gray-100">
                                                <div class="text-xs text-gray-500">
                                                    <i class="fas fa-calendar-alt mr-1"></i>
                                                    Last updated: <?php echo date('M j, Y', strtotime($section['updated_at'] ?? $section['created_at'])); ?>
                                                </div>
                                                <span class="px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs">
                                                    Active
                                                </span>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                            <?php else: ?>
                                <div class="no-data">
                                    <div class="no-data-icon">
                                        <i class="fas fa-users"></i>
                                    </div>
                                    <h4 class="text-lg font-medium text-gray-600 mb-2">No Sections Found</h4>
                                    <p class="text-gray-500">Start by adding your first section using the form.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Info Panel -->
                <div class="dashboard-card">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-info-circle text-purple-600"></i>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-800">How to Organize</h3>
                    </div>
                    
                    <div class="space-y-3">
                        <div class="flex items-start gap-2">
                            <div class="w-6 h-6 bg-blue-100 rounded-full flex items-center justify-center flex-shrink-0 mt-1">
                                <span class="text-blue-600 text-sm font-bold">1</span>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-800">Create Classes First</p>
                                <p class="text-xs text-gray-600">Start by adding classes (e.g., Grade 1, Grade 2)</p>
                            </div>
                        </div>
                        
                        <div class="flex items-start gap-2">
                            <div class="w-6 h-6 bg-blue-100 rounded-full flex items-center justify-center flex-shrink-0 mt-1">
                                <span class="text-blue-600 text-sm font-bold">2</span>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-800">Add Sections to Classes</p>
                                <p class="text-xs text-gray-600">Create sections (A, B, etc.) within each class</p>
                            </div>
                        </div>
                        
                        <div class="flex items-start gap-2">
                            <div class="w-6 h-6 bg-blue-100 rounded-full flex items-center justify-center flex-shrink-0 mt-1">
                                <span class="text-blue-600 text-sm font-bold">3</span>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-800">Assign Teachers</p>
                                <p class="text-xs text-gray-600">Optional: Assign teachers to specific sections</p>
                            </div>
                        </div>
                        
                        <div class="flex items-start gap-2">
                            <div class="w-6 h-6 bg-blue-100 rounded-full flex items-center justify-center flex-shrink-0 mt-1">
                                <span class="text-blue-600 text-sm font-bold">4</span>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-800">Set Capacities</p>
                                <p class="text-xs text-gray-600">Define maximum students per section for planning</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Edit Class Modal -->
<div id="editClassModal" class="modal-overlay hidden">
    <div class="modal-content">
        <div class="border-b border-gray-200 px-6 py-4">
            <div class="flex justify-between items-center">
                <h3 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                    <i class="fas fa-edit text-blue-500"></i>
                    Edit Class
                </h3>
                <button onclick="closeModal('editClassModal')" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
        <form method="POST" id="editClassForm" class="px-6 py-4 space-y-4">
            <input type="hidden" name="class_id" id="edit_class_id">
            
            <div>
                <label for="edit_class_name" class="block text-sm font-medium text-gray-700 mb-2">Class Name <span class="text-red-500">*</span></label>
                <input type="text" id="edit_class_name" name="class_name" required
                       class="input-field">
            </div>
            
            <div class="pt-4">
                <button type="submit" id="updateClassBtn"
                        class="w-full bg-gradient-to-r from-blue-600 to-blue-600 hover:from-blue-700 hover:to-indigo-700 text-white py-3 px-4 rounded-lg font-medium flex items-center justify-center gap-2 shadow-lg hover:shadow-xl transition-all">
                    <i class="fas fa-save"></i> Update Class
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Section Modal -->
<div id="editSectionModal" class="modal-overlay hidden">
    <div class="modal-content">
        <div class="border-b border-gray-200 px-6 py-4">
            <div class="flex justify-between items-center">
                <h3 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                    <i class="fas fa-edit text-green-500"></i>
                    Edit Section
                </h3>
                <button onclick="closeModal('editSectionModal')" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
        <form method="POST" id="editSectionForm" class="px-6 py-4 space-y-4">
            <input type="hidden" name="section_id" id="edit_section_id">
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="edit_section_name" class="block text-sm font-medium text-gray-700 mb-2">Section Name <span class="text-red-500">*</span></label>
                    <input type="text" id="edit_section_name" name="section_name" required
                           class="input-field">
                </div>
                
                <div>
                    <label for="edit_section_class_id" class="block text-sm font-medium text-gray-700 mb-2">Class <span class="text-red-500">*</span></label>
                    <select id="edit_section_class_id" name="class_id" required class="input-field">
                        <option value="">Select Class</option>
                        <?php 
                        $class_modal_result = mysqli_query($conn, $class_dropdown_query);
                        while($class = mysqli_fetch_assoc($class_modal_result)): ?>
                            <option value="<?php echo $class['id']; ?>">
                                <?php echo htmlspecialchars($class['class_name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="edit_capacity" class="block text-sm font-medium text-gray-700 mb-2">Capacity <span class="text-red-500">*</span></label>
                    <input type="number" id="edit_capacity" name="capacity" required min="1" max="100"
                           class="input-field">
                </div>
                
                <div>
                    <label for="edit_room_number" class="block text-sm font-medium text-gray-700 mb-2">Room Number</label>
                    <input type="text" id="edit_room_number" name="room_number"
                           class="input-field">
                </div>
            </div>
            
            <div>
                <label for="edit_section_teacher_id" class="block text-sm font-medium text-gray-700 mb-2">Section Teacher</label>
                <select id="edit_section_teacher_id" name="section_teacher_id" class="input-field">
                    <option value="">Select Section Teacher (Optional)</option>
                    <?php 
                    $teacher_modal_result = mysqli_query($conn, $teacher_query);
                    while($teacher = mysqli_fetch_assoc($teacher_modal_result)): ?>
                        <option value="<?php echo $teacher['id']; ?>">
                            <?php echo htmlspecialchars($teacher['full_name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="pt-4">
                <button type="submit" id="updateSectionBtn"
                        class="w-full bg-gradient-to-r from-blue-600 to-blue-600 hover:from-green-700 hover:to-emerald-700 text-white py-3 px-4 rounded-lg font-medium flex items-center justify-center gap-2 shadow-lg hover:shadow-xl transition-all">
                    <i class="fas fa-save"></i> Update Section
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="modal-overlay hidden">
    <div class="modal-content">
        <div class="border-b border-gray-200 px-6 py-4">
            <div class="flex justify-between items-center">
                <h3 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                    <i class="fas fa-exclamation-triangle text-red-500"></i>
                    Confirm Delete
                </h3>
                <button onclick="closeModal('deleteModal')" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
        <div class="px-6 py-4">
            <div class="text-center mb-6">
                <div class="w-16 h-16 bg-red-50 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-trash text-red-500 text-2xl"></i>
                </div>
                <p id="deleteMessage" class="text-gray-600 mb-6"></p>
            </div>
            
            <div class="flex gap-3">
                <button onclick="closeModal('deleteModal')" 
                        class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-800 py-3 px-4 rounded-lg font-medium transition-colors">
                    Cancel
                </button>
                <button onclick="proceedDelete()" 
                        class="flex-1 bg-red-600 hover:bg-red-700 text-white py-3 px-4 rounded-lg font-medium transition-colors">
                    Delete
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
// ==================================================
// CLASS & SECTION MANAGEMENT JAVASCRIPT
// ==================================================

$(document).ready(function() {
    console.log('Class & Section management system initialized');
    
    // Update time every second
    updateCurrentTime();
    setInterval(updateCurrentTime, 1000);
    
    // Initialize animation for cards
    animateCards();
    
    // Initialize tabs
    initializeTabs();
    
    // Initialize modal event handlers
    initializeModalHandlers();
});

// Update current time
function updateCurrentTime() {
    const now = new Date();
    const timeString = now.toLocaleTimeString('en-US', { 
        hour12: false,
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit'
    });
    $('#current-time').text(timeString);
}

// Initialize tabs
function initializeTabs() {
    // Add click events to tab buttons
    $('#classes-tab-btn').on('click', function() {
        openTab('classes-tab');
    });
    
    $('#sections-tab-btn').on('click', function() {
        openTab('sections-tab');
    });
}

// Initialize modal event handlers
function initializeModalHandlers() {
    // Prevent clicks inside modal content from closing modal
    $('.modal-content').on('click', function(e) {
        e.stopPropagation();
    });
    
    // Add click handlers for all modal close buttons
    $('.modal-close-btn').on('click', function(e) {
        e.preventDefault();
        $(this).closest('.modal-overlay').addClass('hidden');
    });
    
    // Add handlers for modal cancel buttons
    $('.modal-cancel-btn').on('click', function(e) {
        e.preventDefault();
        $(this).closest('.modal-overlay').addClass('hidden');
    });
}

// Tab navigation
function openTab(tabId) {
    console.log('Opening tab:', tabId);
    
    // Update tab buttons
    $('.tab-btn').removeClass('active');
    $('#' + tabId + '-btn').addClass('active');
    
    // Update tab content
    $('.tab-content').addClass('hidden').removeClass('active');
    $('#' + tabId).removeClass('hidden').addClass('active');
}

// Show message function
function showMessage(message, type = 'success') {
    const messageContainer = $('#ajaxMessage');
    const messageContent = $('#ajaxMessageContent');
    
    messageContainer.removeClass('hidden');
    
    // Set message content and style
    const icon = type === 'success' ? '<i class="fas fa-check-circle mr-2"></i>' : '<i class="fas fa-exclamation-circle mr-2"></i>';
    messageContent.html(`<div class="flex items-center">${icon}${message}</div>`);
    
    if (type === 'success') {
        messageContent.removeClass('bg-red-50 border-red-200 text-red-800')
                      .addClass('bg-green-50 border border-green-200 text-green-800 rounded-lg');
    } else {
        messageContent.removeClass('bg-green-50 border-green-200 text-green-800')
                      .addClass('bg-red-50 border border-red-200 text-red-800 rounded-lg');
    }
    
    // Auto-hide after 5 seconds
    setTimeout(() => {
        messageContainer.addClass('hidden');
    }, 5000);
}

// Animate cards
function animateCards() {
    const cards = $('.class-card, .section-card');
    cards.each((index, card) => {
        $(card).css('animation-delay', `${index * 0.1}s`);
        $(card).addClass('animate-fade-in-up');
    });
}

// Add Class Form Submission
$('#classForm').on('submit', function(e) {
    e.preventDefault();
    console.log('Adding class...');
    
    const submitBtn = $('#addClassBtn');
    const originalText = submitBtn.html();
    
    // Show loading state
    submitBtn.html('<span class="loading mr-2"></span> Adding...').prop('disabled', true);
    
    const formData = new FormData(this);
    formData.append('action', 'add_class');
    
    $.ajax({
        url: 'ajax_class.php',
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        dataType: 'json',
        success: function(response) {
            console.log('Response:', response);
            if (response.success) {
                showMessage(response.message, 'success');
                // Reset form
                $('#classForm')[0].reset();
                // Reload page to show new class
                setTimeout(() => {
                    location.reload();
                }, 1500);
            } else {
                showMessage(response.message, 'error');
            }
        },
        error: function(xhr, status, error) {
            console.error('Error:', error);
            showMessage('Network error occurred. Please try again.', 'error');
        },
        complete: function() {
            // Restore button state
            submitBtn.html(originalText).prop('disabled', false);
        }
    });
});

// Add Section Form Submission
$('#sectionForm').on('submit', function(e) {
    e.preventDefault();
    console.log('Adding section...');
    
    const submitBtn = $('#addSectionBtn');
    const originalText = submitBtn.html();
    
    // Show loading state
    submitBtn.html('<span class="loading mr-2"></span> Adding...').prop('disabled', true);
    
    const formData = new FormData(this);
    formData.append('action', 'add_section');
    
    $.ajax({
        url: 'ajax_class.php',
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        dataType: 'json',
        success: function(response) {
            console.log('Response:', response);
            if (response.success) {
                showMessage(response.message, 'success');
                // Reset form
                $('#sectionForm')[0].reset();
                // Reload page to show new section
                setTimeout(() => {
                    location.reload();
                }, 1500);
            } else {
                showMessage(response.message, 'error');
            }
        },
        error: function(xhr, status, error) {
            console.error('Error:', error);
            showMessage('Network error occurred. Please try again.', 'error');
        },
        complete: function() {
            // Restore button state
            submitBtn.html(originalText).prop('disabled', false);
        }
    });
});

// Edit Class Form Submission
$('#editClassForm').on('submit', function(e) {
    e.preventDefault();
    console.log('Updating class...');
    
    const submitBtn = $('#updateClassBtn');
    const originalText = submitBtn.html();
    
    // Show loading state
    submitBtn.html('<span class="loading mr-2"></span> Updating...').prop('disabled', true);
    
    const formData = new FormData(this);
    formData.append('action', 'edit_class');
    
    $.ajax({
        url: 'ajax_class.php',
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        dataType: 'json',
        success: function(response) {
            console.log('Response:', response);
            if (response.success) {
                showMessage(response.message, 'success');
                closeModal('editClassModal');
                // Reload page to show updated class
                setTimeout(() => {
                    location.reload();
                }, 1500);
            } else {
                showMessage(response.message, 'error');
            }
        },
        error: function(xhr, status, error) {
            console.error('Error:', error);
            showMessage('Network error occurred. Please try again.', 'error');
        },
        complete: function() {
            // Restore button state
            submitBtn.html(originalText).prop('disabled', false);
        }
    });
});

// Edit Section Form Submission
$('#editSectionForm').on('submit', function(e) {
    e.preventDefault();
    console.log('Updating section...');
    
    const submitBtn = $('#updateSectionBtn');
    const originalText = submitBtn.html();
    
    // Show loading state
    submitBtn.html('<span class="loading mr-2"></span> Updating...').prop('disabled', true);
    
    const formData = new FormData(this);
    formData.append('action', 'edit_section');
    
    $.ajax({
        url: 'ajax_class.php',
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        dataType: 'json',
        success: function(response) {
            console.log('Response:', response);
            if (response.success) {
                showMessage(response.message, 'success');
                closeModal('editSectionModal');
                // Reload page to show updated section
                setTimeout(() => {
                    location.reload();
                }, 1500);
            } else {
                showMessage(response.message, 'error');
            }
        },
        error: function(xhr, status, error) {
            console.error('Error:', error);
            showMessage('Network error occurred. Please try again.', 'error');
        },
        complete: function() {
            // Restore button state
            submitBtn.html(originalText).prop('disabled', false);
        }
    });
});

// Modal functions
function openEditClassModal(id, name) {
    console.log('Opening edit class modal:', id, name);
    $('#edit_class_id').val(id);
    $('#edit_class_name').val(name);
    $('#editClassModal').removeClass('hidden');
}

function openEditSectionModal(id, name, classId, capacity, roomNumber, teacherId) {
    console.log('Opening edit section modal:', id, name, classId, capacity, roomNumber, teacherId);
    $('#edit_section_id').val(id);
    $('#edit_section_name').val(name);
    $('#edit_section_class_id').val(classId);
    $('#edit_capacity').val(capacity);
    $('#edit_room_number').val(roomNumber || '');
    
    // Set the teacher if available
    if (teacherId && teacherId !== 'null') {
        $('#edit_section_teacher_id').val(teacherId);
    } else {
        $('#edit_section_teacher_id').val('');
    }
    
    $('#editSectionModal').removeClass('hidden');
}

function closeModal(modalId) {
    $('#' + modalId).addClass('hidden');
}

// Delete confirmation
let deleteType = '';
let deleteId = 0;
let deleteName = '';

function confirmDelete(type, id, name) {
    console.log('Confirming delete:', type, id, name);
    deleteType = type;
    deleteId = id;
    deleteName = name;
    
    const message = `Are you sure you want to delete ${type} "${name}"? This action cannot be undone.`;
    $('#deleteMessage').text(message);
    $('#deleteModal').removeClass('hidden');
}

function proceedDelete() {
    console.log('Proceeding with delete:', deleteType, deleteId);
    
    const formData = new FormData();
    formData.append('action', 'delete_' + deleteType);
    formData.append(deleteType + '_id', deleteId);
    
    $.ajax({
        url: 'ajax_class.php',
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                showMessage(response.message, 'success');
                // Reload page to reflect changes
                setTimeout(() => {
                    location.reload();
                }, 1500);
            } else {
                showMessage(response.message, 'error');
            }
        },
        error: function(xhr, status, error) {
            console.error('Error:', error);
            showMessage('Network error occurred. Please try again.', 'error');
        }
    });
    
    closeModal('deleteModal');
}

// FIXED: Close modals when clicking outside - More precise version
$(document).on('click', function(event) {
    // Only close if clicking directly on modal overlay background (not children)
    if ($(event.target).hasClass('modal-overlay')) {
        console.log('Closing modal via outside click');
        $(event.target).addClass('hidden');
    }
});

// Close modals with Escape key
$(document).on('keydown', function(e) {
    if (e.key === 'Escape') {
        console.log('Closing all modals via Escape key');
        $('.modal-overlay').addClass('hidden');
    }
});

// Form validation
$('form').on('submit', function(e) {
    const requiredFields = $(this).find('[required]');
    let valid = true;
    
    requiredFields.each(function() {
        if (!$(this).val().trim()) {
            valid = false;
            $(this).addClass('border-red-500');
            $(this).removeClass('border-gray-300');
        } else {
            $(this).removeClass('border-red-500');
            $(this).addClass('border-gray-300');
        }
    });
    
    if (!valid) {
        e.preventDefault();
        showMessage('Please fill in all required fields', 'error');
    }
});

// Keyboard shortcuts
$(document).on('keydown', function(e) {
    // Ctrl + C to focus on class form
    if (e.ctrlKey && e.key === 'c') {
        e.preventDefault();
        $('#class_name').focus();
    }
    
    // Ctrl + S to focus on section form
    if (e.ctrlKey && e.key === 's') {
        e.preventDefault();
        $('#section_name').focus();
    }
});

// Prevent form submission on Enter key in modal forms
$('.modal-content form').on('keydown', function(e) {
    if (e.key === 'Enter' && e.target.type !== 'textarea') {
        e.preventDefault();
    }
});
</script>
</body>
</html>

<?php
include 'include/footer.php';
mysqli_close($conn);
?>