<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['donor_id'])) {
    header('Location: donor_login.php');
    exit;
}

$donor_id = (int)$_SESSION['donor_id'];
$donor_name = htmlspecialchars($_SESSION['donor_name'] ?? 'Donor');

// Get donor blood group
$bgStmt = $conn->prepare('SELECT blood_group FROM donors WHERE id = ?');
$bgStmt->bind_param('i', $donor_id);
$bgStmt->execute();
$bgRes = $bgStmt->get_result();
$donor_bg = $bgRes && $bgRes->num_rows === 1 ? ($bgRes->fetch_assoc()['blood_group'] ?? '') : '';
$bgStmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>LifeStream - Help & Eligibility</title>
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

/* Help Page */
.help-page {
  padding: 2rem 0;
  min-height: calc(100vh - 120px);
}

.page-header {
  margin-bottom: 2rem;
  text-align: center;
}

.page-header h1 {
  font-weight: 700;
  color: var(--dark);
  margin-bottom: 0.5rem;
  font-size: 2.5rem;
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
}

.page-header p {
  color: var(--gray);
  font-size: 1.125rem;
  max-width: 600px;
  margin: 0 auto;
}

/* Help Sections */
.help-sections {
  display: grid;
  grid-template-columns: 300px 1fr;
  gap: 2rem;
  margin-bottom: 3rem;
}

.sidebar {
  background: white;
  border-radius: var(--radius-lg);
  padding: 2rem;
  box-shadow: var(--shadow);
  border: 1px solid var(--border);
  height: fit-content;
  position: sticky;
  top: 2rem;
}

.sidebar-nav {
  list-style: none;
  padding: 0;
  margin: 0;
}

.sidebar-nav li {
  margin-bottom: 0.5rem;
}

.sidebar-nav a {
  display: flex;
  align-items: center;
  padding: 12px 16px;
  color: var(--dark-light);
  text-decoration: none;
  border-radius: 8px;
  transition: var(--transition);
  font-weight: 500;
}

.sidebar-nav a:hover,
.sidebar-nav a.active {
  background: var(--primary-light);
  color: var(--primary);
}

.sidebar-nav i {
  margin-right: 12px;
  width: 20px;
  text-align: center;
}

.content-section {
  background: white;
  border-radius: var(--radius-lg);
  padding: 2.5rem;
  box-shadow: var(--shadow);
  border: 1px solid var(--border);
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
  font-size: 1.5rem;
}

.section-title i {
  margin-right: 12px;
  color: var(--primary);
  background: var(--primary-light);
  padding: 10px;
  border-radius: 10px;
}

/* Eligibility Cards */
.eligibility-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
  gap: 1.5rem;
  margin-bottom: 2rem;
}

.eligibility-card {
  background: var(--light);
  border-radius: var(--radius);
  padding: 1.5rem;
  border-left: 4px solid var(--primary);
  transition: var(--transition);
}

.eligibility-card:hover {
  transform: translateY(-2px);
  box-shadow: var(--shadow);
}

.eligibility-card.eligible {
  border-left-color: var(--success);
  background: var(--success-light);
}

.eligibility-card.not-eligible {
  border-left-color: var(--primary);
  background: var(--primary-light);
}

.eligibility-card h4 {
  font-weight: 600;
  margin-bottom: 0.5rem;
  display: flex;
  align-items: center;
}

.eligibility-card.eligible h4 {
  color: var(--success);
}

.eligibility-card.not-eligible h4 {
  color: var(--primary);
}

.eligibility-card h4 i {
  margin-right: 8px;
}

.eligibility-card p {
  color: var(--dark-light);
  margin-bottom: 0;
  font-size: 0.95rem;
}

/* FAQ Section */
.faq-item {
  border-bottom: 1px solid var(--border);
  padding: 1.5rem 0;
}

.faq-item:last-child {
  border-bottom: none;
}

.faq-question {
  font-weight: 600;
  color: var(--dark);
  margin-bottom: 0.75rem;
  display: flex;
  align-items: center;
  cursor: pointer;
}

.faq-question i {
  margin-right: 12px;
  color: var(--primary);
}

.faq-answer {
  color: var(--dark-light);
  padding-left: 2rem;
}

.faq-answer ul {
  padding-left: 1.5rem;
  margin: 0.5rem 0;
}

.faq-answer li {
  margin-bottom: 0.25rem;
}

/* Contact Cards */
.contact-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 1.5rem;
}

.contact-card {
  background: white;
  border-radius: var(--radius);
  padding: 2rem;
  text-align: center;
  box-shadow: var(--shadow);
  border: 1px solid var(--border);
  transition: var(--transition);
}

.contact-card:hover {
  transform: translateY(-4px);
  box-shadow: var(--shadow-lg);
}

.contact-icon {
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

.contact-card h4 {
  font-weight: 600;
  margin-bottom: 0.5rem;
  color: var(--dark);
}

.contact-card p {
  color: var(--gray);
  margin-bottom: 1rem;
}

.contact-card a {
  color: var(--primary);
  text-decoration: none;
  font-weight: 500;
}

/* Emergency Banner */
.emergency-banner {
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
  color: white;
  border-radius: var(--radius-lg);
  padding: 2rem;
  text-align: center;
  margin-bottom: 2rem;
  box-shadow: var(--shadow-xl);
}

.emergency-banner h3 {
  font-weight: 700;
  margin-bottom: 0.5rem;
}

.emergency-banner p {
  opacity: 0.9;
  margin-bottom: 1.5rem;
}

/* Blood Compatibility */
.compatibility-section {
  background: var(--light);
  border-radius: var(--radius);
  padding: 2rem;
  margin: 2rem 0;
}

.compatibility-table {
  width: 100%;
  border-collapse: collapse;
  margin-top: 1rem;
}

.compatibility-table th,
.compatibility-table td {
  padding: 12px;
  text-align: center;
  border: 1px solid var(--border);
}

.compatibility-table th {
  background: var(--primary);
  color: white;
  font-weight: 600;
}

.compatibility-table td {
  background: white;
}

.can-donate {
  background: var(--success-light) !important;
  color: var(--success);
  font-weight: 600;
}

.cannot-donate {
  background: var(--primary-light) !important;
  color: var(--primary);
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
  .help-sections {
    grid-template-columns: 1fr;
  }
  
  .sidebar {
    position: static;
    margin-bottom: 1rem;
  }
  
  .page-header h1 {
    font-size: 2rem;
  }
  
  .content-section {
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
  
  .eligibility-grid {
    grid-template-columns: 1fr;
  }
  
  .contact-grid {
    grid-template-columns: 1fr;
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
          <a class="nav-link active" href="help.php">
            <i class="fas fa-question-circle me-2"></i>Help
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

<!-- Help Page Content -->
<div class="help-page">
  <div class="container">
    <!-- Page Header -->
    <div class="page-header fade-in">
      <h1>Help & Eligibility Center</h1>
      <p>Everything you need to know about blood donation eligibility and requirements</p>
    </div>

    <!-- Emergency Banner -->
    <div class="emergency-banner fade-in">
      <h3><i class="fas fa-exclamation-triangle me-2"></i>Emergency Need?</h3>
      <p>If there's an urgent blood requirement, please contact our emergency helpline immediately</p>
      <a href="tel:+1-800-BLOOD-HELP" class="btn btn-light btn-lg">
        <i class="fas fa-phone me-2"></i>Call Emergency: 1-800-BLOOD-HELP
      </a>
    </div>

    <div class="help-sections">
      <!-- Sidebar Navigation -->
      <div class="sidebar fade-in">
        <h4 class="mb-3">Quick Navigation</h4>
        <ul class="sidebar-nav">
          <li><a href="#eligibility" class="active"><i class="fas fa-check-circle"></i>Eligibility Criteria</a></li>
          <li><a href="#compatibility"><i class="fas fa-heart"></i>Blood Compatibility</a></li>
          <li><a href="#preparation"><i class="fas fa-clipboard-list"></i>Preparation Tips</a></li>
          <li><a href="#aftercare"><i class="fas fa-hand-holding-medical"></i>Aftercare</a></li>
          <li><a href="#faq"><i class="fas fa-question"></i>FAQ</a></li>
          <li><a href="#contact"><i class="fas fa-headset"></i>Contact Support</a></li>
        </ul>
      </div>

      <!-- Main Content -->
      <div class="main-content">
        <!-- Eligibility Criteria Section -->
        <section id="eligibility" class="content-section fade-in">
          <h2 class="section-title">
            <i class="fas fa-check-circle"></i>Blood Donation Eligibility Criteria
          </h2>
          
          <div class="eligibility-grid">
            <div class="eligibility-card eligible">
              <h4><i class="fas fa-check"></i>You CAN Donate If:</h4>
              <p>You are in good health and feeling well</p>
            </div>
            
            <div class="eligibility-card not-eligible">
              <h4><i class="fas fa-times"></i>You CANNOT Donate If:</h4>
              <p>You have cold, flu, or other infections</p>
            </div>
          </div>

          <h4 class="mt-4 mb-3">Detailed Eligibility Requirements</h4>
          
          <div class="row">
            <div class="col-md-6">
              <div class="eligibility-card">
                <h4><i class="fas fa-user"></i>Age Requirements</h4>
                <p>Must be between 18-65 years old (16-17 with parental consent in some regions)</p>
              </div>
            </div>
            <div class="col-md-6">
              <div class="eligibility-card">
                <h4><i class="fas fa-weight"></i>Weight Requirements</h4>
                <p>Minimum weight of 50 kg (110 lbs) for whole blood donation</p>
              </div>
            </div>
          </div>

          <div class="row mt-3">
            <div class="col-md-6">
              <div class="eligibility-card">
                <h4><i class="fas fa-tint"></i>Hemoglobin Level</h4>
                <p>Minimum 12.5 g/dL for women and 13.0 g/dL for men</p>
              </div>
            </div>
            <div class="col-md-6">
              <div class="eligibility-card">
                <h4><i class="fas fa-clock"></i>Donation Frequency</h4>
                <p>Wait at least 56 days between whole blood donations</p>
              </div>
            </div>
          </div>

          <h4 class="mt-4 mb-3">Temporary Deferrals</h4>
          <div class="alert alert-warning">
            <h5><i class="fas fa-clock me-2"></i>Wait Before Donating:</h5>
            <ul class="mb-0 mt-2">
              <li><strong>After tattoos/piercings:</strong> 3-12 months depending on facility regulations</li>
              <li><strong>After dental procedures:</strong> 24 hours for minor work, 72 hours for major work</li>
              <li><strong>After travel to malaria-risk areas:</strong> 3 months to 3 years depending on region</li>
              <li><strong>After certain vaccinations:</strong> 2-4 weeks depending on vaccine type</li>
            </ul>
          </div>
        </section>

        <!-- Blood Compatibility Section -->
        <section id="compatibility" class="content-section fade-in">
          <h2 class="section-title">
            <i class="fas fa-heart"></i>Blood Type Compatibility
          </h2>
          
          <p>Understanding blood compatibility is crucial for safe transfusions. Here's who you can help with your blood type:</p>
          
          <div class="compatibility-section">
            <h5 class="text-center mb-3">Your Blood Group: <span class="blood-group-badge"><?php echo $donor_bg; ?></span></h5>
            
            <div class="table-responsive">
              <table class="compatibility-table">
                <thead>
                  <tr>
                    <th>Your Blood Type</th>
                    <th>Can Donate To</th>
                    <th>Can Receive From</th>
                  </tr>
                </thead>
                <tbody>
                  <tr>
                    <td><strong>A+</strong></td>
                    <td class="can-donate">A+, AB+</td>
                    <td class="can-donate">A+, A-, O+, O-</td>
                  </tr>
                  <tr>
                    <td><strong>A-</strong></td>
                    <td class="can-donate">A+, A-, AB+, AB-</td>
                    <td class="can-donate">A-, O-</td>
                  </tr>
                  <tr>
                    <td><strong>B+</strong></td>
                    <td class="can-donate">B+, AB+</td>
                    <td class="can-donate">B+, B-, O+, O-</td>
                  </tr>
                  <tr>
                    <td><strong>B-</strong></td>
                    <td class="can-donate">B+, B-, AB+, AB-</td>
                    <td class="can-donate">B-, O-</td>
                  </tr>
                  <tr>
                    <td><strong>AB+</strong></td>
                    <td class="can-donate">AB+</td>
                    <td class="can-donate">Everyone (Universal Recipient)</td>
                  </tr>
                  <tr>
                    <td><strong>AB-</strong></td>
                    <td class="can-donate">AB+, AB-</td>
                    <td class="can-donate">AB-, A-, B-, O-</td>
                  </tr>
                  <tr>
                    <td><strong>O+</strong></td>
                    <td class="can-donate">O+, A+, B+, AB+</td>
                    <td class="can-donate">O+, O-</td>
                  </tr>
                  <tr>
                    <td><strong>O-</strong></td>
                    <td class="can-donate">Everyone (Universal Donor)</td>
                    <td class="can-donate">O-</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </section>

        <!-- Preparation Tips Section -->
        <section id="preparation" class="content-section fade-in">
          <h2 class="section-title">
            <i class="fas fa-clipboard-list"></i>Preparation Tips Before Donation
          </h2>
          
          <div class="row">
            <div class="col-md-6">
              <div class="eligibility-card eligible">
                <h4><i class="fas fa-check"></i>Do Before Donating</h4>
                <ul class="mt-2">
                  <li>Get plenty of sleep the night before</li>
                  <li>Eat a healthy meal before your donation</li>
                  <li>Drink plenty of water and fluids</li>
                  <li>Wear comfortable clothing with sleeves that can be rolled up</li>
                </ul>
              </div>
            </div>
            <div class="col-md-6">
              <div class="eligibility-card not-eligible">
                <h4><i class="fas fa-times"></i>Avoid Before Donating</h4>
                <ul class="mt-2">
                  <li>Fatty foods like hamburgers, fries, or ice cream</li>
                  <li>Smoking or alcohol 24 hours before donation</li>
                  <li>Heavy physical activity immediately before</li>
                  <li>Aspirin or blood thinners (consult your doctor)</li>
                </ul>
              </div>
            </div>
          </div>
        </section>

        <!-- Aftercare Section -->
        <section id="aftercare" class="content-section fade-in">
          <h2 class="section-title">
            <i class="fas fa-hand-holding-medical"></i>After Donation Care
          </h2>
          
          <div class="alert alert-success">
            <h5><i class="fas fa-lightbulb me-2"></i>Important Aftercare Instructions:</h5>
            <div class="row mt-3">
              <div class="col-md-6">
                <h6><i class="fas fa-check text-success me-2"></i>Do:</h6>
                <ul>
                  <li>Drink extra fluids for 24-48 hours</li>
                  <li>Keep the bandage on for 4-5 hours</li>
                  <li>Eat healthy meals and iron-rich foods</li>
                  <li>Rest for the remainder of the day</li>
                </ul>
              </div>
              <div class="col-md-6">
                <h6><i class="fas fa-times text-danger me-2"></i>Avoid:</h6>
                <ul>
                  <li>Heavy lifting or vigorous exercise for 24 hours</li>
                  <li>Smoking or alcohol for 24 hours</li>
                  <li>Driving if you feel lightheaded</li>
                  <li>Hot showers or baths for 4-5 hours</li>
                </ul>
              </div>
            </div>
          </div>
        </section>

        <!-- FAQ Section -->
        <section id="faq" class="content-section fade-in">
          <h2 class="section-title">
            <i class="fas fa-question"></i>Frequently Asked Questions
          </h2>
          
          <div class="faq-item">
            <div class="faq-question">
              <i class="fas fa-chevron-down"></i>How long does the donation process take?
            </div>
            <div class="faq-answer">
              The entire process takes about 45-60 minutes. The actual blood donation only takes 8-10 minutes.
            </div>
          </div>
          
          <div class="faq-item">
            <div class="faq-question">
              <i class="fas fa-chevron-down"></i>Is it safe to donate blood?
            </div>
            <div class="faq-answer">
              Yes, blood donation is extremely safe. We use sterile, disposable equipment for each donor, eliminating any risk of infection.
            </div>
          </div>
          
          <div class="faq-item">
            <div class="faq-question">
              <i class="fas fa-chevron-down"></i>How often can I donate blood?
            </div>
            <div class="faq-answer">
              <ul>
                <li><strong>Whole Blood:</strong> Every 56 days (approximately 8 weeks)</li>
                <li><strong>Platelets:</strong> Every 7 days, up to 24 times per year</li>
                <li><strong>Plasma:</strong> Every 28 days, up to 13 times per year</li>
                <li><strong>Double Red Cells:</strong> Every 112 days, up to 3 times per year</li>
              </ul>
            </div>
          </div>
          
          <div class="faq-item">
            <div class="faq-question">
              <i class="fas fa-chevron-down"></i>Will I feel weak after donating?
            </div>
            <div class="faq-answer">
              Most people feel fine after donating. Some may feel slightly lightheaded, but this usually passes quickly. Your body replaces the plasma within 24 hours and red blood cells within 4-6 weeks.
            </div>
          </div>
          
          <div class="faq-item">
            <div class="faq-question">
              <i class="fas fa-chevron-down"></i>Can I donate if I'm on medication?
            </div>
            <div class="faq-answer">
              Most medications do not prevent you from donating. However, some medications like blood thinners or certain acne treatments may require a waiting period. Please disclose all medications during the screening process.
            </div>
          </div>
        </section>

        <!-- Contact Support Section -->
        <section id="contact" class="content-section fade-in">
          <h2 class="section-title">
            <i class="fas fa-headset"></i>Contact Support
          </h2>
          
          <p class="mb-4">Need more information or have specific questions? Our support team is here to help you.</p>
          
          <div class="contact-grid">
            <div class="contact-card">
              <div class="contact-icon">
                <i class="fas fa-phone"></i>
              </div>
              <h4>Call Us</h4>
              <p>Speak directly with our support team</p>
              <a href="tel:+1-800-BLOOD-HELP">1-800-BLOOD-HELP</a>
            </div>
            
            <div class="contact-card">
              <div class="contact-icon">
                <i class="fas fa-envelope"></i>
              </div>
              <h4>Email Us</h4>
              <p>Send us your questions and concerns</p>
              <a href="mailto:support@lifestream.org">support@lifestream.org</a>
            </div>
            
            <div class="contact-card">
              <div class="contact-icon">
                <i class="fas fa-comments"></i>
              </div>
              <h4>Live Chat</h4>
              <p>Get instant help from our team</p>
              <a href="#" id="startChat">Start Live Chat</a>
            </div>
            
            <div class="contact-card">
              <div class="contact-icon">
                <i class="fas fa-map-marker-alt"></i>
              </div>
              <h4>Visit Us</h4>
              <p>Find a donation center near you</p>
              <a href="locations.php">View Locations</a>
            </div>
          </div>
        </section>
      </div>
    </div>

    <!-- Footer -->
    <div class="footer">
      <p>&copy; 2023 LifeStream Blood Bank Management System. Your donation saves lives!</p>
      <div class="mt-2">
        <a href="donor_dashboard.php" class="text-muted me-3"><i class="fas fa-arrow-left me-1"></i>Back to Dashboard</a>
        <a href="#" class="text-muted me-3"><i class="fas fa-shield-alt me-1"></i>Privacy</a>
        <a href="#" class="text-muted"><i class="fas fa-file-contract me-1"></i>Terms</a>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
  // Smooth scrolling for navigation links
  document.querySelectorAll('.sidebar-nav a').forEach(anchor => {
    anchor.addEventListener('click', function(e) {
      e.preventDefault();
      const targetId = this.getAttribute('href');
      const targetElement = document.querySelector(targetId);
      
      if (targetElement) {
        // Update active link
        document.querySelectorAll('.sidebar-nav a').forEach(link => {
          link.classList.remove('active');
        });
        this.classList.add('active');
        
        // Scroll to section
        window.scrollTo({
          top: targetElement.offsetTop - 100,
          behavior: 'smooth'
        });
      }
    });
  });

  // FAQ toggle functionality
  document.querySelectorAll('.faq-question').forEach(question => {
    question.addEventListener('click', function() {
      const answer = this.nextElementSibling;
      const icon = this.querySelector('i');
      
      // Toggle answer visibility
      if (answer.style.display === 'block') {
        answer.style.display = 'none';
        icon.className = 'fas fa-chevron-down';
      } else {
        answer.style.display = 'block';
        icon.className = 'fas fa-chevron-up';
      }
    });
  });

  // Live chat simulation
  document.getElementById('startChat').addEventListener('click', function(e) {
    e.preventDefault();
    alert('Our live chat service is currently available during business hours (9 AM - 6 PM). Please call our helpline for immediate assistance.');
  });

  // Update active nav based on scroll position
  window.addEventListener('scroll', function() {
    const sections = document.querySelectorAll('.content-section');
    const navLinks = document.querySelectorAll('.sidebar-nav a');
    
    let currentSection = '';
    
    sections.forEach(section => {
      const sectionTop = section.offsetTop - 150;
      const sectionHeight = section.clientHeight;
      
      if (window.scrollY >= sectionTop && window.scrollY < sectionTop + sectionHeight) {
        currentSection = '#' + section.getAttribute('id');
      }
    });
    
    navLinks.forEach(link => {
      link.classList.remove('active');
      if (link.getAttribute('href') === currentSection) {
        link.classList.add('active');
      }
    });
  });

  // Add animation to elements on scroll
  const animatedElements = document.querySelectorAll('.fade-in');
  
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.style.opacity = '1';
        entry.target.style.transform = 'translateY(0)';
      }
    });
  }, { threshold: 0.1 });
  
  animatedElements.forEach(element => {
    element.style.opacity = '0';
    element.style.transform = 'translateY(20px)';
    element.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
    observer.observe(element);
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