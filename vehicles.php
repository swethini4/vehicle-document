<?php
require_once 'includes/auth_check.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

$uid       = $_SESSION['user_id'];
$pageTitle = 'My Vehicles — Vehicle Document Wallet';
$success   = '';
$error     = '';

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $deleteId = (int) $_POST['delete_id'];

    // Ownership check before delete
    $stmt = $pdo->prepare('SELECT id FROM vehicles WHERE id = ? AND user_id = ?');
    $stmt->execute([$deleteId, $uid]);

    if ($stmt->fetch()) {
        $pdo->prepare('DELETE FROM vehicles WHERE id = ?')->execute([$deleteId]);
        logAudit($uid, "Deleted vehicle ID $deleteId");
        $success = 'Vehicle deleted successfully.';
    } else {
        $error = 'Vehicle not found or access denied.';
    }
}

// Fetch user's vehicles
$stmt = $pdo->prepare('SELECT * FROM vehicles WHERE user_id = ? ORDER BY created_at DESC');
$stmt->execute([$uid]);
$vehicles = $stmt->fetchAll();

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h5 class="fw-semibold mb-0">My Vehicles</h5>
        <a href="add_vehicle.php" class="btn btn-primary">
            <i class="bi bi-plus-circle me-1"></i>Add Vehicle
        </a>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= sanitizeInput($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= sanitizeInput($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card">
        <?php if ($vehicles): ?>
        <div class="card-body p-0">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Vehicle Number</th>
                        <th>Owner Name</th>
                        <th>Type</th>
                        <th>Model</th>
                        <th>Reg. Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($vehicles as $v): ?>
                    <tr>
                        <td class="fw-semibold"><?= sanitizeInput($v['vehicle_number']) ?></td>
                        <td><?= sanitizeInput($v['owner_name']) ?></td>
                        <td><?= sanitizeInput($v['vehicle_type']) ?></td>
                        <td><?= sanitizeInput($v['model']) ?></td>
                        <td><?= sanitizeInput($v['registration_date']) ?></td>
                        <td>
                            <a href="documents.php?vehicle_id=<?= $v['id'] ?>"
                               class="btn btn-sm btn-outline-info me-1">
                                <i class="bi bi-folder2-open"></i> Docs
                            </a>
                            <a href="edit_vehicle.php?id=<?= $v['id'] ?>"
                               class="btn btn-sm btn-outline-secondary me-1">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="delete_id" value="<?= $v['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger"
                                        data-confirm="Delete this vehicle and all its documents?">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="card-body text-center text-muted py-5">
            No vehicles added yet.
            <a href="add_vehicle.php">Add your first vehicle</a>.
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
