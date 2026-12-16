<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/admin_layout.php';
require_once dirname(__DIR__) . '/includes/upload.php';
require_admin();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save_profile') {
        $current = get_profile(true);

        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $headline = trim((string) ($_POST['headline'] ?? ''));
        $tagline = trim((string) ($_POST['tagline'] ?? ''));
        $bio = trim((string) ($_POST['bio'] ?? ''));
        $location = trim((string) ($_POST['location'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $availabilityText = trim((string) ($_POST['availability_text'] ?? ''));
        $isAvailable = isset($_POST['is_available']) ? 1 : 0;

        if ($fullName === '' || $headline === '' || $bio === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            set_flash('error', 'Full name, headline, bio, and a valid email are required.');
            redirect('admin/profile.php');
        }

        // Avatar handling: upload takes priority, else URL input, else keep existing (or clear)
        $avatarPath = $current['avatar_path'];
        if (isset($_POST['remove_avatar'])) {
            delete_local_upload($avatarPath);
            $avatarPath = null;
        } else {
            $uploadRes = handle_image_upload($_FILES['avatar_file'] ?? [], 'avatars');
            if (!$uploadRes['ok']) {
                set_flash('error', (string) $uploadRes['error']);
                redirect('admin/profile.php');
            }
            if (!empty($uploadRes['path'])) {
                delete_local_upload($avatarPath);
                $avatarPath = $uploadRes['path'];
            } else {
                $avatarUrlInput = trim((string) ($_POST['avatar_url'] ?? ''));
                if ($avatarUrlInput !== '' && $avatarUrlInput !== (string) $avatarPath) {
                    $safeExtUrl = sanitize_url($avatarUrlInput);
                    if ($safeExtUrl !== null) {
                        delete_local_upload($avatarPath);
                        $avatarPath = $safeExtUrl;
                    }
                }
            }
        }

        // Resume PDF handling
        $resumePath = $current['resume_path'];
        $resumeFilename = $current['resume_filename'];
        if (isset($_POST['remove_resume'])) {
            delete_local_upload($resumePath);
            $resumePath = null;
            $resumeFilename = null;
        } else {
            $resUpload = handle_resume_upload($_FILES['resume_file'] ?? []);
            if (!$resUpload['ok']) {
                set_flash('error', (string) $resUpload['error']);
                redirect('admin/profile.php');
            }
            if (!empty($resUpload['path'])) {
                delete_local_upload($resumePath);
                $resumePath = $resUpload['path'];
                $resumeFilename = $resUpload['original_name'] ?? 'Resume.pdf';
            }
        }

        $stmt = $pdo->prepare(
            'UPDATE profile_settings
             SET full_name = :full_name,
                 headline = :headline,
                 tagline = :tagline,
                 bio = :bio,
                 location = :location,
                 email = :email,
                 availability_text = :availability_text,
                 is_available = :is_available,
                 avatar_path = :avatar_path,
                 resume_path = :resume_path,
                 resume_filename = :resume_filename
             WHERE id = 1'
        );
        $stmt->execute([
            ':full_name'         => $fullName,
            ':headline'          => $headline,
            ':tagline'           => $tagline,
            ':bio'               => $bio,
            ':location'          => $location,
            ':email'             => $email,
            ':availability_text' => $availabilityText !== '' ? $availabilityText : 'Open to opportunities',
            ':is_available'      => $isAvailable,
            ':avatar_path'       => $avatarPath,
            ':resume_path'       => $resumePath,
            ':resume_filename'   => $resumeFilename,
        ]);

        set_flash('success', 'Profile & Resume settings updated.');
        redirect('admin/profile.php');
    }

    if ($action === 'save_social') {
        $id = (int) ($_POST['social_id'] ?? 0);
        $platform = trim((string) ($_POST['platform'] ?? ''));
        $label = trim((string) ($_POST['label'] ?? ''));
        $urlVal = sanitize_url((string) ($_POST['url'] ?? ''));
        $iconKey = trim((string) ($_POST['icon_key'] ?? 'link'));
        $sortOrder = (int) ($_POST['sort_order'] ?? 0);
        $isVisible = isset($_POST['is_visible']) ? 1 : 0;

        $allowedIcons = ['github', 'facebook', 'linkedin', 'mail', 'globe', 'code', 'link'];
        if (!in_array($iconKey, $allowedIcons, true)) {
            $iconKey = 'link';
        }

        if ($platform === '' || $label === '' || $urlVal === null) {
            set_flash('error', 'Platform, display label, and a valid URL (https:// or mailto:) are required.');
            redirect('admin/profile.php#socials');
        }

        if ($id > 0) {
            $stmt = $pdo->prepare(
                'UPDATE social_links SET platform = :p, label = :l, url = :u, icon_key = :i, sort_order = :s, is_visible = :v WHERE id = :id'
            );
            $stmt->execute([
                ':p' => $platform, ':l' => $label, ':u' => $urlVal,
                ':i' => $iconKey, ':s' => $sortOrder, ':v' => $isVisible, ':id' => $id,
            ]);
            set_flash('success', 'Social link updated.');
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO social_links (platform, label, url, icon_key, sort_order, is_visible) VALUES (:p, :l, :u, :i, :s, :v)'
            );
            $stmt->execute([
                ':p' => $platform, ':l' => $label, ':u' => $urlVal,
                ':i' => $iconKey, ':s' => $sortOrder, ':v' => $isVisible,
            ]);
            set_flash('success', 'Social link added.');
        }
        redirect('admin/profile.php#socials');
    }

    if ($action === 'delete_social') {
        $id = (int) ($_POST['social_id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare('DELETE FROM social_links WHERE id = :id');
            $stmt->execute([':id' => $id]);
            set_flash('success', 'Social link deleted.');
        }
        redirect('admin/profile.php#socials');
    }
}

$profile = get_profile(true);
$socials = get_social_links(false);
$avatarPreview = media_url($profile['avatar_path'] ?? null);

$editSocial = null;
if (isset($_GET['edit_social'])) {
    $sid = (int) $_GET['edit_social'];
    foreach ($socials as $s) {
        if ((int) $s['id'] === $sid) {
            $editSocial = $s;
            break;
        }
    }
}

render_admin_header('Profile, Resume & Socials', 'profile');
?>

<div class="admin-card">
  <div class="admin-card-head">
    <h2 class="admin-card-title">Hero, Bio, Avatar &amp; Resume PDF</h2>
  </div>

  <form method="POST" action="<?= e(url('admin/profile.php')) ?>" enctype="multipart/form-data"
        data-api-endpoint="<?= e(url('api/profile.php')) ?>"
        data-api-method="PUT"
        data-api-redirect="<?= e(url('admin/profile.php')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save_profile">

    <div class="form-grid">
      <div class="form-group">
        <label for="full_name">Full Name</label>
        <input class="form-control" type="text" id="full_name" name="full_name" required maxlength="120" value="<?= e((string) $profile['full_name']) ?>">
      </div>
      <div class="form-group">
        <label for="email">Public Contact Email</label>
        <input class="form-control" type="email" id="email" name="email" required maxlength="150" value="<?= e((string) $profile['email']) ?>">
      </div>
    </div>

    <div class="form-group">
      <label for="headline">Role / Headline</label>
      <input class="form-control" type="text" id="headline" name="headline" required maxlength="180" value="<?= e((string) $profile['headline']) ?>">
    </div>

    <div class="form-group">
      <label for="tagline">Short Tagline</label>
      <input class="form-control" type="text" id="tagline" name="tagline" maxlength="255" value="<?= e((string) ($profile['tagline'] ?? '')) ?>">
    </div>

    <div class="form-group">
      <label for="bio">About / Bio</label>
      <textarea class="form-control" id="bio" name="bio" rows="5" required><?= e((string) $profile['bio']) ?></textarea>
    </div>

    <div class="form-grid">
      <div class="form-group">
        <label for="location">Location</label>
        <input class="form-control" type="text" id="location" name="location" maxlength="120" value="<?= e((string) ($profile['location'] ?? '')) ?>">
      </div>
      <div class="form-group">
        <label for="availability_text">Availability Status Label</label>
        <input class="form-control" type="text" id="availability_text" name="availability_text" maxlength="140" value="<?= e((string) $profile['availability_text']) ?>">
      </div>
    </div>

    <div class="check-row">
      <label class="check-label">
        <input type="checkbox" name="is_available" value="1" data-api-bool <?= (int) $profile['is_available'] === 1 ? 'checked' : '' ?>>
        <span>Show green "Available" status dot</span>
      </label>
    </div>

    <div class="form-grid">
      <!-- Avatar Upload / URL -->
      <div class="form-group">
        <label>Profile Avatar (Upload JPG/PNG/WebP or Paste URL)</label>
        <div class="upload-box">
          <img id="avatarPreviewImg" class="upload-preview" src="<?= e($avatarPreview ?? '') ?>" alt="Avatar preview" style="<?= $avatarPreview ? '' : 'display:none;' ?>">
          <div style="flex:1; min-width:180px;">
            <input type="file" name="avatar_file" accept="image/jpeg,image/png,image/webp" data-preview-target="avatarPreviewImg" class="form-control" style="margin-bottom:0.5rem;">
            <input type="url" name="avatar_url" class="form-control" placeholder="Or paste external image URL (https://...)" value="<?= str_starts_with((string) ($profile['avatar_path'] ?? ''), 'http') ? e((string) $profile['avatar_path']) : '' ?>">
            <?php if (!empty($profile['avatar_path'])): ?>
              <label class="check-label" style="margin-top:0.5rem;">
                <input type="checkbox" name="remove_avatar" value="1">
                <span class="help-text">Remove current avatar (fall back to monogram)</span>
              </label>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Resume PDF Upload -->
      <div class="form-group">
        <label for="resume_file">Resume / CV (PDF only, max 5 MB)</label>
        <div class="upload-box">
          <div style="flex:1;">
            <input type="file" id="resume_file" name="resume_file" accept="application/pdf" class="form-control">
            <?php if (!empty($profile['resume_path'])): ?>
              <p class="help-text" style="margin:0.6rem 0 0.3rem;">
                Current file: <strong><?= e((string) ($profile['resume_filename'] ?: 'Resume.pdf')) ?></strong>
                &middot; <a class="text-link" href="<?= e(url('download_resume.php')) ?>" target="_blank">Download</a>
              </p>
              <label class="check-label">
                <input type="checkbox" name="remove_resume" value="1">
                <span class="help-text">Remove uploaded resume</span>
              </label>
            <?php else: ?>
              <p class="help-text" style="margin:0.6rem 0 0;">No resume uploaded yet. Once uploaded, a "Download Resume" button appears in your Hero Bento card.</p>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>

    <button type="submit" class="btn btn-primary">
      <?= svg_icon('check', 'icon-sm') ?>
      <span>Save Profile Changes</span>
    </button>
  </form>
</div>

<!-- Social Links CRUD -->
<div class="admin-card" id="socials">
  <div class="admin-card-head">
    <h2 class="admin-card-title"><?= $editSocial ? 'Edit Social Link' : 'Social & Contact Links' ?></h2>
    <?php if ($editSocial): ?>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/profile.php#socials')) ?>">Cancel Edit</a>
    <?php endif; ?>
  </div>

  <form method="POST" action="<?= e(url('admin/profile.php#socials')) ?>" style="margin-bottom:1.5rem;"
        data-api-endpoint="<?= e(url('api/socials.php' . ($editSocial ? '?id=' . (int) $editSocial['id'] : ''))) ?>"
        data-api-method="<?= $editSocial ? 'PUT' : 'POST' ?>"
        data-api-redirect="<?= e(url('admin/profile.php#socials')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save_social">
    <input type="hidden" name="social_id" value="<?= (int) ($editSocial['id'] ?? 0) ?>">

    <div class="form-grid">
      <div class="form-group">
        <label for="soc_platform">Platform</label>
        <input class="form-control" type="text" id="soc_platform" name="platform" required maxlength="60" placeholder="GitHub" value="<?= e((string) ($editSocial['platform'] ?? '')) ?>">
      </div>
      <div class="form-group">
        <label for="soc_label">Display Label / Handle</label>
        <input class="form-control" type="text" id="soc_label" name="label" required maxlength="120" placeholder="RozillerCreates" value="<?= e((string) ($editSocial['label'] ?? '')) ?>">
      </div>
    </div>

    <div class="form-grid">
      <div class="form-group">
        <label for="soc_url">URL (https:// or mailto:)</label>
        <input class="form-control" type="text" id="soc_url" name="url" required maxlength="255" placeholder="https://github.com/RozillerCreates" value="<?= e((string) ($editSocial['url'] ?? '')) ?>">
      </div>
      <div class="form-grid">
        <div class="form-group">
          <label for="soc_icon">Icon</label>
          <select class="form-control" id="soc_icon" name="icon_key">
            <?php foreach (['github' => 'GitHub', 'facebook' => 'Facebook', 'linkedin' => 'LinkedIn', 'mail' => 'Email', 'globe' => 'Website', 'code' => 'Code', 'link' => 'Generic Link'] as $k => $v): ?>
              <option value="<?= e($k) ?>" <?= ($editSocial['icon_key'] ?? 'link') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="soc_order">Order</label>
          <input class="form-control" type="number" id="soc_order" name="sort_order" value="<?= (int) ($editSocial['sort_order'] ?? (count($socials) + 1)) ?>">
        </div>
      </div>
    </div>

    <div class="check-row">
      <label class="check-label">
        <input type="checkbox" name="is_visible" value="1" data-api-bool <?= !isset($editSocial) || (int) $editSocial['is_visible'] === 1 ? 'checked' : '' ?>>
        <span>Visible on public portfolio</span>
      </label>
    </div>

    <button type="submit" class="btn btn-primary btn-sm">
      <?= svg_icon($editSocial ? 'check' : 'plus', 'icon-sm') ?>
      <span><?= $editSocial ? 'Update Social Link' : 'Add Social Link' ?></span>
    </button>
  </form>

  <div class="table-wrap">
    <table class="admin-table mobile-cards">
      <thead>
        <tr>
          <th>Platform</th>
          <th>Label</th>
          <th>URL</th>
          <th>Order</th>
          <th>Visible</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($socials as $s): ?>
          <tr>
            <td class="cell-primary" data-label="Platform"><strong><?= e((string) $s['platform']) ?></strong></td>
            <td data-label="Label"><?= e((string) $s['label']) ?></td>
            <td class="help-text" data-label="URL" style="max-width:240px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; word-break:break-all;"><?= e((string) $s['url']) ?></td>
            <td data-label="Order"><?= (int) $s['sort_order'] ?></td>
            <td data-label="Visible"><?= (int) $s['is_visible'] === 1 ? '<span class="badge badge-soft">Yes</span>' : '<span class="badge">Hidden</span>' ?></td>
            <td class="cell-actions" data-label="Actions">
              <div class="row-actions">
                <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/profile.php?edit_social=' . (int) $s['id'] . '#socials')) ?>">Edit</a>
                <form method="POST" action="<?= e(url('admin/profile.php#socials')) ?>"
                      data-api-endpoint="<?= e(url('api/socials.php?id=' . (int) $s['id'])) ?>"
                      data-api-method="DELETE"
                      data-api-redirect="<?= e(url('admin/profile.php#socials')) ?>"
                      data-confirm="Delete social link '<?= e((string) $s['platform']) ?>'?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete_social">
                  <input type="hidden" name="social_id" value="<?= (int) $s['id'] ?>">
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
