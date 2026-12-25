<?php
declare(strict_types=1);
require_once __DIR__ . '/../campuscare/config/db.php';
require_once __DIR__ . '/../campuscare/config/includes/auth.php';
require_role('admin');

$statusFilter = $_GET['status'] ?? '';
$priorityFilter = $_GET['priority'] ?? '';
$deptFilter = (int) ($_GET['department_id'] ?? 0);
$search = trim($_GET['q'] ?? '');
$showArchived = !empty($_GET['archived']);

$allowedStatuses = ['Submitted', 'Under Review', 'In Progress', 'Resolved', 'Rejected', 'Closed'];
$allowedPriorities = ['Low', 'Medium', 'High', 'Urgent'];
$departments = $pdo->query('SELECT department_id, department_name FROM departments ORDER BY department_name')->fetchAll();

$where = ['c.is_archived = :archived'];
$params = ['archived' => $showArchived ? 1 : 0];
if (in_array($statusFilter, $allowedStatuses, true)) { $where[] = 'c.status = :status'; $params['status'] = $statusFilter; }
if (in_array($priorityFilter, $allowedPriorities, true)) { $where[] = 'c.priority = :priority'; $params['priority'] = $priorityFilter; }
if ($deptFilter > 0) { $where[] = 'c.department_id = :dept_id'; $params['dept_id'] = $deptFilter; }
if ($search !== '') { $where[] = '(c.tracking_code LIKE :q OR c.title LIKE :q OR u.full_name LIKE :q OR u.student_id LIKE :q)'; $params['q'] = '%' . $search . '%'; }

$stmt = $pdo->prepare(
    'SELECT c.complaint_id, c.tracking_code, c.title, c.priority, c.status, c.is_archived, c.created_at,
            u.full_name AS student_name, u.student_id, cat.category_name, d.department_name, adm.full_name AS assigned_admin
     FROM complaints c JOIN users u ON c.user_id = u.user_id JOIN categories cat ON c.category_id = cat.category_id
     JOIN departments d ON c.department_id = d.department_id LEFT JOIN users adm ON c.assigned_admin_id = adm.user_id
     WHERE ' . implode(' AND ', $where) . ' ORDER BY FIELD(c.priority, "Urgent", "High", "Medium", "Low"), c.created_at DESC'
);
$stmt->execute($params);
$complaints = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>All Complaints - CampusCare Admin</title>
  <link rel="stylesheet" href="<?= htmlspecialchars(base_url('assets/style.css')) ?>">
</head>
<body>
  <header class="topbar">
    <a class="brand" href="<?= htmlspecialchars(base_url('admin/dashboard.php')) ?>">CampusCare Admin</a>
    <nav class="nav">
      <a href="<?= htmlspecialchars(base_url('admin/dashboard.php')) ?>">Dashboard</a>
      <a href="<?= htmlspecialchars(base_url('admin/reports.php')) ?>">Reports</a>
      <a href="<?= htmlspecialchars(base_url('public/logout.php')) ?>">Logout</a>
      <button type="button" id="themeToggle" class="btn btn-ghost" aria-pressed="false">Vivid Mode</button>
    </nav>
  </header>
  <main class="container">
    <h1>All Complaints</h1>
    <form method="get" class="card" style="margin-bottom:16px;">
      <input type="text" name="q" placeholder="Tracking ID, title, student" value="<?= htmlspecialchars($search) ?>">
      <select name="status"><option value="">All statuses</option><?php foreach ($allowedStatuses as $s): ?><option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select>
      <select name="priority"><option value="">All priorities</option><?php foreach ($allowedPriorities as $p): ?><option value="<?= $p ?>" <?= $priorityFilter === $p ? 'selected' : '' ?>><?= $p ?></option><?php endforeach; ?></select>
      <select name="department_id"><option value="0">All departments</option><?php foreach ($departments as $d): ?><option value="<?= (int) $d['department_id'] ?>" <?= $deptFilter === (int) $d['department_id'] ? 'selected' : '' ?>><?= htmlspecialchars($d['department_name']) ?></option><?php endforeach; ?></select>
      <label><input type="checkbox" name="archived" value="1" <?= $showArchived ? 'checked' : '' ?>> Include archived</label>
      <button type="submit" class="btn">Filter</button>
    </form>
    <table>
      <thead><tr><th>Tracking ID</th><th>Student</th><th>Title</th><th>Department</th><th>Priority</th><th>Status</th><th>Assigned</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach ($complaints as $row): ?>
          <tr>
            <td><?= htmlspecialchars($row['tracking_code']) ?></td>
            <td><?= htmlspecialchars($row['student_name']) ?> (<?= htmlspecialchars($row['student_id'] ?? 'N/A') ?>)</td>
            <td><?= htmlspecialchars($row['title']) ?></td>
            <td><?= htmlspecialchars($row['department_name']) ?></td>
            <td><span class="badge <?= htmlspecialchars(priority_badge_class($row['priority'])) ?>"><?= htmlspecialchars($row['priority']) ?></span></td>
            <td><span class="badge <?= htmlspecialchars(status_badge_class($row['status'])) ?>"><?= htmlspecialchars($row['status']) ?></span><?= (int) $row['is_archived'] ? ' [Archived]' : '' ?></td>
            <td><?= htmlspecialchars($row['assigned_admin'] ?? 'Unassigned') ?></td>
            <td><a href="<?= htmlspecialchars(base_url('admin/complaint_manage.php?id=' . (int) $row['complaint_id'])) ?>">Manage</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </main>
  <?= render_theme_script() ?>
</body>
</html>