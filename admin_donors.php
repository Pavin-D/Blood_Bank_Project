<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

$success = '';
$error = '';

// Handle create/update/delete actions via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $blood_group = trim($_POST['blood_group'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($name && filter_var($email, FILTER_VALIDATE_EMAIL) && $phone && $city && $blood_group && strlen($password) >= 8) {
            $check = $conn->prepare('SELECT id FROM donors WHERE email = ?');
            $check->bind_param('s', $email);
            $check->execute();
            $exists = $check->get_result()->num_rows > 0;
            $check->close();
            if ($exists) {
                $error = 'Email already exists.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $ins = $conn->prepare('INSERT INTO donors (name, blood_group, phone, email, city, password) VALUES (?, ?, ?, ?, ?, ?)');
                $ins->bind_param('ssssss', $name, $blood_group, $phone, $email, $city, $hash);
                if ($ins->execute()) {
                    $success = 'Donor added successfully';
                } else {
                    $error = 'Error adding donor: ' . $ins->error;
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
        $city = trim($_POST['city'] ?? '');
        $blood_group = trim($_POST['blood_group'] ?? '');

        if ($id > 0 && $name && filter_var($email, FILTER_VALIDATE_EMAIL) && $phone && $city && $blood_group) {
            $check = $conn->prepare('SELECT id FROM donors WHERE email = ? AND id <> ?');
            $check->bind_param('si', $email, $id);
            $check->execute();
            $exists = $check->get_result()->num_rows > 0;
            $check->close();
            if ($exists) {
                $error = 'Email already used by another donor.';
            } else {
                $upd = $conn->prepare('UPDATE donors SET name = ?, blood_group = ?, phone = ?, email = ?, city = ? WHERE id = ?');
                $upd->bind_param('sssssi', $name, $blood_group, $phone, $email, $city, $id);
                if ($upd->execute()) {
                    $success = 'Donor updated successfully';
                } else {
                    $error = 'Error updating donor: ' . $upd->error;
                }
                $upd->close();
            }
        } else {
            $error = 'Please fill all fields correctly.';
        }

    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            // Check if donor has appointments
            $chk = $conn->prepare('SELECT id FROM appointments WHERE donor_id = ?');
            $chk->bind_param('i', $id);
            $chk->execute();
            $res = $chk->get_result();

            if ($res->num_rows > 0) {
                $error = 'Cannot delete donor. They have existing appointments.';
            } else {
                $del = $conn->prepare('DELETE FROM donors WHERE id = ?');
                $del->bind_param('i', $id);
                if ($del->execute()) {
                    $success = 'Donor deleted';
                } else {
                    $error = 'Error deleting donor: ' . $del->error;
                }
                $del->close();
            }
            $chk->close();
        }
    }
}

// Fetch donors
$donors = $conn->query('SELECT id, name, email, phone, city, blood_group FROM donors ORDER BY id DESC');
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin - Donors</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root { --primary:#e53935; --primary-dark:#c62828; --info:#2196f3; --success:#43a047; --warning:#ff9800; --dark:#212121; }
body{font-family:'Poppins',sans-serif;background:#f8f9fa;color:var(--dark)}
.navbar{background:linear-gradient(to right,var(--primary),var(--primary-dark))!important}
.dashboard{padding:30px 0}
.card{border:none;border-radius:12px;box-shadow:0 5px 20px rgba(0,0,0,.08)}
.section-title{font-weight:600;margin-bottom:15px}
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
        <li class="nav-item"><a class="nav-link active" href="#">Donors</a></li>
        <li class="nav-item"><a class="nav-link" href="admin_hospitals.php">Hospitals</a></li>
        <li class="nav-item"><a class="nav-link" href="admin_requests.php">Requests</a></li>
        <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
      </ul>
    </div>
  </div>
</nav>

<div class="dashboard">
  <div class="container">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h1 class="h3 mb-0">Manage Donors</h1>
      <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createModal"><i class="fas fa-user-plus me-2"></i>Add Donor</button>
    </div>

    <?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

    <div class="card p-3">
      <div class="table-responsive">
        <table class="table align-middle">
          <thead>
            <tr>
              <th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>City</th><th>Blood</th><th>Joined</th><th>Actions</th>
            </tr>
          </thead>
          <tbody>
          <?php if ($donors && $donors->num_rows > 0): while($d = $donors->fetch_assoc()): ?>
            <tr>
              <td>#<?php echo (int)$d['id']; ?></td>
              <td><?php echo htmlspecialchars($d['name']); ?></td>
              <td><?php echo htmlspecialchars($d['email']); ?></td>
              <td><?php echo htmlspecialchars($d['phone']); ?></td>
              <td><?php echo htmlspecialchars($d['city']); ?></td>
              <td><span class="badge bg-danger"><?php echo htmlspecialchars($d['blood_group']); ?></span></td>
              <td><?php echo date('M j, Y', strtotime($d['created_at'] ?? 'now')); ?></td>
              <td>
                <button class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#editModal"
                        data-id="<?php echo (int)$d['id']; ?>"
                        data-name="<?php echo htmlspecialchars($d['name']); ?>"
                        data-email="<?php echo htmlspecialchars($d['email']); ?>"
                        data-phone="<?php echo htmlspecialchars($d['phone']); ?>"
                        data-city="<?php echo htmlspecialchars($d['city']); ?>"
                        data-blood="<?php echo htmlspecialchars($d['blood_group']); ?>">
                  <i class="fas fa-edit"></i>
                </button>
                <form method="post" class="d-inline" onsubmit="return confirm('Delete this donor?');">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?php echo (int)$d['id']; ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                </form>
              </td>
            </tr>
          <?php endwhile; else: ?>
            <tr><td colspan="8" class="text-center text-muted py-4">No donors found.</td></tr>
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
      <div class="modal-header"><h5 class="modal-title">Add Donor</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <form method="post">
        <input type="hidden" name="action" value="create">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Name</label>
              <input name="name" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Email</label>
              <input type="email" name="email" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Phone</label>
              <input name="phone" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">City</label>
              <input name="city" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Blood Group</label>
              <select name="blood_group" class="form-select" required>
                <option value="">Select</option>
                <option>A+</option><option>A-</option><option>B+</option><option>B-</option>
                <option>O+</option><option>O-</option><option>AB+</option><option>AB-</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Password</label>
              <input type="password" name="password" minlength="8" class="form-control" required>
            </div>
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
      <div class="modal-header"><h5 class="modal-title">Edit Donor</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <form method="post">
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id" id="edit-id">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Name</label>
              <input name="name" id="edit-name" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Email</label>
              <input type="email" name="email" id="edit-email" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Phone</label>
              <input name="phone" id="edit-phone" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">City</label>
              <input name="city" id="edit-city" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Blood Group</label>
              <select name="blood_group" id="edit-blood" class="form-select" required>
                <option value="">Select</option>
                <option>A+</option><option>A-</option><option>B+</option><option>B-</option>
                <option>O+</option><option>O-</option><option>AB+</option><option>AB-</option>
              </select>
            </div>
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
  const button = event.relatedTarget;
  document.getElementById('edit-id').value = button.getAttribute('data-id');
  document.getElementById('edit-name').value = button.getAttribute('data-name');
  document.getElementById('edit-email').value = button.getAttribute('data-email');
  document.getElementById('edit-phone').value = button.getAttribute('data-phone');
  document.getElementById('edit-city').value = button.getAttribute('data-city');
  document.getElementById('edit-blood').value = button.getAttribute('data-blood');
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

