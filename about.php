<?php include "include/header.php"?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - Adinoheight College</title>
    <link rel="stylesheet" type="text/css" href="css/abouts.css">
    <style>
        /* Hero Section */
        .about-hero {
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
        
        .about-hero h1 {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 1rem;
            line-height: 1.2;
        }
        
        .about-hero p {
            font-size: 1rem;
            opacity: 0.95;
            line-height: 1.5;
        }
        
        /* Main Content */
        .about-content {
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
        
        /* About Text */
        .about-text {
            color: #475569;
            line-height: 1.7;
            font-size: 1.1rem;
            margin-bottom: 50px;
            text-align: center;
            max-width: 900px;
            margin-left: auto;
            margin-right: auto;
        }
        
        /* Mission & Vision */
        .mission-vision {
            margin: 60px 0;
        }
        
        .mission-vision-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 30px;
            max-width: 900px;
            margin: 0 auto;
        }
        
        .mission-card, .vision-card {
            padding: 30px;
            border-radius: 10px;
            background: #f8fafc;
            border-left: 5px solid;
        }
        
        .mission-card {
            border-left-color: #2563eb;
        }
        
        .vision-card {
            border-left-color: #7c3aed;
        }
        
        .mission-card h3, .vision-card h3 {
            color: #1e293b;
            font-size: 1.5rem;
            margin-bottom: 15px;
            font-weight: 600;
        }
        
        .mission-card p, .vision-card p {
            color: #475569;
            line-height: 1.6;
        }
        
        /* Core Values */
        .values-section {
            margin: 60px 0;
        }
        
        .values-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            max-width: 1000px;
            margin: 0 auto;
        }
        
        .value-card {
            padding: 25px;
            background: #f8fafc;
            border-radius: 8px;
            text-align: center;
            border-top: 4px solid #2563eb;
        }
        
        .value-title {
            color: #1e293b;
            font-size: 1.3rem;
            margin: 15px 0 10px;
            font-weight: 600;
        }
        
        .value-card p {
            color: #64748b;
            font-size: 1rem;
            line-height: 1.6;
        }
        
        .value-number {
            color: #2563eb;
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        /* Facilities Section */
        .facilities-section {
            margin: 60px 0;
            background: #f8fafc;
            padding: 50px 0;
            border-radius: 15px;
        }
        
        .facilities-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            max-width: 1000px;
            margin: 0 auto;
        }
        
        .facility-card {
            padding: 25px;
            background: white;
            border-radius: 10px;
            text-align: center;
        }
        
        .facility-card h3 {
            color: #1e293b;
            font-size: 1.3rem;
            margin: 15px 0 10px;
            font-weight: 600;
        }
        
        .facility-card p {
            color: #64748b;
            font-size: 0.95rem;
            line-height: 1.5;
        }
        
        .facility-icon {
            font-size: 2.5rem;
            color: #2563eb;
            margin-bottom: 15px;
        }
        
        /* Mobile Styles */
        @media (max-width: 768px) {
            .about-hero {
                padding: 60px 0 40px;
                min-height: 40vh;
            }
            
            .about-hero h1 {
                font-size: 1.5rem;
            }
            
            .about-hero p {
                font-size: 1rem;
            }
            
            .section-title {
                font-size: 1.5rem;
            }
            
            .about-text {
                font-size: 1rem;
                padding: 0 10px;
            }
            
            .mission-card, .vision-card {
                padding: 25px 20px;
            }
            
            .mission-card h3, .vision-card h3 {
                font-size: 1.3rem;
            }
            
            .values-grid, .facilities-grid {
                grid-template-columns: 1fr;
                gap: 20px;
                padding: 0 10px;
            }
            
            .value-card, .facility-card {
                padding: 20px;
            }
            
            .value-title, .facility-card h3 {
                font-size: 1.2rem;
            }
            
            .facilities-section {
                padding: 40px 0;
                margin: 40px -20px;
                border-radius: 0;
            }
        }
        
        @media (max-width: 480px) {
            .about-hero h1 {
                font-size: 1.5rem;
            }
            
            .about-hero p {
                font-size: 1rem;
            }
            
            .section-title {
                font-size: 1.5rem;
            }
            
            .about-content {
                padding: 40px 0;
            }
            
            .mission-vision, .values-section, .facilities-section {
                margin: 40px 0;
            }
            
            .mission-card, .vision-card {
                padding: 20px 15px;
            }
            
            .value-card, .facility-card {
                padding: 20px 15px;
            }
        }
        
        /* Simple hover effects */
        .mission-card:hover, .vision-card:hover,
        .value-card:hover, .facility-card:hover {
            transform: translateY(-3px);
            transition: transform 0.3s ease;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        /* Fallback if image doesn't load */
        .about-hero {
            background-color: #2563eb;
        }
    </style>
</head>
<body>
    <!-- Simple Hero Section with Image -->
    <section class="about-hero">
        <div class="container">
            <div class="hero-content">
                <h1>About Adinoheightschools</h1>
                <p>Raising Godly Leaders Through Quality Education</p>
            </div>
        </div>
    </section>

    <!-- Simplified Content -->
    <section class="about-content">
        <div class="container">
            <h2 class="section-title">Our Story</h2>
            <div class="title-line"></div>
            
            <div class="about-text">
                <p>We are dedicated to nurturing both academic excellence and personal development. Our mission is to create an inclusive environment where students can explore their unique passions, build essential life skills, and grow into well-rounded individuals.</p>
                
                <p>At Adinoheight College, we believe in fostering a love for learning while instilling values such as integrity, respect, and teamwork. Our experienced faculty and modern facilities ensure that every child receives quality education and care.</p>
            </div>
            
            <!-- Mission & Vision -->
            <div class="mission-vision">
                <div class="mission-vision-grid">
                    <div class="mission-card">
                        <h3>Our Mission</h3>
                        <p>To nurture individuals with active and creative minds, compassion for others, and courage to pursue their dreams, grounded in the fear of God.</p>
                    </div>
                    
                    <div class="vision-card">
                        <h3>Our Vision</h3>
                        <p>To create one of the state's most effective schools through academic excellence and strong moral standards.</p>
                    </div>
                </div>
            </div>
            
            <!-- Core Values -->
            <div class="values-section">
                <h2 class="section-title">Our Core Values</h2>
                
                
                <div class="values-grid">
                    <div class="value-card">
                        <div class="value-number">01</div>
                        <h3 class="value-title">Integrity</h3>
                        <p>Upholding honesty and strong moral principles in all our actions</p>
                    </div>
                    
                    <div class="value-card">
                        <div class="value-number">02</div>
                        <h3 class="value-title">Excellence</h3>
                        <p>Pursuing the highest standards in education and character development</p>
                    </div>
                    
                    <div class="value-card">
                        <div class="value-number">03</div>
                        <h3 class="value-title">Care</h3>
                        <p>Nurturing each child with love, attention, and personalized guidance</p>
                    </div>
                    
                    <div class="value-card">
                        <div class="value-number">04</div>
                        <h3 class="value-title">Growth</h3>
                        <p>Fostering holistic development in mind, body, and spirit</p>
                    </div>
                    
                    <div class="value-card">
                        <div class="value-number">05</div>
                        <h3 class="value-title">Community</h3>
                        <p>Building strong partnerships between school, parents, and students</p>
                    </div>
                    
                    <div class="value-card">
                        <div class="value-number">06</div>
                        <h3 class="value-title">Respect</h3>
                        <p>Valuing every individual and treating others with dignity</p>
                    </div>
                </div>
            </div>
            
            <!-- Facilities Section -->
            <div class="facilities-section">
                <div class="container">
                    <h2 class="section-title">Our Facilities</h2>
                   
                    
                    <div class="facilities-grid">
                        <div class="facility-card">
                            <div class="facility-icon">🏫</div>
                            <h3>School Building</h3>
                            <p>Modern classrooms with smart learning technology and comfortable study environment</p>
                        </div>
                        
                        <div class="facility-card">
                            <div class="facility-icon">💻</div>
                            <h3>Computer Lab</h3>
                            <p>Fully equipped computer laboratory with high-speed internet and latest software</p>
                        </div>
                        
                        <div class="facility-card">
                            <div class="facility-icon">🔬</div>
                            <h3>Science Lab</h3>
                            <p>Well-equipped science laboratories for practical experiments and research</p>
                        </div>
                        
                        <div class="facility-card">
                            <div class="facility-icon">⚽</div>
                            <h3>Football Field</h3>
                            <p>Standard football field for sports activities and physical education</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

<?php include "include/footer.php"?>