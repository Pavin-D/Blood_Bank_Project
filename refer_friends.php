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

// Create referrals table if it doesn't exist
$conn->query("CREATE TABLE IF NOT EXISTS referrals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    referrer_id INT NOT NULL,
    friend_name VARCHAR(100) NOT NULL,
    friend_email VARCHAR(100) NOT NULL,
    friend_phone VARCHAR(15),
    status ENUM('pending', 'registered', 'donated') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (referrer_id) REFERENCES donors(id)
)");

// Handle friend referral
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $friend_name = trim($_POST['friend_name'] ?? '');
    $friend_email = trim($_POST['friend_email'] ?? '');
    $friend_phone = trim($_POST['friend_phone'] ?? '');
    
    if ($friend_name && $friend_email && filter_var($friend_email, FILTER_VALIDATE_EMAIL)) {
        $stmt = $conn->prepare('INSERT INTO referrals (referrer_id, friend_name, friend_email, friend_phone) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('isss', $donor_id, $friend_name, $friend_email, $friend_phone);
        if ($stmt->execute()) {
            $message = 'Friend referral sent successfully! Your friend will receive an invitation to join LifeStream.';
            $message_type = 'success';
        } else {
            $message = 'Failed to send referral. Please try again.';
            $message_type = 'danger';
        }
        $stmt->close();
    } else {
        $message = 'Please provide valid friend details including name and valid email address.';
        $message_type = 'warning';
    }
}

// Get referral statistics
$total_referrals = $conn->query("SELECT COUNT(*) as count FROM referrals WHERE referrer_id = $donor_id")->fetch_assoc()['count'];
$registered_friends = $conn->query("SELECT COUNT(*) as count FROM referrals WHERE referrer_id = $donor_id AND status = 'registered'")->fetch_assoc()['count'];
$donated_friends = $conn->query("SELECT COUNT(*) as count FROM referrals WHERE referrer_id = $donor_id AND status = 'donated'")->fetch_assoc()['count'];

// Get recent referrals
$recent_referrals = $conn->query("SELECT * FROM referrals WHERE referrer_id = $donor_id ORDER BY created_at DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Refer Friends - LifeStream</title>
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
        .referral-card {
            background: white;
            border-radius: var(--radius-lg);
            padding: 2rem;
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .referral-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        }

        .referral-card:hover {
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

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: var(--radius);
            padding: 1.5rem;
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
            transition: var(--transition);
            text-align: center;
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
        }

        .stat-card:nth-child(1)::before { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); }
        .stat-card:nth-child(2)::before { background: linear-gradient(135deg, var(--info), #0e7490); }
        .stat-card:nth-child(3)::before { background: linear-gradient(135deg, var(--success), #15803d); }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 1.25rem;
            color: white;
        }

        .stat-card:nth-child(1) .stat-icon { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); }
        .stat-card:nth-child(2) .stat-icon { background: linear-gradient(135deg, var(--info), #0e7490); }
        .stat-card:nth-child(3) .stat-icon { background: linear-gradient(135deg, var(--success), #15803d); }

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
            background: var(--warning-light);
            color: var(--warning);
            border-left-color: var(--warning);
        }

        /* Referral List */
        .referral-list {
            max-height: 400px;
            overflow-y: auto;
        }

        .referral-item {
            background: var(--light);
            border-radius: var(--radius);
            padding: 1.25rem;
            margin-bottom: 1rem;
            border: 1px solid var(--border);
            transition: var(--transition);
            position: relative;
        }

        .referral-item:hover {
            transform: translateX(4px);
            box-shadow: var(--shadow);
        }

        .referral-item::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
            border-radius: var(--radius) 0 0 var(--radius);
        }

        .referral-item.pending::before { background: var(--warning); }
        .referral-item.registered::before { background: var(--info); }
        .referral-item.donated::before { background: var(--success); }

        .referral-name {
            font-weight: 700;
            color: var(--dark);
            font-size: 1.1rem;
            margin-bottom: 0.25rem;
        }

        .referral-contact {
            color: var(--dark-light);
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .referral-status {
            display: inline-flex;
            align-items: center;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-pending { background: var(--warning-light); color: var(--warning); }
        .status-registered { background: var(--info-light); color: var(--info); }
        .status-donated { background: var(--success-light); color: var(--success); }

        /* Benefits List */
        .benefits-list {
            background: var(--primary-light);
            border-radius: var(--radius);
            padding: 1.5rem;
            margin-top: 2rem;
        }

        .benefit-item {
            display: flex;
            align-items: center;
            padding: 0.5rem 0;
            color: var(--dark);
        }

        .benefit-item i {
            color: var(--success);
            margin-right: 12px;
            font-size: 1.1rem;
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
            
            .referral-card {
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
                        <a class="nav-link" href="donation_history.php">
                            <i class="fas fa-history me-2"></i>Donation History
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="schedule_donation.php">
                            <i class="fas fa-calendar-plus me-2"></i>Schedule Donation
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="#">
                            <i class="fas fa-share-alt me-2"></i>Refer Friends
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
                    <h1>Refer Friends</h1>
                    <p>Spread the word and help save more lives together</p>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card fade-in">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-value"><?= $total_referrals ?></div>
                    <div class="stat-label">Total Referrals</div>
                </div>
                
                <div class="stat-card fade-in" style="animation-delay: 0.1s;">
                    <div class="stat-icon">
                        <i class="fas fa-user-check"></i>
                    </div>
                    <div class="stat-value"><?= $registered_friends ?></div>
                    <div class="stat-label">Registered</div>
                </div>
                
                <div class="stat-card fade-in" style="animation-delay: 0.2s;">
                    <div class="stat-icon">
                        <i class="fas fa-tint"></i>
                    </div>
                    <div class="stat-value"><?= $donated_friends ?></div>
                    <div class="stat-label">Donated</div>
                </div>
            </div>

            <!-- Content Grid -->
            <div class="content-grid">
                <!-- Left Column - Referral Form -->
                <div class="referral-card fade-in">
                    <div class="card-header-custom">
                        <h3 class="card-title">
                            <i class="fas fa-share-alt"></i>Invite Friends to Join
                        </h3>
                    </div>
                    
                    <?php if ($message): ?>
                        <div class="alert alert-<?php echo $message_type === 'success' ? 'success' : ($message_type === 'warning' ? 'warning' : 'danger'); ?>">
                            <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : ($message_type === 'warning' ? 'exclamation-triangle' : 'exclamation-circle'); ?> fa-lg"></i>
                            <div><?php echo htmlspecialchars($message); ?></div>
                        </div>
                    <?php endif; ?>
                    
                    <p class="text-muted mb-4">Help us grow our community of lifesavers by referring your friends. Together, we can make a bigger impact!</p>
                    
                    <form method="POST">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="friend_name" class="form-label">
                                        <i class="fas fa-user"></i>Friend's Name
                                    </label>
                                    <input type="text" name="friend_name" id="friend_name" class="form-control" 
                                           placeholder="Enter full name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="friend_email" class="form-label">
                                        <i class="fas fa-envelope"></i>Friend's Email
                                    </label>
                                    <input type="email" name="friend_email" id="friend_email" class="form-control" 
                                           placeholder="Enter email address" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="friend_phone" class="form-label">
                                <i class="fas fa-phone"></i>Friend's Phone (Optional)
                            </label>
                            <input type="tel" name="friend_phone" id="friend_phone" class="form-control" 
                                   placeholder="Enter phone number">
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-paper-plane"></i>Send Invitation
                        </button>
                    </form>

                    <!-- Benefits Section -->
                    <div class="benefits-list fade-in" style="animation-delay: 0.3s;">
                        <h6 class="mb-3" style="color: var(--primary);">
                            <i class="fas fa-gift me-2"></i>Referral Benefits
                        </h6>
                        <div class="benefit-item">
                            <i class="fas fa-check-circle"></i>
                            <span>Help save more lives in your community</span>
                        </div>
                        <div class="benefit-item">
                            <i class="fas fa-check-circle"></i>
                            <span>Build a stronger network of blood donors</span>
                        </div>
                        <div class="benefit-item">
                            <i class="fas fa-check-circle"></i>
                            <span>Get recognition as a community leader</span>
                        </div>
                        <div class="benefit-item">
                            <i class="fas fa-check-circle"></i>
                            <span>Create awareness about blood donation</span>
                        </div>
                    </div>
                </div>

                <!-- Right Column - Stats & Recent Referrals -->
                <div>
                    <!-- Recent Referrals Card -->
                    <div class="referral-card fade-in" style="animation-delay: 0.2s;">
                        <div class="card-header-custom">
                            <h3 class="card-title">
                                <i class="fas fa-history"></i>Recent Referrals
                            </h3>
                        </div>
                        
                        <div class="referral-list">
                            <?php if ($recent_referrals->num_rows > 0): ?>
                                <?php while ($ref = $recent_referrals->fetch_assoc()): ?>
                                    <div class="referral-item <?= $ref['status'] ?> fade-in">
                                        <div class="referral-name">
                                            <?= htmlspecialchars($ref['friend_name']) ?>
                                        </div>
                                        <div class="referral-contact">
                                            <i class="fas fa-envelope"></i>
                                            <?= htmlspecialchars($ref['friend_email']) ?>
                                            <?php if (!empty($ref['friend_phone'])): ?>
                                                <br><i class="fas fa-phone"></i>
                                                <?= htmlspecialchars($ref['friend_phone']) ?>
                                            <?php endif; ?>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="referral-status status-<?= $ref['status'] ?>">
                                                <i class="fas fa-<?= $ref['status'] === 'donated' ? 'tint' : ($ref['status'] === 'registered' ? 'user-check' : 'clock') ?> me-1"></i>
                                                <?= ucfirst($ref['status']) ?>
                                            </span>
                                            <small class="text-muted">
                                                <?= date('M j', strtotime($ref['created_at'])) ?>
                                            </small>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="empty-state">
                                    <i class="fas fa-users"></i>
                                    <h4>No Referrals Yet</h4>
                                    <p>Start referring friends to build your network</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="footer">
                <p>&copy; 2023 LifeStream Blood Bank Management System. Every referral brings us closer to saving more lives.</p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add interactive features
        document.addEventListener('DOMContentLoaded', function() {
            // Form submission loading state
            const form = document.querySelector('form');
            form.addEventListener('submit', function(e) {
                const submitBtn = this.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;
                
                submitBtn.innerHTML = '<div class="loading"></div> Sending Invitation...';
                submitBtn.disabled = true;
                
                // Re-enable after 5 seconds in case of error
                setTimeout(() => {
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }, 5000);
            });

            // Add hover effects to referral items
            const referralItems = document.querySelectorAll('.referral-item');
            referralItems.forEach(item => {
                item.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateX(8px)';
                });
                
                item.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateX(0)';
                });
            });

            // Add animations to cards
            const cards = document.querySelectorAll('.referral-card, .stat-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });

            // Add pulse animation to stats
            const statValues = document.querySelectorAll('.stat-value');
            statValues.forEach(stat => {
                stat.style.transition = 'transform 0.3s ease';
                stat.addEventListener('mouseenter', function() {
                    this.style.transform = 'scale(1.1)';
                });
                stat.addEventListener('mouseleave', function() {
                    this.style.transform = 'scale(1)';
                });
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