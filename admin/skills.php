<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/admin_layout.php';
require_admin();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save_skill') {
        $id = (int) ($_POST['skill_id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $category = trim((string) ($_POST['category'] ?? ''));
        $proficiency = max(0, min(100, (int) ($_POST['proficiency'] ?? 80)));
        $levelLabel = trim((string) ($_POST['level_label'] ?? 'Proficient'));
        $sortOrder = (int) ($_POST['sort_order'] ?? 0);

        if ($name === '' || $category === '') {
            set_flash('error', 'Skill name and category are required.');
            redirect('admin/skills.php');
        }

        if ($id > 0) {
            $stmt = $pdo->prepare(
                'UPDATE skills SET name = :n, category = :c, proficiency = :p, level_label = :l, sort_order = :s WHERE id = :id'
            );
            $stmt->execute([
                ':n' => $name, ':c' => $category, ':p' => $proficiency,
                ':l' => $levelLabel !== '' ? $levelLabel : 'Proficient', ':s' => $sortOrder, ':id' => $id,
            ]);
            set_flash('success', 'Skill updated.');
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO skills (name, category, proficiency, level_label, sort_order) VALUES (:n, :c, :p, :l, :s)'
            );
            $stmt->execute([
                ':n' => $name, ':c' => $category, ':p' => $proficiency,
                ':l' => $levelLabel !== '' ? $levelLabel : 'Proficient', ':s' => $sortOrder,
            ]);
            set_flash('success', 'Skill added.');
        }
        redirect('admin/skills.php');
    }

    if ($action === 'delete_skill') {
        $id = (int) ($_POST['skill_id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare('DELETE FROM skills WHERE id = :id');
            $stmt->execute([':id' => $id]);
            set_flash('success', 'Skill deleted.');
        }
        redirect('admin/skills.php');
    }
}

$skills = $pdo->query('SELECT * FROM skills ORDER BY category ASC, sort_order ASC, proficiency DESC')->fetchAll();
$categories = array_values(array_unique(array_map(static fn($r) => (string) $r['category'], $skills)));

$editSkill = null;
if (isset($_GET['edit'])) {
    $eid = (int) $_GET['edit'];
    foreach ($skills as $s) {
        if ((int) $s['id'] === $eid) {
            $editSkill = $s;
            break;
        }
    }
}

render_admin_header('Skills & Tech Stack', 'skills');
?>

<div class="admin-card">
  <div class="admin-card-head">
    <h2 class="admin-card-title"><?= $editSkill ? 'Edit Skill' : 'Add New Skill' ?></h2>
    <?php if ($editSkill): ?>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/skills.php')) ?>">Cancel Edit</a>
    <?php endif; ?>
  </div>

  <form method="POST" action="<?= e(url('admin/skills.php')) ?>"
        data-api-endpoint="<?= e(url('api/skills.php' . ($editSkill ? '?id=' . (int) $editSkill['id'] : ''))) ?>"
        data-api-method="<?= $editSkill ? 'PUT' : 'POST' ?>"
        data-api-redirect="<?= e(url('admin/skills.php')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save_skill">
    <input type="hidden" name="skill_id" value="<?= (int) ($editSkill['id'] ?? 0) ?>">

    <div class="form-grid">
      <div class="form-group">
        <label for="sk_name">Skill Name</label>
        <input class="form-control" type="text" id="sk_name" name="name" required maxlength="80" placeholder="PHP 8 (PDO & Sessions)" value="<?= e((string) ($editSkill['name'] ?? '')) ?>">
      </div>
      <div class="form-group">
        <label for="sk_category">Category</label>
        <input class="form-control" type="text" id="sk_category" name="category" list="skillCategoryList" required maxlength="60" placeholder="Backend & Database" value="<?= e((string) ($editSkill['category'] ?? '')) ?>">
        <datalist id="skillCategoryList">
          <?php foreach ($categories as $cat): ?>
            <option value="<?= e($cat) ?>"></option>
          <?php endforeach; ?>
          <option value="Frontend"></option>
          <option value="Backend & Database"></option>
          <option value="Tools & Engineering"></option>
          <option value="Leadership"></option>
        </datalist>
      </div>
    </div>

    <div class="form-grid">
      <div class="form-group">
        <label for="sk_prof">Proficiency: <strong id="skProfOutput"><?= (int) ($editSkill['proficiency'] ?? 85) ?>%</strong></label>
        <input type="range" id="sk_prof" name="proficiency" min="10" max="100" step="1" data-range-output="skProfOutput" value="<?= (int) ($editSkill['proficiency'] ?? 85) ?>" style="width:100%; accent-color:var(--accent); margin-top:0.5rem;">
      </div>
      <div class="form-grid">
        <div class="form-group">
          <label for="sk_level">Tier Label</label>
          <select class="form-control" id="sk_level" name="level_label">
            <?php foreach (['Core', 'Proficient', 'Familiar', 'Exploring'] as $lvl): ?>
              <option value="<?= e($lvl) ?>" <?= ($editSkill['level_label'] ?? 'Proficient') === $lvl ? 'selected' : '' ?>><?= e($lvl) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="sk_order">Sort Order</label>
          <input class="form-control" type="number" id="sk_order" name="sort_order" value="<?= (int) ($editSkill['sort_order'] ?? 1) ?>">
        </div>
      </div>
    </div>

    <button type="submit" class="btn btn-primary btn-sm">
      <?= svg_icon($editSkill ? 'check' : 'plus', 'icon-sm') ?>
      <span><?= $editSkill ? 'Update Skill' : 'Add Skill' ?></span>
    </button>
  </form>
</div>

<div class="admin-card">
  <div class="admin-card-head">
    <h2 class="admin-card-title">All Skills (<?= count($skills) ?>)</h2>
  </div>

  <div class="table-wrap">
    <table class="admin-table mobile-cards">
      <thead>
        <tr>
          <th>Category</th>
          <th>Skill</th>
          <th>Proficiency</th>
          <th>Tier</th>
          <th>Order</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($skills as $sk): ?>
          <tr>
            <td data-label="Category"><span class="tag"><?= e((string) $sk['category']) ?></span></td>
            <td class="cell-primary" data-label="Skill"><strong><?= e((string) $sk['name']) ?></strong></td>
            <td data-label="Proficiency" style="min-width:140px;">
              <div class="skill-meter-wrap" style="display:flex; align-items:center; gap:0.55rem;">
                <div class="skill-track" style="flex:1;">
                  <div class="skill-fill" style="width: <?= (int) $sk['proficiency'] ?>%;"></div>
                </div>
                <span class="help-text"><?= (int) $sk['proficiency'] ?>%</span>
              </div>
            </td>
            <td data-label="Tier"><?= e((string) $sk['level_label']) ?></td>
            <td data-label="Order"><?= (int) $sk['sort_order'] ?></td>
            <td class="cell-actions" data-label="Actions">
              <div class="row-actions">
                <a class="btn btn-secondary btn-sm" href="<?= e(url('admin/skills.php?edit=' . (int) $sk['id'])) ?>">Edit</a>
                <form method="POST" action="<?= e(url('admin/skills.php')) ?>"
                      data-api-endpoint="<?= e(url('api/skills.php?id=' . (int) $sk['id'])) ?>"
                      data-api-method="DELETE"
                      data-api-redirect="<?= e(url('admin/skills.php')) ?>"
                      data-confirm="Delete skill '<?= e((string) $sk['name']) ?>'?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete_skill">
                  <input type="hidden" name="skill_id" value="<?= (int) $sk['id'] ?>">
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
