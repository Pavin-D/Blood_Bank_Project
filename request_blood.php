<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['donor_id'])) {
	header('Location: donor_login.php');
	exit;
}

$message = null;

if (isset($_POST['request'])) {
	$donor_id = (int)$_SESSION['donor_id'];
	$hospital_id = (int)($_POST['hospital_id'] ?? 0);
	$blood_group = strtoupper(trim($_POST['blood_group'] ?? ''));
	$units = (int)($_POST['units'] ?? 0);

	// Validate blood group
	$valid_blood_groups = ['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'];
	
	if ($hospital_id > 0 && $blood_group !== '' && $units > 0 && in_array($blood_group, $valid_blood_groups)) {
		$stmt = $conn->prepare('INSERT INTO requests (donor_id, hospital_id, blood_group, units, status, requested_at) VALUES (?, ?, ?, ?, "pending", NOW())');
		$stmt->bind_param('iisi', $donor_id, $hospital_id, $blood_group, $units);
		if ($stmt->execute()) {
			$message = 'Blood request submitted successfully!';
		} else {
			$message = 'Failed to submit request. Please try again.';
		}
		$stmt->close();
	} else {
		if (!in_array($blood_group, $valid_blood_groups)) {
			$message = 'Invalid blood group selected.';
		} elseif ($units <= 0) {
			$message = 'Please enter a valid number of units.';
		} else {
			$message = 'Please fill all fields correctly.';
		}
	}
}

$stmt_hospitals = $conn->prepare('SELECT id, name FROM hospitals ORDER BY name');
$stmt_hospitals->execute();
$hospitals = $stmt_hospitals->get_result();
?>
<?php if ($message) { echo '<p>'.htmlspecialchars($message).'</p>'; } ?>
<form method="POST">
    Hospital: 
    <select name="hospital_id" required>
        <?php while($h = $hospitals->fetch_assoc()){ ?>
            <option value="<?= (int)$h['id'] ?>"><?= htmlspecialchars($h['name']) ?></option>
        <?php } ?>
    </select><br>
    Blood Group: <input type="text" name="blood_group" required><br>
    Units: <input type="number" name="units" required><br>
    <input type="submit" name="request" value="Request Blood">
</form>
