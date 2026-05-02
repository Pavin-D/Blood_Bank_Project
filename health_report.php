<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['donor_id'])) {
    header('Location: donor_login.php');
    exit;
}

$donor_id = (int)$_SESSION['donor_id'];
$donor_name = htmlspecialchars($_SESSION['donor_name'] ?? 'Donor');

// Create health_reports table if it doesn't exist
$conn->query("CREATE TABLE IF NOT EXISTS health_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    donor_id INT NOT NULL,
    report_date DATE NOT NULL,
    blood_pressure VARCHAR(20),
    heart_rate INT,
    hemoglobin_level DECIMAL(4,2),
    weight DECIMAL(5,2),
    temperature DECIMAL(4,2),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (donor_id) REFERENCES donors(id)
)");

// Get donor's health reports
$reports = $conn->query("SELECT * FROM health_reports WHERE donor_id = $donor_id ORDER BY report_date DESC LIMIT 10");

// Calculate health statistics
$latest_report = $reports->num_rows > 0 ? $reports->fetch_assoc() : null;
$reports->data_seek(0); // Reset pointer

// Get total reports count
$total_reports = $conn->query("SELECT COUNT(*) as total FROM health_reports WHERE donor_id = $donor_id")->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Health Report - LifeStream</title>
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

        /* Health Metrics */
        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .metric-card {
            background: white;
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .metric-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
        }

        .metric-card.bp::before { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); }
        .metric-card.hr::before { background: linear-gradient(135deg, var(--success), #15803d); }
        .metric-card.hb::before { background: linear-gradient(135deg, var(--warning), #b45309); }
        .metric-card.wt::before { background: linear-gradient(135deg, var(--info), #0e7490); }

        .metric-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .metric-header {
            display: flex;
            align-items: center;
            justify-content: between;
            margin-bottom: 1rem;
        }

        .metric-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            margin-right: 1rem;
        }

        .metric-card.bp .metric-icon { background: var(--primary-light); color: var(--primary); }
        .metric-card.hr .metric-icon { background: var(--success-light); color: var(--success); }
        .metric-card.hb .metric-icon { background: var(--warning-light); color: var(--warning); }
        .metric-card.wt .metric-icon { background: var(--info-light); color: var(--info); }

        .metric-title {
            font-weight: 600;
            color: var(--dark);
            font-size: 1rem;
            margin-bottom: 0.25rem;
        }

        .metric-subtitle {
            color: var(--gray);
            font-size: 0.85rem;
        }

        .metric-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark);
            line-height: 1;
            margin-bottom: 0.5rem;
        }

        .metric-status {
            display: inline-flex;
            align-items: center;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-good { background: var(--success-light); color: var(--success); }
        .status-normal { background: var(--info-light); color: var(--info); }
        .status-warning { background: var(--warning-light); color: var(--warning); }
        .status-critical { background: var(--primary-light); color: var(--primary); }

        /* Main Card */
        .main-card {
            background: white;
            border-radius: var(--radius-lg);
            padding: 2rem;
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .main-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        }

        .main-card:hover {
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

        /* Table Styles */
        .table {
            margin-bottom: 0;
            border-radius: var(--radius);
            overflow: hidden;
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
            border: none;
        }

        .badge.bg-success {
            background: linear-gradient(135deg, var(--success), #15803d) !important;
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

        /* Alert */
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

        .alert-info {
            background: var(--info-light);
            color: var(--info);
            border-left-color: var(--info);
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
            
            .stats-grid,
            .metrics-grid {
                grid-template-columns: 1fr;
            }
            
            .main-card {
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
        }

        /* Animation */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .fade-in {
            animation: fadeIn 0.6s ease-out;
        }

        /* Health Indicator */
        .health-indicator {
            width: 100%;
            height: 6px;
            background: var(--border);
            border-radius: 3px;
            overflow: hidden;
            margin-top: 0.5rem;
        }

        .health-fill {
            height: 100%;
            border-radius: 3px;
            transition: width 0.3s ease;
        }

        .fill-good { background: var(--success); width: 90%; }
        .fill-normal { background: var(--info); width: 75%; }
        .fill-warning { background: var(--warning); width: 60%; }
        .fill-critical { background: var(--primary); width: 40%; }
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
                            <i class="fas fa-file-medical me-2"></i>Health Report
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
                    <h1>Health Report</h1>
                    <p>Monitor your health metrics and donation eligibility</p>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card fade-in">
                    <div class="stat-icon">
                        <i class="fas fa-file-medical-alt"></i>
                    </div>
                    <div class="stat-value"><?php echo $total_reports; ?></div>
                    <div class="stat-label">Total Reports</div>
                </div>
                
                <div class="stat-card fade-in" style="animation-delay: 0.1s;">
                    <div class="stat-icon">
                        <i class="fas fa-heartbeat"></i>
                    </div>
                    <div class="stat-value"><?php echo $latest_report ? 'Good' : 'N/A'; ?></div>
                    <div class="stat-label">Overall Health</div>
                </div>
                
                <div class="stat-card fade-in" style="animation-delay: 0.2s;">
                    <div class="stat-icon">
                        <i class="fas fa-stethoscope"></i>
                    </div>
                    <div class="stat-value"><?php echo $latest_report ? 'Eligible' : 'Pending'; ?></div>
                    <div class="stat-label">Donation Status</div>
                </div>
            </div>

            <!-- Health Metrics -->
            <div class="metrics-grid">
                <div class="metric-card bp fade-in">
                    <div class="metric-header">
                        <div class="metric-icon">
                            <i class="fas fa-heart"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div class="metric-title">Blood Pressure</div>
                            <div class="metric-subtitle">Last check: <?php echo $latest_report ? date('M j, Y', strtotime($latest_report['report_date'])) : 'N/A'; ?></div>
                        </div>
                    </div>
                    <div class="metric-value"><?php echo $latest_report ? htmlspecialchars($latest_report['blood_pressure'] ?? '120/80') : '120/80'; ?></div>
                    <span class="metric-status status-good">
                        <i class="fas fa-check-circle me-1"></i>Normal
                    </span>
                    <div class="health-indicator">
                        <div class="health-fill fill-good"></div>
                    </div>
                </div>

                <div class="metric-card hr fade-in" style="animation-delay: 0.1s;">
                    <div class="metric-header">
                        <div class="metric-icon">
                            <i class="fas fa-heartbeat"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div class="metric-title">Heart Rate</div>
                            <div class="metric-subtitle">Beats per minute</div>
                        </div>
                    </div>
                    <div class="metric-value"><?php echo $latest_report ? ($latest_report['heart_rate'] ?? '72') : '72'; ?></div>
                    <span class="metric-status status-good">
                        <i class="fas fa-check-circle me-1"></i>Normal
                    </span>
                    <div class="health-indicator">
                        <div class="health-fill fill-good"></div>
                    </div>
                </div>

                <div class="metric-card hb fade-in" style="animation-delay: 0.2s;">
                    <div class="metric-header">
                        <div class="metric-icon">
                            <i class="fas fa-tint"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div class="metric-title">Hemoglobin</div>
                            <div class="metric-subtitle">g/dL</div>
                        </div>
                    </div>
                    <div class="metric-value"><?php echo $latest_report ? ($latest_report['hemoglobin_level'] ?? '14.2') : '14.2'; ?></div>
                    <span class="metric-status status-normal">
                        <i class="fas fa-info-circle me-1"></i>Healthy
                    </span>
                    <div class="health-indicator">
                        <div class="health-fill fill-normal"></div>
                    </div>
                </div>

                <div class="metric-card wt fade-in" style="animation-delay: 0.3s;">
                    <div class="metric-header">
                        <div class="metric-icon">
                            <i class="fas fa-weight"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div class="metric-title">Weight</div>
                            <div class="metric-subtitle">Kilograms</div>
                        </div>
                    </div>
                    <div class="metric-value"><?php echo $latest_report ? ($latest_report['weight'] ?? '70.5') : '70.5'; ?></div>
                    <span class="metric-status status-good">
                        <i class="fas fa-check-circle me-1"></i>Stable
                    </span>
                    <div class="health-indicator">
                        <div class="health-fill fill-good"></div>
                    </div>
                </div>
            </div>

            <!-- Health Reports Table -->
            <div class="main-card fade-in" style="animation-delay: 0.4s;">
                <div class="card-header-custom">
                    <h3 class="card-title">
                        <i class="fas fa-history"></i>Recent Health Reports
                    </h3>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Blood Pressure</th>
                                <th>Heart Rate</th>
                                <th>Hemoglobin</th>
                                <th>Weight</th>
                                <th>Temperature</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($reports->num_rows > 0): ?>
                                <?php while ($report = $reports->fetch_assoc()): ?>
                                    <tr class="fade-in">
                                        <td>
                                            <strong><?= date('M j, Y', strtotime($report['report_date'])) ?></strong>
                                            <br>
                                            <small class="text-muted"><?= date('g:i A', strtotime($report['created_at'])) ?></small>
                                        </td>
                                        <td>
                                            <span class="fw-bold text-dark"><?= htmlspecialchars($report['blood_pressure'] ?? 'N/A') ?></span>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-heartbeat me-2 text-success"></i>
                                                <?= $report['heart_rate'] ?? 'N/A' ?> BPM
                                            </div>
                                        </td>
                                        <td>
                                            <span class="fw-bold text-warning"><?= $report['hemoglobin_level'] ?? 'N/A' ?></span>
                                            <small class="text-muted"> g/dL</small>
                                        </td>
                                        <td>
                                            <span class="fw-bold text-info"><?= $report['weight'] ?? 'N/A' ?></span>
                                            <small class="text-muted"> kg</small>
                                        </td>
                                        <td>
                                            <span class="fw-bold text-dark"><?= $report['temperature'] ?? 'N/A' ?></span>
                                            <small class="text-muted"> °C</small>
                                        </td>
                                        <td>
                                            <span class="badge bg-success">
                                                <i class="fas fa-check-circle me-1"></i>
                                                Good
                                            </span>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7">
                                        <div class="empty-state">
                                            <i class="fas fa-file-medical"></i>
                                            <h4>No Health Reports</h4>
                                            <p>Your health reports will appear here after your donations</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Information Alert -->
            <div class="alert alert-info fade-in" style="animation-delay: 0.5s;">
                <i class="fas fa-info-circle fa-lg"></i>
                <div>
                    <strong>Health Monitoring</strong><br>
                    Your health reports are automatically updated after each donation. For detailed analysis and medical advice, please consult with your healthcare provider. Regular health checks ensure your eligibility for blood donation and help maintain optimal health.
                </div>
            </div>

            <!-- Footer -->
            <div class="footer">
                <p>&copy; 2023 LifeStream Blood Bank Management System. Your health is our priority.</p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add interactive features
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

            // Add loading animation to cards
            const cards = document.querySelectorAll('.stat-card, .metric-card, .main-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });

            // Add pulse animation to important metrics
            const importantMetrics = document.querySelectorAll('.metric-value');
            importantMetrics.forEach(metric => {
                metric.style.transition = 'transform 0.3s ease';
                metric.addEventListener('mouseenter', function() {
                    this.style.transform = 'scale(1.1)';
                });
                metric.addEventListener('mouseleave', function() {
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