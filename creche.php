<?php 
include 'include/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>School Crèche - Adinoheight School</title>
  <style>
    /* Hero Section */
    .creche-hero {
        background: linear-gradient(rgba(37, 99, 235, 0.8), rgba(30, 64, 175, 0.9)), 
                    url('../img/12s.jpeg') center/cover no-repeat;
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
    
    .creche-hero h1 {
        font-size: 2rem;
        font-weight: 700;
        margin-bottom: 1rem;
        line-height: 1.2;
    }
    
    .creche-hero p {
        font-size: 1rem;
        opacity: 0.95;
        line-height: 1.5;
        max-width: 700px;
        margin: 0 auto;
    }
    
    /* Main Content */
    .creche-content-section {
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
    
    /* About Creche */
    .creche-about {
        margin-bottom: 60px;
    }
    
    .creche-about-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 40px;
        max-width: 1000px;
        margin: 0 auto;
    }
    
    @media (min-width: 768px) {
        .creche-about-grid {
            grid-template-columns: 1fr 1fr;
        }
    }
    
    .creche-text-card {
        padding: 30px;
        background: #f8fafc;
        border-radius: 10px;
        border-left: 5px solid #2563eb;
    }
    
    .creche-text-card p {
        color: #475569;
        line-height: 1.7;
        margin-bottom: 20px;
        font-size: 1.1rem;
    }
    
    .creche-image {
        border-radius: 10px;
        overflow: hidden;
        box-shadow: 0 4px 20px rgba(0,0,0,0.1);
    }
    
    .creche-image img {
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
    
    .cta-button-1 {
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
    
    .cta-button-1:hover {
        background: #f8fafc;
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(0,0,0,0.15);
    }
    
    /* Mobile Styles */
    @media (max-width: 768px) {
        .creche-hero {
            padding: 60px 0 40px;
            min-height: 40vh;
        }
        
        .creche-hero h1 {
            font-size: 1.5rem;
        }
        
        .creche-hero p {
            font-size: 1rem;
        }
        
        .section-title {
            font-size: 1.5rem;
        }
        
        .creche-content-section {
            padding: 40px 0;
        }
        
        .creche-text-card, .facility-card, .why-item {
            padding: 20px;
        }
        
        .facilities-grid, .why-list {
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
        .creche-hero h1 {
            font-size: 1.5rem;
        }
        
        .creche-hero p {
            font-size: 1rem;
        }
        
        .section-title {
            font-size: 1.5rem;
        }
        
        .creche-about-grid {
            gap: 20px;
        }
        
        .creche-text-card {
            padding: 20px 15px;
        }
    }
    
    /* Hover Effects */
    .facility-card:hover, .why-item:hover {
        transform: translateY(-3px);
        transition: transform 0.3s ease;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }
    
    /* Fallback if image doesn't load */
    .creche-hero {
        background-color: #2563eb;
    }
  </style>
</head>
<body>

  <!-- Hero Section -->
  <section class="creche-hero">
    <div class="container">
      <h1>School Crèche</h1>
      <p>At Adinoheightschools, our crèche provides exceptional childcare with endless opportunities for wholesome development.</p>
    </div>
  </section>

  <!-- Main Content -->
  <section class="creche-content-section">
    <div class="container">
      <!-- About Crèche -->
      <div class="creche-about">
        <h2 class="section-title">About the Crèche</h2>
        
        <div class="title-line"></div>
        
        <div class="creche-about-grid">
          <div class="creche-text-card">
            <p>The Adinoheight School Crèche is family-owned and managed, offering a homely, attractive and safe environment for children. Our highly qualified and dedicated nursery practitioners and nurses ensure consistency in childcare and communication with parents.</p>
            <p>We provide airy, clean, and well-equipped spaces for children to explore freely. Our opening hours are <strong>7:30am to 6pm</strong> (with extended hours available), Monday to Friday, throughout the year.</p>
            <p>Parents are welcome to arrange a visit to learn more about our approach. For enquiries on fees and special requests, please call or email us.</p>
          </div>
          <div class="creche-image">
            <img src="../img/14s.jpeg" alt="Adinoheight School Crèche">
          </div>
        </div>
      </div>
      
      <!-- Facilities -->
      <div class="facilities-section">
        <h2 class="section-title">Our Facilities</h2>
        
        <div class="title-line"></div>
        
        <div class="facilities-grid">
          <div class="facility-card">
            <div class="facility-icon">🛡️</div>
            <h3>Safe & Secure</h3>
            <p>Child-friendly premises with CCTV and secure access control for peace of mind.</p>
          </div>
          
          <div class="facility-card">
          
            <h3>Experienced Staff</h3>
            <p>Dedicated caregivers and teachers trained in childcare and early education.</p>
          </div>
          
          <div class="facility-card">
          
            <h3>Play & Learn</h3>
            <p>Interactive learning with toys, books, and activities that foster creativity.</p>
          </div>
          
          <div class="facility-card">
           
            <h3>Nutritious Meals</h3>
            <p>Balanced diet plans with meals prepared in a hygienic and healthy environment.</p>
          </div>
        </div>
      </div>
      
      <!-- Why Choose Us -->
      <div class="why-choose-section">
        <div class="container">
          <h2 class="section-title">Why Choose Us</h2>
          
          <div class="title-line"></div>
          
          <div class="why-list">
            <div class="why-item">Caring and professional staff</div>
            <div class="why-item">Safe, clean, and stimulating environment</div>
            <div class="why-item">Flexible hours to support working parents</div>
            <div class="why-item">Strong communication with families</div>
          </div>
        </div>
      </div>
      
      <!-- Call to Action -->
      <div class="cta-section">
        <h2>Ready to Visit Us?</h2>
        <p>Book a tour today and experience our nurturing crèche firsthand.</p>
        <a href="contact.php" class="cta-button-1">Contact Us</a>
      </div>
    </div>
  </section>

<?php include 'include/footer.php'; ?>
</body>
</html>