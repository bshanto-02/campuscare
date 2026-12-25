<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/includes/auth.php';
require_role('student');

$uid = (int) $_SESSION['user_id'];
$notice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf($_POST['csrf_token'] ?? null);
    $fullName = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    if ($fullName !== '') {
        $pdo->prepare('UPDATE users SET full_name = :n, phone = :p WHERE user_id = :uid AND role = "student"')
            ->execute(['n' => $fullName, 'p' => $phone !== '' ? $phone : null, 'uid' => $uid]);
        $_SESSION['full_name'] = $fullName;
        $notice = 'Profile updated.';
    }
}
$stmt = $pdo->prepare('SELECT u.full_name, u.student_id, u.email, u.phone, d.department_name FROM users u LEFT JOIN departments d ON u.department_id = d.department_id WHERE u.user_id = :uid LIMIT 1');
$stmt->execute(['uid' => $uid]);
$profile = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Profile - CampusCare</title>
  <link rel="stylesheet" href="<?= htmlspecialchars(base_url('assets/style.css')) ?>">
</head>
<body>
  <header class="topbar"><a class="brand" href="<?= htmlspecialchars(base_url('student/dashboard.php')) ?>">CampusCare</a><nav class="nav"><a href="<?= htmlspecialchars(base_url('student/dashboard.php')) ?>">Dashboard</a><button type="button" id="themeToggle" class="btn btn-ghost" aria-pressed="false">Vivid Mode</button></nav></header>
  <main class="container">
    <h1>Student Profile</h1>
    <?php if ($notice !== ''): ?><div class="card badge-ok"><?= htmlspecialchars($notice) ?></div><?php endif; ?>
    <form method="post" class="card">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
      <p><strong>Student ID:</strong> <?= htmlspecialchars($profile['student_id'] ?? '') ?> | <strong>Email:</strong> <?= htmlspecialchars($profile['email'] ?? '') ?></p>
      <label>Full Name<br><input type="text" name="full_name" value="<?= htmlspecialchars($profile['full_name'] ?? '') ?>" required></label><br><br>
      <label>Phone<br><input type="text" name="phone" value="<?= htmlspecialchars($profile['phone'] ?? '') ?>"></label><br><br>
      <button type="submit" class="btn">Save Profile</button>
    </form>
  </main>
  <?= render_theme_script() ?>
</body>
</html>