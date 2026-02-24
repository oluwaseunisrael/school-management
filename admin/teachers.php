<?php
ob_start();
include 'include/header.php';
include '../config/conn.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Initialize filters
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;

if ($page < 1) $page = 1;

// Build base query
$base_query = "FROM users WHERE role='teacher'";
if (!empty($search)) {
    $base_query .= " AND (full_name LIKE '%$search%' OR teacher_id LIKE '%$search%' OR email LIKE '%$search%' OR phone LIKE '%$search%' OR subjects LIKE '%$search%')";
}

// Get total active teachers for stats
$stats_query = "SELECT 
                COUNT(*) as total_teachers,
                COUNT(CASE WHEN status = 'active' THEN 1 END) as active_teachers,
                COUNT(CASE WHEN status = 'inactive' THEN 1 END) as inactive_teachers
                FROM users WHERE role='teacher'";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);

// Pagination
$count_query = "SELECT COUNT(*) as total $base_query";
$count_result = mysqli_query($conn, $count_query);
$total_records = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_records / $per_page);
if ($page > $total_pages && $total_pages > 0) $page = $total_pages;
$offset = max(0, ($page - 1) * $per_page);

// Fetch teachers
$query = "SELECT * $base_query ORDER BY created_at DESC LIMIT $offset, $per_page";
$result = mysqli_query($conn, $query);

$teachers = [];
if (mysqli_num_rows($result) > 0) {
    while ($teacher = mysqli_fetch_assoc($result)) {
        $teachers[] = $teacher;
    }
}
ob_end_flush();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  
    
    <!-- Chart.js for charts -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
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
        .stat-card.inactive { border-left-color: #f59e0b; }
        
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
        .stat-icon.inactive { background: rgba(245, 158, 11, 0.1); color: #f59e0b; }
        
        .teacher-card {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 1rem;
            transition: all 0.3s ease;
        }
        
        .gradient-text {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .action-btn {
            transition: all 0.3s ease;
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-weight: 500;
            border: none;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        
        .action-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 6px rgba(37, 99, 235, 0.3);
        }
        
        .search-card {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border: 2px solid #e2e8f0;
            border-radius: 12px;
        }
        
        .table-container {
            overflow-x: auto;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
        }
        
        .table-header {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
        }
        
        .table-row {
            transition: all 0.3s ease;
            border-bottom: 1px solid #f3f4f6;
        }
        
        .table-row:hover {
            background: #f8fafc;
        }
        
        .badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        
        .badge-active { background: #dcfce7; color: #166534; }
        .badge-inactive { background: #fef3c7; color: #92400e; }
        .badge-banned { background: #fee2e2; color: #991b1b; }
        
        .action-icon {
            width: 32px;
            height: 32px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            text-decoration: none;
            border: none;
            cursor: pointer;
        }
        
        .action-icon.view { background: rgba(59, 130, 246, 0.1); color: #3b82f6; }
        .action-icon.edit { background: rgba(245, 158, 11, 0.1); color: #f59e0b; }
        .action-icon.delete { background: rgba(239, 68, 68, 0.1); color: #ef4444; }
        
        .action-icon:hover {
            transform: scale(1.1);
        }
        
        .pagination-btn {
            padding: 8px 16px;
            border: 1px solid #e5e7eb;
            background: white;
            color: #374151;
            border-radius: 6px;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        
        .pagination-btn:hover {
            background: #3b82f6;
            color: white;
            border-color: #3b82f6;
        }
        
        .pagination-btn.active {
            background: #3b82f6;
            color: white;
            border-color: #3b82f6;
        }
        
        .pagination-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            border-radius: 12px;
            color: white;
            font-weight: 600;
            z-index: 1000;
            animation: slideIn 0.3s ease;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .notification.success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border-left: 4px solid #059669;
        }
        
        .notification.error {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            border-left: 4px solid #dc2626;
        }
        
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        .fade-out {
            animation: fadeOut 0.5s ease forwards;
        }
        
        @keyframes fadeOut {
            from { opacity: 1; }
            to { opacity: 0; }
        }
        
        .search-loading {
            position: relative;
        }
        
        .search-loading::after {
            content: '';
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            width: 20px;
            height: 20px;
            border: 2px solid #f3f3f3;
            border-top: 2px solid #3498db;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: translateY(-50%) rotate(0deg); }
            100% { transform: translateY(-50%) rotate(360deg); }
        }
        
        .profile-avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.25rem;
        }
        
        .teacher-photo {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #e5e7eb;
        }
        
        .photo-placeholder {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 0.875rem;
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
                        <h1 class="text-2xl md:text-3xl font-bold">Teachers Management</h1>
                        <p class="text-gray-600 mt-1">Manage teaching staff and academic resources</p>
                    </div>
                    <div class="flex items-center gap-4">
                        <div class="text-right hidden md:block">
                           
                            <p class="text-sm text-gray-600 font-medium"><?php echo date('F j, Y'); ?></p>
                        </div>
                        <div class="relative">
                            <div class="profile-avatar">
                                <?php echo strtoupper(substr($_SESSION['user_name'] ?? 'A', 0, 1)); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stats Overview -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-8">
                <div class="stat-card total">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo number_format($stats['total_teachers']); ?></h3>
                            <p class="text-gray-600 text-sm mt-1">Total Teachers</p>
                        </div>
                        <div class="stat-icon total">
                            <i class="fas fa-chalkboard-teacher"></i>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-gray-100">
                        <div class="text-sm text-blue-600 flex items-center gap-1">
                            <i class="fas fa-users"></i>
                            <span>Teaching staff</span>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card active">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo number_format($stats['active_teachers']); ?></h3>
                            <p class="text-gray-600 text-sm mt-1">Active Teachers</p>
                        </div>
                        <div class="stat-icon active">
                            <i class="fas fa-user-check"></i>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-gray-100">
                        <div class="text-sm text-green-600 flex items-center gap-1">
                            <i class="fas fa-chart-line"></i>
                            <span><?php echo $stats['total_teachers'] > 0 ? round(($stats['active_teachers'] / $stats['total_teachers']) * 100) : 0; ?>% active rate</span>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card inactive">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo number_format($stats['inactive_teachers']); ?></h3>
                            <p class="text-gray-600 text-sm mt-1">Inactive Teachers</p>
                        </div>
                        <div class="stat-icon inactive">
                            <i class="fas fa-user-clock"></i>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-gray-100">
                        <div class="text-sm text-amber-600 flex items-center gap-1">
                            <i class="fas fa-exclamation-circle"></i>
                            <span>Requires attention</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-8">
                <a href="add_teacher.php" class="dashboard-card group text-center hover:border-blue-500 transition-all duration-300">
                    <div class="w-12 h-12 bg-blue-50 rounded-lg flex items-center justify-center mx-auto mb-3 group-hover:bg-blue-100 transition-colors">
                        <i class="fas fa-user-plus text-blue-600 text-xl"></i>
                    </div>
                    <p class="text-sm font-medium text-gray-800">Add New Teacher</p>
                </a>
                
                <a href="teacher_attendance.php" class="dashboard-card group text-center hover:border-green-500 transition-all duration-300">
                    <div class="w-12 h-12 bg-green-50 rounded-lg flex items-center justify-center mx-auto mb-3 group-hover:bg-green-100 transition-colors">
                        <i class="fas fa-clipboard-check text-green-600 text-xl"></i>
                    </div>
                    <p class="text-sm font-medium text-gray-800">Take Attendance</p>
                </a>
                
                <a href="timetable.php" class="dashboard-card group text-center hover:border-purple-500 transition-all duration-300">
                    <div class="w-12 h-12 bg-purple-50 rounded-lg flex items-center justify-center mx-auto mb-3 group-hover:bg-purple-100 transition-colors">
                        <i class="fas fa-calendar-alt text-purple-600 text-xl"></i>
                    </div>
                    <p class="text-sm font-medium text-gray-800">View Schedules</p>
                </a>
                
                <a href="export_teacher.php" class="dashboard-card group text-center hover:border-emerald-500 transition-all duration-300">
                    <div class="w-12 h-12 bg-emerald-50 rounded-lg flex items-center justify-center mx-auto mb-3 group-hover:bg-emerald-100 transition-colors">
                        <i class="fas fa-file-excel text-emerald-600 text-xl"></i>
                    </div>
                    <p class="text-sm font-medium text-gray-800">Export Excel</p>
                </a>
            </div>

            <!-- Search and Filter Section -->
            <div class="dashboard-card search-card mb-6">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-4 gap-4">
                    <h3 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                        <i class="fas fa-search text-blue-600"></i>
                        Search Teachers
                    </h3>
                    <div class="text-sm text-gray-600">
                        <span id="resultsText">
                            <?php if (!empty($search)): ?>
                                Found <span class="font-bold text-blue-600"><?php echo $total_records; ?></span> teacher(s) matching your search
                            <?php else: ?>
                                Showing <span class="font-bold text-blue-600"><?php echo $total_records; ?></span> total teachers
                            <?php endif; ?>
                        </span>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <!-- Search Input -->
                    <div class="md:col-span-3">
                        <div class="relative">
                            <input type="text" id="searchInput" value="<?php echo htmlspecialchars($search); ?>" 
                                placeholder="Search by name, ID, email, phone, or subjects..." 
                                class="w-full px-4 py-3 pl-12 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300">
                            <div class="absolute left-4 top-1/2 transform -translate-y-1/2">
                                <i class="fas fa-search text-gray-400"></i>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Action Buttons -->
                    <div class="flex gap-3">
                        <button type="button" id="searchBtn" class="action-btn flex-1 flex items-center justify-center">
                            <i class="fas fa-search mr-2"></i> Search
                        </button>
                        <button type="button" id="clearBtn" class="px-4 py-3 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 flex items-center justify-center">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- AJAX Messages Container -->
            <div id="ajaxMessage" class="hidden mb-4">
                <div id="ajaxMessageContent" class="px-4 py-3 rounded-lg"></div>
            </div>

            <!-- Teachers Table -->
            <div class="dashboard-card">
                <div class="table-container">
                    <table class="min-w-full">
                        <thead class="table-header">
                            <tr class="text-left text-gray-700 text-sm font-semibold">
                                <th class="py-4 px-6">Teacher ID</th>
                                <th class="py-4 px-6">Full Name</th>
                                <th class="py-4 px-6">Email</th>
                                <th class="py-4 px-6">Phone</th>
                                <th class="py-4 px-6">Subjects</th>
                                <th class="py-4 px-6">Status</th>
                                <th class="py-4 px-6 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-600 text-sm" id="teachersTableBody">
                            <?php if (count($teachers) > 0): ?>
                                <?php foreach ($teachers as $teacher): ?>
                                    <tr id="teacherRow_<?php echo $teacher['id']; ?>" class="table-row">
                                        <td class="py-4 px-6 font-medium text-gray-800">
                                            <div class="flex items-center">
                                                <div class="px-2 py-1 bg-blue-100 text-blue-700 text-xs font-bold rounded mr-2">
                                                    ID
                                                </div>
                                                <span class="font-mono text-sm"><?php echo htmlspecialchars($teacher['teacher_id'] ?? 'N/A'); ?></span>
                                            </div>
                                        </td>
                                        <td class="py-4 px-6">
                                            <div class="flex items-center">
                                                <div class="w-10 h-10 mr-3 flex-shrink-0">
                                                    <?php if (!empty($teacher['photo'])): ?>
                                                        <img src="../uploads/teachers/<?php echo htmlspecialchars($teacher['photo']); ?>" 
                                                             alt="<?php echo htmlspecialchars($teacher['full_name']); ?>"
                                                             class="w-10 h-10 rounded-full object-cover border-2 border-white shadow-sm"
                                                             onerror="this.onerror=null; this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHZpZXdCb3g9IjAgMCA0MCA0MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPHJlY3Qgd2lkdGg9IjQwIiBoZWlnaHQ9IjQwIiByeD0iMjAiIGZpbGw9IiM2NjdlZWEiLz4KPHRleHQgeD0iMjAiIHk9IjIyIiB0ZXh0LWFuY2hvcj0ibWlkZGxlIiBmb250LWZhbWlseT0iQXJpYWwiIGZvbnQtc2l6ZT0iMTQiIGZpbGw9IndoaXRlIiBmb250LXdlaWdodD0iYm9sZCI+CiAgICB7aW5pdGlhbH0KPC90ZXh0Pgo8L3N2Zz4K'.replace('{initial}', '<?php echo strtoupper(substr($teacher['full_name'], 0, 1)); ?>')">
                                                    <?php else: ?>
                                                        <div class="photo-placeholder">
                                                            <?php echo strtoupper(substr($teacher['full_name'], 0, 1)); ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <div>
                                                    <div class="font-medium text-gray-800"><?php echo htmlspecialchars($teacher['full_name']); ?></div>
                                                    <div class="text-xs text-gray-500">Joined <?php echo date('M Y', strtotime($teacher['created_at'])); ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-4 px-6">
                                            <div class="flex items-center">
                                                <i class="fas fa-envelope text-gray-400 mr-2 text-xs"></i>
                                                <?php echo htmlspecialchars($teacher['email']); ?>
                                            </div>
                                        </td>
                                        <td class="py-4 px-6">
                                            <?php if (!empty($teacher['phone'])): ?>
                                                <div class="flex items-center">
                                                    <i class="fas fa-phone text-gray-400 mr-2 text-xs"></i>
                                                    <?php echo htmlspecialchars($teacher['phone']); ?>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-gray-400">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-4 px-6">
                                            <div class="flex flex-wrap gap-1">
                                                <?php 
                                                $subjects = !empty($teacher['subjects']) ? explode(',', $teacher['subjects']) : [];
                                                $subjectCount = 0;
                                                foreach ($subjects as $subject): 
                                                    $subject = trim($subject);
                                                    if (!empty($subject) && $subjectCount < 2): 
                                                        $subjectCount++; ?>
                                                        <span class="px-2 py-1 bg-blue-50 text-blue-700 text-xs font-medium rounded">
                                                            <?php echo htmlspecialchars($subject); ?>
                                                        </span>
                                                    <?php endif;
                                                endforeach; 
                                                if (count($subjects) > 2): ?>
                                                    <span class="px-2 py-1 bg-gray-100 text-gray-600 text-xs font-medium rounded">
                                                        +<?php echo count($subjects) - 2; ?> more
                                                    </span>
                                                <?php endif; ?>
                                                <?php if (empty($subjects) || $subjectCount === 0): ?>
                                                    <span class="text-gray-400 text-xs">Not assigned</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="py-4 px-6">
                                            <?php if ($teacher['status'] == 'active'): ?>
                                                <span class="badge badge-active flex items-center gap-1">
                                                    <i class="fas fa-circle text-xs"></i>
                                                    Active
                                                </span>
                                            <?php elseif ($teacher['status'] == 'inactive'): ?>
                                                <span class="badge badge-inactive flex items-center gap-1">
                                                    <i class="fas fa-circle text-xs"></i>
                                                    Inactive
                                                </span>
                                            <?php elseif ($teacher['status'] == 'banned'): ?>
                                                <span class="badge badge-banned flex items-center gap-1">
                                                    <i class="fas fa-ban text-xs"></i>
                                                    Banned
                                                </span>
                                            <?php else: ?>
                                                <span class="badge flex items-center gap-1 bg-gray-100 text-gray-800">
                                                    <i class="fas fa-circle text-xs"></i>
                                                    <?php echo ucfirst($teacher['status']); ?>
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-4 px-6">
                                            <div class="flex items-center justify-center space-x-2">
                                                <a href="view_teacher.php?id=<?php echo $teacher['id']; ?>" class="action-icon view" title="View Details">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="add_teacher.php?edit_id=<?php echo $teacher['id']; ?>" class="action-icon edit" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <button class="action-icon delete btn-delete" 
                                                        title="Delete"
                                                        data-teacher-id="<?php echo $teacher['id']; ?>"
                                                        data-teacher-name="<?php echo htmlspecialchars($teacher['full_name']); ?>">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr id="noResultsRow">
                                    <td colspan="7" class="py-12 text-center">
                                        <div class="flex flex-col items-center justify-center">
                                            <i class="fas fa-chalkboard-teacher text-4xl text-gray-300 mb-4"></i>
                                            <?php if (!empty($search)): ?>
                                                <p class="text-lg font-medium text-gray-600 mb-2">No teachers found</p>
                                                <p class="text-gray-500">No results matching "<span class="font-semibold"><?php echo htmlspecialchars($search); ?></span>"</p>
                                                <button onclick="clearSearch()" class="text-blue-600 hover:underline mt-4 flex items-center gap-1">
                                                    <i class="fas fa-arrow-left"></i> View all teachers
                                                </button>
                                            <?php else: ?>
                                                <p class="text-lg font-medium text-gray-600 mb-2">No teachers available</p>
                                                <p class="text-gray-500">Get started by adding your first teacher</p>
                                                <a href="add_teacher.php" class="action-btn mt-4 inline-flex items-center gap-2">
                                                    <i class="fas fa-plus"></i> Add New Teacher
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div id="paginationContainer" class="mt-6">
                    <?php if ($total_pages > 1): ?>
                        <div class="flex flex-col sm:flex-row justify-between items-center gap-4">
                            <div class="text-sm text-gray-600">
                                Page <?php echo $page; ?> of <?php echo $total_pages; ?> • 
                                Showing <?php echo min($per_page, $total_records - $offset); ?> of <?php echo $total_records; ?> teachers
                            </div>
                            <nav class="inline-flex gap-1">
                                <!-- Previous Page Link -->
                                <?php if ($page > 1): ?>
                                    <a href="?page=<?php echo $page - 1; 
                                        echo !empty($search) ? '&search=' . urlencode($search) : ''; 
                                    ?>" class="pagination-btn flex items-center gap-1">
                                        <i class="fas fa-chevron-left text-xs"></i>
                                        Previous
                                    </a>
                                <?php else: ?>
                                    <span class="pagination-btn opacity-50 cursor-not-allowed flex items-center gap-1">
                                        <i class="fas fa-chevron-left text-xs"></i>
                                        Previous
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
                                        <span class="pagination-btn active">
                                            <?php echo $i; ?>
                                        </span>
                                    <?php else: ?>
                                        <a href="?page=<?php echo $i; 
                                            echo !empty($search) ? '&search=' . urlencode($search) : ''; 
                                        ?>" class="pagination-btn">
                                            <?php echo $i; ?>
                                        </a>
                                    <?php endif; ?>
                                <?php endfor; ?>

                                <!-- Next Page Link -->
                                <?php if ($page < $total_pages): ?>
                                    <a href="?page=<?php echo $page + 1; 
                                        echo !empty($search) ? '&search=' . urlencode($search) : ''; 
                                    ?>" class="pagination-btn flex items-center gap-1">
                                        Next
                                        <i class="fas fa-chevron-right text-xs"></i>
                                    </a>
                                <?php else: ?>
                                    <span class="pagination-btn opacity-50 cursor-not-allowed flex items-center gap-1">
                                        Next
                                        <i class="fas fa-chevron-right text-xs"></i>
                                    </span>
                                <?php endif; ?>
                            </nav>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <!-- JavaScript -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // AJAX Functions
        function showMessage(message, type = 'success') {
            // Remove existing notification
            const existingNotif = document.querySelector('.notification');
            if (existingNotif) {
                existingNotif.classList.add('fade-out');
                setTimeout(() => existingNotif.remove(), 500);
            }
            
            // Create new notification
            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            notification.innerHTML = `
                <div class="flex items-center">
                    <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'} mr-2"></i>
                    <span>${message}</span>
                </div>
            `;
            
            document.body.appendChild(notification);
            
            // Auto-remove after 5 seconds
            setTimeout(() => {
                notification.classList.add('fade-out');
                setTimeout(() => notification.remove(), 500);
            }, 5000);
        }

        // Clear search function
        function clearSearch() {
            const searchInput = document.getElementById('searchInput');
            if (searchInput) {
                searchInput.value = '';
            }
            performSearch('');
        }

        // Delete teacher function
        function deleteTeacher(teacherId, teacherName) {
            if (confirm(`Are you sure you want to delete teacher: ${teacherName}?\n\nThis action cannot be undone.`)) {
                
                const row = document.getElementById(`teacherRow_${teacherId}`);
                const button = document.querySelector(`[data-teacher-id="${teacherId}"]`);
                
                if (!row || !button) return;
                
                // Add loading state
                row.classList.add('opacity-50');
                const icon = button.querySelector('i');
                if (icon) {
                    icon.className = 'fas fa-spinner fa-spin';
                }
                button.style.pointerEvents = 'none';
                
                // Create form data
                const formData = new FormData();
                formData.append('action', 'delete_teacher');
                formData.append('teacher_id', teacherId);
                
                // AJAX request to delete teacher
                fetch('ajax_teachers.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showMessage(data.message, 'success');
                        
                        // Remove row with animation
                        row.style.transition = 'all 0.5s ease';
                        row.style.opacity = '0';
                        row.style.transform = 'translateX(-20px)';
                        
                        setTimeout(() => {
                            row.remove();
                            
                            // If no more rows, show message
                            const tableBody = document.getElementById('teachersTableBody');
                            if (tableBody && tableBody.children.length === 0) {
                                tableBody.innerHTML = `
                                    <tr id="noResultsRow">
                                        <td colspan="7" class="py-12 text-center">
                                            <div class="flex flex-col items-center justify-center">
                                                <i class="fas fa-chalkboard-teacher text-4xl text-gray-300 mb-4"></i>
                                                <p class="text-lg font-medium text-gray-600 mb-2">No teachers available</p>
                                                <p class="text-gray-500">Get started by adding your first teacher</p>
                                                <a href="add_teacher.php" class="action-btn mt-4 inline-flex items-center gap-2">
                                                    <i class="fas fa-plus"></i> Add New Teacher
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                `;
                            }
                        }, 500);
                        
                    } else {
                        showMessage(data.message, 'error');
                        // Restore button state
                        if (icon) {
                            icon.className = 'fas fa-trash';
                        }
                        button.style.pointerEvents = 'auto';
                        row.classList.remove('opacity-50');
                    }
                })
                .catch(error => {
                    showMessage('Network error occurred: ' + error.message, 'error');
                    // Restore button state
                    if (icon) {
                        icon.className = 'fas fa-trash';
                    }
                    button.style.pointerEvents = 'auto';
                    row.classList.remove('opacity-50');
                });
            }
        }

        // AJAX Search Function
        function performSearch(searchTerm, page = 1) {
            const tableBody = document.getElementById('teachersTableBody');
            const paginationContainer = document.getElementById('paginationContainer');
            const searchInput = document.getElementById('searchInput');
            const searchBtn = document.getElementById('searchBtn');
            
            if (!tableBody) return;
            
            // Show loading state
            tableBody.innerHTML = `
                <tr>
                    <td colspan="7" class="py-12 text-center">
                        <div class="flex flex-col items-center justify-center">
                            <i class="fas fa-spinner fa-spin text-3xl text-blue-500 mb-3"></i>
                            <p class="text-gray-600">Searching teachers...</p>
                        </div>
                    </td>
                </tr>
            `;
            
            if (searchInput) searchInput.classList.add('search-loading');
            if (searchBtn) {
                searchBtn.disabled = true;
                const icon = searchBtn.querySelector('i');
                if (icon) {
                    icon.className = 'fas fa-spinner fa-spin mr-2';
                }
                searchBtn.innerHTML = icon ? icon.outerHTML + ' Searching...' : '<i class="fas fa-spinner fa-spin mr-2"></i> Searching...';
            }
            
            // Create AJAX request
            const xhr = new XMLHttpRequest();
            xhr.open('POST', 'ajax_search_teachers.php', true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            
            xhr.onload = function() {
                if (searchInput) searchInput.classList.remove('search-loading');
                if (searchBtn) {
                    searchBtn.disabled = false;
                    const icon = searchBtn.querySelector('i');
                    if (icon) {
                        icon.className = 'fas fa-search mr-2';
                    }
                    searchBtn.innerHTML = icon ? icon.outerHTML + ' Search' : '<i class="fas fa-search mr-2"></i> Search';
                }
                
                if (xhr.status === 200) {
                    try {
                        const response = JSON.parse(xhr.responseText);
                        
                        if (response.success) {
                            // Update table body
                            tableBody.innerHTML = response.html;
                            
                            // Update pagination
                            if (paginationContainer) {
                                paginationContainer.innerHTML = response.pagination;
                            }
                            
                            // Update results text
                            const resultsText = document.getElementById('resultsText');
                            if (resultsText && response.total_records !== undefined) {
                                if (searchTerm) {
                                    resultsText.innerHTML = `Found <span class="font-bold text-blue-600">${response.total_records}</span> teacher(s) matching your search`;
                                } else {
                                    resultsText.innerHTML = `Showing <span class="font-bold text-blue-600">${response.total_records}</span> total teachers`;
                                }
                            }
                            
                            // Re-attach delete event listeners
                            document.querySelectorAll('.btn-delete').forEach(button => {
                                button.addEventListener('click', function() {
                                    const teacherId = this.getAttribute('data-teacher-id');
                                    const teacherName = this.getAttribute('data-teacher-name');
                                    deleteTeacher(teacherId, teacherName);
                                });
                            });
                            
                        } else {
                            tableBody.innerHTML = `
                                <tr>
                                    <td colspan="7" class="py-12 text-center">
                                        <div class="text-red-500">
                                            <i class="fas fa-exclamation-triangle text-3xl mb-3"></i>
                                            <p>Error loading results</p>
                                        </div>
                                    </td>
                                </tr>
                            `;
                        }
                    } catch (e) {
                        tableBody.innerHTML = `
                            <tr>
                                <td colspan="7" class="py-12 text-center">
                                    <div class="text-red-500">
                                        <i class="fas fa-exclamation-triangle text-3xl mb-3"></i>
                                        <p>Error loading results</p>
                                    </div>
                                </td>
                            </tr>
                        `;
                    }
                }
            };
            
            // Send request
            xhr.send('search=' + encodeURIComponent(searchTerm) + '&page=' + page);
        }

        // Event Listeners
        const searchInput = document.getElementById('searchInput');
        const searchBtn = document.getElementById('searchBtn');
        const clearBtn = document.getElementById('clearBtn');
        
        // Search button click
        if (searchBtn) {
            searchBtn.addEventListener('click', function() {
                const searchTerm = searchInput ? searchInput.value.trim() : '';
                performSearch(searchTerm);
            });
        }
        
        // Clear button click
        if (clearBtn) {
            clearBtn.addEventListener('click', function() {
                clearSearch();
            });
        }
        
        // Enter key in search input
        if (searchInput) {
            searchInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    const searchTerm = searchInput.value.trim();
                    performSearch(searchTerm);
                }
            });
        }
        
        // Real-time search with debounce
        let searchTimeout;
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                const searchTerm = searchInput.value.trim();
                
                if (searchTerm.length === 0 || searchTerm.length >= 2) {
                    searchTimeout = setTimeout(() => {
                        performSearch(searchTerm);
                    }, 500);
                }
            });
        }
        
        // Delete buttons
        document.querySelectorAll('.btn-delete').forEach(button => {
            button.addEventListener('click', function() {
                const teacherId = this.getAttribute('data-teacher-id');
                const teacherName = this.getAttribute('data-teacher-name');
                deleteTeacher(teacherId, teacherName);
            });
        });
        
        // Pagination links
        document.addEventListener('click', function(e) {
            if (e.target.closest('a') && (e.target.closest('nav') || e.target.closest('.pagination-btn'))) {
                const link = e.target.closest('a');
                if (link.getAttribute('href') && link.getAttribute('href').includes('page=')) {
                    e.preventDefault();
                    const url = new URL(link.href, window.location.origin);
                    const searchTerm = url.searchParams.get('search') || '';
                    const page = url.searchParams.get('page') || 1;
                    
                    if (searchInput) searchInput.value = searchTerm;
                    performSearch(searchTerm, page);
                    
                    // Scroll to top
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }
            }
        });
        
        // Image error handling
        document.addEventListener('error', function(e) {
            if (e.target.tagName === 'IMG' && e.target.src.includes('../uploads/teachers/')) {
                const initial = e.target.alt ? e.target.alt.charAt(0).toUpperCase() : 'T';
                e.target.src = `data:image/svg+xml;base64,${btoa(`
                    <svg width="40" height="40" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect width="40" height="40" rx="20" fill="#667eea"/>
                        <text x="20" y="22" text-anchor="middle" font-family="Arial" font-size="14" fill="white" font-weight="bold">
                            ${initial}
                        </text>
                    </svg>
                `)}`;
                e.target.onerror = null;
            }
        }, true);
    });
    </script>
</body>
</html>

<?php
include 'include/footer.php';
mysqli_close($conn);
?>