<?php
declare(strict_types=1);
require_once __DIR__ . '/../campuscare/config/db.php';
require_once __DIR__ . '/../campuscare/config/includes/auth.php';
require_role('admin');

$error = '';
$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf($_POST['csrf_token'] ?? null);
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim($_POST['department_name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        if ($name === '') {
            $error = 'Department name is required.';
        } else {
            try {
                $stmt = $pdo->prepare('INSERT INTO departments (department_name, description) VALUES (:n, :d)');
                $stmt->execute(['n' => $name, 'd' => $desc !== '' ? $desc : null]);
                $notice = 'Department added.';
            } catch (PDOException $e) {
                $error = 'Could not add department (duplicate name?).';
            }
        }
    } elseif ($action === 'rename') {
        $id   = (int) ($_POST['department_id'] ?? 0);
        $name = trim($_POST['department_name'] ?? '');
        if ($id > 0 && $name !== '') {
            $pdo->prepare('UPDATE departments SET department_name = :n WHERE department_id = :id')->execute(['n' => $name, 'id' => $id]);
            $notice = 'Department updated.';
        }
    }
}

$departments = $pdo->query('SELECT * FROM departments ORDER BY department_name')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Departments - CampusCare Admin</title></head>
<body>
  <h1>Manage Departments</h1>
  <p><a href="<?= htmlspecialchars(base_url('admin/complaints.php')) ?>">All Complaints</a> | <a href="<?= htmlspecialchars(base_url('admin/dashboard.php')) ?>">Dashboard</a></p>
  <?php if ($error !== ''): ?><p><?= htmlspecialchars($error) ?></p><?php endif; ?>
  <?php if ($notice !== ''): ?><p><?= htmlspecialchars($notice) ?></p><?php endif; ?>

  <form method="post">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
    <input type="hidden" name="action" value="add">
    <input type="text" name="department_name" placeholder="New department name" required>
    <input type="text" name="description" placeholder="Description (optional)">
    <button type="submit">Add Department</button>
  </form>

  <br>
  <table border="1" cellpadding="6" cellspacing="0">
    <thead><tr><th>ID</th><th>Department</th><th>Description</th><th>Action</th></tr></thead>
    <tbody>
      <?php foreach ($departments as $d): ?>
        <tr>
          <td><?= (int) $d['department_id'] ?></td>
          <td>
            <form method="post" style="display:inline;">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
              <input type="hidden" name="action" value="rename">
              <input type="hidden" name="department_id" value="<?= (int) $d['department_id'] ?>">
              <input type="text" name="department_name" value="<?= htmlspecialchars($d['department_name']) ?>" required>
              <button type="submit">Rename</button>
            </form>
          </td>
          <td><?= htmlspecialchars($d['description'] ?? '') ?></td>
          <td>Created <?= htmlspecialchars($d['created_at']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</body>
</html>