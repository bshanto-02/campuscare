<?php
declare(strict_types=1);
require_once __DIR__ . '/../campuscare/config/db.php';
require_once __DIR__ . '/../campuscare/config/includes/auth.php';
require_role('admin');

$uid = (int) $_SESSION['user_id'];
$errors = [];
$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf($_POST['csrf_token'] ?? null);
    $current = $_POST['current_password'] ?? '';
    $newPass = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE user_id = :uid LIMIT 1');
    $stmt->execute(['uid' => $uid]);
    $row = $stmt->fetch();

    if (!$row || !password_verify($current, $row['password_hash'])) {
        $errors[] = 'Current password is incorrect.';
    }
    if (strlen($newPass) < 8) {
        $errors[] = 'New password must be at least 8 characters.';
    }
    if (!hash_equals($newPass, $confirm)) {
        $errors[] = 'New passwords do not match.';
    }

    if (!$errors) {
        $hash = password_hash($newPass, PASSWORD_DEFAULT);
        $pdo->prepare('UPDATE users SET password_hash = :h WHERE user_id = :uid')
            ->execute(['h' => $hash, 'uid' => $uid]);
        $notice = 'Admin password updated.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin Settings - CampusCare</title>
  <link rel="stylesheet" href="<?= htmlspecialchars(base_url('assets/style.css')) ?>">
</head>
<body>
  <header class="topbar">
    <a class="brand" href="<?= htmlspecialchars(base_url('admin/dashboard.php')) ?>">CampusCare Admin</a>
    <nav class="nav">
      <a href="<?= htmlspecialchars(base_url('admin/dashboard.php')) ?>">Dashboard</a>
      <a href="<?= htmlspecialchars(base_url('admin/complaints.php')) ?>">All Complaints</a>
      <a href="<?= htmlspecialchars(base_url('admin/reports.php')) ?>">Reports</a>
      <a href="<?= htmlspecialchars(base_url('public/logout.php')) ?>">Logout</a>
    </nav>
  </header>
  <main class="container">
    <h1>Admin Security Settings</h1>
    <?php if ($notice !== ''): ?><div class="card"><?= htmlspecialchars($notice) ?></div><?php endif; ?>
    <?php foreach ($errors as $e): ?><div class="card"><?= htmlspecialchars($e) ?></div><?php endforeach; ?>
    <form method="post" class="card">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
      <label>Current Password<br><input type="password" name="current_password" required></label><br><br>
      <label>New Password<br><input type="password" name="new_password" required></label><br><br>
      <label>Confirm New Password<br><input type="password" name="confirm_password" required></label><br><br>
      <button type="submit" class="btn">Update Password</button>
    </form>
  </main>
</body>
</html>