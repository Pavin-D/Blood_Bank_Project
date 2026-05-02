<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['admin_id'])) {
	header('Location: admin_login.php');
	exit;
}

$total_donors = (int)($conn->query('SELECT COUNT(*) AS c FROM donors')->fetch_assoc()['c'] ?? 0);
$total_hospitals = (int)($conn->query('SELECT COUNT(*) AS c FROM hospitals')->fetch_assoc()['c'] ?? 0);
$total_requests = (int)($conn->query('SELECT COUNT(*) AS c FROM requests')->fetch_assoc()['c'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>LifeStream - Admin Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root {
  --primary: #dc2626;
  --primary-dark: #b91c1c;
  --primary-light: #fef2f2;
  --secondary: #2563eb;
  --success: #16a34a;
  --success-light: #f0fdf4;
  --warning: #d97706;
  --warning-light: #fffbeb;
  --info: #0891b2;
  --info-light: #ecfeff;
  --dark: #1f2937;
  --dark-light: #374151;
  --light: #f8fafc;
  --gray: #6b7280;
  --border: #e5e7eb;
  --shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
  --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
  --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
  --radius: 12px;
  --radius-lg: 16px;
  --transition: all 0.2s ease-in-out;
}

* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
}

body {
  font-family: 'Inter', sans-serif;
  background: linear-gradient(135deg, #fef2f2 0%, #f8fafc 100%);
  color: var(--dark);
  min-height: 100vh;
  line-height: 1.6;
}

/* Navbar */
.navbar {
  background: rgba(255, 255, 255, 0.95);
  backdrop-filter: blur(10px);
  border-bottom: 1px solid var(--border);
  box-shadow: var(--shadow);
  padding: 1rem 0;
}

.navbar-brand {
  font-weight: 700;
  font-size: 1.5rem;
  display: flex;
  align-items: center;
  color: var(--primary) !important;
}

.navbar-brand i {
  margin-right: 10px;
  font-size: 1.3rem;
}

.navbar-nav .nav-link {
  font-weight: 500;
  margin: 0 2px;
  transition: var(--transition);
  border-radius: 8px;
  padding: 8px 16px;
  color: var(--dark-light) !important;
  display: flex;
  align-items: center;
}

.navbar-nav .nav-link:hover {
  background: var(--primary-light);
  color: var(--primary) !important;
}

.navbar-nav .nav-link.active {
  background: var(--primary);
  color: white !important;
}

.user-info {
  display: flex;
  align-items: center;
  background: var(--light);
  border-radius: 8px;
  padding: 8px 16px;
  font-weight: 500;
  color: var(--dark);
  border: 1px solid var(--border);
}

.user-info i {
  margin-right: 8px;
  color: var(--primary);
}

/* Dashboard */
.dashboard {
  padding: 2rem 0;
  min-height: calc(100vh - 120px);
}

.dashboard-header {
  margin-bottom: 2rem;
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 1rem;
}

.dashboard-header h1 {
  font-weight: 700;
  color: var(--dark);
  margin-bottom: 0.5rem;
  font-size: 2.25rem;
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
}

.dashboard-header p {
  color: var(--gray);
  font-size: 1.125rem;
  margin-bottom: 0;
  font-weight: 400;
}

/* Stats Grid */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
  gap: 1.5rem;
  margin-bottom: 2rem;
}

.stat-card {
  background: white;
  border-radius: var(--radius-lg);
  padding: 2rem;
  box-shadow: var(--shadow);
  border: 1px solid var(--border);
  transition: var(--transition);
  position: relative;
  overflow: hidden;
}

.stat-card::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 4px;
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
}

.stat-card:nth-child(2)::before {
  background: linear-gradient(135deg, var(--info), #0e7490);
}

.stat-card:nth-child(3)::before {
  background: linear-gradient(135deg, var(--success), #15803d);
}

.stat-card:hover {
  transform: translateY(-4px);
  box-shadow: var(--shadow-xl);
}

.stat-card-content {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.stat-info h3 {
  font-size: 0.9rem;
  font-weight: 600;
  color: var(--gray);
  margin-bottom: 0.5rem;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.stat-number {
  font-size: 2.5rem;
  font-weight: 700;
  color: var(--dark);
  line-height: 1;
  margin-bottom: 0.25rem;
}

.stat-trend {
  font-size: 0.8rem;
  font-weight: 600;
  display: flex;
  align-items: center;
  gap: 4px;
}

.trend-up { color: var(--success); }
.trend-down { color: var(--primary); }

.stat-icon {
  width: 80px;
  height: 80px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 2rem;
  color: white;
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
}

.stat-card:nth-child(2) .stat-icon {
  background: linear-gradient(135deg, var(--info), #0e7490);
}

.stat-card:nth-child(3) .stat-icon {
  background: linear-gradient(135deg, var(--success), #15803d);
}

/* Quick Actions */
.quick-actions {
  margin-bottom: 2rem;
}

.section-title {
  font-weight: 600;
  color: var(--dark);
  margin-bottom: 1.5rem;
  padding-bottom: 1rem;
  border-bottom: 2px solid var(--border);
  display: flex;
  align-items: center;
  font-size: 1.25rem;
}

.section-title i {
  margin-right: 12px;
  color: var(--primary);
  background: var(--primary-light);
  padding: 8px;
  border-radius: 8px;
}

.actions-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1.5rem;
}

.action-card {
  background: white;
  border-radius: var(--radius-lg);
  padding: 2rem 1.5rem;
  text-align: center;
  box-shadow: var(--shadow);
  border: 1px solid var(--border);
  transition: var(--transition);
  cursor: pointer;
  position: relative;
  overflow: hidden;
}

.action-card::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 4px;
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
}

.action-card:nth-child(2)::before {
  background: linear-gradient(135deg, var(--info), #0e7490);
}

.action-card:nth-child(3)::before {
  background: linear-gradient(135deg, var(--success), #15803d);
}

.action-card:nth-child(4)::before {
  background: linear-gradient(135deg, var(--warning), #b45309);
}

.action-card:hover {
  transform: translateY(-4px);
  box-shadow: var(--shadow-xl);
}

.action-icon {
  width: 70px;
  height: 70px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 1rem;
  font-size: 1.8rem;
  color: white;
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
}

.action-card:nth-child(2) .action-icon {
  background: linear-gradient(135deg, var(--info), #0e7490);
}

.action-card:nth-child(3) .action-icon {
  background: linear-gradient(135deg, var(--success), #15803d);
}

.action-card:nth-child(4) .action-icon {
  background: linear-gradient(135deg, var(--warning), #b45309);
}

.action-card h4 {
  font-size: 1.1rem;
  font-weight: 600;
  margin-bottom: 0.5rem;
  color: var(--dark);
}

.action-card p {
  font-size: 0.9rem;
  color: var(--gray);
  margin-bottom: 0;
}

/* Content Grid */
.content-grid {
  display: grid;
  grid-template-columns: 2fr 1fr;
  gap: 2rem;
  margin-bottom: 2rem;
}

@media (max-width: 992px) {
  .content-grid {
    grid-template-columns: 1fr;
  }
}

/* Recent Activity */
.recent-activity {
  background: white;
  border-radius: var(--radius-lg);
  padding: 2rem;
  box-shadow: var(--shadow);
  border: 1px solid var(--border);
  transition: var(--transition);
}

.recent-activity:hover {
  box-shadow: var(--shadow-lg);
}

.activity-list {
  list-style: none;
  padding: 0;
  margin: 0;
}

.activity-item {
  display: flex;
  align-items: center;
  padding: 1.25rem 0;
  border-bottom: 1px solid var(--border);
  transition: var(--transition);
}

.activity-item:hover {
  background: var(--primary-light);
  margin: 0 -1rem;
  padding: 1.25rem 1rem;
  border-radius: var(--radius);
}

.activity-item:last-child {
  border-bottom: none;
}

.activity-icon {
  width: 48px;
  height: 48px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-right: 1rem;
  font-size: 1.1rem;
  color: white;
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
}

.activity-item:nth-child(2) .activity-icon {
  background: linear-gradient(135deg, var(--success), #15803d);
}

.activity-item:nth-child(3) .activity-icon {
  background: linear-gradient(135deg, var(--info), #0e7490);
}

.activity-item:nth-child(4) .activity-icon {
  background: linear-gradient(135deg, var(--warning), #b45309);
}

.activity-info {
  flex: 1;
}

.activity-info h5 {
  font-size: 1rem;
  font-weight: 600;
  margin-bottom: 0.25rem;
  color: var(--dark);
}

.activity-info p {
  font-size: 0.9rem;
  color: var(--gray);
  margin-bottom: 0;
}

.activity-time {
  font-size: 0.8rem;
  color: var(--gray);
  font-weight: 500;
}

/* Blood Inventory */
.blood-inventory {
  background: white;
  border-radius: var(--radius-lg);
  padding: 2rem;
  box-shadow: var(--shadow);
  border: 1px solid var(--border);
  transition: var(--transition);
}

.blood-inventory:hover {
  box-shadow: var(--shadow-lg);
}

.blood-types {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 1rem;
}

.blood-type {
  text-align: center;
  padding: 1.5rem 1rem;
  border-radius: var(--radius);
  background: var(--light);
  transition: var(--transition);
  border: 1px solid var(--border);
  position: relative;
  overflow: hidden;
}

.blood-type::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 3px;
}

.blood-type.positive::before {
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
}

.blood-type.negative::before {
  background: linear-gradient(135deg, var(--info), #0e7490);
}

.blood-type:hover {
  transform: translateY(-2px);
  box-shadow: var(--shadow);
}

.blood-group {
  font-size: 1.25rem;
  font-weight: 700;
  margin-bottom: 0.5rem;
  color: var(--dark);
}

.blood-count {
  font-size: 1.75rem;
  font-weight: 700;
  color: var(--primary);
  margin-bottom: 0.25rem;
}

.blood-type.negative .blood-count {
  color: var(--info);
}

.blood-label {
  font-size: 0.8rem;
  color: var(--gray);
  text-transform: uppercase;
  letter-spacing: 0.5px;
  font-weight: 600;
}

/* Footer */
.footer {
  text-align: center;
  padding: 1.5rem 0;
  color: var(--gray);
  font-size: 0.9rem;
  border-top: 1px solid var(--border);
  margin-top: 3rem;
  background: white;
  border-radius: var(--radius);
}

/* Responsive */
@media (max-width: 768px) {
  .stats-grid {
    grid-template-columns: 1fr;
  }
  
  .actions-grid {
    grid-template-columns: repeat(2, 1fr);
  }
  
  .blood-types {
    grid-template-columns: repeat(4, 1fr);
  }
  
  .dashboard-header h1 {
    font-size: 1.875rem;
  }
}

@media (max-width: 576px) {
  .actions-grid {
    grid-template-columns: 1fr;
  }
  
  .blood-types {
    grid-template-columns: repeat(2, 1fr);
  }
  
  .navbar-brand span {
    display: none;
  }
}

/* Animation */
@keyframes fadeIn {
  from { opacity: 0; transform: translateY(20px); }
  to { opacity: 1; transform: translateY(0); }
}

.fade-in {
  animation: fadeIn 0.6s ease-out;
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
}

@keyframes spin {
  to { transform: rotate(360deg); }
}
</style>
</head>
<body>
<!-- Navigation -->
<nav class="navbar navbar-expand-lg navbar-light sticky-top">
  <div class="container">
    <a class="navbar-brand" href="#">
      <i class="fas fa-heart-pulse"></i>
      <span>LifeStream Admin</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item">
          <a class="nav-link active" href="#">
            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="admin_donors.php">
            <i class="fas fa-users me-2"></i>Donors
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="admin_hospitals.php">
            <i class="fas fa-hospital me-2"></i>Hospitals
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="admin_requests.php">
            <i class="fas fa-hand-holding-heart me-2"></i>Requests
          </a>
        </li>
        <li class="nav-item">
          <div class="user-info">
            <i class="fas fa-user-shield"></i>
            <span>Hello, Admin</span>
          </div>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="logout.php">
            <i class="fas fa-sign-out-alt me-2"></i>Logout
          </a>
        </li>
      </ul>
    </div>
  </div>
</nav>

<!-- Dashboard Content -->
<div class="dashboard">
  <div class="container">
    <!-- Dashboard Header -->
    <div class="dashboard-header">
      <div>
        <h1>Admin Dashboard</h1>
        <p>Welcome back! Here's an overview of your blood bank management system.</p>
      </div>
    </div>

    <!-- Stats Cards -->
    <div class="stats-grid">
      <div class="stat-card fade-in">
        <div class="stat-card-content">
          <div class="stat-info">
            <h3>Total Donors</h3>
            <div class="stat-number"><?php echo $total_donors; ?></div>
            <div class="stat-trend trend-up">
              <i class="fas fa-arrow-up"></i>
              <span>12% increase</span>
            </div>
          </div>
          <div class="stat-icon">
            <i class="fas fa-users"></i>
          </div>
        </div>
      </div>
      
      <div class="stat-card fade-in" style="animation-delay: 0.1s;">
        <div class="stat-card-content">
          <div class="stat-info">
            <h3>Total Hospitals</h3>
            <div class="stat-number"><?php echo $total_hospitals; ?></div>
            <div class="stat-trend trend-up">
              <i class="fas fa-arrow-up"></i>
              <span>5% increase</span>
            </div>
          </div>
          <div class="stat-icon">
            <i class="fas fa-hospital"></i>
          </div>
        </div>
      </div>
      
      <div class="stat-card fade-in" style="animation-delay: 0.2s;">
        <div class="stat-card-content">
          <div class="stat-info">
            <h3>Total Requests</h3>
            <div class="stat-number"><?php echo $total_requests; ?></div>
            <div class="stat-trend trend-up">
              <i class="fas fa-arrow-up"></i>
              <span>8% increase</span>
            </div>
          </div>
          <div class="stat-icon">
            <i class="fas fa-hand-holding-heart"></i>
          </div>
        </div>
      </div>
    </div>

    <!-- Quick Actions -->
    <div class="quick-actions">
      <h3 class="section-title">
        <i class="fas fa-bolt"></i>Quick Actions
      </h3>
      <div class="actions-grid">
        <div class="action-card fade-in">
          <div class="action-icon">
            <i class="fas fa-user-plus"></i>
          </div>
          <h4>Add Donor</h4>
          <p>Register new blood donor</p>
        </div>
        
        <div class="action-card fade-in" style="animation-delay: 0.1s;">
          <div class="action-icon">
            <i class="fas fa-hospital-user"></i>
          </div>
          <h4>Manage Hospitals</h4>
          <p>View and edit hospitals</p>
        </div>
        
        <div class="action-card fade-in" style="animation-delay: 0.2s;">
          <div class="action-icon">
            <i class="fas fa-file-medical"></i>
          </div>
          <h4>Process Requests</h4>
          <p>Handle blood requests</p>
        </div>
        
        <div class="action-card fade-in" style="animation-delay: 0.3s;">
          <div class="action-icon">
            <i class="fas fa-chart-bar"></i>
          </div>
          <h4>View Reports</h4>
          <p>Generate analytics</p>
        </div>
      </div>
    </div>

    <!-- Content Grid -->
    <div class="content-grid">
      <!-- Recent Activity -->
      <div class="recent-activity fade-in">
        <h3 class="section-title">
          <i class="fas fa-history"></i>Recent Activity
        </h3>
        <ul class="activity-list">
          <li class="activity-item">
            <div class="activity-icon">
              <i class="fas fa-user-plus"></i>
            </div>
            <div class="activity-info">
              <h5>New Donor Registered</h5>
              <p>John Doe signed up as a blood donor</p>
            </div>
            <div class="activity-time">10 min ago</div>
          </li>
          <li class="activity-item">
            <div class="activity-icon">
              <i class="fas fa-hand-holding-heart"></i>
            </div>
            <div class="activity-info">
              <h5>Blood Request Submitted</h5>
              <p>City Hospital requested 3 units of O+ blood</p>
            </div>
            <div class="activity-time">1 hour ago</div>
          </li>
          <li class="activity-item">
            <div class="activity-icon">
              <i class="fas fa-check-circle"></i>
            </div>
            <div class="activity-info">
              <h5>Request Fulfilled</h5>
              <p>Blood request from General Hospital completed</p>
            </div>
            <div class="activity-time">3 hours ago</div>
          </li>
          <li class="activity-item">
            <div class="activity-icon">
              <i class="fas fa-hospital"></i>
            </div>
            <div class="activity-info">
              <h5>New Hospital Joined</h5>
              <p>Medicare Center registered with the system</p>
            </div>
            <div class="activity-time">5 hours ago</div>
          </li>
        </ul>
      </div>
      
      <!-- Blood Inventory -->
      <div class="blood-inventory fade-in" style="animation-delay: 0.2s;">
        <h3 class="section-title">
          <i class="fas fa-tint"></i>Blood Inventory
        </h3>
        <div class="blood-types">
          <div class="blood-type positive">
            <div class="blood-group">A+</div>
            <div class="blood-count">42</div>
            <div class="blood-label">Units</div>
          </div>
          <div class="blood-type positive">
            <div class="blood-group">B+</div>
            <div class="blood-count">38</div>
            <div class="blood-label">Units</div>
          </div>
          <div class="blood-type positive">
            <div class="blood-group">O+</div>
            <div class="blood-count">56</div>
            <div class="blood-label">Units</div>
          </div>
          <div class="blood-type positive">
            <div class="blood-group">AB+</div>
            <div class="blood-count">15</div>
            <div class="blood-label">Units</div>
          </div>
          <div class="blood-type negative">
            <div class="blood-group">A-</div>
            <div class="blood-count">12</div>
            <div class="blood-label">Units</div>
          </div>
          <div class="blood-type negative">
            <div class="blood-group">B-</div>
            <div class="blood-count">8</div>
            <div class="blood-label">Units</div>
          </div>
          <div class="blood-type negative">
            <div class="blood-group">O-</div>
            <div class="blood-count">22</div>
            <div class="blood-label">Units</div>
          </div>
          <div class="blood-type negative">
            <div class="blood-group">AB-</div>
            <div class="blood-count">5</div>
            <div class="blood-label">Units</div>
          </div>
        </div>
      </div>
    </div>

    <!-- Footer -->
    <div class="footer">
      <p>&copy; 2023 LifeStream Blood Bank Management System. All rights reserved.</p>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Add interactive animations
document.addEventListener('DOMContentLoaded', function() {
  // Animate stats counter
  const statNumbers = document.querySelectorAll('.stat-number');
  statNumbers.forEach(stat => {
    const target = parseInt(stat.textContent);
    let current = 0;
    const increment = target / 50;
    const timer = setInterval(() => {
      current += increment;
      if (current >= target) {
        current = target;
        clearInterval(timer);
      }
      stat.textContent = Math.floor(current);
    }, 30);
  });

  // Add click functionality to action cards
  const actionCards = document.querySelectorAll('.action-card');
  
  actionCards[0].addEventListener('click', function() {
    window.location.href = 'admin_donors.php';
  });
  
  actionCards[1].addEventListener('click', function() {
    window.location.href = 'admin_hospitals.php';
  });
  
  actionCards[2].addEventListener('click', function() {
    window.location.href = 'admin_requests.php';
  });
  
  actionCards[3].addEventListener('click', function() {
    window.location.href = 'view_reports.php';
  });

  // Add hover effects to all interactive elements
  const interactiveElements = document.querySelectorAll('.stat-card, .action-card, .activity-item, .blood-type');
  interactiveElements.forEach(element => {
    element.addEventListener('mouseenter', function() {
      this.style.transform = this.style.transform.replace('translateY(0)', 'translateY(-4px)');
    });
    
    element.addEventListener('mouseleave', function() {
      this.style.transform = this.style.transform.replace('translateY(-4px)', 'translateY(0)');
    });
  });

  // Add loading animation to action cards on click
  actionCards.forEach(card => {
    card.addEventListener('click', function() {
      const originalHTML = this.innerHTML;
      this.innerHTML = '<div class="loading"></div>';
      
      setTimeout(() => {
        this.innerHTML = originalHTML;
      }, 2000);
    });
  });

  // Add subtle animations to elements on load
  const animatedElements = document.querySelectorAll('.fade-in');
  animatedElements.forEach((element, index) => {
    element.style.opacity = '0';
    element.style.transform = 'translateY(20px)';
    
    setTimeout(() => {
      element.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
      element.style.opacity = '1';
      element.style.transform = 'translateY(0)';
    }, index * 100);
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