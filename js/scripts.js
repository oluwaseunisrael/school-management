document.addEventListener('DOMContentLoaded', function() {
        const slides = document.querySelectorAll('.slide');
        const dots = document.querySelectorAll('.dot');
        const prevBtn = document.querySelector('.prev-btn');
        const nextBtn = document.querySelector('.next-btn');
        const currentSlideEl = document.querySelector('.current-slide');
        const progressBar = document.createElement('div');
        progressBar.className = 'progress-bar';
        
        // Create progress container if it doesn't exist
        const progressContainer = document.createElement('div');
        progressContainer.className = 'slide-progress';
        progressContainer.appendChild(progressBar);
        document.querySelector('.slider-container').appendChild(progressContainer);
        
        let currentSlide = 0;
        const totalSlides = slides.length;
        let slideInterval;
        let isPlaying = true;
        const slideDuration = 5000; // 5 seconds
        
        // Initialize
        updateSlideCounter();
        startAutoPlay();
        
        function showSlide(index) {
            // Hide all slides
            slides.forEach(slide => slide.classList.remove('active'));
            dots.forEach(dot => dot.classList.remove('active'));
            
            // Show selected slide
            slides[index].classList.add('active');
            dots[index].classList.add('active');
            currentSlide = index;
            
            updateSlideCounter();
            resetProgressBar();
        }
        
        function nextSlide() {
            currentSlide = (currentSlide + 1) % totalSlides;
            showSlide(currentSlide);
        }
        
        function prevSlide() {
            currentSlide = (currentSlide - 1 + totalSlides) % totalSlides;
            showSlide(currentSlide);
        }
        
        function updateSlideCounter() {
            currentSlideEl.textContent = (currentSlide + 1).toString().padStart(2, '0');
        }
        
        function startAutoPlay() {
            slideInterval = setInterval(nextSlide, slideDuration);
            isPlaying = true;
            updateProgressBar();
        }
        
        function stopAutoPlay() {
            clearInterval(slideInterval);
            isPlaying = false;
            progressBar.style.width = '0%';
        }
        
        function toggleAutoPlay() {
            if (isPlaying) {
                stopAutoPlay();
            } else {
                startAutoPlay();
            }
        }
        
        function resetProgressBar() {
            progressBar.style.width = '0%';
            if (isPlaying) {
                updateProgressBar();
            }
        }
        
        function updateProgressBar() {
            if (!isPlaying) return;
            
            let width = 0;
            const increment = 100 / (slideDuration / 100);
            
            const progressInterval = setInterval(() => {
                if (width >= 100 || !isPlaying) {
                    clearInterval(progressInterval);
                    return;
                }
                width += 1;
                progressBar.style.width = width + '%';
            }, slideDuration / 100);
        }
        
        // Event Listeners
        prevBtn.addEventListener('click', () => {
            prevSlide();
            stopAutoPlay();
            setTimeout(startAutoPlay, 3000);
        });
        
        nextBtn.addEventListener('click', () => {
            nextSlide();
            stopAutoPlay();
            setTimeout(startAutoPlay, 3000);
        });
        
        dots.forEach((dot, index) => {
            dot.addEventListener('click', () => {
                showSlide(index);
                stopAutoPlay();
                setTimeout(startAutoPlay, 3000);
            });
        });
        
        // Keyboard navigation
        document.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowLeft') prevSlide();
            if (e.key === 'ArrowRight') nextSlide();
        });
        
        // Touch swipe for mobile
        let touchStartX = 0;
        let touchEndX = 0;
        
        const slider = document.querySelector('.slider-container');
        
        slider.addEventListener('touchstart', (e) => {
            touchStartX = e.changedTouches[0].screenX;
        }, { passive: true });
        
        slider.addEventListener('touchend', (e) => {
            touchEndX = e.changedTouches[0].screenX;
            handleSwipe();
        }, { passive: true });
        
        function handleSwipe() {
            const swipeThreshold = 50;
            const diff = touchEndX - touchStartX;
            
            if (Math.abs(diff) > swipeThreshold) {
                if (diff > 0) {
                    // Swipe right - previous
                    prevSlide();
                } else {
                    // Swipe left - next
                    nextSlide();
                }
                stopAutoPlay();
                setTimeout(startAutoPlay, 3000);
            }
        }
        
        // Pause on hover (desktop only)
        if (window.innerWidth > 768) {
            slider.addEventListener('mouseenter', stopAutoPlay);
            slider.addEventListener('mouseleave', startAutoPlay);
        }
        
        // Auto-play toggle
        const autoPlayToggle = document.createElement('div');
        autoPlayToggle.className = 'auto-play-indicator';
        autoPlayToggle.innerHTML = '<i class="fas fa-play"></i> Auto';
        autoPlayToggle.addEventListener('click', toggleAutoPlay);
        slider.appendChild(autoPlayToggle);
        
        // Update play/pause icon
        function updateAutoPlayIcon() {
            const icon = autoPlayToggle.querySelector('i');
            icon.className = isPlaying ? 'fas fa-pause' : 'fas fa-play';
        }
        
        // Override toggle function
        const originalToggle = toggleAutoPlay;
        toggleAutoPlay = function() {
            originalToggle();
            updateAutoPlayIcon();
        };
        
        updateAutoPlayIcon();
    });




    