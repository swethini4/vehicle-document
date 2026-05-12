<?php
require_once 'includes/auth_check.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

$uid       = $_SESSION['user_id'];
$pageTitle = 'My Profile — Vehicle Document Wallet';

$profileSuccess = $profileError = '';
$passSuccess    = $passError    = '';

// Fetch current user data
$stmt = $pdo->prepare('SELECT id, name, email, phone, password FROM users WHERE id = ?');
$stmt->execute([$uid]);
$user = $stmt->fetch();

// --- Profile update (name + phone) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name  = trim($_POST['name']  ?? '');
    $phone = trim($_POST['phone'] ?? '');

    if (!$name || !$phone) {
        $profileError = 'Name and phone are required.';
    } elseif (!preg_match('/^[0-9]{10,15}$/', $phone)) {
        $profileError = 'Phone must be 10–15 digits (numbers only).';
    } else {
        $stmt = $pdo->prepare('UPDATE users SET name = ?, phone = ? WHERE id = ?');
        $stmt->execute([$name, $phone, $uid]);

        // Update session name
        $_SESSION['name'] = $name;

        // Refresh user data
        $user['name']  = $name;
        $user['phone'] = $phone;

        $profileSuccess = 'Profile updated successfully.';
        logAudit($uid, 'Updated profile (name/phone)');
    }
}

// --- Password change ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $currentPass = $_POST['current_password'] ?? '';
    $newPass     = $_POST['new_password']     ?? '';
    $confirmPass = $_POST['confirm_password'] ?? '';

    if (!$currentPass || !$newPass || !$confirmPass) {
        $passError = 'All password fields are required.';
    } elseif (!password_verify($currentPass, $user['password'])) {
        $passError = 'Current password is incorrect.';
    } elseif (strlen($newPass) < 6) {
        $passError = 'New password must be at least 6 characters.';
    } elseif ($newPass !== $confirmPass) {
        $passError = 'New passwords do not match.';
    } else {
        $hash = password_hash($newPass, PASSWORD_DEFAULT);
        $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([$hash, $uid]);
        $user['password'] = $hash;
        $passSuccess = 'Password changed successfully.';
        logAudit($uid, 'Changed password');
    }
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="main-content" style="max-width: 640px;">
    <h5 class="fw-semibold mb-4">My Profile</h5>

    <!-- Profile Form -->
    <div class="card mb-4">
        <div class="card-header">Personal Information</div>
        <div class="card-body p-4">

            <?php if ($profileError): ?>
                <div class="alert alert-danger"><?= sanitizeInput($profileError) ?></div>
            <?php endif; ?>
            <?php if ($profileSuccess): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?= sanitizeInput($profileSuccess) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <form method="POST" novalidate>
                <div class="mb-3">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="name" class="form-control"
                           value="<?= sanitizeInput($user['name']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Email Address</label>
                    <input type="email" class="form-control bg-light"
                           value="<?= sanitizeInput($user['email']) ?>" readonly disabled>
                    <div class="form-text">Email cannot be changed.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Phone Number</label>
                    <input type="text" name="phone" class="form-control"
                           value="<?= sanitizeInput($user['phone']) ?>"
                           pattern="[0-9]{10,15}"
                           placeholder="10–15 digits" required>
                    <div class="form-text">Numbers only, 10–15 digits.</div>
                </div>
                <button type="submit" name="update_profile" class="btn btn-primary">
                    Save Changes
                </button>
            </form>

        </div>
    </div>

    <!-- Password Change Form -->
    <div class="card">
        <div class="card-header">Change Password</div>
        <div class="card-body p-4">

            <?php if ($passError): ?>
                <div class="alert alert-danger"><?= sanitizeInput($passError) ?></div>
            <?php endif; ?>
            <?php if ($passSuccess): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?= sanitizeInput($passSuccess) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <form method="POST" novalidate>
                <div class="mb-3">
                    <label class="form-label">Current Password</label>
                    <input type="password" name="current_password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">New Password</label>
                    <input type="password" name="new_password" class="form-control"
                           minlength="6" required>
                    <div class="form-text">Minimum 6 characters.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Confirm New Password</label>
                    <input type="password" name="confirm_password" class="form-control" required>
                </div>
                <button type="submit" name="change_password" class="btn btn-outline-primary">
                    Update Password
                </button>
            </form>

        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
