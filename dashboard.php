<?php
require_once 'includes/auth_check.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

$uid       = $_SESSION['user_id'];
$pageTitle = 'Dashboard — Vehicle Document Wallet';

// Stat counts
$stmt = $pdo->prepare('SELECT COUNT(*) FROM vehicles WHERE user_id = ?');
$stmt->execute([$uid]);
$totalVehicles = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM documents WHERE user_id = ?');
$stmt->execute([$uid]);
$totalDocs = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM documents WHERE user_id = ? AND status = 'Verified'");
$stmt->execute([$uid]);
$verifiedDocs = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM documents WHERE user_id = ? AND status = 'Pending'");
$stmt->execute([$uid]);
$pendingDocs = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM documents
    WHERE user_id = ?
      AND expiry_date IS NOT NULL
      AND expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
");
$stmt->execute([$uid]);
$expiringSoon = (int) $stmt->fetchColumn();

// Recent documents (last 10)
$stmt = $pdo->prepare("
    SELECT d.id, d.document_type, d.document_number, d.expiry_date, d.status,
           v.vehicle_number
    FROM documents d
    JOIN vehicles v ON d.vehicle_id = v.id
    WHERE d.user_id = ?
    ORDER BY d.uploaded_at DESC
    LIMIT 10
");
$stmt->execute([$uid]);
$recentDocs = $stmt->fetchAll();

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="main-content">
    <h5 class="mb-4 fw-semibold">Dashboard</h5>

    <!-- Stat Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card stat-card">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Total Vehicles</div>
                        <div class="fs-2 fw-bold text-primary"><?= $totalVehicles ?></div>
                    </div>
                    <i class="bi bi-truck stat-icon text-primary"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card stat-card">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Total Documents</div>
                        <div class="fs-2 fw-bold text-info"><?= $totalDocs ?></div>
                    </div>
                    <i class="bi bi-file-earmark-text stat-icon text-info"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card stat-card">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Verified</div>
                        <div class="fs-2 fw-bold text-success"><?= $verifiedDocs ?></div>
                    </div>
                    <i class="bi bi-patch-check stat-icon text-success"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card stat-card">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Pending</div>
                        <div class="fs-2 fw-bold text-warning"><?= $pendingDocs ?></div>
                    </div>
                    <i class="bi bi-hourglass-split stat-icon text-warning"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Expiring Soon Banner -->
    <?php if ($expiringSoon > 0): ?>
    <div class="alert alert-warning d-flex align-items-center mb-4" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
        <span>
            <strong><?= $expiringSoon ?> document<?= $expiringSoon > 1 ? 's' : '' ?></strong>
            expiring within 30 days.
            <a href="vehicles.php" class="alert-link ms-1">View vehicles →</a>
        </span>
    </div>
    <?php endif; ?>

    <!-- Recent Documents -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Recent Documents</span>
            <a href="vehicles.php" class="btn btn-sm btn-primary">
                <i class="bi bi-plus-circle me-1"></i>Add Vehicle
            </a>
        </div>
        <?php if ($recentDocs): ?>
        <div class="card-body p-0">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Vehicle</th>
                        <th>Document Type</th>
                        <th>Doc Number</th>
                        <th>Expiry</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($recentDocs as $doc): ?>
                    <tr>
                        <td class="fw-semibold"><?= sanitizeInput($doc['vehicle_number']) ?></td>
                        <td><?= sanitizeInput($doc['document_type']) ?></td>
                        <td><?= sanitizeInput($doc['document_number']) ?></td>
                        <td><?= expiryBadge($doc['expiry_date']) ?></td>
                        <td><?= statusBadge($doc['status']) ?></td>
                        <td>
                            <a href="view_document.php?id=<?= $doc['id'] ?>"
                               class="btn btn-sm btn-outline-primary">View</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="card-body text-center text-muted py-5">
            No documents yet.
            <a href="vehicles.php">Add a vehicle</a> to get started.
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
