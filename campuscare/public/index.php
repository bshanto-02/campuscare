<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/includes/auth.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>CampusCare</title>
  <link rel="stylesheet" href="<?= htmlspecialchars(base_url('assets/style.css')) ?>">
</head>
<body>
  <header class="topbar">
    <a class="brand" href="<?= htmlspecialchars(base_url('public/index.php')) ?>">CampusCare</a>
    <nav class="nav">
      <a href="<?= htmlspecialchars(base_url('public/about.php')) ?>">About</a>
      <a href="<?= htmlspecialchars(base_url('public/contact.php')) ?>">Contact</a>
      <a href="<?= htmlspecialchars(base_url('public/login.php')) ?>">Login</a>
      <a href="<?= htmlspecialchars(base_url('public/register.php')) ?>">Register</a>
      <button type="button" id="themeToggle" class="btn btn-ghost" aria-pressed="false">Vivid Mode</button>
    </nav>
  </header>
  <main class="container">
    <h1>CampusCare</h1>
    <div class="card">
      <p>Student Complaint Management System with role-based access, audit trails, file attachments, and reporting.</p>
      <p>
        <a class="btn" href="<?= htmlspecialchars(base_url('public/login.php')) ?>">Sign In</a>
        <a class="btn btn-ghost" href="<?= htmlspecialchars(base_url('public/register.php')) ?>">Student Registration</a>
      </p>
    </div>
  </main>
  <?= render_theme_script() ?>
</body>
</html>