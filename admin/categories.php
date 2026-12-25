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
        $name = trim($_POST['category_name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        if ($name === '') {
            $error = 'Category name is required.';
        } else {
            try {
                $stmt = $pdo->prepare('INSERT INTO categories (category_name, description, is_active) VALUES (:n, :d, 1)');
                $stmt->execute(['n' => $name, 'd' => $desc !== '' ? $desc : null]);
                $notice = 'Category added.';
            } catch (PDOException $e) {
                $error = 'Could not add category (duplicate name?).';
            }
        }
    } elseif ($action === 'toggle') {
        $id = (int) ($_POST['category_id'] ?? 0);
        $pdo->prepare('UPDATE categories SET is_active = IF(is_active = 1, 0, 1) WHERE category_id = :id')->execute(['id' => $id]);
        $notice = 'Category status updated.';
    } elseif ($action === 'rename') {
        $id   = (int) ($_POST['category_id'] ?? 0);
        $name = trim($_POST['category_name'] ?? '');
        if ($id > 0 && $name !== '') {
            $pdo->prepare('UPDATE categories SET category_name = :n WHERE category_id = :id')->execute(['n' => $name, 'id' => $id]);
            $notice = 'Category renamed.';
        }
    }
}

$categories = $pdo->query('SELECT * FROM categories ORDER BY category_name')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Categories - CampusCare Admin</title></head>
<body>
  <h1>Manage Categories</h1>
  <p><a href="<?= htmlspecialchars(base_url('admin/complaints.php')) ?>">All Complaints</a> | <a href="<?= htmlspecialchars(base_url('admin/dashboard.php')) ?>">Dashboard</a></p>
  <?php if ($error !== ''): ?><p><?= htmlspecialchars($error) ?></p><?php endif; ?>
  <?php if ($notice !== ''): ?><p><?= htmlspecialchars($notice) ?></p><?php endif; ?>

  <form method="post">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
    <input type="hidden" name="action" value="add">
    <input type="text" name="category_name" placeholder="New category name" required>
    <input type="text" name="description" placeholder="Description (optional)">
    <button type="submit">Add Category</button>
  </form>

  <br>
  <table border="1" cellpadding="6" cellspacing="0">
    <thead><tr><th>ID</th><th>Name</th><th>Description</th><th>Active</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach ($categories as $c): ?>
        <tr>
          <td><?= (int) $c['category_id'] ?></td>
          <td>
            <form method="post" style="display:inline;">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
              <input type="hidden" name="action" value="rename">
              <input type="hidden" name="category_id" value="<?= (int) $c['category_id'] ?>">
              <input type="text" name="category_name" value="<?= htmlspecialchars($c['category_name']) ?>" required>
              <button type="submit">Rename</button>
            </form>
          </td>
          <td><?= htmlspecialchars($c['description'] ?? '') ?></td>
          <td><?= (int) $c['is_active'] ? 'Active' : 'Inactive' ?></td>
          <td>
            <form method="post" style="display:inline;">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
              <input type="hidden" name="action" value="toggle">
              <input type="hidden" name="category_id" value="<?= (int) $c['category_id'] ?>">
              <button type="submit"><?= (int) $c['is_active'] ? 'Deactivate' : 'Activate' ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</body>
</html>