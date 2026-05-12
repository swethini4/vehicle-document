<?php
require_once 'includes/auth_check.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

$uid       = $_SESSION['user_id'];
$pageTitle = 'Upload Document — Vehicle Document Wallet';
$error     = '';

// Load user's vehicles for dropdown
$vStmt = $pdo->prepare('SELECT id, vehicle_number FROM vehicles WHERE user_id = ? ORDER BY vehicle_number ASC');
$vStmt->execute([$uid]);
$userVehicles = $vStmt->fetchAll();

if (!$userVehicles) {
    // Cannot upload without a vehicle
    header('Location: add_vehicle.php');
    exit;
}

// Pre-select vehicle if passed via GET
$preselectedVehicleId = (int) ($_GET['vehicle_id'] ?? 0);

$docTypes = [
    'Driving License',
    'RC Book',
    'Insurance Certificate',
    'Pollution Certificate',
    'Fitness Certificate',
    'Permit',
    'Other',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vehicleId    = (int) ($_POST['vehicle_id']      ?? 0);
    $documentType = $_POST['document_type']           ?? '';
    $documentNumber = trim($_POST['document_number']  ?? '');
    $expiryDate   = $_POST['expiry_date']             ?? '';

    // Basic field validation
    if (!$vehicleId || !$documentType || !$documentNumber) {
        $error = 'Vehicle, document type, and document number are required.';
    } elseif (!in_array($documentType, $docTypes, true)) {
        $error = 'Invalid document type selected.';
    } elseif (empty($_FILES['document_file']['name'])) {
        $error = 'Please select a file to upload.';
    } else {
        // Verify vehicle belongs to this user
        $chk = $pdo->prepare('SELECT id FROM vehicles WHERE id = ? AND user_id = ?');
        $chk->execute([$vehicleId, $uid]);
        if (!$chk->fetch()) {
            $error = 'Invalid vehicle selected.';
        } else {
            // File validation
            $file     = $_FILES['document_file'];
            $maxSize  = 5 * 1024 * 1024; // 5MB
            $allowedExt  = ['pdf', 'jpg', 'jpeg', 'png'];
            $allowedMime = ['application/pdf', 'image/jpeg', 'image/png'];

            if ($file['error'] !== UPLOAD_ERR_OK) {
                $error = 'File upload error. Please try again.';
            } elseif ($file['size'] > $maxSize) {
                $error = 'File size exceeds 5MB limit.';
            } else {
                $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $mime = mime_content_type($file['tmp_name']);

                if (!in_array($ext, $allowedExt, true) || !in_array($mime, $allowedMime, true)) {
                    $error = 'Only PDF, JPG, JPEG, and PNG files are allowed.';
                } else {
                    // Rename and move file
                    $newFilename = uniqid('doc_', true) . '.' . $ext;
                    $uploadDir   = __DIR__ . '/storage/uploads/';
                    $filePath    = 'storage/uploads/' . $newFilename;

                    if (!move_uploaded_file($file['tmp_name'], $uploadDir . $newFilename)) {
                        $error = 'Failed to save file. Check storage/uploads/ folder permissions.';
                    } else {
                        $stmt = $pdo->prepare('
                            INSERT INTO documents
                                (user_id, vehicle_id, document_type, document_number, file_name, file_path, expiry_date)
                            VALUES (?, ?, ?, ?, ?, ?, ?)
                        ');
                        $stmt->execute([
                            $uid,
                            $vehicleId,
                            $documentType,
                            $documentNumber,
                            $file['name'],
                            $filePath,
                            $expiryDate ?: null,
                        ]);

                        logAudit($uid, "Uploaded $documentType for vehicle ID $vehicleId");
                        header('Location: documents.php?vehicle_id=' . $vehicleId);
                        exit;
                    }
                }
            }
        }
    }
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="main-content">
    <div class="d-flex align-items-center mb-4">
        <a href="documents.php" class="btn btn-outline-secondary me-3">
            <i class="bi bi-arrow-left"></i>
        </a>
        <h5 class="fw-semibold mb-0">Upload Document</h5>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= sanitizeInput($error) ?></div>
    <?php endif; ?>

    <div class="card" style="max-width: 600px;">
        <div class="card-body p-4">
            <form method="POST" enctype="multipart/form-data" novalidate>

                <div class="mb-3">
                    <label class="form-label">Vehicle</label>
                    <select name="vehicle_id" class="form-select" required>
                        <option value="">— Select vehicle —</option>
                        <?php foreach ($userVehicles as $v): ?>
                            <?php
                            $selected = ((int)($_POST['vehicle_id'] ?? $preselectedVehicleId) === (int)$v['id'])
                                        ? 'selected' : '';
                            ?>
                            <option value="<?= $v['id'] ?>" <?= $selected ?>>
                                <?= sanitizeInput($v['vehicle_number']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Document Type</label>
                    <select name="document_type" class="form-select" required>
                        <option value="">— Select type —</option>
                        <?php foreach ($docTypes as $type): ?>
                            <option value="<?= $type ?>"
                                <?= (($_POST['document_type'] ?? '') === $type) ? 'selected' : '' ?>>
                                <?= $type ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Document Number</label>
                    <input type="text" name="document_number" class="form-control"
                           value="<?= sanitizeInput($_POST['document_number'] ?? '') ?>"
                           placeholder="e.g. DL-1234567890" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Expiry Date <span class="text-muted fw-normal">(optional)</span></label>
                    <input type="date" name="expiry_date" class="form-control"
                           value="<?= sanitizeInput($_POST['expiry_date'] ?? '') ?>">
                </div>

                <div class="mb-4">
                    <label class="form-label">Upload File</label>
                    <div class="upload-zone" onclick="document.getElementById('fileInput').click()">
                        <i class="bi bi-cloud-upload fs-2 text-primary"></i>
                        <p class="mb-1 mt-2 fw-semibold">Click to select file</p>
                        <small class="text-muted">PDF, JPG, JPEG, PNG — Max 5MB</small>
                    </div>
                    <input type="file" id="fileInput" name="document_file"
                           class="d-none" accept=".pdf,.jpg,.jpeg,.png" required>
                    <div id="fileName" class="mt-2 text-muted small"></div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-upload me-1"></i>Upload Document
                    </button>
                    <a href="documents.php" class="btn btn-outline-secondary">Cancel</a>
                </div>

            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
