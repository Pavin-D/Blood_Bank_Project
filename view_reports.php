<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

// Get comprehensive statistics
$total_donors = $conn->query("SELECT COUNT(*) as count FROM donors")->fetch_assoc()['count'];
$total_hospitals = $conn->query("SELECT COUNT(*) as count FROM hospitals")->fetch_assoc()['count'];
$total_requests = $conn->query("SELECT COUNT(*) as count FROM requests")->fetch_assoc()['count'];
$completed_requests = $conn->query("SELECT COUNT(*) as count FROM requests WHERE status = 'completed'")->fetch_assoc()['count'];

// Blood group distribution
$blood_group_stats = $conn->query("SELECT blood_group, COUNT(*) as count FROM donors GROUP BY blood_group ORDER BY count DESC");

// Monthly statistics - using requested_at from requests table
$monthly_stats = $conn->query("SELECT DATE_FORMAT(requested_at, '%Y-%m') as month, COUNT(*) as count FROM requests WHERE requested_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH) GROUP BY month ORDER BY month");

// Top hospitals by requests
$top_hospitals = $conn->query("SELECT h.name, COUNT(r.id) as request_count FROM hospitals h LEFT JOIN requests r ON h.id = r.hospital_id GROUP BY h.id ORDER BY request_count DESC LIMIT 5");

// Recent activity - using current timestamp since created_at doesn't exist
$recent_donors = $conn->query("SELECT name FROM donors ORDER BY id DESC LIMIT 5");
$recent_hospitals = $conn->query("SELECT name FROM hospitals ORDER BY id DESC LIMIT 5");

// Calculate performance metrics
$success_rate = $total_requests > 0 ? round(($completed_requests / $total_requests) * 100, 1) : 0;
$lives_saved = $completed_requests * 3;
$avg_requests_donor = $total_donors > 0 ? round($total_requests / $total_donors, 1) : 0;
$avg_requests_hospital = $total_hospitals > 0 ? round($total_requests / $total_hospitals, 1) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics Dashboard - LifeStream Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: var(--radius-lg);
            padding: 2rem;
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
            transition: var(--transition);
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
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        }

        .stat-card:nth-child(2)::before {
            background: linear-gradient(135deg, var(--info), #0e7490);
        }

        .stat-card:nth-child(3)::before {
            background: linear-gradient(135deg, var(--warning), #b45309);
        }

        .stat-card:nth-child(4)::before {
            background: linear-gradient(135deg, var(--success), #15803d);
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-xl);
        }

        .stat-card-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .stat-info h3 {
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--gray);
            margin-bottom: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--dark);
            line-height: 1;
            margin-bottom: 0.25rem;
        }

        .stat-trend {
            font-size: 0.8rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .trend-up { color: var(--success); }
        .trend-down { color: var(--primary); }

        .stat-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: white;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        }

        .stat-card:nth-child(2) .stat-icon {
            background: linear-gradient(135deg, var(--info), #0e7490);
        }

        .stat-card:nth-child(3) .stat-icon {
            background: linear-gradient(135deg, var(--warning), #b45309);
        }

        .stat-card:nth-child(4) .stat-icon {
            background: linear-gradient(135deg, var(--success), #15803d);
        }

        /* Charts Grid */
        .charts-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        @media (max-width: 992px) {
            .charts-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Chart Cards */
        .chart-card {
            background: white;
            border-radius: var(--radius-lg);
            padding: 2rem;
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .chart-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        }

        .chart-card:hover {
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

        /* Content Grid */
        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        @media (max-width: 768px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }

        /* List Cards */
        .list-card {
            background: white;
            border-radius: var(--radius-lg);
            padding: 2rem;
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
            transition: var(--transition);
        }

        .list-card:hover {
            box-shadow: var(--shadow-lg);
        }

        .list-item {
            display: flex;
            align-items: center;
            padding: 1rem 0;
            border-bottom: 1px solid var(--border);
            transition: var(--transition);
        }

        .list-item:hover {
            background: var(--primary-light);
            margin: 0 -1rem;
            padding: 1rem 1rem;
            border-radius: var(--radius);
        }

        .list-item:last-child {
            border-bottom: none;
        }

        .list-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
            font-size: 1rem;
            color: white;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        }

        .list-item:nth-child(2) .list-icon {
            background: linear-gradient(135deg, var(--info), #0e7490);
        }

        .list-item:nth-child(3) .list-icon {
            background: linear-gradient(135deg, var(--success), #15803d);
        }

        .list-info {
            flex: 1;
        }

        .list-info h5 {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 0.25rem;
            color: var(--dark);
        }

        .list-info p {
            font-size: 0.9rem;
            color: var(--gray);
            margin-bottom: 0;
        }

        .list-badge {
            background: var(--primary-light);
            color: var(--primary);
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        /* Performance Metrics */
        .performance-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .metric-card {
            background: white;
            border-radius: var(--radius-lg);
            padding: 2rem;
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
            transition: var(--transition);
            text-align: center;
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
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        }

        .metric-card:nth-child(2)::before {
            background: linear-gradient(135deg, var(--info), #0e7490);
        }

        .metric-card:nth-child(3)::before {
            background: linear-gradient(135deg, var(--warning), #b45309);
        }

        .metric-card:nth-child(4)::before {
            background: linear-gradient(135deg, var(--success), #15803d);
        }

        .metric-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-xl);
        }

        .metric-value {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--dark);
            line-height: 1;
            margin-bottom: 0.5rem;
        }

        .metric-card:nth-child(1) .metric-value { color: var(--success); }
        .metric-card:nth-child(2) .metric-value { color: var(--info); }
        .metric-card:nth-child(3) .metric-value { color: var(--warning); }
        .metric-card:nth-child(4) .metric-value { color: var(--primary); }

        .metric-label {
            color: var(--gray);
            font-weight: 500;
            font-size: 0.9rem;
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
            
            .performance-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 576px) {
            .navbar-brand span {
                display: none;
            }
            
            .performance-grid {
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

        /* Chart Container */
        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }
    </style>
</head>
<body>
<!-- Navigation -->
<nav class="navbar navbar-expand-lg navbar-light sticky-top">
    <div class="container">
        <a class="navbar-brand" href="admin_dashboard.php">
            <i class="fas fa-heart-pulse"></i>
            <span>LifeStream Admin</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link" href="admin_dashboard.php">
                        <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="#">
                        <i class="fas fa-chart-bar me-2"></i>Analytics
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="admin_donors.php">
                        <i class="fas fa-users me-2"></i>Donors
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="admin_hospitals.php">
                        <i class="fas fa-hospital me-2"></i>Hospitals
                    </a>
                </li>
                <li class="nav-item">
                    <div class="user-info">
                        <i class="fas fa-user-shield"></i>
                        <span>Hello, Admin</span>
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
                <h1>Analytics Dashboard</h1>
                <p>Comprehensive insights and performance metrics for LifeStream</p>
            </div>
        </div>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card fade-in">
                <div class="stat-card-content">
                    <div class="stat-info">
                        <h3>Total Donors</h3>
                        <div class="stat-number"><?= $total_donors ?></div>
                        <div class="stat-trend trend-up">
                            <i class="fas fa-arrow-up"></i>
                            <span>Active donors</span>
                        </div>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
            </div>
            
            <div class="stat-card fade-in" style="animation-delay: 0.1s;">
                <div class="stat-card-content">
                    <div class="stat-info">
                        <h3>Partner Hospitals</h3>
                        <div class="stat-number"><?= $total_hospitals ?></div>
                        <div class="stat-trend trend-up">
                            <i class="fas fa-arrow-up"></i>
                            <span>Network growth</span>
                        </div>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-hospital"></i>
                    </div>
                </div>
            </div>
            
            <div class="stat-card fade-in" style="animation-delay: 0.2s;">
                <div class="stat-card-content">
                    <div class="stat-info">
                        <h3>Total Requests</h3>
                        <div class="stat-number"><?= $total_requests ?></div>
                        <div class="stat-trend trend-up">
                            <i class="fas fa-arrow-up"></i>
                            <span>Demand trend</span>
                        </div>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-hand-holding-heart"></i>
                    </div>
                </div>
            </div>
            
            <div class="stat-card fade-in" style="animation-delay: 0.3s;">
                <div class="stat-card-content">
                    <div class="stat-info">
                        <h3>Completed</h3>
                        <div class="stat-number"><?= $completed_requests ?></div>
                        <div class="stat-trend trend-up">
                            <i class="fas fa-arrow-up"></i>
                            <span>Successful deliveries</span>
                        </div>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Performance Metrics -->
        <div class="performance-grid">
            <div class="metric-card fade-in">
                <div class="metric-value"><?= $success_rate ?>%</div>
                <div class="metric-label">Success Rate</div>
            </div>
            
            <div class="metric-card fade-in" style="animation-delay: 0.1s;">
                <div class="metric-value"><?= $lives_saved ?></div>
                <div class="metric-label">Lives Saved</div>
            </div>
            
            <div class="metric-card fade-in" style="animation-delay: 0.2s;">
                <div class="metric-value"><?= $avg_requests_donor ?></div>
                <div class="metric-label">Avg Requests/Donor</div>
            </div>
            
            <div class="metric-card fade-in" style="animation-delay: 0.3s;">
                <div class="metric-value"><?= $avg_requests_hospital ?></div>
                <div class="metric-label">Avg Requests/Hospital</div>
            </div>
        </div>

        <!-- Charts Grid -->
        <div class="charts-grid">
            <!-- Blood Group Distribution -->
            <div class="chart-card fade-in">
                <div class="card-header-custom">
                    <h3 class="card-title">
                        <i class="fas fa-tint"></i>Blood Group Distribution
                    </h3>
                </div>
                <div class="chart-container">
                    <canvas id="bloodGroupChart"></canvas>
                </div>
            </div>
            
            <!-- Monthly Trends -->
            <div class="chart-card fade-in" style="animation-delay: 0.1s;">
                <div class="card-header-custom">
                    <h3 class="card-title">
                        <i class="fas fa-chart-line"></i>Monthly Request Trends
                    </h3>
                </div>
                <div class="chart-container">
                    <canvas id="monthlyChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Content Grid -->
        <div class="content-grid">
            <!-- Top Hospitals -->
            <div class="list-card fade-in">
                <div class="card-header-custom">
                    <h3 class="card-title">
                        <i class="fas fa-hospital"></i>Top Hospitals by Requests
                    </h3>
                </div>
                <?php if ($top_hospitals->num_rows > 0): ?>
                    <?php while ($hospital = $top_hospitals->fetch_assoc()): ?>
                        <div class="list-item">
                            <div class="list-icon">
                                <i class="fas fa-hospital"></i>
                            </div>
                            <div class="list-info">
                                <h5><?= htmlspecialchars($hospital['name']) ?></h5>
                                <p><?= $hospital['request_count'] ?> blood requests</p>
                            </div>
                            <span class="list-badge">#<?= $hospital['request_count'] ?></span>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-hospital fa-2x mb-3"></i>
                        <p>No hospital data available</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Recent Activity -->
            <div class="list-card fade-in" style="animation-delay: 0.1s;">
                <div class="card-header-custom">
                    <h3 class="card-title">
                        <i class="fas fa-history"></i>Recent Registrations
                    </h3>
                </div>
                <?php if ($recent_donors->num_rows > 0 || $recent_hospitals->num_rows > 0): ?>
                    <?php 
                    // Combine recent donors and hospitals
                    $recent_donors->data_seek(0);
                    while ($donor = $recent_donors->fetch_assoc()): ?>
                        <div class="list-item">
                            <div class="list-icon" style="background: linear-gradient(135deg, var(--primary), var(--primary-dark))">
                                <i class="fas fa-user"></i>
                            </div>
                            <div class="list-info">
                                <h5><?= htmlspecialchars($donor['name']) ?></h5>
                                <p>New donor registered</p>
                            </div>
                            <small class="text-muted">Recent</small>
                        </div>
                    <?php endwhile; ?>
                    
                    <?php 
                    $recent_hospitals->data_seek(0);
                    while ($hospital = $recent_hospitals->fetch_assoc()): ?>
                        <div class="list-item">
                            <div class="list-icon" style="background: linear-gradient(135deg, var(--info), #0e7490)">
                                <i class="fas fa-hospital"></i>
                            </div>
                            <div class="list-info">
                                <h5><?= htmlspecialchars($hospital['name']) ?></h5>
                                <p>New hospital joined</p>
                            </div>
                            <small class="text-muted">Recent</small>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-clock fa-2x mb-3"></i>
                        <p>No recent registrations</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p>&copy; 2023 LifeStream Blood Bank Management System. Data-driven decisions save lives.</p>
        </div>
    </div>
</div>

<script>
    // Blood Group Chart
    const bloodGroupCtx = document.getElementById('bloodGroupChart').getContext('2d');
    const bloodGroupData = {
        labels: [<?php 
            $blood_group_stats->data_seek(0);
            $labels = [];
            $data = [];
            while ($stat = $blood_group_stats->fetch_assoc()) {
                $labels[] = "'" . $stat['blood_group'] . "'";
                $data[] = $stat['count'];
            }
            echo implode(',', $labels);
        ?>],
        datasets: [{
            data: [<?= implode(',', $data) ?>],
            backgroundColor: [
                '#dc2626', '#2563eb', '#16a34a', '#d97706',
                '#7c3aed', '#0891b2', '#92400e', '#374151'
            ],
            borderWidth: 2,
            borderColor: '#ffffff'
        }]
    };
    
    new Chart(bloodGroupCtx, {
        type: 'doughnut',
        data: bloodGroupData,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: 20,
                        usePointStyle: true
                    }
                }
            },
            cutout: '60%'
        }
    });

    // Monthly Chart
    const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
    const monthlyData = {
        labels: [<?php 
            $monthly_stats->data_seek(0);
            $months = [];
            $counts = [];
            while ($stat = $monthly_stats->fetch_assoc()) {
                $months[] = "'" . date('M Y', strtotime($stat['month'] . '-01')) . "'";
                $counts[] = $stat['count'];
            }
            echo implode(',', $months);
        ?>],
        datasets: [{
            label: 'Blood Requests',
            data: [<?= implode(',', $counts) ?>],
            borderColor: '#dc2626',
            backgroundColor: 'rgba(220, 38, 38, 0.1)',
            borderWidth: 3,
            fill: true,
            tension: 0.4,
            pointBackgroundColor: '#dc2626',
            pointBorderColor: '#ffffff',
            pointBorderWidth: 2,
            pointRadius: 5
        }]
    };
    
    new Chart(monthlyCtx, {
        type: 'line',
        data: monthlyData,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0, 0, 0, 0.05)'
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            },
            plugins: {
                legend: {
                    display: false
                }
            }
        }
    });

    // Add animations
    document.addEventListener('DOMContentLoaded', function() {
        // Animate stats counter
        const statNumbers = document.querySelectorAll('.stat-number');
        statNumbers.forEach(stat => {
            const target = parseInt(stat.textContent);
            let current = 0;
            const increment = target / 50;
            const timer = setInterval(() => {
                current += increment;
                if (current >= target) {
                    current = target;
                    clearInterval(timer);
                }
                stat.textContent = Math.floor(current);
            }, 30);
        });

        // Add hover effects
        const interactiveElements = document.querySelectorAll('.stat-card, .metric-card, .chart-card, .list-card, .list-item');
        interactiveElements.forEach(element => {
            element.addEventListener('mouseenter', function() {
                if (this.classList.contains('list-item')) {
                    return; // Skip list items as they have their own hover
                }
                this.style.transform = 'translateY(-4px)';
            });
            
            element.addEventListener('mouseleave', function() {
                if (this.classList.contains('list-item')) {
                    return;
                }
                this.style.transform = 'translateY(0)';
            });
        });

        // Add loading animation to elements
        const animatedElements = document.querySelectorAll('.fade-in');
        animatedElements.forEach((element, index) => {
            element.style.opacity = '0';
            element.style.transform = 'translateY(20px)';
            
            setTimeout(() => {
                element.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
                element.style.opacity = '1';
                element.style.transform = 'translateY(0)';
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