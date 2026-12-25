<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/includes/auth.php';
require_role('student');

$complaintId = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    'SELECT c.*, cat.category_name, d.department_name FROM complaints c
     JOIN categories cat ON c.category_id = cat.category_id JOIN departments d ON c.department_id = d.department_id
     WHERE c.complaint_id = :cid AND c.user_id = :uid AND c.is_archived = 0 LIMIT 1'
);
$stmt->execute(['cid' => $complaintId, 'uid' => (int) $_SESSION['user_id']]);
$complaint = $stmt->fetch();
if (!$complaint) { http_response_code(404); exit('Complaint not found.'); }

$attStmt = $pdo->prepare('SELECT file_name, file_path FROM complaint_attachments WHERE complaint_id = :cid');
$attStmt->execute(['cid' => $complaintId]);
$attachments = $attStmt->fetchAll();

$updStmt = $pdo->prepare(
    'SELECT u.new_status, u.message, u.created_at, usr.full_name FROM complaint_updates u
     JOIN users usr ON u.updated_by = usr.user_id WHERE u.complaint_id = :cid ORDER BY u.created_at ASC'
);
$updStmt->execute(['cid' => $complaintId]);
$updates = $updStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Complaint Details - CampusCare</title>
  <link rel="stylesheet" href="<?= htmlspecialchars(base_url('assets/style.css')) ?>">
</head>
<body>
  <header class="topbar">
    <a class="brand" href="<?= htmlspecialchars(base_url('student/dashboard.php')) ?>">CampusCare</a>
    <nav class="nav">
      <a href="<?= htmlspecialchars(base_url('student/my_complaints.php')) ?>">My Complaints</a>
      <button type="button" id="themeToggle" class="btn btn-ghost" aria-pressed="false">Vivid Mode</button>
    </nav>
  </header>
  <main class="container">
    <h1><?= htmlspecialchars($complaint['tracking_code']) ?> — <?= htmlspecialchars($complaint['title']) ?></h1>
    <div class="card">
      <p><strong>Category:</strong> <?= htmlspecialchars($complaint['category_name']) ?> | <strong>Department:</strong> <?= htmlspecialchars($complaint['department_name']) ?></p>
      <p>
        <strong>Priority:</strong> <span class="badge <?= htmlspecialchars(priority_badge_class($complaint['priority'])) ?>"><?= htmlspecialchars($complaint['priority']) ?></span>
        <strong>Status:</strong> <span class="badge <?= htmlspecialchars(status_badge_class($complaint['status'])) ?>"><?= htmlspecialchars($complaint['status']) ?></span>
      </p>
      <p><?= nl2br(htmlspecialchars($complaint['description'])) ?></p>
    </div>
    <h2>Attachments</h2>
    <div class="card">
      <?php if (!$attachments): ?>None<?php else: ?><ul><?php foreach ($attachments as $a): ?><li><a href="<?= htmlspecialchars(base_url($a['file_path'])) ?>" target="_blank" rel="noopener"><?= htmlspecialchars($a['file_name']) ?></a></li><?php endforeach; ?></ul><?php endif; ?>
    </div>
    <h2>Status History</h2>
    <div class="card">
      <ul><?php foreach ($updates as $u): ?><li><strong><?= htmlspecialchars($u['new_status'] ?? 'Update') ?></strong> (<?= htmlspecialchars($u['created_at']) ?> — <?= htmlspecialchars($u['full_name']) ?>): <?= htmlspecialchars($u['message']) ?></li><?php endforeach; ?></ul>
    </div>
  </main>
  <?= render_theme_script() ?>
</body>
</html>