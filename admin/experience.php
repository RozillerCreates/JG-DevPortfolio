<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/admin_layout.php';
require_once dirname(__DIR__) . '/includes/upload.php';
require_admin();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save_exp') {
        $id = (int) ($_POST['exp_id'] ?? 0);
        $entryType = (string) ($_POST['entry_type'] ?? 'experience');
        if (!in_array($entryType, ['experience', 'education', 'leadership'], true)) {
            $entryType = 'experience';
        }
        $roleTitle = trim((string) ($_POST['role_title'] ?? ''));
        $organization = trim((string) ($_POST['organization'] ?? ''));
        $location = trim((string) ($_POST['location'] ?? ''));
        $startDate = trim((string) ($_POST['start_date'] ?? ''));
        $endDate = trim((string) ($_POST['end_date'] ?? 'Present'));
        $description = trim((string) ($_POST['description'] ?? ''));
        $sortOrder = (int) ($_POST['sort_order'] ?? 0);

        if ($roleTitle === '' || $organization === '' || $startDate === '' || $description === '') {
            set_flash('error', 'Role/degree, organization, start date, and description are required.');
            redirect('admin/experience.php' . ($id > 0 ? '?edit=' . $id : ''));
        }

        $existing = null;
        if ($id > 0) {
            $s = $pdo->prepare('SELECT * FROM experiences WHERE id = :id LIMIT 1');
            $s->execute([':id' => $id]);
            $existing = $s->fetch() ?: null;
        }

        $logoPath = $existing['logo_path'] ?? null;
        if (isset($_POST['remove_logo'])) {
            delete_local_upload($logoPath);
            $logoPath = null;
        } else {
            $up = handle_image_upload($_FILES['logo_file'] ?? [], 'experience');
            if (!$up['ok']) {
                set_flash('error', (string) $up['error']);
                redirect('admin/experience.php' . ($id > 0 ? '?edit=' . $id : ''));
            }
            if (!empty($up['path'])) {
                delete_local_upload($logoPath);
                $logoPath = $up['path'];
            }
        }

        if ($id > 0) {
            $stmt = $pdo->prepare(
                'UPDATE experiences
                 SET entry_type = :type, role_title = :role, organization = :org, location = :loc,
                     logo_path = :logo, start_date = :sd, end_date = :ed, description = :desc, sort_order = :sort
                 WHERE id = :id'
            );
            $stmt->execute([
                ':type' => $entryType, ':role' => $roleTitle, ':org' => $organization, ':loc' => $location,
                ':logo' => $logoPath, ':sd' => $startDate, ':ed' => $endDate !== '' ? $endDate : 'Present',
                ':desc' => $description, ':sort' => $sortOrder, ':id' => $id,
            ]);
            set_flash('success', 'Timeline entry updated.');
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO experiences (entry_type, role_title, organization, location, logo_path, start_date, end_date, description, sort_order)
                 VALUES (:type, :role, :org, :loc, :logo, :sd, :ed, :desc, :sort)'
            );
            $stmt->execute([
                ':type' => $entryType, ':role' => $roleTitle, ':org' => $organization, ':loc' => $location,
                ':logo' => $logoPath, ':sd' => $startDate, ':ed' => $endDate !== '' ? $endDate : 'Present',
                ':desc' => $description, ':sort' => $sortOrder,
            ]);
            set_flash('success', 'Timeline entry added.');
        }
        redirect('admin/experience.php');
    }

    if ($action === 'delete_exp') {
        $id = (int) ($_POST['exp_id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare('DELETE FROM experiences WHERE id = :id');
            $stmt->execute([':id' => $id]);
            set_flash('success', 'Timeline entry deleted.');
        }
        redirect('admin/experience.php');
    }
}

$entries = $pdo->query('SELECT * FROM experiences ORDER BY sort_order ASC, id DESC')->fetchAll();

$editExp = null;
if (isset($_GET['edit'])) {
    $eid = (int) $_GET['edit'];
    foreach ($entries as $item) {
        if ((int) $item['id'] === $eid) {
            $editExp = $item;
            break;
        }
    }
}

render_admin_header('Experience & Education', 'experience');
?>

<div class="admin-card">
  <div class="admin-card-head">
    <h2 class="admin-card-title"><?= $editExp ? 'Edit Timeline Entry' : 'Add Experience / Education Entry' ?></h2>
    <?php if ($editExp): ?>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/experience.php')) ?>">Cancel Edit</a>
    <?php endif; ?>
  </div>

  <form method="POST" action="<?= e(url('admin/experience.php')) ?>" enctype="multipart/form-data"
        data-api-endpoint="<?= e(url('api/experience.php' . ($editExp ? '?id=' . (int) $editExp['id'] : ''))) ?>"
        data-api-method="<?= $editExp ? 'PUT' : 'POST' ?>"
        data-api-redirect="<?= e(url('admin/experience.php')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save_exp">
    <input type="hidden" name="exp_id" value="<?= (int) ($editExp['id'] ?? 0) ?>">

    <div class="form-grid">
      <div class="form-group">
        <label for="exp_type">Entry Type</label>
        <select class="form-control" id="exp_type" name="entry_type">
          <option value="leadership" <?= ($editExp['entry_type'] ?? '') === 'leadership' ? 'selected' : '' ?>>Leadership</option>
          <option value="experience" <?= ($editExp['entry_type'] ?? 'experience') === 'experience' ? 'selected' : '' ?>>Work Experience</option>
          <option value="education" <?= ($editExp['entry_type'] ?? '') === 'education' ? 'selected' : '' ?>>Education</option>
        </select>
      </div>
      <div class="form-group">
        <label for="exp_order">Sort Order (lower appears first)</label>
        <input class="form-control" type="number" id="exp_order" name="sort_order" value="<?= (int) ($editExp['sort_order'] ?? (count($entries) + 1)) ?>">
      </div>
    </div>

    <div class="form-grid">
      <div class="form-group">
        <label for="exp_role">Role / Degree Title</label>
        <input class="form-control" type="text" id="exp_role" name="role_title" required maxlength="140" placeholder="Project Manager / BS Computer Science" value="<?= e((string) ($editExp['role_title'] ?? '')) ?>">
      </div>
      <div class="form-group">
        <label for="exp_org">Organization / University</label>
        <input class="form-control" type="text" id="exp_org" name="organization" required maxlength="150" placeholder="StuckOnStack / Western Mindanao State University" value="<?= e((string) ($editExp['organization'] ?? '')) ?>">
      </div>
    </div>

    <div class="form-grid">
      <div class="form-group">
        <label for="exp_loc">Location (optional)</label>
        <input class="form-control" type="text" id="exp_loc" name="location" maxlength="120" placeholder="Zamboanga City, PH" value="<?= e((string) ($editExp['location'] ?? '')) ?>">
      </div>
      <div class="form-grid">
        <div class="form-group">
          <label for="exp_start">Start Date</label>
          <input class="form-control" type="text" id="exp_start" name="start_date" required maxlength="40" placeholder="2024" value="<?= e((string) ($editExp['start_date'] ?? '')) ?>">
        </div>
        <div class="form-group">
          <label for="exp_end">End Date</label>
          <input class="form-control" type="text" id="exp_end" name="end_date" maxlength="40" placeholder="Present / Expected 2028" value="<?= e((string) ($editExp['end_date'] ?? 'Present')) ?>">
        </div>
      </div>
    </div>

    <div class="form-group">
      <label for="exp_desc">Summary / Key Highlights</label>
      <textarea class="form-control" id="exp_desc" name="description" rows="4" required placeholder="Describe responsibilities, achievements, or coursework..."><?= e((string) ($editExp['description'] ?? '')) ?></textarea>
    </div>

    <?php $expLogoPreview = $editExp ? media_url($editExp['logo_path'] ?? null) : null; ?>
    <div class="form-group">
      <label>Organization Logo / Banner (optional — JPG/PNG/WebP)</label>
      <div class="upload-box">
        <img id="expLogoPreview" class="upload-preview" src="<?= e($expLogoPreview ?? '') ?>" alt="Logo preview" style="<?= $expLogoPreview ? '' : 'display:none;' ?>">
        <div style="flex:1; min-width:180px;">
          <input type="file" name="logo_file" accept="image/jpeg,image/png,image/webp" data-preview-target="expLogoPreview" class="form-control">
          <?php if (!empty($editExp['logo_path'])): ?>
            <label class="check-label" style="margin-top:0.45rem;">
              <input type="checkbox" name="remove_logo" value="1">
              <span class="help-text">Remove current logo</span>
            </label>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <button type="submit" class="btn btn-primary btn-sm">
      <?= svg_icon($editExp ? 'check' : 'plus', 'icon-sm') ?>
      <span><?= $editExp ? 'Update Entry' : 'Add Entry' ?></span>
    </button>
  </form>
</div>

<div class="admin-card">
  <div class="admin-card-head">
    <h2 class="admin-card-title">Timeline Entries (<?= count($entries) ?>)</h2>
  </div>

  <div class="table-wrap">
    <table class="admin-table mobile-cards">
      <thead>
        <tr>
          <th>Type</th>
          <th>Role &amp; Organization</th>
          <th>Period</th>
          <th>Order</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($entries as $item): ?>
          <tr>
            <td data-label="Type"><span class="badge badge-soft"><?= e(ucfirst((string) $item['entry_type'])) ?></span></td>
            <td class="cell-primary" data-label="Role">
              <div>
                <strong><?= e((string) $item['role_title']) ?></strong><br>
                <span class="help-text"><?= e((string) $item['organization']) ?></span>
              </div>
            </td>
            <td class="help-text" data-label="Period"><?= e((string) $item['start_date']) ?> &ndash; <?= e((string) $item['end_date']) ?></td>
            <td data-label="Order"><?= (int) $item['sort_order'] ?></td>
            <td class="cell-actions" data-label="Actions">
              <div class="row-actions">
                <a class="btn btn-secondary btn-sm" href="<?= e(url('admin/experience.php?edit=' . (int) $item['id'])) ?>">Edit</a>
                <form method="POST" action="<?= e(url('admin/experience.php')) ?>"
                      data-api-endpoint="<?= e(url('api/experience.php?id=' . (int) $item['id'])) ?>"
                      data-api-method="DELETE"
                      data-api-redirect="<?= e(url('admin/experience.php')) ?>"
                      data-confirm="Delete timeline entry '<?= e((string) $item['role_title']) ?>'?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete_exp">
                  <input type="hidden" name="exp_id" value="<?= (int) $item['id'] ?>">
                  <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php render_admin_footer(); ?>
