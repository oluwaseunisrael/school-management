<?php 
include 'include/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Gallery - Adinoheight School</title>
  <style>
    /* Hero Section */
    .gallery-hero {
        background: linear-gradient(rgba(30, 58, 138, 0.85), rgba(29, 78, 216, 0.85)), 
                    url('img/1.jpg') center/cover no-repeat;
        color: white;
        padding: 80px 0 60px;
        text-align: center;
        position: relative;
        min-height: 40vh;
        display: flex;
        align-items: center;
    }
    
    .container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 20px;
    }
    
    .gallery-hero h1 {
        font-size: 2rem;
        font-weight: 700;
        margin-bottom: 1rem;
        line-height: 1.2;
    }
    
    .gallery-hero p {
        font-size: 1rem;
        opacity: 0.95;
        line-height: 1.5;
        max-width: 700px;
        margin: 0 auto;
    }
    
    /* Main Content */
    .gallery-section {
        padding: 60px 0;
        background: white;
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
        max-width: 700px;
        margin-left: auto;
        margin-right: auto;
    }
    
    .title-line {
        width: 60px;
        height: 4px;
        background: #2563eb;
        margin: 10px auto 30px;
    }
    
    /* Filter Buttons */
    .gallery-filters {
        display: flex;
        justify-content: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 40px;
        padding: 0 20px;
    }
    
    .filter-btn {
        background: white;
        border: 1px solid #e2e8f0;
        color: #475569;
        padding: 8px 20px;
        border-radius: 30px;
        cursor: pointer;
        transition: all 0.3s ease;
        font-weight: 500;
        font-size: 0.95rem;
    }
    
    .filter-btn:hover, .filter-btn.active {
        background: #2563eb;
        color: white;
        border-color: #2563eb;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
    }
    
    /* Gallery Grid */
    .gallery-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 25px;
        padding: 0 20px;
        max-width: 1200px;
        margin: 0 auto;
    }
    
    .gallery-item {
        position: relative;
        overflow: hidden;
        border-radius: 10px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        height: 250px;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .gallery-item:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.15);
    }
    
    .gallery-item img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.5s ease;
    }
    
    .gallery-item:hover img {
        transform: scale(1.05);
    }
    
    .gallery-overlay {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: linear-gradient(to top, rgba(30, 58, 138, 0.85), transparent 50%);
        display: flex;
        align-items: flex-end;
        padding: 20px;
        opacity: 0;
        transition: opacity 0.3s ease;
    }
    
    .gallery-item:hover .gallery-overlay {
        opacity: 1;
    }
    
    .gallery-caption {
        color: white;
        width: 100%;
    }
    
    .gallery-caption h3 {
        font-size: 1.1rem;
        font-weight: 600;
        margin-bottom: 5px;
    }
    
    .gallery-caption p {
        font-size: 0.85rem;
        opacity: 0.9;
        line-height: 1.4;
    }
    
    /* Category Tags */
    .gallery-category {
        position: absolute;
        top: 15px;
        right: 15px;
        background: #2563eb;
        color: white;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 500;
        z-index: 2;
    }
    
    /* Empty State */
    .empty-gallery {
        text-align: center;
        padding: 60px 20px;
        color: #64748b;
    }
    
    .empty-gallery p {
        font-size: 1.1rem;
        margin-bottom: 20px;
    }
    
    /* Lightbox Modal */
    .lightbox-modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.95);
        z-index: 1000;
        justify-content: center;
        align-items: center;
        animation: fadeIn 0.3s ease;
    }
    
    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    
    .lightbox-content {
        max-width: 90%;
        max-height: 90%;
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: center;
    }
    
    .lightbox-img {
        max-width: 100%;
        max-height: 70vh;
        object-fit: contain;
        border-radius: 5px;
        box-shadow: 0 5px 25px rgba(0,0,0,0.3);
    }
    
    .lightbox-caption {
        color: white;
        text-align: center;
        margin-top: 20px;
        padding: 0 20px;
        max-width: 800px;
    }
    
    .lightbox-caption h3 {
        font-size: 1.3rem;
        margin-bottom: 8px;
        font-weight: 600;
    }
    
    .lightbox-caption p {
        font-size: 1rem;
        opacity: 0.9;
        line-height: 1.5;
    }
    
    .lightbox-close {
        position: absolute;
        top: 30px;
        right: 30px;
        color: white;
        font-size: 36px;
        cursor: pointer;
        z-index: 1001;
        background: rgba(255,255,255,0.1);
        width: 50px;
        height: 50px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: background 0.3s ease;
    }
    
    .lightbox-close:hover {
        background: rgba(255,255,255,0.2);
    }
    
    .lightbox-nav {
        position: absolute;
        top: 50%;
        width: 100%;
        display: flex;
        justify-content: space-between;
        transform: translateY(-50%);
        padding: 0 30px;
    }
    
    .lightbox-prev, .lightbox-next {
        color: white;
        font-size: 36px;
        cursor: pointer;
        background: rgba(255,255,255,0.1);
        width: 60px;
        height: 60px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.3s ease;
    }
    
    .lightbox-prev:hover, .lightbox-next:hover {
        background: rgba(255,255,255,0.2);
        transform: scale(1.1);
    }
    
    .lightbox-counter {
        position: absolute;
        bottom: 30px;
        left: 0;
        right: 0;
        text-align: center;
        color: white;
        font-size: 0.9rem;
        opacity: 0.8;
    }
    
    /* Mobile Styles */
    @media (max-width: 768px) {
        .gallery-hero {
            padding: 60px 0 40px;
            min-height: 40vh;
        }
        
        .gallery-hero h1 {
            font-size: 1.5rem;
        }
        
        .gallery-hero p {
            font-size: 1rem;
        }
        
        .section-title {
            font-size: 1.5rem;
        }
        
        .gallery-section {
            padding: 40px 0;
        }
        
        .gallery-grid {
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 15px;
            padding: 0 15px;
        }
        
        .gallery-item {
            height: 200px;
        }
        
        .gallery-filters {
            gap: 8px;
            margin-bottom: 30px;
        }
        
        .filter-btn {
            padding: 6px 15px;
            font-size: 0.9rem;
        }
        
        .lightbox-close {
            top: 20px;
            right: 20px;
            font-size: 30px;
            width: 40px;
            height: 40px;
        }
        
        .lightbox-nav {
            padding: 0 20px;
        }
        
        .lightbox-prev, .lightbox-next {
            width: 50px;
            height: 50px;
            font-size: 30px;
        }
        
        .lightbox-caption h3 {
            font-size: 1.1rem;
        }
        
        .lightbox-caption p {
            font-size: 0.9rem;
        }
    }
    
    @media (max-width: 480px) {
        .gallery-grid {
            grid-template-columns: 1fr;
            max-width: 350px;
            margin: 0 auto;
        }
        
        .gallery-item {
            height: 250px;
        }
        
        .gallery-filters {
            justify-content: center;
        }
        
        .filter-btn {
            margin-bottom: 5px;
        }
        
        .gallery-hero h1 {
            font-size: 1.5rem;
        }
        
        .section-title {
            font-size: 1.5rem;
        }
    }
    
    /* Hover Effects */
    .gallery-item {
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    /* Fallback if image doesn't load */
    .gallery-hero {
        background-color: #1e293b;
    }
  </style>
</head>
<body>

  <!-- Hero Section -->
  <section class="gallery-hero">
    <div class="container">
      <h1>Our Gallery</h1>
      <p>Capturing memorable moments from our vibrant school community and activities</p>
    </div>
  </section>

  <!-- Gallery Section -->
  <section class="gallery-section">
    <div class="container">
      <div class="section-header">
        <h2 class="section-title">School Life in Pictures</h2>
       
        <div class="title-line"></div>
      </div>

      <!-- Filter Buttons -->
      <div class="gallery-filters">
        <button class="filter-btn active" data-filter="all">All Photos</button>
        <button class="filter-btn" data-filter="campus">Campus</button>
        <button class="filter-btn" data-filter="classroom">Classroom</button>
        <button class="filter-btn" data-filter="activities">Activities</button>
        <button class="filter-btn" data-filter="sports">Sports</button>
        <button class="filter-btn" data-filter="events">Events</button>
        <button class="filter-btn" data-filter="students">Students</button>
      </div>

      <!-- Gallery Grid -->
      <div class="gallery-grid">
        <!-- Gallery Item 1 -->
        <div class="gallery-item" data-category="campus">
          <span class="gallery-category">Campus</span>
          <img src="img/5.jpg" alt="School Campus View">
          <div class="gallery-overlay">
            <div class="gallery-caption">
              <h3>Beautiful School Campus</h3>
              <p>Our modern and spacious campus environment</p>
            </div>
          </div>
        </div>
        
        <!-- Gallery Item 2 -->
        <div class="gallery-item" data-category="classroom">
          <span class="gallery-category">Classroom</span>
          <img src="img/11.jpg" alt="Classroom Learning Session">
          <div class="gallery-overlay">
            <div class="gallery-caption">
              <h3>Interactive Classroom</h3>
              <p>Students engaged in collaborative learning</p>
            </div>
          </div>
        </div>
        
        <!-- Gallery Item 3 -->
        <div class="gallery-item" data-category="activities">
          <span class="gallery-category">Activities</span>
          <img src="img/111.jpg" alt="Creative Art Class">
          <div class="gallery-overlay">
            <div class="gallery-caption">
              <h3>Art & Creativity</h3>
              <p>Students expressing creativity in art class</p>
            </div>
          </div>
        </div>
        
        <!-- Gallery Item 4 -->
        <div class="gallery-item" data-category="sports">
          <span class="gallery-category">Sports</span>
          <img src="img/primary.jpg" alt="Sports Day Activities">
          <div class="gallery-overlay">
            <div class="gallery-caption">
              <h3>Sports Day</h3>
              <p>Students participating in athletic activities</p>
            </div>
          </div>
        </div>
        
        <!-- Gallery Item 5 -->
        <div class="gallery-item" data-category="events">
          <span class="gallery-category">Events</span>
          <img src="img/elecone.jpg" alt="Science Fair Exhibition">
          <div class="gallery-overlay">
            <div class="gallery-caption">
              <h3>Science Exhibition</h3>
              <p>Students showcasing innovative projects</p>
            </div>
          </div>
        </div>
        
        <!-- Gallery Item 6 -->
        <div class="gallery-item" data-category="classroom">
          <span class="gallery-category">Classroom</span>
          <img src="img/electhree.jpg" alt="Library Reading Session">
          <div class="gallery-overlay">
            <div class="gallery-caption">
              <h3>Library Learning</h3>
              <p>Students exploring knowledge in our library</p>
            </div>
          </div>
        </div>
        
        <!-- Gallery Item 7 -->
        <div class="gallery-item" data-category="events">
          <span class="gallery-category">Events</span>
          <img src="img/electwo.jpg" alt="Graduation Ceremony">
          <div class="gallery-overlay">
            <div class="gallery-caption">
              <h3>Graduation Day</h3>
              <p>Celebrating academic achievements</p>
            </div>
          </div>
        </div>
        
        <!-- Gallery Item 8 -->
        <div class="gallery-item" data-category="students">
          <span class="gallery-category">Students</span>
          <img src="img/schoo.jfif" alt="Student Group Photo">
          <div class="gallery-overlay">
            <div class="gallery-caption">
              <h3>Happy Students</h3>
              <p>Our vibrant student community</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Lightbox Modal -->
  <div class="lightbox-modal" id="lightboxModal">
    <span class="lightbox-close" id="lightboxClose">&times;</span>
    <div class="lightbox-nav">
      <span class="lightbox-prev" id="lightboxPrev">&#10094;</span>
      <span class="lightbox-next" id="lightboxNext">&#10095;</span>
    </div>
    <div class="lightbox-content">
      <img class="lightbox-img" id="lightboxImg" src="" alt="">
      <div class="lightbox-caption" id="lightboxCaption"></div>
      <div class="lightbox-counter" id="lightboxCounter"></div>
    </div>
  </div>

  <script>
    // Gallery Filter Functionality
    document.addEventListener('DOMContentLoaded', function() {
      const filterButtons = document.querySelectorAll('.filter-btn');
      const galleryItems = document.querySelectorAll('.gallery-item');
      
      filterButtons.forEach(button => {
        button.addEventListener('click', function() {
          // Remove active class from all buttons
          filterButtons.forEach(btn => btn.classList.remove('active'));
          // Add active class to clicked button
          this.classList.add('active');
          
          const filterValue = this.getAttribute('data-filter');
          let visibleItems = 0;
          
          galleryItems.forEach(item => {
            if (filterValue === 'all' || item.getAttribute('data-category') === filterValue) {
              item.style.display = 'block';
              item.style.animation = 'fadeIn 0.5s ease';
              visibleItems++;
            } else {
              item.style.display = 'none';
            }
          });
          
          // Show empty state if no items
          const galleryGrid = document.querySelector('.gallery-grid');
          if (visibleItems === 0) {
            if (!document.querySelector('.empty-gallery')) {
              const emptyDiv = document.createElement('div');
              emptyDiv.className = 'empty-gallery';
              emptyDiv.innerHTML = '<p>No photos found in this category. Please select another category.</p>';
              galleryGrid.appendChild(emptyDiv);
            }
          } else {
            const emptyDiv = document.querySelector('.empty-gallery');
            if (emptyDiv) {
              emptyDiv.remove();
            }
          }
        });
      });
      
      // Lightbox Functionality
      const lightboxModal = document.getElementById('lightboxModal');
      const lightboxImg = document.getElementById('lightboxImg');
      const lightboxCaption = document.getElementById('lightboxCaption');
      const lightboxCounter = document.getElementById('lightboxCounter');
      const lightboxClose = document.getElementById('lightboxClose');
      const lightboxPrev = document.getElementById('lightboxPrev');
      const lightboxNext = document.getElementById('lightboxNext');
      
      let currentImageIndex = 0;
      const images = Array.from(galleryItems);
      
      // Open lightbox when gallery item is clicked
      galleryItems.forEach((item, index) => {
        item.addEventListener('click', function() {
          currentImageIndex = index;
          openLightbox();
        });
      });
      
      function openLightbox() {
        const imgSrc = images[currentImageIndex].querySelector('img').src;
        const captionTitle = images[currentImageIndex].querySelector('.gallery-caption h3').textContent;
        const captionDesc = images[currentImageIndex].querySelector('.gallery-caption p').textContent;
        
        lightboxImg.src = imgSrc;
        lightboxCaption.innerHTML = `<h3>${captionTitle}</h3><p>${captionDesc}</p>`;
        lightboxCounter.textContent = `${currentImageIndex + 1} / ${images.length}`;
        lightboxModal.style.display = 'flex';
        
        // Prevent body scrolling when lightbox is open
        document.body.style.overflow = 'hidden';
      }
      
      function closeLightbox() {
        lightboxModal.style.display = 'none';
        document.body.style.overflow = 'auto';
      }
      
      function showNextImage() {
        currentImageIndex = (currentImageIndex + 1) % images.length;
        openLightbox();
      }
      
      function showPrevImage() {
        currentImageIndex = (currentImageIndex - 1 + images.length) % images.length;
        openLightbox();
      }
      
      // Event listeners for lightbox controls
      lightboxClose.addEventListener('click', closeLightbox);
      lightboxNext.addEventListener('click', showNextImage);
      lightboxPrev.addEventListener('click', showPrevImage);
      
      // Close lightbox when clicking outside the image
      lightboxModal.addEventListener('click', function(e) {
        if (e.target === lightboxModal) {
          closeLightbox();
        }
      });
      
      // Keyboard navigation
      document.addEventListener('keydown', function(e) {
        if (lightboxModal.style.display === 'flex') {
          if (e.key === 'Escape') {
            closeLightbox();
          } else if (e.key === 'ArrowRight' || e.key === 'd') {
            showNextImage();
          } else if (e.key === 'ArrowLeft' || e.key === 'a') {
            showPrevImage();
          }
        }
      });
      
      // Add smooth scroll to gallery section
      const filterLinks = document.querySelectorAll('.filter-btn');
      filterLinks.forEach(link => {
        link.addEventListener('click', function(e) {
          e.preventDefault();
          const gallerySection = document.querySelector('.gallery-section');
          gallerySection.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
      });
    });
  </script>

<?php include 'include/footer.php'; ?>
</body>
</html>