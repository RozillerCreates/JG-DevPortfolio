<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/icons.php';

if (is_admin_logged_in()) {
    redirect('admin/index.php');
}

$error = '';
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Security token expired. Please try again.';
    } else {
        $identifier = trim((string) ($_POST['identifier'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if (attempt_login($identifier, $password)) {
            set_flash('success', 'Welcome back! You are now signed in.');
            redirect('admin/index.php');
        } else {
            $error = 'Invalid username/email or password.';
        }
    }
}

$profile = get_profile();
$flashes = get_flashes();
$accentHex = sanitize_hex_color((string) ($profile['accent_color'] ?? '#101219'));
$accentRgb = hex_to_rgb_string($accentHex);
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Sign In — <?= e((string) $profile['full_name']) ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= e(asset_url('assets/favicon.svg')) ?>">
  <link rel="icon" type="image/png" sizes="64x64" href="<?= e(asset_url('assets/favicon.png')) ?>">
  <link rel="apple-touch-icon" href="<?= e(asset_url('assets/favicon.png')) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=Instrument+Serif:ital@0;1&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/tokens.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/main.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/admin.css')) ?>">
  <style>
    :root {
      --accent: <?= e($accentHex) ?>;
      --accent-rgb: <?= e($accentRgb) ?>;
    }
  </style>
  <script>
    (function () {
      var saved = localStorage.getItem('admin_theme');
      if (saved === 'dark' || saved === 'light') {
        document.documentElement.setAttribute('data-theme', saved);
      }
    })();
  </script>
</head>
<body class="admin-site">
  <div class="login-page">
    <div class="login-card">
      <div class="login-head">
        <div class="brand-mark"><?= e(name_initials((string) $profile['full_name'])) ?></div>
        <h1 class="login-title">Portfolio <span class="serif-accent">Admin.</span></h1>
        <p class="help-text" style="margin:0;">Sign in to edit your portfolio content &amp; REST API.</p>
      </div>

      <?php foreach ($flashes as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
      <?php endforeach; ?>

      <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="POST" action="<?= e(url('admin/login.php')) ?>">
        <?= csrf_field() ?>

        <div class="form-group">
          <label for="identifier">Username or Email</label>
          <input class="form-control" type="text" id="identifier" name="identifier" value="<?= e($identifier) ?>" required autofocus autocomplete="username" placeholder="roziller">
        </div>

        <div class="form-group">
          <label for="password">Password</label>
          <input class="form-control" type="password" id="password" name="password" required autocomplete="current-password" placeholder="Enter your password">
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%; margin-top:0.35rem;">
          <?= svg_icon('lock', 'icon-sm') ?>
          <span>Sign In to Dashboard</span>
        </button>
      </form>

      <p style="text-align:center; margin:1.25rem 0 0;">
        <a class="text-link" href="<?= e(url('index.php')) ?>" style="justify-content:center;">
          <?= svg_icon('arrow-left', 'icon-sm') ?>
          <span>Return to Portfolio</span>
        </a>
      </p>
    </div>
  </div>
</body>
</html>
