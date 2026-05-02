<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['hospital_id'])) {
  header('Location: hospital_login.php');
  exit;
}

$hospital_id = (int)$_SESSION['hospital_id'];
$hospital_name = htmlspecialchars($_SESSION['hospital_name'] ?? 'Hospital');

// Handle new blood request submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Check if it's a delete request
  if (isset($_POST['delete_request'])) {
    $request_id = (int)$_POST['request_id'];
    $del = $conn->prepare('DELETE FROM requests WHERE id = ? AND hospital_id = ?');
    $del->bind_param('ii', $request_id, $hospital_id);
    if ($del->execute()) {
      $_SESSION['success_message'] = 'Request deleted successfully';
    } else {
      $_SESSION['error_message'] = 'Error deleting request';
    }
    $del->close();
    header('Location: hospital_dashboard.php');
    exit;
  }
  
  // Handle new blood request (existing code)
  $blood_group = trim($_POST['blood_group'] ?? '');
  $units = (int)($_POST['units'] ?? 0);
  if ($blood_group !== '' && $units > 0) {
    $ins = $conn->prepare('INSERT INTO requests (donor_id, hospital_id, blood_group, units, status) VALUES (0, ?, ?, ?, "pending")');
    $ins->bind_param('isi', $hospital_id, $blood_group, $units);
    $ins->execute();
    $ins->close();
    header('Location: hospital_dashboard.php');
    exit;
  }
}

// Requests list for this hospital with donor name if available
$reqSql = "SELECT r.id, r.blood_group, r.units, r.status, r.requested_at as created_at,
        CONCAT(d.name) as donor_name
      FROM requests r
      LEFT JOIN donors d ON r.donor_id = d.id
      WHERE r.hospital_id = ?
      ORDER BY r.requested_at DESC";
$reqStmt = $conn->prepare($reqSql);
$reqStmt->bind_param('i', $hospital_id);
$reqStmt->execute();
$result = $reqStmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>LifeStream - Hospital Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root {
  --primary: #3b82f6;
  --primary-light: #60a5fa;
  --primary-dark: #1d4ed8;
  --primary-ultralight: #eff6ff;
  --secondary: #f72585;
  --accent: #4cc9f0;
  --success: #10b981;
  --warning: #f59e0b;
  --info: #06b6d4;
  --light: #f8fafc;
  --dark: #1e293b;
  --gray: #64748b;
  --light-gray: #e2e8f0;
  --card-bg: #ffffff;
  --sidebar-bg: #f1f5f9;
}

* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
}

body {
  font-family: 'Poppins', sans-serif;
  background: linear-gradient(135deg, #f0f9ff 0%, #f8fafc 100%);
  color: var(--dark);
  min-height: 100vh;
  line-height: 1.6;
}

/* Navbar */
.navbar {
  background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
  box-shadow: 0 4px 20px rgba(59, 130, 246, 0.15);
  padding: 15px 0;
  position: sticky;
  top: 0;
  z-index: 1000;
}

.navbar-brand {
  font-weight: 700;
  font-size: 1.5rem;
  display: flex;
  align-items: center;
  color: white !important;
}

.navbar-brand i {
  margin-right: 10px;
  font-size: 1.5rem;
  color: var(--accent);
}

.navbar-nav .nav-link {
  font-weight: 500;
  margin: 0 5px;
  transition: all 0.3s ease;
  border-radius: 8px;
  padding: 8px 16px;
  color: rgba(255, 255, 255, 0.9) !important;
}

.navbar-nav .nav-link:hover {
  background: rgba(255, 255, 255, 0.15);
  transform: translateY(-2px);
}

.navbar-nav .nav-link.active {
  background: rgba(255, 255, 255, 0.2);
  font-weight: 600;
}

.user-info {
  display: flex;
  align-items: center;
  background: rgba(255, 255, 255, 0.15);
  border-radius: 50px;
  padding: 8px 16px;
  backdrop-filter: blur(10px);
}

.user-info i {
  margin-right: 8px;
  color: var(--accent);
}

/* Dashboard */
.dashboard {
  padding: 30px 0;
}

.dashboard-header {
  margin-bottom: 30px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 15px;
}

.dashboard-header h1 {
  font-weight: 700;
  color: var(--dark);
  margin-bottom: 5px;
  background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}

.dashboard-header p {
  color: var(--gray);
  font-size: 1.1rem;
  margin-bottom: 0;
}

.welcome-card {
  background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
  color: white;
  border-radius: 20px;
  padding: 30px;
  box-shadow: 0 10px 30px rgba(59, 130, 246, 0.2);
  margin-bottom: 30px;
  position: relative;
  overflow: hidden;
}

.welcome-card::before {
  content: '';
  position: absolute;
  top: -50%;
  right: -20%;
  width: 300px;
  height: 300px;
  background: rgba(255, 255, 255, 0.1);
  border-radius: 50%;
}

.welcome-card::after {
  content: '';
  position: absolute;
  bottom: -30%;
  left: -10%;
  width: 200px;
  height: 200px;
  background: rgba(255, 255, 255, 0.05);
  border-radius: 50%;
}

.welcome-content {
  position: relative;
  z-index: 1;
}

.welcome-content h2 {
  font-weight: 700;
  margin-bottom: 10px;
  font-size: 2rem;
}

.welcome-content p {
  opacity: 0.9;
  margin-bottom: 20px;
  font-size: 1.1rem;
}

.welcome-badges {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.welcome-badge {
  background: rgba(255, 255, 255, 0.2);
  backdrop-filter: blur(10px);
  border-radius: 50px;
  padding: 8px 16px;
  font-size: 0.9rem;
  display: flex;
  align-items: center;
  gap: 8px;
}

.request-stats {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 25px;
  margin-bottom: 30px;
}

.stat-card {
  background: var(--card-bg);
  border-radius: 16px;
  padding: 25px;
  box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
  text-align: center;
  transition: all 0.3s ease;
  border: 1px solid var(--light-gray);
  cursor: pointer;
  position: relative;
  overflow: hidden;
}

.stat-card::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 4px;
  background: linear-gradient(90deg, var(--primary) 0%, var(--primary-light) 100%);
}

.stat-card:hover {
  transform: translateY(-8px);
  box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
}

.stat-icon {
  width: 70px;
  height: 70px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 20px;
  font-size: 1.8rem;
  color: white;
  background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
  box-shadow: 0 5px 15px rgba(59, 130, 246, 0.3);
}

.stat-card:nth-child(2) .stat-icon {
  background: linear-gradient(135deg, var(--info) 0%, #0ea5e9 100%);
}

.stat-card:nth-child(3) .stat-icon {
  background: linear-gradient(135deg, var(--success) 0%, #22c55e 100%);
}

.stat-card:nth-child(4) .stat-icon {
  background: linear-gradient(135deg, var(--warning) 0%, #eab308 100%);
}

.stat-number {
  font-size: 2.5rem;
  font-weight: 700;
  color: var(--dark);
  margin-bottom: 8px;
  background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}

.stat-label {
  font-size: 1rem;
  color: var(--gray);
  font-weight: 500;
}

/* New Request Form */
.new-request-section {
  background: var(--card-bg);
  border-radius: 20px;
  padding: 30px;
  box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
  margin-bottom: 30px;
  border: 1px solid var(--light-gray);
}

.section-title {
  font-weight: 600;
  color: var(--dark);
  margin-bottom: 25px;
  padding-bottom: 15px;
  border-bottom: 2px solid var(--light-gray);
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
}

.section-title i {
  margin-right: 10px;
  color: var(--primary);
  font-size: 1.2rem;
}

.form-group {
  margin-bottom: 25px;
}

.form-label {
  font-weight: 600;
  color: var(--dark);
  margin-bottom: 10px;
  display: flex;
  align-items: center;
  font-size: 1rem;
}

.form-label i {
  margin-right: 10px;
  color: var(--primary);
  width: 20px;
  text-align: center;
}

.form-control, .form-select {
  border-radius: 12px;
  padding: 14px 18px;
  border: 2px solid var(--light-gray);
  transition: all 0.3s ease;
  font-size: 1rem;
  background: var(--card-bg);
}

.form-control:focus, .form-select:focus {
  border-color: var(--primary);
  box-shadow: 0 0 0 0.25rem rgba(59, 130, 246, 0.15);
  background: var(--card-bg);
}

.btn-primary {
  background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
  border: none;
  border-radius: 12px;
  padding: 14px 30px;
  font-weight: 600;
  font-size: 1.1rem;
  transition: all 0.3s ease;
  width: 100%;
  box-shadow: 0 5px 15px rgba(59, 130, 246, 0.3);
}

.btn-primary:hover {
  transform: translateY(-3px);
  box-shadow: 0 8px 25px rgba(59, 130, 246, 0.4);
}

.blood-group-options {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(110px, 1fr));
  gap: 12px;
  margin-top: 10px;
}

.blood-group-option {
  border: 2px solid var(--light-gray);
  border-radius: 12px;
  padding: 16px 8px;
  text-align: center;
  cursor: pointer;
  transition: all 0.3s ease;
  font-weight: 600;
  background: var(--card-bg);
  position: relative;
  overflow: hidden;
}

.blood-group-option:hover {
  border-color: var(--primary);
  background: rgba(59, 130, 246, 0.05);
  transform: translateY(-2px);
}

.blood-group-option.selected {
  border-color: var(--primary);
  background: var(--primary);
  color: white;
  box-shadow: 0 5px 15px rgba(59, 130, 246, 0.3);
}

/* Requests Table */
.requests-section {
  background: var(--card-bg);
  border-radius: 20px;
  padding: 30px;
  box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
  margin-bottom: 30px;
  border: 1px solid var(--light-gray);
}

.table-container {
  overflow-x: auto;
  border-radius: 12px;
  box-shadow: 0 2px 15px rgba(0, 0, 0, 0.05);
  border: 1px solid var(--light-gray);
}

.table {
  margin-bottom: 0;
  border-collapse: separate;
  border-spacing: 0;
}

.table thead th {
  background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
  color: white;
  font-weight: 600;
  border: none;
  padding: 18px;
  text-align: center;
  position: sticky;
  top: 0;
  font-size: 1rem;
}

.table tbody td {
  padding: 18px;
  text-align: center;
  vertical-align: middle;
  border-bottom: 1px solid var(--light-gray);
  font-weight: 500;
}

.table tbody tr {
  transition: all 0.3s ease;
}

.table tbody tr:hover {
  background: rgba(59, 130, 246, 0.03);
  transform: translateY(-2px);
  box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
}

.status-badge {
  padding: 8px 16px;
  border-radius: 50px;
  font-size: 0.85rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.status-pending {
  background: rgba(245, 158, 11, 0.1);
  color: var(--warning);
  border: 1px solid rgba(245, 158, 11, 0.2);
}

.status-completed {
  background: rgba(16, 185, 129, 0.1);
  color: var(--success);
  border: 1px solid rgba(16, 185, 129, 0.2);
}

.status-cancelled {
  background: rgba(247, 37, 133, 0.1);
  color: var(--secondary);
  border: 1px solid rgba(247, 37, 133, 0.2);
}

.no-requests {
  text-align: center;
  padding: 50px 20px;
  color: var(--gray);
}

.no-requests i {
  font-size: 4rem;
  margin-bottom: 20px;
  color: var(--light-gray);
  opacity: 0.5;
}

.no-requests h4 {
  font-weight: 600;
  margin-bottom: 10px;
  color: var(--gray);
}

.no-requests p {
  font-size: 1.1rem;
}

/* Delete Button Styles */
.btn-delete {
  background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
  border: none;
  border-radius: 8px;
  padding: 8px 16px;
  color: white;
  font-weight: 500;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  font-size: 0.85rem;
}

.btn-delete:hover {
  background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
  color: white;
}

.delete-form {
  margin: 0;
  display: inline;
}

/* Quick Actions */
.quick-actions {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 25px;
  margin-bottom: 30px;
}

.action-card {
  background: var(--card-bg);
  border-radius: 16px;
  padding: 30px 25px;
  text-align: center;
  box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
  transition: all 0.3s ease;
  cursor: pointer;
  border: 1px solid var(--light-gray);
  position: relative;
  overflow: hidden;
}

.action-card:hover {
  transform: translateY(-8px);
  box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
  border-color: var(--primary);
}

.action-card::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: linear-gradient(135deg, rgba(59, 130, 246, 0.03) 0%, rgba(29, 78, 216, 0.03) 100%);
  opacity: 0;
  transition: opacity 0.3s;
}

.action-card:hover::before {
  opacity: 1;
}

.action-icon {
  width: 70px;
  height: 70px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 20px;
  font-size: 1.8rem;
  color: white;
  background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
  box-shadow: 0 5px 15px rgba(59, 130, 246, 0.3);
  position: relative;
  z-index: 1;
}

.action-card:nth-child(2) .action-icon {
  background: linear-gradient(135deg, var(--info) 0%, #0ea5e9 100%);
}

.action-card:nth-child(3) .action-icon {
  background: linear-gradient(135deg, var(--success) 0%, #22c55e 100%);
}

.action-card h4 {
  font-size: 1.1rem;
  font-weight: 600;
  margin-bottom: 8px;
  color: var(--dark);
  position: relative;
  z-index: 1;
}

.action-card p {
  font-size: 0.9rem;
  color: var(--gray);
  margin-bottom: 0;
  position: relative;
  z-index: 1;
}

/* Footer */
.footer {
  text-align: center;
  padding: 25px 0;
  color: var(--gray);
  font-size: 0.95rem;
  border-top: 1px solid var(--light-gray);
  margin-top: 40px;
  background: var(--card-bg);
  border-radius: 16px;
  box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
}

/* Toast Notifications */
.toast-container {
  position: fixed;
  top: 20px;
  right: 20px;
  z-index: 1055;
}

.toast {
  border-radius: 12px;
  box-shadow: 0 5px 20px rgba(0, 0, 0, 0.15);
  border: none;
  overflow: hidden;
  backdrop-filter: blur(10px);
}

.toast-header {
  background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
  color: white;
  border: none;
  font-weight: 600;
}

.toast-body {
  padding: 16px;
  font-weight: 500;
}

/* Loading Spinner */
.loading-spinner {
  display: none;
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(255, 255, 255, 0.9);
  z-index: 9999;
  justify-content: center;
  align-items: center;
  backdrop-filter: blur(5px);
}

.spinner-border {
  width: 3rem;
  height: 3rem;
  color: var(--primary);
}

/* Scroll to Top Button */
.scroll-to-top {
  position: fixed;
  bottom: 25px;
  right: 25px;
  width: 50px;
  height: 50px;
  border-radius: 50%;
  background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
  color: white;
  border: none;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.2rem;
  box-shadow: 0 5px 20px rgba(59, 130, 246, 0.4);
  transition: all 0.3s ease;
  z-index: 100;
  opacity: 0;
  transform: translateY(20px);
}

.scroll-to-top.show {
  opacity: 1;
  transform: translateY(0);
}

.scroll-to-top:hover {
  transform: translateY(-3px);
  box-shadow: 0 8px 25px rgba(59, 130, 246, 0.5);
}

/* Delete Confirmation Modal */
.modal-content {
  border-radius: 16px;
  border: none;
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
}

.modal-header {
  background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
  color: white;
  border-radius: 16px 16px 0 0;
  border: none;
  padding: 20px 25px;
}

.modal-title {
  font-weight: 600;
  display: flex;
  align-items: center;
  gap: 10px;
}

.modal-body {
  padding: 25px;
  font-size: 1.1rem;
}

.modal-footer {
  border: none;
  padding: 20px 25px;
  gap: 10px;
}

.btn-cancel {
  background: var(--light-gray);
  border: none;
  border-radius: 8px;
  padding: 10px 20px;
  font-weight: 500;
  transition: all 0.3s ease;
}

.btn-cancel:hover {
  background: #d1d5db;
  transform: translateY(-2px);
}

.btn-confirm-delete {
  background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
  border: none;
  border-radius: 8px;
  padding: 10px 20px;
  color: white;
  font-weight: 500;
  transition: all 0.3s ease;
}

.btn-confirm-delete:hover {
  background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
}

/* Responsive */
@media (max-width: 768px) {
  .request-stats {
    grid-template-columns: repeat(2, 1fr);
  }
  
  .quick-actions {
    grid-template-columns: 1fr;
  }
  
  .dashboard-header {
    flex-direction: column;
    align-items: flex-start;
  }
  
  .blood-group-options {
    grid-template-columns: repeat(3, 1fr);
  }
  
  .section-title {
    flex-direction: column;
    align-items: flex-start;
  }
  
  .section-title > div:last-child {
    margin-top: 10px;
  }
  
  .welcome-content h2 {
    font-size: 1.6rem;
  }
  
  .table thead th:nth-child(6),
  .table tbody td:nth-child(6) {
    display: none;
  }
}

@media (max-width: 576px) {
  .dashboard-header h1 {
    font-size: 1.8rem;
  }
  
  .navbar-brand span {
    display: none;
  }
  
  .request-stats {
    grid-template-columns: 1fr;
  }
  
  .blood-group-options {
    grid-template-columns: repeat(2, 1fr);
  }
  
  .table thead th,
  .table tbody td {
    padding: 12px 8px;
    font-size: 0.9rem;
  }
  
  .toast-container {
    right: 10px;
    left: 10px;
  }
  
  .scroll-to-top {
    bottom: 15px;
    right: 15px;
    width: 45px;
    height: 45px;
  }
}

/* Animation Classes */
.fade-in {
  animation: fadeIn 0.6s ease-in;
}

.slide-up {
  animation: slideUp 0.6s ease-out;
}

@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}

@keyframes slideUp {
  from { transform: translateY(30px); opacity: 0; }
  to { transform: translateY(0); opacity: 1; }
}

/* Pulse animation for important elements */
.pulse {
  animation: pulse 2s infinite;
}

@keyframes pulse {
  0% { transform: scale(1); }
  50% { transform: scale(1.05); }
  100% { transform: scale(1); }
}
</style>
</head>
<body>
<!-- Loading Spinner -->
<div class="loading-spinner" id="loadingSpinner">
  <div class="spinner-border" role="status">
    <span class="visually-hidden">Loading...</span>
  </div>
</div>

<!-- Toast Container -->
<div class="toast-container" id="toastContainer"></div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">
          <i class="fas fa-exclamation-triangle"></i>
          Confirm Deletion
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p>Are you sure you want to delete this blood request? This action cannot be undone.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-cancel" data-bs-dismiss="modal">Cancel</button>
        <form method="post" id="deleteForm">
          <input type="hidden" name="delete_request" value="1">
          <input type="hidden" name="request_id" id="requestId">
          <button type="submit" class="btn btn-confirm-delete">
            <i class="fas fa-trash me-1"></i> Delete Request
          </button>
        </form>
      </div>
    </div>
  </div>
</div>

<!-- Scroll to Top Button -->
<button class="scroll-to-top" id="scrollToTop">
  <i class="fas fa-arrow-up"></i>
</button>

<!-- Navigation -->
<nav class="navbar navbar-expand-lg navbar-dark">
  <div class="container">
    <a class="navbar-brand" href="#">
      <i class="fas fa-heartbeat"></i>
      <span>LifeStream Hospital</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item">
          <a class="nav-link active" href="#"><i class="fas fa-tachometer-alt me-1"></i> Dashboard</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="hospital_request_history.php"><i class="fas fa-history me-1"></i> Request History</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="hospital_settings.php"><i class="fas fa-cog me-1"></i> Settings</a>
        </li>
        <li class="nav-item">
          <div class="user-info">
            <i class="fas fa-hospital-user"></i>
            <span>Hello, <?php echo $hospital_name; ?></span>
          </div>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt me-1"></i> Logout</a>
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
        <h1>Hospital Dashboard</h1>
        <p>Manage blood requests and track donor responses</p>
      </div>
    </div>

    <!-- Welcome Card -->
    <div class="welcome-card slide-up">
      <div class="welcome-content">
        <h2>Welcome, <?php echo $hospital_name; ?>!</h2>
        <p>Access our network of blood donors to fulfill your blood requirements efficiently.</p>
        <div class="welcome-badges">
          <span class="welcome-badge"><i class="fas fa-shield-alt"></i> Verified Hospital</span>
          <span class="welcome-badge"><i class="fas fa-bolt"></i> Quick Response</span>
          <span class="welcome-badge"><i class="fas fa-users"></i> Networked Donors</span>
          <span class="welcome-badge"><i class="fas fa-clock"></i> 24/7 Support</span>
        </div>
      </div>
    </div>

    <!-- Request Stats -->
    <div class="request-stats">
      <div class="stat-card fade-in" data-delay="0">
        <div class="stat-icon">
          <i class="fas fa-hand-holding-heart"></i>
        </div>
        <div class="stat-number">
          <?php 
          $total_requests = $conn->query("SELECT COUNT(*) as count FROM requests WHERE hospital_id = $hospital_id")->fetch_assoc()['count'];
          echo $total_requests;
          ?>
        </div>
        <div class="stat-label">Total Requests</div>
      </div>
      
      <div class="stat-card fade-in" data-delay="100">
        <div class="stat-icon">
          <i class="fas fa-clock"></i>
        </div>
        <div class="stat-number">
          <?php 
          $pending_requests = $conn->query("SELECT COUNT(*) as count FROM requests WHERE hospital_id = $hospital_id AND status = 'pending'")->fetch_assoc()['count'];
          echo $pending_requests;
          ?>
        </div>
        <div class="stat-label">Pending</div>
      </div>
      
      <div class="stat-card fade-in" data-delay="200">
        <div class="stat-icon">
          <i class="fas fa-check-circle"></i>
        </div>
        <div class="stat-number">
          <?php 
          $completed_requests = $conn->query("SELECT COUNT(*) as count FROM requests WHERE hospital_id = $hospital_id AND status = 'completed'")->fetch_assoc()['count'];
          echo $completed_requests;
          ?>
        </div>
        <div class="stat-label">Completed</div>
      </div>
      
      <div class="stat-card fade-in" data-delay="300">
        <div class="stat-icon">
          <i class="fas fa-user-friends"></i>
        </div>
        <div class="stat-number">
          <?php 
          $unique_donors = $conn->query("SELECT COUNT(DISTINCT donor_id) as count FROM requests WHERE hospital_id = $hospital_id AND donor_id IS NOT NULL")->fetch_assoc()['count'];
          echo $unique_donors;
          ?>
        </div>
        <div class="stat-label">Donors Helped</div>
      </div>
    </div>

    <!-- Quick Actions -->
    <div class="quick-actions">
      <div class="action-card slide-up" data-delay="0">
        <div class="action-icon">
          <i class="fas fa-search"></i>
        </div>
        <h4>Find Donors</h4>
        <p>Search for available blood donors</p>
      </div>
      
      <div class="action-card slide-up" data-delay="100">
        <div class="action-icon">
          <i class="fas fa-chart-line"></i>
        </div>
        <h4>Analytics</h4>
        <p>View request statistics and trends</p>
      </div>
      
      <div class="action-card slide-up" data-delay="200">
        <div class="action-icon">
          <i class="fas fa-bell"></i>
        </div>
        <h4>Notifications</h4>
        <p>Manage alerts and reminders</p>
      </div>
    </div>

    <!-- New Request Form -->
    <div class="new-request-section slide-up">
      <h3 class="section-title">
        <div>
          <i class="fas fa-plus-circle"></i> Post New Blood Request
        </div>
        <div class="text-muted" style="font-size: 0.9rem;">
          <i class="fas fa-info-circle me-1"></i> Fill in the details below
        </div>
      </h3>
      <form method="post" id="requestForm">
        <div class="row">
          <div class="col-md-6">
            <div class="form-group">
              <label class="form-label">
                <i class="fas fa-tint"></i> Blood Group
              </label>
              <div class="blood-group-options">
                <div class="blood-group-option" data-value="A+">A+</div>
                <div class="blood-group-option" data-value="A-">A-</div>
                <div class="blood-group-option" data-value="B+">B+</div>
                <div class="blood-group-option" data-value="B-">B-</div>
                <div class="blood-group-option" data-value="O+">O+</div>
                <div class="blood-group-option" data-value="O-">O-</div>
                <div class="blood-group-option" data-value="AB+">AB+</div>
                <div class="blood-group-option" data-value="AB-">AB-</div>
                <div class="blood-group-option" data-value="A1+">A1+</div>
                <div class="blood-group-option" data-value="A2+">A2+</div>
                <div class="blood-group-option" data-value="A1-">A1-</div>
                <div class="blood-group-option" data-value="A2-">A2-</div>
                <div class="blood-group-option" data-value="A1B+">A1B+</div>
                <div class="blood-group-option" data-value="A2B+">A2B+</div>
                <div class="blood-group-option" data-value="A1B-">A1B-</div>
                <div class="blood-group-option" data-value="BOMBAY">BOMBAY BLOOD</div>
              </div>
              <input type="hidden" name="blood_group" id="blood_group" required>
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group">
              <label for="units" class="form-label">
                <i class="fas fa-flask"></i> Units Required
              </label>
              <input type="number" name="units" id="units" class="form-control" placeholder="Enter number of units" min="1" max="10" required>
              <small class="form-text text-muted">Typically 1 unit = 450ml of blood</small>
            </div>
          </div>
        </div>
        <button type="submit" class="btn btn-primary">
          <i class="fas fa-paper-plane me-2"></i> Submit Blood Request
        </button>
      </form>
    </div>

    <!-- Blood Requests -->
    <div class="requests-section slide-up">
      <div class="section-title">
        <div>
          <i class="fas fa-list-alt"></i> My Blood Requests
        </div>
        <div class="text-muted" style="font-size: 0.9rem;">
          <i class="fas fa-info-circle me-1"></i> Track your blood request status
        </div>
      </div>
      
      <div class="table-container">
        <table class="table">
          <thead>
            <tr>
              <th>Request ID</th>
              <th>Donor</th>
              <th>Blood Group</th>
              <th>Units</th>
              <th>Date</th>
              <th>Status</th>
              <th>Action</th>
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
                <td><strong><?php echo $row['id']; ?></strong></td>
                <td>
                  <?php if($row['donor_name']): ?>
                    <div class="d-flex align-items-center justify-content-center">
                      <i class="fas fa-user me-2 text-primary"></i>
                      <?php echo $row['donor_name']; ?>
                    </div>
                  <?php else: ?>
                    <span class="text-muted">Awaiting donor</span>
                  <?php endif; ?>
                </td>
                <td>
                  <span class="badge bg-danger" style="background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%)!important;"><?php echo $row['blood_group']; ?></span>
                </td>
                <td><?php echo $row['units']; ?> unit(s)</td>
                <td><?php echo date('M j, Y', strtotime($row['created_at'] ?? 'now')); ?></td>
                <td>
                  <span class="status-badge <?php echo $status_class; ?>">
                    <?php echo ucfirst($row['status']); ?>
                  </span>
                </td>
                <td>
                  <button type="button" class="btn btn-delete" data-bs-toggle="modal" data-bs-target="#deleteModal" data-request-id="<?php echo $row['id']; ?>">
                    <i class="fas fa-trash"></i> Delete
                  </button>
                </td>
              </tr>
            <?php endwhile; else: ?>
              <tr>
                <td colspan="7">
                  <div class="no-requests">
                    <i class="fas fa-inbox"></i>
                    <h4>No requests yet</h4>
                    <p>You haven't posted any blood requests yet.</p>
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
      <p>&copy; 2023 LifeStream Blood Bank Management System. Partnering to save lives.</p>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Add interactive animations
document.addEventListener('DOMContentLoaded', function() {
  // Show loading spinner on page load
  const loadingSpinner = document.getElementById('loadingSpinner');
  loadingSpinner.style.display = 'flex';
  
  setTimeout(() => {
    loadingSpinner.style.display = 'none';
  }, 800);
  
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

  // Blood group selection
  const bloodGroupOptions = document.querySelectorAll('.blood-group-option');
  const bloodGroupInput = document.getElementById('blood_group');
  
  bloodGroupOptions.forEach(option => {
    option.addEventListener('click', function() {
      bloodGroupOptions.forEach(opt => opt.classList.remove('selected'));
      this.classList.add('selected');
      bloodGroupInput.value = this.getAttribute('data-value');
      
      // Show toast notification
      showToast(`Blood group ${this.textContent} selected`, 'success');
    });
  });

  // Form validation
  const requestForm = document.getElementById('requestForm');
  requestForm.addEventListener('submit', function(e) {
    if (!bloodGroupInput.value) {
      e.preventDefault();
      showToast('Please select a blood group', 'error');
      return;
    }
    
    const units = document.getElementById('units').value;
    if (!units || units < 1) {
      e.preventDefault();
      showToast('Please enter a valid number of units', 'error');
      return;
    }
    
    // Show loading state
    const submitBtn = this.querySelector('button[type="submit"]');
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Submitting...';
    submitBtn.disabled = true;
    
    // Show success toast after a short delay
    setTimeout(() => {
      showToast('Blood request submitted successfully!', 'success');
    }, 1000);
  });

  // Add click functionality to action cards
  const actionCards = document.querySelectorAll('.action-card');
  actionCards[0].addEventListener('click', function() {
    showToast('Redirecting to Find Donors...', 'info');
    setTimeout(() => {
      window.location.href = 'find_donors.php';
    }, 1000);
  });
  
  actionCards[1].addEventListener('click', function() {
    showToast('Redirecting to Analytics...', 'info');
    setTimeout(() => {
      window.location.href = 'analytics.php';
    }, 1000);
  });
  
  actionCards[2].addEventListener('click', function() {
    showToast('Redirecting to Notifications...', 'info');
    setTimeout(() => {
      window.location.href = 'notifications.php';
    }, 1000);
  });

  // Add click functionality to stat cards
  const statCards = document.querySelectorAll('.stat-card');
  statCards.forEach(card => {
    card.addEventListener('click', function() {
      const label = this.querySelector('.stat-label').textContent;
      showToast(`Viewing details for: ${label}`, 'info');
    });
  });

  // Add animation to table rows
  const tableRows = document.querySelectorAll('.table tbody tr');
  tableRows.forEach((row, index) => {
    row.style.opacity = '0';
    row.style.transform = 'translateY(10px)';
    
    setTimeout(() => {
      row.style.transition = 'all 0.5s ease';
      row.style.opacity = '1';
      row.style.transform = 'translateY(0)';
    }, index * 100);
  });

  // Stagger animations for cards with delay attributes
  const animatedCards = document.querySelectorAll('.fade-in, .slide-up');
  animatedCards.forEach(card => {
    const delay = card.getAttribute('data-delay') || 0;
    card.style.animationDelay = `${delay}ms`;
  });

  // Delete modal functionality
  const deleteModal = document.getElementById('deleteModal');
  const requestIdInput = document.getElementById('requestId');
  
  if (deleteModal) {
    deleteModal.addEventListener('show.bs.modal', function(event) {
      const button = event.relatedTarget;
      const requestId = button.getAttribute('data-request-id');
      requestIdInput.value = requestId;
    });
  }

  // Toast notification function
  function showToast(message, type = 'info') {
    const toastContainer = document.getElementById('toastContainer');
    const toastId = 'toast-' + Date.now();
    
    const icons = {
      success: 'check-circle',
      error: 'exclamation-triangle',
      info: 'info-circle',
      warning: 'exclamation-circle'
    };
    
    const toastHtml = `
      <div class="toast" id="${toastId}" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="toast-header">
          <i class="fas fa-${icons[type] || 'info-circle'} me-2"></i>
          <strong class="me-auto">${type.charAt(0).toUpperCase() + type.slice(1)}</strong>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
        <div class="toast-body">
          ${message}
        </div>
      </div>
    `;
    
    toastContainer.insertAdjacentHTML('beforeend', toastHtml);
    
    const toastElement = document.getElementById(toastId);
    const toast = new bootstrap.Toast(toastElement, { delay: 4000 });
    toast.show();
    
    // Remove toast from DOM after it's hidden
    toastElement.addEventListener('hidden.bs.toast', () => {
      toastElement.remove();
    });
  }

  // Scroll to top functionality
  const scrollToTopBtn = document.getElementById('scrollToTop');
  
  window.addEventListener('scroll', () => {
    if (window.pageYOffset > 300) {
      scrollToTopBtn.classList.add('show');
    } else {
      scrollToTopBtn.classList.remove('show');
    }
  });
  
  scrollToTopBtn.addEventListener('click', () => {
    window.scrollTo({ top: 0, behavior: 'smooth' });
  });

  // Add keyboard shortcuts
  document.addEventListener('keydown', function(e) {
    // Ctrl + N for new request
    if (e.ctrlKey && e.key === 'n') {
      e.preventDefault();
      document.getElementById('requestForm').scrollIntoView({ behavior: 'smooth' });
      showToast('Navigated to New Request form', 'info');
    }
    
    // Ctrl + R for refresh
    if (e.ctrlKey && e.key === 'r') {
      e.preventDefault();
      showToast('Refreshing data...', 'info');
      setTimeout(() => {
        window.location.reload();
      }, 500);
    }
  });

  // Add offline detection
  window.addEventListener('online', () => {
    showToast('Connection restored', 'success');
  });
  
  window.addEventListener('offline', () => {
    showToast('You are currently offline', 'error');
  });

  // Add pulse animation to important elements
  const importantElements = document.querySelectorAll('.stat-card:first-child, .action-card:first-child');
  importantElements.forEach(el => {
    el.classList.add('pulse');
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