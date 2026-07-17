<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin_login();

$docId = (int) ($_GET['doc_id'] ?? 0);
if ($docId <= 0) {
    http_response_code(400);
    die('Invalid document.');
}

$stmt = $pdo->prepare("SELECT * FROM documents WHERE id = :id");
$stmt->execute([':id' => $docId]);
$doc = $stmt->fetch();

if (!$doc) {
    http_response_code(404);
    die('Document not found.');
}

$fullPath = realpath(__DIR__ . '/../' . $doc['file_path']);
$uploadsRoot = realpath(__DIR__ . '/../uploads');

// Prevent path traversal — file must live inside /uploads/
if (!$fullPath || strpos($fullPath, $uploadsRoot) !== 0 || !is_file($fullPath)) {
    http_response_code(404);
    die('File not found on server.');
}

$mimeTypes = [
    'pdf'  => 'application/pdf',
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png'  => 'image/png',
];
$mime = $mimeTypes[$doc['file_type']] ?? 'application/octet-stream';

header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="' . basename($doc['file_name']) . '"');
header('Content-Length: ' . filesize($fullPath));
header('X-Content-Type-Options: nosniff');
readfile($fullPath);
exit;
