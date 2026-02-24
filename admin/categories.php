<?php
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

// Initialize form variables
$name = $slug = $description = $color = $icon = '';
$parent_id = 0;
$status = 'active';
$edit_mode = false;
$category_id = '';

// Handle actions
$action = $_GET['action'] ?? '';
$id = $_GET['id'] ?? 0;

// Delete category
if ($action == 'delete' && $id) {
    // Check if category has posts
    $checkSql = "SELECT COUNT(*) as post_count FROM blog_posts WHERE category_id = ?";
    $checkStmt = mysqli_prepare($conn, $checkSql);
    mysqli_stmt_bind_param($checkStmt, "i", $id);
    mysqli_stmt_execute($checkStmt);
    $checkResult = mysqli_stmt_get_result($checkStmt);
    $checkData = mysqli_fetch_assoc($checkResult);
    
    if ($checkData['post_count'] > 0) {
        $_SESSION['message'] = "Cannot delete category with existing posts. Move posts first.";
        $_SESSION['message_type'] = "error";
    } else {
        $deleteSql = "DELETE FROM blog_categories WHERE id = ?";
        $deleteStmt = mysqli_prepare($conn, $deleteSql);
        mysqli_stmt_bind_param($deleteStmt, "i", $id);
        if (mysqli_stmt_execute($deleteStmt)) {
            $_SESSION['message'] = "Category deleted successfully!";
            $_SESSION['message_type'] = "success";
        } else {
            $_SESSION['message'] = "Error deleting category.";
            $_SESSION['message_type'] = "error";
        }
    }
    header("Location: categories.php");
    exit();
}

// Check if we're editing an existing category
if ($action == 'edit' && $id > 0) {
    $edit_mode = true;
    $category_id = intval($id);
    
    $query = "SELECT * FROM blog_categories WHERE id = $category_id";
    $result = mysqli_query($conn, $query);
    
    if ($result && mysqli_num_rows($result) == 1) {
        $category = mysqli_fetch_assoc($result);
        $name = safe_html($category['name']);
        $slug = safe_html($category['slug']);
        $description = safe_html($category['description']);
        $color = safe_html($category['color']);
        $icon = safe_html($category['icon']);
        $parent_id = intval($category['parent_id']);
        $status = safe_html($category['status']);
    } else {
        $_SESSION['message'] = "Category not found";
        $_SESSION['message_type'] = "error";
        header('Location: categories.php');
        exit();
    }
}

// Handle form submission for add/edit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $slug = mysqli_real_escape_string($conn, $_POST['slug']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $color = mysqli_real_escape_string($conn, $_POST['color']);
    $icon = mysqli_real_escape_string($conn, $_POST['icon']);
    $parent_id = (int)$_POST['parent_id'];
    $status = $_POST['status'];
    
    if ($edit_mode && $category_id > 0) {
        // Update existing category
        $sql = "UPDATE blog_categories SET 
                name = ?, slug = ?, description = ?, 
                color = ?, icon = ?, parent_id = ?, 
                status = ?, updated_at = NOW() 
                WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "sssssisi", $name, $slug, $description, $color, $icon, $parent_id, $status, $category_id);
    } else {
        // Insert new category
        $sql = "INSERT INTO blog_categories (name, slug, description, color, icon, parent_id, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "sssssis", $name, $slug, $description, $color, $icon, $parent_id, $status);
    }
    
    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['message'] = $edit_mode ? "Category updated successfully!" : "Category added successfully!";
        $_SESSION['message_type'] = "success";
        header("Location: categories.php");
        exit();
    } else {
        $_SESSION['message'] = "Error saving category.";
        $_SESSION['message_type'] = "error";
    }
}

// Fetch categories for list
$sql = "SELECT c.*, 
        (SELECT COUNT(*) FROM blog_posts WHERE category_id = c.id) as post_count,
        p.name as parent_name
        FROM blog_categories c
        LEFT JOIN blog_categories p ON c.parent_id = p.id
        ORDER BY c.parent_id, c.sort_order, c.name";
$result = mysqli_query($conn, $sql);

// Fetch parent categories for dropdown
$parentSql = "SELECT id, name FROM blog_categories WHERE parent_id = 0 AND status = 'active' ORDER BY name";
$parentResult = mysqli_query($conn, $parentSql);

// Store parent categories for later use in dropdown
$parentCategories = [];
while ($parent = mysqli_fetch_assoc($parentResult)) {
    $parentCategories[] = $parent;
}

ob_end_flush();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $edit_mode ? 'Edit Category' : 'Add New Category'; ?> - Adinoheight College</title>
    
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
        
        .section-icon.basic { background: rgba(59, 130, 246, 0.1); color: #3b82f6; }
        .section-icon.details { background: rgba(16, 185, 129, 0.1); color: #10b981; }
        .section-icon.status { background: rgba(139, 92, 246, 0.1); color: #8b5cf6; }
        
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
        
        .form-label.required::after {
            content: " *";
            color: #ef4444;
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
        
        .form-input.error {
            border-color: #ef4444;
            background: #fef2f2;
        }
        
        .error-message {
            color: #ef4444;
            font-size: 0.75rem;
            margin-top: 0.25rem;
            display: none;
        }
        
        .success-card {
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            border-left: 4px solid #10b981;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .error-card {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            border-left: 4px solid #ef4444;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1.5rem;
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
        
        .color-picker-container {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .color-preview {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            border: 2px solid #e5e7eb;
            cursor: pointer;
        }
        
        .icon-preview {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            background: #f3f4f6;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            color: #374151;
            border: 2px solid #e5e7eb;
        }
        
        .icon-selector {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(50px, 1fr));
            gap: 0.5rem;
            margin-top: 0.5rem;
        }
        
        .icon-option {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        
        .icon-option:hover {
            background: #f3f4f6;
            transform: translateY(-2px);
        }
        
        .icon-option.selected {
            background: #3b82f6;
            color: white;
            border-color: #3b82f6;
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
        
        .category-badge {
            background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
            margin-left: 1rem;
            font-size: 0.875rem;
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
        
        .info-note {
            background: #f0f9ff;
            border-left: 4px solid #3b82f6;
            border-radius: 8px;
            padding: 1rem;
            margin: 1rem 0;
        }
        
        /* Categories List Styles */
        .categories-list {
            margin-top: 2rem;
        }
        
        .category-item {
            background: white;
            border-radius: 12px;
            padding: 1.25rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            transition: all 0.3s ease;
            border: 1px solid #e5e7eb;
        }
        
        .category-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            border-color: #3b82f6;
        }
        
        .category-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        
        .category-info {
            flex: 1;
        }
        
        .category-name {
            font-size: 1.125rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 0.25rem;
        }
        
        .category-description {
            color: #6b7280;
            font-size: 0.875rem;
            margin-bottom: 0.5rem;
        }
        
        .category-meta {
            display: flex;
            gap: 1rem;
            font-size: 0.875rem;
        }
        
        .meta-item {
            display: flex;
            align-items: center;
            gap: 0.25rem;
            color: #6b7280;
        }
        
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .status-active {
            background: #d1fae5;
            color: #065f46;
        }
        
        .status-inactive {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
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
        
        .btn-danger-sm {
            background: #ef4444;
            color: white;
        }
        
        .btn-danger-sm:hover {
            background: #dc2626;
            transform: translateY(-1px);
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #6b7280;
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #d1d5db;
        }
         /* Fix category item layout for mobile */
    .category-item {
        background: white;
        border-radius: 12px;
        padding: 1.25rem;
        margin-bottom: 1rem;
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 1rem;
        transition: all 0.3s ease;
        border: 1px solid #e5e7eb;
        width: 100%;
        box-sizing: border-box;
    }
    
    @media (min-width: 768px) {
        .category-item {
            flex-direction: row;
            align-items: center;
        }
    }
    
    .category-icon {
        width: 50px;
        height: 50px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        flex-shrink: 0;
    }
    
    .category-info {
        flex: 1;
        min-width: 0; /* Prevents flex item from overflowing */
        width: 100%;
    }
    
    .category-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 0.75rem;
        font-size: 0.875rem;
        margin-top: 0.5rem;
    }
    
    .meta-item {
        display: flex;
        align-items: center;
        gap: 0.25rem;
        color: #6b7280;
        white-space: nowrap;
    }
    
    .action-buttons {
        display: flex;
        gap: 0.5rem;
        width: 100%;
        justify-content: flex-end;
        margin-top: 1rem;
    }
    
    @media (min-width: 768px) {
        .action-buttons {
            width: auto;
            margin-top: 0;
            justify-content: flex-start;
        }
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
        white-space: nowrap;
        flex-shrink: 0;
    }
    
    /* Fix for color picker on mobile */
    .color-picker-container {
        display: flex;
        align-items: center;
        gap: 1rem;
        flex-wrap: wrap;
    }
    
    @media (max-width: 640px) {
        .color-picker-container {
            gap: 0.5rem;
        }
        
        .color-preview {
            width: 30px;
            height: 30px;
        }
    }
    
    /* Fix for icon selector grid on mobile */
    .icon-selector {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(40px, 1fr));
        gap: 0.5rem;
        margin-top: 0.5rem;
    }
    
    @media (max-width: 640px) {
        .icon-selector {
            grid-template-columns: repeat(5, 1fr);
        }
    }
    
    .icon-option {
        width: 40px;
        height: 40px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.3s ease;
        border: 2px solid transparent;
        flex-shrink: 0;
    }
    
    /* Fix form section padding on mobile */
    .form-section {
        background: white;
        border-radius: 12px;
        padding: 1rem;
        margin-bottom: 1.5rem;
    }
    
    @media (min-width: 768px) {
        .form-section {
            padding: 1.5rem;
        }
    }
    
    /* Fix form grid on mobile */
    .form-section .grid {
        gap: 1rem;
    }
    
    /* Fix action buttons container on mobile */
    .dashboard-card .flex {
        flex-direction: column;
        align-items: stretch;
        gap: 1rem;
    }
    
    .dashboard-card .flex > div {
        width: 100%;
        text-align: center;
    }
    
    @media (min-width: 768px) {
        .dashboard-card .flex {
            flex-direction: row;
            align-items: center;
        }
        
        .dashboard-card .flex > div {
            width: auto;
            text-align: left;
        }
    }
    
    /* Fix action buttons in form actions */
    .dashboard-card .flex .flex {
        flex-direction: row;
        justify-content: center;
        flex-wrap: wrap;
    }
    
    @media (min-width: 768px) {
        .dashboard-card .flex .flex {
            flex-wrap: nowrap;
            justify-content: flex-end;
        }
    }
    
    /* Fix container padding on mobile */
    .container {
        padding-left: 1rem;
        padding-right: 1rem;
        max-width: 100%;
        overflow-x: hidden;
    }
    
    @media (min-width: 768px) {
        .container {
            padding-left: 2rem;
            padding-right: 2rem;
        }
    }
    
    /* Prevent text overflow in category name */
    .category-name {
        font-size: 1.125rem;
        font-weight: 600;
        color: #1f2937;
        margin-bottom: 0.25rem;
        word-break: break-word;
        overflow-wrap: break-word;
    }
    
    /* Prevent text overflow in description */
    .category-description {
        color: #6b7280;
        font-size: 0.875rem;
        margin-bottom: 0.5rem;
        word-break: break-word;
        overflow-wrap: break-word;
    }
    
    /* Fix header on mobile */
    .header-section .flex {
        gap: 1rem;
    }
    
    .header-section h1 {
        font-size: 1.5rem;
        line-height: 1.3;
    }
    
    @media (min-width: 768px) {
        .header-section h1 {
            font-size: 2rem;
        }
    }
    
    /* Fix category badge on mobile */
    .category-badge {
        background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
        color: white;
        padding: 0.375rem 0.75rem;
        border-radius: 20px;
        font-weight: 600;
        margin-left: 0.5rem;
        font-size: 0.75rem;
        display: inline-block;
        margin-top: 0.5rem;
    }
    
    @media (min-width: 768px) {
        .category-badge {
            margin-top: 0;
            margin-left: 1rem;
        }
    }
    
    /* Fix form input widths */
    .form-input, .form-select, textarea.form-input {
        max-width: 100%;
        box-sizing: border-box;
    }
    
    /* Add scrollbar for long lists */
    .categories-list {
        max-width: 100%;
        overflow-x: hidden;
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
                        <h1 class="text-2xl md:text-3xl font-bold">
                            <?php echo $edit_mode ? 'Edit Category' : 'Add New Category'; ?>
                            <?php if ($edit_mode && $category_id): ?>
                                <span class="category-badge">ID: #<?php echo $category_id; ?></span>
                            <?php endif; ?>
                        </h1>
                        <p class="text-gray-600 mt-1">
                            <?php echo $edit_mode ? 'Update category information' : 'Create new blog category'; ?>
                        </p>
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

            <!-- Category Form -->
            <form id="categoryForm" method="POST" class="space-y-6">
                <input type="hidden" name="action" value="<?php echo $edit_mode ? 'update_category' : 'add_category'; ?>">
                <?php if ($edit_mode && $category_id): ?>
                    <input type="hidden" name="category_id" value="<?php echo $category_id; ?>">
                <?php endif; ?>

                <!-- Basic Information -->
                <div class="form-section basic animate-fade-in">
                    <div class="section-header">
                        <div class="section-icon basic">
                            <i class="fas fa-info-circle"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800">Basic Information</h3>
                            <p class="text-sm text-gray-600">Essential details of the category</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="name" class="form-label required">Category Name</label>
                            <input type="text" id="name" name="name" value="<?php echo $name; ?>" class="form-input" required>
                            <div id="name_error" class="error-message"></div>
                        </div>
                        <div>
                            <label for="slug" class="form-label required">URL Slug</label>
                            <input type="text" id="slug" name="slug" value="<?php echo $slug; ?>" class="form-input" required>
                            <p class="text-sm text-gray-500 mt-1">URL-friendly version (e.g., "school-news")</p>
                            <div id="slug_error" class="error-message"></div>
                        </div>
                        <div>
                            <label for="parent_id" class="form-label required">Parent Category</label>
                            <select id="parent_id" name="parent_id" class="form-input" required>
                                <option value="0">None (Top Level Category)</option>
                                <?php foreach ($parentCategories as $parent): ?>
                                    <option value="<?php echo $parent['id']; ?>" 
                                        <?php echo $parent_id == $parent['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($parent['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div id="parent_id_error" class="error-message"></div>
                        </div>
                        <div>
                            <label for="status" class="form-label required">Status</label>
                            <select id="status" name="status" class="form-input" required>
                                <option value="active" <?php echo $status == 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo $status == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                            <div id="status_error" class="error-message"></div>
                        </div>
                        <div class="md:col-span-2">
                            <label for="description" class="form-label">Description</label>
                            <textarea id="description" name="description" rows="3" class="form-input"><?php echo $description; ?></textarea>
                            <div id="description_error" class="error-message"></div>
                        </div>
                    </div>
                </div>

                <!-- Color & Icon -->
                <div class="form-section details animate-fade-in">
                    <div class="section-header">
                        <div class="section-icon details">
                            <i class="fas fa-palette"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800">Appearance</h3>
                            <p class="text-sm text-gray-600">Customize how this category appears</p>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="color" class="form-label">Color</label>
                            <div class="color-picker-container">
                                <input type="color" id="color" name="color" value="<?php echo $color ?: '#3B82F6'; ?>" class="w-12 h-12">
                                <div class="color-preview" id="colorPreview" style="background-color: <?php echo $color ?: '#3B82F6'; ?>"></div>
                                <span class="text-sm text-gray-600"><?php echo $color ?: '#3B82F6'; ?></span>
                            </div>
                        </div>
                        
                        <div>
                            <label for="icon" class="form-label">Icon</label>
                            <div class="flex items-center gap-3">
                                <input type="text" id="icon" name="icon" value="<?php echo $icon ?: 'fas fa-folder'; ?>" class="form-input" placeholder="fas fa-folder">
                                <div class="icon-preview" id="iconPreview">
                                    <i class="<?php echo $icon ?: 'fas fa-folder'; ?>"></i>
                                </div>
                            </div>
                            <p class="text-sm text-gray-500 mt-2">Enter Font Awesome icon class (e.g., fas fa-folder)</p>
                            
                            <!-- Quick Icon Selector -->
                            <div class="icon-selector mt-3">
                                <?php 
                                $commonIcons = [
                                    'fas fa-newspaper', 'fas fa-folder', 'fas fa-tag', 'fas fa-hashtag',
                                    'fas fa-star', 'fas fa-trophy', 'fas fa-calendar', 'fas fa-bullhorn',
                                    'fas fa-graduation-cap', 'fas fa-book', 'fas fa-flask', 'fas fa-music',
                                    'fas fa-paint-brush', 'fas fa-running', 'fas fa-basketball-ball'
                                ];
                                foreach ($commonIcons as $commonIcon): 
                                ?>
                                    <div class="icon-option <?php echo $icon == $commonIcon ? 'selected' : ''; ?>" 
                                         data-icon="<?php echo $commonIcon; ?>"
                                         onclick="selectIcon('<?php echo $commonIcon; ?>')">
                                        <i class="<?php echo $commonIcon; ?>"></i>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Form Actions -->
                <div class="dashboard-card animate-fade-in">
                    <div class="flex flex-col md:flex-row justify-between items-center gap-4">
                        <div>
                            <p class="text-sm text-gray-600">
                                <i class="fas fa-info-circle text-blue-500 mr-1"></i>
                                Fields marked with * are required
                            </p>
                        </div>
                        <div class="flex gap-3">
                            <a href="categories.php" class="action-btn secondary flex items-center">
                                <i class="fas fa-times mr-2"></i> Cancel
                            </a>
                            <button type="submit" id="submitBtn" class="action-btn flex items-center">
                                <i class="fas <?php echo $edit_mode ? 'fa-save' : 'fa-plus'; ?> mr-2"></i>
                                <span id="submitText"><?php echo $edit_mode ? 'Update Category' : 'Add Category'; ?></span>
                                <span id="submitSpinner" class="hidden ml-2">
                                    <i class="fas fa-spinner fa-spin"></i>
                                </span>
                            </button>
                        </div>
                    </div>
                </div>
            </form>

            <!-- Categories List (Only show when not in edit mode) -->
            <?php if (!$edit_mode && mysqli_num_rows($result) > 0): ?>
                <div class="categories-list animate-fade-in">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-xl font-bold text-gray-800">All Categories</h2>
                        <div class="text-sm text-gray-600">
                            <?php 
                            $totalCategories = mysqli_num_rows($result);
                            echo $totalCategories . ' categor' . ($totalCategories == 1 ? 'y' : 'ies');
                            ?>
                        </div>
                    </div>
                    
                    <div class="space-y-3">
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <div class="category-item">
                                <div class="category-icon" style="background-color: <?php echo $row['color']; ?>; color: white;">
                                    <i class="<?php echo $row['icon']; ?>"></i>
                                </div>
                                <div class="category-info">
                                    <h3 class="category-name"><?php echo htmlspecialchars($row['name']); ?></h3>
                                    <?php if (!empty($row['description'])): ?>
                                        <p class="category-description"><?php echo htmlspecialchars($row['description']); ?></p>
                                    <?php endif; ?>
                                    <div class="category-meta">
                                        <span class="meta-item">
                                            <i class="fas fa-link"></i>
                                            <?php echo htmlspecialchars($row['slug']); ?>
                                        </span>
                                        <span class="meta-item">
                                            <i class="fas fa-file-alt"></i>
                                            <?php echo $row['post_count']; ?> posts
                                        </span>
                                        <?php if ($row['parent_name']): ?>
                                            <span class="meta-item">
                                                <i class="fas fa-folder-tree"></i>
                                                Parent: <?php echo htmlspecialchars($row['parent_name']); ?>
                                            </span>
                                        <?php endif; ?>
                                        <span class="meta-item">
                                            <span class="status-badge status-<?php echo $row['status']; ?>">
                                                <?php echo ucfirst($row['status']); ?>
                                            </span>
                                        </span>
                                    </div>
                                </div>
                                <div class="action-buttons">
                                    <a href="categories.php?id=<?php echo $row['id']; ?>&action=edit" 
                                       class="btn-sm btn-primary-sm">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <a href="categories.php?id=<?php echo $row['id']; ?>&action=delete" 
                                       class="btn-sm btn-danger-sm"
                                       onclick="return confirm('Are you sure you want to delete this category?')">
                                        <i class="fas fa-trash"></i> Delete
                                    </a>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            <?php elseif (!$edit_mode): ?>
                <div class="empty-state animate-fade-in">
                    <i class="fas fa-folder-open"></i>
                    <h3 class="text-lg font-semibold text-gray-600 mb-2">No Categories Yet</h3>
                    <p class="text-gray-500 mb-4">Start by adding your first category above</p>
                    <div class="flex justify-center">
                        <div class="icon-selector">
                            <?php 
                            $emptyIcons = ['fas fa-newspaper', 'fas fa-trophy', 'fas fa-graduation-cap', 'fas fa-book'];
                            foreach ($emptyIcons as $emptyIcon): 
                            ?>
                                <div class="icon-option" style="background: #f3f4f6;">
                                    <i class="<?php echo $emptyIcon; ?>"></i>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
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
    });

    // Color picker preview
    const colorInput = document.getElementById('color');
    const colorPreview = document.getElementById('colorPreview');
    
    colorInput.addEventListener('input', function() {
        colorPreview.style.backgroundColor = this.value;
        const colorText = this.nextElementSibling.nextElementSibling;
        if (colorText) {
            colorText.textContent = this.value;
        }
    });

    // Icon selector
    function selectIcon(iconClass) {
        const iconInput = document.getElementById('icon');
        const iconPreview = document.getElementById('iconPreview');
        
        // Update input value
        iconInput.value = iconClass;
        
        // Update preview
        iconPreview.innerHTML = `<i class="${iconClass}"></i>`;
        
        // Update selection state
        document.querySelectorAll('.icon-option').forEach(option => {
            option.classList.remove('selected');
        });
        
        // Add selected class to clicked icon
        event.target.closest('.icon-option').classList.add('selected');
    }

    // Auto-generate slug from name
    document.getElementById('name').addEventListener('input', function() {
        const nameInput = this;
        const slugInput = document.getElementById('slug');
        
        if (!slugInput.dataset.manual) {
            let slug = nameInput.value
                .toLowerCase()
                .replace(/[^\w\s-]/g, '')
                .replace(/[\s_-]+/g, '-')
                .replace(/^-+|-+$/g, '');
            slugInput.value = slug;
        }
    });

    // Mark slug as manually edited
    document.getElementById('slug').addEventListener('input', function() {
        this.dataset.manual = true;
    });

    // Icon input preview
    document.getElementById('icon').addEventListener('input', function() {
        const iconPreview = document.getElementById('iconPreview');
        iconPreview.innerHTML = `<i class="${this.value}"></i>`;
    });

    // Clear all error messages
    function clearErrors() {
        const errorElements = document.querySelectorAll('.error-message');
        errorElements.forEach(element => {
            element.style.display = 'none';
            element.textContent = '';
        });
        
        // Remove error styling from inputs
        const inputs = document.querySelectorAll('.form-input.error');
        inputs.forEach(input => {
            input.classList.remove('error');
        });
    }

    // Show specific error message
    function showError(field, message) {
        const errorElement = document.getElementById(field + '_error');
        if (errorElement) {
            errorElement.textContent = message;
            errorElement.style.display = 'block';
            
            // Highlight the input field
            const inputElement = document.getElementById(field);
            if (inputElement) {
                inputElement.classList.add('error');
            }
        }
    }

    // Validate form before submission
    function validateForm() {
        let isValid = true;
        clearErrors();

        // Validate required fields
        const requiredFields = ['name', 'slug', 'status'];
        requiredFields.forEach(field => {
            const value = document.getElementById(field).value.trim();
            if (!value) {
                showError(field, 'This field is required');
                isValid = false;
            }
        });

        // Validate slug format
        const slug = document.getElementById('slug').value;
        const slugPattern = /^[a-z0-9]+(?:-[a-z0-9]+)*$/;
        if (slug && !slugPattern.test(slug)) {
            showError('slug', 'Slug can only contain lowercase letters, numbers, and hyphens');
            isValid = false;
        }

        return isValid;
    }

    // Handle form submission
    document.getElementById('categoryForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        if (!validateForm()) {
            return;
        }
        
        // Show loading state
        const submitBtn = document.getElementById('submitBtn');
        const submitText = document.getElementById('submitText');
        const submitSpinner = document.getElementById('submitSpinner');
        
        submitBtn.disabled = true;
        submitText.textContent = 'Processing...';
        submitSpinner.classList.remove('hidden');
        
        // Submit form
        this.submit();
    });

    // Remove error highlighting when user starts typing
    const inputs = document.querySelectorAll('.form-input');
    inputs.forEach(input => {
        input.addEventListener('input', function() {
            this.classList.remove('error');
            const errorElement = document.getElementById(this.id + '_error');
            if (errorElement) {
                errorElement.style.display = 'none';
            }
        });
    });
    </script>
</body>
</html>

<?php 
include 'include/footer.php';
mysqli_close($conn);
?>