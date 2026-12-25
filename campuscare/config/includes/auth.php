<?php
declare(strict_types=1);

function base_url(string $path = ''): string {
    return '/campuscare/' . ltrim($path, '/');
}

function require_role(string $role): void {
    if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== $role) {
        header('Location: ' . base_url('public/login.php'));
        exit;
    }
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(?string $token): void {
    if (!$token || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        exit('Invalid request token.');
    }
}

function status_badge_class(string $status): string {
    return match ($status) {
        'Resolved', 'Closed' => 'badge-ok',
        'Rejected' => 'badge-bad',
        'In Progress', 'Under Review' => 'badge-info',
        default => 'badge-warn',
    };
}

function priority_badge_class(string $priority): string {
    return match ($priority) {
        'Urgent' => 'badge-bad',
        'High' => 'badge-warn',
        'Low' => 'badge-ok',
        default => 'badge-info',
    };
}

function render_theme_script(): string {
    return <<<'HTML'
<script>
(() => {
  const key = 'campuscare_theme';
  const root = document.documentElement;
  const btn = document.getElementById('themeToggle');
  if (!btn) return;

  const apply = (mode) => {
    if (mode === 'vivid') {
      root.setAttribute('data-theme', 'vivid');
      btn.textContent = 'Dark Mode';
      btn.setAttribute('aria-pressed', 'true');
    } else {
      root.removeAttribute('data-theme');
      btn.textContent = 'Vivid Mode';
      btn.setAttribute('aria-pressed', 'false');
    }
  };

  apply(localStorage.getItem(key) === 'vivid' ? 'vivid' : 'dark');
  btn.addEventListener('click', () => {
    const next = root.getAttribute('data-theme') === 'vivid' ? 'dark' : 'vivid';
    localStorage.setItem(key, next);
    apply(next);
  });
})();
</script>
HTML;
}