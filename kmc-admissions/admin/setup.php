<?php
/**
 * ONE-TIME SETUP SCRIPT
 * ------------------------------------------------------------
 * Creates the default admin account:
 *   username: admin
 *   password: admin123
 *
 * HOW TO USE:
 *   1. Upload this file along with the rest of the project.
 *   2. Visit https://yourdomain.com/admin/setup.php once in your browser.
 *   3. Confirm you see "Admin account created successfully."
 *   4. DELETE this file from the server immediately afterwards.
 *      Leaving it online would let anyone reset the admin password.
 * ------------------------------------------------------------
 */

require_once __DIR__ . '/../config/db.php';

$username = 'admin';
$password = 'admin123';

$check = $pdo->prepare("SELECT id FROM admin_users WHERE username = :u");
$check->execute([':u' => $username]);

if ($check->fetch()) {
    die('An admin account already exists. Delete setup.php now for security.');
}

$hash = password_hash($password, PASSWORD_BCRYPT);

$stmt = $pdo->prepare("INSERT INTO admin_users (username, password) VALUES (:u, :p)");
$stmt->execute([':u' => $username, ':p' => $hash]);

echo "Admin account created successfully.<br>";
echo "Username: admin &nbsp; | &nbsp; Password: admin123<br><br>";
echo "<strong>Important: delete admin/setup.php from the server right now.</strong>";
