<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/includes/auth.php';
require_role('student');

$uid = (int) $_SESSION['user_id'];
$statsStmt = $pdo->prepare(
    'SELECT COUNT(*) AS total, SUM(status = "Submitted") AS submitted, SUM(status = "Under Review") AS under_review,
            SUM(status = "In Progress") AS in_progress, SUM(status = "Resolved") AS resolved
     FROM complaints WHERE user_id = :uid AND is_archived = 0'
);
$statsStmt->execute(['uid' => $uid]);
$stats = $statsStmt->fetch() ?: [];

$notifStmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0');
$notifStmt->execute(['uid' => $uid]);
$unreadNotifs = (int) $notifStmt->fetchColumn();

$recentStmt = $pdo->prepare(
    'SELECT c.complaint_id, c.tracking_code, c.title, c.status, c.priority, cat.category_name
     FROM complaints c JOIN categories cat ON c.category_id = cat.category_id
     WHERE c.user_id = :uid AND c.is_archived = 0 ORDER BY c.created_at DESC LIMIT 5'
);
$recentStmt->execute(['uid' => $uid]);
$recent = $recentStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Student Dashboard - CampusCare</title>
  <link rel="stylesheet" href="<?= htmlspecialchars(base_url('assets/style.css')) ?>">
</head>
<body>
  <header class="topbar">
    <a class="brand" href="<?= htmlspecialchars(base_url('student/dashboard.php')) ?>">CampusCare</a>
    <nav class="nav">
      <a href="<?= htmlspecialchars(base_url('student/new_complaint.php')) ?>">New Complaint</a>
      <a href="<?= htmlspecialchars(base_url('student/my_complaints.php')) ?>">My Complaints</a>
      <a href="<?= htmlspecialchars(base_url('student/notifications.php')) ?>">Notifications (<?= $unreadNotifs ?>)</a>
      <a href="<?= htmlspecialchars(base_url('student/profile.php')) ?>">Profile</a>
      <a href="<?= htmlspecialchars(base_url('public/logout.php')) ?>">Logout</a>
      <button type="button" id="themeToggle" class="btn btn-ghost" aria-pressed="false">Vivid Mode</button>
    </nav>
  </header>
  <main class="container">
    <h1>Welcome, <?= htmlspecialchars($_SESSION['full_name']) ?></h1>
    <section class="grid-kpis">
      <div class="card"><div class="kpi-label">Total</div><div class="kpi-value"><?= (int) ($stats['total'] ?? 0) ?></div></div>
      <div class="card"><div class="kpi-label">Submitted</div><div class="kpi-value"><?= (int) ($stats['submitted'] ?? 0) ?></div></div>
      <div class="card"><div class="kpi-label">Under Review</div><div class="kpi-value"><?= (int) ($stats['under_review'] ?? 0) ?></div></div>
      <div class="card"><div class="kpi-label">In Progress</div><div class="kpi-value"><?= (int) ($stats['in_progress'] ?? 0) ?></div></div>
      <div class="card"><div class="kpi-label">Resolved</div><div class="kpi-value"><?= (int) ($stats['resolved'] ?? 0) ?></div></div>
    </section>
    <h2>Recent Complaints</h2>
    <?php if (!$recent): ?><div class="card">No complaints submitted yet.</div><?php else: ?>
      <table>
        <thead><tr><th>Tracking ID</th><th>Title</th><th>Category</th><th>Priority</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach ($recent as $r): ?>
            <tr>
              <td><?= htmlspecialchars($r['tracking_code']) ?></td>
              <td><?= htmlspecialchars($r['title']) ?></td>
              <td><?= htmlspecialchars($r['category_name']) ?></td>
              <td><span class="badge <?= htmlspecialchars(priority_badge_class($r['priority'])) ?>"><?= htmlspecialchars($r['priority']) ?></span></td>
              <td><span class="badge <?= htmlspecialchars(status_badge_class($r['status'])) ?>"><?= htmlspecialchars($r['status']) ?></span></td>
              <td><a href="<?= htmlspecialchars(base_url('student/complaint_details.php?id=' . (int) $r['complaint_id'])) ?>">View</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </main>
  <?= render_theme_script() ?>
</body>
</html>