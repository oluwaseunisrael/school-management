
    <?php // Check if session is already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}include 'include/header.php'; ?>

  <!-- Hero Slider Section - Mobile Optimized -->
<section class="hero-slider">
    <div class="slider-container">
        <!-- Slide 1 -->
        <div class="slide active">
            <div class="slide-image" style="background-image: url('../img/1.jpeg');"></div>
            <div class="slide-overlay"></div>
            <div class="slide-content">
                <div class="slide-badge">Excellence in Education</div>
                <h2 class="slide-title">Raising Role Model </h2>
                <p class="slide-description">Holistic learning for academic excellence and character development.</p>
                <div class="slide-buttons">
                    <a href="admission" class="btn-primary">Apply Now</a>
                </div>
            </div>
        </div>
        
        <!-- Slide 2 -->
        <div class="slide">
            <div class="slide-image" style="background-image: url('../img/2.jpeg');"></div>
            <div class="slide-overlay"></div>
            <div class="slide-content">
                <div class="slide-badge">Modern Facilities</div>
                <h2 class="slide-title">State-of-the-Art Campus</h2>
                <p class="slide-description">Cutting-edge technology and comfortable learning spaces.</p>
                <div class="slide-buttons">
                    <a href="admission" class="btn-primary">Admission</a>
                </div>
            </div>
        </div>
        
        <!-- Slide 3 -->
        <div class="slide">
            <div class="slide-image"style="background-image: url('../img/3.jpeg');"></div>
            <div class="slide-overlay"></div>
            <div class="slide-content">
                <div class="slide-badge">Holistic Development</div>
                <h2 class="slide-title">Mind, Body & Spirit</h2>
                <p class="slide-description">Balanced curriculum for complete student development.</p>
                <div class="slide-buttons">
                    <a href="admission" class="btn-primary">Admission</a>
                </div>
            </div>
        </div>
        
        <!-- Slider Controls -->
        <div class="slider-controls">
            <button class="slider-btn prev-btn" aria-label="Previous Slide">
                <i class="fas fa-chevron-left"></i>
            </button>
            
            <!-- Slide Counter & Dots -->
            <div class="slider-info">
                <div class="slide-counter">
                    <span class="current-slide">01</span> / <span class="total-slides">03</span>
                </div>
                <div class="slider-dots">
                    <span class="dot active" data-slide="0"></span>
                    <span class="dot" data-slide="1"></span>
                    <span class="dot" data-slide="2"></span>
                </div>
            </div>
            
            <button class="slider-btn next-btn" aria-label="Next Slide">
                <i class="fas fa-chevron-right"></i>
            </button>
        </div>
    </div>
</section>


<style>
    /* Founder Profile Section with Big Image */
    .founder-profile {
        flex: 1;
        min-width: 400px;
        position: relative;
    }
    
    .founder-photo {
        margin-bottom: 30px;
        position: relative;
    }
    



    

    
    /* Responsive adjustments for big image */
    @media (max-width: 1200px) {
        .photo-frame img {
            height: 550px;
        }
    }
    
    @media (max-width: 992px) {
        .founder-profile {
            min-width: 100%;
        }
  
    }
    
    @media (max-width: 768px) {
        .photo-frame img {
            height: 450px;
        }
        
     
    }
    
    @media (max-width: 576px) {
        .photo-frame img {
            height: 400px;
        }
        
      
    }
</style>


<!-- Founder Welcome Section - Redesigned -->
<section class="founder-welcome-section">
    <div class="container">
        <!-- Section Header -->
        <div class="section-header">
            <h2 class="section-title">Welcome Message</h2>
            <p class="section-subtitle">From Our Founder</p>
        </div>

        <div class="welcome-content">
            <!-- Founder Image & Info -->
            <div class="founder-profile">
                <div class="founder-photo">
                    <div class="photo-frame">
                        <img src="../img/4ss.jpeg" 
                             alt="Founder of Adinoheight College" loading="lazy">
                        <div class="photo-badge">
                            <i class="fas fa-award"></i>
                            Founder
                        </div>
                    </div>
                </div>
                
                <div class="founder-details">
                    <h3 class="founder-name">Dr. </h3>
                    <p class="founder-role">Founder & Director</p>
                    
                    <div class="founder-highlights">
                        <div class="highlight-item">
                            <i class="fas fa-graduation-cap"></i>
                            <div>
                                <span class="highlight-label">20+ Years</span>
                                <span class="highlight-text">Education Experience</span>
                            </div>
                        </div>
                        <div class="highlight-item">
                            <i class="fas fa-users"></i>
                            <div>
                                <span class="highlight-label">1000+</span>
                                <span class="highlight-text">Students Guided</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Welcome Message -->
            <div class="welcome-message">
                <div class="message-intro">
                    <div class="quote-icon">
                        <i class="fas fa-quote-left"></i>
                    </div>
                    <h3 class="section-title">Building Future </h3>
                </div>
                
                <div class="message-text">
                    <p>Welcome to Adinoheightschool, where we are committed to raising Role Model  through quality education. Our mission goes beyond academic excellence; we are dedicated to nurturing well-rounded individuals who will make positive impacts in their communities and the world at large.</p>
                    
                    <p>Since our inception, we have maintained a tradition of excellence in education, combining modern teaching methodologies with timeless values. Our holistic approach ensures that every child receives not only the best academic foundation but also develops strong character, hip skills, and spiritual growth.</p>
                    
                    <p>At Adinoheightschool, we believe every child is unique and has the potential to excel. Our dedicated team of educators works tirelessly to create an environment where students can discover their talents, develop their abilities, and prepare for a successful future.</p>
                    
                    <p>We invite you to explore our campus, meet our team, and discover why Adinoheight College is the right choice for your child's educational journey.</p>
                </div>
                
                <div class="message-footer">
                    <div class="signature">
                        <div class="signature-line"></div>
                        <div class="signature-name">Evangelist Mrs Esther Olubunmi Ogunbola</div>
                        <div class="signature-title">Founder & Director</div>
                    </div>
                    
                    <div class="action-buttons">
                        <a href="about" class="btn btn-primary">
                            <span>Learn More</span>
                            <i class="fas fa-arrow-right"></i>
                        </a>
                        <a href="contact" class="btn btn-outline">
                            <span>Contact Us</span>
                            <i class="fas fa-envelope"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Core Values -->
        <div class="core-values">
            <div class="value-card">
                <div class="value-icon">
                    <i class="fas fa-star"></i>
                </div>
                <h4>Excellence</h4>
                <p>Pursuing the highest standards in education and character development</p>
            </div>
            
            <div class="value-card">
                <div class="value-icon">
                    <i class="fas fa-heart"></i>
                </div>
                <h4>Care</h4>
                <p>Nurturing each child with love, attention, and personalized guidance</p>
            </div>
            
            <div class="value-card">
                <div class="value-icon">
                    <i class="fas fa-leaf"></i>
                </div>
                <h4>Growth</h4>
                <p>Fostering holistic development in mind, body, and spirit</p>
            </div>
            
            <div class="value-card">
                <div class="value-icon">
                    <i class="fas fa-hands-helping"></i>
                </div>
                <h4>Community</h4>
                <p>Building strong partnerships between school, parents, and students</p>
            </div>
        </div>
    </div>
</section>

<!-- Academic Programs Section - Optimized -->
<section class="academic-programs-optimized">
    <div class="container">
        <!-- Section Header -->
        <div class="section-header">
            <span class="section-title">Our Programs</span>
           
            <p class="section-description">
                From early childhood nurturing to secondary school hip, 
                we provide quality education tailored to each developmental stage.
            </p>
        </div>

        <!-- Programs Grid -->
        <div class="programs-container">
            <!-- Crèche -->
            <div class="program-card">
                <div class="card-image">
                    <img src="../img/14s.jpeg" 
                         alt="Crèche at Adinoheight College" loading="lazy">
                    
                </div>
                <div class="card-content">
                    <div class="program-header">
                        <div class="program-icon">
                            <i class="fas fa-baby"></i>
                        </div>
                        <div class="program-title">
                            <h3>Pre-school</h3>
                            <p class="program-age">Infant Care</p>
                        </div>
                    </div>
                    <div class="program-excerpt">
                        <p>Working in partnership with busy and career parents, our ultra-modern Crèche provides a safe, nurturing environment...</p>
                    </div>
                    <div class="program-features">
                        <div class="feature">
                            <i class="fas fa-check"></i>
                            <span>Safe Environment</span>
                        </div>
                        <div class="feature">
                            <i class="fas fa-check"></i>
                            <span>Trained Caregivers</span>
                        </div>
                    </div>
                    
                </div>
            </div>

            <!-- Pre-School -->
            <div class="program-card">
                <div class="card-image">
                   <img src="../img/11.jpeg" 
                         alt="Pre-School at Adinoheight College" loading="lazy">
                   
                </div>
                <div class="card-content">
                    <div class="program-header">
                        <div class="program-icon">
                            <i class="fas fa-child"></i>
                        </div>
                        <div class="program-title">
                            <h3>Primary School</h3>
                            <p class="program-age">Early Education</p>
                        </div>
                    </div>
                    <div class="program-excerpt">
                        <p>Our educated caregivers provide structured, individualized care to each child, fostering early development...</p>
                    </div>
                    <div class="program-features">
                        <div class="feature">
                            <i class="fas fa-check"></i>
                            <span>Play-Based Learning</span>
                        </div>
                        <div class="feature">
                            <i class="fas fa-check"></i>
                            <span>Social Development</span>
                        </div>
                    </div>
                  
                </div>
            </div>

            <!-- Primary School -->
            <div class="program-card">
                <div class="card-image">
                    <img src="../img/13.jpeg" 
                         alt="Primary School at Adinoheight College" loading="lazy">
                  
                </div>
                <div class="card-content">
                    <div class="program-header">
                        <div class="program-icon">
                            <i class="fas fa-school"></i>
                        </div>
                        <div class="program-title">
                            <h3>Secondary School</h3>
                            <p class="program-age">Foundation Building</p>
                        </div>
                    </div>
                    <div class="program-excerpt">
                        <p>Education has witnessed unprecedented transformation. We provide a solid foundation for lifelong learning...</p>
                    </div>
                    <div class="program-features">
                        <div class="feature">
                            <i class="fas fa-check"></i>
                            <span>National Curriculum</span>
                        </div>
                        <div class="feature">
                            <i class="fas fa-check"></i>
                            <span>ICT Integration</span>
                        </div>
                    </div>
                   
                </div>
            </div>

            <!-- Secondary School -->
            <div class="program-card">
                <div class="card-image">
                    <img src="../img/13.jpeg" 
                         alt="Secondary School at Adinoheight College" loading="lazy">
                   
                </div>
                <div class="card-content">
                    <div class="program-header">
                        <div class="program-icon">
                            <i class="fas fa-graduation-cap"></i>
                        </div>
                        <div class="program-title">
                            <h3>College School</h3>
                            <p class="program-age">hip Preparation</p>
                        </div>
                    </div>
                    <div class="program-excerpt">
                        <p>Comprehensive secondary education focusing on academic excellence, hip, and higher education preparation...</p>
                    </div>
                    <div class="program-features">
                        <div class="feature">
                            <i class="fas fa-check"></i>
                            <span>WAEC/NECO Prep</span>
                        </div>
                        <div class="feature">
                            <i class="fas fa-check"></i>
                            <span>STEM Programs</span>
                        </div>
                    </div>
                   
                </div>
            </div>
        </div>

        <!-- CTA -->
        <div class="cta-section">
            <div class="cta-content">
                <h3 style="color:white;">Begin Your Child's Journey</h3>
                <p style="color:white;">Join our community of learners today</p>
            </div>
            <div class="cta-buttons">
                <a href="admission" class="btn-primary">Apply Now</a>
                <a href="contact" class="btn-secondary">Book a Visit</a>
            </div>
        </div>
    </div>
</section>

<?php
// Start session and output buffering at the VERY TOP
ob_start();


error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

include 'config/conn.php';

// Get page number for pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 9; // Number of posts per page
$offset = ($page - 1) * $limit;

// Get total number of published posts
$count_sql = "SELECT COUNT(*) as total FROM blog_posts WHERE status = 'published'";
$count_result = mysqli_query($conn, $count_sql);
$total_posts = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_posts / $limit);

// Fetch published posts with pagination
$sql = "SELECT bp.*, bc.name as category_name, bc.color as category_color,
               u.full_name as author_name
        FROM blog_posts bp
        LEFT JOIN blog_categories bc ON bp.category_id = bc.id
        LEFT JOIN users u ON bp.author_id = u.id
        WHERE bp.status = 'published'
        ORDER BY bp.published_at DESC
        LIMIT ? OFFSET ?";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $limit, $offset);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$posts = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Helper function to safely escape values
function safe_html($value) {
    if ($value === null || $value === '') {
        return '';
    }
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// Function to truncate text
function truncate_text($text, $length = 150) {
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

// Function to format date
function format_date($date_string) {
    if (empty($date_string)) return '';
    $date = new DateTime($date_string);
    return $date->format('M j, Y');
}
?>

<!-- Publications Section - Dynamic -->
<section class="publications-section">
    <div class="container">
        <!-- Section Header -->
        <div class="section-header">
            <span class="section-title">Latest News</span>
            <p class="section-description">
                Stay updated with the latest news, events, and achievements from Adinoheight College.
            </p>
        </div>

        <!-- Publications Grid -->
        <div class="publications-grid">
            <?php if (!empty($posts)): ?>
                <?php foreach ($posts as $post): ?>
                    <article class="publication-card">
                        <div class="card-image">
                            <div class="image-container">
                                <?php if (!empty($post['featured_image'])): ?>
                                    <img src="admin/uploads/blog/<?php echo safe_html($post['featured_image']); ?>" 
                                         alt="<?php echo safe_html($post['title']); ?>" loading="lazy">
                                <?php else: ?>
                                    <img src="https://images.unsplash.com/photo-1503676260728-1c00da094a0b?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&h=350&q=80" 
                                         alt="Default blog image" loading="lazy">
                                <?php endif; ?>
                                <div class="image-overlay"></div>
                            </div>
                            <?php if (!empty($post['category_name'])): ?>
                                <div class="category-badge" style="color: <?php echo safe_html($post['category_color'] ?? '#3b82f6'); ?>;">
                                    <?php echo safe_html($post['category_name']); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="card-content">
                            <div class="meta-info">
                                <time datetime="<?php echo safe_html($post['published_at']); ?>" class="date">
                                    <i class="far fa-calendar"></i>
                                    <?php echo format_date($post['published_at']); ?>
                                </time>
                                <span class="author">
                                    <i class="far fa-user"></i>
                                    <?php echo safe_html($post['author_name'] ?? 'Admin'); ?>
                                </span>
                            </div>
                            
                            <h3 class="card-title"><?php echo safe_html($post['title']); ?></h3>
                            
                            <div class="card-excerpt">
                                <p><?php echo truncate_text(strip_tags($post['excerpt'] ?: $post['content'])); ?></p>
                            </div>
                            
                            <a href="blog-detail.php?slug=<?php echo safe_html($post['slug']); ?>" class="card-link">
                                <span>Read Story</span>
                                <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-posts">
                    <h3>No News Articles Yet</h3>
                    <p>Check back later for updates and announcements.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?>">&laquo; Prev</a>
                <?php else: ?>
                    <span class="disabled">&laquo; Prev</span>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <?php if ($i == $page): ?>
                        <span class="current"><?php echo $i; ?></span>
                    <?php else: ?>
                        <a href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo $page + 1; ?>">Next &raquo;</a>
                <?php else: ?>
                    <span class="disabled">Next &raquo;</span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php
mysqli_close($conn);
ob_end_flush();
?>

<script>
   
</script>
<!-- Events Section -->
<?php
include 'config/conn.php';

// Fetch upcoming events (events from today onwards)
$currentDate = date('Y-m-d');
$sql = "SELECT id, title, description, event_date, start_time, end_time, location, image_path 
        FROM events 
        WHERE event_date >= '$currentDate'
        ORDER BY event_date ASC 
        LIMIT 4";

$result = mysqli_query($conn, $sql);
$events = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>

<section class="events-section">
    <div class="container">
        <!-- Section Header -->
        <div class="section-header">
            <span class="section-badge">Upcoming</span>
            <h2 class="section-title">School Events & Activities</h2>
        </div>

        <!-- Events Grid -->
        <div class="events-container">
            <?php if (!empty($events)): ?>
                <?php foreach ($events as $event): 
                    $eventDate = new DateTime($event['event_date']);
                    $startTime = date("g:i A", strtotime($event['start_time']));
                    $endTime = date("g:i A", strtotime($event['end_time']));
                    
                    // Determine duration
                    $duration = "";
                    if ($event['start_time'] && $event['end_time']) {
                        $start = new DateTime($event['start_time']);
                        $end = new DateTime($event['end_time']);
                        $interval = $start->diff($end);
                        
                        if ($interval->h >= 8) {
                            $duration = "Full Day Event";
                        } else {
                            $duration = $interval->h . " Hours";
                            if ($interval->i > 0) $duration .= " " . $interval->i . " Minutes";
                        }
                    }
                ?>
                    <div class="event-card">
                        <div class="event-media">
                            <?php if (!empty($event['image_path'])): ?>
                                <img src="uploads/events/<?php echo htmlspecialchars($event['image_path']); ?>" 
                                     alt="<?php echo htmlspecialchars($event['title']); ?>" 
                                     loading="lazy">
                            <?php else: ?>
                                <img src="https://images.unsplash.com/photo-1540575467063-178a50c2df87?ixlib=rb-4.0.3&auto=format&fit=crop&w=600&h=400&q=80" 
                                     alt="Event Image" loading="lazy">
                            <?php endif; ?>
                            
                            <div class="event-date">
                                <span class="day"><?php echo $eventDate->format('d'); ?></span>
                                <span class="month"><?php echo strtoupper($eventDate->format('M')); ?></span>
                            </div>
                        </div>
                        
                        <div class="event-content">
                            <div class="event-category">
                                <!-- You can add category logic here based on your database -->
                                <span class="category-tag sports">Event</span>
                                <span class="event-time"><?php echo $startTime; ?></span>
                            </div>
                            
                            <h3 class="event-title"><?php echo htmlspecialchars($event['title']); ?></h3>
                            
                            <div class="event-details">
                                <div class="detail">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <span><?php echo htmlspecialchars($event['location']); ?></span>
                                </div>
                                <div class="detail">
                                    <i class="far fa-clock"></i>
                                    <span><?php echo $duration; ?></span>
                                </div>
                            </div>
                            
                            <p class="event-description">
                                <?php 
                                $description = htmlspecialchars($event['description']);
                                echo strlen($description) > 100 ? substr($description, 0, 100) . '...' : $description;
                                ?>
                            </p>
                            
                            <div class="event-actions">
                                <a href="single-event.php?id=<?php echo $event['id']; ?>" class="view-details">
                                    View Details
                                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
                                        <path d="M3 8H13M13 8L9 4M13 8L9 12" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                                    </svg>
                                </a>
                                <button class="add-calendar" data-event-id="<?php echo $event['id']; ?>">
                                    <i class="far fa-calendar-plus"></i>
                                    Add to Calendar
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-events">
                    <p>No upcoming events scheduled. Check back soon!</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- View All Events -->
        <div class="events-cta">
            <div class="cta-content">
                <h3>Want to see more?</h3>
                <p>View our complete event calendar with all upcoming activities and important dates</p>
            </div>
            <a href="events.php" class="cta-button">
                View All Events
                <svg width="20" height="20" viewBox="0 0 20 20" fill="none">
                    <path d="M4 10H16M16 10L10 4M16 10L10 16" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                </svg>
            </a>
        </div>
    </div>
</section>

<style>
/* Add to Calendar Button Styles */
.add-calendar {
    background: #f0f0f0;
    border: none;
    padding: 8px 16px;
    border-radius: 6px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 14px;
    color: #555;
    transition: all 0.3s ease;
}

.add-calendar:hover {
    background: #e0e0e0;
}

.add-calendar i {
    font-size: 14px;
}

.no-events {
    grid-column: 1 / -1;
    text-align: center;
    padding: 40px;
    background: #f8f9fa;
    border-radius: 10px;
    color: #666;
}
</style>

<script>
// Add to Calendar functionality
document.addEventListener('DOMContentLoaded', function() {
    const calendarButtons = document.querySelectorAll('.add-calendar');
    
    calendarButtons.forEach(button => {
        button.addEventListener('click', function() {
            const eventId = this.getAttribute('data-event-id');
            
            // You can implement calendar integration here
            // Example: Google Calendar, Outlook, or download .ics file
            
            // For now, show a confirmation
            const originalText = this.innerHTML;
            this.innerHTML = '<i class="fas fa-check"></i> Added!';
            this.style.background = '#4CAF50';
            this.style.color = 'white';
            
            setTimeout(() => {
                this.innerHTML = originalText;
                this.style.background = '';
                this.style.color = '';
            }, 2000);
            
            // Log the action
            console.log(`Added event ${eventId} to calendar`);
        });
    });
});
</script>



    <?php include 'include/footer.php'; // Includes the footer ?>
    

      <style>
        /* Carousel Styles */
     
    </style>
    <script src="js/scriptss.js">
    
</script>
</body>
</html>