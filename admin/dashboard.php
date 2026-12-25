<?php
declare(strict_types=1);
require_once __DIR__ . '/../campuscare/config/db.php';
require_once __DIR__ . '/../campuscare/config/includes/auth.php';
require_role('admin');

$kpis = $pdo->query(
    'SELECT (SELECT COUNT(*) FROM users WHERE role = "student") AS total_students,
            COUNT(*) AS total_complaints,
            SUM(status IN ("Submitted", "Under Review")) AS pending_complaints,
            SUM(status = "In Progress") AS in_progress,
            SUM(status = "Resolved") AS resolved,
            SUM(status = "Rejected") AS rejected
     FROM complaints WHERE is_archived = 0'
)->fetch() ?: [];

$statusRows = $pdo->query('SELECT status, COUNT(*) AS cnt FROM complaints WHERE is_archived = 0 GROUP BY status')->fetchAll();
$catRows = $pdo->query('SELECT cat.category_name, COUNT(c.complaint_id) AS cnt FROM categories cat LEFT JOIN complaints c ON c.category_id = cat.category_id AND c.is_archived = 0 GROUP BY cat.category_id, cat.category_name ORDER BY cnt DESC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin Dashboard - CampusCare</title>
  <link rel="stylesheet" href="<?= htmlspecialchars(base_url('assets/style.css')) ?>">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
</head>
<body>
  <header class="topbar">
    <a class="brand" href="<?= htmlspecialchars(base_url('admin/dashboard.php')) ?>">CampusCare Admin</a>
    <nav class="nav">
      <a href="<?= htmlspecialchars(base_url('admin/complaints.php')) ?>">All Complaints</a>
      <a href="<?= htmlspecialchars(base_url('admin/categories.php')) ?>">Categories</a>
      <a href="<?= htmlspecialchars(base_url('admin/departments.php')) ?>">Departments</a>
      <a href="<?= htmlspecialchars(base_url('admin/students.php')) ?>">Students</a>
      <a href="<?= htmlspecialchars(base_url('admin/reports.php')) ?>">Reports</a>
      <a href="<?= htmlspecialchars(base_url('admin/settings.php')) ?>">Settings</a>
      <a href="<?= htmlspecialchars(base_url('public/logout.php')) ?>">Logout</a>
      <button type="button" id="themeToggle" class="btn btn-ghost" aria-pressed="false">Vivid Mode</button>
    </nav>
  </header>
  <main class="container">
    <h1>Admin Dashboard</h1>
    <section class="grid-kpis">
      <div class="card"><div class="kpi-label">Students</div><div class="kpi-value"><?= (int) ($kpis['total_students'] ?? 0) ?></div></div>
      <div class="card"><div class="kpi-label">Complaints</div><div class="kpi-value"><?= (int) ($kpis['total_complaints'] ?? 0) ?></div></div>
      <div class="card"><div class="kpi-label">Pending</div><div class="kpi-value"><?= (int) ($kpis['pending_complaints'] ?? 0) ?></div></div>
      <div class="card"><div class="kpi-label">In Progress</div><div class="kpi-value"><?= (int) ($kpis['in_progress'] ?? 0) ?></div></div>
      <div class="card"><div class="kpi-label">Resolved</div><div class="kpi-value"><?= (int) ($kpis['resolved'] ?? 0) ?></div></div>
      <div class="card"><div class="kpi-label">Rejected</div><div class="kpi-value"><?= (int) ($kpis['rejected'] ?? 0) ?></div></div>
    </section>
    <section class="charts-grid">
      <div class="card"><h3>By Status</h3><canvas id="statusChart"></canvas></div>
      <div class="card"><h3>By Category</h3><canvas id="categoryChart"></canvas></div>
    </section>
  </main>
  <script>
    const statusData = <?= json_encode($statusRows, JSON_THROW_ON_ERROR) ?>;
    const catData = <?= json_encode($catRows, JSON_THROW_ON_ERROR) ?>;
    new Chart(document.getElementById('statusChart'), { type: 'doughnut', data: { labels: statusData.map(r => r.status), datasets: [{ data: statusData.map(r => Number(r.cnt)), backgroundColor: ['#38bdf8', '#fbbf24', '#a78bfa', '#34d399', '#fb7185', '#94a3b8'] }] } });
    new Chart(document.getElementById('categoryChart'), { type: 'bar', data: { labels: catData.map(r => r.category_name), datasets: [{ label: 'Complaints', data: catData.map(r => Number(r.cnt)), backgroundColor: '#22d3ee' }] }, options: { scales: { y: { beginAtZero: true } } } });
  </script>
  <?= render_theme_script() ?>
</body>
</html>