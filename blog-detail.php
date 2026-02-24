<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
session_start();
include 'config/conn.php';

// Get slug from URL
$slug = $_GET['slug'] ?? '';

if (empty($slug)) {
    header("Location: blog-display.php");
    exit();
}

// Fetch the specific blog post
$sql = "SELECT bp.*, bc.name as category_name, bc.color as category_color,
               u.full_name as author_name, u.image as author_image
        FROM blog_posts bp
        LEFT JOIN blog_categories bc ON bp.category_id = bc.id
        LEFT JOIN users u ON bp.author_id = u.id
        WHERE bp.slug = ? AND bp.status = 'published'";

$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    die("Prepare failed: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "s", $slug);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$post = mysqli_fetch_assoc($result);

if (!$post) {
    header("Location: blog-display.php");
    exit();
}

// Fetch related posts (same category, excluding current)
$related_sql = "SELECT bp.*, bc.name as category_name, bc.color as category_color
                FROM blog_posts bp
                LEFT JOIN blog_categories bc ON bp.category_id = bc.id
                WHERE bp.category_id = ? 
                AND bp.id != ? 
                AND bp.status = 'published'
                ORDER BY bp.published_at DESC
                LIMIT 3";

$related_stmt = mysqli_prepare($conn, $related_sql);
if (!$related_stmt) {
    die("Prepare related failed: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($related_stmt, "ii", $post['category_id'], $post['id']);
mysqli_stmt_execute($related_stmt);
$related_result = mysqli_stmt_get_result($related_stmt);
$related_posts = mysqli_fetch_all($related_result, MYSQLI_ASSOC);

// Helper functions
function safe_html($value) {
    if ($value === null || $value === '') {
        return '';
    }
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function format_date($date_string) {
    if (empty($date_string)) return '';
    $date = new DateTime($date_string);
    return $date->format('F j, Y');
}

function truncate_text($text, $length = 100) {
    if (strlen($text) <= $length) {
        return $text;
    }
    $truncated = substr($text, 0, $length);
    $last_space = strrpos($truncated, ' ');
    if ($last_space !== false) {
        $truncated = substr($truncated, 0, $last_space);
    }
    return $truncated . '...';
}
?>
<?php 
include 'include/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo safe_html($post['title']); ?> - Adinoheight School</title>
    <style>
        /* Hero Section */
        .blog-hero {
            background: linear-gradient(rgba(30, 58, 138, 0.85), rgba(29, 78, 216, 0.85)), 
                        url('<?php echo !empty($post['featured_image']) ? 'admin/uploads/blog/' . safe_html($post['featured_image']) : 'img/1.jpg'; ?>') center/cover no-repeat;
            color: white;
            padding: 80px 0 60px;
            text-align: center;
            position: relative;
            min-height: 50vh;
            display: flex;
            align-items: center;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        .blog-hero-content {
            max-width: 800px;
            margin: 0 auto;
            padding: 40px 20px;
           
        
        }
        
        .category-badge {
            display: inline-block;
            
            color: white;
            padding: 8px 20px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 20px;
        }
        
        .blog-hero h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            line-height: 1.3;
        }
        
        .blog-hero p {
            font-size: 1.1rem;
            opacity: 0.95;
            line-height: 1.6;
            max-width: 700px;
            margin: 0 auto 20px;
        }
        
        .blog-meta {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 25px;
            flex-wrap: wrap;
            margin-top: 25px;
            color: rgba(255, 255, 255, 0.9);
        }
        
        .meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
        }
        
        .meta-item i {
            font-size: 1rem;
        }
        
        /* Main Content */
        .blog-content-section {
            padding: 60px 0;
            background: white;
        }
        
        .blog-wrapper {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 40px;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        @media (max-width: 992px) {
            .blog-wrapper {
                grid-template-columns: 1fr;
            }
        }
        
        /* Article Content */
        .article-content {
            background: white;
            border-radius: 10px;
            padding: 40px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }
        
        .article-excerpt {
            font-size: 1.2rem;
            line-height: 1.8;
            color: #475569;
            margin-bottom: 40px;
            padding-bottom: 30px;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .article-body {
            font-size: 1.1rem;
            line-height: 1.8;
        }
        
        .article-body h2 {
            font-size: 1.8rem;
            font-weight: 700;
            margin: 40px 0 20px;
            color: #1e293b;
        }
        
        .article-body h3 {
            font-size: 1.5rem;
            font-weight: 600;
            margin: 30px 0 15px;
            color: #334155;
        }
        
        .article-body p {
            margin-bottom: 24px;
        }
        
        .article-body ul, .article-body ol {
            margin: 20px 0 20px 30px;
        }
        
        .article-body li {
            margin-bottom: 10px;
        }
        
        .article-body blockquote {
            border-left: 4px solid #2563eb;
            padding: 20px;
            margin: 30px 0;
            background: #f8fafc;
            border-radius: 0 10px 10px 0;
            font-style: italic;
            font-size: 1.2rem;
            color: #475569;
        }
        
        .article-body img {
            max-width: 100%;
            height: auto;
            border-radius: 10px;
            margin: 30px 0;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        
        /* Tags */
        .article-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin: 40px 0;
            padding: 20px 0;
            border-top: 1px solid #e2e8f0;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .tag {
            background: #f1f5f9;
            color: #475569;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .tag:hover {
            background: #2563eb;
            color: white;
        }
        
        /* Share Section */
        .share-section {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin: 40px 0;
        }
        
        .share-button {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-decoration: none;
            font-size: 1.1rem;
            transition: all 0.3s ease;
        }
        
        .share-button:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }
        
        .facebook { background: #3b5998; }
        .twitter { background: #1da1f2; }
        .linkedin { background: #0077b5; }
        .whatsapp { background: #25d366; }
        
        /* Back Button */
        .back-button {
            text-align: center;
            margin: 40px 0 20px;
        }
        
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: #2563eb;
            color: white;
            padding: 12px 28px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .back-link:hover {
            background: #1d4ed8;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(37, 99, 235, 0.3);
            gap: 15px;
        }
        
        /* Sidebar */
        .blog-sidebar {
            position: sticky;
            top: 100px;
            height: fit-content;
        }
        
        /* Author Card */
        .author-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
            text-align: center;
        }
        
        .author-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            margin: 0 auto 15px;
            overflow: hidden;
            border: 3px solid #e2e8f0;
        }
        
        .author-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .author-name {
            font-size: 1.2rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 8px;
        }
        
        .author-role {
            color: #64748b;
            font-size: 0.9rem;
            margin-bottom: 15px;
        }
        
        .author-bio {
            color: #475569;
            font-size: 0.95rem;
            line-height: 1.6;
        }
        
        /* Related Posts */
        .related-posts-section {
            margin: 80px 0;
        }
        
        .section-header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .section-title {
            color: #1e293b;
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }
        
        .section-subtitle {
            color: #64748b;
            max-width: 600px;
            margin: 0 auto 20px;
        }
        
        .title-line {
            width: 60px;
            height: 4px;
            background: #2563eb;
            margin: 10px auto 30px;
        }
        
        .related-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        @media (max-width: 768px) {
            .related-grid {
                grid-template-columns: 1fr;
                max-width: 400px;
            }
        }
        
        .related-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
        }
        
        .related-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.15);
        }
        
        .related-image {
            height: 180px;
            overflow: hidden;
        }
        
        .related-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        
        .related-card:hover .related-image img {
            transform: scale(1.05);
        }
        
        .related-content {
            padding: 20px;
        }
        
        .related-category {
            display: inline-block;
            background: #f0f9ff;
            color: #0369a1;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-bottom: 12px;
        }
        
        .related-title {
            font-size: 1.1rem;
            font-weight: 700;
            line-height: 1.4;
            color: #1e293b;
            margin-bottom: 10px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .related-excerpt {
            color: #64748b;
            font-size: 0.9rem;
            line-height: 1.6;
            margin-bottom: 15px;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .read-more {
            color: #2563eb;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: gap 0.3s ease;
        }
        
        .read-more:hover {
            gap: 12px;
        }
        
        /* Mobile Styles */
        @media (max-width: 768px) {
            .blog-hero {
                padding: 60px 0 40px;
                min-height: 40vh;
            }
            
            .blog-hero h1 {
                font-size: 1.8rem;
            }
            
            .blog-hero p {
                font-size: 1rem;
            }
            
            .blog-meta {
                gap: 15px;
            }
            
            .meta-item {
                font-size: 0.85rem;
            }
            
            .blog-content-section {
                padding: 40px 0;
            }
            
            .article-content {
                padding: 25px 20px;
            }
            
            .article-excerpt {
                font-size: 1.1rem;
            }
            
            .article-body {
                font-size: 1rem;
            }
            
            .article-body h2 {
                font-size: 1.5rem;
            }
            
            .article-body h3 {
                font-size: 1.3rem;
            }
            
            .related-posts-section {
                margin: 60px 0;
            }
            
            .section-title {
                font-size: 1.5rem;
            }
            
            .share-button {
                width: 45px;
                height: 45px;
                font-size: 1rem;
            }
        }
        
        @media (max-width: 480px) {
            .blog-hero h1 {
                font-size: 1.5rem;
            }
            
            .blog-hero-content {
                padding: 25px 15px;
            }
            
            .blog-meta {
                flex-direction: column;
                gap: 10px;
            }
            
            .article-tags {
                justify-content: center;
            }
            
            .share-section {
                flex-wrap: wrap;
            }
        }
        
        /* Fallback if image doesn't load */
        .blog-hero {
            background-color: #1e293b;
        }
    </style>
</head>
<body>
    <!-- Hero Section -->
    <section class="blog-hero">
        <div class="container">
            <div class="blog-hero-content">
                <?php if (!empty($post['category_name'])): ?>
                    <div class="category-badge" style="background-color: <?php echo safe_html($post['category_color']); ?>;">
                        <?php echo safe_html($post['category_name']); ?>
                    </div>
                <?php endif; ?>
                
                <h1><?php echo safe_html($post['title']); ?></h1>
                
                <?php if (!empty($post['excerpt'])): ?>
                    <p><?php echo nl2br(safe_html($post['excerpt'])); ?></p>
                <?php endif; ?>
                
                <div class="blog-meta">
                    <div class="meta-item">
                        <i class="far fa-calendar"></i>
                        <span><?php echo format_date($post['published_at']); ?></span>
                    </div>
                    <div class="meta-item">
                        <i class="far fa-user"></i>
                        <span><?php echo safe_html($post['author_name'] ?? 'Admin'); ?></span>
                    </div>
                    <div class="meta-item">
                        <i class="far fa-clock"></i>
                        <span><?php echo ceil(str_word_count(strip_tags($post['content'])) / 200); ?> min read</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Main Content -->
    <section class="blog-content-section">
        <div class="blog-wrapper">
            <!-- Article Content -->
            <main class="blog-main">
                <article class="article-content">
                    <div class="article-body">
                        <?php echo $post['content']; ?>
                    </div>
                </article>
                
                <!-- Tags -->
                <?php if (!empty($post['tags'])): ?>
                    <div class="article-tags">
                        <strong style="margin-right: 10px; color: #1e293b;">Tags:</strong>
                        <?php 
                        $tags = explode(',', $post['tags']);
                        foreach ($tags as $tag):
                            $tag = trim($tag);
                            if (!empty($tag)):
                        ?>
                            <a href="blog-display.php?tag=<?php echo urlencode($tag); ?>" class="tag">
                                <?php echo safe_html($tag); ?>
                            </a>
                        <?php 
                            endif;
                        endforeach; 
                        ?>
                    </div>
                <?php endif; ?>
                
                <!-- Share Buttons -->
                <div class="share-section">
                    <?php
                    $url = urlencode("https://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]");
                    $title = urlencode($post['title']);
                    ?>
                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo $url; ?>" 
                       class="share-button facebook" target="_blank" title="Share on Facebook">
                        <i class="fab fa-facebook-f"></i>
                    </a>
                    <a href="https://twitter.com/intent/tweet?url=<?php echo $url; ?>&text=<?php echo $title; ?>" 
                       class="share-button twitter" target="_blank" title="Share on Twitter">
                        <i class="fab fa-twitter"></i>
                    </a>
                    <a href="https://www.linkedin.com/shareArticle?mini=true&url=<?php echo $url; ?>&title=<?php echo $title; ?>" 
                       class="share-button linkedin" target="_blank" title="Share on LinkedIn">
                        <i class="fab fa-linkedin-in"></i>
                    </a>
                    <a href="https://wa.me/?text=<?php echo $title . ' ' . $url; ?>" 
                       class="share-button whatsapp" target="_blank" title="Share on WhatsApp">
                        <i class="fab fa-whatsapp"></i>
                    </a>
                </div>
                
                <!-- Back Button -->
               
            </main>
            
            <!-- Sidebar -->
            <aside class="blog-sidebar">
                <!-- Author Card -->
                <div class="author-card">
                    <div class="author-avatar">
                        <?php if (!empty($post['author_image'])): ?>
                            <img src="admin/uploads/profiles/<?php echo safe_html($post['author_image']); ?>" 
                                 alt="<?php echo safe_html($post['author_name']); ?>">
                        <?php else: ?>
                            <div style="width: 100%; height: 100%; background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%); 
                                        display: flex; align-items: center; justify-content: center; color: white; font-size: 24px;">
                                <?php echo strtoupper(substr($post['author_name'] ?? 'A', 0, 1)); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <h3 class="author-name"><?php echo safe_html($post['author_name'] ?? 'Admin'); ?></h3>
                    <div class="author-role">Author</div>
                    <?php if (!empty($post['author_bio'])): ?>
                        <p class="author-bio"><?php echo safe_html($post['author_bio']); ?></p>
                    <?php else: ?>
                        <p class="author-bio">Passionate educator and content creator dedicated to sharing knowledge and insights.</p>
                    <?php endif; ?>
                </div>
            </aside>
        </div>
    </section>

    <!-- Related Posts -->
    <?php if (!empty($related_posts)): ?>
        <section class="related-posts-section">
            <div class="container">
                <div class="section-header">
                    <h2 class="section-title">Related Articles</h2>
                    <p class="section-subtitle">Discover more articles you might be interested in</p>
                    <div class="title-line"></div>
                </div>
                
                <div class="related-grid">
                    <?php foreach ($related_posts as $related): ?>
                        <article class="related-card">
                            <div class="related-image">
                                <?php if (!empty($related['featured_image'])): ?>
                                    <img src="admin/uploads/blog/<?php echo safe_html($related['featured_image']); ?>" 
                                         alt="<?php echo safe_html($related['title']); ?>">
                                <?php else: ?>
                                    <div style="width: 100%; height: 100%; background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%); 
                                                display: flex; align-items: center; justify-content: center; color: white;">
                                        <i class="fas fa-newspaper" style="font-size: 48px;"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="related-content">
                                <?php if (!empty($related['category_name'])): ?>
                                    <div class="related-category" style="background-color: <?php echo safe_html($related['category_color']); ?>;">
                                        <?php echo safe_html($related['category_name']); ?>
                                    </div>
                                <?php endif; ?>
                                <h3 class="related-title">
                                    <a href="blog-detail.php?slug=<?php echo safe_html($related['slug']); ?>" 
                                       style="color: inherit; text-decoration: none;">
                                        <?php echo safe_html($related['title']); ?>
                                    </a>
                                </h3>
                                <p class="related-excerpt"><?php echo truncate_text(strip_tags($related['excerpt'] ?: $related['content']), 100); ?></p>
                                <a href="blog-detail.php?slug=<?php echo safe_html($related['slug']); ?>" class="read-more">
                                    Read More
                                    <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</body>
</html>

<?php
mysqli_close($conn);
?>