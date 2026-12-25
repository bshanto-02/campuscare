<?php
declare(strict_types=1);
require_once __DIR__ . '/../campuscare/config/db.php';
require_once __DIR__ . '/../campuscare/config/includes/auth.php';
require_role('admin');

$complaintId = (int) ($_GET['id'] ?? $_POST['complaint_id'] ?? 0);
$allowedStatuses = ['Submitted', 'Under Review', 'In Progress', 'Resolved', 'Rejected', 'Closed'];
$allowedPriorities = ['Low', 'Medium', 'High', 'Urgent'];
$admins = $pdo->query('SELECT user_id, full_name FROM users WHERE role = "admin" AND is_active = 1 ORDER BY full_name')->fetchAll();
$notice = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf($_POST['csrf_token'] ?? null);
    $stmt = $pdo->prepare('SELECT * FROM complaints WHERE complaint_id = :cid LIMIT 1');
    $stmt->execute(['cid' => $complaintId]);
    $current = $stmt->fetch();
    if (!$current) { http_response_code(404); exit('Complaint not found.'); }

    if (($_POST['action'] ?? 'update') === 'toggle_archive') {
        $next = (int) $current['is_archived'] === 1 ? 0 : 1;
        $pdo->prepare('UPDATE complaints SET is_archived = :a WHERE complaint_id = :cid')->execute(['a' => $next, 'cid' => $complaintId]);
        $pdo->prepare('INSERT INTO complaint_updates (complaint_id, updated_by, old_status, new_status, message) VALUES (:cid, :uid, :o, :n, :m)')
            ->execute(['cid' => $complaintId, 'uid' => (int) $_SESSION['user_id'], 'o' => $current['status'], 'n' => $current['status'], 'm' => $next ? 'Archived.' : 'Restored.']);
        $notice = $next ? 'Archived.' : 'Restored.';
    } else {
        $newStatus = $_POST['status'] ?? $current['status'];
        $newPriority = $_POST['priority'] ?? $current['priority'];
        $assignedId = (int) ($_POST['assigned_admin_id'] ?? 0);
        $message = trim($_POST['message'] ?? '');
        if ($message === '') $errors[] = 'Response message is required.';
        if (!$errors) {
            $pdo->beginTransaction();
            $resSql = in_array($newStatus, ['Resolved', 'Closed'], true)
                ? ($current['resolved_at'] === null ? ', resolved_at = CURRENT_TIMESTAMP' : ', resolved_at = resolved_at')
                : ', resolved_at = NULL';
            $pdo->prepare("UPDATE complaints SET status = :s, priority = :p, assigned_admin_id = :a{$resSql} WHERE complaint_id = :cid")
                ->execute(['s' => $newStatus, 'p' => $newPriority, 'a' => $assignedId > 0 ? $assignedId : null, 'cid' => $complaintId]);
            $pdo->prepare('INSERT INTO complaint_updates (complaint_id, updated_by, old_status, new_status, message) VALUES (:cid, :uid, :o, :n, :m)')
                ->execute(['cid' => $complaintId, 'uid' => (int) $_SESSION['user_id'], 'o' => $current['status'], 'n' => $newStatus, 'm' => $message]);
            $pdo->prepare('INSERT INTO notifications (user_id, complaint_id, message) VALUES (:uid, :cid, :m)')
                ->execute(['uid' => (int) $current['user_id'], 'cid' => $complaintId, 'm' => "Complaint {$current['tracking_code']} is now {$newStatus}."]);
            $pdo->commit();
            $notice = 'Complaint updated.';
        }
    }
}

$stmt = $pdo->prepare('SELECT c.*, u.full_name AS student_name, u.student_id, cat.category_name, d.department_name FROM complaints c JOIN users u ON c.user_id = u.user_id JOIN categories cat ON c.category_id = cat.category_id JOIN departments d ON c.department_id = d.department_id WHERE c.complaint_id = :cid LIMIT 1');
$stmt->execute(['cid' => $complaintId]);
$complaint = $stmt->fetch();
if (!$complaint) { http_response_code(404); exit('Not found.'); }

$updates = $pdo->prepare('SELECT u.new_status, u.message, u.created_at, usr.full_name FROM complaint_updates u JOIN users usr ON u.updated_by = usr.user_id WHERE u.complaint_id = :cid ORDER BY u.created_at ASC');
$updates->execute(['cid' => $complaintId]);
$history = $updates->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Manage Complaint - CampusCare</title>
  <link rel="stylesheet" href="<?= htmlspecialchars(base_url('assets/style.css')) ?>">
</head>
<body>
  <header class="topbar"><a class="brand" href="<?= htmlspecialchars(base_url('admin/complaints.php')) ?>">Back to Queue</a><nav class="nav"><button type="button" id="themeToggle" class="btn btn-ghost" aria-pressed="false">Vivid Mode</button></nav></header>
  <main class="container">
    <h1><?= htmlspecialchars($complaint['tracking_code']) ?> — <?= htmlspecialchars($complaint['title']) ?></h1>
    <?php if ($notice !== ''): ?><div class="card badge-ok"><?= htmlspecialchars($notice) ?></div><?php endif; ?>
    <?php foreach ($errors as $e): ?><div class="card badge-bad"><?= htmlspecialchars($e) ?></div><?php endforeach; ?>
    <div class="card"><p><strong>Student:</strong> <?= htmlspecialchars($complaint['student_name']) ?> (<?= htmlspecialchars($complaint['student_id'] ?? 'N/A') ?>)</p><p><?= nl2br(htmlspecialchars($complaint['description'])) ?></p></div>
    <form method="post" class="card" style="margin-top:16px;">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>"><input type="hidden" name="complaint_id" value="<?= (int) $complaint['complaint_id'] ?>"><input type="hidden" name="action" value="update">
      <label>Status <select name="status"><?php foreach ($allowedStatuses as $s): ?><option value="<?= $s ?>" <?= $complaint['status'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></label>
      <label>Priority <select name="priority"><?php foreach ($allowedPriorities as $p): ?><option value="<?= $p ?>" <?= $complaint['priority'] === $p ? 'selected' : '' ?>><?= $p ?></option><?php endforeach; ?></select></label>
      <label>Assign <select name="assigned_admin_id"><option value="0">Unassigned</option><?php foreach ($admins as $adm): ?><option value="<?= (int) $adm['user_id'] ?>" <?= (int) $complaint['assigned_admin_id'] === (int) $adm['user_id'] ? 'selected' : '' ?>><?= htmlspecialchars($adm['full_name']) ?></option><?php endforeach; ?></select></label><br><br>
      <textarea name="message" rows="3" cols="60" placeholder="Response / audit note" required></textarea><br><br>
      <button type="submit" class="btn">Save Update</button>
    </form>
    <form method="post" style="margin-top:12px;"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>"><input type="hidden" name="complaint_id" value="<?= (int) $complaint['complaint_id'] ?>"><input type="hidden" name="action" value="toggle_archive"><button type="submit" class="btn btn-ghost"><?= (int) $complaint['is_archived'] ? 'Restore' : 'Archive' ?></button></form>
    <h2 style="margin-top:20px;">History</h2>
    <div class="card"><ul><?php foreach ($history as $h): ?><li><strong><?= htmlspecialchars($h['new_status'] ?? 'Note') ?></strong> (<?= htmlspecialchars($h['created_at']) ?> — <?= htmlspecialchars($h['full_name']) ?>): <?= htmlspecialchars($h['message']) ?></li><?php endforeach; ?></ul></div>
  </main>
  <?= render_theme_script() ?>
</body>
</html>