<?php
require_once 'includes/auth_check.php';
require_once 'config/database.php';

$id     = (int) ($_GET['id']     ?? 0);
$action = $_GET['action']        ?? 'view';

if (!$id) {
    http_response_code(400);
    exit('Invalid request.');
}

// Fetch document
$stmt = $pdo->prepare('SELECT * FROM documents WHERE id = ?');
$stmt->execute([$id]);
$doc = $stmt->fetch();

if (!$doc) {
    http_response_code(404);
    exit('Document not found.');
}

// Access control: owner or admin only
if ($_SESSION['role'] !== 'admin' && $doc['user_id'] !== $_SESSION['user_id']) {
    http_response_code(403);
    exit('Access denied.');
}

// Resolve physical path
$filePath = __DIR__ . '/' . $doc['file_path'];

if (!file_exists($filePath)) {
    http_response_code(404);
    exit('File not found. It may have been deleted.');
}

// Map extension to MIME type
$ext = strtolower(pathinfo($doc['file_path'], PATHINFO_EXTENSION));
$mimeTypes = [
    'pdf'  => 'application/pdf',
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png'  => 'image/png',
];
$mime = $mimeTypes[$ext] ?? 'application/octet-stream';

// Sanitize filename for Content-Disposition header
$safeFilename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $doc['file_name']);

// Send headers
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($filePath));
header('Cache-Control: private, no-cache, no-store');
header('X-Content-Type-Options: nosniff');

if ($action === 'download') {
    header('Content-Disposition: attachment; filename="' . $safeFilename . '"');
} else {
    header('Content-Disposition: inline; filename="' . $safeFilename . '"');
}

// Stream file — no output before this point
readfile($filePath);
exit;
