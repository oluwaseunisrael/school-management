<!-- Footer Section - Modern Redesign -->
<footer class="site-footer">
    <div class="footer-wave">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320">
            <path fill="#1d4ed8" fill-opacity="1" d="M0,160L48,170.7C96,181,192,203,288,202.7C384,203,480,181,576,160C672,139,768,117,864,128C960,139,1056,181,1152,192C1248,203,1344,181,1392,170.7L1440,160L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path>
        </svg>
    </div>
    
    <div class="footer-main">
        <div class="footer-container">
            <!-- Top Section -->
            <div class="footer-top">
                <!-- Brand Column -->
                <div class="footer-column brand-column">
                    <div class="footer-logo">
                        <img src="img/logotwo.png" alt="Adinoheight College Logo">
                        <div class="logo-text">
                            <h3 class="school-name">Adinoheightschools</h3>
                            <p class="school-tagline">Raising Role Model</p>
                        </div>
                    </div>
                    <p class="school-description">
                        Providing exceptional education from Early Years to College with a focus on character development and academic excellence.
                    </p>
                    
                    <div class="contact-info">
                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fas fa-phone-alt"></i>
                            </div>
                            <div class="contact-detail">
                                <span class="contact-label">Call Us</span>
                                <a href="tel:+2349162602222" class="contact-value">+234 9162602222</a>
                            </div>
                        </div>
                        
                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <div class="contact-detail">
                                <span class="contact-label">Email Us</span>
                                <a href="mailto:info@adinoheightschools.com" class="contact-value">info@adinoheightschool.com</a>
                            </div>
                        </div>
                        
                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                            <div class="contact-detail">
                                <span class="contact-label">Location</span>
                                <span class="contact-value">Ogun, Nigeria</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="social-links">
                        <a href="#" class="social-link" aria-label="Facebook">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="#" class="social-link" aria-label="Twitter">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="#" class="social-link" aria-label="Instagram">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="#" class="social-link" aria-label="YouTube">
                            <i class="fab fa-youtube"></i>
                        </a>
                        <a href="#" class="social-link" aria-label="LinkedIn">
                            <i class="fab fa-linkedin-in"></i>
                        </a>
                    </div>
                </div>
                
                <!-- Quick Links Column -->
                <div class="footer-column">
                    <h4 class="column-title">Quick Links</h4>
                    <ul class="footer-links">
                        <li><a href="index" class="footer-link"><i class="fas fa-chevron-right"></i>Home</a></li>
                        <li><a href="about" class="footer-link"><i class="fas fa-chevron-right"></i>About Us</a></li>
                        <li><a href="admission" class="footer-link"><i class="fas fa-chevron-right"></i>Admissions</a></li>
                        <li><a href="portal_login" class="footer-link"><i class="fas fa-chevron-right"></i>Student Portal</a></li>
                        <li><a href="event" class="footer-link"><i class="fas fa-chevron-right"></i>Events</a></li>
                        <li><a href="gallery" class="footer-link"><i class="fas fa-chevron-right"></i>Gallery</a></li>
                        <li><a href="contact" class="footer-link"><i class="fas fa-chevron-right"></i>Contact Us</a></li>
                    </ul>
                </div>
                
                <!-- Programs Column -->
                <div class="footer-column">
                    <h4 class="column-title">Academic Programs</h4>
                    <ul class="footer-links">
                        <li><a href="creche" class="footer-link"><i class="fas fa-graduation-cap"></i>Early Years (Crèche)</a></li>
                        <li><a href="primary" class="footer-link"><i class="fas fa-graduation-cap"></i>Primary School</a></li>
                        <li><a href="secondary" class="footer-link"><i class="fas fa-graduation-cap"></i>Secondary School</a></li>
                        <li><a href="college" class="footer-link"><i class="fas fa-graduation-cap"></i>College Preparation</a></li>
                        <!--<li><a href="frequents" class="footer-link"><i class="fas fa-graduation-cap"></i>School Activities</a></li>
                        <li><a href="achievements" class="footer-link"><i class="fas fa-graduation-cap"></i>Achievements</a></li>-->
                    </ul>
                </div>
                
                <!-- Newsletter Column -->
               <!-- Newsletter Column -->
<div class="footer-column newsletter-column">
    <h4 class="column-title">Stay Updated</h4>
    <p class="newsletter-desc">Subscribe to our newsletter for latest updates and news</p>
    
    <!-- Newsletter Form -->
    <div class="newsletter-form">
        <?php
        // Display any stored messages
        if (isset($_SESSION['newsletter_message'])): 
            $message = $_SESSION['newsletter_message'];
            $message_type = $_SESSION['newsletter_message_type'];
            $submitted_email = $_SESSION['submitted_email'] ?? '';
        ?>
            <div class="message-box <?php echo htmlspecialchars($message_type); ?>">
                <?php echo htmlspecialchars($message); ?>
                <button class="close-message">&times;</button>
            </div>
            <?php
            // Clear the messages after displaying
            unset($_SESSION['newsletter_message']);
            unset($_SESSION['newsletter_message_type']);
            unset($_SESSION['submitted_email']);
        endif; 
        ?>
        
        <form method="POST" action="newsletter-submit.php" class="subscribe-form" id="newsletterForm">
            <div class="input-group">
                <input type="email" 
                       name="subscribe_email" 
                       id="subscribe_email"
                       placeholder="Enter your email"
                       value="<?php echo isset($submitted_email) ? htmlspecialchars($submitted_email) : ''; ?>"
                       required
                       pattern="[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}$">
                <button type="submit" class="submit-btn" id="submitBtn">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </div>
            <p class="privacy-note">
                <i class="fas fa-lock"></i> We respect your privacy. Unsubscribe anytime.
            </p>
        </form>
    </div>
    
    <!-- Quick Contact -->
    <div class="quick-contact">
        <h5>Quick Contact</h5>
        <a href="tel:+2349162602222" class="quick-call">
            <i class="fas fa-phone"></i>
            Call Now
        </a>
        <a href="contact#visit" class="quick-visit">
            <i class="fas fa-calendar"></i>
            Schedule Visit
        </a>
    </div>
</div>
            </div>
            
            <!-- Bottom Section -->
            <div class="footer-bottom">
                <div class="footer-bottom-content">
                    <div class="copyright">
                        <p>&copy; 2025 Adinoheight College. All Rights Reserved.</p>
                        <div class="footer-extra-links">
                           
                        </div>
                    </div>
                    
                  
                </div>
            </div>
        </div>
    </div>
</footer>

<style>
    /* Footer Modern Design */
    .site-footer {
        background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 100%);
        color: white;
        position: relative;
        margin-top: 80px;
    }
    
    .footer-wave {
        position: absolute;
        top: -80px;
        left: 0;
        width: 100%;
        height: 80px;
        overflow: hidden;
        line-height: 0;
    }
    
    .footer-wave svg {
        position: relative;
        display: block;
        width: calc(100% + 1.3px);
        height: 80px;
    }
    
    .footer-main {
        padding: 60px 0 30px;
        position: relative;
        z-index: 1;
    }
    
    .footer-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 20px;
    }
    
    /* Footer Top Section */
    .footer-top {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 40px;
        margin-bottom: 50px;
    }
    
    .footer-column {
        display: flex;
        flex-direction: column;
    }
    
    .brand-column {
        grid-column: span 1;
    }
    
    /* Brand Column */
    .footer-logo {
        display: flex;
        align-items: center;
        gap: 15px;
        margin-bottom: 20px;
    }
    
    .footer-logo img {
        width: 70px;
        height: 70px;
        border-radius: 12px;
        background: white;
        padding: 10px;
        object-fit: contain;
    }
    
    .logo-text h3 {
        font-size: 1.5rem;
        font-weight: 700;
        margin-bottom: 5px;
        color: white;
    }
    
    .logo-text p {
        color: #93c5fd;
        font-weight: 600;
        font-size: 0.9rem;
        letter-spacing: 1px;
    }
    
    .school-description {
        color: #cbd5e1;
        line-height: 1.6;
        margin-bottom: 25px;
        font-size: 0.95rem;
    }
    
    /* Contact Info */
    .contact-info {
        margin-bottom: 25px;
    }
    
    .contact-item {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        margin-bottom: 15px;
    }
    
    .contact-icon {
        width: 36px;
        height: 36px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        color: #93c5fd;
        font-size: 0.9rem;
    }
    
    .contact-detail {
        display: flex;
        flex-direction: column;
    }
    
    .contact-label {
        font-size: 0.8rem;
        color: #94a3b8;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 2px;
    }
    
    .contact-value {
        color: white;
        text-decoration: none;
        font-weight: 500;
        transition: color 0.3s ease;
    }
    
    .contact-value:hover {
        color: #93c5fd;
    }
    
    /* Social Links */
    .social-links {
        display: flex;
        gap: 12px;
    }
    
    .social-link {
        width: 40px;
        height: 40px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        text-decoration: none;
        transition: all 0.3s ease;
    }
    
    .social-link:hover {
        background: white;
        color: #1d4ed8;
        transform: translateY(-3px);
    }
    
    /* Column Titles */
    .column-title {
        font-size: 1.2rem;
        font-weight: 600;
        margin-bottom: 20px;
        padding-bottom: 10px;
        position: relative;
        color: white;
    }
    
    .column-title::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        width: 40px;
        height: 3px;
        background: #60a5fa;
        border-radius: 2px;
    }
    
    /* Footer Links */
    .footer-links {
        list-style: none;
        padding: 0;
        margin: 0;
    }
    
    .footer-links li {
        margin-bottom: 12px;
    }
    
    .footer-link {
        color: #cbd5e1;
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 10px;
        transition: all 0.3s ease;
        font-size: 0.95rem;
    }
    
    .footer-link i {
        font-size: 0.8rem;
        color: #60a5fa;
    }
    
    .footer-link:hover {
        color: white;
        transform: translateX(5px);
    }
    
    /* Newsletter Column */
    .newsletter-column {
        display: flex;
        flex-direction: column;
    }
    
    .newsletter-desc {
        color: #cbd5e1;
        margin-bottom: 20px;
        font-size: 0.95rem;
        line-height: 1.5;
    }
    
    .newsletter-form {
        margin-bottom: 25px;
    }
    
    .input-group {
        display: flex;
        margin-bottom: 10px;
    }
    
    .input-group input {
        flex: 1;
        padding: 12px 15px;
        border: none;
        border-radius: 8px 0 0 8px;
        background: rgba(255, 255, 255, 0.1);
        color: white;
        font-size: 0.95rem;
        outline: none;
    }
    
    .input-group input::placeholder {
        color: #94a3b8;
    }
    
    .submit-btn {
        background: #2563eb;
        color: white;
        border: none;
        padding: 0 20px;
        border-radius: 0 8px 8px 0;
        cursor: pointer;
        transition: background 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .submit-btn:hover {
        background: #1d4ed8;
    }
    
    .privacy-note {
        font-size: 0.8rem;
        color: #94a3b8;
        display: flex;
        align-items: center;
        gap: 5px;
    }
    
    /* Quick Contact */
    .quick-contact {
        background: rgba(255, 255, 255, 0.05);
        padding: 20px;
        border-radius: 12px;
        margin-top: auto;
    }
    
    .quick-contact h5 {
        font-size: 1rem;
        margin-bottom: 15px;
        color: white;
    }
    
    .quick-call, .quick-visit {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 20px;
        background: #2563eb;
        color: white;
        text-decoration: none;
        border-radius: 8px;
        font-weight: 500;
        transition: all 0.3s ease;
        margin-right: 10px;
        margin-bottom: 10px;
    }
    
    .quick-visit {
        background: transparent;
        border: 2px solid #2563eb;
    }
    
    .quick-call:hover {
        background: #1d4ed8;
        transform: translateY(-2px);
    }
    
    .quick-visit:hover {
        background: #2563eb;
        transform: translateY(-2px);
    }
    
    /* Message Box */
    .message-box {
        padding: 12px 15px;
        border-radius: 8px;
        margin-bottom: 15px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 0.9rem;
    }
    
    .message-box.success {
        background: #10b981;
        color: white;
    }
    
    .message-box.error {
        background: #ef4444;
        color: white;
    }
    
    .message-box.warning {
        background: #f59e0b;
        color: white;
    }
    
    .close-message {
        background: none;
        border: none;
        color: white;
        cursor: pointer;
        font-size: 1.2rem;
        line-height: 1;
    }
    
    /* Footer Bottom */
    .footer-bottom {
        border-top: 1px solid rgba(255, 255, 255, 0.1);
        padding-top: 25px;
    }
    
    .footer-bottom-content {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .copyright p {
        color: #94a3b8;
        font-size: 0.9rem;
        margin-bottom: 8px;
    }
    
    .footer-extra-links {
        display: flex;
        align-items: center;
        gap: 5px;
        font-size: 0.85rem;
    }
    
    .footer-extra-links a {
        color: #cbd5e1;
        text-decoration: none;
        transition: color 0.3s ease;
    }
    
    .footer-extra-links a:hover {
        color: white;
    }
    
    .divider {
        color: #64748b;
        margin: 0 5px;
    }
    
    .footer-credits {
        color: #94a3b8;
        font-size: 0.9rem;
    }
    
    .footer-credits i {
        color: #ef4444;
        margin: 0 5px;
    }
    
    /* Responsive Design */
    @media (max-width: 1024px) {
        .footer-top {
            grid-template-columns: repeat(2, 1fr);
            gap: 30px;
        }
        
        .brand-column {
            grid-column: span 2;
        }
    }
    
    @media (max-width: 768px) {
        .footer-wave {
            top: -60px;
            height: 60px;
        }
        
        .footer-main {
            padding: 40px 0 20px;
        }
        
        .footer-top {
            grid-template-columns: 1fr;
            gap: 40px;
        }
        
        .brand-column {
            grid-column: span 1;
        }
        
        .footer-bottom-content {
            flex-direction: column;
            text-align: center;
            gap: 20px;
        }
        
        .footer-logo {
            justify-content: center;
            text-align: center;
        }
        
        .social-links {
            justify-content: center;
        }
    }
    
    @media (max-width: 480px) {
        .footer-container {
            padding: 0 15px;
        }
        
        .quick-call, .quick-visit {
            display: block;
            width: 100%;
            margin-bottom: 10px;
            text-align: center;
        }
        
        .input-group {
            flex-direction: column;
        }
        
        .input-group input {
            border-radius: 8px;
            margin-bottom: 10px;
        }
        
        .submit-btn {
            border-radius: 8px;
            padding: 12px;
        }
    }
    
    /* Back to Top Button */
    .back-to-top {
        position: fixed;
        bottom: 30px;
        right: 30px;
        width: 50px;
        height: 50px;
        background: #2563eb;
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        opacity: 0;
        visibility: hidden;
        transition: all 0.3s ease;
        z-index: 1000;
        box-shadow: 0 4px 15px rgba(37, 99, 235, 0.3);
    }
    
    .back-to-top.visible {
        opacity: 1;
        visibility: visible;
    }
    
    .back-to-top:hover {
        background: #1d4ed8;
        transform: translateY(-3px);
        box-shadow: 0 6px 20px rgba(37, 99, 235, 0.4);
    }
</style>

<!-- Back to Top Button -->
<a href="#" class="back-to-top" id="backToTop">
    <i class="fas fa-chevron-up"></i>
</a>

<script>
    // Back to Top Functionality
    const backToTop = document.getElementById('backToTop');
    
    window.addEventListener('scroll', () => {
        if (window.pageYOffset > 300) {
            backToTop.classList.add('visible');
        } else {
            backToTop.classList.remove('visible');
        }
    });
    
    backToTop.addEventListener('click', (e) => {
        e.preventDefault();
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    });
    // Newsletter Form Validation and Submission
const newsletterForm = document.getElementById('newsletterForm');
if (newsletterForm) {
    newsletterForm.addEventListener('submit', function(e) {
        const emailInput = document.getElementById('subscribe_email');
        const submitBtn = document.getElementById('submitBtn');
        const originalHTML = submitBtn.innerHTML;
        
        // Basic email validation
        const email = emailInput.value.trim();
        const emailPattern = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
        
        if (!emailPattern.test(email)) {
            e.preventDefault();
            showMessage('Please enter a valid email address.', 'error');
            emailInput.focus();
            return;
        }
        
        // Show loading state
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        submitBtn.disabled = true;
        
        // The form will submit normally
    });
}

// Function to show messages
function showMessage(message, type) {
    // Remove existing message boxes
    const existingMessage = document.querySelector('.message-box');
    if (existingMessage) {
        existingMessage.remove();
    }
    
    // Create new message box
    const messageBox = document.createElement('div');
    messageBox.className = `message-box ${type}`;
    messageBox.innerHTML = `
        ${message}
        <button class="close-message">&times;</button>
    `;
    
    // Insert before the form
    const newsletterForm = document.querySelector('.newsletter-form .subscribe-form');
    if (newsletterForm) {
        newsletterForm.parentNode.insertBefore(messageBox, newsletterForm);
    }
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        if (messageBox.parentNode) {
            messageBox.style.opacity = '0';
            messageBox.style.transition = 'opacity 0.3s ease';
            setTimeout(() => {
                if (messageBox.parentNode) {
                    messageBox.remove();
                }
            }, 300);
        }
    }, 5000);
}

// Close Message Box
document.addEventListener('click', (e) => {
    if (e.target.classList.contains('close-message')) {
        const messageBox = e.target.closest('.message-box');
        if (messageBox) {
            messageBox.style.opacity = '0';
            setTimeout(() => messageBox.remove(), 300);
        }
    }
});
    // Close Message Box
    document.addEventListener('click', (e) => {
        if (e.target.classList.contains('close-message')) {
            e.target.parentElement.style.display = 'none';
        }
    });
    
    // Newsletter Form Submission Feedback
    const newsletterForm = document.querySelector('.subscribe-form');
    if (newsletterForm) {
        newsletterForm.addEventListener('submit', function() {
            const submitBtn = this.querySelector('.submit-btn');
            const originalHTML = submitBtn.innerHTML;
            
            // Show loading state
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            submitBtn.disabled = true;
            
            // Reset after 3 seconds if still loading
            setTimeout(() => {
                submitBtn.innerHTML = originalHTML;
                submitBtn.disabled = false;
            }, 3000);
        });
    }
    
    // Smooth scroll for footer links
    document.querySelectorAll('.footer-link[href^="#"]').forEach(link => {
        link.addEventListener('click', function(e) {
            if (this.getAttribute('href') === '#') return;
            
            e.preventDefault();
            const targetId = this.getAttribute('href');
            const targetElement = document.querySelector(targetId);
            
            if (targetElement) {
                window.scrollTo({
                    top: targetElement.offsetTop - 100,
                    behavior: 'smooth'
                });
            }
        });
    });
</script>