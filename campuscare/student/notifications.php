<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/includes/auth.php';
require_role('student');

$uid = (int) $_SESSION['user_id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf($_POST['csrf_token'] ?? null);
    if (($_POST['action'] ?? '') === 'mark_all') {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = :uid')->execute(['uid' => $uid]);
    } elseif (($_POST['action'] ?? '') === 'mark_one') {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE notification_id = :nid AND user_id = :uid')
            ->execute(['nid' => (int) ($_POST['notification_id'] ?? 0), 'uid' => $uid]);
    }
    header('Location: ' . base_url('student/notifications.php'));
    exit;
}

$stmt = $pdo->prepare(
    'SELECT n.notification_id, n.complaint_id, n.message, n.is_read, n.created_at, c.tracking_code
     FROM notifications n LEFT JOIN complaints c ON n.complaint_id = c.complaint_id
     WHERE n.user_id = :uid ORDER BY n.created_at DESC'
);
$stmt->execute(['uid' => $uid]);
$notifications = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Notifications - CampusCare</title>
  <link rel="stylesheet" href="<?= htmlspecialchars(base_url('assets/style.css')) ?>">
</head>
<body>
  <header class="topbar"><a class="brand" href="<?= htmlspecialchars(base_url('student/dashboard.php')) ?>">CampusCare</a><nav class="nav"><a href="<?= htmlspecialchars(base_url('student/dashboard.php')) ?>">Dashboard</a><button type="button" id="themeToggle" class="btn btn-ghost" aria-pressed="false">Vivid Mode</button></nav></header>
  <main class="container">
    <h1>Notifications</h1>
    <form method="post" style="margin-bottom:16px;"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>"><input type="hidden" name="action" value="mark_all"><button type="submit" class="btn btn-ghost">Mark All as Read</button></form>
    <?php if (!$notifications): ?><div class="card">No notifications yet.</div><?php else: ?>
      <table>
        <thead><tr><th>Status</th><th>Message</th><th>Complaint</th><th>Time</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach ($notifications as $n): ?>
            <tr>
              <td><span class="badge <?= (int) $n['is_read'] ? 'badge-ok' : 'badge-warn' ?>"><?= (int) $n['is_read'] ? 'Read' : 'Unread' ?></span></td>
              <td><?= htmlspecialchars($n['message']) ?></td>
              <td><?php if ($n['complaint_id']): ?><a href="<?= htmlspecialchars(base_url('student/complaint_details.php?id=' . (int) $n['complaint_id'])) ?>"><?= htmlspecialchars($n['tracking_code'] ?? ('#' . (int) $n['complaint_id'])) ?></a><?php else: ?>—<?php endif; ?></td>
              <td><?= htmlspecialchars($n['created_at']) ?></td>
              <td><?php if (!(int) $n['is_read']): ?><form method="post" style="display:inline;"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>"><input type="hidden" name="action" value="mark_one"><input type="hidden" name="notification_id" value="<?= (int) $n['notification_id'] ?>"><button type="submit" class="btn btn-ghost">Mark Read</button></form><?php endif; ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </main>
  <?= render_theme_script() ?>
</body>
</html>