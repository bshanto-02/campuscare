<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/includes/auth.php';
require_role('student');

$complaintId = (int) ($_GET['id'] ?? $_POST['complaint_id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM complaints WHERE complaint_id = :cid AND user_id = :uid AND status = "Submitted" AND is_archived = 0 LIMIT 1');
$stmt->execute(['cid' => $complaintId, 'uid' => (int) $_SESSION['user_id']]);
$complaint = $stmt->fetch();
if (!$complaint) { http_response_code(403); exit('Complaint cannot be edited.'); }

$categories  = $pdo->query('SELECT category_id, category_name FROM categories WHERE is_active = 1 ORDER BY category_name')->fetchAll();
$departments = $pdo->query('SELECT department_id, department_name FROM departments ORDER BY department_name')->fetchAll();
$priorities  = ['Low', 'Medium', 'High', 'Urgent'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf($_POST['csrf_token'] ?? null);
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $deptId = (int) ($_POST['department_id'] ?? 0);
    $priority = $_POST['priority'] ?? 'Medium';

    if ($title === '' || $description === '' || $categoryId <= 0 || $deptId <= 0 || !in_array($priority, $priorities, true)) {
        $errors[] = 'All fields are required.';
    } else {
        $pdo->prepare('UPDATE complaints SET title = :t, description = :d, category_id = :c, department_id = :dept, priority = :p WHERE complaint_id = :id AND user_id = :uid AND status = "Submitted" AND is_archived = 0')
            ->execute(['t' => $title, 'd' => $description, 'c' => $categoryId, 'dept' => $deptId, 'p' => $priority, 'id' => $complaintId, 'uid' => (int) $_SESSION['user_id']]);
        header('Location: ' . base_url('student/complaint_details.php?id=' . $complaintId . '&updated=1'));
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Edit Complaint - CampusCare</title>
  <link rel="stylesheet" href="<?= htmlspecialchars(base_url('assets/style.css')) ?>">
</head>
<body>
  <header class="topbar"><a class="brand" href="<?= htmlspecialchars(base_url('student/dashboard.php')) ?>">CampusCare</a><nav class="nav"><button type="button" id="themeToggle" class="btn btn-ghost" aria-pressed="false">Vivid Mode</button></nav></header>
  <main class="container">
    <h1>Edit <?= htmlspecialchars($complaint['tracking_code']) ?></h1>
    <?php foreach ($errors as $e): ?><div class="card badge-bad"><?= htmlspecialchars($e) ?></div><?php endforeach; ?>
    <form method="post" class="card">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
      <input type="hidden" name="complaint_id" value="<?= $complaintId ?>">
      <label>Title<br><input type="text" name="title" value="<?= htmlspecialchars($complaint['title']) ?>" required></label><br><br>
      <label>Category<br><select name="category_id"><?php foreach ($categories as $c): ?><option value="<?= (int) $c['category_id'] ?>" <?= (int) $c['category_id'] === (int) $complaint['category_id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['category_name']) ?></option><?php endforeach; ?></select></label><br><br>
      <label>Department<br><select name="department_id"><?php foreach ($departments as $d): ?><option value="<?= (int) $d['department_id'] ?>" <?= (int) $d['department_id'] === (int) $complaint['department_id'] ? 'selected' : '' ?>><?= htmlspecialchars($d['department_name']) ?></option><?php endforeach; ?></select></label><br><br>
      <label>Priority<br><select name="priority"><?php foreach ($priorities as $p): ?><option value="<?= $p ?>" <?= $p === $complaint['priority'] ? 'selected' : '' ?>><?= $p ?></option><?php endforeach; ?></select></label><br><br>
      <label>Description<br><textarea name="description" rows="5" cols="60" required><?= htmlspecialchars($complaint['description']) ?></textarea></label><br><br>
      <button type="submit" class="btn">Save Changes</button>
    </form>
  </main>
  <?= render_theme_script() ?>
</body>
</html>