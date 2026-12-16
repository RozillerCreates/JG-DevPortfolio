<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/admin_layout.php';
require_once dirname(__DIR__) . '/includes/upload.php';
require_admin();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save_project') {
        $id = (int) ($_POST['project_id'] ?? 0);
        $title = trim((string) ($_POST['title'] ?? ''));
        $rawSlug = trim((string) ($_POST['slug'] ?? ''));
        $summary = trim((string) ($_POST['summary'] ?? ''));
        $descMd = trim((string) ($_POST['description_md'] ?? ''));
        $techStack = trim((string) ($_POST['tech_stack'] ?? ''));
        $category = trim((string) ($_POST['category'] ?? 'Web App'));
        $githubUrl = sanitize_url((string) ($_POST['github_url'] ?? ''));
        $liveUrl = sanitize_url((string) ($_POST['live_url'] ?? ''));
        $bentoSize = (string) ($_POST['bento_size'] ?? 'normal');
        $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
        $isPublished = isset($_POST['is_published']) ? 1 : 0;
        $sortOrder = (int) ($_POST['sort_order'] ?? 0);

        if (!in_array($bentoSize, ['normal', 'wide', 'featured'], true)) {
            $bentoSize = 'normal';
        }

        if ($title === '' || $summary === '' || $descMd === '' || $techStack === '') {
            set_flash('error', 'Title, summary, tech stack, and description are required.');
            redirect('admin/projects.php' . ($id > 0 ? '?edit=' . $id : '?new=1'));
        }

        $existing = null;
        if ($id > 0) {
            $s = $pdo->prepare('SELECT * FROM projects WHERE id = :id LIMIT 1');
            $s->execute([':id' => $id]);
            $existing = $s->fetch() ?: null;
        }

        $thumbPath = $existing['thumbnail_path'] ?? null;
        if (isset($_POST['remove_thumb'])) {
            delete_local_upload($thumbPath);
            $thumbPath = null;
        } else {
            $uploadRes = handle_image_upload($_FILES['thumbnail_file'] ?? [], 'projects');
            if (!$uploadRes['ok']) {
                set_flash('error', (string) $uploadRes['error']);
                redirect('admin/projects.php' . ($id > 0 ? '?edit=' . $id : '?new=1'));
            }
            if (!empty($uploadRes['path'])) {
                delete_local_upload($thumbPath);
                $thumbPath = $uploadRes['path'];
            } else {
                $urlInput = trim((string) ($_POST['thumbnail_url'] ?? ''));
                if ($urlInput !== '' && $urlInput !== (string) $thumbPath) {
                    $safeExt = sanitize_url($urlInput);
                    if ($safeExt !== null) {
                        delete_local_upload($thumbPath);
                        $thumbPath = $safeExt;
                    }
                }
            }
        }

        $slug = unique_slug('projects', $rawSlug !== '' ? $rawSlug : $title, $id > 0 ? $id : null);

        if ($id > 0 && $existing) {
            $stmt = $pdo->prepare(
                'UPDATE projects
                 SET title = :title, slug = :slug, summary = :summary, description_md = :desc_md,
                     tech_stack = :tech, category = :cat, thumbnail_path = :thumb,
                     github_url = :github, live_url = :live, bento_size = :bsize,
                     is_featured = :feat, is_published = :pub, sort_order = :sort
                 WHERE id = :id'
            );
            $stmt->execute([
                ':title' => $title, ':slug' => $slug, ':summary' => $summary, ':desc_md' => $descMd,
                ':tech' => $techStack, ':cat' => $category !== '' ? $category : 'Web App',
                ':thumb' => $thumbPath, ':github' => $githubUrl, ':live' => $liveUrl,
                ':bsize' => $bentoSize, ':feat' => $isFeatured, ':pub' => $isPublished,
                ':sort' => $sortOrder, ':id' => $id,
            ]);
            set_flash('success', 'Project updated successfully.');
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO projects
                 (title, slug, summary, description_md, tech_stack, category, thumbnail_path, github_url, live_url, bento_size, is_featured, is_published, sort_order)
                 VALUES (:title, :slug, :summary, :desc_md, :tech, :cat, :thumb, :github, :live, :bsize, :feat, :pub, :sort)'
            );
            $stmt->execute([
                ':title' => $title, ':slug' => $slug, ':summary' => $summary, ':desc_md' => $descMd,
                ':tech' => $techStack, ':cat' => $category !== '' ? $category : 'Web App',
                ':thumb' => $thumbPath, ':github' => $githubUrl, ':live' => $liveUrl,
                ':bsize' => $bentoSize, ':feat' => $isFeatured, ':pub' => $isPublished,
                ':sort' => $sortOrder,
            ]);
            set_flash('success', 'New project created.');
        }

        redirect('admin/projects.php');
    }

    if ($action === 'delete_project') {
        $id = (int) ($_POST['project_id'] ?? 0);
        if ($id > 0) {
            $s = $pdo->prepare('SELECT thumbnail_path FROM projects WHERE id = :id LIMIT 1');
            $s->execute([':id' => $id]);
            $row = $s->fetch();
            if ($row) {
                delete_local_upload($row['thumbnail_path'] ?? null);
                $del = $pdo->prepare('DELETE FROM projects WHERE id = :id');
                $del->execute([':id' => $id]);
                set_flash('success', 'Project deleted.');
            }
        }
        redirect('admin/projects.php');
    }
}

$projects = $pdo->query('SELECT * FROM projects ORDER BY sort_order ASC, created_at DESC')->fetchAll();

$editProject = null;
$showForm = isset($_GET['new']);
if (isset($_GET['edit'])) {
    $eid = (int) $_GET['edit'];
    foreach ($projects as $p) {
        if ((int) $p['id'] === $eid) {
            $editProject = $p;
            $showForm = true;
            break;
        }
    }
}

$thumbPreview = $editProject ? media_url($editProject['thumbnail_path'] ?? null) : null;

render_admin_header('Projects Showcase', 'projects');
?>

<?php if ($showForm): ?>
  <div class="admin-card">
    <div class="admin-card-head">
      <h2 class="admin-card-title"><?= $editProject ? 'Edit Project' : 'Add New Project' ?></h2>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/projects.php')) ?>">Cancel</a>
    </div>

    <form method="POST" action="<?= e(url('admin/projects.php')) ?>" enctype="multipart/form-data"
          data-api-endpoint="<?= e(url('api/projects.php' . ($editProject ? '?id=' . (int) $editProject['id'] : ''))) ?>"
          data-api-method="<?= $editProject ? 'PUT' : 'POST' ?>"
          data-api-redirect="<?= e(url('admin/projects.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save_project">
      <input type="hidden" name="project_id" value="<?= (int) ($editProject['id'] ?? 0) ?>">

      <div class="form-grid">
        <div class="form-group">
          <label for="proj_title">Project Title</label>
          <input class="form-control" type="text" id="proj_title" name="title" data-slug-source required maxlength="140" value="<?= e((string) ($editProject['title'] ?? '')) ?>" placeholder="My Awesome App">
        </div>
        <div class="form-group">
          <label for="proj_slug">URL Slug (auto-generated if blank)</label>
          <input class="form-control" type="text" id="proj_slug" name="slug" data-slug-target maxlength="160" value="<?= e((string) ($editProject['slug'] ?? '')) ?>" placeholder="my-awesome-app">
        </div>
      </div>

      <div class="form-group">
        <label for="proj_summary">Short Summary (shown on Bento card)</label>
        <input class="form-control" type="text" id="proj_summary" name="summary" required maxlength="280" value="<?= e((string) ($editProject['summary'] ?? '')) ?>" placeholder="One or two sentences summarizing what this project solves.">
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label for="proj_tech">Tech Stack (comma-separated)</label>
          <input class="form-control" type="text" id="proj_tech" name="tech_stack" required maxlength="255" value="<?= e((string) ($editProject['tech_stack'] ?? '')) ?>" placeholder="PHP 8, MySQL, Vanilla JS, CSS Grid">
        </div>
        <div class="form-grid">
          <div class="form-group">
            <label for="proj_cat">Category</label>
            <input class="form-control" type="text" id="proj_cat" name="category" maxlength="60" value="<?= e((string) ($editProject['category'] ?? 'Full-Stack')) ?>" placeholder="Full-Stack">
          </div>
          <div class="form-group">
            <label for="proj_size">Bento Card Size</label>
            <select class="form-control" id="proj_size" name="bento_size">
              <option value="normal" <?= ($editProject['bento_size'] ?? 'normal') === 'normal' ? 'selected' : '' ?>>Normal (4 cols)</option>
              <option value="wide" <?= ($editProject['bento_size'] ?? '') === 'wide' ? 'selected' : '' ?>>Wide (5 cols)</option>
              <option value="featured" <?= ($editProject['bento_size'] ?? '') === 'featured' ? 'selected' : '' ?>>Featured Hero (7 cols)</option>
            </select>
          </div>
        </div>
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label for="proj_github">GitHub Repository URL (optional)</label>
          <input class="form-control" type="url" id="proj_github" name="github_url" maxlength="255" value="<?= e((string) ($editProject['github_url'] ?? '')) ?>" placeholder="https://github.com/RozillerCreates/...">
        </div>
        <div class="form-group">
          <label for="proj_live">Live Demo URL (optional)</label>
          <input class="form-control" type="url" id="proj_live" name="live_url" maxlength="255" value="<?= e((string) ($editProject['live_url'] ?? '')) ?>" placeholder="https://...">
        </div>
      </div>

      <div class="form-group">
        <label>Thumbnail Image (Upload JPG/PNG/WebP or Paste URL)</label>
        <div class="upload-box">
          <img id="projThumbPreview" class="upload-preview" src="<?= e($thumbPreview ?? '') ?>" alt="Thumbnail preview" style="<?= $thumbPreview ? '' : 'display:none;' ?>">
          <div style="flex:1; min-width:200px;">
            <input type="file" name="thumbnail_file" accept="image/jpeg,image/png,image/webp" data-preview-target="projThumbPreview" class="form-control" style="margin-bottom:0.5rem;">
            <input type="url" name="thumbnail_url" class="form-control" placeholder="Or paste external image URL (https://...)" value="<?= str_starts_with((string) ($editProject['thumbnail_path'] ?? ''), 'http') ? e((string) $editProject['thumbnail_path']) : '' ?>">
            <?php if (!empty($editProject['thumbnail_path'])): ?>
              <label class="check-label" style="margin-top:0.45rem;">
                <input type="checkbox" name="remove_thumb" value="1">
                <span class="help-text">Remove current thumbnail</span>
              </label>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="form-group">
        <label for="proj_desc">Case Study / Full Description (Markdown-lite with Live Preview)</label>
        <div class="md-editor" data-md-editor>
          <div class="md-toolbar">
            <div class="md-toolbar-btns">
              <button type="button" class="md-btn" data-md-action="h2">H2</button>
              <button type="button" class="md-btn" data-md-action="h3">H3</button>
              <button type="button" class="md-btn" data-md-action="bold">Bold</button>
              <button type="button" class="md-btn" data-md-action="italic">Italic</button>
              <button type="button" class="md-btn" data-md-action="code">Code</button>
              <button type="button" class="md-btn" data-md-action="codeblock">Code Block</button>
              <button type="button" class="md-btn" data-md-action="list">List</button>
              <button type="button" class="md-btn" data-md-action="quote">Quote</button>
              <button type="button" class="md-btn" data-md-action="link">Link</button>
            </div>
            <span class="md-preview-label">Split Live Preview</span>
          </div>
          <div class="md-panes">
            <textarea id="proj_desc" name="description_md" required placeholder="## Overview&#10;Describe architecture, challenges, and results..."><?= e((string) ($editProject['description_md'] ?? '')) ?></textarea>
            <div class="md-preview prose" data-md-preview></div>
          </div>
        </div>
      </div>

      <div class="form-grid" style="align-items:center;">
        <div class="check-row" style="margin:0;">
          <label class="check-label">
            <input type="checkbox" name="is_published" value="1" data-api-bool <?= !$editProject || (int) $editProject['is_published'] === 1 ? 'checked' : '' ?>>
            <span>Published (visible on portfolio)</span>
          </label>
          <label class="check-label">
            <input type="checkbox" name="is_featured" value="1" data-api-bool <?= !empty($editProject['is_featured']) ? 'checked' : '' ?>>
            <span>Featured Badge</span>
          </label>
        </div>
        <div class="form-group" style="margin-bottom:0; max-width:140px;">
          <label for="proj_order">Sort Order</label>
          <input class="form-control" type="number" id="proj_order" name="sort_order" value="<?= (int) ($editProject['sort_order'] ?? (count($projects) + 1)) ?>">
        </div>
      </div>

      <div style="margin-top:1.25rem; display:flex; gap:0.6rem;">
        <button type="submit" class="btn btn-primary">
          <?= svg_icon('check', 'icon-sm') ?>
          <span><?= $editProject ? 'Update Project' : 'Create Project' ?></span>
        </button>
        <a class="btn btn-ghost" href="<?= e(url('admin/projects.php')) ?>">Cancel</a>
      </div>
    </form>
  </div>
<?php endif; ?>

<div class="admin-card">
  <div class="admin-card-head">
    <h2 class="admin-card-title">All Projects (<?= count($projects) ?>)</h2>
    <a class="btn btn-primary btn-sm" href="<?= e(url('admin/projects.php?new=1')) ?>">
      <?= svg_icon('plus', 'icon-sm') ?>
      <span>New Project</span>
    </a>
  </div>

  <?php if (empty($projects)): ?>
    <p class="help-text">No projects yet. Click "New Project" to add your first build.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="admin-table mobile-cards">
        <thead>
          <tr>
            <th>Project</th>
            <th>Category</th>
            <th>Bento Size</th>
            <th>Status</th>
            <th>Order</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($projects as $p): ?>
            <?php $tUrl = media_url($p['thumbnail_path'] ?? null); ?>
            <tr>
              <td class="cell-primary" data-label="Project">
                <div style="display:flex; align-items:center; gap:0.7rem;">
                  <?php if ($tUrl !== null): ?>
                    <img class="table-thumb" src="<?= e($tUrl) ?>" alt="">
                  <?php endif; ?>
                  <div style="min-width:0;">
                    <strong><?= e((string) $p['title']) ?></strong><br>
                    <span class="help-text"><?= e((string) $p['tech_stack']) ?></span>
                  </div>
                </div>
              </td>
              <td data-label="Category"><?= e((string) $p['category']) ?></td>
              <td data-label="Bento Size"><span class="tag"><?= e((string) $p['bento_size']) ?></span></td>
              <td data-label="Status">
                <div>
                  <?php if ((int) $p['is_published'] === 1): ?>
                    <span class="badge badge-soft">Published</span>
                  <?php else: ?>
                    <span class="badge">Draft</span>
                  <?php endif; ?>
                  <?php if ((int) $p['is_featured'] === 1): ?>
                    <span class="badge badge-accent">Featured</span>
                  <?php endif; ?>
                </div>
              </td>
              <td data-label="Order"><?= (int) $p['sort_order'] ?></td>
              <td class="cell-actions" data-label="Actions">
                <div class="row-actions">
                  <a class="btn btn-ghost btn-sm" href="<?= e(url('project.php?slug=' . urlencode((string) $p['slug']))) ?>" target="_blank" title="Preview">View</a>
                  <a class="btn btn-secondary btn-sm" href="<?= e(url('admin/projects.php?edit=' . (int) $p['id'])) ?>">Edit</a>
                  <form method="POST" action="<?= e(url('admin/projects.php')) ?>"
                        data-api-endpoint="<?= e(url('api/projects.php?id=' . (int) $p['id'])) ?>"
                        data-api-method="DELETE"
                        data-api-redirect="<?= e(url('admin/projects.php')) ?>"
                        data-confirm="Delete project '<?= e((string) $p['title']) ?>'? This cannot be undone.">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_project">
                    <input type="hidden" name="project_id" value="<?= (int) $p['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php render_admin_footer(); ?>
