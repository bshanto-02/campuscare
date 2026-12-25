<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/includes/auth.php';

$_SESSION = [];
session_destroy();
header('Location: ' . base_url('public/login.php'));
exit;