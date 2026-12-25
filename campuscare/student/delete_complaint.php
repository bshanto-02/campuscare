<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/includes/auth.php';
require_role('student');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method not allowed.'); }
verify_csrf($_POST['csrf_token'] ?? null);
$complaintId = (int) ($_POST['complaint_id'] ?? 0);

$stmt = $pdo->prepare('SELECT complaint_id FROM complaints WHERE complaint_id = :cid AND user_id = :uid AND status = "Submitted" AND is_archived = 0 LIMIT 1');
$stmt->execute(['cid' => $complaintId, 'uid' => (int) $_SESSION['user_id']]);
if (!$stmt->fetch()) { http_response_code(403); exit('Cannot delete this complaint.'); }

$attStmt = $pdo->prepare('SELECT file_path FROM complaint_attachments WHERE complaint_id = :cid');
$attStmt->execute(['cid' => $complaintId]);
$files = $attStmt->fetchAll();

$pdo->prepare('DELETE FROM complaints WHERE complaint_id = :cid AND user_id = :uid AND status = "Submitted" AND is_archived = 0')
    ->execute(['cid' => $complaintId, 'uid' => (int) $_SESSION['user_id']]);

foreach ($files as $f) {
    $abs = __DIR__ . '/../' . $f['file_path'];
    if (is_file($abs)) unlink($abs);
}

header('Location: ' . base_url('student/my_complaints.php?deleted=1'));
exit;