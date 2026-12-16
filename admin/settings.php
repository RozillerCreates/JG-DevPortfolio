<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/admin_layout.php';
require_admin();

$pdo = db();
$admin = current_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save_appearance') {
        $defaultTheme = (string) ($_POST['default_theme'] ?? 'dark');
        if (!in_array($defaultTheme, ['dark', 'light'], true)) {
            $defaultTheme = 'dark';
        }
        $accentColor = sanitize_hex_color((string) ($_POST['accent_color'] ?? '#6366f1'));

        $stmt = $pdo->prepare('UPDATE profile_settings SET default_theme = :t, accent_color = :c WHERE id = 1');
        $stmt->execute([':t' => $defaultTheme, ':c' => $accentColor]);

        set_flash('success', 'Site theme & Bento accent color updated.');
        redirect('admin/settings.php');
    }

    if ($action === 'save_account') {
        $username = trim((string) ($_POST['username'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));

        if ($username === '' || strlen($username) < 3 || strlen($username) > 50 || !preg_match('/^[a-zA-Z0-9._-]+$/', $username)) {
            set_flash('error', 'Username must be 3-50 characters (letters, numbers, dots, underscores, hyphens).');
            redirect('admin/settings.php');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            set_flash('error', 'Please enter a valid admin email address.');
            redirect('admin/settings.php');
        }

        try {
            $stmt = $pdo->prepare('UPDATE users SET username = :u, email = :e WHERE id = :id');
            $stmt->execute([':u' => $username, ':e' => $email, ':id' => $admin['id']]);
            $_SESSION['admin_username'] = $username;
            set_flash('success', 'Admin account info updated.');
        } catch (PDOException $e) {
            set_flash('error', 'Could not update account — username or email may already be in use.');
        }
        redirect('admin/settings.php');
    }

    if ($action === 'change_password') {
        $currentPw = (string) ($_POST['current_password'] ?? '');
        $newPw = (string) ($_POST['new_password'] ?? '');
        $confirmPw = (string) ($_POST['confirm_password'] ?? '');

        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $admin['id']]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($currentPw, (string) $row['password_hash'])) {
            set_flash('error', 'Current password is incorrect.');
            redirect('admin/settings.php');
        }
        if (strlen($newPw) < 8) {
            set_flash('error', 'New password must be at least 8 characters long.');
            redirect('admin/settings.php');
        }
        if ($newPw !== $confirmPw) {
            set_flash('error', 'New password and confirmation do not match.');
            redirect('admin/settings.php');
        }

        $newHash = password_hash($newPw, PASSWORD_DEFAULT);
        $upd = $pdo->prepare('UPDATE users SET password_hash = :h WHERE id = :id');
        $upd->execute([':h' => $newHash, ':id' => $admin['id']]);

        set_flash('success', 'Password changed successfully.');
        redirect('admin/settings.php');
    }
}

$profile = get_profile(true);
$admin = current_admin();

render_admin_header('Settings & Security', 'settings');
?>

<div class="admin-card">
  <div class="admin-card-head">
    <h2 class="admin-card-title">Bento Appearance &amp; Default Theme</h2>
  </div>

  <form method="POST" action="<?= e(url('admin/settings.php')) ?>"
        data-api-endpoint="<?= e(url('api/profile.php')) ?>"
        data-api-method="PATCH">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save_appearance">

    <div class="form-grid">
      <div class="form-group">
        <label for="default_theme">Default Theme for First-Time Visitors</label>
        <select class="form-control" id="default_theme" name="default_theme">
          <option value="dark" <?= ($profile['default_theme'] ?? 'dark') === 'dark' ? 'selected' : '' ?>>Dark Bento (Default)</option>
          <option value="light" <?= ($profile['default_theme'] ?? '') === 'light' ? 'selected' : '' ?>>Light Bento</option>
        </select>
      </div>

      <div class="form-group">
        <label for="accentColorHex">Primary Accent Color</label>
        <div style="display:flex; gap:0.6rem; align-items:center;">
          <input type="color" id="accentColorPicker" value="<?= e(sanitize_hex_color((string) ($profile['accent_color'] ?? '#6366f1'))) ?>" style="width:48px; height:42px; padding:2px; border-radius:10px; border:1px solid var(--border); background:var(--bg-input); cursor:pointer;">
          <input class="form-control" type="text" id="accentColorHex" name="accent_color" pattern="^#[0-9a-fA-F]{6}$" value="<?= e(sanitize_hex_color((string) ($profile['accent_color'] ?? '#6366f1'))) ?>" required>
        </div>
        <span class="help-text">Updates buttons, glows, tags, and progress bars across the entire site.</span>
      </div>
    </div>

    <button type="submit" class="btn btn-primary btn-sm">
      <?= svg_icon('check', 'icon-sm') ?>
      <span>Save Appearance</span>
    </button>
  </form>
</div>

<div class="form-grid" style="align-items:start;">
  <div class="admin-card">
    <div class="admin-card-head">
      <h2 class="admin-card-title">Admin Account</h2>
    </div>

    <form method="POST" action="<?= e(url('admin/settings.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save_account">

      <div class="form-group">
        <label for="adm_username">Username</label>
        <input class="form-control" type="text" id="adm_username" name="username" required maxlength="50" value="<?= e((string) ($admin['username'] ?? '')) ?>">
      </div>

      <div class="form-group">
        <label for="adm_email">Admin Email</label>
        <input class="form-control" type="email" id="adm_email" name="email" required maxlength="150" value="<?= e((string) ($admin['email'] ?? '')) ?>">
      </div>

      <button type="submit" class="btn btn-secondary btn-sm">Update Account Info</button>
    </form>
  </div>

  <div class="admin-card">
    <div class="admin-card-head">
      <h2 class="admin-card-title">Change Password</h2>
    </div>

    <form method="POST" action="<?= e(url('admin/settings.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="change_password">

      <div class="form-group">
        <label for="current_password">Current Password</label>
        <input class="form-control" type="password" id="current_password" name="current_password" required autocomplete="current-password">
      </div>

      <div class="form-group">
        <label for="new_password">New Password (min 8 characters)</label>
        <input class="form-control" type="password" id="new_password" name="new_password" required minlength="8" autocomplete="new-password">
      </div>

      <div class="form-group">
        <label for="confirm_password">Confirm New Password</label>
        <input class="form-control" type="password" id="confirm_password" name="confirm_password" required minlength="8" autocomplete="new-password">
      </div>

      <button type="submit" class="btn btn-primary btn-sm">
        <?= svg_icon('lock', 'icon-sm') ?>
        <span>Change Password</span>
      </button>
    </form>
  </div>
</div>

<?php render_admin_footer(); ?>
