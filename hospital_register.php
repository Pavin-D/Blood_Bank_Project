<?php
session_start();
require_once 'config.php';

$error = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (!$name || !$email || !$password) {
        $error = "Name, Email, and Password are required.";
    } else {
        // Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM hospitals WHERE email = ? LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error = "This email is already registered.";
        } else {
            // Hash the password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Insert into database
            $insert = $conn->prepare("INSERT INTO hospitals (name, address, phone, email, password) VALUES (?, ?, ?, ?, ?)");
            $insert->bind_param('sssss', $name, $address, $phone, $email, $hashed_password);

            if ($insert->execute()) {
                $success = "Hospital registered successfully! You can now log in.";
            } else {
                $error = "Database error: " . $conn->error;
            }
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
<title>LifeStream - Hospital Registration</title>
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
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
  position: relative;
  overflow-x: hidden;
}

.background-shapes {
  position: absolute;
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

.registration-container {
  width: 100%;
  max-width: 800px;
  z-index: 10;
  position: relative;
}

.card {
  border: none;
  border-radius: 20px;
  box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
  overflow: hidden;
  background: white;
}

.card-header {
  background: linear-gradient(to right, var(--primary), var(--primary-dark));
  color: white;
  text-align: center;
  padding: 30px;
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

.form-control, .form-select {
  border-radius: 10px;
  padding: 12px 15px;
  border: 2px solid #e0e0e0;
  transition: all 0.3s ease;
  font-size: 1rem;
}

.form-control:focus, .form-select:focus {
  border-color: var(--primary);
  box-shadow: 0 0 0 0.25rem rgba(26, 35, 126, 0.25);
}

.input-group {
  position: relative;
}

.input-group .btn-voice {
  border-radius: 0 10px 10px 0;
  border: 2px solid #e0e0e0;
  border-left: none;
  background: white;
  color: var(--primary);
  transition: all 0.3s ease;
}

.input-group .btn-voice:hover {
  background: var(--primary);
  color: white;
}

.input-group .form-control {
  border-right: none;
  border-radius: 10px 0 0 10px;
}

.progress-container {
  margin-bottom: 30px;
}

.progress {
  height: 8px;
  border-radius: 10px;
  background-color: #e9ecef;
  overflow: hidden;
}

.progress-bar {
  background: linear-gradient(to right, var(--primary), var(--primary-dark));
  transition: width 0.5s ease;
}

.step-indicator {
  display: flex;
  justify-content: space-between;
  margin-top: 10px;
}

.step {
  width: 30px;
  height: 30px;
  border-radius: 50%;
  background: #e9ecef;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 600;
  color: #6c757d;
  font-size: 0.9rem;
  transition: all 0.3s ease;
}

.step.active {
  background: var(--primary);
  color: white;
}

.step.completed {
  background: var(--success);
  color: white;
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
}

.btn-primary:hover {
  transform: translateY(-2px);
  box-shadow: 0 5px 15px rgba(26, 35, 126, 0.4);
}

.btn-outline-secondary {
  border-radius: 10px;
  padding: 12px 30px;
  font-weight: 600;
  font-size: 1rem;
  transition: all 0.3s ease;
  width: 100%;
  margin-top: 10px;
}

.form-step {
  display: none;
  animation: fadeIn 0.5s ease;
}

.form-step.active {
  display: block;
}

@keyframes fadeIn {
  from { opacity: 0; transform: translateY(10px); }
  to { opacity: 1; transform: translateY(0); }
}

.password-strength {
  height: 5px;
  border-radius: 5px;
  margin-top: 5px;
  background: #e0e0e0;
  overflow: hidden;
}

.password-strength-bar {
  height: 100%;
  width: 0;
  border-radius: 5px;
  transition: all 0.3s ease;
}

.requirements {
  font-size: 0.85rem;
  color: #6c757d;
  margin-top: 5px;
}

.requirement {
  display: flex;
  align-items: center;
  margin-bottom: 3px;
}

.requirement i {
  margin-right: 5px;
  font-size: 0.8rem;
}

.requirement.met {
  color: var(--success);
}

.requirement.unmet {
  color: #6c757d;
}

.voice-indicator {
  position: absolute;
  top: 50%;
  right: 60px;
  transform: translateY(-50%);
  color: var(--primary);
  opacity: 0;
  transition: opacity 0.3s ease;
}

.voice-indicator.active {
  opacity: 1;
  animation: pulse 1s infinite;
}

@keyframes pulse {
  0% { transform: translateY(-50%) scale(1); }
  50% { transform: translateY(-50%) scale(1.1); }
  100% { transform: translateY(-50%) scale(1); }
}

.login-link {
  text-align: center;
  margin-top: 20px;
  color: #6c757d;
}

.login-link a {
  color: var(--primary);
  text-decoration: none;
  font-weight: 600;
}

.login-link a:hover {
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

@media (max-width: 768px) {
  .card-body {
    padding: 20px;
  }
}

@media (max-width: 576px) {
  body {
    padding: 10px;
  }
  
  .card-header {
    padding: 25px 15px;
  }
  
  .card-header h2 {
    font-size: 1.5rem;
  }
}
</style>
</head>
<body>
<!-- Background Shapes -->
<div class="background-shapes">
  <div class="shape shape-1"></div>
  <div class="shape shape-2"></div>
  <div class="shape shape-3"></div>
</div>

<div class="registration-container">
  <div class="card">
    <div class="card-header">
      <div class="card-header-content">
        <h2><i class="fas fa-hospital me-2"></i>Hospital Registration</h2>
        <p>Join our network to manage blood requests efficiently</p>
      </div>
    </div>
    <div class="card-body">
      <!-- Progress Bar -->
      <div class="progress-container">
        <div class="progress">
          <div class="progress-bar" role="progressbar" style="width: 50%" aria-valuenow="50" aria-valuemin="0" aria-valuemax="100"></div>
        </div>
        <div class="step-indicator">
          <div class="step active">1</div>
          <div class="step">2</div>
        </div>
      </div>
      
      <!-- Registration Form -->
      <form method="post" id="registrationForm">
        <!-- Step 1: Hospital Information -->
        <div class="form-step active" id="step1">
          <h4 class="mb-4">Hospital Information</h4>
          
          <div class="mb-3">
            <label for="name" class="form-label">
              <i class="fas fa-hospital-alt"></i>Hospital Name
            </label>
            <div class="input-group">
              <input type="text" name="name" id="name" class="form-control" placeholder="Enter hospital name" required>
              <button type="button" class="btn btn-voice" onclick="startDictation('name')">
                <i class="fas fa-microphone"></i>
              </button>
              <span class="voice-indicator" id="name-voice-indicator">
                <i class="fas fa-circle"></i>
              </span>
            </div>
          </div>
          
          <div class="mb-3">
            <label for="address" class="form-label">
              <i class="fas fa-map-marker-alt"></i>Address
            </label>
            <input type="text" name="address" id="address" class="form-control" placeholder="Enter full hospital address" required>
          </div>
          
          <div class="mb-3">
            <label for="phone" class="form-label">
              <i class="fas fa-phone"></i>Phone Number
            </label>
            <input type="text" name="phone" id="phone" class="form-control" placeholder="Enter hospital phone number" required>
          </div>
          
          <div class="mb-4">
            <label for="email" class="form-label">
              <i class="fas fa-envelope"></i>Email Address
            </label>
            <input type="email" name="email" id="email" class="form-control" placeholder="Enter hospital email" required>
          </div>
          
          <button type="button" class="btn btn-primary" onclick="nextStep(1)">Continue</button>
        </div>
        
        <!-- Step 2: Account Setup -->
        <div class="form-step" id="step2">
          <h4 class="mb-4">Account Setup</h4>
          
          <div class="mb-4">
            <label for="password" class="form-label">
              <i class="fas fa-lock"></i>Create Password
            </label>
            <input type="password" name="password" id="password" class="form-control" placeholder="Create a strong password" required>
            <div class="password-strength mt-2">
              <div class="password-strength-bar" id="password-strength-bar"></div>
            </div>
            <div class="requirements mt-2">
              <div class="requirement unmet" id="length-req">
                <i class="fas fa-circle"></i> At least 8 characters
              </div>
              <div class="requirement unmet" id="uppercase-req">
                <i class="fas fa-circle"></i> One uppercase letter
              </div>
              <div class="requirement unmet" id="number-req">
                <i class="fas fa-circle"></i> One number
              </div>
            </div>
          </div>
          
          <div class="mb-4">
            <label for="confirm-password" class="form-label">
              <i class="fas fa-lock"></i>Confirm Password
            </label>
            <input type="password" id="confirm-password" class="form-control" placeholder="Confirm your password" required>
            <div class="invalid-feedback" id="password-match-error">
              Passwords do not match
            </div>
          </div>
          
          <div class="mb-4">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" id="terms" required>
              <label class="form-check-label" for="terms">
                I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>
              </label>
            </div>
          </div>
          
          <div class="d-flex gap-3">
            <button type="button" class="btn btn-outline-secondary" onclick="prevStep(2)">Back</button>
            <button type="submit" class="btn btn-primary" id="submit-btn">Complete Registration</button>
          </div>
        </div>
      </form>
      
      <div class="hospital-features">
        <h5>Benefits for Hospitals</h5>
        <ul class="feature-list">
          <li><i class="fas fa-check-circle"></i> Access to a large network of blood donors</li>
          <li><i class="fas fa-check-circle"></i> Real-time blood inventory management</li>
          <li><i class="fas fa-check-circle"></i> Fast and efficient blood request processing</li>
          <li><i class="fas fa-check-circle"></i> Detailed analytics and reporting</li>
        </ul>
      </div>
      
      <div class="login-link">
        Already have an account? <a href="hospital_login.php">Login here</a>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Multi-step form functionality
let currentStep = 1;
const totalSteps = 2;

function updateProgress() {
  const progressBar = document.querySelector('.progress-bar');
  const stepPercentage = (currentStep / totalSteps) * 100;
  progressBar.style.width = `${stepPercentage}%`;
  
  // Update step indicators
  document.querySelectorAll('.step').forEach((step, index) => {
    if (index + 1 < currentStep) {
      step.classList.remove('active');
      step.classList.add('completed');
    } else if (index + 1 === currentStep) {
      step.classList.add('active');
      step.classList.remove('completed');
    } else {
      step.classList.remove('active', 'completed');
    }
  });
}

function nextStep(step) {
  // Validate current step before proceeding
  if (validateStep(step)) {
    document.getElementById(`step${step}`).classList.remove('active');
    currentStep = step + 1;
    document.getElementById(`step${currentStep}`).classList.add('active');
    updateProgress();
  }
}

function prevStep(step) {
  document.getElementById(`step${step}`).classList.remove('active');
  currentStep = step - 1;
  document.getElementById(`step${currentStep}`).classList.add('active');
  updateProgress();
}

function validateStep(step) {
  if (step === 1) {
    const name = document.getElementById('name').value;
    const address = document.getElementById('address').value;
    const phone = document.getElementById('phone').value;
    const email = document.getElementById('email').value;
    
    if (!name || !address || !phone || !email) {
      alert('Please fill in all required fields');
      return false;
    }
    
    // Basic email validation
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
      alert('Please enter a valid email address');
      return false;
    }
    
    return true;
  }
  
  return true;
}

// Password strength checker
document.getElementById('password').addEventListener('input', function() {
  const password = this.value;
  const strengthBar = document.getElementById('password-strength-bar');
  const requirements = {
    length: document.getElementById('length-req'),
    uppercase: document.getElementById('uppercase-req'),
    number: document.getElementById('number-req')
  };
  
  let strength = 0;
  
  // Check length
  if (password.length >= 8) {
    strength += 33;
    requirements.length.classList.remove('unmet');
    requirements.length.classList.add('met');
  } else {
    requirements.length.classList.remove('met');
    requirements.length.classList.add('unmet');
  }
  
  // Check uppercase
  if (/[A-Z]/.test(password)) {
    strength += 33;
    requirements.uppercase.classList.remove('unmet');
    requirements.uppercase.classList.add('met');
  } else {
    requirements.uppercase.classList.remove('met');
    requirements.uppercase.classList.add('unmet');
  }
  
  // Check number
  if (/[0-9]/.test(password)) {
    strength += 34;
    requirements.number.classList.remove('unmet');
    requirements.number.classList.add('met');
  } else {
    requirements.number.classList.remove('met');
    requirements.number.classList.add('unmet');
  }
  
  // Update strength bar
  strengthBar.style.width = `${strength}%`;
  
  // Update color based on strength
  if (strength < 40) {
    strengthBar.style.backgroundColor = '#e53935';
  } else if (strength < 80) {
    strengthBar.style.backgroundColor = '#ff9800';
  } else {
    strengthBar.style.backgroundColor = '#43a047';
  }
});

// Password confirmation
document.getElementById('confirm-password').addEventListener('input', function() {
  const password = document.getElementById('password').value;
  const confirmPassword = this.value;
  const errorElement = document.getElementById('password-match-error');
  
  if (password !== confirmPassword && confirmPassword.length > 0) {
    this.classList.add('is-invalid');
    errorElement.style.display = 'block';
  } else {
    this.classList.remove('is-invalid');
    errorElement.style.display = 'none';
  }
});

// Form submission
document.getElementById('registrationForm').addEventListener('submit', function(e) {
  // Final validation before submission
  const password = document.getElementById('password').value;
  const confirmPassword = document.getElementById('confirm-password').value;
  const terms = document.getElementById('terms').checked;
  
  if (password !== confirmPassword) {
    e.preventDefault();
    alert('Passwords do not match');
    return;
  }
  
  if (!terms) {
    e.preventDefault();
    alert('Please agree to the Terms of Service and Privacy Policy');
    return;
  }
  
  // If all validations pass, the form will submit normally
  document.getElementById('submit-btn').innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Registering...';
  document.getElementById('submit-btn').disabled = true;
});


function startDictation(fieldId) {
  if (window.hasOwnProperty('webkitSpeechRecognition')) {
    const voiceIndicator = document.getElementById(`${fieldId}-voice-indicator`);
    voiceIndicator.classList.add('active');
    
    const recognition = new webkitSpeechRecognition();
    recognition.continuous = false;
    recognition.interimResults = false;
    recognition.lang = "en-US";
    recognition.start();
    
    recognition.onresult = function(e) {
      document.getElementById(fieldId).value = e.results[0][0].transcript;
      recognition.stop();
      voiceIndicator.classList.remove('active');
    }
    
    recognition.onerror = function(e) { 
      recognition.stop(); 
      voiceIndicator.classList.remove('active');
      alert('Voice input failed. Please try again.'); 
    }
    
    recognition.onend = function() {
      voiceIndicator.classList.remove('active');
    }
  } else {
    alert('Your browser does not support voice input. Please use Chrome or Edge.');
  }
}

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