<?php include "include/header.php"?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Founders - Adinoheight College</title>
    <style>
        /* Hero Section */
        .director-hero {
            background: linear-gradient(rgba(30, 58, 138, 0.85), rgba(29, 78, 216, 0.85)), 
                        url('../img/4ss.jpeg') center/cover no-repeat;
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
        
        .director-hero h1 {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 1rem;
            line-height: 1.2;
        }
        
        .director-hero p {
            font-size: 1rem;
            opacity: 0.95;
            line-height: 1.5;
            max-width: 700px;
            margin: 0 auto;
        }
        
        /* Main Content */
        .directors-section {
            padding: 60px 0;
            background: white;
        }
        
        /* Section Titles */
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
        
        /* Director Cards */
        .director-card {
            max-width: 1000px;
            margin: 0 auto 60px;
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            display: grid;
            grid-template-columns: 1fr;
        }
        
        @media (min-width: 992px) {
            .director-card {
                grid-template-columns: 350px 1fr;
                min-height: 500px;
            }
            
            .director-card.reverse {
                grid-template-columns: 1fr 350px;
            }
            
            .director-card.reverse .director-image {
                order: 2;
            }
            
            .director-card.reverse .director-content {
                order: 1;
            }
        }
        
        .director-image {
            background-size: cover;
            background-position: center;
            min-height: 300px;
        }
        
        @media (max-width: 991px) {
            .director-image {
                height: 300px;
            }
        }
        
        .director-content {
            padding: 30px;
            background: #f8fafc;
        }
        
        .director-title {
            color: #1e293b;
            font-size: 1.6rem;
            font-weight: 700;
            margin-bottom: 8px;
            line-height: 1.3;
        }
        
        .director-role {
            color: #2563eb;
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .director-message {
            color: #475569;
            line-height: 1.7;
            margin-bottom: 25px;
            font-size: 1.05rem;
        }
        
        .director-message p {
            margin-bottom: 15px;
        }
        
        .director-signature {
            color: #1e293b;
            font-style: italic;
            line-height: 1.6;
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
        }
        
        .director-name {
            color: #2563eb;
            font-weight: 600;
            font-style: normal;
            display: block;
            margin-top: 5px;
        }
        
        /* Vision Statement */
        .vision-section {
            background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
            color: white;
            padding: 60px 0;
            margin: 60px 0;
            text-align: center;
            border-radius: 15px;
        }
        
        .vision-section h2 {
            font-size: 2rem;
            margin-bottom: 1rem;
            font-weight: 700;
        }
        
        .vision-section p {
            font-size: 1.2rem;
            opacity: 0.95;
            max-width: 800px;
            margin: 0 auto;
            line-height: 1.6;
        }
        
        /* Founder Info Cards */
        .founder-info {
            margin: 60px 0;
        }
        
        .founder-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            max-width: 1000px;
            margin: 0 auto;
        }
        
        .founder-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border-top: 4px solid #2563eb;
        }
        
        .founder-card h3 {
            color: #1e293b;
            font-size: 1.3rem;
            margin: 15px 0 10px;
            font-weight: 600;
        }
        
        .founder-card p {
            color: #64748b;
            font-size: 0.95rem;
            line-height: 1.5;
        }
        
        .founder-icon {
            font-size: 2.5rem;
            color: #2563eb;
            margin-bottom: 15px;
        }
        
        /* Quote Section */
        .quote-section {
            background: #f8fafc;
            padding: 40px;
            border-radius: 10px;
            margin: 40px 0;
            text-align: center;
            border-left: 5px solid #2563eb;
        }
        
        .quote {
            font-size: 1.3rem;
            color: #1e293b;
            font-style: italic;
            line-height: 1.6;
            max-width: 800px;
            margin: 0 auto 20px;
        }
        
        .quote-author {
            color: #2563eb;
            font-weight: 600;
            font-size: 1.1rem;
        }
        
        /* Mobile Styles */
        @media (max-width: 768px) {
            .director-hero {
                padding: 60px 0 40px;
                min-height: 40vh;
            }
            
            .director-hero h1 {
                font-size: 1.5rem;
            }
            
            .director-hero p {
                font-size: 1rem;
            }
            
            .section-titles {
                font-size: 1.5rem;
            }
            
            .directors-section {
                padding: 40px 0;
            }
            
            .director-content {
                padding: 20px;
            }
            
            .director-title {
                font-size: 1.3rem;
            }
            
            .vision-section {
                padding: 40px 20px;
                margin: 40px 0;
                border-radius: 0;
            }
            
            .vision-section h2 {
                font-size: 1.5rem;
            }
            
            .vision-section p {
                font-size: 1rem;
            }
            
            .founder-grid {
                grid-template-columns: 1fr;
                gap: 20px;
                padding: 0 10px;
            }
            
            .quote-section {
                padding: 25px 20px;
                margin: 30px 10px;
            }
            
            .quote {
                font-size: 1.1rem;
            }
        }
        
        @media (max-width: 480px) {
            .director-hero h1 {
                font-size: 1.5rem;
            }
            
            .director-hero p {
                font-size: 1rem;
            }
            
            .section-titles {
                font-size: 1.5rem;
            }
            
            .director-image {
                height: 250px;
            }
            
            .director-content {
                padding: 20px 15px;
            }
            
            .director-title {
                font-size: 1.2rem;
            }
            
            .director-message {
                font-size: 1rem;
            }
        }
        
        /* Hover Effects */
        .founder-card:hover {
            transform: translateY(-3px);
            transition: transform 0.3s ease;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        /* Fallback if image doesn't load */
        .director-hero {
            background-color: #1e293b;
        }
    </style>
</head>
<body>

    <!-- Director's Message Hero Section -->
    <section class="director-hero">
        <div class="container">
            <h1>A Message from Our Founders</h1>
            <p>Hear from the visionary leaders who established Adinoheight College with a mission to raise godly leaders through quality education.</p>
        </div>
    </section>

    <!-- Directors Messages Section -->
    <section class="directors-section">
        <div class="container">
            <h2 class="section-titles">Words from Our Founders</h2>
            <div class="title-line"></div>
            
            <!-- Rev Dr Michael Kolawole Ogunbola -->
            <div class="director-card">
                <div class="director-image" style="background-image: url('img/director.jpg');"></div>
                <div class="director-content">
                    <h3 class="director-title">A Message from Rev Dr Michael Kolawole Ogunbola</h3>
                    <p class="director-role">Founder, Adinoheight College</p>
                    <div class="director-message">
                        <p>Dear Students, Parents, and Friends of Adinoheight,</p>
                        <p>As one of the founders of this incredible institution, I am filled with immense pride and joy to welcome you to Adinoheight. This school is not just a place of learning; it is a dream realized, a vision brought to life, and a testament to the power of dedication and hard work.</p>
                        <p>From the very beginning, my goal has been to create a school that not only imparts knowledge but also instills values, builds character, and prepares students for the challenges of the future. At Adinoheight, we believe in the potential of every child, and we are committed to providing an environment where they can thrive academically, socially, and emotionally.</p>
                        <p>I am deeply grateful to our amazing team of educators, staff, and parents who share in this vision and work tirelessly to make it a reality. Together, we are shaping the leaders, innovators, and changemakers of tomorrow.</p>
                        <p>To our students, I encourage you to dream big, work hard, and never stop believing in yourselves. Remember, success is not just about what you achieve but also about the person you become in the process.</p>
                        <p>Thank you for being part of the Adinoheight family. Let's continue to grow, learn, and achieve greatness together.</p>
                    </div>
                    <p class="director-signature">With love and dedication,<br>
                    <span class="director-name">Rev Dr Michael Kolawole Ogunbola</span><br>
                    Co-Founder, Adinoheight School</p>
                </div>
            </div>
            
            <!-- Evangelist Mrs Esther Olubunmi Ogunbola -->
            <div class="director-card reverse">
                <div class="director-image" style="background-image: url('../img/4ss.jpeg');"></div>
                <div class="director-content">
                    <h3 class="director-title">A Message from Evangelist Mrs Esther Olubunmi Ogunbola</h3>
                    <p class="director-role">Co-Founder, Adinoheight College</p>
                    <div class="director-message">
                        <p>Dear Beloved Students, Parents, and Well-Wishers,</p>
                        <p>It is with a heart full of gratitude and joy that I welcome you to Adinoheight. As a co-founder of this school, I am deeply honored to be part of a community that values education, compassion, and the holistic development of every child.</p>
                        <p>Adinoheight was born out of a shared vision to create a nurturing space where children can grow, learn, and flourish. My passion has always been to ensure that every child feels loved, supported, and empowered to reach their full potential. At Adinoheight, we strive to create an environment where students are not only academically successful but also emotionally resilient and socially responsible.</p>
                        <p>I am incredibly proud of our dedicated team of teachers and staff who pour their hearts into shaping the lives of our students. Together, we are building a school that is more than just a place of learning—it is a second home for our children.</p>
                        <p>To our students, I want you to know that you are capable of achieving anything you set your minds to. Believe in yourselves, work hard, and always remember that kindness and integrity are the foundations of true success.</p>
                        <p>Thank you for being part of our Adinoheight family. Let's continue to inspire, support, and uplift one another as we journey together toward a brighter future.</p>
                    </div>
                    <p class="director-signature">With all my love,<br>
                    <span class="director-name">Evangelist Mrs Esther Olubunmi Ogunbola</span><br>
                    Co-Founder, Adinoheight School</p>
                </div>
            </div>
            
            <!-- Vision Statement -->
            <div class="vision-section">
                <h2>Our Shared Vision</h2>
                <p>To create a learning environment where academic excellence meets moral integrity, producing leaders who are not only knowledgeable but also compassionate, ethical, and ready to make positive impacts in their communities and the world at large.</p>
            </div>
            
         
            
            <!-- Inspirational Quote -->
            <div class="quote-section">
                <p class="quote">"Education is not just about filling the mind with knowledge, but about lighting a fire of curiosity, building character, and preparing hearts to serve humanity."</p>
                <p class="quote-author">— Adinoheightschool Founders</p>
            </div>
        </div>
    </section>

    <?php include "include/footer.php"?>
</body>
</html>