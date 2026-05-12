<?php
require_once 'includes/auth_check.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

$uid       = $_SESSION['user_id'];
$pageTitle = 'Documents — Vehicle Document Wallet';
$success   = '';
$error     = '';

// Optional vehicle filter (from vehicles.php Docs button)
$vehicleId = (int) ($_GET['vehicle_id'] ?? 0);

// If vehicle_id given, verify it belongs to this user
$vehicleLabel = '';
if ($vehicleId) {
    $vStmt = $pdo->prepare('SELECT vehicle_number FROM vehicles WHERE id = ? AND user_id = ?');
    $vStmt->execute([$vehicleId, $uid]);
    $vRow = $vStmt->fetch();
    if (!$vRow) {
        header('Location: vehicles.php');
        exit;
    }
    $vehicleLabel = $vRow['vehicle_number'];
}

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $deleteId = (int) $_POST['delete_id'];

    $stmt = $pdo->prepare('SELECT file_path FROM documents WHERE id = ? AND user_id = ?');
    $stmt->execute([$deleteId, $uid]);
    $doc = $stmt->fetch();

    if ($doc) {
        // Remove physical file if it exists
        $fullPath = __DIR__ . '/' . $doc['file_path'];
        if (file_exists($fullPath)) {
            unlink($fullPath);
        }
        $pdo->prepare('DELETE FROM documents WHERE id = ?')->execute([$deleteId]);
        logAudit($uid, "Deleted document ID $deleteId");
        $success = 'Document deleted successfully.';
    } else {
        $error = 'Document not found or access denied.';
    }
}

// Fetch documents — filtered by vehicle if provided
if ($vehicleId) {
    $stmt = $pdo->prepare("
        SELECT d.id, d.document_type, d.document_number, d.expiry_date, d.status, d.uploaded_at,
               v.vehicle_number
        FROM documents d
        JOIN vehicles v ON d.vehicle_id = v.id
        WHERE d.user_id = ? AND d.vehicle_id = ?
        ORDER BY d.uploaded_at DESC
    ");
    $stmt->execute([$uid, $vehicleId]);
} else {
    $stmt = $pdo->prepare("
        SELECT d.id, d.document_type, d.document_number, d.expiry_date, d.status, d.uploaded_at,
               v.vehicle_number
        FROM documents d
        JOIN vehicles v ON d.vehicle_id = v.id
        WHERE d.user_id = ?
        ORDER BY d.uploaded_at DESC
    ");
    $stmt->execute([$uid]);
}
$documents = $stmt->fetchAll();

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h5 class="fw-semibold mb-0">
                <?= $vehicleLabel ? 'Documents — ' . sanitizeInput($vehicleLabel) : 'All Documents' ?>
            </h5>
            <?php if ($vehicleLabel): ?>
                <a href="vehicles.php" class="small text-muted">← Back to Vehicles</a>
            <?php endif; ?>
        </div>
        <a href="upload_document.php<?= $vehicleId ? '?vehicle_id=' . $vehicleId : '' ?>"
           class="btn btn-primary">
            <i class="bi bi-upload me-1"></i>Upload Document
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
        <?php if ($documents): ?>
        <div class="card-body p-0">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Vehicle</th>
                        <th>Document Type</th>
                        <th>Doc Number</th>
                        <th>Expiry</th>
                        <th>Status</th>
                        <th>Uploaded</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($documents as $doc): ?>
                    <tr>
                        <td class="fw-semibold"><?= sanitizeInput($doc['vehicle_number']) ?></td>
                        <td><?= sanitizeInput($doc['document_type']) ?></td>
                        <td><?= sanitizeInput($doc['document_number']) ?></td>
                        <td><?= expiryBadge($doc['expiry_date']) ?></td>
                        <td><?= statusBadge($doc['status']) ?></td>
                        <td><?= date('d M Y', strtotime($doc['uploaded_at'])) ?></td>
                        <td>
                            <a href="view_document.php?id=<?= $doc['id'] ?>"
                               class="btn btn-sm btn-outline-primary me-1" target="_blank">
                                <i class="bi bi-eye"></i>
                            </a>
                            <a href="view_document.php?id=<?= $doc['id'] ?>&action=download"
                               class="btn btn-sm btn-outline-success me-1">
                                <i class="bi bi-download"></i>
                            </a>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="delete_id" value="<?= $doc['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger"
                                        data-confirm="Delete this document permanently? This cannot be undone.">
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
            No documents found.
            <a href="upload_document.php<?= $vehicleId ? '?vehicle_id=' . $vehicleId : '' ?>">
                Upload one now.
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
