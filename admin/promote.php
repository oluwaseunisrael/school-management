<?php
ob_start();
include 'include/header.php';
include '../config/conn.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Handle promotion action
if (isset($_POST['promote_students'])) {
    $current_class = mysqli_real_escape_string($conn, $_POST['current_class']);
    $current_section = mysqli_real_escape_string($conn, $_POST['current_section']);
    $target_class = mysqli_real_escape_string($conn, $_POST['target_class']);
    $target_section = mysqli_real_escape_string($conn, $_POST['target_section']);
    
    if (isset($_POST['student_ids']) && is_array($_POST['student_ids']) && !empty($_POST['student_ids'])) {
        $student_ids = array_map(function($id) use ($conn) {
            return mysqli_real_escape_string($conn, $id);
        }, $_POST['student_ids']);
        
        $ids_string = "'" . implode("','", $student_ids) . "'";
        
        // Update students with new class and section
        $update_query = "UPDATE students SET class = '$target_class', section = '$target_section' 
                         WHERE id IN ($ids_string) AND class = '$current_class' AND section = '$current_section'";
        
        if (mysqli_query($conn, $update_query)) {
            $affected_rows = mysqli_affected_rows($conn);
            $success_message = "Successfully promoted $affected_rows student(s) to new class!";
        } else {
            $error_message = "Error promoting students: " . mysqli_error($conn);
        }
    } else {
        $error_message = "Please select at least one student to promote.";
    }
}

// Fetch all active classes
$classes_query = "SELECT id, class_name FROM classes WHERE status = 'active' ORDER BY class_name";
$classes_result = mysqli_query($conn, $classes_query);

// Get current filter values from request
$current_class_filter = isset($_GET['class_filter']) ? mysqli_real_escape_string($conn, $_GET['class_filter']) : '';
$current_section_filter = isset($_GET['section_filter']) ? mysqli_real_escape_string($conn, $_GET['section_filter']) : '';

ob_end_flush();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Promotion - <?php echo $_SESSION['user_name'] ?? 'Administrator'; ?></title>
    
    <style>
        .dashboard-card {
            background: white;
            border-radius: 12px;
          
            padding: 1.5rem;
            transition: all 0.3s ease;
        }
 
        
        .stat-card {
            background: white;
            border-radius: 12px;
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
        .stat-card.selected { border-left-color: #10b981; }
        .stat-card.promoted { border-left-color: #8b5cf6; }
        .stat-card.ready { border-left-color: #f59e0b; }
        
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
        .stat-icon.selected { background: rgba(16, 185, 129, 0.1); color: #10b981; }
        .stat-icon.promoted { background: rgba(139, 92, 246, 0.1); color: #8b5cf6; }
        .stat-icon.ready { background: rgba(245, 158, 11, 0.1); color: #f59e0b; }
        
        .gradient-text {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .filter-section {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .student-card {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 1rem;
            transition: all 0.3s ease;
            margin-bottom: 0.75rem;
        }
        
        .student-card:hover {
            border-color: #3b82f6;
            transform: translateY(-2px);
            box-shadow: 0 4px 6px rgba(59, 130, 246, 0.1);
        }
        
        .student-card.selected {
            border-color: #10b981;
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
        }
        
        .promotion-arrow {
            background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        
        .action-btn {
            padding: 8px 16px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            font-size: 0.875rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s ease;
        }
        
        .btn-promote {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }
        
        .btn-promote:hover {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            transform: translateY(-1px);
        }
        
        .btn-load {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
        }
        
        .btn-load:hover {
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            transform: translateY(-1px);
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
        
        .checkbox-custom {
            width: 20px;
            height: 20px;
            border-radius: 6px;
            border: 2px solid #d1d5db;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .checkbox-custom:checked {
            background-color: #3b82f6;
            border-color: #3b82f6;
        }
        
        .checkbox-custom:checked:after {
            content: '✓';
            color: white;
            font-size: 14px;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }
        
        .message-box {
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
        
        .progress-bar {
            height: 8px;
            background: #e5e7eb;
            border-radius: 4px;
            overflow: hidden;
            margin-top: 0.5rem;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border-radius: 4px;
            transition: width 0.3s ease;
        }
        
        .promotion-form {
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            border: 1px solid #bae6fd;
            border-radius: 12px;
            padding: 1.5rem;
            margin-top: 1.5rem;
        }
        
        .select-all-container {
            background: #f8fafc;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            border: 1px solid #e2e8f0;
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
                        <h1 class="text-2xl md:text-3xl font-bold text-gray-800">Student Promotion System</h1>
                        <p class="text-gray-600 mt-1">Promote students to next academic level</p>
                    </div>
                    <div class="flex items-center gap-4">
                        <a href="student_table.php" 
                           class="bg-gradient-to-r from-gray-600 to-slate-600 hover:from-gray-700 hover:to-slate-700 text-white px-6 py-3 rounded-lg font-medium flex items-center gap-2">
                            <i class="fas fa-arrow-left"></i> Back to Students
                        </a>
                    </div>
                </div>
            </div>

         

            <!-- Filter Section -->
            <div class="filter-section mb-6">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-filter text-blue-600"></i>
                    </div>
                    <h2 class="text-lg font-semibold text-gray-800">Select Current Class & Section</h2>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4" id="filter-form">
                    <!-- Current Class Filter -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-school mr-1"></i> Current Class
                        </label>
                        <select name="class_filter" id="class_filter" 
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" required>
                            <option value="">Select Class</option>
                            <?php 
                            mysqli_data_seek($classes_result, 0);
                            while ($class = mysqli_fetch_assoc($classes_result)): ?>
                                <option value="<?php echo $class['id']; ?>" <?php echo ($current_class_filter == $class['id']) ? 'selected' : ''; ?>>
                                    <?php echo $class['class_name']; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <!-- Current Section Filter -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-layer-group mr-1"></i> Current Section
                        </label>
                        <select name="section_filter" id="section_filter" 
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" 
                                <?php echo empty($current_class_filter) ? 'disabled' : ''; ?> required>
                            <option value="">Select Section</option>
                            <!-- Sections will be loaded via AJAX -->
                        </select>
                    </div>
                    
                    <!-- Filter Button -->
                    <div class="flex items-end">
                        <button type="button" id="load-students-btn" class="btn-load w-full h-12">
                            <i class="fas fa-search mr-2"></i> Load Students
                        </button>
                    </div>
                </div>
            </div>

            <!-- Messages Container -->
            <div id="success-message" class="message-box hidden">
                <div id="success-content" class="px-4 py-3 rounded bg-green-100 border border-green-400 text-green-700"></div>
            </div>
            
            <div id="error-message" class="message-box hidden">
                <div id="error-content" class="px-4 py-3 rounded bg-red-100 border border-red-400 text-red-700"></div>
            </div>
            
            <?php if (isset($success_message)): ?>
                <div class="message-box">
                    <div class="px-4 py-3 rounded bg-green-100 border border-green-400 text-green-700">
                        <?php echo $success_message; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error_message)): ?>
                <div class="message-box">
                    <div class="px-4 py-3 rounded bg-red-100 border border-red-400 text-red-700">
                        <?php echo $error_message; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Main Content Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
                <!-- Left Column: Students List -->
                <div class="lg:col-span-2">
                    <div id="promotion-container">
                        <!-- Initial empty state -->
                        <div class="dashboard-card">
                            <div class="empty-state">
                                <i class="fas fa-user-graduate"></i>
                                <h3 class="text-lg font-medium text-gray-800 mb-2">No Students Selected</h3>
                                <p class="text-gray-600 mb-4">Select a class and section to view students eligible for promotion</p>
                                <div class="text-sm text-gray-500">
                                    <i class="fas fa-info-circle mr-1"></i>
                                    Use the filters above to get started
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Promotion Controls -->
                <div class="space-y-6">
                    <!-- Promotion Target -->
                    <div class="dashboard-card">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-graduation-cap text-green-600"></i>
                            </div>
                            <h3 class="text-lg font-semibold text-gray-800">Promotion Target</h3>
                        </div>
                        
                        <form id="promotion-form" method="POST" class="space-y-4">
                            <input type="hidden" name="current_class" id="current_class" value="">
                            <input type="hidden" name="current_section" id="current_section" value="">
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    <i class="fas fa-arrow-up mr-1"></i> Target Class
                                </label>
                                <select name="target_class" id="target_class" 
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent" required>
                                    <option value="">Select Target Class</option>
                                    <?php 
                                    mysqli_data_seek($classes_result, 0);
                                    while ($class = mysqli_fetch_assoc($classes_result)): ?>
                                        <option value="<?php echo $class['id']; ?>">
                                            <?php echo $class['class_name']; ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    <i class="fas fa-layer-group mr-1"></i> Target Section
                                </label>
                                <select name="target_section" id="target_section" 
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent" disabled required>
                                    <option value="">Select Target Section</option>
                                </select>
                            </div>
                            
                            <div class="pt-2">
                                <button type="submit" id="promote-btn" 
                                        class="w-full btn-promote" disabled>
                                    <i class="fas fa-graduation-cap"></i> Promote Selected Students
                                </button>
                            </div>
                        </form>
                        
                        <div class="mt-6 pt-4 border-t border-gray-200">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-sm text-gray-600">Selected Students:</span>
                                <span id="selectedCount" class="text-lg font-bold text-blue-600">0</span>
                            </div>
                            <div class="progress-bar">
                                <div id="selectionProgress" class="progress-fill" style="width: 0%"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Promotion Guide -->
                    <div class="dashboard-card">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-info-circle text-purple-600"></i>
                            </div>
                            <h3 class="text-lg font-semibold text-gray-800">How to Promote</h3>
                        </div>
                        
                        <div class="space-y-3">
                            <div class="flex items-start gap-3">
                                <div class="w-6 h-6 bg-blue-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                                    <span class="text-blue-600 text-xs font-bold">1</span>
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-gray-800">Select Current Class & Section</p>
                                    <p class="text-xs text-gray-600">Choose the class students are currently in</p>
                                </div>
                            </div>
                            
                            <div class="flex items-start gap-3">
                                <div class="w-6 h-6 bg-green-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                                    <span class="text-green-600 text-xs font-bold">2</span>
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-gray-800">Select Students to Promote</p>
                                    <p class="text-xs text-gray-600">Check the students you want to promote</p>
                                </div>
                            </div>
                            
                            <div class="flex items-start gap-3">
                                <div class="w-6 h-6 bg-yellow-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                                    <span class="text-yellow-600 text-xs font-bold">3</span>
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-gray-800">Choose New Class & Section</p>
                                    <p class="text-xs text-gray-600">Select where to promote students to</p>
                                </div>
                            </div>
                            
                            <div class="flex items-start gap-3">
                                <div class="w-6 h-6 bg-red-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                                    <span class="text-red-600 text-xs font-bold">4</span>
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-gray-800">Confirm & Promote</p>
                                    <p class="text-xs text-gray-600">Review and confirm the promotion</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="dashboard-card">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-10 h-10 bg-orange-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-bolt text-orange-600"></i>
                            </div>
                            <h3 class="text-lg font-semibold text-gray-800">Quick Actions</h3>
                        </div>
                        
                        <div class="grid grid-cols-2 gap-3">
                            <button onclick="selectAllStudents()" 
                                    class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-3 rounded-lg font-medium flex items-center justify-center gap-2">
                                <i class="fas fa-check-square"></i> Select All
                            </button>
                            
                            <button onclick="deselectAllStudents()" 
                                    class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-3 rounded-lg font-medium flex items-center justify-center gap-2">
                                <i class="fas fa-times-circle"></i> Deselect All
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- JavaScript Section - EXACT SAME CODE AS BEFORE -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
    $(document).ready(function() {
        // Initialize page
        const currentClassId = '<?php echo $current_class_filter; ?>';
        const currentSectionId = '<?php echo $current_section_filter; ?>';
        
        // If we have a class filter from page load, populate sections
        if (currentClassId) {
            loadSections(currentClassId, 'section_filter', currentSectionId);
        }
        
        // If we have both filters from page load, load students
        if (currentClassId && currentSectionId) {
            setTimeout(() => {
                loadStudents(currentClassId, currentSectionId);
            }, 500);
        }
        
        // Load sections when class changes
        $('#class_filter').on('change', function() {
            const classId = $(this).val();
            const sectionSelect = $('#section_filter');
            
            if (classId) {
                sectionSelect.prop('disabled', false);
                loadSections(classId, 'section_filter');
            } else {
                sectionSelect.prop('disabled', true);
                sectionSelect.html('<option value="">Select Section</option>');
                // Clear students container
                $('#promotion-container').html(
                    '<div class="dashboard-card"><div class="empty-state"><i class="fas fa-user-graduate"></i><h3 class="text-lg font-medium text-gray-800 mb-2">No Students Selected</h3><p class="text-gray-600 mb-4">Select a class and section to view students eligible for promotion</p></div></div>'
                );
            }
        });
        
        // Load students when button is clicked
        $('#load-students-btn').on('click', function() {
            const classId = $('#class_filter').val();
            const sectionId = $('#section_filter').val();
            
            if (!classId || !sectionId) {
                showError('Please select both class and section');
                return;
            }
            
            loadStudents(classId, sectionId);
        });
        
        // Handle promotion form submission
        $(document).on('submit', '#promotion-form', function(e) {
            e.preventDefault();
            
            // Validate form
            const selectedCount = $('.student-checkbox:checked').length;
            const targetClass = $('#target_class').val();
            const targetSection = $('#target_section').val();
            
            if (selectedCount === 0) {
                showError('Please select at least one student to promote.');
                return false;
            }
            
            if (!targetClass || !targetSection) {
                showError('Please select both target class and section.');
                return false;
            }
            
            // Show confirmation dialog
            const targetClassText = $('#target_class option:selected').text();
            const targetSectionText = $('#target_section option:selected').text();
            
            if (!confirm(`Are you sure you want to promote ${selectedCount} student(s) to ${targetClassText} - ${targetSectionText}?`)) {
                return false;
            }
            
            // Submit form via AJAX
            const formData = $(this).serialize();
            
            $.ajax({
                url: 'ajax_promote_students.php',
                type: 'POST',
                data: formData,
                dataType: 'json',
                beforeSend: function() {
                    $('#promote-btn').html('<span class="loading mr-2"></span> Promoting...').prop('disabled', true);
                },
                success: function(response) {
                    if (response.success) {
                        showSuccess(response.message);
                        // Reload the students list to reflect changes
                        loadStudents($('#class_filter').val(), $('#section_filter').val());
                    } else {
                        showError(response.message);
                    }
                },
                error: function() {
                    showError('An error occurred while promoting students.');
                },
                complete: function() {
                    $('#promote-btn').html('<i class="fas fa-graduation-cap mr-2"></i> Promote Selected Students').prop('disabled', false);
                }
            });
        });
        
        // Target class change event
        $(document).on('change', '#target_class', function() {
            const classId = $(this).val();
            const targetSectionSelect = $('#target_section');
            
            if (classId) {
                loadSections(classId, 'target_section');
                targetSectionSelect.prop('disabled', false);
            } else {
                targetSectionSelect.prop('disabled', true);
                targetSectionSelect.html('<option value="">Select New Section</option>');
            }
        });
        
        // Select all functionality
        $(document).on('change', '#select_all', function() {
            $('.student-checkbox').prop('checked', this.checked);
            updateSelectionCount();
        });
        
        // Individual checkbox change to update "Select All" status
        $(document).on('change', '.student-checkbox', function() {
            const allChecked = $('.student-checkbox:checked').length === $('.student-checkbox').length;
            $('#select_all').prop('checked', allChecked);
            updateSelectionCount();
        });
        
        // Add animation to stat cards
        animateCards();
    });

    // Function to load sections via AJAX
    function loadSections(classId, targetSelectId, selectedSectionId = '') {
        $.ajax({
            url: 'get_section.php',
            type: 'GET',
            data: { class_id: classId },
            dataType: 'json',
            success: function(sections) {
                const sectionSelect = $('#' + targetSelectId);
                // Clear existing options except the first one
                sectionSelect.html('<option value="">Select Section</option>');
                
                // Add new options
                sections.forEach(section => {
                    const option = $('<option>', {
                        value: section.id,
                        text: section.section_name
                    });
                    
                    if (selectedSectionId && section.id == selectedSectionId) {
                        option.prop('selected', true);
                    }
                    
                    sectionSelect.append(option);
                });
            },
            error: function() {
                showError('Error loading sections');
            }
        });
    }

    // Function to load students via AJAX
    function loadStudents(classId, sectionId) {
        // Show loading indicator
        $('#promotion-container').html(
            '<div class="dashboard-card"><div class="empty-state"><div class="loading" style="border-top-color: #3b82f6; margin: 0 auto 1rem;"></div><h3 class="text-lg font-medium text-gray-800 mb-2">Loading Students</h3><p class="text-gray-600">Please wait while we fetch student data...</p></div></div>'
        );
        
        $.ajax({
            url: 'get_students.php',
            type: 'GET',
            data: { 
                class_id: classId, 
                section_id: sectionId,
                for_promotion: true
            },
            success: function(response) {
                $('#promotion-container').html(response);
                
                // Update stats and selection count
                updateSelectionCount();
                
                // Set current class and section in hidden fields
                $('#current_class').val(classId);
                $('#current_section').val(sectionId);
            },
            error: function() {
                $('#promotion-container').html(
                    '<div class="dashboard-card"><div class="empty-state"><i class="fas fa-exclamation-triangle text-red-500"></i><h3 class="text-lg font-medium text-gray-800 mb-2">Error Loading Students</h3><p class="text-gray-600 mb-4">Unable to load student data. Please try again.</p><button onclick="loadStudents(\'' + classId + '\', \'' + sectionId + '\')" class="btn-load"><i class="fas fa-redo mr-2"></i> Retry</button></div></div>'
                );
            }
        });
    }

    // Utility functions for messages
    function showSuccess(message) {
        $('#success-content').text(message);
        $('#success-message').removeClass('hidden');
        $('#error-message').addClass('hidden');
        
        // Auto hide after 5 seconds
        setTimeout(() => {
            $('#success-message').addClass('hidden');
        }, 5000);
    }

    function showError(message) {
        $('#error-content').text(message);
        $('#error-message').removeClass('hidden');
        $('#success-message').addClass('hidden');
        
        // Auto hide after 5 seconds
        setTimeout(() => {
            $('#error-message').addClass('hidden');
        }, 5000);
    }
    
    // Animate cards
    function animateCards() {
        const statCards = $('.stat-card');
        statCards.each((index, card) => {
            $(card).css('animation-delay', `${index * 0.1}s`);
            $(card).addClass('animate-fade-in-up');
        });
    }
    
    // Update selection count and stats
    function updateSelectionCount() {
        const total = $('.student-checkbox').length;
        const selected = $('.student-checkbox:checked').length;
        const allChecked = total > 0 && selected === total;
        
        // Update stats cards
        $('.stat-card.total .text-2xl').text(total);
        $('.stat-card.selected .text-2xl').text(selected);
        $('.stat-card.ready .text-2xl').text(total - selected);
        
        // Update selection count
        $('#selectedCount').text(selected);
        
        // Update select all checkbox
        $('#select_all').prop('checked', allChecked);
        
        // Update progress bar
        const progress = total > 0 ? (selected / total) * 100 : 0;
        $('#selectionProgress').css('width', progress + '%');
        
        // Enable/disable promote button
        if (selected > 0) {
            $('#promote-btn').prop('disabled', false);
        } else {
            $('#promote-btn').prop('disabled', true);
        }
    }
    
    // Quick action functions
    function selectAllStudents() {
        $('.student-checkbox').prop('checked', true);
        $('#select_all').prop('checked', true);
        updateSelectionCount();
        showSuccess('All students selected');
    }
    
    function deselectAllStudents() {
        $('.student-checkbox').prop('checked', false);
        $('#select_all').prop('checked', false);
        updateSelectionCount();
        showSuccess('All students deselected');
    }
    </script>
</body>
</html>

<?php
include 'include/footer.php';
mysqli_close($conn);
?>