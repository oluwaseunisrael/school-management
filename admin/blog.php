<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
ob_start();

include 'include/header.php';
include '../config/conn.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$admin_id = $_SESSION['user_id'];
$admin_name = $_SESSION['user_name'];

// Helper function to safely escape values
function safe_html($value) {
    if ($value === null || $value === '') {
        return '';
    }
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// Pagination setup
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Search and filter
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$category = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$status = $_GET['status'] ?? '';
$author = isset($_GET['author']) ? (int)$_GET['author'] : 0;

$where = [];
$params = [];
$types = '';

if (!empty($search)) {
    $where[] = "(bp.title LIKE ? OR bp.excerpt LIKE ? OR bp.content LIKE ?)";
    $params = array_fill(0, 3, "%$search%");
    $types .= 'sss';
}

if ($category > 0) {
    $where[] = "bp.category_id = ?";
    $params[] = $category;
    $types .= 'i';
}

if (!empty($status) && in_array($status, ['published', 'draft', 'archived'])) {
    $where[] = "bp.status = ?";
    $params[] = $status;
    $types .= 's';
}

if ($author > 0) {
    $where[] = "bp.author_id = ?";
    $params[] = $author;
    $types .= 'i';
}

$whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Handle actions
$action = $_GET['action'] ?? '';
$id = $_GET['id'] ?? 0;

// Delete post
if ($action == 'delete' && $id) {
    // Check if user has permission
    $checkSql = "SELECT author_id FROM blog_posts WHERE id = ?";
    $checkStmt = mysqli_prepare($conn, $checkSql);
    mysqli_stmt_bind_param($checkStmt, "i", $id);
    mysqli_stmt_execute($checkStmt);
    $checkResult = mysqli_stmt_get_result($checkStmt);
    $post = mysqli_fetch_assoc($checkResult);
    
    if ($post && ($post['author_id'] == $_SESSION['user_id'] || $_SESSION['user_role'] == 'admin')) {
        // Delete post image if exists
        $imgSql = "SELECT featured_image FROM blog_posts WHERE id = ?";
        $imgStmt = mysqli_prepare($conn, $imgSql);
        mysqli_stmt_bind_param($imgStmt, "i", $id);
        mysqli_stmt_execute($imgStmt);
        $imgResult = mysqli_stmt_get_result($imgStmt);
        $imgData = mysqli_fetch_assoc($imgResult);
        
        if ($imgData['featured_image'] && file_exists('uploads/blog/' . $imgData['featured_image'])) {
            unlink('uploads/blog/' . $imgData['featured_image']);
        }
        
        // Delete post
        $deleteSql = "DELETE FROM blog_posts WHERE id = ?";
        $deleteStmt = mysqli_prepare($conn, $deleteSql);
        mysqli_stmt_bind_param($deleteStmt, "i", $id);
        
        if (mysqli_stmt_execute($deleteStmt)) {
            $_SESSION['message'] = "Post deleted successfully!";
            $_SESSION['message_type'] = "success";
        } else {
            $_SESSION['message'] = "Error deleting post.";
            $_SESSION['message_type'] = "error";
        }
    } else {
        $_SESSION['message'] = "You don't have permission to delete this post.";
        $_SESSION['message_type'] = "error";
    }
    header("Location: blog.php");
    exit();
}

// Toggle featured status
if ($action == 'toggle_featured' && $id) {
    $toggleSql = "UPDATE blog_posts SET featured = NOT featured WHERE id = ?";
    $toggleStmt = mysqli_prepare($conn, $toggleSql);
    mysqli_stmt_bind_param($toggleStmt, "i", $id);
    mysqli_stmt_execute($toggleStmt);
    header("Location: blog.php");
    exit();
}

// Toggle status
if ($action == 'toggle_status' && $id) {
    $statusSql = "SELECT status FROM blog_posts WHERE id = ?";
    $statusStmt = mysqli_prepare($conn, $statusSql);
    mysqli_stmt_bind_param($statusStmt, "i", $id);
    mysqli_stmt_execute($statusStmt);
    $statusResult = mysqli_stmt_get_result($statusStmt);
    $postStatus = mysqli_fetch_assoc($statusResult);
    
    $newStatus = $postStatus['status'] == 'published' ? 'draft' : 'published';
    
    $updateSql = "UPDATE blog_posts SET status = ? WHERE id = ?";
    $updateStmt = mysqli_prepare($conn, $updateSql);
    mysqli_stmt_bind_param($updateStmt, "si", $newStatus, $id);
    mysqli_stmt_execute($updateStmt);
    
    header("Location: blog.php");
    exit();
}

// Fetch blog posts
$sql = "SELECT bp.*, 
        bc.name as category_name, bc.color as category_color,
        u.full_name as author_name,
        DATE_FORMAT(bp.created_at, '%b %e, %Y') as formatted_date,
        DATE_FORMAT(bp.published_at, '%b %e, %Y') as published_date
        FROM blog_posts bp
        LEFT JOIN blog_categories bc ON bp.category_id = bc.id
        LEFT JOIN users u ON bp.author_id = u.id
        $whereClause
        ORDER BY bp.created_at DESC
        LIMIT ?, ?";
        
$params[] = $offset;
$params[] = $limit;
$types .= 'ii';

$stmt = mysqli_prepare($conn, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Count total posts
$countSql = "SELECT COUNT(*) as total FROM blog_posts bp $whereClause";
$countStmt = mysqli_prepare($conn, $countSql);
if (!empty($params)) {
    $countParams = array_slice($params, 0, -2); // Remove limit params
    $countTypes = substr($types, 0, -2);
    if (!empty($countParams)) {
        mysqli_stmt_bind_param($countStmt, $countTypes, ...$countParams);
    }
}
mysqli_stmt_execute($countStmt);
$countResult = mysqli_stmt_get_result($countStmt);
$totalData = mysqli_fetch_assoc($countResult);
$totalPosts = $totalData['total'];
$totalPages = ceil($totalPosts / $limit);

// Fetch categories for filter
$catSql = "SELECT id, name FROM blog_categories WHERE status = 'active' ORDER BY name";
$catResult = mysqli_query($conn, $catSql);

// Fetch authors for filter
$authorSql = "SELECT DISTINCT u.id, u.full_name 
              FROM blog_posts bp
              JOIN users u ON bp.author_id = u.id
              ORDER BY u.full_name";
$authorResult = mysqli_query($conn, $authorSql);

ob_end_flush();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Blog Posts - Adinoheight College</title>
    
    <style>
        .dashboard-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            transition: all 0.3s ease;
        }
        
        .form-section {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .section-header {
            display: flex;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid #f3f4f6;
        }
        
        .section-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            margin-right: 12px;
        }
        
        .section-icon.filter { background: rgba(59, 130, 246, 0.1); color: #3b82f6; }
        .section-icon.stats { background: rgba(16, 185, 129, 0.1); color: #10b981; }
        
        .gradient-text {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .form-label {
            display: block;
            color: #374151;
            font-size: 0.875rem;
            font-weight: 500;
            margin-bottom: 0.5rem;
        }
        
        .form-input {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 0.875rem;
            transition: all 0.3s ease;
            background: #f9fafb;
        }
        
        .form-input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
            background: white;
        }
        
        .form-select {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 0.875rem;
            transition: all 0.3s ease;
            background: #f9fafb;
        }
        
        .action-btn {
            transition: all 0.3s ease;
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            border: none;
            cursor: pointer;
        }
        
        .action-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 6px rgba(37, 99, 235, 0.3);
        }
        
        .action-btn.secondary {
            background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%);
        }
        
        .action-btn.secondary:hover {
            box-shadow: 0 4px 6px rgba(75, 85, 99, 0.3);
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
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .animate-fade-in {
            animation: fadeIn 0.5s ease-out forwards;
        }
        
        .header-section {
            margin-bottom: 2rem;
        }
        
        /* Blog Post Cards */
        .posts-grid {
            display: grid;
            gap: 1.5rem;
        }
        
        .post-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.3s ease;
            border: 1px solid #e5e7eb;
        }
        
        .post-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
            border-color: #3b82f6;
        }
        
        .post-image {
            height: 180px;
            overflow: hidden;
            position: relative;
        }
        
        .post-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        
        .post-card:hover .post-image img {
            transform: scale(1.05);
        }
        
        .post-badge {
            position: absolute;
            top: 12px;
            right: 12px;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            z-index: 10;
        }
        
        .featured-badge {
            background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
            color: #92400e;
        }
        
        .post-content {
            padding: 1.5rem;
        }
        
        .post-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }
        
        .post-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 0.5rem;
            line-height: 1.3;
        }
        
        .post-excerpt {
            color: #6b7280;
            font-size: 0.875rem;
            line-height: 1.5;
            margin-bottom: 1rem;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .post-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 1.5rem;
            font-size: 0.875rem;
            color: #6b7280;
        }
        
        .meta-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .category-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
            color: white;
            background: #3b82f6;
        }
        
        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .status-published {
            background: #d1fae5;
            color: #065f46;
        }
        
        .status-draft {
            background: #fef3c7;
            color: #92400e;
        }
        
        .status-archived {
            background: #f3f4f6;
            color: #374151;
        }
        
        .post-actions {
            display: flex;
            gap: 0.5rem;
            border-top: 1px solid #e5e7eb;
            padding-top: 1rem;
        }
        
        .btn-sm {
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-size: 0.875rem;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }
        
        .btn-primary-sm {
            background: #3b82f6;
            color: white;
        }
        
        .btn-primary-sm:hover {
            background: #2563eb;
            transform: translateY(-1px);
        }
        
        .btn-secondary-sm {
            background: #6b7280;
            color: white;
        }
        
        .btn-secondary-sm:hover {
            background: #4b5563;
            transform: translateY(-1px);
        }
        
        .btn-danger-sm {
            background: #ef4444;
            color: white;
        }
        
        .btn-danger-sm:hover {
            background: #dc2626;
            transform: translateY(-1px);
        }
        
        .btn-success-sm {
            background: #10b981;
            color: white;
        }
        
        .btn-success-sm:hover {
            background: #059669;
            transform: translateY(-1px);
        }
        
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: #6b7280;
        }
        
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            color: #d1d5db;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            text-align: center;
            transition: all 0.3s ease;
            border: 1px solid #e5e7eb;
        }
        
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin: 0 auto 1rem;
        }
        
        .stat-icon.total { background: rgba(59, 130, 246, 0.1); color: #3b82f6; }
        .stat-icon.published { background: rgba(16, 185, 129, 0.1); color: #10b981; }
        .stat-icon.draft { background: rgba(245, 158, 11, 0.1); color: #f59e0b; }
        .stat-icon.featured { background: rgba(139, 92, 246, 0.1); color: #8b5cf6; }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 0.25rem;
        }
        
        .stat-label {
            font-size: 0.875rem;
            color: #6b7280;
        }
        
        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 0.5rem;
            margin-top: 2rem;
            flex-wrap: wrap;
        }
        
        .page-link {
            padding: 0.5rem 1rem;
            border-radius: 8px;
            background: white;
            color: #374151;
            text-decoration: none;
            border: 1px solid #e5e7eb;
            transition: all 0.3s ease;
            font-weight: 500;
        }
        
        .page-link:hover {
            background: #3b82f6;
            color: white;
            border-color: #3b82f6;
        }
        
        .page-link.active {
            background: #3b82f6;
            color: white;
            border-color: #3b82f6;
        }
        
        /* Mobile responsive */
        @media (max-width: 768px) {
            .post-card {
                margin-bottom: 1rem;
            }
            
            .post-header {
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .post-actions {
                flex-wrap: wrap;
            }
            
            .btn-sm {
                flex: 1;
                min-width: 120px;
                justify-content: center;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 1rem;
            }
            
            .stat-card {
                padding: 1rem;
            }
            
            .stat-number {
                font-size: 1.5rem;
            }
        }
        
        @media (max-width: 640px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .post-meta {
                flex-direction: column;
                gap: 0.5rem;
            }
        }
    </style>
</head>
<body class="bg-gray-50">
    <main class="main">
        <div class="container mx-auto px-4 py-6">
            <!-- Header Section -->
            <div class="header-section">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                    <div>
                        <h1 class="text-2xl md:text-3xl font-bold">Manage Blog Posts</h1>
                        <p class="text-gray-600 mt-1">Create, edit, and publish blog posts</p>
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

            <?php if (isset($_SESSION['message'])): ?>
                <div class="<?php echo $_SESSION['message_type'] == 'success' ? 'success-card' : 'error-card'; ?> animate-fade-in">
                    <div class="flex items-center">
                        <i class="fas <?php echo $_SESSION['message_type'] == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?> mr-2"></i>
                        <span><?php echo $_SESSION['message']; ?></span>
                    </div>
                    <?php unset($_SESSION['message']); unset($_SESSION['message_type']); ?>
                </div>
            <?php endif; ?>

            <!-- Stats Section -->
            <div class="stats-grid animate-fade-in">
                <?php
                // Get stats
                $statsSql = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) as published,
                    SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft,
                    SUM(CASE WHEN featured = 1 THEN 1 ELSE 0 END) as featured
                    FROM blog_posts";
                $statsResult = mysqli_query($conn, $statsSql);
                $stats = mysqli_fetch_assoc($statsResult);
                ?>
                <div class="stat-card">
                    <div class="stat-icon total">
                        <i class="fas fa-newspaper"></i>
                    </div>
                    <div class="stat-number"><?php echo $stats['total']; ?></div>
                    <div class="stat-label">Total Posts</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon published">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-number"><?php echo $stats['published']; ?></div>
                    <div class="stat-label">Published</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon draft">
                        <i class="fas fa-edit"></i>
                    </div>
                    <div class="stat-number"><?php echo $stats['draft']; ?></div>
                    <div class="stat-label">Drafts</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon featured">
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="stat-number"><?php echo $stats['featured']; ?></div>
                    <div class="stat-label">Featured</div>
                </div>
            </div>

            <!-- Search and Filters -->
            <div class="form-section filter animate-fade-in">
                <div class="section-header">
                    <div class="section-icon filter">
                        <i class="fas fa-filter"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800">Search & Filter</h3>
                        <p class="text-sm text-gray-600">Find specific blog posts</p>
                    </div>
                </div>
                
                <form method="GET" action="blog.php">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div>
                            <label for="search" class="form-label">Search Posts</label>
                            <input type="text" id="search" name="search" class="form-input" 
                                   value="<?php echo safe_html($search); ?>" placeholder="Search by title or content...">
                        </div>
                        
                        <div>
                            <label for="category" class="form-label">Category</label>
                            <select id="category" name="category" class="form-select">
                                <option value="0">All Categories</option>
                                <?php 
                                mysqli_data_seek($catResult, 0);
                                while ($cat = mysqli_fetch_assoc($catResult)): 
                                ?>
                                    <option value="<?php echo $cat['id']; ?>" 
                                        <?php echo $category == $cat['id'] ? 'selected' : ''; ?>>
                                        <?php echo safe_html($cat['name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div>
                            <label for="status" class="form-label">Status</label>
                            <select id="status" name="status" class="form-select">
                                <option value="">All Status</option>
                                <option value="published" <?php echo $status == 'published' ? 'selected' : ''; ?>>Published</option>
                                <option value="draft" <?php echo $status == 'draft' ? 'selected' : ''; ?>>Draft</option>
                                <option value="archived" <?php echo $status == 'archived' ? 'selected' : ''; ?>>Archived</option>
                            </select>
                        </div>
                        
                        <div>
                            <label for="author" class="form-label">Author</label>
                            <select id="author" name="author" class="form-select">
                                <option value="0">All Authors</option>
                                <?php while ($author = mysqli_fetch_assoc($authorResult)): ?>
                                    <option value="<?php echo $author['id']; ?>" 
                                        <?php echo $author_id == $author['id'] ? 'selected' : ''; ?>>
                                        <?php echo safe_html($author['fullname']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="flex flex-col md:flex-row justify-between items-center gap-4 mt-6">
                        <div class="text-sm text-gray-600">
                            <i class="fas fa-info-circle text-blue-500 mr-1"></i>
                            Showing <?php echo min($totalPosts, $limit); ?> of <?php echo $totalPosts; ?> posts
                        </div>
                        <div class="flex gap-3">
                            <button type="submit" class="action-btn flex items-center">
                                <i class="fas fa-search mr-2"></i> Filter Posts
                            </button>
                            <a href="blog.php" class="action-btn secondary flex items-center">
                                <i class="fas fa-times mr-2"></i> Clear
                            </a>
                            <a href="blog-edit.php" class="action-btn flex items-center">
                                <i class="fas fa-plus mr-2"></i> New Post
                            </a>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Blog Posts List -->
            <div class="posts-grid animate-fade-in">
                <?php if (mysqli_num_rows($result) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                        <div class="post-card">
                            <div class="post-image">
                                <?php if (!empty($row['featured_image'])): ?>
                                    <img src="uploads/blog/<?php echo safe_html($row['featured_image']); ?>" 
                                         alt="<?php echo safe_html($row['title']); ?>">
                                <?php else: ?>
                                    <img src="https://images.unsplash.com/photo-1503676260728-1c00da094a0b?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" 
                                         alt="Default Blog Image">
                                <?php endif; ?>
                                
                                <?php if ($row['featured']): ?>
                                    <span class="post-badge featured-badge">
                                        <i class="fas fa-star mr-1"></i> Featured
                                    </span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="post-content">
                                <div class="post-header">
                                    <div>
                                        <h3 class="post-title"><?php echo safe_html($row['title']); ?></h3>
                                        <span class="category-badge" style="background-color: <?php echo $row['category_color']; ?>">
                                            <?php echo safe_html($row['category_name']); ?>
                                        </span>
                                    </div>
                                    <span class="status-badge status-<?php echo $row['status']; ?>">
                                        <?php echo ucfirst($row['status']); ?>
                                    </span>
                                </div>
                                
                                <p class="post-excerpt">
                                    <?php echo substr(strip_tags(safe_html($row['excerpt'] ?: $row['content'])), 0, 150); ?>...
                                </p>
                                
                                <div class="post-meta">
                                    <span class="meta-item">
                                        <i class="fas fa-user"></i>
                                        <?php echo safe_html($row['author_name']); ?>
                                    </span>
                                    <span class="meta-item">
                                        <i class="fas fa-calendar"></i>
                                        <?php echo $row['formatted_date']; ?>
                                    </span>
                                    <span class="meta-item">
                                        <i class="fas fa-eye"></i>
                                        <?php echo $row['views']; ?> views
                                    </span>
                                    <?php if ($row['published_date']): ?>
                                        <span class="meta-item">
                                            <i class="fas fa-rocket"></i>
                                            Published: <?php echo $row['published_date']; ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="post-actions">
                                    <a href="blog-edit.php?id=<?php echo $row['id']; ?>" 
                                       class="btn-sm btn-primary-sm">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    
                                    <a href="blog.php?id=<?php echo $row['id']; ?>&action=toggle_status" 
                                       class="btn-sm btn-<?php echo $row['status'] == 'published' ? 'secondary' : 'success'; ?>-sm">
                                        <i class="fas fa-<?php echo $row['status'] == 'published' ? 'eye-slash' : 'eye'; ?>"></i>
                                        <?php echo $row['status'] == 'published' ? 'Unpublish' : 'Publish'; ?>
                                    </a>
                                    
                                    <a href="blog.php?id=<?php echo $row['id']; ?>&action=toggle_featured" 
                                       class="btn-sm btn-<?php echo $row['featured'] ? 'secondary' : 'success'; ?>-sm">
                                        <i class="fas fa-star"></i>
                                        <?php echo $row['featured'] ? 'Unfeature' : 'Feature'; ?>
                                    </a>
                                    
                                    <a href="blog.php?id=<?php echo $row['id']; ?>&action=delete" 
                                       class="btn-sm btn-danger-sm"
                                       onclick="return confirm('Are you sure you want to delete this post?')">
                                        <i class="fas fa-trash"></i> Delete
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state animate-fade-in">
                        <i class="fas fa-newspaper"></i>
                        <h3 class="text-xl font-semibold text-gray-600 mb-2">No Blog Posts Found</h3>
                        <p class="text-gray-500 mb-6"><?php echo !empty($search) || !empty($category) || !empty($status) ? 'Try changing your search filters' : 'Create your first blog post to get started'; ?></p>
                        <div class="flex flex-col sm:flex-row gap-3 justify-center">
                            <?php if (!empty($search) || !empty($category) || !empty($status)): ?>
                                <a href="blog.php" class="action-btn secondary">
                                    <i class="fas fa-times mr-2"></i> Clear Filters
                                </a>
                            <?php endif; ?>
                            <a href="blog-edit.php" class="action-btn">
                                 Create First Post
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination animate-fade-in">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category; ?>&status=<?php echo urlencode($status); ?>&author=<?php echo $author; ?>"
                           class="page-link">
                            <i class="fas fa-chevron-left mr-2"></i> Previous
                        </a>
                    <?php endif; ?>
                    
                    <?php
                    $startPage = max(1, $page - 2);
                    $endPage = min($totalPages, $startPage + 4);
                    
                    if ($endPage - $startPage < 4) {
                        $startPage = max(1, $endPage - 4);
                    }
                    
                    for ($i = $startPage; $i <= $endPage; $i++):
                    ?>
                        <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category; ?>&status=<?php echo urlencode($status); ?>&author=<?php echo $author; ?>"
                           class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category; ?>&status=<?php echo urlencode($status); ?>&author=<?php echo $author; ?>"
                           class="page-link">
                            Next <i class="fas fa-chevron-right ml-2"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Add animation to cards
        const cards = document.querySelectorAll('.animate-fade-in');
        cards.forEach((card, index) => {
            card.style.animationDelay = `${(index + 1) * 0.1}s`;
        });
        
        // Add hover effects to post cards
        const postCards = document.querySelectorAll('.post-card');
        postCards.forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.zIndex = '10';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.zIndex = '1';
            });
        });
    });
    
    // Confirm before deleting
    function confirmDelete(e) {
        if (!confirm('Are you sure you want to delete this post?')) {
            e.preventDefault();
            return false;
        }
        return true;
    }
    </script>
</body>
</html>

<?php 
include 'include/footer.php';
mysqli_close($conn);
?>