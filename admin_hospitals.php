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
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($name && filter_var($email, FILTER_VALIDATE_EMAIL) && $phone && strlen($password) >= 8) {
            $check = $conn->prepare('SELECT id FROM hospitals WHERE email = ?');
            $check->bind_param('s', $email);
            $check->execute();
            $exists = $check->get_result()->num_rows > 0;
            $check->close();

            if ($exists) {
                $error = 'Email already exists.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $ins = $conn->prepare('INSERT INTO hospitals (name, email, phone, address, password) VALUES (?, ?, ?, ?, ?)');
                $ins->bind_param('sssss', $name, $email, $phone, $address, $hash);
                if ($ins->execute()) {
                    $success = 'Hospital added successfully';
                } else {
                    $error = 'Error adding hospital: ' . $ins->error;
                }
                $ins->close();
            }
        } else {
            $error = 'Please fill all fields correctly (password min 8 chars).';
        }

    } elseif ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');

        if ($id > 0 && $name && filter_var($email, FILTER_VALIDATE_EMAIL) && $phone) {
            $check = $conn->prepare('SELECT id FROM hospitals WHERE email = ? AND id <> ?');
            $check->bind_param('si', $email, $id);
            $check->execute();
            $exists = $check->get_result()->num_rows > 0;
            $check->close();

            if ($exists) {
                $error = 'Email already used by another hospital.';
            } else {
                $upd = $conn->prepare('UPDATE hospitals SET name = ?, email = ?, phone = ?, address = ? WHERE id = ?');
                $upd->bind_param('ssssi', $name, $email, $phone, $address, $id);
                if ($upd->execute()) {
                    $success = 'Hospital updated successfully';
                } else {
                    $error = 'Error updating hospital: ' . $upd->error;
                }
                $upd->close();
            }
        } else {
            $error = 'Please fill all fields correctly.';
        }

    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            // Disable FK checks temporarily
            $conn->query('SET FOREIGN_KEY_CHECKS=0');
            $del = $conn->prepare('DELETE FROM hospitals WHERE id = ?');
            $del->bind_param('i', $id);
            if ($del->execute()) {
                $success = 'Hospital deleted successfully';
            } else {
                $error = 'Error deleting hospital: ' . $del->error;
            }
            $del->close();
            $conn->query('SET FOREIGN_KEY_CHECKS=1'); // re-enable FK checks
        }
    }
}

// Fetch hospitals - only columns that exist in your table
$hospitals = $conn->query('SELECT id, name, email, phone, address FROM hospitals ORDER BY id DESC');
?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin - Hospitals</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root { --primary:#e53935; --primary-dark:#c62828; --dark:#212121; }
body{font-family:'Poppins',sans-serif;background:#f8f9fa;color:var(--dark)}
.navbar{background:linear-gradient(to right,var(--primary),var(--primary-dark))!important}
.dashboard{padding:30px 0}
.card{border:none;border-radius:12px;box-shadow:0 5px 20px rgba(0,0,0,.08)}
.table thead th{background:linear-gradient(to right,var(--primary),var(--primary-dark));color:#fff;border:none}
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
        <li class="nav-item"><a class="nav-link active" href="#">Hospitals</a></li>
        <li class="nav-item"><a class="nav-link" href="admin_requests.php">Requests</a></li>
        <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
      </ul>
    </div>
  </div>
</nav>

<div class="dashboard">
  <div class="container">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h1 class="h3 mb-0">Manage Hospitals</h1>
      <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createModal"><i class="fas fa-hospital-user me-2"></i>Add Hospital</button>
    </div>

    <?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

    <div class="card p-3">
      <div class="table-responsive">
        <table class="table align-middle">
          <thead>
            <tr>
              <th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>City</th><th>Address</th><th>Joined</th><th>Actions</th>
            </tr>
          </thead>
          <tbody>
          <?php if ($hospitals && $hospitals->num_rows > 0): while($h = $hospitals->fetch_assoc()): ?>
            <tr>
              <td>#<?php echo (int)$h['id']; ?></td>
              <td><?php echo htmlspecialchars($h['name']); ?></td>
              <td><?php echo htmlspecialchars($h['email']); ?></td>
              <td><?php echo htmlspecialchars($h['phone']); ?></td>
              <td><?php echo htmlspecialchars($h['city'] ?? ''); ?></td>
              <td><?php echo htmlspecialchars($h['address']); ?></td>
              <td><?php echo date('M j, Y', strtotime($h['created_at'] ?? 'now')); ?></td>
              <td>
                <button class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#editModal"
                        data-id="<?php echo (int)$h['id']; ?>"
                        data-name="<?php echo htmlspecialchars($h['name']); ?>"
                        data-email="<?php echo htmlspecialchars($h['email']); ?>"
                        data-phone="<?php echo htmlspecialchars($h['phone']); ?>"
                        data-city="<?php echo htmlspecialchars($h['city'] ?? ''); ?>"
                        data-address="<?php echo htmlspecialchars($h['address']); ?>">
                  <i class="fas fa-edit"></i>
                </button>
                <form method="post" class="d-inline" onsubmit="return confirm('Delete this hospital?');">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?php echo (int)$h['id']; ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                </form>
              </td>
            </tr>
          <?php endwhile; else: ?>
            <tr><td colspan="8" class="text-center text-muted py-4">No hospitals found.</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Create Modal -->
<div class="modal fade" id="createModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Add Hospital</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <form method="post">
        <input type="hidden" name="action" value="create">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6"><label class="form-label">Name</label><input name="name" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label">Phone</label><input name="phone" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label">City</label><input name="city" class="form-control" required></div>
            <div class="col-12"><label class="form-label">Address</label><input name="address" class="form-control"></div>
            <div class="col-md-6"><label class="form-label">Password</label><input type="password" name="password" minlength="8" class="form-control" required></div>
          </div>
        </div>
        <div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Close</button><button class="btn btn-primary" type="submit">Save</button></div>
      </form>
    </div>
  </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Edit Hospital</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <form method="post">
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id" id="edit-id">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6"><label class="form-label">Name</label><input name="name" id="edit-name" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="email" id="edit-email" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label">Phone</label><input name="phone" id="edit-phone" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label">City</label><input name="city" id="edit-city" class="form-control" required></div>
            <div class="col-12"><label class="form-label">Address</label><input name="address" id="edit-address" class="form-control"></div>
          </div>
        </div>
        <div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Close</button><button class="btn btn-primary" type="submit">Save Changes</button></div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const editModal = document.getElementById('editModal');
editModal.addEventListener('show.bs.modal', event => {
  const b = event.relatedTarget;
  document.getElementById('edit-id').value = b.getAttribute('data-id');
  document.getElementById('edit-name').value = b.getAttribute('data-name');
  document.getElementById('edit-email').value = b.getAttribute('data-email');
  document.getElementById('edit-phone').value = b.getAttribute('data-phone');
  document.getElementById('edit-city').value = b.getAttribute('data-city');
  document.getElementById('edit-address').value = b.getAttribute('data-address');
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

