<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

$message = null;
$error = null;

// Handle hospital actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_hospital'])) {
        $name = trim($_POST['name'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if ($name && $address && $phone && $email && $password) {
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $checkStmt = $conn->prepare('SELECT id FROM hospitals WHERE email = ? LIMIT 1');
                $checkStmt->bind_param('s', $email);
                $checkStmt->execute();
                $checkStmt->store_result();
                
                if ($checkStmt->num_rows > 0) {
                    $error = 'Email already exists.';
                } else {
                    $hashed = password_hash($password, PASSWORD_BCRYPT);
                    $insertStmt = $conn->prepare('INSERT INTO hospitals (name, address, phone, email, password) VALUES (?, ?, ?, ?, ?)');
                    $insertStmt->bind_param('sssss', $name, $address, $phone, $email, $hashed);
                    
                    if ($insertStmt->execute()) {
                        $message = 'Hospital added successfully!';
                    } else {
                        $error = 'Failed to add hospital.';
                    }
                    $insertStmt->close();
                }
                $checkStmt->close();
            } else {
                $error = 'Invalid email format.';
            }
        } else {
            $error = 'Please fill in all required fields.';
        }
    } elseif (isset($_POST['delete_hospital'])) {
        $hospital_id = (int)$_POST['hospital_id'];
        $deleteStmt = $conn->prepare('DELETE FROM hospitals WHERE id = ?');
        $deleteStmt->bind_param('i', $hospital_id);
        if ($deleteStmt->execute()) {
            $message = 'Hospital deleted successfully!';
        } else {
            $error = 'Failed to delete hospital.';
        }
        $deleteStmt->close();
    }
}

// Get all hospitals with request counts
$hospitals = $conn->query("SELECT h.*, COUNT(r.id) as request_count FROM hospitals h LEFT JOIN requests r ON h.id = r.hospital_id GROUP BY h.id ORDER BY h.name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Hospitals - LifeStream Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #e53935;
            --primary-dark: #c62828;
        }
        body { font-family: 'Poppins', sans-serif; background: #f8f9fa; }
        .navbar { background: linear-gradient(to right, var(--primary), var(--primary-dark)) !important; }
        .card { border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        .btn-primary { background: linear-gradient(to right, var(--primary), var(--primary-dark)); border: none; }
        .hospital-card { border-left: 4px solid var(--primary); }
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
            <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h4><i class="fas fa-hospital me-2"></i>Add New Hospital</h4>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Hospital Name</label>
                                <input type="text" name="name" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Address</label>
                                <textarea name="address" class="form-control" rows="3" required></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Phone</label>
                                <input type="tel" name="phone" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Password</label>
                                <input type="password" name="password" class="form-control" required>
                            </div>
                            <button type="submit" name="add_hospital" class="btn btn-primary w-100">
                                <i class="fas fa-plus me-2"></i>Add Hospital
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h4><i class="fas fa-list me-2"></i>Registered Hospitals (<?= $hospitals->num_rows ?>)</h4>
                    </div>
                    <div class="card-body">
                        <?php if ($hospitals->num_rows > 0): ?>
                            <div class="row">
                                <?php while ($hospital = $hospitals->fetch_assoc()): ?>
                                    <div class="col-md-6 mb-3">
                                        <div class="card hospital-card">
                                            <div class="card-body">
                                                <h6 class="card-title">
                                                    <i class="fas fa-hospital me-2"></i><?= htmlspecialchars($hospital['name']) ?>
                                                </h6>
                                                <p class="card-text">
                                                    <small class="text-muted">
                                                        <i class="fas fa-map-marker-alt me-1"></i><?= htmlspecialchars($hospital['address']) ?><br>
                                                        <i class="fas fa-phone me-1"></i><?= htmlspecialchars($hospital['phone']) ?><br>
                                                        <i class="fas fa-envelope me-1"></i><?= htmlspecialchars($hospital['email']) ?><br>
                                                        <i class="fas fa-hand-holding-heart me-1"></i><?= $hospital['request_count'] ?> requests
                                                    </small>
                                                </p>
                                                <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this hospital?')">
                                                    <input type="hidden" name="hospital_id" value="<?= $hospital['id'] ?>">
                                                    <button type="submit" name="delete_hospital" class="btn btn-sm btn-danger">
                                                        <i class="fas fa-trash me-1"></i>Delete
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center text-muted py-4">
                                <i class="fas fa-hospital fa-3x mb-3"></i>
                                <p>No hospitals registered yet</p>
                            </div>
                        <?php endif; ?>
                    </div>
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




