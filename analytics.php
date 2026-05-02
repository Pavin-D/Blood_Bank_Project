<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['hospital_id'])) {
    header('Location: hospital_login.php');
    exit;
}

$hospital_id = (int)$_SESSION['hospital_id'];
$hospital_name = htmlspecialchars($_SESSION['hospital_name'] ?? 'Hospital');

// Get analytics data
$total_requests = $conn->query("SELECT COUNT(*) as count FROM requests WHERE hospital_id = $hospital_id")->fetch_assoc()['count'];
$completed_requests = $conn->query("SELECT COUNT(*) as count FROM requests WHERE hospital_id = $hospital_id AND status = 'completed'")->fetch_assoc()['count'];
$pending_requests = $conn->query("SELECT COUNT(*) as count FROM requests WHERE hospital_id = $hospital_id AND status = 'pending'")->fetch_assoc()['count'];

// Blood group distribution
$blood_group_stats = $conn->query("SELECT blood_group, COUNT(*) as count FROM requests WHERE hospital_id = $hospital_id GROUP BY blood_group ORDER BY count DESC");

// Monthly requests (last 6 months)
$monthly_stats = $conn->query("SELECT DATE_FORMAT(requested_at, '%Y-%m') as month, COUNT(*) as count FROM requests WHERE hospital_id = $hospital_id AND requested_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH) GROUP BY month ORDER BY month");

// Response time analysis
$avg_response_time = $conn->query("SELECT AVG(TIMESTAMPDIFF(HOUR, requested_at, NOW())) as avg_hours FROM requests WHERE hospital_id = $hospital_id AND status = 'completed'")->fetch_assoc()['avg_hours'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics - LifeStream</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary: #4361ee;
            --primary-light: #4895ef;
            --primary-dark: #3a0ca3;
            --secondary: #f72585;
            --accent: #4cc9f0;
            --success: #4ade80;
            --warning: #f59e0b;
            --info: #06b6d4;
            --light: #f8fafc;
            --dark: #1e293b;
            --gray: #64748b;
            --light-gray: #e2e8f0;
            --card-bg: #ffffff;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f0f4ff 0%, #f8fafc 100%);
            color: var(--dark);
            min-height: 100vh;
            line-height: 1.6;
        }

        /* Navbar */
        .navbar {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            box-shadow: 0 4px 20px rgba(67, 97, 238, 0.15);
            padding: 15px 0;
        }

        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            color: white !important;
        }

        .navbar-brand i {
            margin-right: 10px;
            font-size: 1.5rem;
            color: var(--accent);
        }

        .navbar-nav .nav-link {
            font-weight: 500;
            margin: 0 5px;
            transition: all 0.3s ease;
            border-radius: 8px;
            padding: 8px 16px;
            color: rgba(255, 255, 255, 0.9) !important;
        }

        .navbar-nav .nav-link:hover {
            background: rgba(255, 255, 255, 0.15);
            transform: translateY(-2px);
        }

        /* Main Container */
        .analytics-container {
            padding: 30px 0;
        }

        .page-header {
            margin-bottom: 30px;
            text-align: center;
        }

        .page-header h1 {
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 10px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .page-header p {
            color: var(--gray);
            font-size: 1.1rem;
            margin-bottom: 0;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: var(--card-bg);
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            text-align: center;
            transition: all 0.3s ease;
            border: 1px solid var(--light-gray);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, var(--primary) 0%, var(--primary-light) 100%);
        }

        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
        }

        .stat-icon {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 1.8rem;
            color: white;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
        }

        .stat-card:nth-child(2) .stat-icon {
            background: linear-gradient(135deg, var(--success) 0%, #22c55e 100%);
        }

        .stat-card:nth-child(3) .stat-icon {
            background: linear-gradient(135deg, var(--warning) 0%, #eab308 100%);
        }

        .stat-card:nth-child(4) .stat-icon {
            background: linear-gradient(135deg, var(--info) 0%, #0ea5e9 100%);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 8px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .stat-label {
            font-size: 1rem;
            color: var(--gray);
            font-weight: 500;
        }

        /* Charts Section */
        .charts-section {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .chart-card {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            border: 1px solid var(--light-gray);
            transition: all 0.3s ease;
        }

        .chart-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.12);
        }

        .chart-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--light-gray);
        }

        .chart-header h3 {
            font-weight: 600;
            color: var(--dark);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .chart-header i {
            color: var(--primary);
            font-size: 1.2rem;
        }

        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }

        /* Insights Section */
        .insights-section {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .insight-card {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            border: 1px solid var(--light-gray);
        }

        .insight-header {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--light-gray);
        }

        .insight-header h3 {
            font-weight: 600;
            color: var(--dark);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .insight-header i {
            color: var(--primary);
            font-size: 1.2rem;
        }

        /* Table Styling */
        .table-container {
            overflow-x: auto;
            border-radius: 12px;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--light-gray);
        }

        .table {
            margin-bottom: 0;
            border-collapse: separate;
            border-spacing: 0;
        }

        .table thead th {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            font-weight: 600;
            border: none;
            padding: 18px;
            text-align: center;
            position: sticky;
            top: 0;
        }

        .table tbody td {
            padding: 18px;
            text-align: center;
            vertical-align: middle;
            border-bottom: 1px solid var(--light-gray);
            font-weight: 500;
        }

        .table tbody tr {
            transition: all 0.3s ease;
        }

        .table tbody tr:hover {
            background: rgba(67, 97, 238, 0.03);
            transform: translateY(-2px);
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
        }

        /* Alert Styling */
        .alert {
            border: none;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 15px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
        }

        .alert i {
            font-size: 1.5rem;
        }

        .alert-info {
            background: linear-gradient(135deg, rgba(6, 182, 212, 0.1) 0%, rgba(14, 165, 233, 0.1) 100%);
            color: var(--info);
            border-left: 4px solid var(--info);
        }

        .alert-warning {
            background: linear-gradient(135deg, rgba(245, 158, 11, 0.1) 0%, rgba(234, 179, 8, 0.1) 100%);
            color: var(--warning);
            border-left: 4px solid var(--warning);
        }

        .alert-success {
            background: linear-gradient(135deg, rgba(74, 222, 128, 0.1) 0%, rgba(34, 197, 94, 0.1) 100%);
            color: var(--success);
            border-left: 4px solid var(--success);
        }

        /* Badge Styling */
        .badge {
            padding: 8px 16px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.85rem;
        }

        .bg-danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%) !important;
        }

        /* Animation Classes */
        .fade-in {
            animation: fadeIn 0.6s ease-in;
        }

        .slide-up {
            animation: slideUp 0.6s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideUp {
            from { transform: translateY(30px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .charts-section {
                grid-template-columns: 1fr;
            }
            
            .insights-section {
                grid-template-columns: 1fr;
            }
            
            .chart-container {
                height: 250px;
            }
        }

        @media (max-width: 576px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .chart-container {
                height: 200px;
            }
            
            .table thead th,
            .table tbody td {
                padding: 12px 8px;
                font-size: 0.9rem;
            }
            
            .page-header h1 {
                font-size: 1.8rem;
            }
        }

        /* Loading Spinner */
        .loading-spinner {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.9);
            z-index: 9999;
            justify-content: center;
            align-items: center;
            backdrop-filter: blur(5px);
        }

        .spinner-border {
            width: 3rem;
            height: 3rem;
            color: var(--primary);
        }

        /* Toast Notifications */
        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1055;
        }

        .toast {
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.15);
            border: none;
            overflow: hidden;
            backdrop-filter: blur(10px);
        }

        .toast-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            border: none;
            font-weight: 600;
        }

        .toast-body {
            padding: 16px;
            font-weight: 500;
        }
    </style>
</head>
<body>
    <!-- Loading Spinner -->
    <div class="loading-spinner" id="loadingSpinner">
        <div class="spinner-border" role="status">
            <span class="visually-hidden">Loading Analytics...</span>
        </div>
    </div>

    <!-- Toast Container -->
    <div class="toast-container" id="toastContainer"></div>

    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="hospital_dashboard.php">
                <i class="fas fa-heartbeat"></i> LifeStream Hospital
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="hospital_dashboard.php">
                    <i class="fas fa-tachometer-alt me-1"></i> Dashboard
                </a>
                <a class="nav-link" href="logout.php">
                    <i class="fas fa-sign-out-alt me-1"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <!-- Analytics Content -->
    <div class="analytics-container">
        <div class="container">
            <!-- Page Header -->
            <div class="page-header slide-up">
                <h1>Analytics Dashboard</h1>
                <p>Comprehensive insights and performance metrics for <?= $hospital_name ?></p>
            </div>

            <!-- Key Metrics -->
            <div class="stats-grid">
                <div class="stat-card fade-in" data-delay="0">
                    <div class="stat-icon">
                        <i class="fas fa-hand-holding-heart"></i>
                    </div>
                    <div class="stat-number"><?= $total_requests ?></div>
                    <div class="stat-label">Total Requests</div>
                </div>
                
                <div class="stat-card fade-in" data-delay="100">
                    <div class="stat-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-number"><?= $completed_requests ?></div>
                    <div class="stat-label">Completed</div>
                </div>
                
                <div class="stat-card fade-in" data-delay="200">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-number"><?= $pending_requests ?></div>
                    <div class="stat-label">Pending</div>
                </div>
                
                <div class="stat-card fade-in" data-delay="300">
                    <div class="stat-icon">
                        <i class="fas fa-bolt"></i>
                    </div>
                    <div class="stat-number"><?= round($avg_response_time, 1) ?>h</div>
                    <div class="stat-label">Avg Response Time</div>
                </div>
            </div>

            <!-- Charts Section -->
            <div class="charts-section">
                <!-- Blood Group Distribution -->
                <div class="chart-card slide-up">
                    <div class="chart-header">
                        <h3><i class="fas fa-tint"></i> Blood Group Distribution</h3>
                    </div>
                    <div class="chart-container">
                        <canvas id="bloodGroupChart"></canvas>
                    </div>
                </div>
                
                <!-- Monthly Trends -->
                <div class="chart-card slide-up">
                    <div class="chart-header">
                        <h3><i class="fas fa-chart-line"></i> Monthly Request Trends</h3>
                    </div>
                    <div class="chart-container">
                        <canvas id="monthlyChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Insights Section -->
            <div class="insights-section">
                <!-- Blood Group Stats Table -->
                <div class="insight-card slide-up">
                    <div class="insight-header">
                        <h3><i class="fas fa-table"></i> Blood Group Statistics</h3>
                    </div>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Blood Group</th>
                                    <th>Requests</th>
                                    <th>Percentage</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $blood_group_stats->data_seek(0);
                                while ($stat = $blood_group_stats->fetch_assoc()): 
                                ?>
                                    <tr class="fade-in">
                                        <td><span class="badge bg-danger"><?= htmlspecialchars($stat['blood_group']) ?></span></td>
                                        <td><?= $stat['count'] ?></td>
                                        <td><?= $total_requests > 0 ? round(($stat['count'] / $total_requests) * 100, 1) : 0 ?>%</td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Performance Insights -->
                <div class="insight-card slide-up">
                    <div class="insight-header">
                        <h3><i class="fas fa-lightbulb"></i> Performance Insights</h3>
                    </div>
                    <div class="insights-content">
                        <div class="alert alert-info">
                            <i class="fas fa-chart-pie"></i>
                            <div>
                                <strong>Completion Rate:</strong><br>
                                <?= $total_requests > 0 ? round(($completed_requests / $total_requests) * 100, 1) : 0 ?>%
                            </div>
                        </div>
                        <div class="alert alert-warning">
                            <i class="fas fa-clock"></i>
                            <div>
                                <strong>Average Response Time:</strong><br>
                                <?= round($avg_response_time, 1) ?> hours
                            </div>
                        </div>
                        <div class="alert alert-success">
                            <i class="fas fa-heart"></i>
                            <div>
                                <strong>Total Lives Saved:</strong><br>
                                <?= $completed_requests * 3 ?> (estimated)
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Show loading spinner
        document.addEventListener('DOMContentLoaded', function() {
            const loadingSpinner = document.getElementById('loadingSpinner');
            loadingSpinner.style.display = 'flex';
            
            setTimeout(() => {
                loadingSpinner.style.display = 'none';
                
                // Stagger animations for cards
                const animatedCards = document.querySelectorAll('.fade-in, .slide-up');
                animatedCards.forEach(card => {
                    const delay = card.getAttribute('data-delay') || 0;
                    card.style.animationDelay = `${delay}ms`;
                });
                
                // Show welcome toast
                showToast('Analytics dashboard loaded successfully!', 'success');
            }, 1000);
        });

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
                    '#e53935', '#1a237e', '#43a047', '#ff9800',
                    '#9c27b0', '#00bcd4', '#795548', '#607d8b',
                    '#4361ee', '#4895ef', '#4cc9f0', '#f72585'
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
                            usePointStyle: true,
                            font: {
                                family: 'Poppins',
                                size: 12
                            }
                        }
                    }
                },
                cutout: '60%',
                animation: {
                    animateScale: true,
                    animateRotate: true
                }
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
                borderColor: '#4361ee',
                backgroundColor: 'rgba(67, 97, 238, 0.1)',
                tension: 0.4,
                fill: true,
                pointBackgroundColor: '#4361ee',
                pointBorderColor: '#ffffff',
                pointBorderWidth: 2,
                pointRadius: 6,
                pointHoverRadius: 8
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
                        },
                        ticks: {
                            font: {
                                family: 'Poppins'
                            }
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            font: {
                                family: 'Poppins'
                            }
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        titleFont: {
                            family: 'Poppins'
                        },
                        bodyFont: {
                            family: 'Poppins'
                        }
                    }
                },
                interaction: {
                    intersect: false,
                    mode: 'index'
                }
            }
        });

        // Toast notification function
        function showToast(message, type = 'info') {
            const toastContainer = document.getElementById('toastContainer');
            const toastId = 'toast-' + Date.now();
            
            const icons = {
                success: 'check-circle',
                error: 'exclamation-triangle',
                info: 'info-circle',
                warning: 'exclamation-circle'
            };
            
            const toastHtml = `
                <div class="toast" id="${toastId}" role="alert" aria-live="assertive" aria-atomic="true">
                    <div class="toast-header">
                        <i class="fas fa-${icons[type] || 'info-circle'} me-2"></i>
                        <strong class="me-auto">${type.charAt(0).toUpperCase() + type.slice(1)}</strong>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Close"></button>
                    </div>
                    <div class="toast-body">
                        ${message}
                    </div>
                </div>
            `;
            
            toastContainer.insertAdjacentHTML('beforeend', toastHtml);
            
            const toastElement = document.getElementById(toastId);
            const toast = new bootstrap.Toast(toastElement, { delay: 4000 });
            toast.show();
            
            // Remove toast from DOM after it's hidden
            toastElement.addEventListener('hidden.bs.toast', () => {
                toastElement.remove();
            });
        }

        // Add interactivity to stat cards
        const statCards = document.querySelectorAll('.stat-card');
        statCards.forEach(card => {
            card.addEventListener('click', function() {
                const label = this.querySelector('.stat-label').textContent;
                showToast(`Viewing detailed analytics for: ${label}`, 'info');
            });
            
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-8px) scale(1.02)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(-8px)';
            });
        });

        // Add animation to table rows
        const tableRows = document.querySelectorAll('.table tbody tr');
        tableRows.forEach((row, index) => {
            row.style.opacity = '0';
            row.style.transform = 'translateY(10px)';
            
            setTimeout(() => {
                row.style.transition = 'all 0.5s ease';
                row.style.opacity = '1';
                row.style.transform = 'translateY(0)';
            }, index * 100);
        });

        // Add keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl + R for refresh
            if (e.ctrlKey && e.key === 'r') {
                e.preventDefault();
                showToast('Refreshing analytics data...', 'info');
                setTimeout(() => {
                    window.location.reload();
                }, 500);
            }
            
            // Ctrl + D for dashboard
            if (e.ctrlKey && e.key === 'd') {
                e.preventDefault();
                showToast('Redirecting to dashboard...', 'info');
                setTimeout(() => {
                    window.location.href = 'hospital_dashboard.php';
                }, 500);
            }
        });

        // Add offline detection
        window.addEventListener('online', () => {
            showToast('Connection restored - analytics updated', 'success');
        });
        
        window.addEventListener('offline', () => {
            showToast('You are currently offline', 'error');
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