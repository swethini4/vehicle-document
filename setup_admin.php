<?php
/**
 * Admin Account Setup Script
 * Run once after importing the database SQL file.
 * DELETE THIS FILE immediately after running it.
 *
 * URL: http://localhost/vehicle-document-wallet/setup_admin.php
 */

require_once 'config/database.php';

$adminEmail = 'admin@vehiclewallet.com';
$adminPass  = 'admin123';
$adminName  = 'Administrator';
$adminPhone = '9999999999';

$hash = password_hash($adminPass, PASSWORD_DEFAULT);

// Check if admin already exists
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND role = 'admin'");
$stmt->execute([$adminEmail]);
$existing = $stmt->fetch();

if ($existing) {
    // Update password only
    $pdo->prepare("UPDATE users SET password = ? WHERE email = ? AND role = 'admin'")
        ->execute([$hash, $adminEmail]);
    $message = 'Admin password updated successfully.';
} else {
    // Create admin account
    $pdo->prepare("INSERT INTO users (name, email, phone, password, role) VALUES (?, ?, ?, ?, 'admin')")
        ->execute([$adminName, $adminEmail, $adminPhone, $hash]);
    $message = 'Admin account created successfully.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Setup — Vehicle Document Wallet</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container py-5" style="max-width: 520px;">
    <div class="card shadow-sm">
        <div class="card-header bg-success text-white fw-semibold">
            Admin Setup Complete
        </div>
        <div class="card-body p-4">
            <p class="text-success fw-semibold"><i class="bi bi-check-circle me-1"></i><?= htmlspecialchars($message) ?></p>
            <table class="table table-sm">
                <tr><th>Email</th><td><?= htmlspecialchars($adminEmail) ?></td></tr>
                <tr><th>Password</th><td><?= htmlspecialchars($adminPass) ?></td></tr>
                <tr><th>Role</th><td>admin</td></tr>
            </table>
            <div class="alert alert-danger mt-3 mb-3">
                <strong>Security Warning:</strong> Delete <code>setup_admin.php</code> from your
                server immediately after this step. Leaving it accessible is a security risk.
            </div>
            <a href="admin/login.php" class="btn btn-dark w-100">Go to Admin Login</a>
        </div>
    </div>
</div>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</body>
</html>
