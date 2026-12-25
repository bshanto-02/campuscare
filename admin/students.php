<?php
declare(strict_types=1);
require_once __DIR__ . '/../campuscare/config/db.php';
require_once __DIR__ . '/../campuscare/config/includes/auth.php';
require_role('admin');

$notice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf($_POST['csrf_token'] ?? null);
    $uid = (int) ($_POST['user_id'] ?? 0);
    if ($uid > 0) {
        $pdo->prepare('UPDATE users SET is_active = IF(is_active = 1, 0, 1) WHERE user_id = :id AND role = "student"')
            ->execute(['id' => $uid]);
        $notice = 'Student account status updated.';
    }
}

$students = $pdo->query(
    'SELECT u.user_id, u.full_name, u.student_id, u.email, u.phone, u.is_active, u.created_at,
            d.department_name
     FROM users u
     LEFT JOIN departments d ON u.department_id = d.department_id
     WHERE u.role = "student"
     ORDER BY u.created_at DESC'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Students - CampusCare Admin</title></head>
<body>
  <h1>Manage Students</h1>
  <p><a href="<?= htmlspecialchars(base_url('admin/complaints.php')) ?>">All Complaints</a> | <a href="<?= htmlspecialchars(base_url('admin/dashboard.php')) ?>">Dashboard</a></p>
  <?php if ($notice !== ''): ?><p><?= htmlspecialchars($notice) ?></p><?php endif; ?>

  <table border="1" cellpadding="6" cellspacing="0">
    <thead>
      <tr><th>ID</th><th>Student ID</th><th>Name</th><th>Email</th><th>Department</th><th>Status</th><th>Action</th></tr>
    </thead>
    <tbody>
      <?php foreach ($students as $s): ?>
        <tr>
          <td><?= (int) $s['user_id'] ?></td>
          <td><?= htmlspecialchars($s['student_id'] ?? '') ?></td>
          <td><?= htmlspecialchars($s['full_name']) ?></td>
          <td><?= htmlspecialchars($s['email']) ?></td>
          <td><?= htmlspecialchars($s['department_name'] ?? 'N/A') ?></td>
          <td><?= (int) $s['is_active'] ? 'Active' : 'Inactive' ?></td>
          <td>
            <form method="post" style="display:inline;">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
              <input type="hidden" name="user_id" value="<?= (int) $s['user_id'] ?>">
              <button type="submit"><?= (int) $s['is_active'] ? 'Deactivate' : 'Activate' ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</body>
</html>