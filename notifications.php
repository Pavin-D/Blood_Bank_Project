<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['hospital_id'])) {
    header('Location: hospital_login.php');
    exit;
}

$hospital_id = (int)$_SESSION['hospital_id'];
$hospital_name = htmlspecialchars($_SESSION['hospital_name'] ?? 'Hospital');

// Create notifications table if it doesn't exist
$conn->query("CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hospital_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info', 'warning', 'success', 'error') DEFAULT 'info',
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (hospital_id) REFERENCES hospitals(id)
)");

// Handle notification actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['mark_read'])) {
        $notification_id = (int)$_POST['notification_id'];
        $conn->query("UPDATE notifications SET is_read = TRUE WHERE id = $notification_id AND hospital_id = $hospital_id");
    } elseif (isset($_POST['mark_all_read'])) {
        $conn->query("UPDATE notifications SET is_read = TRUE WHERE hospital_id = $hospital_id");
    } elseif (isset($_POST['delete_notification'])) {
        $notification_id = (int)$_POST['notification_id'];
        $conn->query("DELETE FROM notifications WHERE id = $notification_id AND hospital_id = $hospital_id");
    } elseif (isset($_POST['clear_all'])) {
        $conn->query("DELETE FROM notifications WHERE hospital_id = $hospital_id");
    }
}

// Get notifications for this hospital
$notifications = $conn->query("SELECT * FROM notifications WHERE hospital_id = $hospital_id ORDER BY created_at DESC");

// Get notification counts
$total_notifications = $conn->query("SELECT COUNT(*) as count FROM notifications WHERE hospital_id = $hospital_id")->fetch_assoc()['count'];
$unread_notifications = $conn->query("SELECT COUNT(*) as count FROM notifications WHERE hospital_id = $hospital_id AND is_read = FALSE")->fetch_assoc()['count'];

// Auto-generate some sample notifications if none exist
if ($total_notifications == 0) {
    $sample_notifications = [
        ['New donor registered in your area', 'A new O+ blood donor has registered in your city and is available for donations.', 'success'],
        ['Blood request completed', 'Your request for 2 units of A+ blood has been fulfilled successfully.', 'success'],
        ['System maintenance scheduled', 'Scheduled maintenance will occur on Sunday from 2-4 AM. Some features may be temporarily unavailable.', 'warning'],
        ['Emergency blood shortage alert', 'There is a critical shortage of B- blood type. Please prioritize B- donors.', 'error']
    ];
    
    foreach ($sample_notifications as $notif) {
        $stmt = $conn->prepare('INSERT INTO notifications (hospital_id, title, message, type) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('isss', $hospital_id, $notif[0], $notif[1], $notif[2]);
        $stmt->execute();
        $stmt->close();
    }
    
    // Refresh notifications
    $notifications = $conn->query("SELECT * FROM notifications WHERE hospital_id = $hospital_id ORDER BY created_at DESC");
    $total_notifications = $conn->query("SELECT COUNT(*) as count FROM notifications WHERE hospital_id = $hospital_id")->fetch_assoc()['count'];
    $unread_notifications = $conn->query("SELECT COUNT(*) as count FROM notifications WHERE hospital_id = $hospital_id AND is_read = FALSE")->fetch_assoc()['count'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - LifeStream</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #4361ee;
            --primary-light: #4895ef;
            --primary-dark: #3a0ca3;
            --secondary: #f72585;
            --accent: #4cc9f0;
            --success: #4ade80;
            --warning: #f59e0b;
            --error: #ef4444;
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
        .notifications-container {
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
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: var(--card-bg);
            border-radius: 16px;
            padding: 20px;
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
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 1.5rem;
            color: white;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
        }

        .stat-card:nth-child(2) .stat-icon {
            background: linear-gradient(135deg, var(--warning) 0%, #eab308 100%);
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 0.9rem;
            color: var(--gray);
            font-weight: 500;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }

        .btn-action {
            border: none;
            border-radius: 12px;
            padding: 12px 20px;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
        }

        .btn-mark-all {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            color: white;
        }

        .btn-clear-all {
            background: linear-gradient(135deg, var(--error) 0%, #dc2626 100%);
            color: white;
        }

        .btn-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
            color: white;
        }

        /* Notifications List */
        .notifications-list {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            border: 1px solid var(--light-gray);
        }

        .notification-item {
            background: var(--card-bg);
            border: 1px solid var(--light-gray);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .notification-item::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            width: 4px;
            background: var(--primary);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .notification-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .notification-item:hover::before {
            opacity: 1;
        }

        .notification-item.unread {
            background: linear-gradient(135deg, rgba(67, 97, 238, 0.05) 0%, rgba(58, 12, 163, 0.05) 100%);
            border-left: 4px solid var(--primary);
        }

        .notification-item.success {
            border-left: 4px solid var(--success);
        }

        .notification-item.warning {
            border-left: 4px solid var(--warning);
        }

        .notification-item.error {
            border-left: 4px solid var(--error);
        }

        .notification-item.info {
            border-left: 4px solid var(--info);
        }

        .notification-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
        }

        .notification-title {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .notification-badge {
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .badge-new {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            color: white;
        }

        .badge-success {
            background: linear-gradient(135deg, var(--success) 0%, #22c55e 100%);
            color: white;
        }

        .badge-warning {
            background: linear-gradient(135deg, var(--warning) 0%, #eab308 100%);
            color: white;
        }

        .badge-error {
            background: linear-gradient(135deg, var(--error) 0%, #dc2626 100%);
            color: white;
        }

        .badge-info {
            background: linear-gradient(135deg, var(--info) 0%, #0ea5e9 100%);
            color: white;
        }

        .notification-time {
            color: var(--gray);
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .notification-message {
            color: var(--dark);
            margin-bottom: 15px;
            line-height: 1.5;
        }

        .notification-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }

        .btn-notification {
            border: none;
            border-radius: 8px;
            padding: 8px 16px;
            font-size: 0.8rem;
            font-weight: 500;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .btn-mark-read {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            color: white;
        }

        .btn-delete {
            background: linear-gradient(135deg, var(--error) 0%, #dc2626 100%);
            color: white;
        }

        .btn-notification:hover {
            transform: translateY(-2px);
            box-shadow: 0 3px 8px rgba(0, 0, 0, 0.2);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--gray);
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 20px;
            color: var(--light-gray);
            opacity: 0.5;
        }

        .empty-state h4 {
            font-weight: 600;
            margin-bottom: 10px;
            color: var(--gray);
        }

        .empty-state p {
            font-size: 1.1rem;
            margin-bottom: 0;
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
            
            .notification-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            
            .notification-actions {
                width: 100%;
                justify-content: flex-start;
            }
        }

        @media (max-width: 576px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .btn-action {
                width: 100%;
                justify-content: center;
            }
            
            .notification-item {
                padding: 15px;
            }
        }
    </style>
</head>
<body>
    <!-- Loading Spinner -->
    <div class="loading-spinner" id="loadingSpinner">
        <div class="spinner-border" role="status">
            <span class="visually-hidden">Loading Notifications...</span>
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

    <!-- Notifications Content -->
    <div class="notifications-container">
        <div class="container">
            <!-- Page Header -->
            <div class="page-header slide-up">
                <h1>Notifications Center</h1>
                <p>Stay updated with important alerts and messages for <?= $hospital_name ?></p>
            </div>

            <!-- Stats Overview -->
            <div class="stats-grid">
                <div class="stat-card fade-in" data-delay="0">
                    <div class="stat-icon">
                        <i class="fas fa-bell"></i>
                    </div>
                    <div class="stat-number"><?= $total_notifications ?></div>
                    <div class="stat-label">Total Notifications</div>
                </div>
                
                <div class="stat-card fade-in" data-delay="100">
                    <div class="stat-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div class="stat-number"><?= $unread_notifications ?></div>
                    <div class="stat-label">Unread Messages</div>
                </div>
            </div>

            <!-- Action Buttons -->
            <?php if ($total_notifications > 0): ?>
                <div class="action-buttons slide-up">
                    <?php if ($unread_notifications > 0): ?>
                        <form method="POST" class="d-inline">
                            <button type="submit" name="mark_all_read" class="btn-action btn-mark-all">
                                <i class="fas fa-check-double"></i>
                                Mark All as Read
                            </button>
                        </form>
                    <?php endif; ?>
                    
                    <form method="POST" class="d-inline">
                        <button type="submit" name="clear_all" class="btn-action btn-clear-all" onclick="return confirm('Are you sure you want to clear all notifications?')">
                            <i class="fas fa-trash"></i>
                            Clear All Notifications
                        </button>
                    </form>
                </div>
            <?php endif; ?>

            <!-- Notifications List -->
            <div class="notifications-list slide-up">
                <?php if ($notifications->num_rows > 0): ?>
                    <div class="notifications-content">
                        <?php while ($notif = $notifications->fetch_assoc()): ?>
                            <div class="notification-item <?= $notif['is_read'] ? '' : 'unread' ?> <?= $notif['type'] ?> fade-in">
                                <div class="notification-header">
                                    <div class="notification-title">
                                        <?php if (!$notif['is_read']): ?>
                                            <span class="notification-badge badge-new">New</span>
                                        <?php endif; ?>
                                        <?= htmlspecialchars($notif['title']) ?>
                                    </div>
                                    <div class="notification-time">
                                        <i class="fas fa-clock"></i>
                                        <?= date('M j, Y g:i A', strtotime($notif['created_at'])) ?>
                                    </div>
                                </div>
                                
                                <div class="notification-message">
                                    <?= htmlspecialchars($notif['message']) ?>
                                </div>
                                
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="notification-badge badge-<?= $notif['type'] ?>">
                                        <i class="fas fa-<?= $notif['type'] === 'error' ? 'exclamation-triangle' : ($notif['type'] === 'warning' ? 'exclamation-circle' : ($notif['type'] === 'success' ? 'check-circle' : 'info-circle')) ?> me-1"></i>
                                        <?= ucfirst($notif['type']) ?>
                                    </span>
                                    
                                    <div class="notification-actions">
                                        <?php if (!$notif['is_read']): ?>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="notification_id" value="<?= $notif['id'] ?>">
                                                <button type="submit" name="mark_read" class="btn-notification btn-mark-read">
                                                    <i class="fas fa-check"></i>
                                                    Mark Read
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="notification_id" value="<?= $notif['id'] ?>">
                                            <button type="submit" name="delete_notification" class="btn-notification btn-delete" onclick="return confirm('Are you sure you want to delete this notification?')">
                                                <i class="fas fa-trash"></i>
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-bell-slash"></i>
                        <h4>No Notifications</h4>
                        <p>You're all caught up! New notifications will appear here.</p>
                    </div>
                <?php endif; ?>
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
                
                // Show welcome toast if there are unread notifications
                <?php if ($unread_notifications > 0): ?>
                    showToast('You have <?= $unread_notifications ?> unread notifications', 'info');
                <?php else: ?>
                    showToast('Notifications loaded successfully', 'success');
                <?php endif; ?>
            }, 800);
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

        // Add interactivity to notification items
        const notificationItems = document.querySelectorAll('.notification-item');
        notificationItems.forEach(item => {
            item.addEventListener('click', function(e) {
                // Don't trigger if clicking action buttons
                if (!e.target.closest('.btn-notification')) {
                    const form = this.querySelector('form [name="mark_read"]');
                    if (form && !this.classList.contains('unread')) {
                        form.click();
                    }
                }
            });
            
            item.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-3px) scale(1.01)';
            });
            
            item.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(-3px)';
            });
        });

        // Add interactivity to stat cards
        const statCards = document.querySelectorAll('.stat-card');
        statCards.forEach(card => {
            card.addEventListener('click', function() {
                const label = this.querySelector('.stat-label').textContent;
                showToast(`Showing notifications for: ${label}`, 'info');
            });
        });

        // Add keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl + R for refresh
            if (e.ctrlKey && e.key === 'r') {
                e.preventDefault();
                showToast('Refreshing notifications...', 'info');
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
            
            // Ctrl + M to mark all read
            if (e.ctrlKey && e.key === 'm' && <?= $unread_notifications ?> > 0) {
                e.preventDefault();
                document.querySelector('[name="mark_all_read"]').click();
            }
        });

        // Add offline detection
        window.addEventListener('online', () => {
            showToast('Connection restored - notifications updated', 'success');
        });
        
        window.addEventListener('offline', () => {
            showToast('You are currently offline', 'error');
        });

        // Auto-refresh notifications every 30 seconds
        setInterval(() => {
            if (navigator.onLine) {
                showToast('Checking for new notifications...', 'info');
                setTimeout(() => {
                    window.location.reload();
                }, 1000);
            }
        }, 30000);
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