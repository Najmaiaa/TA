<?php
define('LOVRA_HTML_PAGE', true);
require_once __DIR__ . '/api/config.php';

// If user sudah login, langsung ke dashboard
if (!empty($_SESSION['user_id'])) {
    header('Location: Index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($email !== '' && $password !== '') {
        $user = authenticateLovraUser($conn, $db_connected, $email, $password);
        if ($user) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];
            header('Location: Index.php');
            exit;
        }
        $error = 'Email atau password salah.';
    } else {
        $error = 'Harap isi semua field.';
    }
}

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
  <title>Login - Lovra Monitoring Lobster RAS</title>
  <meta name="theme-color" content="#2563eb">
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🦞</text></svg>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css?v=20261129">
</head>
<body class="login-body">
  <div class="login-wrapper">
    <div class="login-card">
      <div class="login-brand">
        <div class="brand-logo-icon">
          <img src="assets/img/LOVRA%20logo.png?v=20261129" alt="Logo LOVRA" width="54" height="35">
        </div>
        <div>
          <div class="brand-name" style="font-size: 26px; line-height: 1.1;">Lovra</div>
          <div style="font-size: 12px; color: #64748b; font-weight: 600;">Monitoring Lobster RAS</div>
        </div>
      </div>
      <h1 class="login-title">Masuk ke Dashboard</h1>
      <p class="login-subtitle">Masuk ke sistem monitoring budidaya lobster RAS database <code>lovra</code>.</p>

      <?php if (!empty($error)): ?>
        <div class="login-error" style="display:block; color:#e53e3e; margin-bottom:1rem;">
          <?= htmlspecialchars($error) ?>
        </div>
      <?php else: ?>
        <div id="login-error" class="login-error" style="display:none;"></div>
      <?php endif; ?>

      <form method="POST" class="login-form">
        <div class="form-group">
          <label class="form-label" for="login-email">Email</label>
          <input type="email" name="email" id="login-email" class="form-input" placeholder="admin@lovra.com" autocomplete="email" required>
        </div>
        <div class="form-group">
          <div style="display:flex;justify-content:space-between;align-items:center;">
            <label class="form-label" for="login-password">Password</label>
            <button type="button" id="toggle-password-btn" class="login-link-btn" onclick="togglePasswordVisibility()">Lihat</button>
          </div>
          <input type="password" name="password" id="login-password" class="form-input" placeholder="Masukkan password" autocomplete="current-password" required>
        </div>
        <button type="submit" class="btn-primary login-submit-btn">Masuk ke Dashboard</button>
      </form>

      <div class="login-demo-box">
        <div class="login-demo-title">Akun Demo (klik untuk isi otomatis):</div>
        <div class="login-demo-chips">
          <button type="button" class="demo-chip" onclick="fillDemoAccount('admin@lovra.com', 'admin')">Admin</button>
          <button type="button" class="demo-chip" onclick="fillDemoAccount('operator1@lovra.com', 'operator1')">Operator 1</button>
          <button type="button" class="demo-chip" onclick="fillDemoAccount('viewer1@lovra.com', 'viewer1')">Viewer 1</button>
        </div>
      </div>
    </div>
  </div>

  <script>
    function togglePasswordVisibility() {
      const pwd = document.getElementById('login-password');
      pwd.type = pwd.type === 'password' ? 'text' : 'password';
    }
    function fillDemoAccount(email, pwd) {
      document.getElementById('login-email').value = email;
      document.getElementById('login-password').value = pwd;
    }
  </script>
</body>
</html>
