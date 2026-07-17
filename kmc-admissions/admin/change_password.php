<?php
session_start();
require_once __DIR__ . '/../config/db.php';  
require_once __DIR__ . '/../includes/functions.php'; 
require_admin_login();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword     = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    $stmt = $pdo->prepare("SELECT password FROM admin_users WHERE id = :id");
    $stmt->execute([':id' => $_SESSION['admin_id']]);
    $admin = $stmt->fetch();

    if (!$admin || !password_verify($currentPassword, $admin['password'])) {
        $error = 'Current password is incorrect.';
    } elseif (strlen($newPassword) < 8) {
        $error = 'New password must be at least 8 characters long.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'New password and confirmation do not match.';
    } else {
        $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
        $update = $pdo->prepare("UPDATE admin_users SET password = :p WHERE id = :id");
        $update->execute([':p' => $newHash, ':id' => $_SESSION['admin_id']]);
        $success = 'Password updated successfully. Use your new password next time you log in.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Change Password — KMC Admissions</title>
<link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>

<div class="admin-header">
  <h1>KMC Admissions — Admin Panel</h1>
  <a href="logout.php" class="logout-link">Logout (<?= htmlspecialchars($_SESSION['admin_username']) ?>)</a>
</div>

<div class="admin-main">
  <a href="dashboard.php" class="back-link">&larr; Back to Dashboard</a>

  <div class="detail-card" style="max-width:420px;">
    <h3 style="color:#0d1b2a; margin-bottom:6px;">Change Password</h3>
    <p style="color:#777; font-size:13px; margin-bottom:20px;">Update the password for account "<?= htmlspecialchars($_SESSION['admin_username']) ?>".</p>

    <?php if ($error): ?>
      <div class="login-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
      <div style="background:#e6f8ea; color:#2f9e44; padding:10px 12px; border-radius:6px; font-size:13px; margin-bottom:16px;">
        <?= htmlspecialchars($success) ?>
      </div>
    <?php endif; ?>

    <form method="POST" novalidate>
      <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Current Password</label>
      <input type="password" name="current_password" required
             style="width:100%; padding:12px; border:1px solid #ccc; border-radius:6px; margin-bottom:16px; font-size:14px;">

      <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">New Password <span style="font-weight:400; color:#888;">(min. 8 characters)</span></label>
      <input type="password" name="new_password" required minlength="8"
             style="width:100%; padding:12px; border:1px solid #ccc; border-radius:6px; margin-bottom:16px; font-size:14px;">

      <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Confirm New Password</label>
      <input type="password" name="confirm_password" required minlength="8"
             style="width:100%; padding:12px; border:1px solid #ccc; border-radius:6px; margin-bottom:20px; font-size:14px;">

      <button type="submit" class="btn-primary" style="width:100%; border:none; padding:13px; border-radius:6px; font-size:15px; cursor:pointer;">Update Password</button>
    </form>
  </div>
</div>

</body>
</html>
