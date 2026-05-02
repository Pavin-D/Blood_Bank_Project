<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Blood Bridge - Blood Bank Management System</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root {
  --primary: #e53935;
  --primary-dark: #c62828;
  --secondary: #1a237e;
  --light: #f5f5f5;
  --dark: #212121;
  --success: #43a047;
  --warning: #ff9800;
}

* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
}

body {
  font-family: 'Poppins', sans-serif;
  line-height: 1.6;
  color: var(--dark);
  overflow-x: hidden;
}

/* Navbar */
.navbar {
  background: rgba(255, 255, 255, 0.95) !important;
  backdrop-filter: blur(10px);
  box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1);
  padding: 15px 0;
  transition: all 0.3s ease;
}

.navbar-brand {
  font-weight: 700;
  font-size: 1.8rem;
  color: var(--primary) !important;
  display: flex;
  align-items: center;
}

.navbar-brand i {
  margin-right: 10px;
  font-size: 1.5rem;
}

.navbar-nav .nav-link {
  font-weight: 500;
  margin: 0 8px;
  color: var(--dark) !important;
  position: relative;
  transition: all 0.3s ease;
}

.navbar-nav .nav-link:hover {
  color: var(--primary) !important;
}

.navbar-nav .nav-link::after {
  content: '';
  position: absolute;
  width: 0;
  height: 2px;
  bottom: 0;
  left: 0;
  background-color: var(--primary);
  transition: width 0.3s ease;
}

.navbar-nav .nav-link:hover::after {
  width: 100%;
}

.navbar-toggler {
  border: none;
  padding: 4px 8px;
}

.navbar-toggler:focus {
  box-shadow: none;
}

.navbar-toggler-icon {
  background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='rgba%28229, 57, 53, 1%29' stroke-linecap='round' stroke-miterlimit='10' stroke-width='2' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
}

/* Hero Section */
.hero {
  background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
  color: white;
  padding: 120px 0 100px;
  position: relative;
  overflow: hidden;
}

.hero::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%23ffffff" fill-opacity="0.1" d="M0,96L48,112C96,128,192,160,288,186.7C384,213,480,235,576,213.3C672,192,768,128,864,128C960,128,1056,192,1152,192C1248,192,1344,128,1392,96L1440,64L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>');
  background-size: cover;
  background-position: center bottom;
}

.hero-content {
  position: relative;
  z-index: 1;
  text-align: center;
  max-width: 800px;
  margin: 0 auto;
}

.hero h1 {
  font-size: 3.5rem;
  font-weight: 700;
  margin-bottom: 20px;
  text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
}

.hero p {
  font-size: 1.2rem;
  margin-bottom: 30px;
  opacity: 0.9;
}

.btn-hero {
  background: white;
  color: var(--primary);
  font-weight: 600;
  padding: 12px 35px;
  border-radius: 50px;
  font-size: 1.1rem;
  box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
  transition: all 0.3s ease;
  border: none;
}

.btn-hero:hover {
  transform: translateY(-3px);
  box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
  background: var(--light);
}

/* Features Section */
.features {
  padding: 100px 0;
  background-color: var(--light);
}

.section-title {
  text-align: center;
  margin-bottom: 60px;
}

.section-title h2 {
  font-size: 2.5rem;
  font-weight: 700;
  color: var(--dark);
  position: relative;
  display: inline-block;
  margin-bottom: 15px;
}

.section-title h2::after {
  content: '';
  position: absolute;
  width: 70px;
  height: 4px;
  background: var(--primary);
  bottom: -10px;
  left: 50%;
  transform: translateX(-50%);
  border-radius: 2px;
}

.section-title p {
  color: #666;
  max-width: 600px;
  margin: 0 auto;
}

.card-custom {
  border: none;
  border-radius: 15px;
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
  transition: all 0.4s ease;
  overflow: hidden;
  height: 100%;
  background: white;
  position: relative;
  z-index: 1;
}

.card-custom::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 0;
  background: linear-gradient(to bottom, var(--primary), var(--primary-dark));
  transition: height 0.4s ease;
  z-index: -1;
}

.card-custom:hover::before {
  height: 100%;
}

.card-custom:hover {
  transform: translateY(-10px);
  box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
}

.card-custom:hover .card-icon,
.card-custom:hover h5,
.card-custom:hover p {
  color: white;
}

.card-icon {
  font-size: 3.5rem;
  color: var(--primary);
  margin-bottom: 20px;
  transition: all 0.4s ease;
}

.card-custom h5 {
  font-weight: 600;
  margin-bottom: 15px;
  transition: all 0.4s ease;
}

.card-custom p {
  color: #666;
  transition: all 0.4s ease;
}

/* Stats Section */
.stats {
  padding: 80px 0;
  background: linear-gradient(135deg, var(--secondary) 0%, #283593 100%);
  color: white;
}

.stat-item {
  text-align: center;
  padding: 20px;
}

.stat-number {
  font-size: 3rem;
  font-weight: 700;
  margin-bottom: 10px;
  display: block;
}

.stat-label {
  font-size: 1.1rem;
  opacity: 0.9;
}

/* CTA Section */
.cta {
  padding: 100px 0;
  background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)), url('https://images.unsplash.com/photo-1579154204601-01588f351e67?ixlib=rb-4.0.3&auto=format&fit=crop&w=1950&q=80');
  background-size: cover;
  background-position: center;
  background-attachment: fixed;
  color: white;
  text-align: center;
}

.cta h2 {
  font-size: 2.5rem;
  font-weight: 700;
  margin-bottom: 20px;
}

.cta p {
  font-size: 1.2rem;
  margin-bottom: 30px;
  max-width: 700px;
  margin-left: auto;
  margin-right: auto;
}

.btn-cta {
  background: var(--primary);
  color: white;
  font-weight: 600;
  padding: 12px 35px;
  border-radius: 50px;
  font-size: 1.1rem;
  box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
  transition: all 0.3s ease;
  border: none;
}

.btn-cta:hover {
  background: var(--primary-dark);
  transform: translateY(-3px);
  box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
  color: white;
}

/* Footer */
.footer {
  background: var(--dark);
  color: white;
  padding: 70px 0 20px;
}

.footer h5 {
  font-weight: 600;
  margin-bottom: 20px;
  position: relative;
  padding-bottom: 10px;
}

.footer h5::after {
  content: '';
  position: absolute;
  width: 40px;
  height: 3px;
  background: var(--primary);
  bottom: 0;
  left: 0;
}

.footer-links {
  list-style: none;
  padding: 0;
}

.footer-links li {
  margin-bottom: 10px;
}

.footer-links a {
  color: #bbb;
  text-decoration: none;
  transition: all 0.3s ease;
}

.footer-links a:hover {
  color: white;
  padding-left: 5px;
}

.social-icons {
  display: flex;
  margin-top: 20px;
}

.social-icons a {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 40px;
  height: 40px;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.1);
  color: white;
  margin-right: 10px;
  transition: all 0.3s ease;
}

.social-icons a:hover {
  background: var(--primary);
  transform: translateY(-3px);
}

.footer-bottom {
  border-top: 1px solid rgba(255, 255, 255, 0.1);
  padding-top: 20px;
  margin-top: 40px;
  text-align: center;
  color: #bbb;
  font-size: 0.9rem;
}

/* Animations */
@keyframes fadeInUp {
  from {
    opacity: 0;
    transform: translateY(30px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.fade-in-up {
  animation: fadeInUp 0.8s ease forwards;
}

/* Responsive */
@media (max-width: 992px) {
  .hero h1 {
    font-size: 2.8rem;
  }
  
  .navbar-nav {
    text-align: center;
    padding-top: 15px;
  }
  
  .navbar-nav .nav-link {
    margin: 5px 0;
  }
}

@media (max-width: 768px) {
  .hero {
    padding: 100px 0 80px;
  }
  
  .hero h1 {
    font-size: 2.2rem;
  }
  
  .section-title h2 {
    font-size: 2rem;
  }
  
  .features, .stats, .cta {
    padding: 60px 0;
  }
}

@media (max-width: 576px) {
  .hero h1 {
    font-size: 1.8rem;
  }
  
  .hero p {
    font-size: 1rem;
  }
  
  .btn-hero, .btn-cta {
    padding: 10px 25px;
    font-size: 1rem;
  }
  
  .stat-number {
    font-size: 2.5rem;
  }
}
</style>
</head>
<body>

<!-- Navigation -->
<nav class="navbar navbar-expand-lg navbar-light sticky-top">
  <div class="container">
    <a class="navbar-brand" href="#">
      <i class="fas fa-tint"></i> Blood Bridge
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><a class="nav-link" href="donor_register.php">Donor Register</a></li>
        <li class="nav-item"><a class="nav-link" href="donor_login.php">Donor Login</a></li>
        <li class="nav-item"><a class="nav-link" href="hospital_register.php">Hospital Register</a></li>
        <li class="nav-item"><a class="nav-link" href="hospital_login.php">Hospital Login</a></li>
        <li class="nav-item"><a class="nav-link" href="admin_login.php">Admin</a></li>
      </ul>
    </div>
  </div>
</nav>

<!-- Hero Section -->
<section class="hero">
  <div class="container">
    <div class="hero-content fade-in-up">
      <h1>Donate Blood, Save Lives</h1>
      <p>Join our community of donors and hospitals to make a difference. Every donation can save up to three lives.</p>
      <p ><i>"You Don't need to be a Doctor to Save a Life"</i></p>
      <a href="donor_register.php" class="btn btn-hero">Become a Donor</a>
    </div>
  </div>
</section>

<!-- Features Section -->
<section class="features">
  <div class="container">
    <div class="section-title">
      <h2>Our Features</h2>
      <p>Discover how our platform connects donors, hospitals, and patients efficiently</p>
    </div>
    <div class="row g-4">
      <div class="col-md-4">
        <div class="card card-custom p-4 text-center">
          <i class="fas fa-tint card-icon"></i>
          <h5>Find Donors</h5>
          <p>Search for blood donors based on blood group and location with our advanced filtering system.</p>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card card-custom p-4 text-center">
          <i class="fas fa-hospital card-icon"></i>
          <h5>Hospital Requests</h5>
          <p>Hospitals can post blood requirements and track requests in real-time with our management system.</p>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card card-custom p-4 text-center">
          <i class="fas fa-chart-line card-icon"></i>
          <h5>Real-time Dashboard</h5>
          <p>Track donors, blood units, and requests with comprehensive analytics and reporting tools.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Stats Section -->
<section class="stats">
  <div class="container">
    <div class="row text-center">
      <div class="col-md-3 col-6">
        <div class="stat-item">
          <span class="stat-number" data-count="12500">0</span>
          <span class="stat-label">Registered Donors</span>
        </div>
      </div>
      <div class="col-md-3 col-6">
        <div class="stat-item">
          <span class="stat-number" data-count="350">0</span>
          <span class="stat-label">Partner Hospitals</span>
        </div>
      </div>
      <div class="col-md-3 col-6">
        <div class="stat-item">
          <span class="stat-number" data-count="24500">0</span>
          <span class="stat-label">Lives Saved</span>
        </div>
      </div>
      <div class="col-md-3 col-6">
        <div class="stat-item">
          <span class="stat-number" data-count="42">0</span>
          <span class="stat-label">Cities Covered</span>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- CTA Section -->
<section class="cta">
  <div class="container">
    <h2>Ready to Make a Difference?</h2>
    <p>Join thousands of donors and hospitals working together to ensure no patient goes without blood when they need it most.</p>
    <a href="donor_register.php" class="btn btn-cta">Join Now</a>
  </div>
</section>

<!-- Footer -->
<footer class="footer">
  <div class="container">
    <div class="row">
      <div class="col-lg-4 col-md-6 mb-4 mb-md-0">
        <h5><i class="fas fa-tint me-2"></i> LifeStream</h5>
        <p>Connecting donors with those in need through technology. Our mission is to make blood donation accessible and efficient.</p>
        <div class="social-icons">
          
          <a href="https://www.linkedin.com/in/rakhul-j-m18807" target="blank"><i class="fab fa-linkedin-in"></i></a>
          <a href="https://www.linkedin.com/in/pavin-d" target="blank"><i class="fab fa-linkedin-in"></i></a>
          <a href="https://www.linkedin.com/in/mohamed-shariq-85a4611b2" target="blank"><i class="fab fa-linkedin-in"></i></a>
        </div>
      </div>
      <div class="col-lg-2 col-md-6 mb-4 mb-md-0">
        <h5>Quick Links</h5>
        <ul class="footer-links">
          <li><a href="donor_register.php">Donor Register</a></li>
          <li><a href="donor_login.php">Donor Login</a></li>
          <li><a href="hospital_register.php">Hospital Register</a></li>
          <li><a href="hospital_login.php">Hospital Login</a></li>
        </ul>
      </div>
      <div class="col-lg-3 col-md-6 mb-4 mb-md-0">
        <h5>Resources</h5>
        <ul class="footer-links">
          <li><a href="#">Eligibility Criteria</a></li>
          <li><a href="#">Donation Process</a></li>
          <li><a href="#">Blood Types</a></li>
          <li><a href="#">FAQ</a></li>
        </ul>
      </div>
      <div class="col-lg-3 col-md-6">
        <h5>Contact Us</h5>
        <ul class="footer-links">
          <li><i class="fas fa-map-marker-alt me-2"></i> KEC</li>
          <li><i class="fas fa-phone me-2"></i> +1 234 567 8900</li>
          <li><i class="fas fa-envelope me-2"></i> info@bloodbridge.com</li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <p>&copy; 2025 LifeStream Blood Bank. All rights reserved.</p>
    </div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Counter animation for stats
document.addEventListener('DOMContentLoaded', function() {
  const counters = document.querySelectorAll('.stat-number');
  const speed = 200;
  
  counters.forEach(counter => {
    const updateCount = () => {
      const target = +counter.getAttribute('data-count');
      const count = +counter.innerText;
      
      const inc = target / speed;
      
      if (count < target) {
        counter.innerText = Math.ceil(count + inc);
        setTimeout(updateCount, 1);
      } else {
        counter.innerText = target;
      }
    };
    
    // Start counter when element is in viewport
    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          updateCount();
          observer.unobserve(entry.target);
        }
      });
    });
    
    observer.observe(counter);
  });
  
  // Navbar background on scroll
  window.addEventListener('scroll', function() {
    if (window.scrollY > 50) {
      document.querySelector('.navbar').style.background = 'rgba(255, 255, 255, 0.98)';
    } else {
      document.querySelector('.navbar').style.background = 'rgba(255, 255, 255, 0.95)';
    }
  });
});
</script>


<script>
  window.embeddedChatbotConfig = {
    chatbotId: "6q1GKQRNW6o9qz55St4PV", // New Chatbase Agent ID
    domain: "www.chatbase.co"
  };
  function openChatbase() {
    const iframe = document.querySelector("iframe[title='chatbot']");
    if (iframe) {
      iframe.contentWindow.postMessage({ action: "open" }, "*");
    }
  }
</script>
<script src="https://www.chatbase.co/embed.min.js" 
        chatbotId="6q1GKQRNW6o9qz55St4PV" 
        domain="www.chatbase.co" 
        defer>
</script>
</body>
</html>