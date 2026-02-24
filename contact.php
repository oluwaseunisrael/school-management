<?php
// Include database connection and header at the top
include 'config/conn.php';
include 'include/header.php';

// Process form submission if it's a POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check if connection is established
    if (!$conn) {
        $error = 'Database connection failed: ' . mysqli_connect_error();
    } else {
        // Get form data from POST (not JSON)
        $name = isset($_POST['name']) ? trim($_POST['name']) : '';
        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
        $subject = isset($_POST['subject']) ? trim($_POST['subject']) : '';
        $message = isset($_POST['message']) ? trim($_POST['message']) : '';
        
        // Validate required fields
        if (empty($name) || empty($email) || empty($subject) || empty($message)) {
            $error = 'All required fields must be filled';
        } 
        // Validate email format
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address';
        }
        // Validate input length
        elseif (strlen($name) > 100) {
            $error = 'Name is too long (max 100 characters)';
        }
        elseif (strlen($email) > 100) {
            $error = 'Email is too long (max 100 characters)';
        }
        elseif (strlen($phone) > 20) {
            $error = 'Phone number is too long (max 20 characters)';
        }
        elseif (strlen($subject) > 200) {
            $error = 'Subject is too long (max 200 characters)';
        }
        elseif (strlen($message) > 2000) {
            $error = 'Message is too long (max 2000 characters)';
        }
        else {
            try {
                // Prepare SQL statement
                $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, phone, subject, message, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
                
                if (!$stmt) {
                    throw new Exception("Prepare failed: " . $conn->error);
                }
                
                // Bind parameters
                $bind_result = $stmt->bind_param("sssss", $name, $email, $phone, $subject, $message);
                
                if (!$bind_result) {
                    throw new Exception("Bind failed: " . $stmt->error);
                }
                
                // Execute query
                if ($stmt->execute()) {
                    $success = 'Thank you for your message! We will get back to you soon.';
                } else {
                    throw new Exception("Execute failed: " . $stmt->error);
                }
                
                $stmt->close();
                
            } catch (Exception $e) {
                error_log("Contact form error: " . $e->getMessage());
                $error = 'Sorry, there was an error sending your message. Please try again later.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact - Adinoheight College</title>
    <link rel="stylesheet" type="text/css" href="css/contact.css">
    <style>
        /* Hero Section */
        .contact-hero {
            background: linear-gradient(rgba(37, 99, 235, 0.8), rgba(30, 64, 175, 0.9)), 
                        url('images/contact-hero.jpg') center/cover no-repeat;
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
        
        .contact-hero h1 {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 1rem;
            line-height: 1.2;
        }
        
        .contact-hero p {
            font-size: 1rem;
            opacity: 0.95;
            line-height: 1.5;
        }
        
        /* Contact Content */
        .contact-content {
            padding: 60px 0;
            background: white;
        }
        
        .section-titles {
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
        
        /* Contact Grid */
        .contact-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 40px;
            max-width: 1000px;
            margin: 0 auto 60px;
        }
        
        @media (min-width: 768px) {
            .contact-grid {
                grid-template-columns: 1fr 1fr;
            }
        }
        
        /* Contact Info Card */
        .contact-info-card {
            padding: 30px;
            background: #f8fafc;
            border-radius: 10px;
            border-left: 5px solid #2563eb;
        }
        
        .contact-info-title {
            color: #1e293b;
            font-size: 1.5rem;
            margin-bottom: 25px;
            font-weight: 600;
        }
        
        .contact-detail {
            display: flex;
            align-items: flex-start;
            margin-bottom: 25px;
        }
        
        .contact-icon-wrapper {
            width: 40px;
            height: 40px;
            background: #2563eb;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            flex-shrink: 0;
        }
        
        .contact-text h4 {
            color: #1e293b;
            font-size: 1.1rem;
            margin-bottom: 5px;
            font-weight: 600;
        }
        
        .contact-text p {
            color: #475569;
            line-height: 1.5;
        }
        
        .contact-text a {
            color: #2563eb;
            text-decoration: none;
        }
        
        .contact-text a:hover {
            text-decoration: underline;
        }
        
        /* Contact Form Card */
        .contact-form-card {
            padding: 30px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .contact-form-title {
            color: #1e293b;
            font-size: 1.5rem;
            margin-bottom: 25px;
            font-weight: 600;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-label {
            display: block;
            color: #1e293b;
            font-size: 0.9rem;
            margin-bottom: 8px;
            font-weight: 500;
        }
        
        .form-label span {
            color: #dc2626;
        }
        
        .form-input, .form-textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 1rem;
            color: #374151;
            transition: border-color 0.3s;
        }
        
        .form-input:focus, .form-textarea:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }
        
        .form-textarea {
            min-height: 120px;
            resize: vertical;
        }
        
        /* Submit Button */
        .submit-btn {
            background: #2563eb;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s ease;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .submit-btn:hover {
            background: #1e40af;
        }
        
        .submit-btn:disabled {
            background: #94a3b8;
            cursor: not-allowed;
        }
        
        /* Response Messages */
        .response-message {
            padding: 15px;
            margin-top: 20px;
            border-radius: 6px;
            text-align: center;
            font-weight: 500;
        }
        
        .response-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .response-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        /* PHP response messages */
        .php-response {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 6px;
            text-align: center;
            font-weight: 500;
            max-width: 1000px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .php-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .php-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        /* Map Section */
        .map-container {
            margin-top: 60px;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        
        .map-container iframe {
            width: 100%;
            height: 400px;
            border: 0;
        }
        
        /* Loading Animation */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
            margin-right: 10px;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        /* Mobile Styles */
        @media (max-width: 768px) {
            .contact-hero {
                padding: 60px 0 40px;
                min-height: 40vh;
            }
            
            .contact-hero h1 {
                font-size: 1.5rem;
            }
            
            .contact-hero p {
                font-size: 1rem;
            }
            
            .section-titles {
                font-size: 1.5rem;
            }
            
            .contact-content {
                padding: 40px 0;
            }
            
            .contact-info-card, .contact-form-card {
                padding: 25px 20px;
            }
            
            .contact-info-title, .contact-form-title {
                font-size: 1.3rem;
            }
            
            .map-container iframe {
                height: 300px;
            }
        }
        
        @media (max-width: 480px) {
            .contact-hero h1 {
                font-size: 1.5rem;
            }
            
            .contact-hero p {
                font-size: 1rem;
            }
            
            .section-titles {
                font-size: 1.5rem;
            }
            
            .contact-info-card, .contact-form-card {
                padding: 20px 15px;
            }
            
            .contact-detail {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .contact-icon-wrapper {
                margin-bottom: 10px;
            }
        }
        
        /* Fallback if image doesn't load */
        .contact-hero {
            background-color: #2563eb;
        }
    </style>
</head>
<body>
    <!-- Hero Section -->
    <section class="contact-hero">
        <div class="container">
            <h1>Contact Adinoheightschools</h1>
            <p>Get in touch with us for inquiries or to schedule a visit</p>
        </div>
    </section>

    <!-- Contact Content Section -->
    <section class="contact-content">
        <div class="container">
            <h2 class="section-titles">We'd Love to Hear From You</h2>
            
            
            <!-- Display PHP response messages -->
            <?php if (isset($success)): ?>
                <div class="php-response php-success">
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="php-response php-error">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <div class="contact-grid">
                <!-- Contact Information -->
                <div class="contact-info-card">
                    <h3 class="contact-info-title">Get In Touch</h3>
                    
                    <div class="contact-detail">
                       
                        <div class="contact-text">
                            <h4>Address</h4>
                            <p>6, Ademuyiwa Lane, Off Ayepe Road,<br>Sagamu, Ogun State, Nigeria</p>
                        </div>
                    </div>
                    
                    <div class="contact-detail">
                       
                        <div class="contact-text">
                            <h4>Phone</h4>
                            <p><a href="tel:08056255718">08056255718</a></p>
                        </div>
                    </div>
                    
                    <div class="contact-detail">
                        
                        
                        <div class="contact-text">
                            <h4>Email</h4>
                            <p><a href="mailto:info@adinoheightschools.com">info@adinoheightschools.com</a></p>
                        </div>
                    </div>
                </div>
                
                <!-- Contact Form -->
                <div class="contact-form-card">
                    <h3 class="contact-form-title">Send Us a Message</h3>
                    <form id="contactForm" method="POST" action="">
                        <div class="form-group">
                            <label for="name" class="form-label">Full Name *</label>
                            <input type="text" id="name" name="name" class="form-input" placeholder="Your full name" 
                                   value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="email" class="form-label">Email Address *</label>
                            <input type="email" id="email" name="email" class="form-input" placeholder="Your email address" 
                                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="phone" class="form-label">Phone Number</label>
                            <input type="tel" id="phone" name="phone" class="form-input" placeholder="Your phone number" 
                                   value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="subject" class="form-label">Subject *</label>
                            <input type="text" id="subject" name="subject" class="form-input" placeholder="Message subject" 
                                   value="<?php echo isset($_POST['subject']) ? htmlspecialchars($_POST['subject']) : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="message" class="form-label">Message *</label>
                            <textarea id="message" name="message" class="form-textarea" placeholder="Your message" required><?php echo isset($_POST['message']) ? htmlspecialchars($_POST['message']) : ''; ?></textarea>
                        </div>
                        
                        <button type="submit" class="submit-btn">
                            Send Message 
                        </button>
                        
                        <!-- Response message container -->
                        <div id="formResponse" class="response-message" style="display: none;"></div>
                    </form>
                </div>
            </div>
            
            <!-- Map Section -->
            <div class="map-container">
                <iframe src="https://www.google.com/maps/embed?pb=!1m23!1m12!1m3!1d126767.54891996518!2d3.5495111578291567!3d6.83219440100789!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!4m8!3e6!4m0!4m5!1s0x103bdb887dfe363b%3A0x9fa49f841ed60b76!2s6%2C%20Ademuyiwa%20Lane%2C%20Off%20Ayepe%20Road%2C%20Sagamu%2C%20Ogun%20State!3m2!1d6.8321768!2d3.6318916!5e0!3m2!1sen!2sng!4v1740547974920!5m2!1sen!2sng" 
                        width="600" height="450" style="border:0;" 
                        allowfullscreen="" loading="lazy" 
                        referrerpolicy="no-referrer-when-downgrade"
                        title="Adinoheight College Location">
                </iframe>
            </div>
        </div>
    </section>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const contactForm = document.getElementById('contactForm');
        const responseDiv = document.getElementById('formResponse');
        const submitBtn = contactForm.querySelector('.submit-btn');
        
        contactForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Get form data
            const formData = {
                name: document.getElementById('name').value.trim(),
                email: document.getElementById('email').value.trim(),
                phone: document.getElementById('phone').value.trim(),
                subject: document.getElementById('subject').value.trim(),
                message: document.getElementById('message').value.trim()
            };
            
            // Validate form
            if (!formData.name || !formData.email || !formData.subject || !formData.message) {
                showResponse('Please fill in all required fields.', 'error');
                return;
            }
            
            if (!isValidEmail(formData.email)) {
                showResponse('Please enter a valid email address.', 'error');
                return;
            }
            
            // Show loading state
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="loading"></span> Sending...';
            
            // Hide previous response
            responseDiv.style.display = 'none';
            
            // Submit the form normally (no AJAX)
            this.submit();
        });
        
        function showResponse(message, type) {
            responseDiv.textContent = message;
            responseDiv.className = 'response-message response-' + type;
            responseDiv.style.display = 'block';
            
            // Scroll to response
            responseDiv.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
        
        function isValidEmail(email) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(email);
        }
    });
    </script>

    <?php include "include/footer.php"; ?>
</body>
</html>