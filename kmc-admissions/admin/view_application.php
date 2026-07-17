<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin_login();

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: dashboard.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM applications WHERE id = :id");
$stmt->execute([':id' => $id]);
$app = $stmt->fetch();

if (!$app) {
    die('Application not found.');
}

$docStmt = $pdo->prepare("SELECT * FROM documents WHERE application_id = :id ORDER BY id ASC");
$docStmt->execute([':id' => $id]);
$documents = $docStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Application #<?= $app['id'] ?> — KMC Admissions</title>
<link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>

<div class="admin-header">
  <h1>KMC Admissions — Admin Panel</h1>
  <div>
    <a href="change_password.php" class="logout-link" style="margin-right:10px;">Change Password</a>
    <a href="logout.php" class="logout-link">Logout (<?= htmlspecialchars($_SESSION['admin_username']) ?>)</a>
  </div>
</div>

<div class="admin-main">
  <a href="dashboard.php" class="back-link">&larr; Back to Dashboard</a>

  <div class="detail-card">
    <span class="badge <?= $app['status'] ?>"><?= $app['status'] ?></span>
    <h2 style="margin-top:10px;">Application #<?= $app['id'] ?> — <?= htmlspecialchars($app['name']) ?></h2>

    <div class="detail-grid">
      <div class="detail-item">
        <div class="label">Father's Name</div>
        <div class="value"><?= htmlspecialchars($app['father_name']) ?></div>
      </div>
      <div class="detail-item">
        <div class="label">CNIC / B-Form</div>
        <div class="value"><?= htmlspecialchars($app['cnic']) ?></div>
      </div>
      <div class="detail-item">
        <div class="label">Date of Birth</div>
        <div class="value"><?= $app['dob'] ? date('d M Y', strtotime($app['dob'])) : '—' ?></div>
      </div>
      <div class="detail-item">
        <div class="label">Stream</div>
        <div class="value"><?= htmlspecialchars($app['stream']) ?></div>
      </div>
      <div class="detail-item">
        <div class="label">Marks</div>
        <div class="value"><?= htmlspecialchars($app['marks']) ?>%</div>
      </div>
      <div class="detail-item">
        <div class="label">Phone</div>
        <div class="value"><?= htmlspecialchars($app['phone']) ?></div>
      </div>
      <div class="detail-item">
        <div class="label">Email</div>
        <div class="value"><?= $app['email'] ? htmlspecialchars($app['email']) : '—' ?></div>
      </div>
      <div class="detail-item">
        <div class="label">Submitted</div>
        <div class="value"><?= date('d M Y, h:i A', strtotime($app['submission_date'])) ?></div>
      </div>
    </div>
  </div>

  <div class="detail-card">
    <h3 style="color:#0d1b2a;">Uploaded Documents</h3>
    <ul class="doc-list">
      <?php if (empty($documents)): ?>
        <li>No documents uploaded.</li>
      <?php else: ?>
        <?php foreach ($documents as $doc): ?>
          <li>
            <span><?= htmlspecialchars($doc['doc_label']) ?> <span style="color:#999;">(<?= strtoupper($doc['file_type']) ?>)</span></span>
            <a href="download.php?doc_id=<?= $doc['id'] ?>">Download</a>
          </li>
        <?php endforeach; ?>
      <?php endif; ?>
    </ul>
  </div>

  <div class="detail-card">
    <h3 style="color:#0d1b2a; margin-bottom:14px;">Change Status</h3>
    <form method="POST" action="dashboard.php" style="max-width:260px;">
      <input type="hidden" name="action" value="update_status">
      <input type="hidden" name="id" value="<?= $app['id'] ?>">
      <select name="status" class="status-select" style="width:100%; padding:10px; margin-bottom:12px;">
        <?php foreach (['New', 'Reviewed', 'Selected', 'Rejected'] as $s): ?>
          <option value="<?= $s ?>" <?= $app['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn-primary" style="border:none; padding:10px 18px; border-radius:6px; cursor:pointer;">Update Status</button>
    </form>
  </div>

</div>

</body>
</html>
