<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

$message = null;

// Handle request status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_status'])) {
        $request_id = (int)$_POST['request_id'];
        $new_status = $_POST['status'];
        
        $stmt = $conn->prepare('UPDATE requests SET status = ? WHERE id = ?');
        $stmt->bind_param('si', $new_status, $request_id);
        if ($stmt->execute()) {
            $message = 'Request status updated successfully!';
        } else {
            $message = 'Failed to update request status.';
        }
        $stmt->close();
    }
}

// Get all requests with donor and hospital details
$requests = $conn->query("
    SELECT r.*, 
           d.name as donor_name, d.blood_group as donor_blood_group,
           h.name as hospital_name
    FROM requests r
    LEFT JOIN donors d ON r.donor_id = d.id
    LEFT JOIN hospitals h ON r.hospital_id = h.id
    ORDER BY r.requested_at DESC
");

// Get request statistics
$total_requests = $conn->query("SELECT COUNT(*) as count FROM requests")->fetch_assoc()['count'];
$pending_requests = $conn->query("SELECT COUNT(*) as count FROM requests WHERE status = 'pending'")->fetch_assoc()['count'];
$completed_requests = $conn->query("SELECT COUNT(*) as count FROM requests WHERE status = 'completed'")->fetch_assoc()['count'];
$cancelled_requests = $conn->query("SELECT COUNT(*) as count FROM requests WHERE status = 'cancelled'")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Process Requests - LifeStream Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #e53935;
            --primary-dark: #c62828;
            --success: #43a047;
            --warning: #ff9800;
        }
        body { font-family: 'Poppins', sans-serif; background: #f8f9fa; }
        .navbar { background: linear-gradient(to right, var(--primary), var(--primary-dark)) !important; }
        .card { border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        .btn-primary { background: linear-gradient(to right, var(--primary), var(--primary-dark)); border: none; }
        .status-pending { color: var(--warning); }
        .status-completed { color: var(--success); }
        .status-cancelled { color: var(--primary); }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="admin_dashboard.php">
                <i class="fas fa-tint"></i> LifeStream Admin
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="admin_dashboard.php">Dashboard</a>
                <a class="nav-link" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <?php if ($message): ?>
            <div class="alert alert-info"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        
        <!-- Statistics -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title text-primary"><?= $total_requests ?></h5>
                        <p class="card-text">Total Requests</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title text-warning"><?= $pending_requests ?></h5>
                        <p class="card-text">Pending</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title text-success"><?= $completed_requests ?></h5>
                        <p class="card-text">Completed</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title text-danger"><?= $cancelled_requests ?></h5>
                        <p class="card-text">Cancelled</p>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h4><i class="fas fa-hand-holding-heart me-2"></i>Blood Requests Management</h4>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Request ID</th>
                                <th>Hospital</th>
                                <th>Donor</th>
                                <th>Blood Group</th>
                                <th>Units</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($requests->num_rows > 0): ?>
                                <?php while ($request = $requests->fetch_assoc()): ?>
                                    <tr>
                                        <td><strong>#<?= $request['id'] ?></strong></td>
                                        <td>
                                            <?php if ($request['hospital_name']): ?>
                                                <i class="fas fa-hospital me-1"></i><?= htmlspecialchars($request['hospital_name']) ?>
                                            <?php else: ?>
                                                <span class="text-muted">N/A</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($request['donor_name']): ?>
                                                <i class="fas fa-user me-1"></i><?= htmlspecialchars($request['donor_name']) ?>
                                            <?php else: ?>
                                                <span class="text-muted">Awaiting donor</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-danger"><?= htmlspecialchars($request['blood_group']) ?></span>
                                        </td>
                                        <td><?= $request['units'] ?></td>
                                        <td><?= date('M j, Y', strtotime($request['requested_at'])) ?></td>
                                        <td>
                                            <span class="badge bg-<?= $request['status'] === 'completed' ? 'success' : ($request['status'] === 'pending' ? 'warning' : 'danger') ?>">
                                                <?= ucfirst($request['status']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="request_id" value="<?= $request['id'] ?>">
                                                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                                    <option value="pending" <?= $request['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                                    <option value="completed" <?= $request['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                                                    <option value="cancelled" <?= $request['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                                </select>
                                                <input type="hidden" name="update_status" value="1">
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted">No requests found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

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




