<?php
ob_start();
include 'include/header.php';
include '../config/conn.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Handle delete operation
if (isset($_GET['delete_id'])) {
    $delete_id = mysqli_real_escape_string($conn, $_GET['delete_id']);
    
    // Get parent data to delete the picture file
    $query = "SELECT picture FROM parents WHERE id = $delete_id";
    $result = mysqli_query($conn, $query);
    $parent = mysqli_fetch_assoc($result);
    
    if ($parent['picture'] && file_exists($parent['picture'])) {
        unlink($parent['picture']);
    }
    
    // Delete parent record
    $query = "DELETE FROM parents WHERE id = $delete_id";
    if (mysqli_query($conn, $query)) {
        $_SESSION['message'] = "Parent deleted successfully";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Error deleting parent: " . mysqli_error($conn);
        $_SESSION['message_type'] = "error";
    }
    
    header('Location: parents.php');
    exit();
}

// Handle Excel export
if (isset($_GET['export_excel'])) {
    // Fetch all parents from database
    $query = "SELECT * FROM parents ORDER BY created_at DESC";
    $result = mysqli_query($conn, $query);
    
    // Set headers for Excel file download
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="parents_export_' . date('Y-m-d') . '.xls"');
    
    // Start Excel content
    echo "ID\tFull Name\tUsername\tEmail\tGender\tDate of Birth\tContact\tAddress\tCreated At\n";
    
    if (mysqli_num_rows($result) > 0) {
        while ($parent = mysqli_fetch_assoc($result)) {
            echo $parent['id'] . "\t";
            echo $parent['fullname'] . "\t";
            echo $parent['username'] . "\t";
            echo $parent['email'] . "\t";
            echo $parent['gender'] . "\t";
            echo $parent['birth'] . "\t";
            echo $parent['contact'] . "\t";
            echo str_replace(["\r", "\n", "\t"], " ", $parent['address']) . "\t";
            echo $parent['created_at'] . "\n";
        }
    }
    exit();
}

// Initialize search and pagination variables
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10; // Number of records per page

// Build the base query
$base_query = "FROM parents WHERE 1=1";
if (!empty($search)) {
    $base_query .= " AND (fullname LIKE '%$search%' OR username LIKE '%$search%' OR email LIKE '%$search%' OR contact LIKE '%$search%')";
}

// Get total number of records for pagination
$count_query = "SELECT COUNT(*) as total $base_query";
$count_result = mysqli_query($conn, $count_query);
$total_records = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_records / $per_page);

// Ensure page is within valid range
if ($page < 1) $page = 1;
if ($page > $total_pages && $total_pages > 0) $page = $total_pages;

// Calculate offset - ensure it's not negative
$offset = max(0, ($page - 1) * $per_offset);

// Build the main query with pagination
$query = "SELECT * $base_query ORDER BY created_at DESC LIMIT $offset, $per_page";
$result = mysqli_query($conn, $query);

// Get stats for cards
$stats_query = "SELECT 
                COUNT(*) as total_parents,
                SUM(CASE WHEN gender = 'Male' THEN 1 ELSE 0 END) as male_parents,
                SUM(CASE WHEN gender = 'Female' THEN 1 ELSE 0 END) as female_parents,
                COUNT(DISTINCT DATE(created_at)) as active_days
                FROM parents";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);

ob_end_flush();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parents Management - Admin Dashboard</title>
    
    <style>
        .dashboard-card {
            background: white;
            border-radius: 12px;
            
            padding: 1.5rem;
            transition: all 0.3s ease;
        }
        

        
        .gradient-text {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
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
        .stat-card.male { border-left-color: #10b981; }
        .stat-card.female { border-left-color: #8b5cf6; }
        .stat-card.days { border-left-color: #f59e0b; }
        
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
        .stat-icon.male { background: rgba(16, 185, 129, 0.1); color: #10b981; }
        .stat-icon.female { background: rgba(139, 92, 246, 0.1); color: #8b5cf6; }
        .stat-icon.days { background: rgba(245, 158, 11, 0.1); color: #f59e0b; }
        
        .quick-action-card {
            transition: all 0.2s ease;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 1.25rem;
            text-align: center;
            background: white;
            cursor: pointer;
        }
        
        .quick-action-card:hover {
            background: #f8fafc;
            border-color: #3b82f6;
            transform: translateY(-1px);
            box-shadow: 0 4px 6px rgba(59, 130, 246, 0.1);
        }
        
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 16px 24px;
            border-radius: 8px;
            z-index: 1001;
            opacity: 0;
            transform: translateX(100%);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .notification.show {
            opacity: 1;
            transform: translateX(0);
        }
        
        .notification.success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        
        .notification.error {
            background: #fee2e2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }
        
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            border: 1px solid transparent;
        }
        
        .alert-success {
            background-color: #d1fae5;
            border-color: #a7f3d0;
            color: #065f46;
        }
        
        .alert-error {
            background-color: #fee2e2;
            border-color: #fecaca;
            color: #b91c1c;
        }
        
        .parent-card {
            transition: all 0.3s ease;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
        }
        
        .parent-card:hover {
            border-color: #3b82f6;
            box-shadow: 0 4px 6px rgba(59, 130, 246, 0.1);
        }
        
        .gender-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .badge-male {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        
        .badge-female {
            background: #ede9fe;
            color: #5b21b6;
            border: 1px solid #ddd6fe;
        }
    </style>
</head>
<body class="bg-gray-50">
    <main class="main">
        <!-- Notification Container -->
        <div id="notification" class="notification"></div>

        <div class="container mx-auto px-4 py-8">
            <!-- Header Section -->
            <div class="mb-8">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                    <div>
                        <h1 class="text-2xl md:text-3xl font-bold t">Parents Management</h1>
                        <p class="text-gray-600 mt-1">Manage and view all parent records in the system</p>
                    </div>
                    <div class="flex items-center gap-4">
                        <div class="text-right hidden md:block">
                         
                            <p class="text-sm text-gray-600 font-medium"><?php echo date('l, F j, Y'); ?></p>
                        </div>
                        <a href="dashboard.php" class="flex items-center gap-2 bg-gray-100 hover:bg-gray-200 text-gray-800 px-4 py-2 rounded-lg transition-colors">
                            <i class="fas fa-arrow-left"></i>
                            Back to Dashboard
                        </a>
                    </div>
                </div>
            </div>

            <!-- Display PHP messages -->
            <?php if (isset($_SESSION['message'])): ?>
                <div id="php-message" class="alert <?php echo $_SESSION['message_type'] == 'success' ? 'alert-success' : 'alert-error'; ?> mb-4">
                    <div class="flex items-center gap-2">
                        <i class="fas <?php echo $_SESSION['message_type'] == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                        <span><?php echo htmlspecialchars($_SESSION['message']); ?></span>
                    </div>
                </div>
                <?php 
                unset($_SESSION['message']);
                unset($_SESSION['message_type']);
                ?>
            <?php endif; ?>

            <!-- Statistics -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
                <div class="stat-card total">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo $stats['total_parents'] ?? 0; ?></h3>
                            <p class="text-gray-600 text-sm mt-1">Total Parents</p>
                        </div>
                        <div class="stat-icon total">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card male">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo $stats['male_parents'] ?? 0; ?></h3>
                            <p class="text-gray-600 text-sm mt-1">Male Parents</p>
                        </div>
                        <div class="stat-icon male">
                            <i class="fas fa-male"></i>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card female">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo $stats['female_parents'] ?? 0; ?></h3>
                            <p class="text-gray-600 text-sm mt-1">Female Parents</p>
                        </div>
                        <div class="stat-icon female">
                            <i class="fas fa-female"></i>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card days">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo $stats['active_days'] ?? 0; ?></h3>
                            <p class="text-gray-600 text-sm mt-1">Active Days</p>
                        </div>
                        <div class="stat-icon days">
                            <i class="far fa-calendar-alt"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-8">
                <a href="add_parent.php" class="quick-action-card group">
                    <div class="w-10 h-10 bg-blue-50 rounded-lg flex items-center justify-center mx-auto mb-3 group-hover:bg-blue-100 transition-colors">
                        <i class="fas fa-user-plus text-blue-600 text-lg"></i>
                    </div>
                    <p class="text-sm font-medium text-gray-800">Add Parent</p>
                </a>
                
                <a href="?export_excel=1" class="quick-action-card group">
                    <div class="w-10 h-10 bg-green-50 rounded-lg flex items-center justify-center mx-auto mb-3 group-hover:bg-green-100 transition-colors">
                        <i class="fas fa-file-excel text-green-600 text-lg"></i>
                    </div>
                    <p class="text-sm font-medium text-gray-800">Export Excel</p>
                </a>
                
                <button onclick="printParentsList()" class="quick-action-card group">
                    <div class="w-10 h-10 bg-purple-50 rounded-lg flex items-center justify-center mx-auto mb-3 group-hover:bg-purple-100 transition-colors">
                        <i class="fas fa-print text-purple-600 text-lg"></i>
                    </div>
                    <p class="text-sm font-medium text-gray-800">Print List</p>
                </button>
                
                <button onclick="refreshPage()" class="quick-action-card group">
                    <div class="w-10 h-10 bg-orange-50 rounded-lg flex items-center justify-center mx-auto mb-3 group-hover:bg-orange-100 transition-colors">
                        <i class="fas fa-sync-alt text-orange-600 text-lg"></i>
                    </div>
                    <p class="text-sm font-medium text-gray-800">Refresh</p>
                </button>
            </div>

            <!-- Main Content -->
            <div class="dashboard-card">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
                    <h2 class="text-xl font-bold ">Parents List</h2>
                    <div class="text-sm text-gray-600">
                        Showing <?php echo min($per_page, $total_records); ?> of <?php echo $total_records; ?> parent(s)
                    </div>
                </div>

                <!-- Search and Export Section -->
                <div class="mb-6">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <!-- Search Form -->
                        <form method="GET" action="" class="md:col-span-2">
                            <div class="relative">
                                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                                    placeholder="Search by name, username, email or contact..." 
                                    class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 bg-white pr-10">
                                <button type="submit" class="absolute right-3 top-2.5 text-gray-500 hover:text-blue-600">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </form>
                        
                        <!-- Add New Button -->
                        <a href="add_parent.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2.5 rounded-lg font-medium transition-colors flex items-center justify-center gap-2">
                            <i class="fas fa-plus"></i>
                            Add New Parent
                        </a>
                    </div>
                </div>

                <!-- Results Count -->
                <div class="mb-4">
                    <?php if (!empty($search)): ?>
                        <div class="bg-blue-50 border border-blue-200 rounded-lg p-3">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <i class="fas fa-search text-blue-600"></i>
                                    <span class="text-sm text-blue-700">
                                        Found <?php echo $total_records; ?> result(s) for "<?php echo htmlspecialchars($search); ?>"
                                    </span>
                                </div>
                                <a href="parents.php" class="text-blue-600 hover:text-blue-800 text-sm font-medium flex items-center gap-1">
                                    <i class="fas fa-times"></i>
                                    Clear search
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Parents Table -->
                <div class="overflow-x-auto">
                    <table class="min-w-full bg-white">
                        <thead class="bg-gray-100 text-gray-700">
                            <tr>
                                <th class="py-3 px-4 text-left font-medium">Parent</th>
                                <th class="py-3 px-4 text-left font-medium">Details</th>
                                <th class="py-3 px-4 text-left font-medium">Contact</th>
                                <th class="py-3 px-4 text-left font-medium">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-600">
                            <?php if (mysqli_num_rows($result) > 0): ?>
                                <?php while ($parent = mysqli_fetch_assoc($result)): ?>
                                    <tr class="border-b border-gray-200 hover:bg-gray-50">
                                        <!-- Parent Info -->
                                        <td class="py-3 px-4">
                                            <div class="flex items-center gap-3">
                                                <?php if ($parent['picture']): ?>
                                                    <img src="<?php echo $parent['picture']; ?>" alt="Parent Photo" 
                                                         class="w-12 h-12 rounded-full object-cover border-2 border-gray-200">
                                                <?php else: ?>
                                                    <div class="w-12 h-12 rounded-full bg-gray-100 border-2 border-gray-200 flex items-center justify-center">
                                                        <i class="fas fa-user text-gray-400"></i>
                                                    </div>
                                                <?php endif; ?>
                                                <div>
                                                    <p class="font-medium text-gray-800"><?php echo htmlspecialchars($parent['fullname']); ?></p>
                                                    <p class="text-sm text-gray-500">@<?php echo htmlspecialchars($parent['username']); ?></p>
                                                </div>
                                            </div>
                                        </td>
                                        
                                        <!-- Details -->
                                        <td class="py-3 px-4">
                                            <div class="space-y-1">
                                                <p class="text-sm">
                                                    <span class="gender-badge badge-<?php echo strtolower($parent['gender']); ?>">
                                                        <?php echo $parent['gender']; ?>
                                                    </span>
                                                </p>
                                                <p class="text-sm text-gray-500">
                                                    <i class="fas fa-birthday-cake mr-1"></i>
                                                    <?php echo date('M j, Y', strtotime($parent['birth'])); ?>
                                                </p>
                                            </div>
                                        </td>
                                        
                                        <!-- Contact -->
                                        <td class="py-3 px-4">
                                            <div class="space-y-1">
                                                <p class="text-sm">
                                                    <i class="fas fa-envelope mr-2 text-blue-500"></i>
                                                    <?php echo htmlspecialchars($parent['email']); ?>
                                                </p>
                                                <p class="text-sm text-gray-500">
                                                    <i class="fas fa-phone mr-2 text-green-500"></i>
                                                    <?php echo htmlspecialchars($parent['contact']); ?>
                                                </p>
                                            </div>
                                        </td>
                                        
                                        <!-- Actions -->
                                        <td class="py-3 px-4">
                                            <div class="flex items-center gap-2">
                                                <a href="add_parent.php?edit_id=<?php echo $parent['id']; ?>" 
                                                   class="bg-blue-100 hover:bg-blue-200 text-blue-600 px-3 py-1.5 rounded-lg text-sm font-medium transition-colors flex items-center gap-2"
                                                   title="Edit Parent">
                                                    <i class="fas fa-edit"></i>
                                                    <span class="hidden md:inline">Edit</span>
                                                </a>
                                                <a href="parents.php?delete_id=<?php echo $parent['id']; ?>" 
                                                   class="bg-red-100 hover:bg-red-200 text-red-600 px-3 py-1.5 rounded-lg text-sm font-medium transition-colors flex items-center gap-2"
                                                   title="Delete Parent"
                                                   onclick="return confirmDelete(<?php echo $parent['id']; ?>, '<?php echo addslashes($parent['fullname']); ?>');">
                                                    <i class="fas fa-trash"></i>
                                                    <span class="hidden md:inline">Delete</span>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="py-12 px-4 text-center">
                                        <?php if (!empty($search)): ?>
                                            <div class="max-w-md mx-auto">
                                                <i class="fas fa-search text-4xl text-gray-300 mb-4"></i>
                                                <h3 class="text-lg font-medium text-gray-600">No parents found</h3>
                                                <p class="text-gray-500 mt-2 mb-4">No parents found matching "<?php echo htmlspecialchars($search); ?>"</p>
                                                <a href="parents.php" class="text-blue-600 hover:text-blue-800 font-medium flex items-center justify-center gap-2">
                                                    <i class="fas fa-arrow-left"></i>
                                                    View all parents
                                                </a>
                                            </div>
                                        <?php else: ?>
                                            <div class="max-w-md mx-auto">
                                                <i class="fas fa-users text-4xl text-gray-300 mb-4"></i>
                                                <h3 class="text-lg font-medium text-gray-600">No parents yet</h3>
                                                <p class="text-gray-500 mt-2 mb-4">Start by adding your first parent to the system</p>
                                                <a href="add_parent.php" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2.5 rounded-lg font-medium transition-colors inline-flex items-center gap-2">
                                                    <i class="fas fa-plus"></i>
                                                    Add First Parent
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
                <div class="flex flex-col md:flex-row justify-between items-center mt-6 pt-6 border-t border-gray-200 gap-4">
                    <div class="text-sm text-gray-600">
                        Page <?php echo $page; ?> of <?php echo $total_pages; ?>
                    </div>
                    
                    <nav class="inline-flex  shadow-sm -space-x-px">
                        <!-- Previous Page Link -->
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" 
                               class="py-2 px-3 border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50 rounded-l-lg transition-colors">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        <?php else: ?>
                            <span class="py-2 px-3 border border-gray-300 bg-gray-100 text-sm font-medium text-gray-400 rounded-l-lg">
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
                                <a href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" 
                                   class="py-2 px-4 border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors">
                                    <?php echo $i; ?>
                                </a>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <!-- Next Page Link -->
                        <?php if ($page < $total_pages): ?>
                            <a href="?page=<?php echo $page + 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" 
                               class="py-2 px-3 border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50 rounded-r-lg transition-colors">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php else: ?>
                            <span class="py-2 px-3 border border-gray-300 bg-gray-100 text-sm font-medium text-gray-400 rounded-r-lg">
                                <i class="fas fa-chevron-right"></i>
                            </span>
                        <?php endif; ?>
                    </nav>
                    
                    <!-- Export Button -->
                    <a href="?export_excel=1<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" 
                       class="bg-green-600 hover:bg-green-700 text-white px-4 py-2.5 rounded-lg font-medium transition-colors flex items-center gap-2">
                        <i class="fas fa-file-excel"></i>
                        Export to Excel
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script>
    // Show notification function
    function showNotification(message, type) {
        const notification = document.getElementById('notification');
        notification.textContent = message;
        notification.className = `notification ${type}`;
        
        // Show notification
        setTimeout(() => {
            notification.classList.add('show');
        }, 10);
        
        // Auto-hide after 5 seconds
        setTimeout(() => {
            notification.classList.remove('show');
        }, 5000);
    }

    // Confirm delete function
    function confirmDelete(id, name) {
        return confirm(`Are you sure you want to delete parent "${name}"?\n\nThis action cannot be undone.`);
    }

    // Print parents list
    function printParentsList() {
        window.print();
    }

    // Refresh page
    function refreshPage() {
        window.location.reload();
    }

    // Auto-hide PHP messages after 5 seconds
    document.addEventListener('DOMContentLoaded', function() {
        const phpMessage = document.getElementById('php-message');
        if (phpMessage) {
            setTimeout(() => {
                phpMessage.style.opacity = '0';
                phpMessage.style.transition = 'opacity 0.5s ease';
                setTimeout(() => {
                    phpMessage.style.display = 'none';
                }, 500);
            }, 5000);
        }
        
        // Add search focus
        const searchInput = document.querySelector('input[name="search"]');
        if (searchInput) {
            searchInput.focus();
        }
    });

    // Keyboard shortcuts
    document.addEventListener('keydown', function(e) {
        // Ctrl/Cmd + F for search focus
        if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
            e.preventDefault();
            const searchInput = document.querySelector('input[name="search"]');
            if (searchInput) {
                searchInput.focus();
                searchInput.select();
            }
        }
        
        // Ctrl/Cmd + N for new parent
        if ((e.ctrlKey || e.metaKey) && e.key === 'n') {
            e.preventDefault();
            window.location.href = 'add_parent.php';
        }
        
        // Escape to clear search
        if (e.key === 'Escape') {
            const searchInput = document.querySelector('input[name="search"]');
            if (searchInput && searchInput.value) {
                window.location.href = 'parents.php';
            }
        }
    });
    </script>
</body>
</html>

<?php
include 'include/footer.php';
mysqli_close($conn);
?>