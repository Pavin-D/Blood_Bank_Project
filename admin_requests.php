<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['admin_id'])) {
	header('Location: admin_login.php');
	exit;
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$id = (int)($_POST['id'] ?? 0);
	$status = $_POST['status'] ?? '';
	if ($id > 0 && in_array($status, ['pending','completed','cancelled'], true)) {
		$upd = $conn->prepare("UPDATE requests SET status = ? WHERE id = ?");
		$upd->bind_param('si', $status, $id);
		if ($upd->execute()) { $success = 'Request updated'; } else { $error = 'Error updating request: ' . $upd->error; }
		$upd->close();
	} else {
		$error = 'Invalid input';
	}
}

$sql = "SELECT r.id, r.blood_group, r.units, r.status, r.requested_at,
		d.name AS donor_name, h.name AS hospital_name
		FROM requests r
		LEFT JOIN donors d ON d.id = r.donor_id
		LEFT JOIN hospitals h ON h.id = r.hospital_id
		ORDER BY r.requested_at DESC";
$requests = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin - Requests</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root { --primary:#e53935; --primary-dark:#c62828; --dark:#212121; --success:#43a047; --warning:#ff9800; }
body{font-family:'Poppins',sans-serif;background:#f8f9fa;color:var(--dark)}
.navbar{background:linear-gradient(to right,var(--primary),var(--primary-dark))!important}
.dashboard{padding:30px 0}
.table thead th{background:linear-gradient(to right,var(--primary),var(--primary-dark));color:#fff;border:none}
.badge{font-weight:600}
</style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark">
  <div class="container">
    <a class="navbar-brand" href="admin_dashboard.php"><i class="fas fa-tint me-2"></i>LifeStream Admin</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav"><span class="navbar-toggler-icon"></span></button>
    <div id="nav" class="collapse navbar-collapse">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><a class="nav-link" href="admin_dashboard.php">Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="admin_donors.php">Donors</a></li>
        <li class="nav-item"><a class="nav-link" href="admin_hospitals.php">Hospitals</a></li>
        <li class="nav-item"><a class="nav-link active" href="#">Requests</a></li>
        <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
      </ul>
    </div>
  </div>
</nav>

<div class="dashboard">
  <div class="container">
    <h1 class="h3 mb-3">Manage Requests</h1>

    <?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

    <div class="card p-3">
      <div class="table-responsive">
        <table class="table align-middle">
          <thead>
            <tr>
              <th>ID</th><th>Hospital</th><th>Donor</th><th>Blood</th><th>Units</th><th>Date</th><th>Status</th><th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($requests && $requests->num_rows > 0): while($r = $requests->fetch_assoc()): ?>
              <tr>
                <td>#<?php echo (int)$r['id']; ?></td>
                <td><?php echo htmlspecialchars($r['hospital_name'] ?? ''); ?></td>
                <td><?php echo htmlspecialchars($r['donor_name'] ?? 'Awaiting'); ?></td>
                <td><span class="badge bg-danger"><?php echo htmlspecialchars($r['blood_group']); ?></span></td>
                <td><?php echo (int)$r['units']; ?></td>
                <td><?php echo date('M j, Y', strtotime($r['requested_at'] ?? 'now')); ?></td>
                <td>
                  <?php $status = $r['status']; ?>
                  <span class="badge <?php echo $status==='completed'?'bg-success':($status==='pending'?'bg-warning text-dark':'bg-secondary'); ?>"><?php echo ucfirst($status); ?></span>
                </td>
                <td>
                  <form method="post" class="d-flex gap-2">
                    <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
                    <select name="status" class="form-select form-select-sm" style="width:auto">
                      <option value="pending" <?php if($status==='pending') echo 'selected'; ?>>Pending</option>
                      <option value="completed" <?php if($status==='completed') echo 'selected'; ?>>Completed</option>
                      <option value="cancelled" <?php if($status==='cancelled') echo 'selected'; ?>>Cancelled</option>
                    </select>
                    <button class="btn btn-sm btn-primary" type="submit">Update</button>
                  </form>
                </td>
              </tr>
            <?php endwhile; else: ?>
              <tr><td colspan="8" class="text-center text-muted py-4">No requests found.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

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

