<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/icons.php';

start_secure_session();

$profile = $profile ?? get_profile();
$pageTitle = isset($pageTitle) && $pageTitle !== ''
    ? $pageTitle . ' — ' . $profile['full_name']
    : $profile['full_name'] . ' — Portfolio';
$pageDescription = $pageDescription ?? (string) ($profile['tagline'] ?: $profile['headline']);
$activePage = $activePage ?? 'home';

$accentHex = sanitize_hex_color((string) ($profile['accent_color'] ?? '#101219'));
$accentRgb = hex_to_rgb_string($accentHex);
$initials = name_initials((string) $profile['full_name']);
$homePrefix = $activePage === 'home' ? '' : url('index.php');
$avatarUrl = media_url($profile['avatar_path'] ?? null);
$hasResume = !empty($profile['resume_path']) && is_file(APP_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, (string) $profile['resume_path']));
$shortBrand = (string) $profile['full_name'];
$locationLabel = (string) ($profile['location'] ?: 'Zamboanga City, PH');
// Keep top-right location compact & clean (e.g. "Zamboanga City, PH")
$locationCompact = str_ireplace('Philippines', 'PH', $locationLabel);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="<?= e($pageDescription) ?>">
  <title><?= e($pageTitle) ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= e(asset_url('assets/favicon.svg')) ?>">
  <link rel="icon" type="image/png" sizes="64x64" href="<?= e(asset_url('assets/favicon.png')) ?>">
  <link rel="apple-touch-icon" href="<?= e(asset_url('assets/favicon.png')) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=Instrument+Serif:ital@0;1&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/tokens.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/main.css')) ?>">
  <style>
    :root {
      --accent: <?= e($accentHex) ?>;
      --accent-rgb: <?= e($accentRgb) ?>;
    }
  </style>
</head>
<body class="public-site <?= $activePage === 'home' ? 'page-home' : 'page-sub' ?>">

  <!-- Fixed Top-Left Wordmark (Plus Jakarta Sans, aligned with headers) -->
  <a class="top-brand-fixed" href="<?= e(url('index.php')) ?>" aria-label="<?= e($shortBrand) ?>">
    <span class="brand-full"><?= e($shortBrand) ?></span>
    <span class="brand-mono" aria-hidden="true"><?= e($initials) ?></span>
  </a>

  <!-- Fixed Top-Center Floating Morphing Pill -->
  <div class="nav-pill-wrap">
    <nav class="nav-pill" aria-label="Primary Navigation">
      <ul class="nav-pill-links">
        <li><a href="<?= e($homePrefix) ?>#work" class="<?= $activePage === 'project' ? 'active' : '' ?>">Work</a></li>
        <li><a href="<?= e($homePrefix) ?>#about">About</a></li>
        <li><a href="<?= e($homePrefix) ?>#skills">Skills</a></li>
        <li><button type="button" data-open-contact>Contact</button></li>
      </ul>
      <button type="button" class="nav-pill-cta" data-open-contact>
        <span class="nav-cta-avatar">
          <?php if ($avatarUrl !== null): ?>
            <img src="<?= e($avatarUrl) ?>" alt="">
          <?php else: ?>
            <?= e($initials) ?>
          <?php endif; ?>
        </span>
        <span>Let&rsquo;s build together &rarr;</span>
      </button>
    </nav>
  </div>

  <!-- Fixed Top-Right Location, Live Clock & Resume Link -->
  <div class="top-meta-fixed">
    <div class="top-meta-clock">
      <span><?= e($locationCompact) ?></span>
      <span class="meta-sep">&middot;</span>
      <span id="liveClock" data-tz="Asia/Manila">--:-- PHT</span>
    </div>
    <?php if ($hasResume): ?>
      <a class="top-meta-link" href="<?= e(url('download_resume.php')) ?>">
        <?= svg_icon('download', 'icon-sm') ?>
        <span>Resume</span>
      </a>
    <?php else: ?>
      <a class="top-meta-link" href="https://github.com/RozillerCreates" target="_blank" rel="noopener noreferrer">
        <span>GitHub &nearr;</span>
      </a>
    <?php endif; ?>
  </div>

  <!-- Mobile Navigation Toggle & Fullscreen Drawer -->
  <button type="button" class="mobile-nav-btn" id="mobileMenuToggle" aria-label="Open menu" aria-expanded="false">
    <span data-drawer-icon="open" style="display:inline-flex;"><?= svg_icon('menu') ?></span>
    <span data-drawer-icon="close" style="display:none;"><?= svg_icon('x') ?></span>
  </button>

  <div class="mobile-drawer" id="mobileNavDrawer" aria-hidden="true">
    <a href="<?= e($homePrefix) ?>#work" data-close-drawer>Work</a>
    <a href="<?= e($homePrefix) ?>#about" data-close-drawer>About</a>
    <a href="<?= e($homePrefix) ?>#skills" data-close-drawer>Skills</a>
    <a href="<?= e($homePrefix) ?>#experience" data-close-drawer>Experience</a>
    <button type="button" data-open-contact data-close-drawer>Contact</button>
    <div class="mobile-drawer-meta">
      <span><?= e($locationCompact) ?></span>
      <?php if ($hasResume): ?>
        <a class="mobile-drawer-pill" href="<?= e(url('download_resume.php')) ?>" data-close-drawer>
          <?= svg_icon('download', 'icon-sm') ?>
          <span>Download Resume</span>
        </a>
      <?php else: ?>
        <a class="mobile-drawer-pill" href="https://github.com/RozillerCreates" target="_blank" rel="noopener noreferrer" data-close-drawer>
          <span>GitHub &nearr;</span>
        </a>
      <?php endif; ?>
    </div>
  </div>

  <button type="button" class="mobile-cta-pill" data-open-contact>
    Let&rsquo;s build &rarr;
  </button>

  <main>
