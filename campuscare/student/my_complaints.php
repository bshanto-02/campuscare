<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/includes/auth.php';
require_role('student');

$stmt = $pdo->prepare(
    'SELECT c.complaint_id, c.tracking_code, c.title, c.priority, c.status, c.created_at, cat.category_name, d.department_name
     FROM complaints c JOIN categories cat ON c.category_id = cat.category_id JOIN departments d ON c.department_id = d.department_id
     WHERE c.user_id = :uid AND c.is_archived = 0 ORDER BY c.created_at DESC'
);
$stmt->execute(['uid' => (int) $_SESSION['user_id']]);
$complaints = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>My Complaints - CampusCare</title>
  <link rel="stylesheet" href="<?= htmlspecialchars(base_url('assets/style.css')) ?>">
</head>
<body>
  <header class="topbar">
    <a class="brand" href="<?= htmlspecialchars(base_url('student/dashboard.php')) ?>">CampusCare</a>
    <nav class="nav">
      <a href="<?= htmlspecialchars(base_url('student/dashboard.php')) ?>">Dashboard</a>
      <a href="<?= htmlspecialchars(base_url('student/new_complaint.php')) ?>">New Complaint</a>
      <a href="<?= htmlspecialchars(base_url('public/logout.php')) ?>">Logout</a>
      <button type="button" id="themeToggle" class="btn btn-ghost" aria-pressed="false">Vivid Mode</button>
    </nav>
  </header>
  <main class="container">
    <h1>My Complaints</h1>
    <?php if (!empty($_GET['deleted'])): ?><div class="card badge-ok">Complaint deleted.</div><?php endif; ?>
    <?php if (!$complaints): ?><div class="card">No complaints submitted yet.</div><?php else: ?>
      <table>
        <thead><tr><th>Tracking ID</th><th>Title</th><th>Category</th><th>Department</th><th>Priority</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($complaints as $row): ?>
            <tr>
              <td><?= htmlspecialchars($row['tracking_code']) ?></td>
              <td><?= htmlspecialchars($row['title']) ?></td>
              <td><?= htmlspecialchars($row['category_name']) ?></td>
              <td><?= htmlspecialchars($row['department_name']) ?></td>
              <td><span class="badge <?= htmlspecialchars(priority_badge_class($row['priority'])) ?>"><?= htmlspecialchars($row['priority']) ?></span></td>
              <td><span class="badge <?= htmlspecialchars(status_badge_class($row['status'])) ?>"><?= htmlspecialchars($row['status']) ?></span></td>
              <td>
                <a href="<?= htmlspecialchars(base_url('student/complaint_details.php?id=' . (int) $row['complaint_id'])) ?>">View</a>
                <?php if ($row['status'] === 'Submitted'): ?>
                  | <a href="<?= htmlspecialchars(base_url('student/edit_complaint.php?id=' . (int) $row['complaint_id'])) ?>">Edit</a>
                  | <form method="post" action="<?= htmlspecialchars(base_url('student/delete_complaint.php')) ?>" style="display:inline;" onsubmit="return confirm('Delete this complaint?');">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                      <input type="hidden" name="complaint_id" value="<?= (int) $row['complaint_id'] ?>">
                      <button type="submit" class="btn btn-ghost">Delete</button>
                    </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </main>
  <?= render_theme_script() ?>
</body>
</html>