<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/includes/auth.php';

$departments = $pdo->query('SELECT department_id, department_name FROM departments ORDER BY department_name')->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf($_POST['csrf_token'] ?? null);
    $fullName  = trim($_POST['full_name'] ?? '');
    $studentId = trim($_POST['student_id'] ?? '');
    $email     = strtolower(trim($_POST['email'] ?? ''));
    $phone     = trim($_POST['phone'] ?? '');
    $deptId    = (int) ($_POST['department_id'] ?? 0);
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';

    if ($fullName === '' || strlen($fullName) > 100) $errors[] = 'Valid full name is required.';
    if ($studentId === '' || strlen($studentId) > 30) $errors[] = 'Valid student ID is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email address is required.';
    if ($deptId <= 0) $errors[] = 'Please select a department.';
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
    if (!hash_equals($password, $confirm)) $errors[] = 'Passwords do not match.';

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT user_id FROM users WHERE email = :email OR student_id = :sid LIMIT 1');
        $stmt->execute(['email' => $email, 'sid' => $studentId]);
        if ($stmt->fetch()) $errors[] = 'An account with that email or student ID already exists.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'INSERT INTO users (full_name, student_id, email, password_hash, phone, department_id, role, is_active)
             VALUES (:name, :sid, :email, :hash, :phone, :dept, "student", 1)'
        );
        $stmt->execute([
            'name' => $fullName, 'sid' => $studentId, 'email' => $email,
            'hash' => password_hash($password, PASSWORD_DEFAULT),
            'phone' => $phone !== '' ? $phone : null, 'dept' => $deptId,
        ]);
        $_SESSION['registration_complete'] = true;
        header('Location: ' . base_url('public/registration_complete.php'));
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Register - CampusCare</title>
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
    <h1>Student Registration</h1>
    <?php foreach ($errors as $err): ?><div class="card badge-bad"><?= htmlspecialchars($err) ?></div><?php endforeach; ?>
    <form method="post" class="card">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
      <label>Full Name<br><input type="text" name="full_name" required></label><br><br>
      <label>Student ID<br><input type="text" name="student_id" required></label><br><br>
      <label>Email<br><input type="email" name="email" required></label><br><br>
      <label>Phone<br><input type="text" name="phone"></label><br><br>
      <label>Department<br>
        <select name="department_id" required>
          <option value="">Select department</option>
          <?php foreach ($departments as $d): ?>
            <option value="<?= (int) $d['department_id'] ?>"><?= htmlspecialchars($d['department_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label><br><br>
      <label>Password<br><input type="password" name="password" required></label><br><br>
      <label>Confirm Password<br><input type="password" name="confirm_password" required></label><br><br>
      <button type="submit" class="btn">Register</button>
    </form>
  </main>
  <?= render_theme_script() ?>
</body>
</html>