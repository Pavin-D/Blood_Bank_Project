<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['donor_id'])) {
	header('Location: donor_login.php');
	exit;
}

$donor_id = (int)$_SESSION['donor_id'];
$donor_name = htmlspecialchars($_SESSION['donor_name'] ?? 'Donor');

// Handle accept/reject actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_action'])) {
    $action = $_POST['request_action'];
    $request_id = (int)($_POST['request_id'] ?? 0);
    if ($request_id > 0 && in_array($action, ['accept', 'reject'], true)) {
        $new_status = $action === 'accept' ? 'completed' : 'cancelled';
        // Allow donor to claim unassigned requests (donor_id = 0) or update their own pending requests
        $upd = $conn->prepare("UPDATE requests SET status = ?, donor_id = ? WHERE id = ? AND status = 'pending' AND (donor_id = 0 OR donor_id = ?)");
        $upd->bind_param('siii', $new_status, $donor_id, $request_id, $donor_id);
        $upd->execute();
        $upd->close();
        header('Location: donor_dashboard.php');
        exit;
    }
}

// Get donor blood group to surface matching unassigned requests
$bgStmt = $conn->prepare('SELECT blood_group FROM donors WHERE id = ?');
$bgStmt->bind_param('i', $donor_id);
$bgStmt->execute();
$bgRes = $bgStmt->get_result();
$donor_bg = $bgRes && $bgRes->num_rows === 1 ? ($bgRes->fetch_assoc()['blood_group'] ?? '') : '';
$bgStmt->close();

// Fetch requests for this donor or unassigned matching blood group, with hospital name if available
$reqSql = "SELECT r.id, r.blood_group, r.units, r.status, r.requested_at as created_at, h.name as hospital_name
            FROM requests r
            LEFT JOIN hospitals h ON r.hospital_id = h.id
            WHERE (r.donor_id = ? OR (r.donor_id = 0 AND r.blood_group = ?))
            ORDER BY r.requested_at DESC";
$reqStmt = $conn->prepare($reqSql);
$reqStmt->bind_param('is', $donor_id, $donor_bg);
$reqStmt->execute();
$result = $reqStmt->get_result();

// Get statistics for dashboard
$donation_count = $conn->query("SELECT COUNT(*) as count FROM requests WHERE donor_id = $donor_id AND status = 'completed'")->fetch_assoc()['count'];
$pending_count = $conn->query("SELECT COUNT(*) as count FROM requests WHERE donor_id = $donor_id AND status = 'pending'")->fetch_assoc()['count'];
$hospitals_count = $conn->query("SELECT COUNT(DISTINCT hospital_id) as count FROM requests WHERE donor_id = $donor_id")->fetch_assoc()['count'];

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>LifeStream - Donor Dashboard</title>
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

/* Welcome Card */
.welcome-card {
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
  color: white;
  border-radius: var(--radius-lg);
  padding: 2.5rem;
  box-shadow: var(--shadow-xl);
  margin-bottom: 2rem;
  position: relative;
  overflow: hidden;
}

.welcome-card::before {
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

.welcome-content {
  position: relative;
  z-index: 1;
}

.welcome-content h2 {
  font-weight: 700;
  margin-bottom: 0.75rem;
  font-size: 1.875rem;
}

.welcome-content p {
  opacity: 0.9;
  margin-bottom: 1.25rem;
  font-size: 1.125rem;
}

/* Stats Grid */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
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

/* Requests Section */
.requests-section {
  background: white;
  border-radius: var(--radius-lg);
  padding: 2rem;
  box-shadow: var(--shadow);
  border: 1px solid var(--border);
  margin-bottom: 2rem;
}

.table-container {
  overflow-x: auto;
  border-radius: var(--radius);
  box-shadow: var(--shadow);
}

.table {
  margin-bottom: 0;
  border-collapse: separate;
  border-spacing: 0;
}

.table thead th {
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
  color: white;
  font-weight: 600;
  border: none;
  padding: 1rem 1.5rem;
  text-align: center;
  font-size: 0.9rem;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.table tbody td {
  padding: 1rem 1.5rem;
  text-align: center;
  vertical-align: middle;
  border-bottom: 1px solid var(--border);
  font-weight: 500;
}

.table tbody tr {
  transition: var(--transition);
}

.table tbody tr:hover {
  background: var(--primary-light);
  transform: translateY(-1px);
  box-shadow: var(--shadow);
}

/* Status Badges */
.status-badge {
  padding: 6px 16px;
  border-radius: 20px;
  font-size: 0.8rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  border: none;
}

.status-pending {
  background: var(--warning-light);
  color: var(--warning);
}

.status-completed {
  background: var(--success-light);
  color: var(--success);
}

.status-cancelled {
  background: var(--primary-light);
  color: var(--primary);
}

/* Action Buttons */
.btn {
  border-radius: 8px;
  padding: 8px 16px;
  font-weight: 600;
  font-size: 0.875rem;
  transition: var(--transition);
  border: none;
}

.btn-success {
  background: linear-gradient(135deg, var(--success), #15803d);
  box-shadow: var(--shadow);
}

.btn-success:hover {
  transform: translateY(-2px);
  box-shadow: var(--shadow-lg);
  background: linear-gradient(135deg, #15803d, var(--success));
}

.btn-danger {
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
  box-shadow: var(--shadow);
}

.btn-danger:hover {
  transform: translateY(-2px);
  box-shadow: var(--shadow-lg);
  background: linear-gradient(135deg, var(--primary-dark), var(--primary));
}

/* Blood Group Badge */
.blood-group-badge {
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
  color: white;
  padding: 6px 12px;
  border-radius: 20px;
  font-weight: 600;
  font-size: 0.8rem;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

/* Empty State */
.empty-state {
  text-align: center;
  padding: 3rem 2rem;
  color: var(--gray);
}

.empty-state i {
  font-size: 4rem;
  margin-bottom: 1rem;
  color: var(--border);
}

.empty-state h4 {
  color: var(--dark-light);
  margin-bottom: 0.5rem;
  font-weight: 600;
}

.empty-state p {
  color: var(--gray);
  margin-bottom: 0;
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
  .dashboard-header h1 {
    font-size: 1.875rem;
  }
  
  .stats-grid {
    grid-template-columns: 1fr;
  }
  
  .actions-grid {
    grid-template-columns: 1fr;
  }
  
  .welcome-card {
    padding: 1.5rem;
  }
  
  .welcome-content h2 {
    font-size: 1.5rem;
  }
  
  .table thead th,
  .table tbody td {
    padding: 0.75rem 1rem;
  }
}

@media (max-width: 576px) {
  .navbar-brand span {
    display: none;
  }
  
  .user-info span {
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

/* NEW UI ENHANCEMENTS */

/* Improved Typography */
.hero-text {
  font-size: 1.1rem;
  line-height: 1.7;
  color: var(--dark-light);
}

/* Enhanced Cards */
.card-hover {
  transition: all 0.3s ease;
}

.card-hover:hover {
  transform: translateY(-5px);
  box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
}

/* Improved Button Styles */
.btn-pulse {
  position: relative;
  overflow: hidden;
}

.btn-pulse:before {
  content: '';
  position: absolute;
  top: 0;
  left: -100%;
  width: 100%;
  height: 100%;
  background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
  transition: 0.5s;
}

.btn-pulse:hover:before {
  left: 100%;
}

/* Enhanced Table */
.table-responsive-custom {
  border-radius: 12px;
  overflow: hidden;
  box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
}

.table-hover tbody tr {
  transition: all 0.2s ease;
}

.table-hover tbody tr:hover {
  background-color: rgba(220, 38, 38, 0.05);
}

/* Improved Status Indicators */
.status-indicator {
  display: inline-flex;
  align-items: center;
  gap: 6px;
}

.status-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  display: inline-block;
}

.status-pending .status-dot {
  background-color: var(--warning);
}

.status-completed .status-dot {
  background-color: var(--success);
}

.status-cancelled .status-dot {
  background-color: var(--primary);
}

/* Enhanced Navigation */
.navbar-nav .nav-item {
  margin: 0 4px;
}

.navbar-nav .nav-link {
  border-radius: 8px;
  transition: all 0.2s ease;
}

/* Improved Stats Cards */
.stat-card-enhanced {
  position: relative;
  overflow: hidden;
}

.stat-card-enhanced:after {
  content: '';
  position: absolute;
  top: 0;
  right: 0;
  width: 80px;
  height: 80px;
  background: rgba(255,255,255,0.1);
  border-radius: 50%;
  transform: translate(30px, -30px);
}

/* Loading Animation */
.loading-spinner {
  display: inline-block;
  width: 20px;
  height: 20px;
  border: 3px solid rgba(255,255,255,0.3);
  border-radius: 50%;
  border-top-color: #fff;
  animation: spin 1s ease-in-out infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

/* Enhanced Form Controls */
.form-control-custom {
  border-radius: 8px;
  border: 1px solid var(--border);
  padding: 12px 16px;
  transition: all 0.2s ease;
}

.form-control-custom:focus {
  border-color: var(--primary);
  box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.1);
}

/* Improved Mobile Experience */
@media (max-width: 768px) {
  .mobile-optimized {
    padding: 1rem;
  }
  
  .mobile-stack {
    flex-direction: column;
  }
  
  .mobile-center {
    text-align: center;
  }
}

/* Enhanced Color Scheme */
.bg-gradient-primary {
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
}

.bg-gradient-success {
  background: linear-gradient(135deg, var(--success), #15803d);
}

.bg-gradient-info {
  background: linear-gradient(135deg, var(--info), #0e7490);
}

/* Improved Accessibility */
.sr-only {
  position: absolute;
  width: 1px;
  height: 1px;
  padding: 0;
  margin: -1px;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);
  white-space: nowrap;
  border: 0;
}

/* Focus States for Better Accessibility */
.btn:focus,
.nav-link:focus,
.action-card:focus {
  outline: 2px solid var(--primary);
  outline-offset: 2px;
}

/* Dark Mode Support (Optional) */
@media (prefers-color-scheme: dark) {
  .dark-mode-support {
    background-color: #1a1a1a;
    color: #f0f0f0;
  }
}
</style>
</head>
<body>
<!-- Navigation -->
<nav class="navbar navbar-expand-lg navbar-light sticky-top">
  <div class="container">
    <a class="navbar-brand" href="#">
      <i class="fas fa-heart-pulse"></i>
      <span>LifeStream</span>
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
          <a class="nav-link" href="donor_donation_history.php">
            <i class="fas fa-history me-2"></i>Donation History
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="donor_profile.php">
            <i class="fas fa-user me-2"></i>Profile
          </a>
        </li>
        <li class="nav-item">
          <div class="user-info">
            <i class="fas fa-user-circle"></i>
            <span>Hello, <?php echo $donor_name; ?></span>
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
        <h1>Donor Dashboard</h1>
        <p class="hero-text">Manage your blood donation activities and track your impact in saving lives</p>
      </div>
      <div class="d-flex gap-2">
        <button class="btn btn-outline-primary">
          <i class="fas fa-sync-alt me-2"></i>Refresh
        </button>
        <button class="btn btn-primary">
          <i class="fas fa-question-circle me-2"><a href="help.php">Help</a></i>
        </button>
      </div>
    </div>

    <!-- Welcome Card -->
    <div class="welcome-card fade-in card-hover">
      <div class="welcome-content">
        <h2>Welcome back, <?php echo $donor_name; ?>!</h2>
        <p>Thank you for being a lifesaver. Your donations make a difference in people's lives every day.</p>
        <div class="d-flex flex-wrap gap-2">
          <span class="badge bg-light text-dark"><i class="fas fa-award me-1"></i> Valued Donor</span>
          <span class="badge bg-light text-dark"><i class="fas fa-heart me-1"></i> Life Saver</span>
          <span class="badge bg-light text-dark"><i class="fas fa-tint me-1"></i> Blood Group: <?php echo $donor_bg; ?></span>
        </div>
      </div>
    </div>

    <!-- Donation Stats -->
    <div class="stats-grid">
      <div class="stat-card fade-in card-hover stat-card-enhanced">
        <div class="stat-card-content">
          <div class="stat-info">
            <h3>Total Donations</h3>
            <div class="stat-number"><?php echo $donation_count; ?></div>
            <div class="stat-trend trend-up">
              <i class="fas fa-arrow-up"></i>
              <span>Life saving impact</span>
            </div>
          </div>
          <div class="stat-icon">
            <i class="fas fa-hand-holding-heart"></i>
          </div>
        </div>
      </div>
      
      <div class="stat-card fade-in card-hover stat-card-enhanced" style="animation-delay: 0.1s;">
        <div class="stat-card-content">
          <div class="stat-info">
            <h3>Pending Requests</h3>
            <div class="stat-number"><?php echo $pending_count; ?></div>
            <div class="stat-trend trend-up">
              <i class="fas fa-clock"></i>
              <span>Awaiting response</span>
            </div>
          </div>
          <div class="stat-icon">
            <i class="fas fa-clock"></i>
          </div>
        </div>
      </div>
      
      <div class="stat-card fade-in card-hover stat-card-enhanced" style="animation-delay: 0.2s;">
        <div class="stat-card-content">
          <div class="stat-info">
            <h3>Hospitals Helped</h3>
            <div class="stat-number"><?php echo $hospitals_count; ?></div>
            <div class="stat-trend trend-up">
              <i class="fas fa-hospital"></i>
              <span>Healthcare partners</span>
            </div>
          </div>
          <div class="stat-icon">
            <i class="fas fa-hospital"></i>
          </div>
        </div>
      </div>
    </div>

    <!-- Quick Actions -->
    <div class="quick-actions">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="section-title mb-0">
          <i class="fas fa-bolt"></i>Quick Actions
        </h3>
        <span class="text-muted small">Common tasks</span>
      </div>
      <div class="actions-grid">
        <div class="action-card fade-in card-hover">
          <div class="action-icon">
            <i class="fas fa-calendar-plus"></i>
          </div>
          <h4>Schedule Donation</h4>
          <p>Book your next blood donation appointment</p>
        </div>
        
        <div class="action-card fade-in card-hover" style="animation-delay: 0.1s;">
          <div class="action-icon">
            <i class="fas fa-file-medical"></i>
          </div>
          <h4>Health Report</h4>
          <p>View your latest health screening results</p>
        </div>
        
        <div class="action-card fade-in card-hover" style="animation-delay: 0.2s;">
          <div class="action-icon">
            <i class="fas fa-share-alt"></i>
          </div>
          <h4>Refer Friends</h4>
          <p>Invite others to join the donation community</p>
        </div>
        
        <div class="action-card fade-in card-hover" style="animation-delay: 0.3s;">
          <div class="action-icon">
            <i class="fas fa-question-circle"></i>
          </div>
          <h4>Get Help</h4>
          <p>Find answers to common questions</p>
        </div>
      </div>
    </div>

    <!-- Blood Requests -->
    <div class="requests-section fade-in card-hover" style="animation-delay: 0.3s;">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="section-title mb-0">
          <i class="fas fa-list-alt"></i>Blood Requests
        </h3>
        <div class="text-muted small">
          <i class="fas fa-info-circle me-1"></i>Track your blood donation requests
        </div>
      </div>
      
      <div class="table-responsive table-responsive-custom">
        <table class="table table-hover">
          <thead>
            <tr>
              <th>Request ID</th>
              <th>Hospital</th>
              <th>Blood Group</th>
              <th>Units</th>
              <th>Date</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if($result->num_rows > 0): 
              while($row = $result->fetch_assoc()): 
                $status_class = '';
                if($row['status'] == 'completed') $status_class = 'status-completed';
                else if($row['status'] == 'pending') $status_class = 'status-pending';
                else if($row['status'] == 'cancelled') $status_class = 'status-cancelled';
            ?>
              <tr class="fade-in">
                <td><strong>#<?php echo $row['id']; ?></strong></td>
                <td><?php echo $row['hospital_name'] ?? 'N/A'; ?></td>
                <td>
                  <span class="blood-group-badge"><?php echo $row['blood_group']; ?></span>
                </td>
                <td><?php echo $row['units']; ?> unit(s)</td>
                <td><?php echo date('M j, Y', strtotime($row['created_at'] ?? 'now')); ?></td>
                <td>
                  <span class="status-badge <?php echo $status_class; ?> status-indicator">
                    <span class="status-dot"></span>
                    <?php echo ucfirst($row['status']); ?>
                  </span>
                </td>
                <td>
                  <?php if ($row['status'] === 'pending'): ?>
                    <form method="post" class="d-flex gap-2 justify-content-center">
                      <input type="hidden" name="request_id" value="<?php echo (int)$row['id']; ?>">
                      <button type="submit" name="request_action" value="accept" class="btn btn-success btn-sm btn-pulse">
                        <i class="fas fa-check me-1"></i>Accept
                      </button>
                      <button type="submit" name="request_action" value="reject" class="btn btn-danger btn-sm btn-pulse">
                        <i class="fas fa-times me-1"></i>Reject
                      </button>
                    </form>
                  <?php else: ?>
                    <span class="text-muted">No actions</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endwhile; else: ?>
              <tr>
                <td colspan="7">
                  <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <h4>No requests yet</h4>
                    <p>You haven't received any blood donation requests yet.</p>
                    <button class="btn btn-primary mt-3">
                      <i class="fas fa-sync-alt me-2"></i>Check for New Requests
                    </button>
                  </div>
                </td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Footer -->
    <div class="footer">
      <p>&copy; 2023 LifeStream Blood Bank Management System. Thank you for saving lives!</p>
      <div class="mt-2">
        <a href="#" class="text-muted me-3"><i class="fas fa-shield-alt me-1"></i>Privacy</a>
        <a href="#" class="text-muted me-3"><i class="fas fa-file-contract me-1"></i>Terms</a>
        <a href="#" class="text-muted"><i class="fas fa-envelope me-1"></i>Contact</a>
      </div>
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
    const increment = target / 30;
    const timer = setInterval(() => {
      current += increment;
      if (current >= target) {
        current = target;
        clearInterval(timer);
      }
      stat.textContent = Math.floor(current);
    }, 50);
  });

  // Add click functionality to action cards
  const actionCards = document.querySelectorAll('.action-card');
  
  actionCards[0].addEventListener('click', function() {
    window.location.href = 'schedule_donation.php';
  });
  
  actionCards[1].addEventListener('click', function() {
    window.location.href = 'health_report.php';
  });
  
  actionCards[2].addEventListener('click', function() {
    window.location.href = 'refer_friends.php';
  });
  
  actionCards[3].addEventListener('click', function() {
    window.location.href = 'help.php';
  });

  // Add hover effects to all interactive elements
  const interactiveElements = document.querySelectorAll('.stat-card, .action-card, .table tbody tr');
  interactiveElements.forEach(element => {
    element.addEventListener('mouseenter', function() {
      if (this.classList.contains('table tbody tr')) {
        this.style.transform = 'translateY(-2px)';
      } else {
        this.style.transform = 'translateY(-4px)';
      }
    });
    
    element.addEventListener('mouseleave', function() {
      this.style.transform = 'translateY(0)';
    });
  });

  // Add loading animation to elements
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

  // Add pulse animation to action buttons
  const actionButtons = document.querySelectorAll('.btn');
  actionButtons.forEach(button => {
    button.addEventListener('mouseenter', function() {
      this.style.transform = 'translateY(-2px) scale(1.05)';
    });
    
    button.addEventListener('mouseleave', function() {
      this.style.transform = 'translateY(0) scale(1)';
    });
  });

  // Add confirmation for reject actions
  const rejectButtons = document.querySelectorAll('button[value="reject"]');
  rejectButtons.forEach(button => {
    button.addEventListener('click', function(e) {
      if (!confirm('Are you sure you want to reject this request?')) {
        e.preventDefault();
      }
    });
  });

  // Add notification for accept actions
  const acceptButtons = document.querySelectorAll('button[value="accept"]');
  acceptButtons.forEach(button => {
    button.addEventListener('click', function(e) {
      // Show a loading state
      const originalText = this.innerHTML;
      this.innerHTML = '<span class="loading-spinner"></span> Processing...';
      this.disabled = true;
      
      // Reset after a short delay (in case form submission fails)
      setTimeout(() => {
        this.innerHTML = originalText;
        this.disabled = false;
      }, 3000);
    });
  });

  // Add keyboard navigation support
  document.addEventListener('keydown', function(e) {
    // Focus management for better accessibility
    if (e.key === 'Tab') {
      document.body.classList.add('user-is-tabbing');
    }
  });

  // Remove focus ring for mouse users
  document.addEventListener('mousedown', function() {
    document.body.classList.remove('user-is-tabbing');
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