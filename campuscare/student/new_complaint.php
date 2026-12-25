<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/includes/auth.php';
require_role('student');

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

    if ($title === '' || mb_strlen($title) > 200) $errors[] = 'Title is required (max 200 chars).';
    if ($description === '') $errors[] = 'Description is required.';
    if ($categoryId <= 0 || $deptId <= 0) $errors[] = 'Select category and department.';
    if (!in_array($priority, $priorities, true)) $errors[] = 'Invalid priority.';

    $uploadFile = null;
    if (!empty($_FILES['attachment']['name']) && $_FILES['attachment']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['attachment'];
        if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) {
            $errors[] = 'Attachment must be valid and 5 MB or smaller.';
        } else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) ?: '';
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];
            if (!isset($allowed[$mime])) {
                $errors[] = 'Only JPG, PNG, WebP, and PDF files are allowed.';
            } else {
                $uploadFile = ['tmp_name' => $file['tmp_name'], 'orig_name' => basename($file['name']), 'ext' => $allowed[$mime], 'mime' => $mime, 'size' => (int) $file['size']];
            }
        }
    }

    if (!$errors) {
        $trackingCode = 'CMP-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $savedPath = null;
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                'INSERT INTO complaints (tracking_code, user_id, category_id, department_id, title, description, priority, status)
                 VALUES (:code, :uid, :cid, :did, :title, :desc, :priority, "Submitted")'
            );
            $stmt->execute(['code' => $trackingCode, 'uid' => (int) $_SESSION['user_id'], 'cid' => $categoryId, 'did' => $deptId, 'title' => $title, 'desc' => $description, 'priority' => $priority]);
            $complaintId = (int) $pdo->lastInsertId();

            $pdo->prepare('INSERT INTO complaint_updates (complaint_id, updated_by, old_status, new_status, message) VALUES (:cid, :uid, NULL, "Submitted", "Complaint submitted by student.")')
                ->execute(['cid' => $complaintId, 'uid' => (int) $_SESSION['user_id']]);

            if ($uploadFile !== null) {
                $storedName = 'att_' . $complaintId . '_' . bin2hex(random_bytes(8)) . '.' . $uploadFile['ext'];
                $targetDir = __DIR__ . '/../uploads';
                if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);
                $savedPath = $targetDir . '/' . $storedName;
                if (!move_uploaded_file($uploadFile['tmp_name'], $savedPath)) throw new RuntimeException('Upload failed.');
                $pdo->prepare('INSERT INTO complaint_attachments (complaint_id, uploaded_by, file_name, file_path, mime_type, file_size) VALUES (:cid, :uid, :fname, :fpath, :mime, :fsize)')
                    ->execute(['cid' => $complaintId, 'uid' => (int) $_SESSION['user_id'], 'fname' => $uploadFile['orig_name'], 'fpath' => 'uploads/' . $storedName, 'mime' => $uploadFile['mime'], 'fsize' => $uploadFile['size']]);
            }

            $admins = $pdo->query('SELECT user_id FROM users WHERE role = "admin" AND is_active = 1')->fetchAll();
            $notif = $pdo->prepare('INSERT INTO notifications (user_id, complaint_id, message) VALUES (:uid, :cid, :msg)');
            foreach ($admins as $adm) {
                $notif->execute(['uid' => (int) $adm['user_id'], 'cid' => $complaintId, 'msg' => "New complaint {$trackingCode}: " . mb_substr($title, 0, 120)]);
            }

            $pdo->commit();
            header('Location: ' . base_url('student/complaint_details.php?id=' . $complaintId . '&created=1'));
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($savedPath && is_file($savedPath)) unlink($savedPath);
            error_log('New complaint failed: ' . $e->getMessage());
            $errors[] = 'Could not submit complaint.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>New Complaint - CampusCare</title>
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
    <h1>Submit New Complaint</h1>
    <?php foreach ($errors as $err): ?><div class="card badge-bad"><?= htmlspecialchars($err) ?></div><?php endforeach; ?>
    <form method="post" enctype="multipart/form-data" class="card">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
      <label>Title<br><input type="text" name="title" maxlength="200" required></label><br><br>
      <label>Category<br><select name="category_id" required><option value="">Select</option><?php foreach ($categories as $c): ?><option value="<?= (int) $c['category_id'] ?>"><?= htmlspecialchars($c['category_name']) ?></option><?php endforeach; ?></select></label><br><br>
      <label>Department<br><select name="department_id" required><option value="">Select</option><?php foreach ($departments as $d): ?><option value="<?= (int) $d['department_id'] ?>"><?= htmlspecialchars($d['department_name']) ?></option><?php endforeach; ?></select></label><br><br>
      <label>Priority<br><select name="priority" required><?php foreach ($priorities as $p): ?><option value="<?= $p ?>" <?= $p === 'Medium' ? 'selected' : '' ?>><?= $p ?></option><?php endforeach; ?></select></label><br><br>
      <label>Description<br><textarea name="description" rows="5" cols="60" required></textarea></label><br><br>
      <label>Attachment (JPG/PNG/WebP/PDF, max 5 MB)<br><input type="file" name="attachment" accept=".jpg,.jpeg,.png,.webp,.pdf"></label><br><br>
      <button type="submit" class="btn">Submit Complaint</button>
    </form>
  </main>
  <?= render_theme_script() ?>
</body>
</html>