<?php
date_default_timezone_set('Africa/Lagos');
// terms.php
include 'include/header.php';
include '../config/conn.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Function to check and update term status based on dates
function updateTermStatus($conn) {
    $today = date('Y-m-d');
    
    $query = "SELECT id, start_date, end_date, status FROM terms";
    $result = mysqli_query($conn, $query);
    
    while ($term = mysqli_fetch_assoc($result)) {
        $term_id = $term['id'];
        $start_date = $term['start_date'];
        $end_date = $term['end_date'];
        $current_status = $term['status'];
        
        if ($today > $end_date && $current_status == 'active') {
            $update_query = "UPDATE terms SET status = 'inactive' WHERE id = ?";
            $stmt = mysqli_prepare($conn, $update_query);
            mysqli_stmt_bind_param($stmt, 'i', $term_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
        
        if ($today >= $start_date && $today <= $end_date && $current_status == 'inactive') {
            $check_active = "SELECT COUNT(*) as count FROM terms WHERE status = 'active' AND id != ?";
            $stmt = mysqli_prepare($conn, $check_active);
            mysqli_stmt_bind_param($stmt, 'i', $term_id);
            mysqli_stmt_execute($stmt);
            $result_check = mysqli_stmt_get_result($stmt);
            $row = mysqli_fetch_assoc($result_check);
            mysqli_stmt_close($stmt);
            
            if ($row['count'] == 0) {
                $activate_query = "UPDATE terms SET status = 'active' WHERE id = ?";
                $stmt = mysqli_prepare($conn, $activate_query);
                mysqli_stmt_bind_param($stmt, 'i', $term_id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        }
    }
}

// Run status update on page load
updateTermStatus($conn);

// Get form messages from session if they exist
$success = '';
$error = '';
$form_data = [
    'term_name' => '',
    'start_date' => '',
    'end_date' => '',
    'academic_year' => ''
];

if (isset($_SESSION['form_message'])) {
    $success = $_SESSION['form_message']['success'] ?? '';
    $error = $_SESSION['form_message']['error'] ?? '';
    $form_data = $_SESSION['form_message']['form_data'] ?? $form_data;
    unset($_SESSION['form_message']); // Clear the message after use
}

// Get all terms
$terms_query = "SELECT * FROM terms ORDER BY 
    CASE WHEN status = 'active' THEN 1 ELSE 2 END,
    start_date DESC,
    term_name";
$terms_result = mysqli_query($conn, $terms_query);

// Get current active term
$current_term_query = "SELECT * FROM terms WHERE status = 'active' LIMIT 1";
$current_term_result = mysqli_query($conn, $current_term_query);
$current_term = mysqli_fetch_assoc($current_term_result);

// Get unique academic years for filtering
$years_query = "SELECT DISTINCT academic_year FROM terms ORDER BY academic_year DESC";
$years_result = mysqli_query($conn, $years_query);

// Get today's date for status checking
$today = date('Y-m-d');
$today_date = new DateTime($today); // Add this line for DateTime object
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Management - <?php echo $_SESSION['user_name'] ?? 'Administrator'; ?></title>
  
    
    <style>
        /* All your CSS styles from the original file */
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
        
        .stat-card.active { border-left-color: #10b981; }
        .stat-card.upcoming { border-left-color: #3b82f6; }
        .stat-card.completed { border-left-color: #8b5cf6; }
        .stat-card.total { border-left-color: #f59e0b; }
        
        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        
        .stat-icon.active { background: rgba(16, 185, 129, 0.1); color: #10b981; }
        .stat-icon.upcoming { background: rgba(59, 130, 246, 0.1); color: #3b82f6; }
        .stat-icon.completed { background: rgba(139, 92, 246, 0.1); color: #8b5cf6; }
        .stat-icon.total { background: rgba(245, 158, 11, 0.1); color: #f59e0b; }
        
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
        
        .term-status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        
        .badge-active { background: #dcfce7; color: #166534; }
        .badge-inactive { background: #e5e7eb; color: #374151; }
        .badge-expired { background: #fee2e2; color: #991b1b; }
        .badge-upcoming { background: #dbeafe; color: #1e40af; }
        .badge-current { background: #fef3c7; color: #92400e; }
        
        .event-card {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 1rem;
            transition: all 0.3s ease;
        }
        
        .event-card:hover {
            border-color: #3b82f6;
            background: #f8fafc;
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
        
        .form-message {
            animation: slideDown 0.3s ease-out;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Action buttons styling */
        .action-btn {
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.875rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            transition: all 0.2s;
            border: none;
            cursor: pointer;
        }
        .action-btn i {
            font-size: 0.875rem;
        }
        .btn-edit { background: #3b82f6; color: white; }
        .btn-edit:hover { background: #2563eb; }
        .btn-activate { background: #10b981; color: white; }
        .btn-activate:hover { background: #059669; }
        .btn-deactivate { background: #f59e0b; color: white; }
        .btn-deactivate:hover { background: #d97706; }
        .btn-delete { background: #ef4444; color: white; }
        .btn-delete:hover { background: #dc2626; }
    </style>
</head>
<body class="bg-gray-50">
    <main class="main">
        <div class="container mx-auto px-4 py-6">
            <!-- Header Section -->
            <div class="mb-8">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                    <div>
                        <h1 class="text-2xl md:text-3xl font-bold text-gray-800">Exam & Term Management</h1>
                        <p class="text-gray-600 mt-1">Manage academic terms and examination schedules</p>
                    </div>
                    <div class="flex items-center gap-4">
                        <div class="text-right hidden md:block">
                            <p class="text-sm text-gray-600"><?php echo date('l, F j, Y'); ?></p>
                            <?php if ($current_term): ?>
                                <p class="text-sm text-green-600 font-medium">
                                    <i class="fas fa-calendar-check mr-1"></i> 
                                    Active: <?php echo htmlspecialchars($current_term['term_name']); ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stats Overview -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
                <div class="stat-card total">
                    <div class="flex items-center justify-between">
                        <div>
                            <?php
                            $total_terms = mysqli_num_rows($terms_result);
                            mysqli_data_seek($terms_result, 0);
                            ?>
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo $total_terms; ?></h3>
                            <p class="text-gray-600 text-sm mt-1">Total Terms</p>
                        </div>
                        <div class="stat-icon total">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-gray-100">
                        <div class="text-sm text-blue-600 flex items-center gap-1">
                            <i class="fas fa-book"></i>
                            <span>Academic Management</span>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card active">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo $current_term ? 1 : 0; ?></h3>
                            <p class="text-gray-600 text-sm mt-1">Active Term</p>
                        </div>
                        <div class="stat-icon active">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-gray-100">
                        <div class="text-sm text-green-600 flex items-center gap-1">
                            <i class="fas fa-calendar-check"></i>
                            <?php if ($current_term): ?>
                                <span><?php echo htmlspecialchars($current_term['term_name']); ?></span>
                            <?php else: ?>
                                <span>No active term</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <?php
                $upcoming_count = 0;
                $completed_count = 0;
                
                mysqli_data_seek($terms_result, 0);
                while($term = mysqli_fetch_assoc($terms_result)) {
                    $term_start = new DateTime($term['start_date']);
                    $term_end = new DateTime($term['end_date']);
                    
                    if ($today_date < $term_start) {
                        $upcoming_count++;
                    } elseif ($today_date > $term_end) {
                        $completed_count++;
                    }
                }
                mysqli_data_seek($terms_result, 0);
                ?>
                
                <div class="stat-card upcoming">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo $upcoming_count; ?></h3>
                            <p class="text-gray-600 text-sm mt-1">Upcoming Terms</p>
                        </div>
                        <div class="stat-icon upcoming">
                            <i class="fas fa-calendar-plus"></i>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-gray-100">
                        <div class="text-sm text-blue-600 flex items-center gap-1">
                            <i class="fas fa-clock"></i>
                            <span>Future schedules</span>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card completed">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo $completed_count; ?></h3>
                            <p class="text-gray-600 text-sm mt-1">Completed Terms</p>
                        </div>
                        <div class="stat-icon completed">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-gray-100">
                        <div class="text-sm text-purple-600 flex items-center gap-1">
                            <i class="fas fa-history"></i>
                            <span>Past records</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Success/Error Messages -->
            <?php if (!empty($success)): ?>
                <div class="form-message bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                    <div class="flex items-center">
                        <i class="fas fa-check-circle mr-2"></i>
                        <span><?php echo $success; ?></span>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($error)): ?>
                <div class="form-message bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-triangle mr-2"></i>
                        <span><?php echo $error; ?></span>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Quick Actions -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-8">
                <button onclick="document.getElementById('addTermForm').scrollIntoView({behavior: 'smooth'})" 
                        class="quick-action-card group cursor-pointer">
                    <div class="w-10 h-10 bg-blue-50 rounded-lg flex items-center justify-center mx-auto mb-3 group-hover:bg-blue-100 transition-colors">
                        <i class="fas fa-plus-circle text-blue-600 text-lg"></i>
                    </div>
                    <p class="text-sm font-medium text-gray-800">Add New Term</p>
                </button>
                
                <a href="manage_exams.php" class="quick-action-card group">
                    <div class="w-10 h-10 bg-green-50 rounded-lg flex items-center justify-center mx-auto mb-3 group-hover:bg-green-100 transition-colors">
                        <i class="fas fa-file-alt text-green-600 text-lg"></i>
                    </div>
                    <p class="text-sm font-medium text-gray-800">Manage Exams</p>
                </a>
                
                <a href="exam_schedule.php" class="quick-action-card group">
                    <div class="w-10 h-10 bg-purple-50 rounded-lg flex items-center justify-center mx-auto mb-3 group-hover:bg-purple-100 transition-colors">
                        <i class="fas fa-calendar-day text-purple-600 text-lg"></i>
                    </div>
                    <p class="text-sm font-medium text-gray-800">Exam Schedule</p>
                </a>
                
                <a href="grades.php" class="quick-action-card group">
                    <div class="w-10 h-10 bg-orange-50 rounded-lg flex items-center justify-center mx-auto mb-3 group-hover:bg-orange-100 transition-colors">
                        <i class="fas fa-chart-line text-orange-600 text-lg"></i>
                    </div>
                    <p class="text-sm font-medium text-gray-800">Grades & Results</p>
                </a>
            </div>

            <!-- Main Content Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
                <!-- Left Column -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Current Active Term -->
                    <div class="dashboard-card">
                        <div class="flex justify-between items-center mb-6">
                            <h2 class="text-xl font-bold text-gray-800 gradient-text">Current Academic Term</h2>
                            <span class="text-sm text-gray-600">Today: <?php echo date('M j, Y'); ?></span>
                        </div>
                        
                        <?php if ($current_term): 
                            $current_end_date = new DateTime($current_term['end_date']);
                            $is_expired = $today_date > $current_end_date;
                        ?>
                        <div class="bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-200 rounded-xl p-6">
                            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                                <div>
                                    <div class="flex items-center gap-3 mb-4">
                                        <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                                            <i class="fas fa-calendar-star text-blue-600 text-xl"></i>
                                        </div>
                                        <div>
                                            <h3 class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($current_term['term_name']); ?></h3>
                                            <p class="text-gray-600">Academic Year: <?php echo htmlspecialchars($current_term['academic_year']); ?></p>
                                        </div>
                                    </div>
                                    
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div class="bg-white p-4 rounded-lg border">
                                            <p class="text-sm text-gray-600 mb-1">Start Date</p>
                                            <p class="font-semibold text-gray-800">
                                                <?php echo date('F j, Y', strtotime($current_term['start_date'])); ?>
                                            </p>
                                        </div>
                                        <div class="bg-white p-4 rounded-lg border">
                                            <p class="text-sm text-gray-600 mb-1">End Date</p>
                                            <p class="font-semibold text-gray-800">
                                                <?php echo date('F j, Y', strtotime($current_term['end_date'])); ?>
                                            </p>
                                        </div>
                                    </div>
                                    
                                    <div class="mt-4 flex items-center gap-2">
                                        <span class="term-status-badge <?php echo $is_expired ? 'badge-expired' : 'badge-active'; ?>">
                                            <i class="fas <?php echo $is_expired ? 'fa-exclamation-triangle' : 'fa-check-circle'; ?> mr-1"></i>
                                            <?php echo $is_expired ? 'Expired' : 'Active'; ?>
                                        </span>
                                        <?php if ($is_expired): ?>
                                            <span class="text-sm text-red-600">
                                                <i class="fas fa-info-circle mr-1"></i> This term has ended
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="text-right">
                                    <div class="text-4xl font-bold text-blue-600 mb-2">
                                        <?php
                                        $days_left = $today_date->diff($current_end_date)->days;
                                        if ($is_expired) {
                                            echo 'Ended';
                                        } elseif ($days_left == 0) {
                                            echo 'Today';
                                        } elseif ($days_left == 1) {
                                            echo '1 day';
                                        } else {
                                            echo $days_left . ' days';
                                        }
                                        ?>
                                    </div>
                                    <p class="text-sm text-gray-600">
                                        <?php echo $is_expired ? 'since term ended' : 'remaining'; ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                        <?php else: ?>
                        <div class="bg-gradient-to-r from-yellow-50 to-orange-50 border border-yellow-200 rounded-xl p-8 text-center">
                            <i class="fas fa-calendar-exclamation text-yellow-500 text-4xl mb-4"></i>
                            <h3 class="text-xl font-semibold text-yellow-800 mb-2">No Active Term</h3>
                            <p class="text-yellow-700 mb-4">No term is currently marked as active. Please set a term as active to use it for academic tracking.</p>
                            <button onclick="document.getElementById('addTermForm').scrollIntoView({behavior: 'smooth'})" 
                                    class="bg-yellow-600 hover:bg-yellow-700 text-white px-6 py-2 rounded-lg">
                                <i class="fas fa-plus-circle mr-2"></i> Add New Term
                            </button>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Add New Term Form -->
                    <div id="addTermForm" class="dashboard-card">
                        <div class="flex items-center justify-between mb-6">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-plus text-blue-600"></i>
                                </div>
                                <h2 class="text-xl font-bold text-gray-800">Add New Academic Term</h2>
                            </div>
                        </div>
                        
                        <form method="POST" action="create_term.php" class="space-y-4">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label for="term_name" class="block text-sm font-medium text-gray-700 mb-2">
                                        <i class="fas fa-tag mr-1"></i> Term Name
                                    </label>
                                    <select id="term_name" name="term_name" required 
                                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                        <option value="">Select Term</option>
                                        <option value="First Term" <?php echo $form_data['term_name'] == 'First Term' ? 'selected' : ''; ?>>First Term</option>
                                        <option value="Second Term" <?php echo $form_data['term_name'] == 'Second Term' ? 'selected' : ''; ?>>Second Term</option>
                                        <option value="Third Term" <?php echo $form_data['term_name'] == 'Third Term' ? 'selected' : ''; ?>>Third Term</option>
                                        <option value="Summer Term" <?php echo $form_data['term_name'] == 'Summer Term' ? 'selected' : ''; ?>>Summer Term</option>
                                    </select>
                                </div>
                                
                                <div>
                                    <label for="academic_year" class="block text-sm font-medium text-gray-700 mb-2">
                                        <i class="fas fa-graduation-cap mr-1"></i> Academic Year
                                    </label>
                                    <input type="text" id="academic_year" name="academic_year" required 
                                           placeholder="e.g., 2025/2026"
                                           value="<?php echo htmlspecialchars($form_data['academic_year']); ?>"
                                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                </div>
                            </div>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label for="start_date" class="block text-sm font-medium text-gray-700 mb-2">
                                        <i class="fas fa-calendar-plus mr-1"></i> Start Date
                                    </label>
                                    <input type="date" id="start_date" name="start_date" required 
                                           value="<?php echo htmlspecialchars($form_data['start_date']); ?>"
                                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                </div>
                                
                                <div>
                                    <label for="end_date" class="block text-sm font-medium text-gray-700 mb-2">
                                        <i class="fas fa-calendar-minus mr-1"></i> End Date
                                    </label>
                                    <input type="date" id="end_date" name="end_date" required 
                                           value="<?php echo htmlspecialchars($form_data['end_date']); ?>"
                                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                </div>
                            </div>
                            
                            <div class="pt-4 border-t border-gray-200">
                                <button type="submit" name="add_term" 
                                        class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg font-medium flex items-center gap-2">
                                    <i class="fas fa-plus-circle"></i> Add Term
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Terms List -->
                    <div class="dashboard-card">
                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-indigo-100 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-list-alt text-indigo-600"></i>
                                </div>
                                <h2 class="text-xl font-bold text-gray-800">All Academic Terms</h2>
                            </div>
                            
                            <div class="flex items-center gap-3">
                                <span class="text-sm text-gray-600">Filter by Year:</span>
                                <select id="yearFilter" class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="">All Years</option>
                                    <?php 
                                    mysqli_data_seek($years_result, 0);
                                    while($year = mysqli_fetch_assoc($years_result)): 
                                    ?>
                                        <option value="<?php echo htmlspecialchars($year['academic_year']); ?>">
                                            <?php echo htmlspecialchars($year['academic_year']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>
                        
                        <?php if (mysqli_num_rows($terms_result) > 0): ?>
                            <div class="overflow-x-auto rounded-lg border border-gray-200">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Term</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Duration</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Status</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-200" id="termsTable">
                                        <?php 
                                        mysqli_data_seek($terms_result, 0);
                                        while($term = mysqli_fetch_assoc($terms_result)): 
                                            $is_active = $term['status'] == 'active';
                                            $is_current = $current_term && $current_term['id'] == $term['id'];
                                            
                                            $term_start = new DateTime($term['start_date']);
                                            $term_end = new DateTime($term['end_date']);
                                            $has_ended = $today_date > $term_end;
                                            $is_upcoming = $today_date < $term_start;
                                            $is_current_date = ($today_date >= $term_start && $today_date <= $term_end);
                                            $days = $term_start->diff($term_end)->days + 1;
                                        ?>
                                            <tr class="hover:bg-gray-50 term-row" 
                                                data-year="<?php echo htmlspecialchars($term['academic_year']); ?>"
                                                data-end-date="<?php echo $term['end_date']; ?>">
                                                <td class="px-6 py-4">
                                                    <div class="flex items-center">
                                                        <div class="flex-shrink-0 h-10 w-10 bg-blue-100 rounded-lg flex items-center justify-center mr-3">
                                                            <i class="fas fa-calendar text-blue-600"></i>
                                                        </div>
                                                        <div>
                                                            <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($term['term_name']); ?></div>
                                                            <div class="text-sm text-gray-500"><?php echo htmlspecialchars($term['academic_year']); ?></div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="px-6 py-4">
                                                    <div class="text-sm text-gray-900">
                                                        <?php echo date('M j, Y', strtotime($term['start_date'])); ?> - 
                                                        <?php echo date('M j, Y', strtotime($term['end_date'])); ?>
                                                    </div>
                                                    <div class="text-xs text-gray-500"><?php echo $days; ?> days</div>
                                                </td>
                                                <td class="px-6 py-4">
                                                    <?php if ($is_current): ?>
                                                        <span class="term-status-badge badge-active">
                                                            <i class="fas fa-star mr-1"></i> Active
                                                        </span>
                                                    <?php elseif ($has_ended): ?>
                                                        <span class="term-status-badge badge-expired">
                                                            <i class="fas fa-calendar-times mr-1"></i> Expired
                                                        </span>
                                                    <?php elseif ($is_upcoming): ?>
                                                        <span class="term-status-badge badge-upcoming">
                                                            <i class="fas fa-clock mr-1"></i> Upcoming
                                                        </span>
                                                    <?php elseif ($is_current_date): ?>
                                                        <span class="term-status-badge badge-current">
                                                            <i class="fas fa-calendar-check mr-1"></i> Current
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="term-status-badge badge-inactive">
                                                            <i class="fas fa-pause-circle mr-1"></i> Inactive
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="px-6 py-4">
                                                    <div class="flex space-x-2">
                                                        <!-- Edit Button -->
                                                        <button onclick="openEditModal(<?php echo $term['id']; ?>, 
                                                            '<?php echo addslashes($term['term_name']); ?>', 
                                                            '<?php echo $term['start_date']; ?>', 
                                                            '<?php echo $term['end_date']; ?>', 
                                                            '<?php echo addslashes($term['academic_year']); ?>')" 
                                                                class="action-btn btn-edit">
                                                            <i class="fas fa-edit"></i> Edit
                                                        </button>
                                                        
                                                        <!-- Activate Button (shown for inactive terms that haven't ended) -->
                                                        <?php if (!$is_active && !$has_ended): ?>
                                                            <form method="POST" action="activate_term.php" class="inline">
                                                                <input type="hidden" name="term_id" value="<?php echo $term['id']; ?>">
                                                                <button type="submit" name="set_active" 
                                                                        class="action-btn btn-activate">
                                                                    <i class="fas fa-toggle-on"></i> Activate
                                                                </button>
                                                            </form>
                                                        <?php endif; ?>
                                                        
                                                        <!-- Deactivate Button (NEW - shown for active terms) -->
                                                        <?php if ($is_active): ?>
                                                            <form method="POST" action="deactivate_term.php" class="inline" 
                                                                  onsubmit="return confirm('Are you sure you want to deactivate this term?');">
                                                                <input type="hidden" name="term_id" value="<?php echo $term['id']; ?>">
                                                                <button type="submit" name="deactivate_term" 
                                                                        class="action-btn btn-deactivate">
                                                                    <i class="fas fa-toggle-off"></i> Deactivate
                                                                </button>
                                                            </form>
                                                        <?php endif; ?>
                                                        
                                                        <!-- Delete Button -->
                                                        <button onclick="confirmDelete(<?php echo $term['id']; ?>, '<?php echo addslashes($term['term_name']); ?>', <?php echo $has_ended ? 'true' : 'false'; ?>)" 
                                                                class="action-btn btn-delete">
                                                            <i class="fas fa-trash"></i> Delete
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-12 text-gray-500">
                                <i class="fas fa-calendar-times text-4xl mb-4 opacity-50"></i>
                                <p class="text-lg font-medium mb-2">No terms found</p>
                                <p class="text-sm">Start by adding academic terms using the form above</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Right Column -->
                <div class="space-y-6">
                    <!-- Quick Tips -->
                    <div class="dashboard-card">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-lightbulb text-purple-600"></i>
                            </div>
                            <h3 class="text-lg font-semibold text-gray-800">Quick Tips</h3>
                        </div>
                        
                        <div class="space-y-3">
                            <div class="bg-blue-50 p-4 rounded-lg">
                                <div class="flex items-start gap-3">
                                    <i class="fas fa-info-circle text-blue-500 mt-1"></i>
                                    <div>
                                        <p class="text-sm font-medium text-blue-800 mb-1">Active Term</p>
                                        <p class="text-xs text-blue-700">Only one term can be active at a time for attendance and academic tracking.</p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="bg-green-50 p-4 rounded-lg">
                                <div class="flex items-start gap-3">
                                    <i class="fas fa-calendar-check text-green-500 mt-1"></i>
                                    <div>
                                        <p class="text-sm font-medium text-green-800 mb-1">Term Dates</p>
                                        <p class="text-xs text-green-700">Ensure term dates don't overlap within the same academic year.</p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="bg-yellow-50 p-4 rounded-lg">
                                <div class="flex items-start gap-3">
                                    <i class="fas fa-exclamation-triangle text-yellow-500 mt-1"></i>
                                    <div>
                                        <p class="text-sm font-medium text-yellow-800 mb-1">Delete Active Terms</p>
                                        <p class="text-xs text-yellow-700">You must deactivate a term first before you can delete it.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Upcoming Terms -->
                    <div class="dashboard-card">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-lg font-semibold text-gray-800">Upcoming Terms</h3>
                            <span class="text-xs text-gray-500">Next 30 days</span>
                        </div>
                        
                        <div class="space-y-3">
                            <?php
                            $upcoming_terms = [];
                            $next_month = new DateTime();
                            $next_month->modify('+30 days');
                            
                            mysqli_data_seek($terms_result, 0);
                            while($term = mysqli_fetch_assoc($terms_result)) {
                                $term_start = new DateTime($term['start_date']);
                                if ($term_start > $today_date && $term_start <= $next_month) {
                                    $upcoming_terms[] = $term;
                                }
                            }
                            mysqli_data_seek($terms_result, 0);
                            
                            if (!empty($upcoming_terms)): 
                                foreach ($upcoming_terms as $term): 
                                    $term_start = new DateTime($term['start_date']);
                                    $days_until = $today_date->diff($term_start)->days;
                            ?>
                                <div class="event-card">
                                    <div class="flex items-start gap-3">
                                        <div class="flex-shrink-0 w-10 h-10 bg-blue-50 rounded-lg flex items-center justify-center">
                                            <span class="text-blue-600 font-bold text-sm">
                                                <?php echo date('d', strtotime($term['start_date'])); ?>
                                            </span>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <h4 class="text-sm font-medium text-gray-800 truncate">
                                                <?php echo htmlspecialchars($term['term_name']); ?>
                                            </h4>
                                            <div class="text-xs text-gray-500 mt-1">
                                                <?php echo htmlspecialchars($term['academic_year']); ?>
                                            </div>
                                            <div class="flex items-center gap-2 text-xs text-gray-500 mt-1">
                                                <i class="far fa-calendar"></i>
                                                <span>Starts in <?php echo $days_until; ?> days</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center py-8 text-gray-500">
                                    <i class="far fa-calendar text-3xl mb-3 opacity-50"></i>
                                    <p class="text-sm">No upcoming terms</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Recent Activity -->
                    <div class="dashboard-card">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-10 h-10 bg-orange-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-history text-orange-600"></i>
                            </div>
                            <h3 class="text-lg font-semibold text-gray-800">Recent Activity</h3>
                        </div>
                        
                        <div class="space-y-3">
                            <div class="flex items-start p-3 bg-gray-50 rounded-lg">
                                <div class="p-2 bg-green-100 text-green-600 rounded mr-3">
                                    <i class="fas fa-plus"></i>
                                </div>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-800">Term Management</p>
                                    <p class="text-xs text-gray-600">Manage academic terms and schedules</p>
                                    <p class="text-xs text-gray-400 mt-1">Active now</p>
                                </div>
                            </div>
                            
                            <div class="flex items-start p-3 bg-gray-50 rounded-lg">
                                <div class="p-2 bg-blue-100 text-blue-600 rounded mr-3">
                                    <i class="fas fa-user-check"></i>
                                </div>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-800">Attendance</p>
                                    <p class="text-xs text-gray-600">Track student and teacher attendance</p>
                                    <p class="text-xs text-gray-400 mt-1">Daily activity</p>
                                </div>
                            </div>
                            
                            <div class="flex items-start p-3 bg-gray-50 rounded-lg">
                                <div class="p-2 bg-purple-100 text-purple-600 rounded mr-3">
                                    <i class="fas fa-file-invoice-dollar"></i>
                                </div>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-800">Fee Management</p>
                                    <p class="text-xs text-gray-600">Process payments and invoices</p>
                                    <p class="text-xs text-gray-400 mt-1">Regular updates</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Edit Term Modal -->
    <div id="editModal" class="fixed inset-0 bg-gray-800 bg-opacity-75 flex items-center justify-center hidden z-50">
        <div class="bg-white rounded-xl w-11/12 md:w-1/2 max-w-2xl shadow-2xl">
            <div class="border-b px-6 py-4 flex justify-between items-center">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-edit text-blue-600"></i>
                    </div>
                    <h3 class="text-lg font-medium text-gray-800">Edit Term</h3>
                </div>
                <button onclick="closeModal('editModal')" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>
            <form method="POST" action="edit_term.php" id="editForm">
                <input type="hidden" name="term_id" id="edit_term_id">
                
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label for="edit_term_name" class="block text-sm font-medium text-gray-700 mb-2">Term Name</label>
                            <select id="edit_term_name" name="term_name" required
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                <option value="">Select Term</option>
                                <option value="First Term">First Term</option>
                                <option value="Second Term">Second Term</option>
                                <option value="Third Term">Third Term</option>
                                <option value="Summer Term">Summer Term</option>
                            </select>
                        </div>
                        
                        <div>
                            <label for="edit_academic_year" class="block text-sm font-medium text-gray-700 mb-2">Academic Year</label>
                            <input type="text" id="edit_academic_year" name="academic_year" required 
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>
                        
                        <div>
                            <label for="edit_start_date" class="block text-sm font-medium text-gray-700 mb-2">Start Date</label>
                            <input type="date" id="edit_start_date" name="start_date" required 
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>
                        
                        <div>
                            <label for="edit_end_date" class="block text-sm font-medium text-gray-700 mb-2">End Date</label>
                            <input type="date" id="edit_end_date" name="end_date" required 
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>
                    </div>
                    <div class="bg-blue-50 p-4 rounded-lg">
                        <div class="flex items-start gap-2">
                            <i class="fas fa-info-circle text-blue-500 mt-0.5"></i>
                            <p class="text-sm text-blue-700">If you update the end date to a past date, the term will be automatically deactivated.</p>
                        </div>
                    </div>
                </div>
                <div class="border-t px-6 py-4 flex justify-end space-x-3">
                    <button type="button" class="bg-gray-300 hover:bg-gray-400 text-gray-800 px-4 py-2 rounded-lg font-medium" 
                            onclick="closeModal('editModal')">Cancel</button>
                    <button type="submit" name="edit_term" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-medium">
                        Update Term
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="fixed inset-0 bg-gray-800 bg-opacity-75 flex items-center justify-center hidden z-50">
        <div class="bg-white rounded-xl w-11/12 md:w-1/3 max-w-md shadow-2xl">
            <div class="border-b px-6 py-4">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 bg-red-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-exclamation-triangle text-red-600"></i>
                    </div>
                    <h3 class="text-lg font-medium text-gray-800">Confirm Delete</h3>
                </div>
            </div>
            <div class="p-6">
                <p id="deleteMessage" class="text-gray-700 mb-4"></p>
                <div class="bg-red-50 border border-red-200 rounded-lg p-4 text-sm text-red-700 hidden" id="deleteWarning">
                    <div class="flex items-start gap-2">
                        <i class="fas fa-exclamation-circle mt-0.5"></i>
                        <span id="warningText"></span>
                    </div>
                </div>
            </div>
            <div class="border-t px-6 py-4 flex justify-end space-x-3">
                <button type="button" class="bg-gray-300 hover:bg-gray-400 text-gray-800 px-4 py-2 rounded-lg font-medium" 
                        onclick="closeModal('deleteModal')">Cancel</button>
                <form method="POST" action="delete_term.php" id="deleteForm" class="inline">
                    <input type="hidden" name="term_id" id="delete_term_id">
                    <button type="submit" name="delete_term" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg font-medium">
                        Delete
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Set default dates if form is empty
        const today = new Date().toISOString().split('T')[0];
        const startDateInput = document.getElementById('start_date');
        const endDateInput = document.getElementById('end_date');
        
        // Only set defaults if the input is empty (not from form_data)
        if (startDateInput && !startDateInput.value) {
            startDateInput.value = today;
        }
        
        if (endDateInput && !endDateInput.value) {
            const endDate = new Date();
            endDate.setMonth(endDate.getMonth() + 3);
            endDateInput.value = endDate.toISOString().split('T')[0];
        }
        
        // Set default academic year if empty
        const academicYearInput = document.getElementById('academic_year');
        if (academicYearInput && !academicYearInput.value) {
            const currentYear = new Date().getFullYear();
            const nextYear = currentYear + 1;
            academicYearInput.value = `${currentYear}/${nextYear}`;
        }
        
        // Initialize filter
        initYearFilter();
        
        // Highlight expired active terms
        highlightExpiredTerms();
        
        // Auto-hide success messages after 5 seconds
        setTimeout(function() {
            const successMessages = document.querySelectorAll('.form-message.bg-green-100');
            successMessages.forEach(msg => {
                msg.style.transition = 'opacity 0.5s ease';
                msg.style.opacity = '0';
                setTimeout(() => msg.remove(), 500);
            });
        }, 5000);
    });
    
    function initYearFilter() {
        const yearFilter = document.getElementById('yearFilter');
        if (yearFilter) {
            yearFilter.addEventListener('change', function() {
                const selectedYear = this.value;
                const rows = document.querySelectorAll('.term-row');
                
                rows.forEach(row => {
                    const rowYear = row.getAttribute('data-year');
                    if (!selectedYear || rowYear === selectedYear) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });
        }
    }
    
    function openEditModal(id, name, startDate, endDate, academicYear) {
        document.getElementById('edit_term_id').value = id;
        
        const termSelect = document.getElementById('edit_term_name');
        termSelect.value = name;
        
        document.getElementById('edit_start_date').value = startDate;
        document.getElementById('edit_end_date').value = endDate;
        document.getElementById('edit_academic_year').value = academicYear;
        
        document.getElementById('editModal').classList.remove('hidden');
        document.body.style.overflow = 'hidden'; // Prevent scrolling
    }
    
    function confirmDelete(id, name, hasEnded) {
        document.getElementById('delete_term_id').value = id;
        
        let message = `Are you sure you want to delete the term "${name}"?`;
        const warningDiv = document.getElementById('deleteWarning');
        const warningText = document.getElementById('warningText');
        
        if (hasEnded) {
            message += " This term has already ended.";
            warningText.textContent = "This term has ended and can be safely deleted if not in use.";
            warningDiv.classList.remove('hidden');
        } else {
            warningText.textContent = "This term is still within its date range. Are you sure you want to delete it?";
            warningDiv.classList.remove('hidden');
        }
        
        document.getElementById('deleteMessage').textContent = message;
        document.getElementById('deleteModal').classList.remove('hidden');
        document.body.style.overflow = 'hidden'; // Prevent scrolling
    }
    
    function closeModal(modalId) {
        document.getElementById(modalId).classList.add('hidden');
        document.body.style.overflow = 'auto'; // Re-enable scrolling
    }
    
    function highlightExpiredTerms() {
        const today = new Date().toISOString().split('T')[0];
        const rows = document.querySelectorAll('.term-row');
        
        rows.forEach(row => {
            const endDate = row.getAttribute('data-end-date');
            if (endDate < today) {
                const statusCell = row.querySelector('.term-status-badge');
                if (statusCell && statusCell.classList.contains('badge-active')) {
                    statusCell.classList.remove('badge-active');
                    statusCell.classList.add('badge-expired');
                    statusCell.innerHTML = '<i class="fas fa-exclamation-triangle mr-1"></i> Expired';
                }
            }
        });
    }
    
    // Close modals when clicking outside
    document.addEventListener('click', function(event) {
        const modals = ['editModal', 'deleteModal'];
        modals.forEach(modalId => {
            const modal = document.getElementById(modalId);
            if (event.target === modal) {
                closeModal(modalId);
            }
        });
    });
    
    // Validate date inputs
    document.querySelectorAll('input[type="date"]').forEach(input => {
        input.addEventListener('change', function() {
            const startDateInput = document.getElementById('start_date');
            const endDateInput = document.getElementById('end_date');
            
            if (startDateInput && endDateInput && startDateInput.value && endDateInput.value) {
                if (startDateInput.value >= endDateInput.value) {
                    alert('End date must be after start date');
                    this.value = '';
                }
            }
            
            // Also validate edit form dates
            const editStartDate = document.getElementById('edit_start_date');
            const editEndDate = document.getElementById('edit_end_date');
            
            if (editStartDate && editEndDate && editStartDate.value && editEndDate.value) {
                if (editStartDate.value >= editEndDate.value) {
                    alert('End date must be after start date');
                    this.value = '';
                }
            }
        });
    });
    
    // Prevent form resubmission on page refresh
    if (window.history.replaceState) {
        window.history.replaceState(null, null, window.location.href);
    }
    </script>
</body>
</html>

<?php
include 'include/footer.php';
mysqli_close($conn);
?>