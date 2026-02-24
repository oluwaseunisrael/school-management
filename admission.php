<?php 
include 'include/header.php';
include 'config/conn.php';
?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admission Process - Adinoheight College</title>
    <meta name="description" content="Learn about the admission process at Adinoheight College. Discover requirements, application steps, and important dates for enrollment.">
    <meta name="keywords" content="Adinoheight College admission, school enrollment, application process, admission requirements, school registration">
    <style>
        /* Hero Section */
        .admission-hero {
            background: linear-gradient(rgba(37, 99, 235, 0.8), rgba(30, 64, 175, 0.9)), 
                        url('../img/13.jpeg') center/cover no-repeat;
            color: white;
            padding: 80px 0 60px;
            text-align: center;
            position: relative;
            min-height: 40vh;
            display: flex;
            align-items: center;
        }
        
        .admission-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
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
            max-width: 800px;
            margin-left: auto;
            margin-right: auto;
        }
        
        /* Process Steps */
        .process-steps {
            display: flex;
            flex-direction: column;
            gap: 40px;
            max-width: 900px;
            margin: 0 auto 60px;
            position: relative;
        }
        
        .process-step {
            display: flex;
            gap: 25px;
            position: relative;
        }
        
        .step-number {
            width: 60px;
            height: 60px;
            background: #2563eb;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: 700;
            flex-shrink: 0;
            position: relative;
            z-index: 2;
        }
        
        .step-content {
            flex: 1;
            padding: 25px;
            background: #f8fafc;
            border-radius: 10px;
            border-left: 5px solid #2563eb;
        }
        
        .step-title {
            color: #1e293b;
            font-size: 1.3rem;
            margin-bottom: 15px;
            font-weight: 600;
        }
        
        .step-description {
            color: #475569;
            line-height: 1.6;
            margin-bottom: 20px;
            font-size: 1.05rem;
        }
        
        .step-features {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .step-feature {
            color: #475569;
            margin-bottom: 10px;
            padding-left: 25px;
            position: relative;
            line-height: 1.5;
        }
        
        .step-feature:before {
            content: "✓";
            position: absolute;
            left: 0;
            color: #2563eb;
            font-weight: bold;
        }
        
        /* Requirements Section */
        .requirements-section {
            padding: 60px 0;
            background: #f8fafc;
            border-radius: 15px;
            margin: 60px 0;
        }
        
        .requirements-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 30px;
            max-width: 1000px;
            margin: 0 auto;
        }
        
        @media (min-width: 768px) {
            .requirements-grid {
                grid-template-columns: 1fr 1fr;
            }
        }
        
        .requirement-card {
            padding: 30px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            text-align: center;
        }
        
        .requirement-icon {
            font-size: 2.5rem;
            margin-bottom: 20px;
            color: #2563eb;
        }
        
        .requirement-title {
            color: #1e293b;
            font-size: 1.3rem;
            margin-bottom: 20px;
            font-weight: 600;
        }
        
        .requirement-list {
            list-style: none;
            padding: 0;
            margin: 0;
            text-align: left;
        }
        
        .requirement-item {
            color: #475569;
            margin-bottom: 12px;
            padding-left: 25px;
            position: relative;
            line-height: 1.5;
        }
        
        .requirement-item:before {
            content: "•";
            position: absolute;
            left: 0;
            color: #2563eb;
            font-weight: bold;
            font-size: 1.2rem;
        }
        
        /* CTA Section */
        .cta-section {
            background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
            color: white;
            padding: 60px 0;
            text-align: center;
            border-radius: 15px;
            margin-top: 60px;
        }
        
        .cta-buttons-1 {
            display: flex;
            flex-direction: column;
            gap: 20px;
            max-width: 600px;
            margin: 30px auto 0;
        }
        
        @media (min-width: 768px) {
            .cta-buttons-1 {
                flex-direction: row;
                justify-content: center;
                flex-wrap: wrap;
            }
        }
        
        .cta-btn {
            display: inline-block;
            background: white;
            color: #2563eb;
            padding: 12px 25px;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            text-align: center;
        }
        
        .cta-btn:hover {
            background: #f8fafc;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .cta-btn.outline {
            background: transparent;
            color: white;
            border: 2px solid white;
        }
        
        .cta-btn.outline:hover {
            background: rgba(255,255,255,0.1);
            border-color: #f8fafc;
        }
        
        /* FAQ Section */
        .faq-section {
            margin: 60px 0;
        }
        
        .faq-container {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .faq-item {
            margin-bottom: 15px;
            border-radius: 8px;
            overflow: hidden;
            background: #f8fafc;
        }
        
        .faq-question {
            padding: 20px;
            background: #2563eb;
            color: white;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .faq-answer {
            padding: 20px;
            color: #475569;
            line-height: 1.6;
            background: white;
            border-top: 1px solid #e5e7eb;
        }
        
        /* Mobile Styles */
        @media (max-width: 768px) {
            .admission-hero {
                padding: 60px 0 40px;
                min-height: 40vh;
            }
            
            .section-title {
                font-size: 1.5rem;
            }
            
            .process-step {
                flex-direction: column;
                gap: 15px;
            }
            
            .step-number {
                width: 50px;
                height: 50px;
                font-size: 1.2rem;
            }
            
            .step-content {
                padding: 20px;
            }
            
            .requirements-section, .cta-section {
                padding: 40px 0;
                margin: 40px 0;
                border-radius: 0;
            }
            
            .requirement-card {
                padding: 25px 20px;
            }
            
            .cta-buttons {
                gap: 15px;
            }
            
            .cta-btn {
                padding: 10px 20px;
                font-size: 0.95rem;
            }
        }
        
        @media (max-width: 480px) {
            .admission-hero h1 {
                font-size: 1.5rem;
            }
            
            .section-title {
                font-size: 1.5rem;
            }
            
            .step-content {
                padding: 20px 15px;
            }
            
            .requirement-card {
                padding: 20px 15px;
            }
        }
        
        /* Hover Effects */
        .process-step:hover .step-number {
            background: #1e40af;
            transform: scale(1.05);
            transition: all 0.3s ease;
        }
        
        .step-content:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }
        
        .requirement-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }
        
        /* Fallback if image doesn't load */
        .admission-hero {
            background-color: #2563eb;
        }
        
        .text-center {
            text-align: center;
        }
        
        .mb-16 {
            margin-bottom: 40px;
        }
    </style>
</head>
<body>
    <!-- Admission Hero Section -->
    <section class="admission-hero">
        <div class="admission-container">
            <h1 class="section-title" style="color: white;">Admission Process</h1>
            <p class="section-subtitle" style="color: #e5e7eb;">
                Begin your journey to excellence at Adinoheight College. Our admission process is designed to identify students who will thrive in our nurturing academic environment.
            </p>
        </div>
    </section>

    <!-- Admission Process Steps -->
    <section class="admission-container">
        <div class="text-center mb-16">
            <h2 class="section-title">How to Apply</h2>
        </div>
        
        <div class="process-steps">
            <!-- Step 1 -->
            <div class="process-step">
                <div class="step-number">1</div>
                <div class="step-content">
                    <h3 class="step-title">Inquiry & Tour</h3>
                    <p class="step-description">
                        Begin by learning more about our school community and educational approach. We encourage all prospective families to visit our campus.
                    </p>
                    <ul class="step-features">
                        <li class="step-feature">Submit an online inquiry form</li>
                        <li class="step-feature">Schedule a campus tour</li>
                        <li class="step-feature">Attend our open house events</li>
                    </ul>
                </div>
            </div>
            
            <!-- Step 2 -->
            <div class="process-step">
                <div class="step-number">2</div>
                <div class="step-content">
                    <h3 class="step-title">Application Submission</h3>
                    <p class="step-description">
                        Complete and submit the application form along with all required documents. Our admissions team will review your submission.
                    </p>
                    <ul class="step-features">
                        <li class="step-feature">Fill out the application form</li>
                        <li class="step-feature">Submit required documents</li>
                        <li class="step-feature">Pay the application fee</li>
                    </ul>
                </div>
            </div>
            
            <!-- Step 3 -->
            <div class="process-step">
                <div class="step-number">3</div>
                <div class="step-content">
                    <h3 class="step-title">Assessment & Interview</h3>
                    <p class="step-description">
                        Students will be invited for an assessment to evaluate their academic readiness, followed by an interview with our admissions team.
                    </p>
                    <ul class="step-features">
                        <li class="step-feature">Academic assessment test</li>
                        <li class="step-feature">Student interview</li>
                        <li class="step-feature">Parent meeting</li>
                    </ul>
                </div>
            </div>
            
            <!-- Step 4 -->
            <div class="process-step">
                <div class="step-number">4</div>
                <div class="step-content">
                    <h3 class="step-title">Admission Decision</h3>
                    <p class="step-description">
                        Our admissions committee will review your application and assessment results. You will receive notification of the decision within two weeks.
                    </p>
                    <ul class="step-features">
                        <li class="step-feature">Committee review</li>
                        <li class="step-feature">Admission decision notification</li>
                        <li class="step-feature">Acceptance package sent</li>
                    </ul>
                </div>
            </div>
            
            <!-- Step 5 -->
            <div class="process-step">
                <div class="step-number">5</div>
                <div class="step-content">
                    <h3 class="step-title">Enrollment</h3>
                    <p class="step-description">
                        Complete the enrollment process by submitting all required forms and fees to secure your child's place at Adinoheight College.
                    </p>
                    <ul class="step-features">
                        <li class="step-feature">Submit enrollment forms</li>
                        <li class="step-feature">Pay tuition deposit</li>
                        <li class="step-feature">Attend orientation program</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- Requirements Section -->
    <section class="requirements-section">
        <div class="admission-container">
            <div class="text-center mb-16">
                <h2 class="section-title">Admission Requirements</h2>
                
            </div>
            
            <div class="requirements-grid">
                <!-- Documents -->
                <div class="requirement-card">
                    <div class="requirement-icon">📄</div>
                    <h3 class="requirement-title">Required Documents</h3>
                    <ul class="requirement-list">
                        <li class="requirement-item">Completed application form</li>
                        <li class="requirement-item">Birth certificate</li>
                        <li class="requirement-item">Previous school records</li>
                        <li class="requirement-item">Immunization records</li>
                        <li class="requirement-item">Passport photographs</li>
                        <li class="requirement-item">Recommendation letters</li>
                    </ul>
                </div>
              
                <!-- Academic Requirements -->
                <div class="requirement-card">
                    <div class="requirement-icon">🎓</div>
                    <h3 class="requirement-title">Academic Requirements</h3>
                    <ul class="requirement-list">
                        <li class="requirement-item">Satisfactory academic records</li>
                        <li class="requirement-item">Passing score on entrance assessment</li>
                        <li class="requirement-item">English language proficiency</li>
                        <li class="requirement-item">Mathematics proficiency</li>
                        <li class="requirement-item">Readiness for grade level</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- FAQ Section -->
    <section class="faq-section">
        <div class="admission-container">
            <div class="text-center mb-16">
                <h2 class="section-title">Frequently Asked Questions</h2>
               
            </div>
            
            <div class="faq-container">
                <!-- FAQ Item 1 -->
                <div class="faq-item">
                    <div class="faq-question" onclick="toggleFAQ(this)">
                        What is the application deadline?
                        <span>+</span>
                    </div>
                    <div class="faq-answer" style="display: none;">
                        We accept applications throughout the year, but for guaranteed consideration for the next academic year, we recommend submitting your application by March 31st.
                    </div>
                </div>
                
                <!-- FAQ Item 2 -->
                <div class="faq-item">
                    <div class="faq-question" onclick="toggleFAQ(this)">
                        What age groups do you accept?
                        <span>+</span>
                    </div>
                    <div class="faq-answer" style="display: none;">
                        We accept students from Crèche (6 months) through Secondary School (18 years). Each age group has specific admission requirements.
                    </div>
                </div>
                
                <!-- FAQ Item 3 -->
               
                <!-- FAQ Item 4 -->
                <div class="faq-item">
                    <div class="faq-question" onclick="toggleFAQ(this)">
                        Can international students apply?
                        <span>+</span>
                    </div>
                    <div class="faq-answer" style="display: none;">
                        Yes, we welcome international students. Additional documentation may be required, including proof of guardianship and valid residency status.
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <div class="admission-container">
            <h2 class="section-title" style="color: white;">Ready to Begin Your Journey?</h2>
            <p class="section-subtitle" style="color: #e5e7eb;">
                Join the Adinoheight College community and give your child the gift of exceptional education
            </p>
            
            <div class="cta-buttons-1">
                <a href="admission-form.php" class="cta-btn">
                    Download Application Form
                </a>
                <a href="contact.php" class="cta-btn outline">
                    Schedule a Tour
                </a>
                <a href="contact.php" class="cta-btn outline">
                    Contact Admissions
                </a>
            </div>
        </div>
    </section>

    <script>
        // FAQ toggle functionality
        function toggleFAQ(element) {
            const answer = element.nextElementSibling;
            const icon = element.querySelector('span');
            
            // Toggle answer visibility
            if (answer.style.display === 'block') {
                answer.style.display = 'none';
                icon.textContent = '+';
            } else {
                answer.style.display = 'block';
                icon.textContent = '−';
            }
        }
        
        // Initialize with some FAQ open
        document.addEventListener('DOMContentLoaded', function() {
            // Open first FAQ by default
            const firstQuestion = document.querySelector('.faq-question');
            if (firstQuestion) {
                const firstAnswer = firstQuestion.nextElementSibling;
                firstAnswer.style.display = 'block';
                firstQuestion.querySelector('span').textContent = '−';
            }
        });
    </script>
</body>

<?php 
include 'include/footer.php';
?>