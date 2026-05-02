<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['donor_id'])) {
    header('Location: donor_login.php');
    exit;
}

$donor_id = (int)$_SESSION['donor_id'];
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ===== Update Profile =====
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['name'])) {
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $blood_group = strtoupper(trim($_POST['blood_group'] ?? ''));

    if ($name && filter_var($email, FILTER_VALIDATE_EMAIL) && $phone && $city && $blood_group) {
        // Check for duplicate email
        $check = $conn->prepare('SELECT id FROM donors WHERE email = ? AND id != ?');
        $check->bind_param('si', $email, $donor_id);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {
            $error = 'Email already in use by another account.';
        } else {
            $upd = $conn->prepare('UPDATE donors SET name=?, blood_group=?, phone=?, email=?, city=? WHERE id=?');
            $upd->bind_param('sssssi', $name, $blood_group, $phone, $email, $city, $donor_id);
            if ($upd->execute()) {
                $success = $upd->affected_rows > 0 ? 'Profile updated successfully.' : 'No changes made.';
                $_SESSION['donor_name'] = $name;
            } else {
                $error = 'Update failed: ' . $upd->error;
            }
            $upd->close();
        }
        $check->close();
    } else {
        $error = 'Please fill all fields correctly.';
    }
}


    // ===== Change Password =====
    if (isset($_POST['current_password'])) {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (!$current_password || !$new_password || !$confirm_password) {
            $error = 'Please fill in all password fields.';
        } elseif ($new_password !== $confirm_password) {
            $error = 'New passwords do not match.';
        } elseif (strlen($new_password) < 8) {
            $error = 'New password must be at least 8 characters long.';
        } else {
            // Fetch current hashed password
            $q = $conn->prepare('SELECT password FROM donors WHERE id=?');
            $q->bind_param('i', $donor_id);
            $q->execute();
            $res = $q->get_result();

            if ($res && $res->num_rows === 1) {
                $row = $res->fetch_assoc();

                if (password_verify($current_password, $row['password'])) {
                    // Only update if new password is different
                    if (!password_verify($new_password, $row['password'])) {
                        $hash = password_hash($new_password, PASSWORD_DEFAULT);
                        $upd = $conn->prepare('UPDATE donors SET password=? WHERE id=?');
                        $upd->bind_param('si', $hash, $donor_id);

                        if ($upd->execute()) {
                            $success = $upd->affected_rows > 0 ? 'Password changed successfully.' : 'New password is same as current password.';
                        } else {
                            $error = 'Error changing password: ' . $upd->error;
                        }
                        $upd->close();
                    } else {
                        $error = 'New password cannot be same as current password.';
                    }
                } else {
                    $error = 'Current password is incorrect.';
                }
            } else {
                $error = 'User not found.';
            }
            $q->close();
        }
    }
}

// Fetch current donor data AFTER processing POST (to show updated values)
$q = $conn->prepare('SELECT name, email, phone, city, blood_group FROM donors WHERE id=?');
$q->bind_param('i', $donor_id);
$q->execute();
$donor = $q->get_result()->fetch_assoc();
$donor_name = htmlspecialchars($donor['name'] ?? 'Donor');
?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>LifeStream - Donor Profile</title>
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

/* Content Grid */
.content-grid {
  display: grid;
  grid-template-columns: 1fr 400px;
  gap: 2rem;
  margin-bottom: 2rem;
}

@media (max-width: 992px) {
  .content-grid {
    grid-template-columns: 1fr;
  }
}

/* Cards */
.profile-card {
  background: white;
  border-radius: var(--radius-lg);
  padding: 2rem;
  box-shadow: var(--shadow);
  border: 1px solid var(--border);
  transition: var(--transition);
  position: relative;
  overflow: hidden;
}

.profile-card::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 4px;
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
}

.profile-card:hover {
  transform: translateY(-2px);
  box-shadow: var(--shadow-lg);
}

.card-header-custom {
  background: transparent !important;
  border-bottom: 2px solid var(--border);
  padding: 0 0 1rem 0;
  margin-bottom: 1.5rem;
}

.card-title {
  font-weight: 600;
  color: var(--dark);
  font-size: 1.25rem;
  display: flex;
  align-items: center;
  gap: 12px;
  margin: 0;
}

.card-title i {
  color: var(--primary);
  background: var(--primary-light);
  padding: 8px;
  border-radius: 8px;
}

/* Form Styles */
.form-group {
  margin-bottom: 1.5rem;
}

.form-label {
  font-weight: 600;
  color: var(--dark);
  margin-bottom: 0.5rem;
  display: flex;
  align-items: center;
  font-size: 0.95rem;
}

.form-label i {
  margin-right: 8px;
  color: var(--primary);
  width: 20px;
  text-align: center;
}

.form-control, .form-select {
  border-radius: 8px;
  padding: 12px 16px;
  border: 2px solid var(--border);
  transition: var(--transition);
  font-size: 1rem;
  font-weight: 400;
}

.form-control:focus, .form-select:focus {
  border-color: var(--primary);
  box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.1);
}

.form-control:read-only {
  background-color: var(--light);
  border-color: var(--border);
  color: var(--gray);
}

/* Buttons */
.btn {
  border-radius: 8px;
  padding: 12px 24px;
  font-weight: 600;
  font-size: 1rem;
  transition: var(--transition);
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  border: none;
}

.btn-primary {
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
  box-shadow: var(--shadow);
}

.btn-primary:hover {
  transform: translateY(-2px);
  box-shadow: var(--shadow-lg);
  background: linear-gradient(135deg, var(--primary-dark), var(--primary));
}

.btn-danger {
  background: linear-gradient(135deg, var(--secondary), #1d4ed8);
  box-shadow: var(--shadow);
}

.btn-danger:hover {
  transform: translateY(-2px);
  box-shadow: var(--shadow-lg);
  background: linear-gradient(135deg, #1d4ed8, var(--secondary));
}

/* Alerts */
.alert {
  border-radius: var(--radius);
  border: none;
  padding: 1rem 1.5rem;
  margin-bottom: 1.5rem;
  border-left: 4px solid;
  display: flex;
  align-items: center;
  gap: 12px;
  box-shadow: var(--shadow);
}

.alert-success {
  background: var(--success-light);
  color: var(--success);
  border-left-color: var(--success);
}

.alert-danger {
  background: var(--primary-light);
  color: var(--primary);
  border-left-color: var(--primary);
}

/* Account Info */
.account-info {
  background: var(--light);
  border-radius: var(--radius);
  padding: 1.5rem;
  border: 1px solid var(--border);
}

.info-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.75rem 0;
  border-bottom: 1px solid var(--border);
}

.info-item:last-child {
  border-bottom: none;
}

.info-label {
  font-weight: 600;
  color: var(--dark-light);
  font-size: 0.9rem;
  display: flex;
  align-items: center;
  gap: 8px;
}

.info-value {
  font-weight: 500;
  color: var(--dark);
  font-size: 0.95rem;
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

/* Password Toggle */
.password-toggle {
  position: absolute;
  right: 12px;
  top: 50%;
  transform: translateY(-50%);
  background: none;
  border: none;
  color: var(--gray);
  cursor: pointer;
  padding: 4px;
}

.password-toggle:hover {
  color: var(--dark);
}

.input-group {
  position: relative;
}

.input-group .form-control {
  padding-right: 45px;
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
  
  .profile-card {
    padding: 1.5rem;
  }
}

@media (max-width: 576px) {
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
          <a class="nav-link" href="donor_donation_history.php">
            <i class="fas fa-history me-2"></i>Donation History
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link active" href="#">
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
        <h1>Donor Profile</h1>
        <p>Manage your personal information and account settings</p>
      </div>
    </div>

    <!-- Alerts -->
    <?php if ($success): ?>
      <div class="alert alert-success fade-in">
        <i class="fas fa-check-circle fa-lg"></i>
        <div><?php echo htmlspecialchars($success); ?></div>
      </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
      <div class="alert alert-danger fade-in">
        <i class="fas fa-exclamation-circle fa-lg"></i>
        <div><?php echo htmlspecialchars($error); ?></div>
      </div>
    <?php endif; ?>

    <!-- Content Grid -->
    <div class="content-grid">
      <!-- Left Column - Profile Information -->
      <div class="profile-card fade-in">
        <div class="card-header-custom">
          <h3 class="card-title">
            <i class="fas fa-user-edit"></i>Profile Information
          </h3>
        </div>
        
        <form method="post">
          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label for="name" class="form-label">
                  <i class="fas fa-user"></i>Full Name
                </label>
                <input type="text" name="name" id="name" class="form-control" 
                       value="<?php echo htmlspecialchars($donor['name'] ?? ''); ?>" required>
              </div>
            </div>
            
            <div class="col-md-6">
              <div class="form-group">
                <label for="email" class="form-label">
                  <i class="fas fa-envelope"></i>Email Address
                </label>
                <input type="email" name="email" id="email" class="form-control" 
                       value="<?php echo htmlspecialchars($donor['email'] ?? ''); ?>" required>
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label for="phone" class="form-label">
                  <i class="fas fa-phone"></i>Phone Number
                </label>
                <input type="tel" name="phone" id="phone" class="form-control" 
                       value="<?php echo htmlspecialchars($donor['phone'] ?? ''); ?>" required>
              </div>
            </div>
            
            <div class="col-md-6">
              <div class="form-group">
                <label for="city" class="form-label">
                  <i class="fas fa-map-marker-alt"></i>City
                </label>
                <input type="text" name="city" id="city" class="form-control" 
                       value="<?php echo htmlspecialchars($donor['city'] ?? ''); ?>" required>
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label for="blood_group" class="form-label">
                  <i class="fas fa-tint"></i>Blood Group
                </label>
                <select class="form-select" name="blood_group" required>
                  <?php 
                  $bg = $donor['blood_group'] ?? ''; 
                  $opts = ['A+','A-','B+','B-','O+','O-','AB+','AB-']; 
                  foreach($opts as $o){ 
                    $sel = $bg === $o ? 'selected' : ''; 
                    echo "<option value='$o' $sel>$o</option>"; 
                  } 
                  ?>
                </select>
              </div>
            </div>
          </div>
          
          <button type="submit" name="update_profile" class="btn btn-primary">
            <i class="fas fa-save"></i>Save Profile Changes
          </button>
        </form>
      </div>

      <!-- Right Column - Password & Account Info -->
      <div>
        <!-- Change Password Card -->
        <div class="profile-card fade-in" style="animation-delay: 0.1s;">
          <div class="card-header-custom">
            <h3 class="card-title">
              <i class="fas fa-lock"></i>Change Password
            </h3>
          </div>
          
          <form method="post">
            <div class="form-group">
              <label for="current_password" class="form-label">
                <i class="fas fa-key"></i>Current Password
              </label>
              <div class="input-group">
                <input type="password" name="current_password" id="current_password" class="form-control" required>
                <button type="button" class="password-toggle" onclick="togglePassword('current_password')">
                  <i class="fas fa-eye"></i>
                </button>
              </div>
            </div>
            
            <div class="form-group">
              <label for="new_password" class="form-label">
                <i class="fas fa-lock"></i>New Password
              </label>
              <div class="input-group">
                <input type="password" name="new_password" id="new_password" class="form-control" minlength="8" required>
                <button type="button" class="password-toggle" onclick="togglePassword('new_password')">
                  <i class="fas fa-eye"></i>
                </button>
              </div>
              <small class="form-text text-muted">Password must be at least 8 characters long</small>
            </div>
            
            <div class="form-group">
              <label for="confirm_password" class="form-label">
                <i class="fas fa-lock"></i>Confirm New Password
              </label>
              <div class="input-group">
                <input type="password" name="confirm_password" id="confirm_password" class="form-control" minlength="8" required>
                <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')">
                  <i class="fas fa-eye"></i>
                </button>
              </div>
            </div>
            
            <button type="submit" name="change_password" class="btn btn-danger w-100">
              <i class="fas fa-shield-alt"></i>Update Password
            </button>
          </form>
        </div>

        <!-- Account Info Card -->
        <div class="profile-card fade-in" style="animation-delay: 0.2s;">
          <div class="card-header-custom">
            <h3 class="card-title">
              <i class="fas fa-info-circle"></i>Account Information
            </h3>
          </div>
          
          <div class="account-info">
            <div class="info-item">
              <span class="info-label">
                <i class="fas fa-user"></i>Donor Name
              </span>
              <span class="info-value"><?php echo $donor_name; ?></span>
            </div>
            
            <div class="info-item">
              <span class="info-label">
                <i class="fas fa-tint"></i>Blood Group
              </span>
              <span class="blood-group-badge"><?php echo htmlspecialchars($donor['blood_group'] ?? 'N/A'); ?></span>
            </div>
            
            <div class="info-item">
              <span class="info-label">
                <i class="fas fa-map-marker-alt"></i>City
              </span>
              <span class="info-value"><?php echo htmlspecialchars($donor['city'] ?? 'N/A'); ?></span>
            </div>
            
            <div class="info-item">
              <span class="info-label">
                <i class="fas fa-shield-alt"></i>Account Status
              </span>
              <span class="info-value" style="color: var(--success);">Active</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Footer -->
    <div class="footer">
      <p>&copy; 2023 LifeStream Blood Bank Management System. Your commitment saves lives.</p>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Password visibility toggle
function togglePassword(inputId) {
  const input = document.getElementById(inputId);
  const icon = input.parentNode.querySelector('.password-toggle i');
  
  if (input.type === 'password') {
    input.type = 'text';
    icon.className = 'fas fa-eye-slash';
  } else {
    input.type = 'password';
    icon.className = 'fas fa-eye';
  }
}

// Form validation and loading states
document.addEventListener('DOMContentLoaded', function() {
  // Password confirmation validation
  const newPassword = document.getElementById('new_password');
  const confirmPassword = document.getElementById('confirm_password');
  
  function validatePassword() {
    if (newPassword.value !== confirmPassword.value) {
      confirmPassword.setCustomValidity("Passwords don't match");
    } else {
      confirmPassword.setCustomValidity('');
    }
  }
  
  newPassword.addEventListener('change', validatePassword);
  confirmPassword.addEventListener('keyup', validatePassword);
  
  // Form submission loading states
  const forms = document.querySelectorAll('form');
  forms.forEach(form => {
    form.addEventListener('submit', function(e) {
      const submitBtn = this.querySelector('button[type="submit"]');
      const originalText = submitBtn.innerHTML;
      
      submitBtn.innerHTML = '<div class="loading"></div> Processing...';
      submitBtn.disabled = true;
      
      // Re-enable after 5 seconds in case of error
      setTimeout(() => {
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
      }, 5000);
    });
  });
  
  // Add subtle animations to cards
  const cards = document.querySelectorAll('.profile-card');
  cards.forEach((card, index) => {
    card.style.opacity = '0';
    card.style.transform = 'translateY(20px)';
    
    setTimeout(() => {
      card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
      card.style.opacity = '1';
      card.style.transform = 'translateY(0)';
    }, index * 100);
  });
  // Auto-hide success/error alerts after 5 seconds
const alerts = document.querySelectorAll('.alert');
alerts.forEach(alert => {
  setTimeout(() => {
    alert.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
    alert.style.opacity = '0';
    alert.style.transform = 'translateY(-20px)';
    setTimeout(() => alert.remove(), 500); // remove from page
  }, 5000); // 5 seconds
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