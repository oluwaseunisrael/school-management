<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
// REMOVE ob_start() from here - it's causing the issue
ob_start();

// REMOVE ob_start() from here - it's causing the issue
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

// Function to generate unique slug
function generateUniqueSlug($conn, $title, $exclude_id = 0) {
    $base_slug = strtolower(trim($title));
    $base_slug = preg_replace('/[^\w\s-]/', '', $base_slug);
    $base_slug = preg_replace('/[\s_-]+/', '-', $base_slug);
    $base_slug = preg_replace('/^-+|-+$/', '', $base_slug);
    
    $slug = $base_slug;
    $counter = 1;
    
    while (true) {
        $check_sql = "SELECT id FROM blog_posts WHERE slug = ?";
        if ($exclude_id > 0) {
            $check_sql .= " AND id != ?";
        }
        
        $stmt = mysqli_prepare($conn, $check_sql);
        if ($exclude_id > 0) {
            mysqli_stmt_bind_param($stmt, "si", $slug, $exclude_id);
        } else {
            mysqli_stmt_bind_param($stmt, "s", $slug);
        }
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        
        if (mysqli_stmt_num_rows($stmt) == 0) {
            mysqli_stmt_close($stmt);
            return $slug;
        }
        
        $slug = $base_slug . '-' . $counter;
        $counter++;
        mysqli_stmt_close($stmt);
    }
}

$id = $_GET['id'] ?? 0;
$isEdit = $id > 0;

// Fetch post data for editing
$postData = null;
if ($isEdit) {
    $sql = "SELECT bp.*, 
            bc.name as category_name, bc.color as category_color,
            u.full_name as author_name
            FROM blog_posts bp
            LEFT JOIN blog_categories bc ON bp.category_id = bc.id
            LEFT JOIN users u ON bp.author_id = u.id
            WHERE bp.id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $postData = mysqli_fetch_assoc($result);
    
    // Check permission
    if ($postData && $postData['author_id'] != $_SESSION['user_id'] && $_SESSION['user_role'] != 'admin') {
        $_SESSION['message'] = "You don't have permission to edit this post.";
        $_SESSION['message_type'] = "error";
        header("Location: blog.php");
        exit();
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $slug = trim(mysqli_real_escape_string($conn, $_POST['slug']));
    $excerpt = mysqli_real_escape_string($conn, $_POST['excerpt']);
    $content = mysqli_real_escape_string($conn, $_POST['content']);
    $category_id = (int)$_POST['category_id'];
    $tags = mysqli_real_escape_string($conn, $_POST['tags']);
    $status = $_POST['status']; // Use dropdown value directly
    $meta_title = mysqli_real_escape_string($conn, $_POST['meta_title']);
    $meta_description = mysqli_real_escape_string($conn, $_POST['meta_description']);
    $featured = isset($_POST['featured']) ? 1 : 0;
    
    // Validate slug
    if (empty($slug)) {
        // Auto-generate slug from title
        $slug = generateUniqueSlug($conn, $title, $isEdit ? $id : 0);
    } else {
        // Clean the provided slug
        $slug = strtolower(trim($slug));
        $slug = preg_replace('/[^\w\s-]/', '', $slug);
        $slug = preg_replace('/[\s_-]+/', '-', $slug);
        $slug = preg_replace('/^-+|-+$/', '', $slug);
        
        // Check if slug is unique
        $check_sql = "SELECT id FROM blog_posts WHERE slug = ?";
        if ($isEdit) {
            $check_sql .= " AND id != ?";
        }
        
        $stmt = mysqli_prepare($conn, $check_sql);
        if ($isEdit) {
            mysqli_stmt_bind_param($stmt, "si", $slug, $id);
        } else {
            mysqli_stmt_bind_param($stmt, "s", $slug);
        }
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        
        if (mysqli_stmt_num_rows($stmt) > 0) {
            // Slug exists, generate unique one
            $slug = generateUniqueSlug($conn, $slug, $isEdit ? $id : 0);
        }
        mysqli_stmt_close($stmt);
    }
    
    // Handle image upload
    $featured_image = $postData['featured_image'] ?? '';
    if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] == 0) {
        $uploadDir = 'uploads/blog/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        $fileName = time() . '_' . basename($_FILES['featured_image']['name']);
        $targetFile = $uploadDir . $fileName;
        
        // Check file type
        $imageFileType = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));
        $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (in_array($imageFileType, $allowedTypes)) {
            if (move_uploaded_file($_FILES['featured_image']['tmp_name'], $targetFile)) {
                // Delete old image if exists
                if ($isEdit && $postData['featured_image'] && file_exists($uploadDir . $postData['featured_image'])) {
                    unlink($uploadDir . $postData['featured_image']);
                }
                $featured_image = $fileName;
            }
        }
    }
    
    if ($isEdit) {
        // Update existing post
        $sql = "UPDATE blog_posts SET 
                title = ?, slug = ?, excerpt = ?, content = ?, 
                featured_image = ?, category_id = ?, tags = ?, 
                status = ?, meta_title = ?, meta_description = ?,
                featured = ?, updated_at = NOW()
                WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "sssssissssii", 
            $title, $slug, $excerpt, $content, 
            $featured_image, $category_id, $tags, 
            $status, $meta_title, $meta_description, $featured, $id);
    } else {
        // Insert new post
        $published_at = $status == 'published' ? date('Y-m-d H:i:s') : null;
        
        $sql = "INSERT INTO blog_posts 
                (title, slug, excerpt, content, featured_image, 
                 category_id, tags, status, author_id, featured,
                 meta_title, meta_description, published_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "sssssisssisss", 
            $title, $slug, $excerpt, $content, $featured_image, 
            $category_id, $tags, $status, $_SESSION['user_id'], $featured,
            $meta_title, $meta_description, $published_at);
    }
    
    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['message'] = $isEdit ? "Post updated successfully!" : "Post created successfully!";
        $_SESSION['message_type'] = "success";
        
        // Get the inserted ID for new posts
        if (!$isEdit) {
            $new_id = mysqli_insert_id($conn);
            header("Location: blog-edit.php?id=" . $new_id);
            exit();
        } else {
            header("Location: blog.php");
            exit();
        }
    } else {
        $_SESSION['message'] = "Error saving post: " . mysqli_error($conn);
        $_SESSION['message_type'] = "error";
    }
}

// Fetch categories
$catSql = "SELECT id, name, color FROM blog_categories WHERE status = 'active' ORDER BY name";
$catResult = mysqli_query($conn, $catSql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $isEdit ? 'Edit Blog Post' : 'Add New Blog Post'; ?> - Adinoheight College</title>
    <!-- Include CKEditor 4.25.1 LTS -->
    <script src="https://cdn.ckeditor.com/4.25.1-lts/standard/ckeditor.js"></script>
    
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
        
        .section-icon.content { background: rgba(59, 130, 246, 0.1); color: #3b82f6; }
        .section-icon.seo { background: rgba(16, 185, 129, 0.1); color: #10b981; }
        .section-icon.settings { background: rgba(139, 92, 246, 0.1); color: #8b5cf6; }
        .section-icon.image { background: rgba(245, 158, 11, 0.1); color: #f59e0b; }
        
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
        
        .form-select {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 0.875rem;
            transition: all 0.3s ease;
            background: #f9fafb;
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
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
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
        
        .action-btn.danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        }
        
        .action-btn.danger:hover {
            box-shadow: 0 4px 6px rgba(239, 68, 68, 0.3);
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
        
        /* Image Upload */
        .image-upload {
            position: relative;
            margin-top: 1rem;
        }
        
        .image-preview {
            width: 100%;
            max-width: 300px;
            height: 200px;
            border-radius: 8px;
            overflow: hidden;
            border: 2px dashed #d1d5db;
            background: #f9fafb;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .image-preview:hover {
            border-color: #3b82f6;
            background: #f0f9ff;
        }
        
        .image-preview img {
            max-width: 100%;
            max-height: 100%;
            object-fit: cover;
            display: none;
        }
        
        .image-placeholder {
            text-align: center;
            color: #9ca3af;
            padding: 2rem;
        }
        
        .image-placeholder i {
            font-size: 3rem;
            margin-bottom: 1rem;
            display: block;
        }
        
        .upload-btn {
            position: absolute;
            bottom: 10px;
            right: 10px;
            background: #3b82f6;
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            border: 2px solid white;
        }
        
        .upload-btn:hover {
            background: #2563eb;
            transform: scale(1.1);
        }
        
        .image-info {
            font-size: 0.875rem;
            color: #6b7280;
            margin-top: 0.5rem;
        }
        
        /* Tags Input */
        .tags-container {
            margin-top: 0.5rem;
        }
        
        .tags-input {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            padding: 0.75rem;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            background: #f9fafb;
            min-height: 50px;
            align-items: center;
        }
        
        .tag {
            background: #e5e7eb;
            padding: 0.375rem 0.75rem;
            border-radius: 20px;
            font-size: 0.875rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: #374151;
        }
        
        .tag-remove {
            cursor: pointer;
            color: #6b7280;
            font-size: 0.875rem;
            transition: color 0.3s ease;
        }
        
        .tag-remove:hover {
            color: #ef4444;
        }
        
        .tag-input {
            border: none;
            outline: none;
            background: transparent;
            flex: 1;
            min-width: 120px;
            padding: 0.25rem;
            font-size: 0.875rem;
        }
        
        .char-count {
            font-size: 0.75rem;
            color: #6b7280;
            text-align: right;
            margin-top: 0.25rem;
        }
        
        .char-count.warning {
            color: #f59e0b;
        }
        
        .char-count.error {
            color: #ef4444;
        }
        
        /* CKEditor Container Fix */
        .ckeditor-container {
            border: 1px solid #d1d5db;
            border-radius: 8px;
            overflow: hidden;
            margin-top: 0.5rem;
        }
        
        .ckeditor-container .cke_top {
            border-bottom: 1px solid #e5e7eb !important;
            background: #f9fafb !important;
        }
        
        .ckeditor-container .cke_bottom {
            border-top: 1px solid #e5e7eb !important;
            background: #f9fafb !important;
        }
        
        /* Checkbox Styling */
        .checkbox-container {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1rem;
        }
        
        .checkbox-label {
            font-size: 0.875rem;
            color: #374151;
            font-weight: 500;
            cursor: pointer;
        }
        
        .custom-checkbox {
            width: 20px;
            height: 20px;
            border: 2px solid #d1d5db;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .custom-checkbox.checked {
            background: #3b82f6;
            border-color: #3b82f6;
        }
        
        .custom-checkbox.checked i {
            color: white;
            font-size: 0.875rem;
        }
        
        /* Slug suggestion */
        .slug-suggestion {
            font-size: 0.75rem;
            color: #6b7280;
            margin-top: 0.25rem;
            padding: 0.25rem 0.5rem;
            background: #f3f4f6;
            border-radius: 4px;
            display: inline-block;
        }
        
        .slug-suggestion a {
            color: #3b82f6;
            text-decoration: none;
            cursor: pointer;
        }
        
        .slug-suggestion a:hover {
            text-decoration: underline;
        }
        
        /* Mobile responsive */
        @media (max-width: 768px) {
            .form-section {
                padding: 1rem;
            }
            
            .section-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.75rem;
            }
            
            .section-icon {
                margin-right = 0;
                margin-bottom: 0.5rem;
            }
            
            .image-preview {
                max-width: 100%;
            }
            
            .action-buttons {
                flex-wrap: wrap;
            }
            
            .action-btn {
                flex: 1;
                min-width: 140px;
                justify-content: center;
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
                        <h1 class="text-2xl md:text-3xl font-bold">
                            <?php echo $isEdit ? 'Edit Blog Post' : 'Add New Blog Post'; ?>
                            <?php if ($isEdit && $id): ?>
                                <span class="inline-block bg-gradient-to-r from-purple-600 to-purple-500 text-white px-3 py-1 rounded-full text-sm font-semibold ml-2">
                                    ID: #<?php echo $id; ?>
                                </span>
                            <?php endif; ?>
                        </h1>
                        <p class="text-gray-600 mt-1"><?php echo $isEdit ? 'Update existing blog post' : 'Create new blog post'; ?></p>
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

            <!-- Blog Post Form -->
            <form id="blogPostForm" method="POST" action="blog-edit.php<?php echo $isEdit ? '?id=' . $id : ''; ?>" enctype="multipart/form-data" class="space-y-6">
                <input type="hidden" name="action" value="<?php echo $isEdit ? 'update_post' : 'add_post'; ?>">
                
                <!-- Content Section -->
                <div class="form-section content animate-fade-in">
                    <div class="section-header">
                        <div class="section-icon content">
                            <i class="fas fa-edit"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800">Content</h3>
                            <p class="text-sm text-gray-600">Main content of your blog post</p>
                        </div>
                    </div>
                    
                    <div class="space-y-4">
                        <div>
                            <label for="title" class="form-label required">Post Title</label>
                            <input type="text" id="title" name="title" class="form-input" 
                                   value="<?php echo safe_html($postData['title'] ?? ''); ?>" 
                                   placeholder="Enter post title" required>
                            <div id="title_error" class="error-message"></div>
                        </div>
                        
                        <div>
                            <label for="slug" class="form-label required">URL Slug</label>
                            <input type="text" id="slug" name="slug" class="form-input" 
                                   value="<?php echo safe_html($postData['slug'] ?? ''); ?>" 
                                   placeholder="url-friendly-slug" required>
                            <p class="text-sm text-gray-500 mt-1">URL-friendly version of your title</p>
                            <div id="slug_error" class="error-message"></div>
                        </div>
                        
                        <div>
                            <label for="excerpt" class="form-label">Excerpt</label>
                            <textarea id="excerpt" name="excerpt" class="form-input" rows="3" 
                                      placeholder="Brief summary of your post (appears in listings)"
                                      maxlength="200"><?php echo safe_html($postData['excerpt'] ?? ''); ?></textarea>
                            <div class="char-count" id="excerpt-count">0/200</div>
                        </div>
                        
                        <div>
                            <label for="content" class="form-label required">Content</label>
                            <div class="ckeditor-container">
                                <textarea id="content" name="content" rows="10" required><?php echo safe_html($postData['content'] ?? ''); ?></textarea>
                            </div>
                            <div id="content_error" class="error-message"></div>
                        </div>
                    </div>
                </div>

                <!-- Featured Image Section -->
                <div class="form-section image animate-fade-in">
                    <div class="section-header">
                        <div class="section-icon image">
                            <i class="fas fa-image"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800">Featured Image</h3>
                            <p class="text-sm text-gray-600">Upload a featured image for your post</p>
                        </div>
                    </div>
                    
                    <div class="image-upload">
                        <div class="image-preview" onclick="document.getElementById('featured_image').click()">
                            <?php if (!empty($postData['featured_image'])): ?>
                                <img id="previewImg" src="uploads/blog/<?php echo safe_html($postData['featured_image']); ?>" 
                                     alt="Current featured image">
                                <div class="image-placeholder" style="display: none;">
                                    <i class="fas fa-image"></i>
                                    <p>Click to upload image</p>
                                </div>
                            <?php else: ?>
                                <img id="previewImg" src="" alt="Preview" style="display: none;">
                                <div class="image-placeholder">
                                    <i class="fas fa-image"></i>
                                    <p>Click to upload image</p>
                                    <p class="text-xs mt-2">Recommended: 1200x630px</p>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="upload-btn" onclick="document.getElementById('featured_image').click()">
                            <i class="fas fa-camera"></i>
                        </div>
                        
                        <input type="file" id="featured_image" name="featured_image" accept="image/*" class="hidden" onchange="previewImage(this)">
                        
                        <div class="image-info">
                            <p class="text-sm">Supported formats: JPG, PNG, GIF, WebP</p>
                            <p class="text-sm">Max file size: 5MB</p>
                        </div>
                        <div id="image_error" class="error-message"></div>
                    </div>
                </div>

                <!-- Settings Section -->
                <div class="form-section settings animate-fade-in">
                    <div class="section-header">
                        <div class="section-icon settings">
                            <i class="fas fa-cog"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800">Settings</h3>
                            <p class="text-sm text-gray-600">Configure post settings and metadata</p>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-4">
                            <div>
                                <label for="category_id" class="form-label required">Category</label>
                                <select id="category_id" name="category_id" class="form-select" required>
                                    <option value="">Select Category</option>
                                    <?php 
                                    // Reset the pointer to beginning
                                    mysqli_data_seek($catResult, 0);
                                    while ($cat = mysqli_fetch_assoc($catResult)): 
                                        $selected = ($postData['category_id'] ?? 0) == $cat['id'] ? 'selected' : '';
                                    ?>
                                        <option value="<?php echo $cat['id']; ?>" 
                                            <?php echo $selected; ?>
                                            style="color: <?php echo $cat['color']; ?>; font-weight: 500;">
                                            <?php echo safe_html($cat['name']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                                <div id="category_error" class="error-message"></div>
                                <?php if ($isEdit && isset($postData['category_id'])): ?>
                                    <p class="text-xs text-gray-500 mt-1">
                                        Current category: 
                                        <span style="color: <?php echo $postData['category_color'] ?? '#000'; ?>; font-weight: 500;">
                                            <?php echo safe_html($postData['category_name'] ?? 'Unknown'); ?>
                                        </span>
                                    </p>
                                <?php endif; ?>
                            </div>
                            
                            <div>
                                <label for="status" class="form-label required">Status</label>
                                <select id="status" name="status" class="form-select" required>
                                    <option value="draft" <?php echo ($postData['status'] ?? 'draft') == 'draft' ? 'selected' : ''; ?>>Draft</option>
                                    <option value="published" <?php echo ($postData['status'] ?? '') == 'published' ? 'selected' : ''; ?>>Published</option>
                                    <option value="archived" <?php echo ($postData['status'] ?? '') == 'archived' ? 'selected' : ''; ?>>Archived</option>
                                </select>
                                <div id="status_error" class="error-message"></div>
                            </div>
                            
                            <div class="checkbox-container">
                                <input type="checkbox" id="featured" name="featured" value="1" 
                                       <?php echo ($postData['featured'] ?? 0) ? 'checked' : ''; ?> class="hidden">
                                <div class="custom-checkbox <?php echo ($postData['featured'] ?? 0) ? 'checked' : ''; ?>" 
                                     onclick="toggleCheckbox('featured')">
                                    <?php if ($postData['featured'] ?? 0): ?>
                                        <i class="fas fa-check"></i>
                                    <?php endif; ?>
                                </div>
                                <label for="featured" class="checkbox-label">
                                    <i class="fas fa-star text-yellow-500 mr-1"></i>
                                    Mark as Featured Post
                                </label>
                            </div>
                        </div>
                        
                        <div class="space-y-4">
                            <div>
                                <label for="meta_title" class="form-label">Meta Title</label>
                                <input type="text" id="meta_title" name="meta_title" class="form-input" 
                                       value="<?php echo safe_html($postData['meta_title'] ?? ''); ?>" 
                                       placeholder="SEO meta title (optional)" maxlength="60">
                                <div class="char-count" id="meta-title-count">0/60</div>
                            </div>
                            
                            <div>
                                <label for="meta_description" class="form-label">Meta Description</label>
                                <textarea id="meta_description" name="meta_description" class="form-input" rows="3"
                                          placeholder="SEO meta description (optional)"
                                          maxlength="160"><?php echo safe_html($postData['meta_description'] ?? ''); ?></textarea>
                                <div class="char-count" id="meta-desc-count">0/160</div>
                            </div>
                            
                            <div>
                                <label for="tags" class="form-label">Tags</label>
                                <div class="tags-container">
                                    <div class="tags-input" id="tag-container">
                                        <input type="hidden" id="tags" name="tags" value="<?php echo safe_html($postData['tags'] ?? ''); ?>">
                                        <input type="text" id="tag-input" class="tag-input" placeholder="Type and press Enter...">
                                    </div>
                                    <p class="text-sm text-gray-500 mt-1">Separate tags with commas</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- SEO Section -->
                <div class="form-section seo animate-fade-in">
                    <div class="section-header">
                        <div class="section-icon seo">
                            <i class="fas fa-search"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800">SEO Preview</h3>
                            <p class="text-sm text-gray-600">How your post will appear in search results</p>
                        </div>
                    </div>
                    
                    <div class="bg-gray-50 border border-gray-200 rounded-lg p-4">
                        <div id="seo-preview" class="space-y-2">
                            <div class="text-blue-600 text-lg font-medium" id="seo-title">
                                <?php echo !empty($postData['meta_title']) ? safe_html($postData['meta_title']) : safe_html($postData['title'] ?? 'Your Post Title'); ?>
                            </div>
                            <div class="text-green-600 text-sm" id="seo-url">
                                https://adinoheight.edu.ng/news/<?php echo safe_html($postData['slug'] ?? 'your-post-slug'); ?>
                            </div>
                            <div class="text-gray-600 text-sm" id="seo-description">
                                <?php echo !empty($postData['meta_description']) ? 
                                    substr(safe_html($postData['meta_description']), 0, 160) : 
                                    substr(safe_html($postData['excerpt'] ?? 'Your post description will appear here...'), 0, 160); ?>
                            </div>
                        </div>
                        <p class="text-xs text-gray-500 mt-3">
                            <i class="fas fa-info-circle mr-1"></i>
                            This is how your post might appear in search engine results
                        </p>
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
                            <?php if ($isEdit): ?>
                                <p class="text-xs text-gray-500 mt-1">
                                    Last updated: <?php echo date('F j, Y, g:i a', strtotime($postData['updated_at'] ?? 'now')); ?>
                                </p>
                            <?php endif; ?>
                        </div>
                        <div class="flex flex-wrap gap-3">
                            <a href="blog.php" class="action-btn secondary">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                            
                            <button type="submit" class="action-btn">
                                <i class="fas fa-save"></i> <?php echo $isEdit ? 'Update Post' : 'Save Post'; ?>
                            </button>
                            
                            <?php if ($isEdit): ?>
                                <a href="blog.php?id=<?php echo $id; ?>&action=delete" 
                                   class="action-btn danger"
                                   onclick="return confirm('Are you sure you want to delete this post? This action cannot be undone.')">
                                    <i class="fas fa-trash"></i> Delete Post
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </main>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Add animation to cards
        const cards = document.querySelectorAll('.animate-fade-in');
        cards.forEach((card, index) => {
            card.style.animationDelay = `${(index + 1) * 0.1}s`;
        });
        
        // Initialize CKEditor 4.25.1 LTS
        CKEDITOR.replace('content', {
            height: 400,
            toolbar: [
                ['Bold', 'Italic', 'Underline', 'Strike'],
                ['NumberedList', 'BulletedList'],
                ['Link', 'Unlink'],
                ['Image', 'Table'],
                ['Format', 'Font', 'FontSize'],
                ['TextColor', 'BGColor'],
                ['Maximize']
            ]
        });
        
        // Debug: Log category data
        console.log('Category ID:', document.getElementById('category_id').value);
        <?php if ($isEdit && isset($postData['category_id'])): ?>
        console.log('Post Category ID:', <?php echo $postData['category_id'] ?? 0; ?>);
        console.log('Post Category Name:', '<?php echo $postData['category_name'] ?? ''; ?>');
        <?php endif; ?>
    });
    
    // Auto-generate slug from title
    document.getElementById('title').addEventListener('input', function() {
        const titleInput = this;
        const slugInput = document.getElementById('slug');
        
        if (!slugInput.dataset.manual) {
            let slug = generateSlug(titleInput.value);
            slugInput.value = slug;
            
            // Update SEO preview URL
            document.getElementById('seo-url').textContent = 
                `https://adinoheight.edu.ng/news/${slug}`;
        }
    });
    
    // Mark slug as manually edited
    document.getElementById('slug').addEventListener('input', function() {
        this.dataset.manual = true;
        
        // Update SEO preview URL
        const slug = this.value;
        document.getElementById('seo-url').textContent = 
            `https://adinoheight.edu.ng/news/${slug}`;
    });
    
    // Generate slug function
    function generateSlug(text) {
        return text
            .toLowerCase()
            .replace(/[^\w\s-]/g, '')
            .replace(/[\s_-]+/g, '-')
            .replace(/^-+|-+$/g, '');
    }
    
    // Image preview
    function previewImage(input) {
        const preview = document.getElementById('previewImg');
        const placeholder = document.querySelector('.image-placeholder');
        const file = input.files[0];
        
        if (file) {
            // Validate file size (5MB)
            if (file.size > 5 * 1024 * 1024) {
                alert('Image size must be less than 5MB');
                input.value = '';
                return;
            }
            
            // Validate file type
            const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (!allowedTypes.includes(file.type)) {
                alert('Only JPG, PNG, GIF and WebP files are allowed');
                input.value = '';
                return;
            }
            
            const reader = new FileReader();
            
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.style.display = 'block';
                if (placeholder) placeholder.style.display = 'none';
            }
            
            reader.readAsDataURL(file);
        }
    }
    
    // Character counters
    function setupCharCounter(inputId, counterId, maxLength) {
        const input = document.getElementById(inputId);
        const counter = document.getElementById(counterId);
        
        function updateCounter() {
            const length = input.value.length;
            counter.textContent = `${length}/${maxLength}`;
            
            counter.className = 'char-count';
            if (length > maxLength * 0.9) {
                counter.classList.add('warning');
            }
            if (length > maxLength) {
                counter.classList.add('error');
            }
        }
        
        input.addEventListener('input', updateCounter);
        updateCounter(); // Initial count
    }
    
    // Set up character counters
    setupCharCounter('excerpt', 'excerpt-count', 200);
    setupCharCounter('meta_title', 'meta-title-count', 60);
    setupCharCounter('meta_description', 'meta-desc-count', 160);
    
    // SEO Preview Updates
    document.getElementById('title').addEventListener('input', function() {
        const metaTitle = document.getElementById('meta_title');
        if (!metaTitle.dataset.manual) {
            document.getElementById('seo-title').textContent = this.value || 'Your Post Title';
        }
    });
    
    document.getElementById('meta_title').addEventListener('input', function() {
        this.dataset.manual = true;
        document.getElementById('seo-title').textContent = this.value || document.getElementById('title').value || 'Your Post Title';
    });
    
    document.getElementById('excerpt').addEventListener('input', function() {
        const metaDesc = document.getElementById('meta_description');
        if (!metaDesc.dataset.manual) {
            document.getElementById('seo-description').textContent = 
                this.value.substring(0, 160) || 'Your post description will appear here...';
        }
    });
    
    document.getElementById('meta_description').addEventListener('input', function() {
        this.dataset.manual = true;
        document.getElementById('seo-description').textContent = 
            this.value.substring(0, 160) || document.getElementById('excerpt').value.substring(0, 160) || 'Your post description will appear here...';
    });
    
    // Tags functionality
    const tagInput = document.getElementById('tag-input');
    const tagsHidden = document.getElementById('tags');
    const tagContainer = document.querySelector('.tags-input');
    
    // Load existing tags
    const existingTags = tagsHidden.value ? tagsHidden.value.split(',').map(tag => tag.trim()).filter(tag => tag) : [];
    existingTags.forEach(tag => addTag(tag));
    
    function addTag(tag) {
        if (!tag || existingTags.includes(tag)) return;
        
        existingTags.push(tag);
        updateHiddenTags();
        
        const tagElement = document.createElement('div');
        tagElement.className = 'tag';
        tagElement.innerHTML = `
            ${tag}
            <span class="tag-remove" onclick="removeTag('${tag.replace(/'/g, "\\'")}')">
                <i class="fas fa-times"></i>
            </span>
        `;
        tagContainer.insertBefore(tagElement, tagInput);
    }
    
    function removeTag(tag) {
        const index = existingTags.indexOf(tag);
        if (index > -1) {
            existingTags.splice(index, 1);
            updateHiddenTags();
            
            // Remove from DOM
            document.querySelectorAll('.tag').forEach(el => {
                if (el.textContent.includes(tag)) {
                    el.remove();
                }
            });
        }
    }
    
    function updateHiddenTags() {
        tagsHidden.value = existingTags.join(',');
    }
    
    tagInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            const tag = this.value.trim();
            if (tag) {
                addTag(tag);
                this.value = '';
            }
        }
    });
    
    // Toggle checkbox
    function toggleCheckbox(checkboxId) {
        const checkbox = document.getElementById(checkboxId);
        const customCheckbox = checkbox.nextElementSibling;
        
        checkbox.checked = !checkbox.checked;
        
        if (checkbox.checked) {
            customCheckbox.classList.add('checked');
            customCheckbox.innerHTML = '<i class="fas fa-check"></i>';
        } else {
            customCheckbox.classList.remove('checked');
            customCheckbox.innerHTML = '';
        }
    }
    
    // Form validation
    document.getElementById('blogPostForm').addEventListener('submit', function(e) {
        let isValid = true;
        
        // Clear all errors
        document.querySelectorAll('.error-message').forEach(el => {
            el.style.display = 'none';
        });
        
        document.querySelectorAll('.form-input.error, .form-select.error').forEach(el => {
            el.classList.remove('error');
        });
        
        // Validate required fields
        const requiredFields = ['title', 'slug', 'category_id', 'status'];
        requiredFields.forEach(field => {
            const element = document.getElementById(field);
            if (!element.value.trim()) {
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
        
        // Validate CKEditor content
        const content = CKEDITOR.instances.content.getData();
        if (!content.trim()) {
            showError('content', 'Content is required');
            isValid = false;
        }
        
        // If not valid, prevent form submission
        if (!isValid) {
            e.preventDefault();
            
            // Show notification
            const errorCard = document.createElement('div');
            errorCard.className = 'error-card animate-fade-in';
            errorCard.innerHTML = `
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    <span>Please fix the errors in the form before submitting.</span>
                </div>
            `;
            
            const headerSection = document.querySelector('.header-section');
            headerSection.parentNode.insertBefore(errorCard, headerSection.nextSibling);
            
            // Remove after 5 seconds
            setTimeout(() => {
                errorCard.classList.add('fade-out');
                setTimeout(() => errorCard.remove(), 500);
            }, 5000);
        }
    });
    
    function showError(field, message) {
        const errorElement = document.getElementById(field + '_error');
        if (errorElement) {
            errorElement.textContent = message;
            errorElement.style.display = 'block';
            
            const inputElement = document.getElementById(field);
            if (inputElement) {
                inputElement.classList.add('error');
            }
        }
    }
    
    // Update SEO preview on load
    document.addEventListener('DOMContentLoaded', function() {
        // Update title
        const title = document.getElementById('title').value;
        const metaTitle = document.getElementById('meta_title').value;
        document.getElementById('seo-title').textContent = metaTitle || title || 'Your Post Title';
        
        // Update URL
        const slug = document.getElementById('slug').value;
        document.getElementById('seo-url').textContent = 
            `https://adinoheight.edu.ng/news/${slug || 'your-post-slug'}`;
        
        // Update description
        const excerpt = document.getElementById('excerpt').value;
        const metaDesc = document.getElementById('meta_description').value;
        document.getElementById('seo-description').textContent = 
            (metaDesc || excerpt || 'Your post description will appear here...').substring(0, 160);
    });
    </script>
</body>
</html>

<?php 
include 'include/footer.php';

?>