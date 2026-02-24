<?php 
include 'include/header.php';
include 'config/conn.php';

// Pagination setup
$limit = 6; // events per page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Search
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$searchQuery = $search ? "WHERE title LIKE '%$search%' OR description LIKE '%$search%'" : "";

// Fetch events
$sql = "SELECT * FROM events $searchQuery ORDER BY event_date DESC LIMIT $offset, $limit";
$result = mysqli_query($conn, $sql);

// Count total events
$countSql = "SELECT COUNT(*) AS total FROM events $searchQuery";
$countResult = mysqli_query($conn, $countSql);
$totalEvents = mysqli_fetch_assoc($countResult)['total'];
$totalPages = ceil($totalEvents / $limit);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Events - Adinoheight College</title>
    <style>
        /* Hero Section */
        .events-hero {
            background: linear-gradient(rgba(37, 99, 235, 0.8), rgba(30, 64, 175, 0.9)), 
                        url('../img/4.jpeg') center/cover no-repeat;
            color: white;
            padding: 80px 0 60px;
            text-align: center;
            position: relative;
            min-height: 40vh;
            display: flex;
            align-items: center;
        }
        
        .hero-content {
            max-width: 800px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        .events-hero h1 {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 1rem;
            line-height: 1.2;
        }
        
        .events-hero p {
            font-size: 1rem;
            opacity: 0.95;
            line-height: 1.5;
        }
        
        /* Main Content */
        .events-content {
            padding: 60px 0;
            background: white;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        /* Section Titles */
        .section-title {
            color: #1e293b;
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 1rem;
            text-align: center;
        }
        
        .section-subtitle {
            color: #64748b;
            text-align: center;
            margin-bottom: 40px;
            font-size: 1.1rem;
        }
        
        .title-line {
            width: 60px;
            height: 4px;
            background: #2563eb;
            margin: 10px auto 30px;
        }
        
        /* Search Section */
        .search-section {
            background: #f8fafc;
            padding: 30px 0;
            border-radius: 10px;
            margin-bottom: 40px;
        }
        
        .search-container {
            display: flex;
            max-width: 700px;
            margin: 0 auto;
            gap: 10px;
        }
        
        .search-input {
            flex: 1;
            padding: 14px 20px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1rem;
            background: white;
        }
        
        .search-input:focus {
            outline: none;
            border-color: #2563eb;
        }
        
        .search-btn {
            padding: 0 30px;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s ease;
        }
        
        .search-btn:hover {
            background: #1d4ed8;
        }
        
        /* Events Grid */
        .events-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 30px;
            margin-bottom: 50px;
        }
        
        .event-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: 1px solid #e2e8f0;
        }
        
        .event-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
        }
        
        .event-image {
            height: 200px;
            overflow: hidden;
            position: relative;
        }
        
        .event-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        
        .event-card:hover .event-image img {
            transform: scale(1.05);
        }
        
        .event-date-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            background: #2563eb;
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
        }
        
        .event-content {
            padding: 25px;
        }
        
        .event-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 12px;
            line-height: 1.4;
        }
        
        .event-excerpt {
            color: #64748b;
            margin-bottom: 20px;
            line-height: 1.6;
            font-size: 1rem;
        }
        
        .event-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 20px;
            font-size: 0.9rem;
        }
        
        .meta-item {
            display: flex;
            align-items: center;
            color: #64748b;
            gap: 5px;
        }
        
        .meta-item i {
            color: #2563eb;
        }
        
        .event-btn {
            display: inline-block;
            padding: 10px 25px;
            background: #2563eb;
            color: white;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            transition: background 0.3s ease;
            text-align: center;
            width: 100%;
            border: none;
            cursor: pointer;
        }
        
        .event-btn:hover {
            background: #1d4ed8;
        }
        
        /* No Events */
        .no-events {
            grid-column: 1 / -1;
            text-align: center;
            padding: 60px 20px;
            background: #f8fafc;
            border-radius: 10px;
            border: 2px dashed #cbd5e1;
        }
        
        .no-events h3 {
            font-size: 1.5rem;
            color: #1e293b;
            margin-bottom: 15px;
            font-weight: 600;
        }
        
        .no-events p {
            color: #64748b;
            margin-bottom: 20px;
            max-width: 400px;
            margin-left: auto;
            margin-right: auto;
        }
        
        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            margin-top: 40px;
        }
        
        .pagination a, .pagination span {
            display: flex;
            align-items: center;
            justify-content: center;
            min-width: 40px;
            height: 40px;
            padding: 0 8px;
            border-radius: 6px;
            font-weight: 500;
            text-decoration: none;
        }
        
        .pagination a {
            background: white;
            color: #475569;
            border: 1px solid #e2e8f0;
            transition: all 0.3s ease;
        }
        
        .pagination a:hover {
            background: #2563eb;
            color: white;
            border-color: #2563eb;
        }
        
        .pagination .current {
            background: #2563eb;
            color: white;
            border: 1px solid #2563eb;
        }
        
        /* Mobile Styles */
        @media (max-width: 768px) {
            .events-hero {
                padding: 60px 0 40px;
                min-height: 40vh;
            }
            
            .events-hero h1 {
                font-size: 1.5rem;
            }
            
            .events-hero p {
                font-size: 1rem;
            }
            
            .section-title {
                font-size: 1.5rem;
            }
            
            .search-container {
                flex-direction: column;
                gap: 10px;
            }
            
            .search-btn {
                width: 100%;
                padding: 14px;
            }
            
            .events-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .event-content {
                padding: 20px;
            }
            
            .event-title {
                font-size: 1.2rem;
            }
            
            .pagination {
                flex-wrap: wrap;
            }
        }
        
        @media (max-width: 480px) {
            .events-hero h1 {
                font-size: 1.5rem;
            }
            
            .events-hero p {
                font-size: 1rem;
            }
            
            .section-title {
                font-size: 1.5rem;
            }
            
            .events-content {
                padding: 40px 0;
            }
            
            .event-image {
                height: 180px;
            }
            
            .event-meta {
                flex-direction: column;
                gap: 10px;
            }
            
            .meta-item {
                justify-content: center;
            }
        }
        
        /* Fallback if image doesn't load */
        .events-hero {
            background-color: #2563eb;
        }
        
        /* Status Badge */
        .event-status {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .upcoming {
            background: #10b981;
            color: white;
        }
        
        .ongoing {
            background: #f59e0b;
            color: white;
        }
        
        .completed {
            background: #64748b;
            color: white;
        }
    </style>
</head>
<body>
    <!-- Simple Hero Section with Image -->
    <section class="events-hero">
        <div class="container">
            <div class="hero-content">
                <h1>Discover Our Events</h1>
                <p>Join us for exciting academic, cultural, and social events at Adinoheight College</p>
            </div>
        </div>
    </section>

    <!-- Main Content -->
    <section class="events-content">
        <div class="container">
            <h2 class="section-title">Upcoming Events</h2>
            <div class="title-line"></div>
            
            <!-- Search Section -->
            <div class="search-section">
                <div class="container">
                    <form method="GET" class="search-container">
                        <input type="text" name="search" placeholder="Search events by title or description..." 
                            value="<?= htmlspecialchars($search) ?>" class="search-input">
                        <button type="submit" class="search-btn">
                            <i class="fas fa-search"></i> Search
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Events Grid -->
            <div class="events-grid">
                <?php if (mysqli_num_rows($result) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($result)): 
                        $event_date = date("M j, Y", strtotime($row['event_date']));
                        $today = date("Y-m-d");
                        $event_status = '';
                        
                        if ($row['event_date'] > $today) {
                            $event_status = 'upcoming';
                        } elseif ($row['event_date'] == $today) {
                            $event_status = 'ongoing';
                        } else {
                            $event_status = 'completed';
                        }
                    ?>
                        <div class="event-card">
                            <div class="event-image">
                                <?php if (!empty($row['image_path'])): ?>
                                    <img src="uploads/events/<?= htmlspecialchars($row['image_path']) ?>" 
                                         alt="<?= htmlspecialchars($row['title']) ?>">
                                <?php else: ?>
                                    <img src="https://images.unsplash.com/photo-1505373877841-8d25f7d46678?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" 
                                         alt="Default Event Image">
                                <?php endif; ?>
                                <div class="event-date-badge"><?= $event_date ?></div>
                                <span class="event-status <?= $event_status ?>">
                                    <?= ucfirst($event_status) ?>
                                </span>
                            </div>
                            <div class="event-content">
                                <h3 class="event-title"><?= htmlspecialchars($row['title']) ?></h3>
                                <p class="event-excerpt">
                                    <?= substr(htmlspecialchars($row['description']), 0, 120) ?>...
                                </p>
                                <div class="event-meta">
                                    <div class="meta-item">
                                        <i class="fas fa-clock"></i> 
                                        <?= date("g:i A", strtotime($row['start_time'])) ?> - <?= date("g:i A", strtotime($row['end_time'])) ?>
                                    </div>
                                    <div class="meta-item">
                                        <i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($row['location']) ?>
                                    </div>
                                </div>
                                <a href="event-single.php?id=<?= $row['id'] ?>" class="event-btn">
                                    View Details
                                </a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-events">
                        <h3>No events found</h3>
                        <p>We couldn't find any events matching your search criteria.</p>
                        <a href="event.php" class="event-btn">View All Events</a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    <?php endif; ?>

                    <?php 
                    // Show limited pagination links
                    $startPage = max(1, $page - 2);
                    $endPage = min($totalPages, $startPage + 4);
                    
                    if ($endPage - $startPage < 4) {
                        $startPage = max(1, $endPage - 4);
                    }
                    
                    for ($i = $startPage; $i <= $endPage; $i++): 
                    ?>
                        <?php if ($i == $page): ?>
                            <span class="current"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Font Awesome for icons -->
    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
</body>
</html>

<?php include 'include/footer.php'; ?>