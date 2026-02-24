<?php 
include 'include/header.php'; 
include 'config/conn.php'; 

$event = null;
$related_events = [];

// Fetch current event
if(isset($_GET['id'])) {
    $event_id = intval($_GET['id']);
    $sql = "SELECT * FROM events WHERE id = $event_id";
    $result = mysqli_query($conn, $sql);
    $event = mysqli_fetch_assoc($result);
}

// Fetch 3 other events (excluding current)
if($event) {
    $current_date = date('Y-m-d');
    $sql_related = "SELECT id, title, event_date, start_time, end_time, location, image_path 
                    FROM events 
                    WHERE id != $event_id 
                    AND event_date >= '$current_date'
                    ORDER BY event_date ASC 
                    LIMIT 3";
    $result_related = mysqli_query($conn, $sql_related);
    while($row = mysqli_fetch_assoc($result_related)) {
        $related_events[] = $row;
    }
}
?>

<?php if($event): ?>
<section class="single-event-section">
    <div class="container">
        <!-- Event Title -->
        <h1 class="event-title"><?php echo htmlspecialchars($event['title']); ?></h1>
        
        <!-- Meta Info -->
        <div class="event-meta">
            <div class="meta-item">
                <i class="far fa-calendar"></i>
                <span><?php echo date("F d, Y", strtotime($event['event_date'])); ?></span>
            </div>
            <div class="meta-item">
                <i class="far fa-clock"></i>
                <span>
                    <?php 
                    echo date("g:i A", strtotime($event['start_time']));
                    if (!empty($event['end_time'])) {
                        echo " - " . date("g:i A", strtotime($event['end_time']));
                    }
                    ?>
                </span>
            </div>
            <div class="meta-item">
                <i class="fas fa-map-marker-alt"></i>
                <span><?php echo htmlspecialchars($event['location']); ?></span>
            </div>
            <?php if (!empty($event['audience_type'])): ?>
            <div class="meta-item">
                <i class="fas fa-users"></i>
                <span><?php echo htmlspecialchars($event['audience_type']); ?></span>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Event Image -->
        <?php if(!empty($event['image_path'])): ?>
            <div class="event-image">
                <img src="uploads/events/<?php echo htmlspecialchars($event['image_path']); ?>" 
                     alt="<?php echo htmlspecialchars($event['title']); ?>" 
                     class="img-fluid">
            </div>
        <?php endif; ?>
        
        <!-- Event Description -->
        <div class="event-description">
            <h3>Event Details</h3>
            <p><?php echo nl2br(htmlspecialchars($event['description'])); ?></p>
        </div>
        
        <!-- Action Buttons -->
        <div class="event-actions">
            <button class="btn btn-primary add-calendar-btn" data-event-id="<?php echo $event['id']; ?>">
                <i class="far fa-calendar-plus"></i> Add to Calendar
            </button>
            <button class="btn btn-outline-primary share-event" data-event-title="<?php echo htmlspecialchars($event['title']); ?>">
                <i class="fas fa-share-alt"></i> Share Event
            </button>
            <a href="events.php" class="btn btn-link">
                <i class="fas fa-arrow-left"></i> Back to Events
            </a>
        </div>
    </div>
</section>

<!-- Related Events -->
<?php if (!empty($related_events)): ?>
<section class="related-events">
    <div class="container">
        <h2>Related Events</h2>
        <div class="related-events-grid">
            <?php foreach ($related_events as $related): 
                $eventDate = new DateTime($related['event_date']);
            ?>
                <div class="related-event-card">
                    <?php if (!empty($related['image_path'])): ?>
                        <img src="uploads/events/<?php echo htmlspecialchars($related['image_path']); ?>" 
                             alt="<?php echo htmlspecialchars($related['title']); ?>">
                    <?php endif; ?>
                    <div class="related-event-content">
                        <div class="related-event-date">
                            <span class="day"><?php echo $eventDate->format('d'); ?></span>
                            <span class="month"><?php echo $eventDate->format('M'); ?></span>
                        </div>
                        <h4><?php echo htmlspecialchars($related['title']); ?></h4>
                        <p>
                            <i class="far fa-clock"></i> 
                            <?php echo date("g:i A", strtotime($related['start_time'])); ?>
                        </p>
                        <a href="single-event.php?id=<?php echo $related['id']; ?>" class="btn btn-sm btn-outline">
                            View Details
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php else: ?>
    <div class="container text-center py-5">
        <h2>Event Not Found</h2>
        <p>The event you're looking for doesn't exist or has been removed.</p>
        <a href="events.php" class="btn btn-primary">Browse All Events</a>
    </div>
<?php endif; ?>

<?php include 'include/footer.php'; ?>

<style>


.single-event-section .container {
    max-width: 1000px;
    margin: 0 auto;
    background: #fff;
    padding: 40px;
 
   
}

.event-title {
    font-size: 2.5rem;
    font-weight: 700;
    color: #333;
    margin-bottom: 20px;
    line-height: 1.2;
}

.event-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
    margin-bottom: 30px;
    padding-bottom: 20px;
    border-bottom: 1px solid #eee;
}

.meta-item {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #666;
    font-size: 0.95rem;
}

.meta-item i {
    color: #667eea;
    width: 20px;
}

.event-image {
    margin: 30px 0;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
}

.event-image img {
    width: 100%;
    height: 400px;
    object-fit: cover;
    transition: transform 0.5s ease;
}

.event-image img:hover {
    transform: scale(1.02);
}

.event-description {
    margin: 30px 0;
    line-height: 1.8;
    color: #444;
    font-size: 1.1rem;
}

.event-description h3 {
    color: #333;
    margin-bottom: 15px;
    font-size: 1.5rem;
}

.event-actions {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
    margin-top: 40px;
    padding-top: 30px;
    border-top: 1px solid #eee;
}

.btn {
    padding: 12px 24px;
    border-radius: 8px;
    font-weight: 500;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s ease;
}

.btn-primary {
    background: blue;
    color: white;
    border: none;
}

.btn-primary:hover {
    background:blue;
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
}

.btn-outline-primary {
    border: 2px solid blue;
    color: blue;
    background: transparent;
}

.btn-outline-primary:hover {
    background: blue;
    color: white;
}

.btn-link {
    color: #666;
}

.btn-link:hover {
    color: #667eea;
}

/* Related Events */
.related-events {
    padding: 60px 0;
    background: #f8f9fa;
}

.related-events h2 {
    text-align: center;
    margin-bottom: 40px;
    color: #333;
}

.related-events-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 30px;
    max-width: 1200px;
    margin: 0 auto;
}

.related-event-card {
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 5px 15px rgba(0,0,0,0.08);
    transition: transform 0.3s ease;
}

.related-event-card:hover {
    transform: translateY(-5px);
}

.related-event-card img {
    width: 100%;
    height: 200px;
    object-fit: cover;
}

.related-event-content {
    padding: 20px;
    position: relative;
}

.related-event-date {
    position: absolute;
    top: -20px;
    right: 20px;
    background: #667eea;
    color: white;
    padding: 10px;
    border-radius: 8px;
    text-align: center;
    min-width: 60px;
}

.related-event-date .day {
    display: block;
    font-size: 1.5rem;
    font-weight: bold;
    line-height: 1;
}

.related-event-date .month {
    font-size: 0.8rem;
    text-transform: uppercase;
}

.related-event-content h4 {
    margin: 10px 0 5px;
    font-size: 1.2rem;
    color: #333;
}

.related-event-content p {
    color: #666;
    margin-bottom: 15px;
    font-size: 0.9rem;
}

.btn-sm {
    padding: 8px 16px;
    font-size: 0.9rem;
}

.btn-outline {
    border: 1px solid #667eea;
    color: #667eea;
    background: transparent;
}

.btn-outline:hover {
    background: #667eea;
    color: white;
}

/* Responsive Design */
@media (max-width: 768px) {
    .single-event-section .container {
        padding: 20px;
        margin: 0 15px;
    }
    
    .event-title {
        font-size: 1.8rem;
    }
    
    .event-meta {
        flex-direction: column;
        gap: 10px;
    }
    
    .event-image img {
        height: 250px;
    }
    
    .event-actions {
        flex-direction: column;
    }
    
    .btn {
        width: 100%;
        justify-content: center;
    }
    
    .related-events-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
// Add to Calendar functionality
document.addEventListener('DOMContentLoaded', function() {
    const addToCalendarBtn = document.querySelector('.add-calendar-btn');
    const shareBtn = document.querySelector('.share-event');
    
    if (addToCalendarBtn) {
        addToCalendarBtn.addEventListener('click', function() {
            const eventId = this.getAttribute('data-event-id');
            const eventTitle = '<?php echo addslashes($event['title']); ?>';
            const eventDate = '<?php echo $event['event_date']; ?>';
            const startTime = '<?php echo $event['start_time']; ?>';
            const endTime = '<?php echo $event['end_time']; ?>';
            const location = '<?php echo addslashes($event['location']); ?>';
            
            // Create .ics file
            createICSFile(eventTitle, eventDate, startTime, endTime, location);
        });
    }
    
    if (shareBtn) {
        shareBtn.addEventListener('click', function() {
            const eventTitle = this.getAttribute('data-event-title');
            const url = window.location.href;
            
            if (navigator.share) {
                navigator.share({
                    title: eventTitle,
                    text: 'Check out this event: ' + eventTitle,
                    url: url
                });
            } else {
                // Fallback: Copy to clipboard
                navigator.clipboard.writeText(url).then(() => {
                    alert('Event link copied to clipboard!');
                });
            }
        });
    }
    
    function createICSFile(title, date, start, end, location) {
        // Format date for ICS
        const startDateTime = date.replace(/-/g, '') + 'T' + start.replace(/:/g, '') + '00';
        const endDateTime = date.replace(/-/g, '') + 'T' + end.replace(/:/g, '') + '00';
        
        const icsContent = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'BEGIN:VEVENT',
            'SUMMARY:' + title,
            'DTSTART:' + startDateTime,
            'DTEND:' + endDateTime,
            'LOCATION:' + location,
            'DESCRIPTION:' + title,
            'END:VEVENT',
            'END:VCALENDAR'
        ].join('\n');
        
        // Create and download .ics file
        const blob = new Blob([icsContent], { type: 'text/calendar' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = title.replace(/[^a-z0-9]/gi, '_').toLowerCase() + '.ics';
        document.body.appendChild(a);
        a.click();
        window.URL.revokeObjectURL(url);
        document.body.removeChild(a);
    }
});
</script>