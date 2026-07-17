<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin_login();

// ---- Handle inline status change ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $id     = (int) ($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $validStatuses = ['New', 'Reviewed', 'Selected', 'Rejected'];

    if ($id > 0 && in_array($status, $validStatuses, true)) {
        $stmt = $pdo->prepare("UPDATE applications SET status = :s WHERE id = :id");
        $stmt->execute([':s' => $status, ':id' => $id]);
    }
    header('Location: dashboard.php' . (isset($_GET['q']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
    exit;
}

// ---- Stats ----
$total    = (int) $pdo->query("SELECT COUNT(*) c FROM applications")->fetch()['c'];
$newCount = (int) $pdo->query("SELECT COUNT(*) c FROM applications WHERE status = 'New'")->fetch()['c'];
$selCount = (int) $pdo->query("SELECT COUNT(*) c FROM applications WHERE status = 'Selected'")->fetch()['c'];
$rejCount = (int) $pdo->query("SELECT COUNT(*) c FROM applications WHERE status = 'Rejected'")->fetch()['c'];

// ---- Search / filter / pagination ----
$search = trim($_GET['q'] ?? '');
$streamFilter = $_GET['stream'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 15;
$offset = ($page - 1) * $perPage;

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

$countStmt = $pdo->prepare("SELECT COUNT(*) c FROM applications $whereSql");
$countStmt->execute($params);
$totalFiltered = (int) $countStmt->fetch()['c'];
$totalPages = max(1, (int) ceil($totalFiltered / $perPage));

$listStmt = $pdo->prepare(
    "SELECT id, name, father_name, cnic, phone, stream, marks, submission_date, status
     FROM applications $whereSql
     ORDER BY submission_date DESC
     LIMIT :limit OFFSET :offset"
);
foreach ($params as $k => $v) $listStmt->bindValue($k, $v);
$listStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$listStmt->execute();
$applications = $listStmt->fetchAll();

function qs($overrides = []) {
    $params = array_merge($_GET, $overrides);
    return http_build_query($params);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard — KMC Admissions</title>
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

  <div class="stats-grid">
    <div class="stat-card">
      <div class="num"><?= $total ?></div>
      <div class="label">Total Applications</div>
    </div>
    <div class="stat-card new">
      <div class="num"><?= $newCount ?></div>
      <div class="label">New / Unreviewed</div>
    </div>
    <div class="stat-card selected">
      <div class="num"><?= $selCount ?></div>
      <div class="label">Selected</div>
    </div>
    <div class="stat-card rejected">
      <div class="num"><?= $rejCount ?></div>
      <div class="label">Rejected</div>
    </div>
  </div>

  <form class="toolbar" method="GET">
    <input type="text" name="q" placeholder="Search by name, CNIC or phone..." value="<?= htmlspecialchars($search) ?>">

    <select name="stream">
      <option value="">All Streams</option>
      <?php foreach (['Pre-Medical', 'Pre-Engineering', 'ICS'] as $s): ?>
        <option value="<?= $s ?>" <?= $streamFilter === $s ? 'selected' : '' ?>><?= $s ?></option>
      <?php endforeach; ?>
    </select>

    <select name="status">
      <option value="">All Statuses</option>
      <?php foreach (['New', 'Reviewed', 'Selected', 'Rejected'] as $s): ?>
        <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= $s ?></option>
      <?php endforeach; ?>
    </select>

    <button type="submit" class="btn-primary">Filter</button>
    <a href="dashboard.php" class="btn-link" style="color:#555;font-size:13px;">Reset</a>
    <a href="export_csv.php?<?= qs() ?>" class="btn-link btn-export">Export to CSV</a>
  </form>

  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Name</th>
          <th>Father Name</th>
          <th>CNIC</th>
          <th>Stream</th>
          <th>Marks</th>
          <th>Phone</th>
          <th>Submitted</th>
          <th>Status</th>
          <th>Documents</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($applications)): ?>
          <tr class="empty-row"><td colspan="10">No applications found.</td></tr>
        <?php else: ?>
          <?php foreach ($applications as $app): ?>
            <tr>
              <td>#<?= $app['id'] ?></td>
              <td><?= htmlspecialchars($app['name']) ?></td>
              <td><?= htmlspecialchars($app['father_name']) ?></td>
              <td><?= htmlspecialchars($app['cnic']) ?></td>
              <td><?= htmlspecialchars($app['stream']) ?></td>
              <td><?= htmlspecialchars($app['marks']) ?>%</td>
              <td><?= htmlspecialchars($app['phone']) ?></td>
              <td><?= date('d M Y, h:i A', strtotime($app['submission_date'])) ?></td>
              <td>
                <form method="POST" style="display:inline;">
                  <input type="hidden" name="action" value="update_status">
                  <input type="hidden" name="id" value="<?= $app['id'] ?>">
                  <select name="status" class="status-select badge <?= $app['status'] ?>" onchange="this.form.submit()">
                    <?php foreach (['New', 'Reviewed', 'Selected', 'Rejected'] as $s): ?>
                      <option value="<?= $s ?>" <?= $app['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                    <?php endforeach; ?>
                  </select>
                </form>
              </td>
              <td><a class="action-link" href="view_application.php?id=<?= $app['id'] ?>">View / Download</a></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>

    <?php if ($totalPages > 1): ?>
      <div class="pagination">
        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
          <a href="?<?= qs(['page' => $p]) ?>" class="<?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
        <?php endfor; ?>
      </div>
    <?php endif; ?>
  </div>

</div>

</body>
</html>
