<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/admin_layout.php';
require_admin();

$pdo = db();
$stats = [
    'projects_total' => (int) $pdo->query('SELECT COUNT(*) FROM projects')->fetchColumn(),
    'projects_pub'   => (int) $pdo->query('SELECT COUNT(*) FROM projects WHERE is_published = 1')->fetchColumn(),
    'skills_total'   => (int) $pdo->query('SELECT COUNT(*) FROM skills')->fetchColumn(),
    'exp_total'      => (int) $pdo->query('SELECT COUNT(*) FROM experiences')->fetchColumn(),
    'msg_unread'     => (int) $pdo->query('SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn(),
    'msg_total'      => (int) $pdo->query('SELECT COUNT(*) FROM messages')->fetchColumn(),
];

$recentMessages = $pdo->query(
    'SELECT * FROM messages ORDER BY is_read ASC, created_at DESC LIMIT 4'
)->fetchAll();

$recentProjects = $pdo->query(
    'SELECT id, title, slug, category, is_published, is_featured, updated_at FROM projects ORDER BY updated_at DESC LIMIT 4'
)->fetchAll();

render_admin_header('Dashboard', 'dashboard');
?>

<div class="kpi-grid">
  <div class="kpi-card">
    <div class="kpi-top">
      <span>Projects</span>
      <?= svg_icon('folder', 'icon-sm') ?>
    </div>
    <div class="kpi-value"><?= $stats['projects_total'] ?></div>
    <div class="kpi-sub"><?= $stats['projects_pub'] ?> published</div>
  </div>

  <div class="kpi-card">
    <div class="kpi-top">
      <span>Skills</span>
      <?= svg_icon('layers', 'icon-sm') ?>
    </div>
    <div class="kpi-value"><?= $stats['skills_total'] ?></div>
    <div class="kpi-sub">Across categories</div>
  </div>

  <div class="kpi-card">
    <div class="kpi-top">
      <span>Experience</span>
      <?= svg_icon('briefcase', 'icon-sm') ?>
    </div>
    <div class="kpi-value"><?= $stats['exp_total'] ?></div>
    <div class="kpi-sub">Timeline entries</div>
  </div>

  <div class="kpi-card">
    <div class="kpi-top">
      <span>Inbox Messages</span>
      <?= svg_icon('inbox', 'icon-sm') ?>
    </div>
    <div class="kpi-value"><?= $stats['msg_unread'] ?></div>
    <div class="kpi-sub"><?= $stats['msg_total'] ?> total received</div>
  </div>
</div>

<div class="admin-card">
  <div class="admin-card-head">
    <h2 class="admin-card-title">Quick Actions</h2>
  </div>
  <div style="display:flex; flex-wrap:wrap; gap:0.65rem;">
    <a class="btn btn-primary btn-sm" href="<?= e(url('admin/projects.php?new=1')) ?>">
      <?= svg_icon('plus', 'icon-sm') ?>
      <span>New Project</span>
    </a>
    <a class="btn btn-secondary btn-sm" href="<?= e(url('admin/skills.php')) ?>">
      <?= svg_icon('layers', 'icon-sm') ?>
      <span>Manage Skills</span>
    </a>
    <a class="btn btn-secondary btn-sm" href="<?= e(url('admin/profile.php')) ?>">
      <?= svg_icon('user', 'icon-sm') ?>
      <span>Edit Profile &amp; Resume</span>
    </a>
    <a class="btn btn-secondary btn-sm" href="<?= e(url('admin/settings.php')) ?>">
      <?= svg_icon('settings', 'icon-sm') ?>
      <span>Theme &amp; Password</span>
    </a>
  </div>
</div>

<div class="form-grid" style="align-items:start;">
  <div class="admin-card">
    <div class="admin-card-head">
      <h2 class="admin-card-title">Recent Messages</h2>
      <a class="text-link" href="<?= e(url('admin/messages.php')) ?>">Open Inbox</a>
    </div>
    <?php if (empty($recentMessages)): ?>
      <p class="help-text">No contact messages yet.</p>
    <?php else: ?>
      <?php foreach ($recentMessages as $m): ?>
        <div class="message-item <?= (int) $m['is_read'] === 0 ? 'unread' : '' ?>" style="padding:0.9rem;">
          <div style="display:flex; justify-content:space-between; gap:0.5rem;">
            <strong><?= e((string) $m['subject']) ?></strong>
            <?php if ((int) $m['is_read'] === 0): ?>
              <span class="badge badge-accent">Unread</span>
            <?php endif; ?>
          </div>
          <div class="help-text" style="margin-top:0.2rem;">
            From <?= e((string) $m['sender_name']) ?>
            <?php if (!empty($m['sender_phone'])): ?>
              &middot; <?= e((string) $m['sender_phone']) ?>
            <?php endif; ?>
            <?php if (!empty($m['sender_company'])): ?>
              &middot; <?= e((string) $m['sender_company']) ?>
            <?php endif; ?>
            &middot; <?= e(format_date((string) $m['created_at'])) ?>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <div class="admin-card">
    <div class="admin-card-head">
      <h2 class="admin-card-title">Recently Updated Projects</h2>
      <a class="text-link" href="<?= e(url('admin/projects.php')) ?>">Manage All</a>
    </div>
    <?php if (empty($recentProjects)): ?>
      <p class="help-text">No projects yet.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="admin-table mobile-cards">
          <thead>
            <tr>
              <th>Project</th>
              <th>Status</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentProjects as $p): ?>
              <tr>
                <td class="cell-primary" data-label="Project">
                  <div>
                    <strong><?= e((string) $p['title']) ?></strong><br>
                    <span class="help-text"><?= e((string) $p['category']) ?></span>
                  </div>
                </td>
                <td data-label="Status">
                  <?php if ((int) $p['is_published'] === 1): ?>
                    <span class="badge badge-soft">Live</span>
                  <?php else: ?>
                    <span class="badge">Draft</span>
                  <?php endif; ?>
                </td>
                <td class="cell-actions" data-label="Action">
                  <div class="row-actions">
                    <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/projects.php?edit=' . (int) $p['id'])) ?>">Edit</a>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php render_admin_footer(); ?>
