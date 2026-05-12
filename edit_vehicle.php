<?php
require_once 'includes/auth_check.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

$uid       = $_SESSION['user_id'];
$pageTitle = 'Edit Vehicle — Vehicle Document Wallet';
$error     = '';

$id = (int) ($_GET['id'] ?? 0);
if (!$id) {
    header('Location: vehicles.php');
    exit;
}

// Ownership check — only load if vehicle belongs to this user
$stmt = $pdo->prepare('SELECT * FROM vehicles WHERE id = ? AND user_id = ?');
$stmt->execute([$id, $uid]);
$vehicle = $stmt->fetch();

if (!$vehicle) {
    header('Location: vehicles.php');
    exit;
}

$vehicleTypes = ['Two Wheeler', 'Four Wheeler', 'Commercial', 'Heavy Vehicle', 'Other'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vehicleNumber    = strtoupper(trim($_POST['vehicle_number']    ?? ''));
    $ownerName        = trim($_POST['owner_name']                   ?? '');
    $vehicleType      = $_POST['vehicle_type']                      ?? '';
    $model            = trim($_POST['model']                        ?? '');
    $registrationDate = $_POST['registration_date']                 ?? '';

    if (!$vehicleNumber || !$ownerName || !$vehicleType || !$model || !$registrationDate) {
        $error = 'All fields are required.';
    } elseif (!in_array($vehicleType, $vehicleTypes, true)) {
        $error = 'Invalid vehicle type selected.';
    } else {
        $stmt = $pdo->prepare('
            UPDATE vehicles
            SET vehicle_number = ?, owner_name = ?, vehicle_type = ?, model = ?, registration_date = ?
            WHERE id = ? AND user_id = ?
        ');
        $stmt->execute([$vehicleNumber, $ownerName, $vehicleType, $model, $registrationDate, $id, $uid]);
        logAudit($uid, "Edited vehicle ID $id ($vehicleNumber)");
        header('Location: vehicles.php');
        exit;
    }

    // Repopulate form with POST data on error
    $vehicle['vehicle_number']    = $_POST['vehicle_number']    ?? '';
    $vehicle['owner_name']        = $_POST['owner_name']        ?? '';
    $vehicle['vehicle_type']      = $_POST['vehicle_type']      ?? '';
    $vehicle['model']             = $_POST['model']             ?? '';
    $vehicle['registration_date'] = $_POST['registration_date'] ?? '';
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="main-content">
    <div class="d-flex align-items-center mb-4">
        <a href="vehicles.php" class="btn btn-outline-secondary me-3">
            <i class="bi bi-arrow-left"></i>
        </a>
        <h5 class="fw-semibold mb-0">Edit Vehicle</h5>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= sanitizeInput($error) ?></div>
    <?php endif; ?>

    <div class="card" style="max-width: 580px;">
        <div class="card-body p-4">
            <form method="POST" novalidate>
                <div class="mb-3">
                    <label class="form-label">Vehicle Number</label>
                    <input type="text" name="vehicle_number" class="form-control text-uppercase"
                           value="<?= sanitizeInput($vehicle['vehicle_number']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Owner Name</label>
                    <input type="text" name="owner_name" class="form-control"
                           value="<?= sanitizeInput($vehicle['owner_name']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Vehicle Type</label>
                    <select name="vehicle_type" class="form-select" required>
                        <option value="">— Select type —</option>
                        <?php foreach ($vehicleTypes as $type): ?>
                            <option value="<?= $type ?>"
                                <?= ($vehicle['vehicle_type'] === $type) ? 'selected' : '' ?>>
                                <?= $type ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Model</label>
                    <input type="text" name="model" class="form-control"
                           value="<?= sanitizeInput($vehicle['model']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Registration Date</label>
                    <input type="date" name="registration_date" class="form-control"
                           value="<?= sanitizeInput($vehicle['registration_date']) ?>" required>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Update Vehicle</button>
                    <a href="vehicles.php" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
