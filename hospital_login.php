<?php
session_start();
require_once 'config.php';

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Ensure that the semicolon is present on line 7 in your local file!
  $email = strtolower(trim($_POST['email'] ?? ''));
  $password = $_POST['password'] ?? '';

  if ($email === '' || $password === '') {
    $error = 'Please enter both email and password.';
  } else {
    // Backend logic to query the 'hospitals' table
    $stmt = $conn->prepare('SELECT id, name, password FROM hospitals WHERE email = ? LIMIT 1');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
      // Password verification
      if (password_verify($password, $row['password'])) {
        $_SESSION['hospital_id'] = $row['id'];
        $_SESSION['hospital_name'] = $row['name'];
        header('Location: hospital_dashboard.php');
        exit;
      } else {
        $error = 'Invalid credentials.';
      }
    } else {
      $error = 'No account found for this email.';
    }
    $stmt->close();
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>LifeStream - Hospital Login</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root {
  --primary: #1a237e;
  --primary-dark: #0d1452;
  --secondary: #e53935;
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
  background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
  min-height: 100vh;
  padding: 20px;
  position: relative;
  /* FIX: Allow vertical scrolling */
  overflow-y: auto; 
}

/* FIX: New wrapper to handle vertical centering/spacing */
.wrapper {
  display: flex;
  align-items: center; /* Center content vertically when it fits */
  justify-content: center; /* Center content horizontally */
  min-height: calc(100vh - 40px); /* 100vh minus top/bottom body padding */
  padding: 20px 0; 
  width: 100%;
}

.background-shapes {
  /* FIX: Keep shapes fixed in the background, independent of scroll */
  position: fixed; 
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  z-index: 0;
  overflow: hidden;
}

.shape {
  position: absolute;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.05);
}

.shape-1 {
  width: 300px;
  height: 300px;
  top: -150px;
  right: -100px;
}

.shape-2 {
  width: 200px;
  height: 200px;
  bottom: -80px;
  left: -80px;
}

.shape-3 {
  width: 150px;
  height: 150px;
  top: 50%;
  left: 10%;
}

.login-container {
  width: 100%;
  max-width: 450px;
  z-index: 10;
  position: relative;
}

.card {
  border: none;
  border-radius: 20px;
  box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
  overflow: hidden;
  background: white;
  transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.card:hover {
  transform: translateY(-5px);
  box-shadow: 0 20px 40px rgba(0, 0, 0, 0.25);
}

.card-header {
  background: linear-gradient(to right, var(--primary), var(--primary-dark));
  color: white;
  text-align: center;
  padding: 30px 20px;
  border-bottom: none;
  position: relative;
  overflow: hidden;
}

.card-header::before {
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

.card-header-content {
  position: relative;
  z-index: 1;
}

.card-header h2 {
  font-weight: 700;
  margin-bottom: 5px;
  font-size: 1.8rem;
}

.card-header p {
  opacity: 0.9;
  margin-bottom: 0;
}

.card-body {
  padding: 30px;
}

.form-label {
  font-weight: 600;
  color: var(--dark);
  margin-bottom: 8px;
  display: flex;
  align-items: center;
}

.form-label i {
  margin-right: 8px;
  color: var(--primary);
  width: 20px;
}

.form-control {
  border-radius: 10px;
  padding: 12px 15px;
  border: 2px solid #e0e0e0;
  transition: all 0.3s ease;
  font-size: 1rem;
}

.form-control:focus {
  border-color: var(--primary);
  box-shadow: 0 0 0 0.25rem rgba(26, 35, 126, 0.25);
}

.input-group {
  position: relative;
}

.password-toggle {
  position: absolute;
  right: 12px;
  top: 50%;
  transform: translateY(-50%);
  background: none;
  border: none;
  color: #6c757d;
  cursor: pointer;
  transition: color 0.3s ease;
  z-index: 5;
}

.password-toggle:hover {
  color: var(--primary);
}

.btn-primary {
  background: linear-gradient(to right, var(--primary), var(--primary-dark));
  border: none;
  border-radius: 10px;
  padding: 12px 30px;
  font-weight: 600;
  font-size: 1rem;
  transition: all 0.3s ease;
  width: 100%;
  margin-top: 10px;
  position: relative;
  overflow: hidden;
}

.btn-primary:hover {
  transform: translateY(-2px);
  box-shadow: 0 5px 15px rgba(26, 35, 126, 0.4);
}

.btn-primary:active {
  transform: translateY(0);
}

.btn-primary .btn-spinner {
  display: none;
  animation: spin 1s linear infinite;
}

.btn-primary.loading .btn-text {
  display: none;
}

.btn-primary.loading .btn-spinner {
  display: inline-block;
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

.alert {
  border-radius: 10px;
  border: none;
  padding: 12px 15px;
  margin-bottom: 20px;
  animation: slideIn 0.5s ease;
}

.alert-danger {
  background: rgba(229, 57, 53, 0.1);
  color: var(--secondary);
  border-left: 4px solid var(--secondary);
}

@keyframes slideIn {
  from {
    opacity: 0;
    transform: translateY(-10px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.login-options {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-top: 15px;
  font-size: 0.9rem;
}

.remember-me {
  display: flex;
  align-items: center;
}

.remember-me input {
  margin-right: 5px;
}

.forgot-password {
  color: var(--primary);
  text-decoration: none;
  transition: color 0.3s ease;
}

.forgot-password:hover {
  color: var(--primary-dark);
  text-decoration: underline;
}

.hospital-features {
  margin-top: 25px;
  padding: 20px;
  background: rgba(26, 35, 126, 0.05);
  border-radius: 10px;
  border-left: 4px solid var(--primary);
}

.hospital-features h5 {
  color: var(--primary);
  margin-bottom: 10px;
  font-weight: 600;
}

.feature-list {
  list-style: none;
  padding: 0;
  margin: 0;
}

.feature-list li {
  margin-bottom: 8px;
  display: flex;
  align-items: flex-start;
}

.feature-list li i {
  color: var(--success);
  margin-right: 8px;
  margin-top: 3px;
  font-size: 0.9rem;
}

.register-link {
  text-align: center;
  margin-top: 25px;
  color: #6c757d;
  padding-top: 20px;
  border-top: 1px solid #e9ecef;
}

.register-link a {
  color: var(--primary);
  text-decoration: none;
  font-weight: 600;
  transition: color 0.3s ease;
}

.register-link a:hover {
  color: var(--primary-dark);
  text-decoration: underline;
}

@media (max-width: 576px) {
  .card-body {
    padding: 20px;
  }
  
  .card-header {
    padding: 25px 15px;
  }
  
  .card-header h2 {
    font-size: 1.5rem;
  }
  
  .login-options {
    flex-direction: column;
    align-items: flex-start;
    gap: 10px;
  }
  
  .forgot-password {
    margin-top: 5px;
  }
}
</style>
</head>
<body>
<div class="background-shapes">
  <div class="shape shape-1"></div>
  <div class="shape shape-2"></div>
  <div class="shape shape-3"></div>
</div>

<div class="wrapper">
  <div class="login-container">
    <div class="card">
      <div class="card-header">
        <div class="card-header-content">
          <h2><i class="fas fa-hospital me-2"></i>Hospital Portal</h2>
          <p>Access your hospital dashboard</p>
        </div>
      </div>
      <div class="card-body">
        <?php if(isset($error)): ?>
          <div class="alert alert-danger">
            <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
          </div>
        <?php endif; ?>
        
        <form method="post" id="loginForm">
          <div class="mb-4">
            <label for="email" class="form-label">
              <i class="fas fa-envelope"></i>Hospital Email
            </label>
            <input type="email" name="email" id="email" class="form-control" placeholder="Enter your hospital email" required>
          </div>
          
          <div class="mb-3">
            <label for="password" class="form-label">
              <i class="fas fa-lock"></i>Password
            </label>
            <div class="input-group">
              <input type="password" name="password" id="password" class="form-control" placeholder="Enter your password" required>
              <button type="button" class="password-toggle" id="togglePassword">
                <i class="fas fa-eye"></i>
              </button>
            </div>
          </div>
          
          <div class="login-options">
            <div class="remember-me">
              <input type="checkbox" id="remember" name="remember">
              <label for="remember">Remember this device</label>
            </div>
            <a href="#" class="forgot-password">Forgot password?</a>
          </div>
          
          <button type="submit" class="btn btn-primary" id="loginBtn">
            <span class="btn-text">Access Hospital Dashboard</span>
            <span class="btn-spinner"><i class="fas fa-spinner"></i></span>
          </button>
        </form>
        
        <div class="hospital-features">
          <h5>Hospital Benefits</h5>
          <ul class="feature-list">
            <li><i class="fas fa-check-circle"></i> Access to verified blood donors</li>
            <li><i class="fas fa-check-circle"></i> Real-time request tracking</li>
            <li><i class="fas fa-check-circle"></i> Emergency blood availability alerts</li>
            <li><i class="fas fa-check-circle"></i> Comprehensive analytics and reports</li>
          </ul>
        </div>
        
        <div class="register-link">
          Not registered yet? <a href="hospital_register.php">Register your hospital</a>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
// Toggle password visibility
document.getElementById('togglePassword').addEventListener('click', function() {
  const passwordInput = document.getElementById('password');
  const icon = this.querySelector('i');
  
  if (passwordInput.type === 'password') {
    passwordInput.type = 'text';
    icon.classList.remove('fa-eye');
    icon.classList.add('fa-eye-slash');
  } else {
    passwordInput.type = 'password';
    icon.classList.remove('fa-eye-slash');
    icon.classList.add('fa-eye');
  }
});

// Form submission with loading state
document.getElementById('loginForm').addEventListener('submit', function(e) {
  const loginBtn = document.getElementById('loginBtn');
  const email = document.getElementById('email').value;
  const password = document.getElementById('password').value;
  
  // Basic validation
  if (!email || !password) {
    e.preventDefault();
    return;
  }
  
  // Show loading state
  loginBtn.classList.add('loading');
  loginBtn.disabled = true;
  
  // Placeholder timeout (actual server response will handle the timing)
  setTimeout(function() {
    // In a real app, this would be removed by a success/error response handler
    loginBtn.classList.remove('loading');
    loginBtn.disabled = false;
  }, 5000);
});

// Add input focus effects
document.querySelectorAll('.form-control').forEach(input => {
  input.addEventListener('focus', function() {
    this.parentElement.classList.add('focused');
  });
  
  input.addEventListener('blur', function() {
    if (!this.value) {
      this.parentElement.classList.remove('focused');
    }
  });
});

// Generate random background shapes
function createShapes() {
  const shapesContainer = document.querySelector('.background-shapes');
  const shapesCount = 5;
  
  for (let i = 0; i < shapesCount; i++) {
    const shape = document.createElement('div');
    shape.classList.add('shape');
    
    // Random size and position
    const size = Math.random() * 150 + 50;
    const top = Math.random() * 100;
    const left = Math.random() * 100;
    const opacity = Math.random() * 0.1 + 0.05;
    
    shape.style.width = `${size}px`;
    shape.style.height = `${size}px`;
    shape.style.top = `${top}%`;
    shape.style.left = `${left}%`;
    shape.style.opacity = opacity;
    
    shapesContainer.appendChild(shape);
  }
}

// Initialize shapes
createShapes();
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