<?php 
include 'include/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>College - Adinoheight School</title>
  <style>
    /* Hero Section */
    .college-hero {
        background: linear-gradient(rgba(30, 58, 138, 0.85), rgba(29, 78, 216, 0.85)), 
                    url('../img/13.jpeg') center/cover no-repeat;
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
    
    .college-hero h1 {
        font-size: 2rem;
        font-weight: 700;
        margin-bottom: 1rem;
        line-height: 1.2;
    }
    
    .college-hero p {
        font-size: 1rem;
        opacity: 0.95;
        line-height: 1.5;
        max-width: 700px;
        margin: 0 auto;
    }
    
    /* Main Content */
    .college-content-section {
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
    
    /* About College */
    .college-about {
        margin-bottom: 60px;
    }
    
    .college-about-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 40px;
        max-width: 1000px;
        margin: 0 auto;
    }
    
    @media (min-width: 768px) {
        .college-about-grid {
            grid-template-columns: 1fr 1fr;
        }
    }
    
    .college-text-card {
        padding: 30px;
        background: #f8fafc;
        border-radius: 10px;
        border-left: 5px solid #2563eb;
    }
    
    .college-text-card p {
        color: #475569;
        line-height: 1.7;
        margin-bottom: 20px;
        font-size: 1.1rem;
    }
    
    .college-text-card strong {
        color: #1e293b;
        font-weight: 600;
    }
    
    .college-image {
        border-radius: 10px;
        overflow: hidden;
        box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        height: 350px;
    }
    
    .college-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    
    /* Facilities */
    .facilities-section {
        margin: 60px 0;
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
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        border-top: 4px solid #2563eb;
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
    
    /* Program Highlights */
    .programs-section {
        margin: 60px 0;
        background: #f8fafc;
        padding: 50px 0;
        border-radius: 15px;
    }
    
    .programs-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 25px;
        max-width: 1000px;
        margin: 0 auto;
    }
    
    .program-card {
        padding: 25px;
        background: white;
        border-radius: 10px;
        text-align: center;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }
    
    .program-card h3 {
        color: #1e293b;
        font-size: 1.3rem;
        margin: 15px 0 10px;
        font-weight: 600;
    }
    
    .program-card p {
        color: #64748b;
        font-size: 0.95rem;
        line-height: 1.5;
    }
    
    .program-icon {
        font-size: 2.5rem;
        color: #2563eb;
        margin-bottom: 15px;
    }
    
    /* Why Choose Us */
    .why-choose-section {
        margin: 60px 0;
        background: #f8fafc;
        padding: 50px 0;
        border-radius: 15px;
    }
    
    .why-list {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
        max-width: 800px;
        margin: 0 auto;
    }
    
    .why-item {
        padding: 20px;
        background: white;
        border-radius: 10px;
        text-align: center;
        font-weight: 600;
        color: #1e293b;
        border-left: 4px solid #2563eb;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }
    
    /* Call to Action */
    .cta-section {
        background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
        color: white;
        padding: 60px 0;
        text-align: center;
        border-radius: 15px;
        margin-top: 60px;
    }
    
    .cta-section h2 {
        font-size: 2rem;
        margin-bottom: 1rem;
        font-weight: 700;
    }
    
    .cta-section p {
        font-size: 1.1rem;
        opacity: 0.95;
        margin-bottom: 30px;
        max-width: 600px;
        margin-left: auto;
        margin-right: auto;
    }
    
    .cta-button {
        display: inline-block;
        background: white;
        color: #2563eb;
        padding: 12px 30px;
        border-radius: 6px;
        font-size: 1rem;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.3s ease;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }
    
    .cta-button:hover {
        background: #f8fafc;
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(0,0,0,0.15);
    }
    
    /* Mobile Styles */
    @media (max-width: 768px) {
        .college-hero {
            padding: 60px 0 40px;
            min-height: 40vh;
        }
        
        .college-hero h1 {
            font-size: 1.5rem;
        }
        
        .college-hero p {
            font-size: 1rem;
        }
        
        .section-title {
            font-size: 1.5rem;
        }
        
        .college-content-section {
            padding: 40px 0;
        }
        
        .college-text-card, .facility-card, .program-card, .why-item {
            padding: 20px;
        }
        
        .college-image {
            height: 250px;
        }
        
        .facilities-grid, .programs-grid, .why-list {
            grid-template-columns: 1fr;
            gap: 20px;
            padding: 0 10px;
        }
        
        .cta-section {
            padding: 40px 20px;
            margin: 40px 0;
            border-radius: 0;
        }
        
        .cta-section h2 {
            font-size: 1.5rem;
        }
    }
    
    @media (max-width: 480px) {
        .college-hero h1 {
            font-size: 1.5rem;
        }
        
        .college-hero p {
            font-size: 1rem;
        }
        
        .section-title {
            font-size: 1.5rem;
        }
        
        .college-about-grid {
            gap: 20px;
        }
        
        .college-text-card {
            padding: 20px 15px;
        }
        
        .college-image {
            height: 200px;
        }
    }
    
    /* Hover Effects */
    .facility-card:hover, .program-card:hover, .why-item:hover {
        transform: translateY(-3px);
        transition: transform 0.3s ease;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }
    
    /* Fallback if image doesn't load */
    .college-hero {
        background-color: #1e293b;
    }
  </style>
</head>
<body>

  <!-- Hero Section -->
  <section class="college-hero">
    <div class="container">
      <h1>Adinoheight College</h1>
      <p>Advancing academic excellence, leadership, and innovation to prepare students for global opportunities and higher education.</p>
    </div>
  </section>

  <!-- Main Content -->
  <section class="college-content-section">
    <div class="container">
      <!-- About College -->
      <div class="college-about">
        <h2 class="section-title">About Our College</h2>
      
        <div class="title-line"></div>
        
        <div class="college-about-grid">
          <div class="college-text-card">
            <p>Adinoheight College is dedicated to nurturing intellectual capacity, creativity, and leadership. Our advanced curriculum integrates sciences, arts, commerce, and entrepreneurship, ensuring that students are ready for higher education and future careers.</p>
            <p>With experienced lecturers, well-equipped laboratories, and digital learning resources, we empower students to achieve excellence both academically and socially.</p>
            <p>College hours run from <strong>8:00am to 3:30pm</strong>, Monday to Friday, with additional career guidance, mentorship sessions, and skill acquisition programs available to all students.</p>
            <p>Our approach combines rigorous academics with character development, preparing graduates who are not only knowledgeable but also ethical leaders in their communities.</p>
          </div>
          <div class="college-image">
            <img src="../img/13.jpeg" alt="College Students in Class">
          </div>
        </div>
      </div>
      
      <!-- Facilities -->
      <div class="facilities-section">
        <h2 class="section-title">Our Facilities</h2>
       
        <div class="title-line"></div>
        
        <div class="facilities-grid">
          <div class="facility-card">
                 <h3>Advanced Laboratories</h3>
           
          </div>
          
          <div class="facility-card">
           
            <h3>Qualified Lecturers</h3>
            <p>Experienced and dedicated lecturers with expertise in their respective fields.</p>
          </div>
          
          <div class="facility-card">
          
            <h3>Digital Learning Center</h3>
            <p>Smart classrooms and e-learning tools to support 21st-century education.</p>
          </div>
          
          <div class="facility-card">
          
            <h3>Career Guidance Center</h3>
            <p>Comprehensive career counseling and university placement assistance.</p>
          </div>
        </div>
      </div>
      
      <!-- Program Highlights -->
      <div class="programs-section">
        <div class="container">
          <h2 class="section-title">Program Highlights</h2>
         
          <div class="title-line"></div>
          
          <div class="programs-grid">
            <div class="program-card">
             
              <h3>Sciences Stream</h3>
              <p>Comprehensive programs in Physics, Chemistry, Biology, and Mathematics with practical laboratory work.</p>
            </div>
            
            <div class="program-card">
             
              <h3>Commerce & Arts</h3>
              <p>Business studies, Economics, Accounting, and Humanities courses for diverse career paths.</p>
            </div>
            
            <div class="program-card">
            
              <h3>Entrepreneurship</h3>
              <p>Skill acquisition programs and business development training for future entrepreneurs.</p>
            </div>
            
            <div class="program-card">
             
              <h3>Global Readiness</h3>
              <p>International curriculum exposure and preparation for global university admissions.</p>
            </div>
          </div>
        </div>
      </div>
      
      <!-- Why Choose Us -->
      <div class="why-choose-section">
        <div class="container">
          <h2 class="section-title">Why Choose Adinoheightschool</h2>
         
          <div class="title-line"></div>
          
          <div class="why-list">
            <div class="why-item">Comprehensive academic and career-focused curriculum</div>
            <div class="why-item">Innovative teaching methods and digital learning integration</div>
            <div class="why-item">Strong moral values and leadership development programs</div>
            <div class="why-item">University partnerships and career mentorship programs</div>
            <div class="why-item">Modern facilities and technology-enhanced learning</div>
            <div class="why-item">Proven track record of university admissions success</div>
          </div>
        </div>
      </div>
      
      <!-- Call to Action -->
      <div class="cta-section">
        <h2>Prepare for University & Beyond</h2>
        <p>Give your child the advantage of a world-class college education that prepares them for leadership and global opportunities.</p>
        <a href="contact.php" class="cta-button">Contact Admissions</a>
      </div>
    </div>
  </section>

<?php include 'include/footer.php'; ?>
</body>
</html>