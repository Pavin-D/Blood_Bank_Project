<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['hospital_id'])) {
    header('Location: hospital_login.php');
    exit;
}

$hospital_id = (int)$_SESSION['hospital_id'];
$hospital_name = htmlspecialchars($_SESSION['hospital_name'] ?? 'Hospital');

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ===== Update Profile =====
    if (isset($_POST['name'])) {
        $name = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');

        if ($name && filter_var($email, FILTER_VALIDATE_EMAIL) && $phone) {
            // Check for duplicate email
            $check = $conn->prepare('SELECT id FROM hospitals WHERE email = ? AND id != ?');
            $check->bind_param('si', $email, $hospital_id);
            $check->execute();
            $result = $check->get_result();

            if ($result->num_rows > 0) {
                $error = 'Email already in use by another hospital.';
            } else {
                $upd = $conn->prepare('UPDATE hospitals SET name=?, email=?, phone=?, address=? WHERE id=?');
                $upd->bind_param('ssssi', $name, $email, $phone, $address, $hospital_id);

                if ($upd->execute()) {
                    $success = $upd->affected_rows > 0 ? 'Profile updated successfully.' : 'No changes made.';
                    $_SESSION['hospital_name'] = $name;
                } else {
                    $error = 'Update failed: ' . $upd->error;
                }
                $upd->close();
            }
            $check->close();
        } else {
            $error = 'Please fill all required fields correctly.';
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
            $q = $conn->prepare('SELECT password FROM hospitals WHERE id=?');
            $q->bind_param('i', $hospital_id);
            $q->execute();
            $res = $q->get_result();

            if ($res && $res->num_rows === 1) {
                $row = $res->fetch_assoc();

                if (password_verify($current_password, $row['password'])) {
                    // Only update if new password is different
                    if (!password_verify($new_password, $row['password'])) {
                        $hash = password_hash($new_password, PASSWORD_DEFAULT);
                        $upd = $conn->prepare('UPDATE hospitals SET password=? WHERE id=?');
                        $upd->bind_param('si', $hash, $hospital_id);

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
                $error = 'Hospital not found.';
            }
            $q->close();
        }
    }
}

// Fetch current hospital data AFTER processing POST (to show updated values)
$q = $conn->prepare('SELECT * FROM hospitals WHERE id=?');
$q->bind_param('i', $hospital_id);
$q->execute();
$hospital = $q->get_result()->fetch_assoc();
$hospital_name = htmlspecialchars($hospital['name'] ?? 'Hospital');
?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>LifeStream - Hospital Settings</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root {
  --primary: #2563eb;
  --primary-dark: #1d4ed8;
  --primary-light: #dbeafe;
  --secondary: #dc2626;
  --secondary-light: #fef2f2;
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
  background: linear-gradient(135deg, #f0f4ff 0%, #f8fafc 100%);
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
  -webkit-back-ground-clip: text;
  -webkit-text-fill-color: transparent;
}

.dashboard-header p {
  color: var(--gray);
  font-size: 1.125rem;
  margin-bottom: 0;
  font-weight: 400;
}

/* Settings Grid */
.settings-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
  gap: 2rem;
  margin-bottom: 2rem;
}

.settings-card {
  background: white;
  border-radius: var(--radius-lg);
  padding: 2rem;
  box-shadow: var(--shadow);
  border: 1px solid var(--border);
  transition: var(--transition);
  position: relative;
  overflow: hidden;
}

.settings-card::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 4px;
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
}

.settings-card:hover {
  transform: translateY(-4px);
  box-shadow: var(--shadow-xl);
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

.form-control {
  border-radius: 8px;
  padding: 12px 16px;
  border: 2px solid var(--border);
  transition: var(--transition);
  font-size: 1rem;
  font-weight: 400;
}

.form-control:focus {
  border-color: var(--primary);
  box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
}

.form-control:read-only {
  background-color: var(--light);
  border-color: var(--border);
  color: var(--gray);
}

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
}

.btn-primary {
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
  border: none;
  box-shadow: var(--shadow);
}

.btn-primary:hover {
  transform: translateY(-2px);
  box-shadow: var(--shadow-lg);
  background: linear-gradient(135deg, var(--primary-dark), var(--primary));
}

.btn-danger {
  background: linear-gradient(135deg, var(--secondary), #b91c1c);
  border: none;
  box-shadow: var(--shadow);
}

.btn-danger:hover {
  transform: translateY(-2px);
  box-shadow: var(--shadow-lg);
  background: linear-gradient(135deg, #b91c1c, var(--secondary));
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
  background: var(--secondary-light);
  color: var(--secondary);
  border-left-color: var(--secondary);
}

/* Account Info Card */
.account-info-card {
  background: white;
  border-radius: var(--radius-lg);
  padding: 2rem;
  box-shadow: var(--shadow);
  border: 1px solid var(--border);
}

.info-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 1.5rem;
}

.info-item {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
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
  font-size: 1rem;
  padding: 8px 12px;
  background: var(--light);
  border-radius: 6px;
  border: 1px solid var(--border);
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

/* Password Strength Indicator */
.password-strength {
  height: 4px;
  background: var(--border);
  border-radius: 2px;
  margin-top: 4px;
  overflow: hidden;
}

.strength-weak { width: 33%; background: #ef4444; }
.strength-medium { width: 66%; background: #f59e0b; }
.strength-strong { width: 100%; background: #10b981; }

/* Responsive */
@media (max-width: 768px) {
  .settings-grid {
    grid-template-columns: 1fr;
  }
  
  .dashboard-header {
    flex-direction: column;
    align-items: flex-start;
  }
  
  .dashboard-header h1 {
    font-size: 1.875rem;
  }
  
  .settings-card {
    padding: 1.5rem;
  }
}

@media (max-width: 576px) {
  .navbar-brand span {
    display: none;
  }
  
  .user-info span {
    display: none;
  }
  
  .settings-grid {
    grid-template-columns: 1fr;
  }
  
  .info-grid {
    grid-template-columns: 1fr;
  }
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

/* Input Groups */
.input-group {
  position: relative;
}

.input-group .form-control {
  padding-right: 45px;
}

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
          <a class="nav-link" href="hospital_dashboard.php">
            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="hospital_request_history.php">
            <i class="fas fa-history me-2"></i>Request History
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link active" href="#">
            <i class="fas fa-cog me-2"></i>Settings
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
    <div class="dashboard-header">
      <div>
        <h1 style="background-color:white;">Hospital Settings</h1>
        <p>Manage your hospital profile and security preferences</p>
      </div>
    </div>

    <!-- Alerts -->
    <?php if ($success): ?>
      <div class="alert alert-success">
        <i class="fas fa-check-circle fa-lg"></i>
        <div><?php echo $success; ?></div>
      </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
      <div class="alert alert-danger">
        <i class="fas fa-exclamation-circle fa-lg"></i>
        <div><?php echo $error; ?></div>
      </div>
    <?php endif; ?>

    <!-- Settings Cards -->
    <div class="settings-grid">
      <!-- Profile Settings -->
      <div class="settings-card">
        <h3 class="section-title">
          <i class="fas fa-user-edit"></i>Profile Information
        </h3>
        <form method="post">
          <div class="form-group">
            <label for="name" class="form-label">
              <i class="fas fa-hospital"></i>Hospital Name
            </label>
            <input type="text" name="name" id="name" class="form-control" 
                   value="<?php echo htmlspecialchars($hospital['name'] ?? ''); ?>" required>
          </div>
          
          <div class="form-group">
            <label for="email" class="form-label">
              <i class="fas fa-envelope"></i>Email Address
            </label>
            <input type="email" name="email" id="email" class="form-control" 
                   value="<?php echo htmlspecialchars($hospital['email'] ?? ''); ?>" required>
          </div>
          
          <div class="form-group">
            <label for="phone" class="form-label">
              <i class="fas fa-phone"></i>Phone Number
            </label>
            <input type="tel" name="phone" id="phone" class="form-control" 
                   value="<?php echo htmlspecialchars($hospital['phone'] ?? ''); ?>" required>
          </div>
          
          <div class="form-group">
            <label for="address" class="form-label">
              <i class="fas fa-map-marker-alt"></i>Address
            </label>
            <textarea name="address" id="address" class="form-control" rows="3" 
                      placeholder="Enter hospital address"><?php echo htmlspecialchars($hospital['address'] ?? ''); ?></textarea>
          </div>
          
          <button type="submit" name="update_profile" class="btn btn-primary">
            <i class="fas fa-save"></i>Update Profile
          </button>
        </form>
      </div>

      <!-- Password Settings -->
      <div class="settings-card">
        <h3 class="section-title">
          <i class="fas fa-lock"></i>Security Settings
        </h3>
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
              <input type="password" name="new_password" id="new_password" class="form-control" 
                     minlength="8" required oninput="checkPasswordStrength(this.value)">
              <button type="button" class="password-toggle" onclick="togglePassword('new_password')">
                <i class="fas fa-eye"></i>
              </button>
            </div>
            <div class="password-strength">
              <div id="password-strength-bar" class="strength-weak"></div>
            </div>
            <small class="form-text text-muted">Password must be at least 8 characters with letters and numbers</small>
          </div>
          
          <div class="form-group">
            <label for="confirm_password" class="form-label">
              <i class="fas fa-lock"></i>Confirm New Password
            </label>
            <div class="input-group">
              <input type="password" name="confirm_password" id="confirm_password" class="form-control" 
                     minlength="8" required>
              <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')">
                <i class="fas fa-eye"></i>
              </button>
            </div>
          </div>
          
          <button type="submit" name="change_password" class="btn btn-danger">
            <i class="fas fa-shield-alt"></i>Change Password
          </button>
        </form>
      </div>
    </div>

    <!-- Account Information -->
    <div class="account-info-card">
      <h3 class="section-title">
        <i class="fas fa-info-circle"></i>Account Information
      </h3>
      <div class="info-grid">
        <div class="info-item">
          <span class="info-label">
            <i class="fas fa-id-card"></i>Hospital ID
          </span>
          <span class="info-value"><?php echo $hospital['id']; ?></span>
        </div>
        <div class="info-item">
          <span class="info-label">
            <i class="fas fa-calendar"></i>Registration Date
          </span>
          <span class="info-value"><?php echo date('M j, Y', strtotime($hospital['created_at'] ?? 'now')); ?></span>
        </div>
        <div class="info-item">
          <span class="info-label">
            <i class="fas fa-database"></i>Account Status
          </span>
          <span class="info-value">Active</span>
        </div>
        <div class="info-item">
          <span class="info-label">
            <i class="fas fa-clock"></i>Last Updated
          </span>
          <span class="info-value"><?php echo date('M j, Y g:i A', strtotime($hospital['updated_at'] ?? $hospital['created_at'] ?? 'now')); ?></span>
        </div>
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

// Password strength indicator
function checkPasswordStrength(password) {
  const strengthBar = document.getElementById('password-strength-bar');
  let strength = 0;
  
  if (password.length >= 8) strength += 1;
  if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength += 1;
  if (password.match(/\d/)) strength += 1;
  if (password.match(/[^a-zA-Z\d]/)) strength += 1;
  
  strengthBar.className = 'strength-weak';
  if (strength >= 3) strengthBar.className = 'strength-medium';
  if (strength >= 4) strengthBar.className = 'strength-strong';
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
  
  // Add subtle animations to cards on load
  const cards = document.querySelectorAll('.settings-card, .account-info-card');
  cards.forEach((card, index) => {
    card.style.opacity = '0';
    card.style.transform = 'translateY(20px)';
    
    setTimeout(() => {
      card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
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