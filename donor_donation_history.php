<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['donor_id'])) {
    header('Location: donor_login.php');
    exit;
}

$donor_id = (int)$_SESSION['donor_id'];
$donor_name = htmlspecialchars($_SESSION['donor_name'] ?? 'Donor');

$sql = "SELECT r.id, r.blood_group, r.units, r.status, r.requested_at,
        h.name AS hospital_name
        FROM requests r
        LEFT JOIN hospitals h ON h.id = r.hospital_id
        WHERE r.donor_id = ? AND r.status = 'completed'
        ORDER BY r.requested_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $donor_id);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>LifeStream - Donation History</title>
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
  --warning: #d97706;
  --info: #0891b2;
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

/* Stats Cards */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 1.5rem;
  margin-bottom: 2rem;
}

.stat-card {
  background: white;
  border-radius: var(--radius-lg);
  padding: 1.5rem;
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

.stat-card:hover {
  transform: translateY(-4px);
  box-shadow: var(--shadow-xl);
}

.stat-icon {
  width: 60px;
  height: 60px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 1rem;
  background: var(--primary-light);
  color: var(--primary);
  font-size: 1.5rem;
}

.stat-value {
  font-size: 2rem;
  font-weight: 700;
  color: var(--dark);
  line-height: 1;
  margin-bottom: 0.25rem;
}

.stat-label {
  color: var(--gray);
  font-weight: 500;
  font-size: 0.9rem;
}

/* Table Card */
.table-card {
  background: white;
  border-radius: var(--radius-lg);
  padding: 2rem;
  box-shadow: var(--shadow);
  border: 1px solid var(--border);
  transition: var(--transition);
}

.table-card:hover {
  box-shadow: var(--shadow-lg);
}

.table-header {
  display: flex;
  justify-content: between;
  align-items: center;
  margin-bottom: 1.5rem;
  padding-bottom: 1rem;
  border-bottom: 2px solid var(--border);
}

.table-title {
  font-weight: 600;
  color: var(--dark);
  font-size: 1.25rem;
  display: flex;
  align-items: center;
  gap: 12px;
}

.table-title i {
  color: var(--primary);
  background: var(--primary-light);
  padding: 8px;
  border-radius: 8px;
}

/* Table Styles */
.table {
  margin-bottom: 0;
}

.table thead th {
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
  color: white;
  border: none;
  padding: 1rem 1.5rem;
  font-weight: 600;
  font-size: 0.9rem;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.table tbody td {
  padding: 1rem 1.5rem;
  border-color: var(--border);
  vertical-align: middle;
  font-weight: 500;
}

.table tbody tr {
  transition: var(--transition);
}

.table tbody tr:hover {
  background: var(--primary-light);
  transform: translateX(4px);
}

/* Badges */
.badge {
  padding: 8px 16px;
  border-radius: 20px;
  font-weight: 600;
  font-size: 0.8rem;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.badge.bg-success {
  background: linear-gradient(135deg, var(--success), #15803d) !important;
  color: white;
}

.badge.bg-danger {
  background: linear-gradient(135deg, var(--primary), var(--primary-dark)) !important;
  color: white;
}

.badge.bg-warning {
  background: linear-gradient(135deg, var(--warning), #b45309) !important;
  color: white;
}

.badge.bg-info {
  background: linear-gradient(135deg, var(--info), #0e7490) !important;
  color: white;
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
  
  .table-header {
    flex-direction: column;
    align-items: flex-start;
    gap: 1rem;
  }
  
  .table-card {
    padding: 1.5rem;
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
  
  .table-responsive {
    font-size: 0.875rem;
  }
  
  .badge {
    font-size: 0.75rem;
    padding: 6px 12px;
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
</style>
</head>
<body>
<!-- Navigation -->
<nav class="navbar navbar-expand-lg navbar-light sticky-top">
  <div class="container">
    <a class="navbar-brand" href="donor_dashboard.php">
      <i class="fas fa-heart-pulse"></i>
      <span>LifeStream</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item">
          <a class="nav-link" href="donor_dashboard.php">
            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link active" href="#">
            <i class="fas fa-history me-2"></i>Donation History
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="donor_profile.php">
            <i class="fas fa-user me-2"></i>Profile
          </a>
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
        <h1>Donation History</h1>
        <p>Track your blood donation journey and impact</p>
      </div>
    </div>

    <!-- Stats Cards -->
    <?php
    $total_donations = $result->num_rows;
    $total_units = 0;
    if ($result && $result->num_rows > 0) {
        $result->data_seek(0); // Reset pointer
        while($row = $result->fetch_assoc()) {
            $total_units += (int)$row['units'];
        }
        $result->data_seek(0); // Reset pointer again for table display
    }
    ?>
    <div class="stats-grid">
      <div class="stat-card fade-in">
        <div class="stat-icon">
          <i class="fas fa-tint"></i>
        </div>
        <div class="stat-value"><?php echo $total_donations; ?></div>
        <div class="stat-label">Total Donations</div>
      </div>
      
      <div class="stat-card fade-in" style="animation-delay: 0.1s;">
        <div class="stat-icon">
          <i class="fas fa-droplet"></i>
        </div>
        <div class="stat-value"><?php echo $total_units; ?></div>
        <div class="stat-label">Units Donated</div>
      </div>
      
      <div class="stat-card fade-in" style="animation-delay: 0.2s;">
        <div class="stat-icon">
          <i class="fas fa-heart"></i>
        </div>
        <div class="stat-value"><?php echo $total_units * 3; ?></div>
        <div class="stat-label">Lives Impacted</div>
      </div>
    </div>

    <!-- Donation History Table -->
    <div class="table-card fade-in" style="animation-delay: 0.3s;">
      <div class="table-header">
        <h3 class="table-title">
          <i class="fas fa-list-check"></i>Donation Records
        </h3>
      </div>
      
      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead>
            <tr>
              <th>ID</th>
              <th>Hospital</th>
              <th>Blood Group</th>
              <th>Units</th>
              <th>Donation Date</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
              <?php while($row = $result->fetch_assoc()): ?>
                <tr class="fade-in">
                  <td><strong>#<?php echo (int)$row['id']; ?></strong></td>
                  <td>
                    <div class="d-flex align-items-center">
                      <i class="fas fa-hospital me-2 text-primary"></i>
                      <?php echo htmlspecialchars($row['hospital_name'] ?? 'Unknown Hospital'); ?>
                    </div>
                  </td>
                  <td>
                    <span class="badge bg-danger">
                      <i class="fas fa-tint me-1"></i>
                      <?php echo htmlspecialchars($row['blood_group']); ?>
                    </span>
                  </td>
                  <td>
                    <span class="fw-bold text-dark"><?php echo (int)$row['units']; ?></span>
                    <small class="text-muted"> units</small>
                  </td>
                  <td>
                    <div class="text-dark"><?php echo date('M j, Y', strtotime($row['requested_at'] ?? 'now')); ?></div>
                    <small class="text-muted"><?php echo date('g:i A', strtotime($row['requested_at'] ?? 'now')); ?></small>
                  </td>
                  <td>
                    <span class="badge bg-success">
                      <i class="fas fa-check-circle me-1"></i>
                      Completed
                    </span>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="6">
                  <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <h4>No Donations Yet</h4>
                    <p>Your completed donation records will appear here</p>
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
      <p>&copy; 2023 LifeStream Blood Bank Management System. Every drop counts, every life matters.</p>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Add subtle animations
document.addEventListener('DOMContentLoaded', function() {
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
  
  // Add loading animation
  const cards = document.querySelectorAll('.stat-card, .table-card');
  cards.forEach((card, index) => {
    card.style.opacity = '0';
    card.style.transform = 'translateY(20px)';
    
    setTimeout(() => {
      card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
      card.style.opacity = '1';
      card.style.transform = 'translateY(0)';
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