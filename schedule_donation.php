<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['donor_id'])) {
    header('Location: donor_login.php');
    exit;
}

$donor_id = (int)$_SESSION['donor_id'];
$donor_name = htmlspecialchars($_SESSION['donor_name'] ?? 'Donor');
$message = null;
$message_type = '';

// Handle appointment scheduling
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $appointment_date = $_POST['appointment_date'] ?? '';
    $appointment_time = $_POST['appointment_time'] ?? '';
    $location = trim($_POST['location'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    
    if ($appointment_date && $appointment_time && $location) {
        // Create appointments table if it doesn't exist
        $create_table_sql = "CREATE TABLE IF NOT EXISTS appointments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            donor_id INT NOT NULL,
            appointment_date DATE NOT NULL,
            appointment_time TIME NOT NULL,
            location VARCHAR(255) NOT NULL,
            notes TEXT,
            status ENUM('scheduled', 'completed', 'cancelled') DEFAULT 'scheduled',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (donor_id) REFERENCES donors(id)
        )";
        
        if (!$conn->query($create_table_sql)) {
            $message = 'Database error: Unable to create appointments table.';
            $message_type = 'danger';
        }
        
        if (!$conn->error) {
            $stmt = $conn->prepare('INSERT INTO appointments (donor_id, appointment_date, appointment_time, location, notes) VALUES (?, ?, ?, ?, ?)');
            if ($stmt) {
                $stmt->bind_param('issss', $donor_id, $appointment_date, $appointment_time, $location, $notes);
                if ($stmt->execute()) {
                    $message = 'Appointment scheduled successfully!';
                    $message_type = 'success';
                } else {
                    $message = 'Failed to schedule appointment. Please try again.';
                    $message_type = 'danger';
                }
                $stmt->close();
            } else {
                $message = 'Database error: Unable to prepare statement.';
                $message_type = 'danger';
            }
        }
    } else {
        $message = 'Please fill in all required fields.';
        $message_type = 'warning';
    }
}

// Ensure appointments table exists before querying (handles first-time visits without POST)
$create_table_sql = "CREATE TABLE IF NOT EXISTS appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    donor_id INT NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    location VARCHAR(255) NOT NULL,
    notes TEXT,
    status ENUM('scheduled', 'completed', 'cancelled') DEFAULT 'scheduled',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (donor_id) REFERENCES donors(id)
)";

if (!$conn->query($create_table_sql)) {
    die('Database error: Unable to create appointments table.');
}

// Get donor's upcoming appointments
$stmt = $conn->prepare("SELECT * FROM appointments WHERE donor_id = ? AND appointment_date >= CURDATE() AND status = 'scheduled' ORDER BY appointment_date, appointment_time");
$stmt->bind_param('i', $donor_id);
$stmt->execute();
$appointments = $stmt->get_result();

// Get appointment statistics
$stmt_total = $conn->prepare("SELECT COUNT(*) as total FROM appointments WHERE donor_id = ?");
$stmt_total->bind_param('i', $donor_id);
$stmt_total->execute();
$total_appointments = $stmt_total->get_result()->fetch_assoc()['total'];

$upcoming_count = $appointments->num_rows;

$stmt_completed = $conn->prepare("SELECT COUNT(*) as completed FROM appointments WHERE donor_id = ? AND status = 'completed'");
$stmt_completed->bind_param('i', $donor_id);
$stmt_completed->execute();
$completed_count = $stmt_completed->get_result()->fetch_assoc()['completed'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedule Donation - LifeStream</title>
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
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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
            text-align: center;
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
            margin: 0 auto 1rem;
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

        /* Main Content Grid */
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
        .card-custom {
            background: white;
            border-radius: var(--radius-lg);
            padding: 2rem;
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .card-custom::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        }

        .card-custom:hover {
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
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.1);
        }

        .form-select {
            border-radius: 8px;
            padding: 12px 16px;
            border: 2px solid var(--border);
            transition: var(--transition);
            font-size: 1rem;
        }

        .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.1);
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

        .alert-warning {
            background: #fffbeb;
            color: var(--warning);
            border-left-color: var(--warning);
        }

        /* Appointment List */
        .appointment-list {
            max-height: 500px;
            overflow-y: auto;
        }

        .appointment-item {
            background: var(--light);
            border-radius: var(--radius);
            padding: 1.25rem;
            margin-bottom: 1rem;
            border: 1px solid var(--border);
            transition: var(--transition);
            position: relative;
        }

        .appointment-item:hover {
            transform: translateX(4px);
            box-shadow: var(--shadow);
        }

        .appointment-item::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
            background: linear-gradient(to bottom, var(--primary), var(--primary-dark));
            border-radius: var(--radius) 0 0 var(--radius);
        }

        .appointment-date {
            font-weight: 700;
            color: var(--dark);
            font-size: 1.1rem;
            margin-bottom: 0.25rem;
        }

        .appointment-time {
            color: var(--primary);
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .appointment-location {
            color: var(--dark-light);
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .appointment-notes {
            color: var(--gray);
            font-size: 0.85rem;
            font-style: italic;
        }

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
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            }
            
            .card-custom {
                padding: 1.5rem;
            }
        }

        @media (max-width: 576px) {
            .navbar-brand span {
                display: none;
            }
            
            .stats-grid {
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
                        <a class="nav-link" href="donation_history.php">
                            <i class="fas fa-history me-2"></i>Donation History
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="#">
                            <i class="fas fa-calendar-plus me-2"></i>Schedule Donation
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
                    <h1>Schedule Donation</h1>
                    <p>Book your next blood donation appointment and save lives</p>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card fade-in">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-value"><?php echo $total_appointments; ?></div>
                    <div class="stat-label">Total Appointments</div>
                </div>
                
                <div class="stat-card fade-in" style="animation-delay: 0.1s;">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-value"><?php echo $upcoming_count; ?></div>
                    <div class="stat-label">Upcoming</div>
                </div>
                
                <div class="stat-card fade-in" style="animation-delay: 0.2s;">
                    <div class="stat-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-value"><?php echo $completed_count; ?></div>
                    <div class="stat-label">Completed</div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="content-grid">
                <!-- Schedule Form -->
                <div class="card-custom fade-in">
                    <div class="card-header-custom">
                        <h3 class="card-title">
                            <i class="fas fa-calendar-plus"></i>Schedule New Appointment
                        </h3>
                    </div>
                    
                    <?php if ($message): ?>
                        <div class="alert alert-<?php echo $message_type === 'success' ? 'success' : ($message_type === 'warning' ? 'warning' : 'danger'); ?>">
                            <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : ($message_type === 'warning' ? 'exclamation-triangle' : 'exclamation-circle'); ?> fa-lg"></i>
                            <div><?php echo htmlspecialchars($message); ?></div>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="appointment_date" class="form-label">
                                        <i class="fas fa-calendar-day"></i>Appointment Date
                                    </label>
                                    <input type="date" name="appointment_date" id="appointment_date" class="form-control" 
                                           required min="<?= date('Y-m-d') ?>" 
                                           onfocus="this.showPicker()">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="appointment_time" class="form-label">
                                        <i class="fas fa-clock"></i>Appointment Time
                                    </label>
                                    <input type="time" name="appointment_time" id="appointment_time" class="form-control" 
                                           required onfocus="this.showPicker()">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="location" class="form-label">
                                <i class="fas fa-map-marker-alt"></i>Donation Location
                            </label>
                            <select name="location" id="location" class="form-select" required>
                                <option value="">Select Donation Center</option>
                                <option value="Main Blood Center">Main Blood Center</option>
                                <option value="City Hospital">City Hospital</option>
                                <option value="Community Center">Community Center</option>
                                <option value="Mobile Unit - Downtown">Mobile Unit - Downtown</option>
                                <option value="Mobile Unit - Westside">Mobile Unit - Westside</option>
                                <option value="University Campus">University Campus</option>
                                <option value="Corporate Center">Corporate Center</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="notes" class="form-label">
                                <i class="fas fa-sticky-note"></i>Additional Notes
                            </label>
                            <textarea name="notes" id="notes" class="form-control" rows="3" 
                                      placeholder="Any special requirements, dietary restrictions, or notes for our staff..."></textarea>
                            <small class="form-text text-muted">Optional: Let us know if you have any specific requirements</small>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-calendar-check"></i>Schedule Donation Appointment
                        </button>
                    </form>
                </div>

                <!-- Upcoming Appointments -->
                <div class="card-custom fade-in" style="animation-delay: 0.2s;">
                    <div class="card-header-custom">
                        <h3 class="card-title">
                            <i class="fas fa-calendar-alt"></i>Upcoming Appointments
                        </h3>
                    </div>
                    
                    <div class="appointment-list">
                        <?php if ($appointments->num_rows > 0): ?>
                            <?php while ($apt = $appointments->fetch_assoc()): ?>
                                <div class="appointment-item fade-in">
                                    <div class="appointment-date">
                                        <?= date('F j, Y', strtotime($apt['appointment_date'])) ?>
                                    </div>
                                    <div class="appointment-time">
                                        <i class="fas fa-clock me-1"></i>
                                        <?= date('g:i A', strtotime($apt['appointment_time'])) ?>
                                    </div>
                                    <div class="appointment-location">
                                        <i class="fas fa-map-marker-alt"></i>
                                        <?= htmlspecialchars($apt['location']) ?>
                                    </div>
                                    <?php if (!empty($apt['notes'])): ?>
                                        <div class="appointment-notes">
                                            <i class="fas fa-comment me-1"></i>
                                            "<?= htmlspecialchars($apt['notes']) ?>"
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-calendar-times"></i>
                                <h4>No Upcoming Appointments</h4>
                                <p>Schedule your first donation appointment to get started</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="footer">
                <p>&copy; 2023 LifeStream Blood Bank Management System. Your donation can save up to 3 lives.</p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add interactive features
        document.addEventListener('DOMContentLoaded', function() {
            // Set minimum time to current time if today is selected
            const dateInput = document.getElementById('appointment_date');
            const timeInput = document.getElementById('appointment_time');
            
            dateInput.addEventListener('change', function() {
                const today = new Date().toISOString().split('T')[0];
                if (this.value === today) {
                    const now = new Date();
                    const currentTime = now.getHours().toString().padStart(2, '0') + ':' + 
                                      now.getMinutes().toString().padStart(2, '0');
                    timeInput.min = currentTime;
                } else {
                    timeInput.removeAttribute('min');
                }
            });

            // Add animation to form elements
            const formElements = document.querySelectorAll('.form-control, .form-select');
            formElements.forEach(element => {
                element.addEventListener('focus', function() {
                    this.parentElement.classList.add('focused');
                });
                
                element.addEventListener('blur', function() {
                    this.parentElement.classList.remove('focused');
                });
            });

            // Add loading state to submit button
            const form = document.querySelector('form');
            form.addEventListener('submit', function() {
                const submitBtn = this.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;
                
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Scheduling...';
                submitBtn.disabled = true;
                
                // Re-enable after 5 seconds in case of error
                setTimeout(() => {
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }, 5000);
            });

            // Add subtle animations to cards
            const cards = document.querySelectorAll('.card-custom');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 200);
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