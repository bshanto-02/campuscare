<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/includes/auth.php';

if (empty($_SESSION['registration_complete'])) {
    header('Location: ' . base_url('public/register.php'));
    exit;
}
unset($_SESSION['registration_complete']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Registration Complete - CampusCare</title>
  <link rel="stylesheet" href="<?= htmlspecialchars(base_url('assets/style.css')) ?>">
</head>
<body>
  <header class="topbar">
    <a class="brand" href="<?= htmlspecialchars(base_url('public/index.php')) ?>">CampusCare</a>
    <nav class="nav">
      <a href="<?= htmlspecialchars(base_url('public/login.php')) ?>">Login</a>
      <button type="button" id="themeToggle" class="btn btn-ghost" aria-pressed="false">Vivid Mode</button>
    </nav>
  </header>
  <main class="container">
    <section class="card">
      <h1>Registration Complete</h1>
      <p class="badge-ok">Your student account was created successfully.</p>
      <p>You can now sign in with your registered email and password.</p>
      <a class="btn" href="<?= htmlspecialchars(base_url('public/login.php')) ?>">Go to Login</a>
    </section>
  </main>
  <?= render_theme_script() ?>
</body>
</html>
