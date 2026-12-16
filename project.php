<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/markdown.php';
require_once __DIR__ . '/includes/icons.php';

$slug = trim((string) ($_GET['slug'] ?? ''));
$isAdmin = is_admin_logged_in();

$sql = $isAdmin
    ? 'SELECT * FROM projects WHERE slug = :slug LIMIT 1'
    : 'SELECT * FROM projects WHERE slug = :slug AND is_published = 1 LIMIT 1';
$stmt = db()->prepare($sql);
$stmt->execute([':slug' => $slug]);
$project = $stmt->fetch();

if (!$project) {
    http_response_code(404);
    $activePage = 'project';
    $pageTitle = 'Project Not Found';
    require __DIR__ . '/includes/header.php';
    echo '<section class="subpage-wrap"><div class="container-main subpage-narrow"><div class="editorial-paper"><h1 class="section-display-h2" style="margin-top:0;">Project Not Found</h1><p class="section-lead">The requested project does not exist or is currently unpublished.</p><p style="margin-top:1.5rem;"><a class="editorial-pill" href="' . e(url('index.php#work')) . '">&larr; Back to Projects</a></p></div></div></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$otherStmt = db()->prepare(
    'SELECT title, slug, summary, category FROM projects WHERE is_published = 1 AND id != :id ORDER BY is_featured DESC, sort_order ASC LIMIT 2'
);
$otherStmt->execute([':id' => $project['id']]);
$otherProjects = $otherStmt->fetchAll();

$thumbUrl = media_url($project['thumbnail_path'] ?? null);
$tags = parse_tags((string) $project['tech_stack']);
$githubUrl = sanitize_url($project['github_url'] ?? null);
$liveUrl = sanitize_url($project['live_url'] ?? null);

$activePage = 'project';
$pageTitle = (string) $project['title'];
$pageDescription = (string) $project['summary'];
require __DIR__ . '/includes/header.php';
?>

<section class="subpage-wrap">
  <div class="container-main subpage-narrow">
    <a class="back-link" href="<?= e(url('index.php#work')) ?>">
      <?= svg_icon('arrow-left', 'icon-sm') ?>
      <span>Back to Selected Work</span>
    </a>

    <article class="editorial-paper">
      <div style="display:flex; flex-wrap:wrap; align-items:center; gap:0.6rem; margin-bottom:0.9rem;">
        <span class="mono-label"><?= e((string) $project['category']) ?></span>
        <?php if ((int) $project['is_featured'] === 1): ?>
          <span class="badge badge-accent">Featured</span>
        <?php endif; ?>
        <?php if ((int) $project['is_published'] === 0): ?>
          <span class="badge">Draft Preview</span>
        <?php endif; ?>
      </div>

      <h1 style="margin:0 0 0.8rem; font-family:var(--font-display); font-size:clamp(2rem, 4.2vw, 3.3rem); font-weight:400; letter-spacing:-0.03em; line-height:1.08;">
        <?= e((string) $project['title']) ?>
      </h1>
      <p class="section-lead" style="margin-top:0; margin-bottom:1.4rem;">
        <?= e((string) $project['summary']) ?>
      </p>

      <div class="case-tags" style="margin-bottom:1.5rem;">
        <?php foreach ($tags as $tag): ?>
          <span class="case-tag"><?= e($tag) ?></span>
        <?php endforeach; ?>
      </div>

      <div style="display:flex; flex-wrap:wrap; gap:0.65rem; padding-bottom:1.6rem; border-bottom:1px solid var(--kova-line); margin-bottom:1.6rem;">
        <?php if ($githubUrl !== null): ?>
          <a class="editorial-pill" href="<?= e($githubUrl) ?>" target="_blank" rel="noopener noreferrer" style="background:var(--kova-fg); color:var(--kova-bg); border-color:var(--kova-fg);">
            <?= svg_icon('github', 'icon-sm') ?>
            <span>View Source Code &nearr;</span>
          </a>
        <?php endif; ?>
        <?php if ($liveUrl !== null): ?>
          <a class="editorial-pill" href="<?= e($liveUrl) ?>" target="_blank" rel="noopener noreferrer">
            <?= svg_icon('external', 'icon-sm') ?>
            <span>Open Live Demo</span>
          </a>
        <?php endif; ?>
        <?php if ($isAdmin): ?>
          <a class="editorial-pill" href="<?= e(url('admin/projects.php?edit=' . (int) $project['id'])) ?>">
            <?= svg_icon('edit', 'icon-sm') ?>
            <span>Edit in CMS</span>
          </a>
        <?php endif; ?>
      </div>

      <?php if ($thumbUrl !== null): ?>
        <img class="detail-hero-img" src="<?= e($thumbUrl) ?>" alt="<?= e((string) $project['title']) ?>">
      <?php endif; ?>

      <div class="prose">
        <?= render_markdown((string) $project['description_md']) ?>
      </div>
    </article>

    <?php if (!empty($otherProjects)): ?>
      <div style="margin-top:3rem;">
        <p class="mono-label" style="margin:0 0 1rem;">More Selected Work</p>
        <div class="cs-list">
          <?php foreach ($otherProjects as $op): ?>
            <a class="cs-row" href="<?= e(url('project.php?slug=' . urlencode((string) $op['slug']))) ?>">
              <div class="cs-title-wrap">
                <h2 class="cs-title" style="font-size:1.55rem;"><?= e((string) $op['title']) ?></h2>
                <span class="cs-date"><?= e((string) $op['summary']) ?></span>
              </div>
              <div class="cs-right"><?= e((string) $op['category']) ?></div>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
