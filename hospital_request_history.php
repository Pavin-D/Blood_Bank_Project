<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['hospital_id'])) {
    header('Location: hospital_login.php');
    exit;
}

$hospital_id = (int)$_SESSION['hospital_id'];
$hospital_name = htmlspecialchars($_SESSION['hospital_name'] ?? 'Hospital');

// Fetch all requests for this hospital with donor information
$reqSql = "SELECT r.id, r.blood_group, r.units, r.status, r.requested_at as created_at,
            CONCAT(d.name) as donor_name, d.phone as donor_phone, d.email as donor_email
        FROM requests r
        LEFT JOIN donors d ON r.donor_id = d.id
        WHERE r.hospital_id = ?
        ORDER BY r.requested_at DESC";
$reqStmt = $conn->prepare($reqSql);
$reqStmt->bind_param('i', $hospital_id);
$reqStmt->execute();
$result = $reqStmt->get_result();

// Get statistics
$total_requests = $conn->query("SELECT COUNT(*) as count FROM requests WHERE hospital_id = $hospital_id")->fetch_assoc()['count'];
$pending_requests = $conn->query("SELECT COUNT(*) as count FROM requests WHERE hospital_id = $hospital_id AND status = 'pending'")->fetch_assoc()['count'];
$completed_requests = $conn->query("SELECT COUNT(*) as count FROM requests WHERE hospital_id = $hospital_id AND status = 'completed'")->fetch_assoc()['count'];
$cancelled_requests = $conn->query("SELECT COUNT(*) as count FROM requests WHERE hospital_id = $hospital_id AND status = 'cancelled'")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>LifeStream - Request History</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root {
  --primary: #1976d2;
  --primary-dark: #1565c0;
  --primary-light: #42a5f5;
  --primary-ultralight: #e3f2fd;
  --secondary: #2196f3;
  --accent: #2962ff;
  --light: #fafafa;
  --dark: #212121;
  --success: #2e7d32;
  --warning: #ed6c02;
  --info: #0288d1;
  --gray: #757575;
  --light-gray: #f5f5f5;
  --border-light: #e0e0e0;
}

* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
}

body {
  font-family: 'Poppins', sans-serif;
  background: linear-gradient(135deg, #f8fbff 0%, #e8f4fe 50%, #ffffff 100%);
  color: var(--dark);
  min-height: 100vh;
  line-height: 1.6;
}

/* Navbar */
.navbar {
  background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%) !important;
  box-shadow: 0 4px 20px rgba(25, 118, 210, 0.3);
  padding: 1rem 0;
  border-bottom: 3px solid var(--primary-light);
}

.navbar-brand {
  font-weight: 700;
  font-size: 1.6rem;
  display: flex;
  align-items: center;
  transition: all 0.3s ease;
  color: white !important;
}

.navbar-brand:hover {
  transform: translateY(-2px);
}

.navbar-brand i {
  margin-right: 12px;
  font-size: 1.5rem;
}

.navbar-nav .nav-link {
  font-weight: 500;
  margin: 0 6px;
  transition: all 0.3s ease;
  border-radius: 8px;
  padding: 10px 18px;
  color: rgba(255,255,255,0.9) !important;
  position: relative;
}

.navbar-nav .nav-link:hover {
  background: rgba(255, 255, 255, 0.15);
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(255,255,255,0.1);
}

.navbar-nav .nav-link.active {
  background: rgba(255, 255, 255, 0.2);
  box-shadow: 0 4px 15px rgba(255,255,255,0.15);
  color: white !important;
}

.user-info {
  display: flex;
  align-items: center;
  background: rgba(255, 255, 255, 0.15);
  border-radius: 8px;
  padding: 10px 20px;
  border: 1px solid rgba(255,255,255,0.2);
  transition: all 0.3s ease;
  color: white;
  font-weight: 500;
}

.user-info:hover {
  background: rgba(255, 255, 255, 0.25);
  transform: translateY(-1px);
}

.user-info i {
  margin-right: 10px;
  font-size: 1.2rem;
}

/* Dashboard */
.dashboard {
  padding: 2.5rem 0;
  min-height: calc(100vh - 120px);
}

.dashboard-header {
  margin-bottom: 3rem;
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  flex-wrap: wrap;
  gap: 2rem;
  position: relative;
}

.dashboard-header::after {
  content: '';
  position: absolute;
  bottom: -1.5rem;
  left: 0;
  width: 100px;
  height: 4px;
  background: linear-gradient(135deg, var(--primary), var(--accent));
  border-radius: 2px;
}

.dashboard-header h1 {
  font-weight: 700;
  color: var(--dark);
  margin-bottom: 0.5rem;
  font-size: 2.8rem;
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}

.dashboard-header p {
  color: var(--gray);
  font-size: 1.2rem;
  margin-bottom: 0;
  font-weight: 400;
}

/* Stats Cards */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 2rem;
  margin-bottom: 3rem;
}

.stat-card {
  background: white;
  border-radius: 16px;
  padding: 2.5rem 2rem;
  box-shadow: 0 8px 32px rgba(25, 118, 210, 0.15);
  text-align: center;
  transition: all 0.4s ease;
  border: 2px solid #e3f2fd;
  position: relative;
  overflow: hidden;
}

.stat-card::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 5px;
  background: linear-gradient(135deg, var(--primary), var(--accent));
}

.stat-card:nth-child(2)::before {
  background: linear-gradient(135deg, var(--warning), #ff9800);
}

.stat-card:nth-child(3)::before {
  background: linear-gradient(135deg, var(--success), #4caf50);
}

.stat-card:nth-child(4)::before {
  background: linear-gradient(135deg, #f44336, #d32f2f);
}

.stat-card:hover {
  transform: translateY(-10px);
  box-shadow: 0 20px 50px rgba(25, 118, 210, 0.25);
  border-color: var(--primary-light);
}

.stat-icon {
  width: 85px;
  height: 85px;
  border-radius: 20px;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 1.5rem;
  font-size: 2rem;
  color: white;
  background: linear-gradient(135deg, var(--primary), var(--accent));
  box-shadow: 0 8px 25px rgba(25, 118, 210, 0.4);
  transition: all 0.3s ease;
}

.stat-card:hover .stat-icon {
  transform: scale(1.15) rotate(5deg);
  box-shadow: 0 12px 35px rgba(25, 118, 210, 0.6);
}

.stat-card:nth-child(2) .stat-icon {
  background: linear-gradient(135deg, var(--warning), #ff9800);
  box-shadow: 0 8px 25px rgba(237, 108, 2, 0.4);
}

.stat-card:nth-child(3) .stat-icon {
  background: linear-gradient(135deg, var(--success), #4caf50);
  box-shadow: 0 8px 25px rgba(46, 125, 50, 0.4);
}

.stat-card:nth-child(4) .stat-icon {
  background: linear-gradient(135deg, #f44336, #d32f2f);
  box-shadow: 0 8px 25px rgba(244, 67, 54, 0.4);
}

.stat-number {
  font-size: 3rem;
  font-weight: 700;
  color: var(--dark);
  margin-bottom: 0.5rem;
  font-feature-settings: "tnum";
  text-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.stat-label {
  font-size: 1rem;
  color: var(--gray);
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

/* Requests Section */
.requests-section {
  background: white;
  border-radius: 20px;
  padding: 3rem;
  box-shadow: 0 15px 50px rgba(25, 118, 210, 0.12);
  margin-bottom: 2rem;
  border: 2px solid #e3f2fd;
}

.section-title {
  font-weight: 600;
  color: var(--dark);
  margin-bottom: 2rem;
  padding-bottom: 1.5rem;
  border-bottom: 3px solid var(--primary-ultralight);
  display: flex;
  align-items: center;
  font-size: 1.6rem;
}

.section-title i {
  margin-right: 15px;
  color: var(--primary);
  background: var(--primary-ultralight);
  padding: 12px;
  border-radius: 12px;
  box-shadow: 0 4px 15px rgba(25, 118, 210, 0.15);
}

.table-container {
  overflow-x: auto;
  border-radius: 12px;
  box-shadow: 0 8px 30px rgba(25, 118, 210, 0.1);
  background: white;
  border: 1px solid var(--border-light);
}

/* Table Styling */
.table {
  margin-bottom: 0;
  border-collapse: separate;
  border-spacing: 0;
  width: 100%;
  min-width: 900px;
}

/* Table Headers */
.table thead th {
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
  color: white;
  font-weight: 600;
  border: none;
  padding: 1.5rem 1rem;
  font-size: 0.95rem;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  position: relative;
  white-space: nowrap;
  vertical-align: middle;
  border-bottom: 3px solid var(--primary-light);
}

/* Table Cells */
.table tbody td {
  padding: 1.3rem 1rem;
  border-bottom: 1px solid var(--border-light);
  transition: all 0.3s ease;
  font-weight: 500;
  vertical-align: middle;
  background: white;
}

/* Column Widths */
.table thead th:nth-child(1),
.table tbody td:nth-child(1) {
  width: 100px;
  text-align: center;
  padding-left: 1rem;
  padding-right: 1rem;
}

.table thead th:nth-child(2),
.table tbody td:nth-child(2) {
  width: 250px;
  text-align: left;
  padding-left: 1rem;
  padding-right: 1rem;
  min-width: 200px;
}

.table thead th:nth-child(3),
.table tbody td:nth-child(3) {
  width: 120px;
  text-align: center;
  padding-left: 0.5rem;
  padding-right: 0.5rem;
}

.table thead th:nth-child(4),
.table tbody td:nth-child(4) {
  width: 100px;
  text-align: center;
  padding-left: 0.5rem;
  padding-right: 0.5rem;
}

.table thead th:nth-child(5),
.table tbody td:nth-child(5) {
  width: 150px;
  text-align: center;
  padding-left: 0.5rem;
  padding-right: 0.5rem;
}

.table thead th:nth-child(6),
.table tbody td:nth-child(6) {
  width: 140px;
  text-align: center;
  padding-left: 0.5rem;
  padding-right: 0.5rem;
}

.table tbody tr {
  transition: all 0.3s ease;
  position: relative;
}

.table tbody tr::before {
  content: '';
  position: absolute;
  left: 0;
  top: 0;
  height: 100%;
  width: 4px;
  background: transparent;
  transition: all 0.3s ease;
}

.table tbody tr:hover::before {
  background: linear-gradient(135deg, var(--primary), var(--accent));
}

.table tbody tr:hover {
  background: rgba(25, 118, 210, 0.03);
  transform: translateX(5px);
  box-shadow: 0 4px 20px rgba(25, 118, 210, 0.1);
}

.table tbody tr:hover td {
  background: rgba(25, 118, 210, 0.02);
}

/* Status Badges */
.status-badge {
  padding: 10px 20px;
  border-radius: 25px;
  font-size: 0.85rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  box-shadow: 0 4px 12px rgba(0,0,0,0.1);
  min-width: 140px;
  margin: 0 auto;
  transition: all 0.3s ease;
  border: 2px solid transparent;
}

.status-badge i {
  font-size: 0.8rem;
}

.status-pending {
  background: linear-gradient(135deg, #fff3e0, #ffe0b2);
  color: var(--warning);
  border-color: rgba(237, 108, 2, 0.2);
}

.status-completed {
  background: linear-gradient(135deg, #e8f5e8, #c8e6c9);
  color: var(--success);
  border-color: rgba(46, 125, 50, 0.2);
}

.status-cancelled {
  background: linear-gradient(135deg, #ffebee, #ffcdd2);
  color: #d32f2f;
  border-color: rgba(211, 47, 47, 0.2);
}

.blood-group-badge {
  background: linear-gradient(135deg, var(--primary), var(--accent));
  color: white;
  padding: 10px 20px;
  border-radius: 25px;
  font-weight: 700;
  font-size: 0.95rem;
  box-shadow: 0 6px 20px rgba(25, 118, 210, 0.4);
  display: inline-block;
  min-width: 85px;
  transition: all 0.3s ease;
  border: 2px solid var(--primary-light);
}

.blood-group-badge:hover {
  transform: scale(1.05);
  box-shadow: 0 8px 25px rgba(25, 118, 210, 0.5);
}

.no-requests {
  text-align: center;
  padding: 5rem 2rem;
  color: var(--gray);
}

.no-requests i {
  font-size: 5rem;
  margin-bottom: 2rem;
  color: #e0e0e0;
}

.no-requests h4 {
  font-weight: 600;
  margin-bottom: 1rem;
  color: var(--gray);
  font-size: 1.5rem;
}

.no-requests p {
  color: var(--gray);
  font-size: 1.1rem;
  margin-bottom: 2rem;
}

/* Footer */
.footer {
  text-align: center;
  padding: 3rem 0;
  color: var(--gray);
  font-size: 0.95rem;
  border-top: 2px solid var(--primary-ultralight);
  margin-top: 3rem;
  background: white;
  border-radius: 16px;
  box-shadow: 0 -4px 20px rgba(25, 118, 210, 0.1);
}

.footer p {
  margin: 0;
  opacity: 0.8;
}

/* Floating Action Button */
.floating-actions {
  position: fixed;
  bottom: 2.5rem;
  right: 2.5rem;
  z-index: 1000;
  display: flex;
  flex-direction: column;
  gap: 1.2rem;
}

.floating-btn {
  width: 70px;
  height: 70px;
  border-radius: 20px;
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
  color: white;
  border: none;
  box-shadow: 0 10px 30px rgba(25, 118, 210, 0.4);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.4rem;
  transition: all 0.3s ease;
  cursor: pointer;
  position: relative;
  overflow: hidden;
}

.floating-btn:hover {
  transform: translateY(-5px) scale(1.1);
  box-shadow: 0 15px 40px rgba(25, 118, 210, 0.6);
}

.floating-btn.secondary {
  background: linear-gradient(135deg, var(--secondary), #1976d2);
}

/* Responsive */
@media (max-width: 1200px) {
  .stats-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 768px) {
  .stats-grid {
    grid-template-columns: repeat(2, 1fr);
  }
  
  .dashboard-header {
    flex-direction: column;
    align-items: flex-start;
  }
  
  .dashboard-header h1 {
    font-size: 2.2rem;
  }
  
  .requests-section {
    padding: 2rem;
    border-radius: 16px;
  }
  
  .table thead th,
  .table tbody td {
    padding: 1rem 0.8rem;
    font-size: 0.9rem;
  }
  
  .status-badge {
    min-width: 120px;
    padding: 8px 16px;
    font-size: 0.8rem;
  }
  
  .blood-group-badge {
    min-width: 75px;
    padding: 8px 16px;
    font-size: 0.9rem;
  }
}

@media (max-width: 576px) {
  .stats-grid {
    grid-template-columns: 1fr;
  }
  
  .navbar-brand span {
    display: none;
  }
  
  .floating-actions {
    bottom: 1.5rem;
    right: 1.5rem;
  }
  
  .floating-btn {
    width: 60px;
    height: 60px;
    font-size: 1.2rem;
    border-radius: 16px;
  }
  
  .table thead th,
  .table tbody td {
    padding: 0.8rem 0.6rem;
    font-size: 0.85rem;
  }
}

/* Animation classes */
.fade-in {
  animation: fadeIn 0.8s ease-in;
}

.slide-up {
  animation: slideUp 0.8s ease-out;
}

@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}

@keyframes slideUp {
  from { 
    opacity: 0;
    transform: translateY(40px);
  }
  to { 
    opacity: 1;
    transform: translateY(0);
  }
}

/* Custom scrollbar */
.table-container::-webkit-scrollbar {
  height: 8px;
}

.table-container::-webkit-scrollbar-track {
  background: #f1f8ff;
  border-radius: 4px;
}

.table-container::-webkit-scrollbar-thumb {
  background: linear-gradient(135deg, var(--primary), var(--accent));
  border-radius: 4px;
}

.table-container::-webkit-scrollbar-thumb:hover {
  background: linear-gradient(135deg, var(--primary-dark), var(--primary));
}

/* Donor Information Styling */
.donor-info-container {
  text-align: left;
  line-height: 1.5;
}

.donor-name {
  font-weight: 600;
  color: var(--dark);
  margin-bottom: 0.5rem;
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 1.1rem;
}

.donor-contact {
  font-size: 0.9rem;
  color: var(--gray);
}

.donor-contact div {
  margin-bottom: 0.3rem;
  display: flex;
  align-items: center;
  gap: 8px;
}

/* Units and Date Containers */
.units-container {
  text-align: center;
  line-height: 1.4;
}

.date-time-container {
  text-align: center;
  line-height: 1.4;
}

/* Button Styling */
.btn-primary {
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
  border: none;
  border-radius: 10px;
  padding: 14px 28px;
  font-weight: 600;
  transition: all 0.3s ease;
  box-shadow: 0 6px 20px rgba(25, 118, 210, 0.3);
  font-size: 1rem;
}

.btn-primary:hover {
  transform: translateY(-3px);
  box-shadow: 0 10px 30px rgba(25, 118, 210, 0.4);
  background: linear-gradient(135deg, var(--primary-dark), var(--primary));
}

/* Text colors */
.text-primary {
  color: var(--primary) !important;
}

.text-accent {
  color: var(--accent) !important;
}

/* Card hover effects */
.hover-lift:hover {
  transform: translateY(-5px);
  box-shadow: 0 15px 40px rgba(25, 118, 210, 0.2);
}
</style>
</head>
<body>
<!-- Navigation -->
<nav class="navbar navbar-expand-lg navbar-dark">
  <div class="container">
    <a class="navbar-brand" href="hospital_dashboard.php">
      <i class="fas fa-tint"></i>
      <span>LifeStream</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item">
          <a class="nav-link" href="hospital_dashboard.php">
            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link active" href="#">
            <i class="fas fa-history me-2"></i>Request History
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="find_donors.php">
            <i class="fas fa-search me-2"></i>Find Donors
          </a>
        </li>
        <li class="nav-item">
          <div class="user-info">
            <i class="fas fa-hospital-user"></i>
            <span><?php echo $hospital_name; ?></span>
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
    <div class="dashboard-header fade-in">
      <div>
        <h1>Request History</h1>
        <p>Track and manage all your blood donation requests in one place</p>
      </div>
    </div>

    <!-- Stats Cards -->
    <div class="stats-grid">
      <div class="stat-card slide-up hover-lift" style="animation-delay: 0.1s">
        <div class="stat-icon">
          <i class="fas fa-list-alt"></i>
        </div>
        <div class="stat-number"><?php echo $total_requests; ?></div>
        <div class="stat-label">Total Requests</div>
      </div>
      
      <div class="stat-card slide-up hover-lift" style="animation-delay: 0.2s">
        <div class="stat-icon">
          <i class="fas fa-clock"></i>
        </div>
        <div class="stat-number"><?php echo $pending_requests; ?></div>
        <div class="stat-label">Pending</div>
      </div>
      
      <div class="stat-card slide-up hover-lift" style="animation-delay: 0.3s">
        <div class="stat-icon">
          <i class="fas fa-check-circle"></i>
        </div>
        <div class="stat-number"><?php echo $completed_requests; ?></div>
        <div class="stat-label">Completed</div>
      </div>
      
      <div class="stat-card slide-up hover-lift" style="animation-delay: 0.4s">
        <div class="stat-icon">
          <i class="fas fa-times-circle"></i>
        </div>
        <div class="stat-number"><?php echo $cancelled_requests; ?></div>
        <div class="stat-label">Cancelled</div>
      </div>
    </div>

    <!-- Blood Requests History -->
    <div class="requests-section fade-in">
      <h3 class="section-title">
        <i class="fas fa-history"></i> Request Timeline
      </h3>
      
      <div class="table-container">
        <table class="table">
          <thead>
            <tr>
              <th>Request ID</th>
              <th>Donor Information</th>
              <th>Blood Group</th>
              <th>Units</th>
              <th>Date & Time</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if($result->num_rows > 0): 
              $animation_delay = 0;
              while($row = $result->fetch_assoc()): 
                $status_class = '';
                $status_icon = '';
                if($row['status'] == 'completed') {
                  $status_class = 'status-completed';
                  $status_icon = 'fa-check-circle';
                } else if($row['status'] == 'pending') {
                  $status_class = 'status-pending';
                  $status_icon = 'fa-clock';
                } else if($row['status'] == 'cancelled') {
                  $status_class = 'status-cancelled';
                  $status_icon = 'fa-times-circle';
                }
                $animation_delay += 0.05;
            ?>
              <tr class="slide-up" style="animation-delay: <?php echo $animation_delay; ?>s">
                <td>
                  <strong class="text-primary">#<?php echo $row['id']; ?></strong>
                </td>
                <td>
                  <div class="donor-info-container">
                    <?php if($row['donor_name']): ?>
                      <div class="donor-name">
                        <i class="fas fa-user text-primary"></i>
                        <?php echo htmlspecialchars($row['donor_name']); ?>
                      </div>
                      <div class="donor-contact">
                        <div>
                          <i class="fas fa-phone text-accent"></i>
                          <?php echo htmlspecialchars($row['donor_phone']); ?>
                        </div>
                        <div>
                          <i class="fas fa-envelope text-accent"></i>
                          <?php echo htmlspecialchars($row['donor_email']); ?>
                        </div>
                      </div>
                    <?php else: ?>
                      <span class="text-muted fst-italic">
                        <i class="fas fa-user-clock me-2"></i>Awaiting donor assignment
                      </span>
                    <?php endif; ?>
                  </div>
                </td>
                <td>
                  <span class="blood-group-badge">
                    <?php echo $row['blood_group']; ?>
                  </span>
                </td>
                <td>
                  <div class="units-container">
                    <span class="fw-bold text-dark fs-5"><?php echo $row['units']; ?></span>
                    <div class="small text-muted">unit(s)</div>
                  </div>
                </td>
                <td>
                  <div class="date-time-container">
                    <div class="fw-semibold text-dark"><?php echo date('M j, Y', strtotime($row['created_at'] ?? 'now')); ?></div>
                    <small class="text-muted"><?php echo date('g:i A', strtotime($row['created_at'] ?? 'now')); ?></small>
                  </div>
                </td>
                <td>
                  <span class="status-badge <?php echo $status_class; ?>">
                    <i class="fas <?php echo $status_icon; ?>"></i>
                    <?php echo ucfirst($row['status']); ?>
                  </span>
                </td>
              </tr>
            <?php endwhile; else: ?>
              <tr>
                <td colspan="6">
                  <div class="no-requests">
                    <i class="fas fa-inbox"></i>
                    <h4>No Requests Found</h4>
                    <p>You haven't made any blood requests yet.</p>
                    <a href="find_donors.php" class="btn btn-primary mt-3">
                      <i class="fas fa-search me-2"></i>Find Donors
                    </a>
                  </div>
                </td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Footer -->
    <div class="footer fade-in">
      <p>&copy; 2023 LifeStream Blood Bank Management System. Partnering to save lives.</p>
    </div>
  </div>
</div>

<!-- Floating Action Buttons -->
<div class="floating-actions">
  <button class="floating-btn" onclick="window.location.href='find_donors.php'" title="Find Donors">
    <i class="fas fa-search"></i>
  </button>
  <button class="floating-btn secondary" onclick="window.scrollTo({top: 0, behavior: 'smooth'})" title="Scroll to Top">
    <i class="fas fa-arrow-up"></i>
  </button>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Enhanced animations and interactions
document.addEventListener('DOMContentLoaded', function() {
  // Animate stats counter with smoother animation
  const statNumbers = document.querySelectorAll('.stat-number');
  statNumbers.forEach(stat => {
    const target = parseInt(stat.textContent);
    let current = 0;
    const duration = 1500;
    const increment = target / (duration / 30);
    const timer = setInterval(() => {
      current += increment;
      if (current >= target) {
        current = target;
        clearInterval(timer);
      }
      stat.textContent = Math.floor(current);
    }, 30);
  });

  // Add loading animation
  const mainContent = document.querySelector('.dashboard');
  mainContent.style.opacity = '0';
  
  setTimeout(() => {
    mainContent.style.transition = 'opacity 0.5s ease';
    mainContent.style.opacity = '1';
  }, 100);

  // Add scroll effect to navbar
  window.addEventListener('scroll', function() {
    const navbar = document.querySelector('.navbar');
    if (window.scrollY > 50) {
      navbar.style.padding = '0.7rem 0';
      navbar.style.boxShadow = '0 4px 30px rgba(25, 118, 210, 0.35)';
    } else {
      navbar.style.padding = '1rem 0';
      navbar.style.boxShadow = '0 4px 20px rgba(25, 118, 210, 0.3)';
    }
  });

  // Add hover effects to table rows
  const tableRows = document.querySelectorAll('.table tbody tr');
  tableRows.forEach(row => {
    row.addEventListener('mouseenter', function() {
      this.style.transform = 'translateX(8px)';
    });
    
    row.addEventListener('mouseleave', function() {
      this.style.transform = 'translateX(0)';
    });
  });

  // Add click effect to buttons
  const buttons = document.querySelectorAll('.btn, .floating-btn');
  buttons.forEach(button => {
    button.addEventListener('mousedown', function() {
      this.style.transform = 'scale(0.95)';
    });
    
    button.addEventListener('mouseup', function() {
      this.style.transform = '';
    });
    
    button.addEventListener('mouseleave', function() {
      this.style.transform = '';
    });
  });
});
</script>

</body>
</html>