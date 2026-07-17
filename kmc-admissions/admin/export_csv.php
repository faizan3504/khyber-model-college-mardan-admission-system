<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin_login();

$search = trim($_GET['q'] ?? '');
$streamFilter = $_GET['stream'] ?? '';
$statusFilter = $_GET['status'] ?? '';

$where = [];
$params = [];

if ($search !== '') {
    $where[] = "(name LIKE :search OR cnic LIKE :search OR phone LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}
if ($streamFilter !== '') {
    $where[] = "stream = :stream";
    $params[':stream'] = $streamFilter;
}
if ($statusFilter !== '') {
    $where[] = "status = :status";
    $params[':status'] = $statusFilter;
}
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare("SELECT id, name, father_name, cnic, phone, email, stream, marks, submission_date, status FROM applications $whereSql ORDER BY submission_date DESC");
$stmt->execute($params);
$rows = $stmt->fetchAll();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="kmc_applications_' . date('Y-m-d') . '.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['ID', 'Name', 'Father Name', 'CNIC', 'Phone', 'Email', 'Stream', 'Marks (%)', 'Submitted On', 'Status']);

foreach ($rows as $row) {
    fputcsv($out, [
        $row['id'],
        $row['name'],
        $row['father_name'],
        $row['cnic'],
        $row['phone'],
        $row['email'],
        $row['stream'],
        $row['marks'],
        $row['submission_date'],
        $row['status'],
    ]);
}

fclose($out);
exit;
