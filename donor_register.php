<?php
session_start();
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = strtolower(trim($_POST['email']));
    $phone = trim($_POST['phone']);
    $city = trim($_POST['city']);
    $blood_group = strtoupper(trim($_POST['blood_group']));
    $password = $_POST['password'];

    // Basic validation
    if (!$name || !$email || !$phone || !$city || !$blood_group || !$password) {
        die("Please fill all required fields");
    }

    // Check if email already exists
    $check = $conn->prepare("SELECT id FROM donors WHERE email = ? LIMIT 1");
    $check->bind_param("s", $email);
    $check->execute();
    $check->store_result();
    if ($check->num_rows > 0) {
        die("Email is already registered");
    }
    $check->close();

    // Hash password
    $hashed = password_hash($password, PASSWORD_BCRYPT);

    // Insert donor
    $stmt = $conn->prepare("INSERT INTO donors (name, blood_group, phone, email, city, password) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssss", $name, $blood_group, $phone, $email, $city, $hashed);

    if ($stmt->execute()) {
        echo "Registered successfully!";
        // Redirect to login after 2 sec
        echo '<script>setTimeout(function(){ window.location.href = "donor_login.php"; }, 2000);</script>';
    } else {
        die("Insert failed: " . $stmt->error);
    }

    $stmt->close();
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>LifeStream - Donor Registration</title>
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
  background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
}

.registration-container {
  width: 100%;
  max-width: 800px;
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
  padding: 25px;
  border-bottom: none;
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
  box-shadow: 0 0 0 0.25rem rgba(229, 57, 53, 0.25);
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
  box-shadow: 0 5px 15px rgba(229, 57, 53, 0.4);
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

.blood-group-options {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 10px;
  margin-top: 10px;
}

.blood-group-option {
  border: 2px solid #e0e0e0;
  border-radius: 10px;
  padding: 12px 5px;
  text-align: center;
  cursor: pointer;
  transition: all 0.3s ease;
  font-weight: 600;
}

.blood-group-option:hover {
  border-color: var(--primary);
  background: rgba(229, 57, 53, 0.05);
}

.blood-group-option.selected {
  border-color: var(--primary);
  background: var(--primary);
  color: white;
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

@media (max-width: 768px) {
  .card-body {
    padding: 20px;
  }
  
  .blood-group-options {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 576px) {
  body {
    padding: 10px;
  }
  
  .card-header {
    padding: 20px 15px;
  }
  
  .card-header h2 {
    font-size: 1.5rem;
  }
  
  .blood-group-options {
    grid-template-columns: 1fr;
  }
}
</style>
</head>
<body>
<div class="registration-container">
  <div class="card">
    <div class="card-header">
      <h2><i class="fas fa-tint me-2"></i>Become a LifeSaver</h2>
      <p>Join our community of blood donors and help save lives</p>
    </div>
    <div class="card-body">
      <!-- Progress Bar -->
      <div class="progress-container">
        <div class="progress">
          <div class="progress-bar" role="progressbar" style="width: 33%" aria-valuenow="33" aria-valuemin="0" aria-valuemax="100"></div>
        </div>
        <div class="step-indicator">
          <div class="step active">1</div>
          <div class="step">2</div>
          <div class="step">3</div>
        </div>
      </div>
      
      <!-- Registration Form -->
      <form method="post" id="registrationForm">
        <!-- Step 1: Personal Information -->
        <div class="form-step active" id="step1">
          <h4 class="mb-4">Personal Information</h4>
          
          <div class="mb-3">
            <label for="name" class="form-label">Full Name</label>
            <div class="input-group">
              <input type="text" name="name" id="name" class="form-control" placeholder="Enter your full name" required>
              <button type="button" class="btn btn-voice" onclick="startDictation('name')">
                <i class="fas fa-microphone"></i>
              </button>
              <span class="voice-indicator" id="name-voice-indicator">
                <i class="fas fa-circle"></i>
              </span>
            </div>
          </div>
          
          <div class="mb-3">
            <label for="email" class="form-label">Email Address</label>
            <input type="email" name="email" id="email" class="form-control" placeholder="Enter your email" required>
          </div>
          
          <div class="mb-3">
            <label for="phone" class="form-label">Phone Number</label>
            <input type="text" name="phone" id="phone" class="form-control" placeholder="Enter your phone number" required>
          </div>
          
          <div class="mb-4">
            <label for="city" class="form-label">City</label>
            <div class="input-group">
              <input type="text" name="city" id="city" class="form-control" placeholder="Enter your city" required>
              <button type="button" class="btn btn-voice" onclick="startDictation('city')">
                <i class="fas fa-microphone"></i>
              </button>
              <span class="voice-indicator" id="city-voice-indicator">
                <i class="fas fa-circle"></i>
              </span>
            </div>
          </div>
          
          <button type="button" class="btn btn-primary" onclick="nextStep(1)">Continue</button>
        </div>
        
        <!-- Step 2: Blood Group & Medical -->
        <div class="form-step" id="step2">
          <h4 class="mb-4">Blood Information</h4>
          
          <div class="mb-4">
            <label class="form-label">Blood Group</label>
            <div class="blood-group-options">
              <div class="blood-group-option" data-value="A+">A+</div>
              <div class="blood-group-option" data-value="A-">A-</div>
              <div class="blood-group-option" data-value="B+">B+</div>
              <div class="blood-group-option" data-value="B-">B-</div>
              <div class="blood-group-option" data-value="O+">O+</div>
              <div class="blood-group-option" data-value="O-">O-</div>
              <div class="blood-group-option" data-value="AB+">AB+</div>
              <div class="blood-group-option" data-value="AB-">AB-</div>
            </div>
            <input type="hidden" name="blood_group" id="blood_group" required>
          </div>
          
          <div class="mb-4">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" id="eligibility" required>
              <label class="form-check-label" for="eligibility">
                I confirm that I meet the eligibility criteria for blood donation
              </label>
            </div>
            <div class="form-check">
              <input class="form-check-input" type="checkbox" id="health_declaration" required>
              <label class="form-check-label" for="health_declaration">
                I declare that I am in good health and free from any blood-borne diseases
              </label>
            </div>
          </div>
          
          <div class="d-flex gap-3">
            <button type="button" class="btn btn-outline-secondary" onclick="prevStep(2)">Back</button>
            <button type="button" class="btn btn-primary" onclick="nextStep(2)">Continue</button>
          </div>
        </div>
        
        <!-- Step 3: Account Setup -->
        <div class="form-step" id="step3">
          <h4 class="mb-4">Account Setup</h4>
          
          <div class="mb-4">
            <label for="password" class="form-label">Create Password</label>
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
            <label for="confirm-password" class="form-label">Confirm Password</label>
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
            <button type="button" class="btn btn-outline-secondary" onclick="prevStep(3)">Back</button>
            <button type="submit" class="btn btn-primary" id="submit-btn">Complete Registration</button>
          </div>
        </div>
      </form>
      
      <div class="login-link">
        Already have an account? <a href="donor_login.php">Login here</a>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Multi-step form functionality
let currentStep = 1;
const totalSteps = 3;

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
    const email = document.getElementById('email').value;
    const phone = document.getElementById('phone').value;
    const city = document.getElementById('city').value;
    
    if (!name || !email || !phone || !city) {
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
  } else if (step === 2) {
    const bloodGroup = document.getElementById('blood_group').value;
    const eligibility = document.getElementById('eligibility').checked;
    const healthDeclaration = document.getElementById('health_declaration').checked;
    
    if (!bloodGroup) {
      alert('Please select your blood group');
      return false;
    }
    
    if (!eligibility || !healthDeclaration) {
      alert('Please confirm eligibility and health declaration');
      return false;
    }
    
    return true;
  }
  
  return true;
}

// Blood group selection
document.querySelectorAll('.blood-group-option').forEach(option => {
  option.addEventListener('click', function() {
    document.querySelectorAll('.blood-group-option').forEach(opt => {
      opt.classList.remove('selected');
    });
    this.classList.add('selected');
    document.getElementById('blood_group').value = this.getAttribute('data-value');
  });
});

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

// Voice input functionality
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