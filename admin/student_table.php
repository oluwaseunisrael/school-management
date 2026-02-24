<?php
include 'include/header.php';
include '../config/conn.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Fetch all classes for the filter dropdown
$classes_query = "SELECT id, class_name FROM classes WHERE status = 'active' ORDER BY class_name";
$classes_result = mysqli_query($conn, $classes_query);

// Fetch all sections grouped by class
$sections = [];
$sections_query = "SELECT id, section_name, class_id FROM sections WHERE status = 'active' ORDER BY section_name";
$sections_result = mysqli_query($conn, $sections_query);
while ($section = mysqli_fetch_assoc($sections_result)) {
    $sections[$section['class_id']][] = $section;
}

// Initialize search and filter variables
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$class_filter = isset($_GET['class_filter']) ? mysqli_real_escape_string($conn, $_GET['class_filter']) : '';
$section_filter = isset($_GET['section_filter']) ? mysqli_real_escape_string($conn, $_GET['section_filter']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 50;

// Ensure page is within valid range
if ($page < 1) $page = 1;

// Build the base query with joins to get class and section names
$base_query = "FROM students s 
               LEFT JOIN classes c ON s.class = c.id 
               LEFT JOIN sections sec ON s.section = sec.id 
               WHERE 1=1";
               
if (!empty($search)) {
    $base_query .= " AND (s.full_name LIKE '%$search%' OR s.student_id LIKE '%$search%' OR s.email LIKE '%$search%' OR s.phone LIKE '%$search%' OR c.class_name LIKE '%$search%' OR sec.section_name LIKE '%$search%')";
}

// Add class filter if selected
if (!empty($class_filter)) {
    $base_query .= " AND s.class = '$class_filter'";
}

// Add section filter if selected
if (!empty($section_filter)) {
    $base_query .= " AND s.section = '$section_filter'";
}

// Get total number of records for pagination
$count_query = "SELECT COUNT(*) as total $base_query";
$count_result = mysqli_query($conn, $count_query);
$total_records = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_records / $per_page);

// Ensure page is within valid range
if ($page > $total_pages && $total_pages > 0) $page = $total_pages;

// Calculate offset
$offset = max(0, ($page - 1) * $per_page);

// Build the main query with pagination
$query = "SELECT s.*, c.class_name, sec.section_name $base_query ORDER BY s.created_at DESC LIMIT $offset, $per_page";
$result = mysqli_query($conn, $query);

// Get counts for stats
$active_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM students WHERE status = 'active'"))['count'];
$inactive_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM students WHERE status = 'inactive'"))['count'];
$graduated_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM students WHERE status = 'graduated'"))['count'];
$transferred_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM students WHERE status = 'transferred'"))['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Students Management - <?php echo $_SESSION['user_name'] ?? 'Administrator'; ?></title>
    
    <!-- Your existing styles plus new ones -->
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
        
        .stat-card.total { border-left-color: #3b82f6; }
        .stat-card.active { border-left-color: #10b981; }
        .stat-card.inactive { border-left-color: #ef4444; }
        .stat-card.graduated { border-left-color: #f59e0b; }
        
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
        .stat-icon.inactive { background: rgba(239, 68, 68, 0.1); color: #ef4444; }
        .stat-icon.graduated { background: rgba(245, 158, 11, 0.1); color: #f59e0b; }
        
        .quick-action-card {
            transition: all 0.2s ease;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 1.25rem;
            text-align: center;
            background: white;
        }
        
        .quick-action-card:hover {
            border-color: #3b82f6;
            transform: translateY(-2px);
        }
        
        .gradient-text {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .badge-active { background: #dcfce7; color: #166534; }
        .badge-inactive { background: #fee2e2; color: #991b1b; }
        .badge-graduated { background: #fef3c7; color: #92400e; }
        .badge-transferred { background: #dbeafe; color: #1e40af; }
        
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
        
        .btn-view { background: #3b82f6; color: white; }
        .btn-view:hover { background: #2563eb; }
        
        .btn-edit { background: #f59e0b; color: white; }
        .btn-edit:hover { background: #d97706; }
        
        .btn-delete { background: #ef4444; color: white; }
        .btn-delete:hover { background: #dc2626; }
        
        .btn-export { background: #10b981; color: white; }
        .btn-export:hover { background: #059669; }
        
        .empty-cell {
            color: #9ca3af;
            font-style: italic;
        }
        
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
            border-radius: 12px;
            max-width: 500px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem;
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
        
        .loading-spinner {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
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
                        <h1 class="text-2xl md:text-3xl font-bold text-gray-800">Students Management</h1>
                        <p class="text-gray-600 mt-1">Manage and track student information across classes</p>
                    </div>
                    <div class="flex items-center gap-4">
                        <a href="add_student.php" 
                           class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-6 py-3 rounded-lg font-medium flex items-center gap-2 shadow-lg hover:shadow-xl transition-all">
                            <i class="fas fa-user-plus"></i> Add New Student
                        </a>
                    </div>
                </div>
            </div>

            <!-- Stats Overview -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
                <div class="stat-card total">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo $total_records; ?></h3>
                            <p class="text-gray-600 text-sm mt-1">Total Students</p>
                        </div>
                        <div class="stat-icon total">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-gray-100">
                        <div class="text-sm text-blue-600 flex items-center gap-1">
                            <i class="fas fa-chart-line"></i>
                            <span>All student records</span>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card active">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo $active_count; ?></h3>
                            <p class="text-gray-600 text-sm mt-1">Active Students</p>
                        </div>
                        <div class="stat-icon active">
                            <i class="fas fa-user-check"></i>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-gray-100">
                        <div class="text-sm text-green-600 flex items-center gap-1">
                            <i class="fas fa-school"></i>
                            <span>Currently enrolled</span>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card inactive">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo $inactive_count + $transferred_count; ?></h3>
                            <p class="text-gray-600 text-sm mt-1">Inactive/Transferred</p>
                        </div>
                        <div class="stat-icon inactive">
                            <i class="fas fa-user-times"></i>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-gray-100">
                        <div class="text-sm text-red-600 flex items-center gap-1">
                            <i class="fas fa-exchange-alt"></i>
                            <span>Former students</span>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card graduated">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo $graduated_count; ?></h3>
                            <p class="text-gray-600 text-sm mt-1">Graduated</p>
                        </div>
                        <div class="stat-icon graduated">
                            <i class="fas fa-graduation-cap"></i>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-gray-100">
                        <div class="text-sm text-yellow-600 flex items-center gap-1">
                            <i class="fas fa-award"></i>
                            <span>Alumni records</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-8">
                <button onclick="exportToExcel()" class="quick-action-card group">
                    <div class="w-10 h-10 bg-green-50 rounded-lg flex items-center justify-center mx-auto mb-3 group-hover:bg-green-100 transition-colors">
                        <i class="fas fa-file-excel text-green-600 text-lg"></i>
                    </div>
                    <p class="text-sm font-medium text-gray-800">Export Excel</p>
                </button>
                
                <button onclick="printTable()" class="quick-action-card group">
                    <div class="w-10 h-10 bg-gray-50 rounded-lg flex items-center justify-center mx-auto mb-3 group-hover:bg-gray-100 transition-colors">
                        <i class="fas fa-print text-gray-600 text-lg"></i>
                    </div>
                    <p class="text-sm font-medium text-gray-800">Print List</p>
                </button>
                
                <button onclick="refreshTable()" class="quick-action-card group">
                    <div class="w-10 h-10 bg-blue-50 rounded-lg flex items-center justify-center mx-auto mb-3 group-hover:bg-blue-100 transition-colors">
                        <i class="fas fa-sync text-blue-600 text-lg"></i>
                    </div>
                    <p class="text-sm font-medium text-gray-800">Refresh</p>
                </button>
                
                <a href="student_report.php" class="quick-action-card group">
                    <div class="w-10 h-10 bg-purple-50 rounded-lg flex items-center justify-center mx-auto mb-3 group-hover:bg-purple-100 transition-colors">
                        <i class="fas fa-chart-bar text-purple-600 text-lg"></i>
                    </div>
                    <p class="text-sm font-medium text-gray-800">Reports</p>
                </a>
            </div>

            <!-- Main Content -->
            <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 mb-8">
                <!-- Left Column: Filters -->
                <div class="space-y-6">
                    <!-- Filter Card -->
                    <div class="dashboard-card">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-filter text-blue-600"></i>
                            </div>
                            <h3 class="text-lg font-semibold text-gray-800">Filter Students</h3>
                        </div>
                        
                        <form id="filterForm" class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    <i class="fas fa-school mr-1"></i> Class
                                </label>
                                <select name="class_filter" id="class_filter" 
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                    <option value="">All Classes</option>
                                    <?php 
                                    mysqli_data_seek($classes_result, 0);
                                    while ($class = mysqli_fetch_assoc($classes_result)): ?>
                                        <option value="<?php echo $class['id']; ?>" 
                                                data-sections='<?php 
                                                    if(isset($sections[$class['id']])) {
                                                        echo htmlspecialchars(json_encode($sections[$class['id']]), ENT_QUOTES, 'UTF-8');
                                                    } else {
                                                        echo '[]';
                                                    }
                                                ?>'
                                                <?php echo ($class_filter == $class['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($class['class_name']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    <i class="fas fa-layer-group mr-1"></i> Section
                                </label>
                                <select name="section_filter" id="section_filter" 
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                    <option value="">All Sections</option>
                                    <?php if (!empty($class_filter) && isset($sections[$class_filter])): ?>
                                        <?php foreach ($sections[$class_filter] as $section): ?>
                                            <option value="<?php echo $section['id']; ?>" 
                                                    <?php echo ($section_filter == $section['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($section['section_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    <i class="fas fa-search mr-1"></i> Search
                                </label>
                                <input type="text" id="searchInput" 
                                       value="<?php echo htmlspecialchars($search ?? ''); ?>" 
                                       placeholder="Search students..."
                                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                            
                            <div class="flex space-x-3 pt-2">
                                <button type="submit" 
                                        class="flex-1 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-4 py-3 rounded-lg font-medium flex items-center justify-center gap-2">
                                    <i class="fas fa-search"></i> Apply Filters
                                </button>
                                <button type="button" onclick="clearFilters()"
                                        class="flex-1 bg-gradient-to-r from-gray-600 to-slate-600 hover:from-gray-700 hover:to-slate-700 text-white px-4 py-3 rounded-lg font-medium flex items-center justify-center gap-2">
                                    <i class="fas fa-times"></i> Clear
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Bulk Actions -->
                    <div class="dashboard-card">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-10 h-10 bg-orange-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-tasks text-orange-600"></i>
                            </div>
                            <h3 class="text-lg font-semibold text-gray-800">Bulk Actions</h3>
                        </div>
                        
                        <div class="space-y-3">
                            <select id="bulkAction" 
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                <option value="">Select Action</option>
                                <option value="active">Set as Active</option>
                                <option value="inactive">Set as Inactive</option>
                                <option value="graduated">Mark as Graduated</option>
                                <option value="transferred">Mark as Transferred</option>
                                <option value="delete">Delete Selected</option>
                            </select>
                            
                            <button onclick="applyBulkAction()" 
                                    class="w-full bg-gradient-to-r from-orange-600 to-amber-600 hover:from-orange-700 hover:to-amber-700 text-white px-4 py-3 rounded-lg font-medium flex items-center justify-center gap-2">
                                <i class="fas fa-play"></i> Apply to Selected
                            </button>
                            
                            <div class="flex items-center pt-2">
                                <input type="checkbox" id="selectAll" onchange="toggleSelectAll()" class="mr-3">
                                <label for="selectAll" class="text-sm text-gray-700">Select All Students</label>
                            </div>
                        </div>
                    </div>

                    <!-- Results Summary -->
                    <div class="dashboard-card">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-chart-pie text-green-600"></i>
                            </div>
                            <h3 class="text-lg font-semibold text-gray-800">Results Summary</h3>
                        </div>
                        
                        <div class="space-y-3">
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-600">Total Results:</span>
                                <span class="text-lg font-bold text-gray-800"><?php echo $total_records; ?></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-600">Current Page:</span>
                                <span class="text-lg font-bold text-blue-600"><?php echo $page; ?> of <?php echo $total_pages; ?></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-600">Showing:</span>
                                <span class="text-lg font-bold text-green-600">
                                    <?php echo min($per_page, $total_records - $offset); ?> students
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Students Table -->
                <div class="lg:col-span-3 space-y-6">
                    <!-- AJAX Messages Container -->
                    <div id="ajaxMessage" class="ajax-message hidden">
                        <div id="ajaxMessageContent" class="px-4 py-3 rounded"></div>
                    </div>

                    <!-- Table Header -->
                    <div class="dashboard-card">
                        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-6">
                            <div>
                                <h2 class="text-xl font-bold text-gray-800 gradient-text">Students List</h2>
                                <p class="text-gray-600 mt-1">
                                    <?php if (!empty($search) || !empty($class_filter) || !empty($section_filter)): ?>
                                        Found <?php echo $total_records; ?> student(s)
                                        <?php if (!empty($search)): ?> matching "<?php echo htmlspecialchars($search); ?>"<?php endif; ?>
                                    <?php else: ?>
                                        All students in the system
                                    <?php endif; ?>
                                </p>
                            </div>
                            
                            <div class="flex items-center gap-3">
                                <button onclick="exportToExcel()" 
                                        class="bg-gradient-to-r from-green-600 to-emerald-600 hover:from-green-700 hover:to-emerald-700 text-white px-4 py-2 rounded-lg font-medium flex items-center gap-2">
                                    <i class="fas fa-file-excel"></i> Export Excel
                                </button>
                            </div>
                        </div>

                        <!-- Students Table -->
                        <div class="overflow-x-auto rounded-lg border border-gray-200">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider w-12">
                                            <input type="checkbox" id="headerCheckbox" onchange="toggleAllCheckboxes()">
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Student</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Class Info</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Contact</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Status</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200" id="studentsTableBody">
                                    <?php if (mysqli_num_rows($result) > 0): ?>
                                        <?php while ($student = mysqli_fetch_assoc($result)): ?>
                                            <tr id="studentRow_<?php echo $student['id']; ?>" class="hover:bg-gray-50">
                                                <td class="px-6 py-4 whitespace-nowrap">
                                                    <input type="checkbox" class="student-checkbox" value="<?php echo $student['id']; ?>" onchange="updateSelectAll()">
                                                </td>
                                                <td class="px-6 py-4 whitespace-nowrap">
                                                    <div class="flex items-center">
                                                        <div class="flex-shrink-0 h-10 w-10 bg-blue-100 rounded-lg flex items-center justify-center mr-3">
                                                            <i class="fas fa-user text-blue-600"></i>
                                                        </div>
                                                        <div>
                                                            <div class="text-sm font-medium text-gray-900">
                                                                <?php echo !empty($student['full_name']) ? htmlspecialchars($student['full_name']) : '<span class="empty-cell">No name</span>'; ?>
                                                            </div>
                                                            <div class="text-xs text-gray-500">
                                                                ID: <?php echo !empty($student['student_id']) ? htmlspecialchars($student['student_id']) : '<span class="empty-cell">N/A</span>'; ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="px-6 py-4 whitespace-nowrap">
                                                    <div class="text-sm text-gray-900">
                                                        <?php echo !empty($student['class_name']) ? htmlspecialchars($student['class_name']) : '<span class="empty-cell">Not assigned</span>'; ?>
                                                    </div>
                                                    <div class="text-xs text-gray-500">
                                                        Sec: <?php echo !empty($student['section_name']) ? htmlspecialchars($student['section_name']) : '<span class="empty-cell">N/A</span>'; ?>
                                                        | Roll: <?php echo !empty($student['roll_number']) ? htmlspecialchars($student['roll_number']) : '<span class="empty-cell">N/A</span>'; ?>
                                                    </div>
                                                </td>
                                                <td class="px-6 py-4 whitespace-nowrap">
                                                    <div class="text-sm text-gray-900">
                                                        <?php echo !empty($student['email']) ? htmlspecialchars($student['email']) : '<span class="empty-cell">No email</span>'; ?>
                                                    </div>
                                                    <div class="text-xs text-gray-500">
                                                        <?php echo !empty($student['phone']) ? htmlspecialchars($student['phone']) : '<span class="empty-cell">No phone</span>'; ?>
                                                    </div>
                                                </td>
                                                <td class="px-6 py-4 whitespace-nowrap">
                                                    <?php if (!empty($student['status'])): ?>
                                                        <span class="status-badge 
                                                            <?php 
                                                            if ($student['status'] == 'active') echo 'badge-active';
                                                            elseif ($student['status'] == 'inactive') echo 'badge-inactive';
                                                            elseif ($student['status'] == 'graduated') echo 'badge-graduated';
                                                            elseif ($student['status'] == 'transferred') echo 'badge-transferred';
                                                            ?>">
                                                            <i class="fas 
                                                                <?php 
                                                                if ($student['status'] == 'active') echo 'fa-check-circle';
                                                                elseif ($student['status'] == 'inactive') echo 'fa-times-circle';
                                                                elseif ($student['status'] == 'graduated') echo 'fa-graduation-cap';
                                                                elseif ($student['status'] == 'transferred') echo 'fa-exchange-alt';
                                                                ?> mr-1"></i>
                                                            <?php echo ucfirst($student['status']); ?>
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="status-badge bg-gray-100 text-gray-800">
                                                            <i class="fas fa-question-circle mr-1"></i> Unknown
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="px-6 py-4 whitespace-nowrap">
                                                    <div class="flex space-x-2">
                                                        <button onclick="viewStudent(<?php echo $student['id']; ?>)" 
                                                                class="action-btn btn-view" title="View Details">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                        <button onclick="editStudent(<?php echo $student['id']; ?>)" 
                                                                class="action-btn btn-edit" title="Edit">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <button onclick="deleteStudent(<?php echo $student['id']; ?>, '<?php echo !empty($student['full_name']) ? htmlspecialchars(addslashes($student['full_name'])) : 'Unknown'; ?>')" 
                                                                class="action-btn btn-delete" title="Delete">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr id="noResultsRow">
                                            <td colspan="6" class="px-6 py-12 text-center">
                                                <?php if (!empty($search) || !empty($class_filter) || !empty($section_filter)): ?>
                                                    <div class="text-gray-500">
                                                        <i class="fas fa-search text-4xl mb-4 opacity-50"></i>
                                                        <p class="text-lg font-medium mb-2">No students found</p>
                                                        <p class="text-sm mb-4">Try adjusting your search or filters</p>
                                                        <button onclick="clearFilters()" 
                                                                class="text-blue-600 hover:text-blue-800 font-medium">
                                                            Clear all filters
                                                        </button>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="text-gray-500">
                                                        <i class="fas fa-user-graduate text-4xl mb-4 opacity-50"></i>
                                                        <p class="text-lg font-medium mb-2">No students in the system</p>
                                                        <p class="text-sm mb-4">Start by adding your first student</p>
                                                        <a href="add_student.php" 
                                                           class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-medium inline-flex items-center gap-2">
                                                            <i class="fas fa-user-plus"></i> Add First Student
                                                        </a>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <?php if ($total_pages > 1): ?>
                        <div class="flex justify-center mt-6">
                            <nav class="inline-flex rounded-md shadow">
                                <!-- Previous Page Link -->
                                <?php if ($page > 1): ?>
                                    <a href="?page=<?php echo $page - 1; 
                                        echo !empty($search) ? '&search=' . urlencode($search) : ''; 
                                        echo !empty($class_filter) ? '&class_filter=' . $class_filter : ''; 
                                        echo !empty($section_filter) ? '&section_filter=' . $section_filter : ''; 
                                    ?>" class="py-2 px-4 border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50 rounded-l-md">
                                        <i class="fas fa-chevron-left"></i>
                                    </a>
                                <?php else: ?>
                                    <span class="py-2 px-4 border border-gray-300 bg-gray-100 text-sm font-medium text-gray-400 rounded-l-md">
                                        <i class="fas fa-chevron-left"></i>
                                    </span>
                                <?php endif; ?>

                                <!-- Page Numbers -->
                                <?php 
                                // Calculate start and end of pagination links
                                $start = max(1, $page - 2);
                                $end = min($total_pages, $start + 4);
                                $start = max(1, $end - 4);
                                
                                for ($i = $start; $i <= $end; $i++): 
                                ?>
                                    <?php if ($i == $page): ?>
                                        <span class="py-2 px-4 border border-gray-300 bg-blue-600 text-white text-sm font-medium">
                                            <?php echo $i; ?>
                                        </span>
                                    <?php else: ?>
                                        <a href="?page=<?php echo $i; 
                                            echo !empty($search) ? '&search=' . urlencode($search) : ''; 
                                            echo !empty($class_filter) ? '&class_filter=' . $class_filter : ''; 
                                            echo !empty($section_filter) ? '&section_filter=' . $section_filter : ''; 
                                        ?>" class="py-2 px-4 border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">
                                            <?php echo $i; ?>
                                        </a>
                                    <?php endif; ?>
                                <?php endfor; ?>

                                <!-- Next Page Link -->
                                <?php if ($page < $total_pages): ?>
                                    <a href="?page=<?php echo $page + 1; 
                                        echo !empty($search) ? '&search=' . urlencode($search) : ''; 
                                        echo !empty($class_filter) ? '&class_filter=' . $class_filter : ''; 
                                        echo !empty($section_filter) ? '&section_filter=' . $section_filter : ''; 
                                    ?>" class="py-2 px-4 border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50 rounded-r-md">
                                        <i class="fas fa-chevron-right"></i>
                                    </a>
                                <?php else: ?>
                                    <span class="py-2 px-4 border border-gray-300 bg-gray-100 text-sm font-medium text-gray-400 rounded-r-md">
                                        <i class="fas fa-chevron-right"></i>
                                    </span>
                                <?php endif; ?>
                            </nav>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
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
                        <p class="text-sm text-red-700">This action cannot be undone. All student data including attendance, grades, and fees will be permanently deleted.</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button onclick="closeModal('deleteModal')" 
                        class="bg-gray-300 hover:bg-gray-400 text-gray-800 px-4 py-2 rounded-lg font-medium">
                    Cancel
                </button>
                <button onclick="confirmDelete()" id="confirmDeleteBtn" 
                        class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg font-medium flex items-center gap-2">
                    <i class="fas fa-trash"></i> Delete Student
                </button>
            </div>
        </div>
    </div>

    <!-- Bulk Action Modal -->
    <div id="bulkModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-tasks text-blue-600"></i>
                    </div>
                    <h3 class="text-lg font-medium text-gray-900" id="bulkModalTitle"></h3>
                </div>
                <button onclick="closeModal('bulkModal')" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <p id="bulkModalMessage" class="text-gray-700 mb-4"></p>
                <div id="bulkModalContent"></div>
            </div>
            <div class="modal-footer">
                <button onclick="closeModal('bulkModal')" 
                        class="bg-gray-300 hover:bg-gray-400 text-gray-800 px-4 py-2 rounded-lg font-medium">
                    Cancel
                </button>
                <button onclick="confirmBulkAction()" id="confirmBulkBtn" 
                        class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-medium flex items-center gap-2">
                    <i class="fas fa-check"></i> Confirm Action
                </button>
            </div>
        </div>
    </div>

    <!-- JavaScript Section -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
    // Global variables
    let deleteStudentId = null;
    let deleteStudentName = null;
    let currentBulkAction = null;
    let selectedStudents = [];

    // Initialize when document is ready
    $(document).ready(function() {
        console.log('Students management system initialized');
        
        // Initialize event listeners
        initializeEventListeners();
    });
    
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
    
    // View student
    function viewStudent(studentId) {
        window.location.href = `view_student.php?id=${studentId}`;
    }
    
    // Edit student
    function editStudent(studentId) {
        window.location.href = `edit_student.php?id=${studentId}`;
    }
    
    // Delete student
    function deleteStudent(studentId, studentName) {
        deleteStudentId = studentId;
        deleteStudentName = studentName;
        
        const deleteMessage = document.getElementById('deleteMessage');
        if (deleteMessage) {
            deleteMessage.textContent = `Are you sure you want to delete student: "${studentName}"?`;
        }
        
        openModal('deleteModal');
    }
    
    // Confirm delete
    function confirmDelete() {
        if (!deleteStudentId) return;
        
        const deleteBtn = document.getElementById('confirmDeleteBtn');
        if (!deleteBtn) return;
        
        const originalText = deleteBtn.innerHTML;
        deleteBtn.innerHTML = '<span class="loading-spinner mr-2"></span> Deleting...';
        deleteBtn.disabled = true;
        
        fetch('ajax_delete_student.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `student_id=${deleteStudentId}`
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                showAjaxMessage(`Student "${deleteStudentName}" deleted successfully!`, 'success');
                closeModal('deleteModal');
                
                // Remove row from table
                const row = document.getElementById(`studentRow_${deleteStudentId}`);
                if (row) row.remove();
                
                // Update records count
                updateRecordsCount(-1);
                
                // Check if table is empty
                const tableBody = document.getElementById('studentsTableBody');
                if (tableBody && tableBody.children.length === 1 && tableBody.children[0].id === 'noResultsRow') {
                    // Table is now empty, show no results message
                    const noResultsRow = document.getElementById('noResultsRow');
                    if (noResultsRow) {
                        noResultsRow.innerHTML = `
                            <td colspan="6" class="px-6 py-12 text-center">
                                <div class="text-gray-500">
                                    <i class="fas fa-user-graduate text-4xl mb-4 opacity-50"></i>
                                    <p class="text-lg font-medium mb-2">No students in the system</p>
                                    <p class="text-sm mb-4">Start by adding your first student</p>
                                    <a href="add_student.php" 
                                       class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-medium inline-flex items-center gap-2">
                                        <i class="fas fa-user-plus"></i> Add First Student
                                    </a>
                                </div>
                            </td>
                        `;
                    }
                }
            } else {
                showAjaxMessage(`Error: ${data.message || 'Failed to delete student'}`, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAjaxMessage('Network error. Please try again.', 'error');
        })
        .finally(() => {
            deleteBtn.innerHTML = originalText;
            deleteBtn.disabled = false;
            deleteStudentId = null;
            deleteStudentName = null;
        });
    }
    
    // Update records count
    function updateRecordsCount(change) {
        const countElement = document.querySelector('[class*="text-2xl"]');
        if (countElement && countElement.textContent.includes('Total Students')) {
            const parent = countElement.closest('.stat-card');
            const countSpan = parent.querySelector('.text-2xl');
            if (countSpan) {
                let currentCount = parseInt(countSpan.textContent) || 0;
                currentCount += change;
                if (currentCount < 0) currentCount = 0;
                countSpan.textContent = currentCount;
            }
        }
    }
    
    // Search functions
    function performSearch() {
        const searchInput = document.getElementById('searchInput');
        const classFilter = document.getElementById('class_filter');
        const sectionFilter = document.getElementById('section_filter');
        
        if (!searchInput || !classFilter) return;
        
        const searchTerm = searchInput.value.trim();
        const classValue = classFilter.value;
        const sectionValue = sectionFilter ? sectionFilter.value : '';
        
        let url = `?search=${encodeURIComponent(searchTerm)}`;
        if (classValue) url += `&class_filter=${classValue}`;
        if (sectionValue) url += `&section_filter=${sectionValue}`;
        
        window.location.href = url;
    }
    
    function clearFilters() {
        window.location.href = 'student_table.php';
    }
    
    // Export to Excel - UPDATED to use export_students.php
    function exportToExcel() {
        showAjaxMessage('Preparing Excel file...', 'info');
        
        const searchInput = document.getElementById('searchInput');
        const classFilter = document.getElementById('class_filter');
        const sectionFilter = document.getElementById('section_filter');
        
        let url = `export_students.php`;
        
        if (searchInput && searchInput.value.trim()) {
            url += `?search=${encodeURIComponent(searchInput.value.trim())}`;
        }
        if (classFilter && classFilter.value) {
            url += (url.includes('?') ? '&' : '?') + `class_filter=${classFilter.value}`;
        }
        if (sectionFilter && sectionFilter.value) {
            url += (url.includes('?') ? '&' : '?') + `section_filter=${sectionFilter.value}`;
        }
        
        // Open in new tab/window for download
        window.open(url, '_blank');
    }
    
    // Print table
    function printTable() {
        const originalContent = document.querySelector('.dashboard-card:has(table)');
        if (!originalContent) return;
        
        const printContent = originalContent.cloneNode(true);
        
        // Remove action buttons and checkboxes from print
        const elementsToRemove = printContent.querySelectorAll('button, input[type="checkbox"], .ajax-message, .modal, .gradient-text');
        elementsToRemove.forEach(el => {
            if (el.parentNode) {
                el.parentNode.removeChild(el);
            }
        });
        
        const printWindow = window.open('', '_blank');
        if (!printWindow) {
            showAjaxMessage('Please allow popups to print', 'error');
            return;
        }
        
        printWindow.document.write(`
            <html>
            <head>
                <title>Students List - ${new Date().toLocaleDateString()}</title>
                <style>
                    body { font-family: Arial, sans-serif; margin: 20px; }
                    table { width: 100%; border-collapse: collapse; }
                    th, td { padding: 8px; text-align: left; border-bottom: 1px solid #ddd; }
                    th { background-color: #f3f4f6; }
                    .print-header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #333; padding-bottom: 20px; }
                    .status-badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 12px; }
                    .badge-active { background: #dcfce7; color: #166534; }
                    .badge-inactive { background: #fee2e2; color: #991b1b; }
                    .badge-graduated { background: #fef3c7; color: #92400e; }
                    .badge-transferred { background: #dbeafe; color: #1e40af; }
                    @media print {
                        body { margin: 0; }
                        .print-header { border-bottom: none; }
                    }
                </style>
            </head>
            <body>
                <div class="print-header">
                    <h1 style="font-size: 24px; margin: 0;">Students List</h1>
                    <p style="color: #666; margin: 5px 0;">Generated on: ${new Date().toLocaleDateString()} ${new Date().toLocaleTimeString()}</p>
                    <p style="color: #666; margin: 5px 0;">Total Students: ${$('#studentsTableBody tr:not(#noResultsRow)').length}</p>
                </div>
                ${printContent.innerHTML}
            </body>
            </html>
        `);
        printWindow.document.close();
        
        setTimeout(() => {
            printWindow.print();
            setTimeout(() => printWindow.close(), 500);
        }, 250);
    }
    
    // Refresh table
    function refreshTable() {
        showAjaxMessage('Refreshing student list...', 'info');
        setTimeout(() => {
            window.location.reload();
        }, 500);
    }
    
    // Bulk selection functions
    function toggleAllCheckboxes() {
        const headerCheckbox = document.getElementById('headerCheckbox');
        if (!headerCheckbox) return;
        
        const checkboxes = document.querySelectorAll('.student-checkbox');
        checkboxes.forEach(checkbox => {
            checkbox.checked = headerCheckbox.checked;
        });
        
        updateSelectAll();
    }
    
    function toggleSelectAll() {
        const selectAllCheckbox = document.getElementById('selectAll');
        if (!selectAllCheckbox) return;
        
        const checkboxes = document.querySelectorAll('.student-checkbox');
        checkboxes.forEach(checkbox => {
            checkbox.checked = selectAllCheckbox.checked;
        });
        
        updateSelectAll();
    }
    
    function updateSelectAll() {
        const checkboxes = document.querySelectorAll('.student-checkbox');
        const checkedCount = Array.from(checkboxes).filter(cb => cb.checked).length;
        const headerCheckbox = document.getElementById('headerCheckbox');
        const selectAllCheckbox = document.getElementById('selectAll');
        
        if (headerCheckbox) {
            headerCheckbox.checked = checkedCount === checkboxes.length && checkboxes.length > 0;
            headerCheckbox.indeterminate = checkedCount > 0 && checkedCount < checkboxes.length;
        }
        
        if (selectAllCheckbox) {
            selectAllCheckbox.checked = checkedCount === checkboxes.length && checkboxes.length > 0;
        }
    }
    
    // Apply bulk action
    function applyBulkAction() {
        const bulkActionSelect = document.getElementById('bulkAction');
        if (!bulkActionSelect) return;
        
        const bulkAction = bulkActionSelect.value;
        if (!bulkAction) {
            showAjaxMessage('Please select a bulk action', 'error');
            return;
        }
        
        const checkboxes = document.querySelectorAll('.student-checkbox:checked');
        if (checkboxes.length === 0) {
            showAjaxMessage('Please select at least one student', 'error');
            return;
        }
        
        selectedStudents = Array.from(checkboxes).map(cb => cb.value);
        currentBulkAction = bulkAction;
        
        let title = '';
        let message = '';
        
        switch (bulkAction) {
            case 'delete':
                title = 'Confirm Bulk Delete';
                message = `Are you sure you want to delete ${selectedStudents.length} selected student(s)?`;
                break;
            case 'active':
            case 'inactive':
            case 'graduated':
            case 'transferred':
                const status = bulkAction.charAt(0).toUpperCase() + bulkAction.slice(1);
                title = 'Update Student Status';
                message = `Set status to "${status}" for ${selectedStudents.length} selected student(s)?`;
                break;
        }
        
        const bulkModalTitle = document.getElementById('bulkModalTitle');
        const bulkModalMessage = document.getElementById('bulkModalMessage');
        
        if (bulkModalTitle) bulkModalTitle.textContent = title;
        if (bulkModalMessage) bulkModalMessage.textContent = message;
        
        openModal('bulkModal');
    }
    
    // Confirm bulk action
    function confirmBulkAction() {
        if (!currentBulkAction || selectedStudents.length === 0) return;
        
        const confirmBtn = document.getElementById('confirmBulkBtn');
        if (!confirmBtn) return;
        
        const originalText = confirmBtn.innerHTML;
        confirmBtn.innerHTML = '<span class="loading-spinner mr-2"></span> Processing...';
        confirmBtn.disabled = true;
        
        // Create form data
        const formData = new FormData();
        formData.append('action', currentBulkAction);
        formData.append('student_ids', JSON.stringify(selectedStudents));
        
        fetch('ajax_bulk_action.php', {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok: ' + response.statusText);
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                showAjaxMessage(data.message || 'Action completed successfully!', 'success');
                closeModal('bulkModal');
                
                // Reload after delay
                setTimeout(() => {
                    window.location.reload();
                }, 1000);
            } else {
                throw new Error(data.message || 'Failed to perform action');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAjaxMessage('Error: ' + error.message, 'error');
        })
        .finally(() => {
            confirmBtn.innerHTML = originalText;
            confirmBtn.disabled = false;
            currentBulkAction = null;
            selectedStudents = [];
        });
    }
    
    // Initialize event listeners
    function initializeEventListeners() {
        // Filter form submission
        const filterForm = document.getElementById('filterForm');
        if (filterForm) {
            filterForm.addEventListener('submit', function(e) {
                e.preventDefault();
                performSearch();
            });
        }
        
        // Class filter change
        const classFilter = document.getElementById('class_filter');
        if (classFilter) {
            classFilter.addEventListener('change', function() {
                const selectedOption = this.options[this.selectedIndex];
                const sections = selectedOption.dataset.sections ? JSON.parse(selectedOption.dataset.sections) : [];
                const sectionFilter = document.getElementById('section_filter');
                
                if (sectionFilter) {
                    sectionFilter.innerHTML = '<option value="">All Sections</option>';
                    
                    if (sections.length > 0) {
                        sections.forEach(section => {
                            const option = document.createElement('option');
                            option.value = section.id;
                            option.textContent = section.section_name;
                            sectionFilter.appendChild(option);
                        });
                        sectionFilter.disabled = false;
                    } else {
                        sectionFilter.disabled = true;
                    }
                }
            });
        }
        
        // Search input enter key
        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
            searchInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    performSearch();
                }
            });
        }
        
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
            // Escape to close modals
            if (e.key === 'Escape') {
                closeModal('deleteModal');
                closeModal('bulkModal');
            }
            
            // Ctrl+F to focus search
            if (e.ctrlKey && e.key === 'f') {
                e.preventDefault();
                if (searchInput) searchInput.focus();
            }
            
            // Ctrl+E to export
            if (e.ctrlKey && e.key === 'e') {
                e.preventDefault();
                exportToExcel();
            }
            
            // Ctrl+P to print
            if (e.ctrlKey && e.key === 'p') {
                e.preventDefault();
                printTable();
            }
            
            // Ctrl+R to refresh
            if (e.ctrlKey && e.key === 'r') {
                e.preventDefault();
                refreshTable();
            }
        });
    }
    </script>
</body>
</html>

<?php
include 'include/footer.php';
mysqli_close($conn);
?>