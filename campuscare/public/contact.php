<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/includes/auth.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Contact - CampusCare</title>
  <link rel="stylesheet" href="<?= htmlspecialchars(base_url('assets/style.css')) ?>">
</head>
<body>
  <header class="topbar">
    <a class="brand" href="<?= htmlspecialchars(base_url('public/index.php')) ?>">CampusCare</a>
    <nav class="nav">
      <a href="<?= htmlspecialchars(base_url('public/index.php')) ?>">Home</a>
      <a href="<?= htmlspecialchars(base_url('public/about.php')) ?>">About</a>
      <a href="<?= htmlspecialchars(base_url('public/contact.php')) ?>">Contact</a>
      <a href="<?= htmlspecialchars(base_url('public/login.php')) ?>">Login</a>
      <a href="<?= htmlspecialchars(base_url('public/register.php')) ?>">Register</a>
      <button type="button" id="themeToggle" class="btn btn-ghost" aria-pressed="false">Vivid Mode</button>
    </nav>
  </header>
  <main class="container">
    <h1>University Helpdesk & Contact</h1>
    <div class="card">
      <p><strong>Helpdesk Email:</strong> helpdesk@campuscare.edu.bd</p>
      <p><strong>Support Hours:</strong> Sunday to Thursday, 9:00 AM - 5:00 PM (+06)</p>
      <p><strong>Closed:</strong> Friday, Saturday, and official university holidays</p>
      <p><strong>Desk Location:</strong> Student Affairs & ICT Support Center, Main Campus</p>
    </div>
    <p>
      <a class="btn" href="<?= htmlspecialchars(base_url('public/login.php')) ?>">Login</a>
      <a class="btn btn-ghost" href="<?= htmlspecialchars(base_url('public/register.php')) ?>">Register</a>
      <a class="btn btn-ghost" href="<?= htmlspecialchars(base_url('public/index.php')) ?>">Home</a>
    </p>
  </main>
  <?= render_theme_script() ?>
</body>
</html>