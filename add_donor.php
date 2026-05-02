<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

$message = null;
$error = null;

// Handle donor addition
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $blood_group = strtoupper(trim($_POST['blood_group'] ?? ''));
    $password = $_POST['password'] ?? '';
    
    // Validate input
    $valid_blood_groups = ['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'];
    
    if ($name && $email && $phone && $city && $blood_group && $password) {
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            if (!in_array($blood_group, $valid_blood_groups)) {
                $error = 'Please select a valid blood group.';
            } elseif (strlen($password) < 8) {
                $error = 'Password must be at least 8 characters long.';
            } elseif (!preg_match('/^[0-9+\-\s()]+$/', $phone)) {
                $error = 'Please enter a valid phone number.';
            } else {
                // Check if email already exists
                $checkStmt = $conn->prepare('SELECT id FROM donors WHERE email = ? LIMIT 1');
                $checkStmt->bind_param('s', $email);
                $checkStmt->execute();
                $checkStmt->store_result();
                
                if ($checkStmt->num_rows > 0) {
                    $error = 'Email already exists.';
                } else {
                    $hashed = password_hash($password, PASSWORD_BCRYPT);
                    $insertStmt = $conn->prepare('INSERT INTO donors (name, blood_group, phone, email, city, password) VALUES (?, ?, ?, ?, ?, ?)');
                    $insertStmt->bind_param('ssssss', $name, $blood_group, $phone, $email, $city, $hashed);
                    
                    if ($insertStmt->execute()) {
                        $message = 'Donor added successfully!';
                    } else {
                        $error = 'Failed to add donor.';
                    }
                    $insertStmt->close();
                }
                $checkStmt->close();
            }
        } else {
            $error = 'Invalid email format.';
        }
    } else {
        $error = 'Please fill in all required fields.';
    }
}

// Get recent donors
$stmt_recent = $conn->prepare("SELECT id, name, blood_group, email, city, created_at FROM donors ORDER BY id DESC LIMIT 10");
$stmt_recent->execute();
$recent_donors = $stmt_recent->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Donor - LifeStream Admin</title>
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
        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h4><i class="fas fa-user-plus me-2"></i>Add New Donor</h4>
                    </div>
                    <div class="card-body">
                        <?php if ($message): ?>
                            <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
                        <?php endif; ?>
                        
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Full Name</label>
                                        <input type="text" name="name" class="form-control" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Email</label>
                                        <input type="email" name="email" class="form-control" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Phone</label>
                                        <input type="tel" name="phone" class="form-control" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">City</label>
                                        <input type="text" name="city" class="form-control" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Blood Group</label>
                                        <select name="blood_group" class="form-control" required>
                                            <option value="">Select Blood Group</option>
                                            <option value="A+">A+</option>
                                            <option value="A-">A-</option>
                                            <option value="B+">B+</option>
                                            <option value="B-">B-</option>
                                            <option value="O+">O+</option>
                                            <option value="O-">O-</option>
                                            <option value="AB+">AB+</option>
                                            <option value="AB-">AB-</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Password</label>
                                        <input type="password" name="password" class="form-control" required>
                                    </div>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-user-plus me-2"></i>Add Donor
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5><i class="fas fa-users me-2"></i>Recent Donors</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($recent_donors->num_rows > 0): ?>
                            <?php while ($donor = $recent_donors->fetch_assoc()): ?>
                                <div class="border-bottom pb-2 mb-2">
                                    <strong><?= htmlspecialchars($donor['name']) ?></strong><br>
                                    <small class="text-muted">
                                        <span class="badge bg-danger"><?= htmlspecialchars($donor['blood_group']) ?></span>
                                        <?= htmlspecialchars($donor['city']) ?>
                                    </small><br>
                                    <small class="text-muted"><?= htmlspecialchars($donor['email']) ?></small>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p class="text-muted">No donors yet</p>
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
</html> Lifestream




