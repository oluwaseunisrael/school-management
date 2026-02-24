<!-- Footer -->
<footer class="footer">
    <div class="flex flex-col md:flex-row md:items-center justify-between px-6 py-4">
        <div class="mb-4 md:mb-0">
            <p class="text-sm text-gray-600 dark:text-gray-400">
                &copy; 2026 Adinoheightschools. All rights reserved.
            </p>
        </div>
       
    </div>
</footer>
</div> <!-- Close dashboard-container -->

<script>
    // Initialize everything when DOM is loaded
    document.addEventListener('DOMContentLoaded', function() {
        // Enhanced Mobile sidebar functionality
        const mobileMenuToggle = document.getElementById('mobileMenuToggle');
        const sidebar = document.querySelector('.sidebar');
        const sidebarClose = document.getElementById('sidebarClose');
        const overlay = document.getElementById('sidebarOverlay');
        const body = document.body;
        
        // Show sidebar
        function showSidebar() {
            sidebar.classList.add('active');
            overlay.classList.add('active');
            body.classList.add('sidebar-open');
            mobileMenuToggle.parentElement.parentElement.classList.add('menu-toggled');
        }
        
        // Hide sidebar
        function hideSidebar() {
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
            body.classList.remove('sidebar-open');
            mobileMenuToggle.parentElement.parentElement.classList.remove('menu-toggled');
        }
        
        // Toggle sidebar
        mobileMenuToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            if (sidebar.classList.contains('active')) {
                hideSidebar();
            } else {
                showSidebar();
            }
        });
        
        // Close sidebar with close button
        sidebarClose.addEventListener('click', hideSidebar);
        
        // Close sidebar with overlay
        overlay.addEventListener('click', hideSidebar);
        
        // Close sidebar with Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && sidebar.classList.contains('active')) {
                hideSidebar();
            }
        });
        
        // Touch gesture support for mobile
        let touchStartX = 0;
        let touchEndX = 0;
        
        document.addEventListener('touchstart', function(e) {
            touchStartX = e.changedTouches[0].screenX;
        });
        
        document.addEventListener('touchend', function(e) {
            touchEndX = e.changedTouches[0].screenX;
            handleSwipe();
        });
        
        function handleSwipe() {
            const swipeThreshold = 50;
            const swipeDistance = touchEndX - touchStartX;
            
            // Swipe right to open (only from left edge)
            if (touchStartX < 50 && swipeDistance > swipeThreshold && !sidebar.classList.contains('active')) {
                showSidebar();
            }
            
            // Swipe left to close
            if (swipeDistance < -swipeThreshold && sidebar.classList.contains('active')) {
                hideSidebar();
            }
        }
        
        // Close sidebar when clicking a menu item on mobile
        document.querySelectorAll('.menu-item').forEach(item => {
            item.addEventListener('click', function(e) {
                if (!this.classList.contains('active')) {
                    document.querySelectorAll('.menu-item').forEach(i => i.classList.remove('active'));
                    this.classList.add('active');
                }
                
                // Close sidebar on mobile after clicking
                if (window.innerWidth < 1024) {
                    hideSidebar();
                }
            });
        });
        
        // Show/hide sidebar close button based on screen size
        function updateSidebarCloseButton() {
            if (window.innerWidth < 1024) {
                sidebarClose.style.display = 'flex';
            } else {
                sidebarClose.style.display = 'none';
                // Ensure sidebar is visible on desktop
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
                body.classList.remove('sidebar-open');
            }
        }
        
        // Initial check
        updateSidebarCloseButton();
        
        // Update on resize
        window.addEventListener('resize', updateSidebarCloseButton);
        
        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(event) {
            if (window.innerWidth < 1024 && 
                !sidebar.contains(event.target) && 
                !mobileMenuToggle.contains(event.target) &&
                sidebar.classList.contains('active')) {
                hideSidebar();
            }
        });
        
        // Dark mode toggle
        const darkModeToggle = document.getElementById('darkModeToggle');
        const moonIcon = document.getElementById('moonIcon');
        const sunIcon = document.getElementById('sunIcon');
        
        darkModeToggle.addEventListener('click', function() {
            document.documentElement.classList.toggle('dark');
            moonIcon.classList.toggle('hidden');
            sunIcon.classList.toggle('hidden');
            localStorage.setItem('darkMode', document.documentElement.classList.contains('dark'));
        });
        
        // Check for saved dark mode preference
        if (localStorage.getItem('darkMode') === 'true') {
            document.documentElement.classList.add('dark');
            moonIcon.classList.add('hidden');
            sunIcon.classList.remove('hidden');
        }
        
        // Initialize attendance chart
        const ctx = document.getElementById('attendanceChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Week 1', 'Week 2', 'Week 3', 'Week 4', 'Week 5', 'Week 6', 'Week 7'],
                datasets: [{
                    label: 'Attendance Rate %',
                    data: [92, 94, 93, 95, 96, 94, 95],
                    borderColor: '#1d4ed8',
                    backgroundColor: 'rgba(29, 78, 216, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#1d4ed8',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: false,
                        min: 85,
                        max: 100,
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)'
                        },
                        ticks: {
                            color: '#64748b'
                        }
                    },
                    x: {
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)'
                        },
                        ticks: {
                            color: '#64748b'
                        }
                    }
                }
            }
        });
        
        // Tab switching
        const tabButtons = document.querySelectorAll('.tab-button');
        tabButtons.forEach(button => {
            button.addEventListener('click', function() {
                tabButtons.forEach(btn => btn.classList.remove('active'));
                this.classList.add('active');
                
                // Here you would load the appropriate content for the tab
                // For now, we'll just show an alert
                alert(`Loading ${this.textContent} section...`);
            });
        });
        
        // Form submissions
        document.getElementById('studentForm').addEventListener('submit', function(e) {
            e.preventDefault();
            alert('Student registered successfully!');
            closeStudentModal();
        });
        
        document.getElementById('attendanceForm').addEventListener('submit', function(e) {
            e.preventDefault();
            alert('Proceeding to take attendance...');
            closeAttendanceModal();
        });
        
        // Notification click handler
        document.querySelector('.relative button').addEventListener('click', function() {
            alert('Showing notifications...');
        });
    });
    
    // Modal functions
    function openStudentModal() {
        document.getElementById('studentModal').classList.add('active');
        document.body.style.overflow = 'hidden';
    }
    
    function closeStudentModal() {
        document.getElementById('studentModal').classList.remove('active');
        document.body.style.overflow = 'auto';
    }
    
    function openAttendanceModal() {
        document.getElementById('attendanceModal').classList.add('active');
        document.body.style.overflow = 'hidden';
    }
    
    function closeAttendanceModal() {
        document.getElementById('attendanceModal').classList.remove('active');
        document.body.style.overflow = 'auto';
    }
    
    function openExamModal() {
        alert('Exam scheduling modal would open here.');
    }
    
    // Close modals when clicking outside
    document.querySelectorAll('.modal').forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                modal.classList.remove('active');
                document.body.style.overflow = 'auto';
            }
        });
    });
    
    // Close modals with Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal').forEach(modal => {
                modal.classList.remove('active');
                document.body.style.overflow = 'auto';
            });
        }
    });
</script>
</body>
</html>