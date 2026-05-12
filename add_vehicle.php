<?php
require_once 'includes/auth_check.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

$uid       = $_SESSION['user_id'];
$pageTitle = 'Add Vehicle — Vehicle Document Wallet';
$error     = '';

$vehicleTypes = ['Two Wheeler', 'Four Wheeler', 'Commercial', 'Heavy Vehicle', 'Other'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vehicleNumber   = strtoupper(trim($_POST['vehicle_number']   ?? ''));
    $ownerName       = trim($_POST['owner_name']                  ?? '');
    $vehicleType     = $_POST['vehicle_type']                     ?? '';
    $model           = trim($_POST['model']                       ?? '');
    $registrationDate = $_POST['registration_date']               ?? '';

    if (!$vehicleNumber || !$ownerName || !$vehicleType || !$model || !$registrationDate) {
        $error = 'All fields are required.';
    } elseif (!in_array($vehicleType, $vehicleTypes, true)) {
        $error = 'Invalid vehicle type selected.';
    } else {
        $stmt = $pdo->prepare('
            INSERT INTO vehicles (user_id, vehicle_number, owner_name, vehicle_type, model, registration_date)
            VALUES (?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([$uid, $vehicleNumber, $ownerName, $vehicleType, $model, $registrationDate]);
        logAudit($uid, "Added vehicle $vehicleNumber");
        header('Location: vehicles.php');
        exit;
    }
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="main-content">
    <div class="d-flex align-items-center mb-4">
        <a href="vehicles.php" class="btn btn-outline-secondary me-3">
            <i class="bi bi-arrow-left"></i>
        </a>
        <h5 class="fw-semibold mb-0">Add Vehicle</h5>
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
                           value="<?= sanitizeInput($_POST['vehicle_number'] ?? '') ?>"
                           placeholder="e.g. TN01AB1234" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Owner Name</label>
                    <input type="text" name="owner_name" class="form-control"
                           value="<?= sanitizeInput($_POST['owner_name'] ?? '') ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Vehicle Type</label>
                    <select name="vehicle_type" class="form-select" required>
                        <option value="">— Select type —</option>
                        <?php foreach ($vehicleTypes as $type): ?>
                            <option value="<?= $type ?>"
                                <?= (($_POST['vehicle_type'] ?? '') === $type) ? 'selected' : '' ?>>
                                <?= $type ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Model</label>
                    <input type="text" name="model" class="form-control"
                           value="<?= sanitizeInput($_POST['model'] ?? '') ?>"
                           placeholder="e.g. Honda Activa 6G" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Registration Date</label>
                    <input type="date" name="registration_date" class="form-control"
                           value="<?= sanitizeInput($_POST['registration_date'] ?? '') ?>" required>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Save Vehicle</button>
                    <a href="vehicles.php" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
