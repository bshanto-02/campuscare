<?php
declare(strict_types=1);
require_once __DIR__ . '/../campuscare/config/db.php';
require_once __DIR__ . '/../campuscare/config/includes/auth.php';
require_role('admin');

$byCategory = $pdo->query(
    'SELECT cat.category_name, COUNT(c.complaint_id) AS total,
            SUM(c.status = "Resolved") AS resolved
     FROM categories cat
     LEFT JOIN complaints c ON c.category_id = cat.category_id AND c.is_archived = 0
     GROUP BY cat.category_id, cat.category_name
     ORDER BY total DESC, cat.category_name'
)->fetchAll();

$byDept = $pdo->query(
    'SELECT d.department_name, COUNT(c.complaint_id) AS total,
            SUM(c.status = "Resolved") AS resolved
     FROM departments d
     LEFT JOIN complaints c ON c.department_id = d.department_id AND c.is_archived = 0
     GROUP BY d.department_id, d.department_name
     ORDER BY total DESC, d.department_name'
)->fetchAll();

$byMonth = $pdo->query(
    'SELECT DATE_FORMAT(created_at, "%Y-%m") AS ym, COUNT(*) AS total
     FROM complaints
     WHERE is_archived = 0
     GROUP BY ym
     ORDER BY ym DESC
     LIMIT 12'
)->fetchAll();

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="campuscare_complaints_report.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Tracking Code', 'Student', 'Student ID', 'Department', 'Category', 'Priority', 'Status', 'Created At', 'Resolved At']);

    $rows = $pdo->query(
        'SELECT c.tracking_code, u.full_name, u.student_id, d.department_name, cat.category_name,
                c.priority, c.status, c.created_at, c.resolved_at
         FROM complaints c
         JOIN users u ON c.user_id = u.user_id
         JOIN departments d ON c.department_id = d.department_id
         JOIN categories cat ON c.category_id = cat.category_id
         WHERE c.is_archived = 0
         ORDER BY c.created_at DESC'
    );
    while ($row = $rows->fetch()) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Reports - CampusCare Admin</title>
  <link rel="stylesheet" href="<?= htmlspecialchars(base_url('assets/style.css')) ?>">
</head>
<body>
  <header class="topbar">
    <a class="brand" href="<?= htmlspecialchars(base_url('admin/dashboard.php')) ?>">CampusCare Admin</a>
    <nav class="nav">
      <a href="<?= htmlspecialchars(base_url('admin/dashboard.php')) ?>">Dashboard</a>
      <a href="<?= htmlspecialchars(base_url('admin/complaints.php')) ?>">All Complaints</a>
      <a href="<?= htmlspecialchars(base_url('admin/categories.php')) ?>">Categories</a>
      <a href="<?= htmlspecialchars(base_url('admin/departments.php')) ?>">Departments</a>
      <a href="<?= htmlspecialchars(base_url('admin/students.php')) ?>">Students</a>
      <a href="<?= htmlspecialchars(base_url('public/logout.php')) ?>">Logout</a>
    </nav>
  </header>

  <main class="container">
    <h1>Complaint Reports & Analytics</h1>
    <p><a class="btn" href="<?= htmlspecialchars(base_url('admin/reports.php?export=csv')) ?>">Export CSV</a></p>

    <h2>By Category</h2>
    <table>
      <thead><tr><th>Category</th><th>Total</th><th>Resolved</th></tr></thead>
      <tbody>
        <?php foreach ($byCategory as $row): ?>
          <tr>
            <td><?= htmlspecialchars($row['category_name']) ?></td>
            <td><?= (int) $row['total'] ?></td>
            <td><?= (int) $row['resolved'] ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <h2 style="margin-top:24px;">By Department</h2>
    <table>
      <thead><tr><th>Department</th><th>Total</th><th>Resolved</th></tr></thead>
      <tbody>
        <?php foreach ($byDept as $row): ?>
          <tr>
            <td><?= htmlspecialchars($row['department_name']) ?></td>
            <td><?= (int) $row['total'] ?></td>
            <td><?= (int) $row['resolved'] ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <h2 style="margin-top:24px;">Monthly Submissions (Last 12 Months)</h2>
    <table>
      <thead><tr><th>Month</th><th>Complaints</th></tr></thead>
      <tbody>
        <?php foreach ($byMonth as $row): ?>
          <tr><td><?= htmlspecialchars($row['ym']) ?></td><td><?= (int) $row['total'] ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </main>
</body>
</html>