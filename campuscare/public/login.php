<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/includes/auth.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf($_POST['csrf_token'] ?? null);
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT user_id, full_name, password_hash, role, is_active FROM users WHERE email = :email LIMIT 1');
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    if (!$user || !(int) $user['is_active'] || !password_verify($password, $user['password_hash'])) {
        $error = 'Invalid credentials or inactive account.';
    } else {
        session_regenerate_id(true);
        $_SESSION['user_id']   = (int) $user['user_id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role']      = $user['role'];
        header('Location: ' . base_url($user['role'] === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php'));
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Login - CampusCare</title>
  <link rel="stylesheet" href="<?= htmlspecialchars(base_url('assets/style.css')) ?>">
</head>
<body>
  <header class="topbar">
    <a class="brand" href="<?= htmlspecialchars(base_url('public/index.php')) ?>">CampusCare</a>
    <nav class="nav">
      <a href="<?= htmlspecialchars(base_url('public/register.php')) ?>">Register</a>
      <button type="button" id="themeToggle" class="btn btn-ghost" aria-pressed="false">Vivid Mode</button>
    </nav>
  </header>
  <main class="container">
    <h1>Login</h1>
    <?php if (!empty($_GET['registered'])): ?><div class="card badge-ok">Registration complete. Please sign in.</div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="card badge-bad"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="post" class="card">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
      <label>Email<br><input type="email" name="email" required></label><br><br>
      <label>Password<br><input type="password" name="password" required></label><br><br>
      <button type="submit" class="btn">Sign In</button>
    </form>
  </main>
  <?= render_theme_script() ?>
</body>
</html>