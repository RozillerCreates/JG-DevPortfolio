<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/icons.php';

/**
 * Render shared Admin layout header & sidebar.
 */
function render_admin_header(string $pageTitle, string $activeNav = 'dashboard'): void
{
    require_admin();

    $admin = current_admin();
    $profile = get_profile();
    $unreadCount = (int) db()->query('SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn();
    $flashes = get_flashes();

    $accentHex = sanitize_hex_color((string) ($profile['accent_color'] ?? '#101219'));
    $accentRgb = hex_to_rgb_string($accentHex);
    $initials = name_initials((string) $profile['full_name']);

    $navItems = [
        ['key' => 'dashboard',  'label' => 'Dashboard',       'href' => 'admin/index.php',      'icon' => 'dashboard'],
        ['key' => 'profile',    'label' => 'Profile & Resume','href' => 'admin/profile.php',    'icon' => 'user'],
        ['key' => 'projects',   'label' => 'Projects',        'href' => 'admin/projects.php',   'icon' => 'folder'],
        ['key' => 'skills',     'label' => 'Skills',          'href' => 'admin/skills.php',     'icon' => 'layers'],
        ['key' => 'experience', 'label' => 'Experience',      'href' => 'admin/experience.php', 'icon' => 'briefcase'],
        ['key' => 'messages',   'label' => 'Messages',        'href' => 'admin/messages.php',   'icon' => 'inbox', 'badge' => $unreadCount],
        ['key' => 'api',        'label' => 'API & Postman',   'href' => 'admin/api.php',        'icon' => 'terminal'],
        ['key' => 'settings',   'label' => 'Settings',        'href' => 'admin/settings.php',   'icon' => 'settings'],
    ];
    ?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title><?= e($pageTitle) ?> — Admin</title>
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
  <div class="admin-shell">
    <div class="admin-sidebar-backdrop" id="adminSidebarBackdrop" aria-hidden="true"></div>
    <aside class="admin-sidebar" id="adminSidebar" aria-label="Admin Sidebar">
      <div>
        <div class="admin-brand">
          <div class="admin-brand-left">
            <span class="brand-mark"><?= e($initials) ?></span>
            <div>
              <div class="admin-brand-title">Portfolio CMS</div>
              <div class="admin-brand-sub">@<?= e((string) ($admin['username'] ?? 'admin')) ?></div>
            </div>
          </div>
          <button type="button" class="icon-btn admin-sidebar-close" id="adminSidebarClose" aria-label="Close navigation menu">
            <?= svg_icon('x', 'icon-sm') ?>
          </button>
        </div>

        <nav class="admin-nav" aria-label="Admin Navigation">
          <?php foreach ($navItems as $item): ?>
            <a href="<?= e(url($item['href'])) ?>" class="<?= $activeNav === $item['key'] ? 'active' : '' ?>">
              <span class="admin-nav-left">
                <?= svg_icon($item['icon'], 'icon-sm') ?>
                <span><?= e($item['label']) ?></span>
              </span>
              <?php if (!empty($item['badge']) && $item['badge'] > 0): ?>
                <span class="nav-count"><?= (int) $item['badge'] ?></span>
              <?php endif; ?>
            </a>
          <?php endforeach; ?>
        </nav>
      </div>

      <div class="admin-sidebar-foot">
        <a class="btn btn-secondary btn-sm" href="<?= e(url('index.php')) ?>" target="_blank" rel="noopener noreferrer">
          <?= svg_icon('external', 'icon-sm') ?>
          <span>View Live Site</span>
        </a>
        <form method="POST" action="<?= e(url('admin/logout.php')) ?>">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-ghost btn-sm" style="width:100%;">
            <?= svg_icon('logout', 'icon-sm') ?>
            <span>Sign Out</span>
          </button>
        </form>
      </div>
    </aside>

    <div class="admin-main">
      <header class="admin-topbar">
        <div class="admin-topbar-left">
          <button type="button" class="icon-btn admin-sidebar-toggle" id="adminSidebarToggle" aria-label="Toggle admin sidebar" aria-expanded="false" aria-controls="adminSidebar">
            <?= svg_icon('menu') ?>
          </button>
          <h1 class="admin-page-title"><?= e($pageTitle) ?></h1>
        </div>
        <div class="nav-actions">
          <button type="button" class="icon-btn" id="themeToggle" aria-label="Toggle color theme">
            <span data-icon="sun" style="display:inline-flex;"><?= svg_icon('sun') ?></span>
            <span data-icon="moon" style="display:none;"><?= svg_icon('moon') ?></span>
          </button>
        </div>
      </header>

      <div class="admin-content">
        <?php foreach ($flashes as $f): ?>
          <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
        <?php endforeach; ?>
    <?php
}

/**
 * Render shared Admin layout footer & delete confirmation modal.
 */
function render_admin_footer(): void
{
    ?>
      </div>
    </div>
  </div>

  <!-- Custom Delete Confirmation Modal -->
  <div class="modal-backdrop" id="confirmDeleteModal" role="dialog" aria-modal="true" aria-labelledby="confirmDeleteTitle">
    <div class="modal-box">
      <h2 id="confirmDeleteTitle" style="margin:0 0 0.5rem; font-size:1.1rem;">Confirm Deletion</h2>
      <p id="confirmDeleteText" class="help-text" style="font-size:0.92rem; margin:0;">Are you sure you want to delete this item?</p>
      <div class="modal-actions">
        <button type="button" class="btn btn-secondary btn-sm" id="cancelDeleteBtn">Cancel</button>
        <button type="button" class="btn btn-danger btn-sm" id="confirmDeleteBtn">Delete</button>
      </div>
    </div>
  </div>

  <div id="apiToast" class="api-toast" role="status" aria-live="polite"></div>

  <script src="<?= e(asset_url('assets/js/main.js')) ?>"></script>
  <script src="<?= e(asset_url('assets/js/admin.js')) ?>"></script>
</body>
</html>
    <?php
}
