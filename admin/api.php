<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/admin_layout.php';
require_admin();

$pdo = db();
$admin = current_admin();
$newTokenPlain = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'generate_token') {
        $label = trim((string) ($_POST['label'] ?? 'Postman Client'));
        $days = max(1, min(365, (int) ($_POST['days_valid'] ?? 30)));
        $plain = bin2hex(random_bytes(32));
        $hash = hash('sha256', $plain);
        $expiresAt = date('Y-m-d H:i:s', time() + ($days * 86400));

        $stmt = $pdo->prepare(
            'INSERT INTO api_tokens (user_id, label, token_hash, expires_at) VALUES (:uid, :label, :hash, :exp)'
        );
        $stmt->execute([
            ':uid'   => (int) $admin['id'],
            ':label' => substr($label !== '' ? $label : 'Postman Client', 0, 100),
            ':hash'  => $hash,
            ':exp'   => $expiresAt,
        ]);

        $_SESSION['_new_api_token'] = $plain;
        set_flash('success', 'New Postman Bearer token generated. Copy it now — it is stored hashed in MySQL and shown only once.');
        redirect('admin/api.php');
    }

    if ($action === 'revoke_token') {
        $tid = (int) ($_POST['token_id'] ?? 0);
        if ($tid > 0) {
            $del = $pdo->prepare('DELETE FROM api_tokens WHERE id = :id AND user_id = :uid');
            $del->execute([':id' => $tid, ':uid' => (int) $admin['id']]);
            set_flash('success', 'API token revoked.');
        }
        redirect('admin/api.php');
    }
}

if (!empty($_SESSION['_new_api_token'])) {
    $newTokenPlain = (string) $_SESSION['_new_api_token'];
    unset($_SESSION['_new_api_token']);
}

$tokensStmt = $pdo->prepare(
    'SELECT id, label, last_used_at, expires_at, created_at FROM api_tokens WHERE user_id = :uid ORDER BY created_at DESC'
);
$tokensStmt->execute([':uid' => (int) $admin['id']]);
$tokens = $tokensStmt->fetchAll();

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
$baseUrl = $scheme . '://' . $host . (BASE_URL === '' ? '' : BASE_URL);

$endpoints = [
    ['GET',    '/api/index.php',       'Public', 'API status & directory of all endpoints'],
    ['POST',   '/api/auth.php',        'Public', 'Login with JSON {identifier, password} -> returns Bearer token'],
    ['GET',    '/api/auth.php',        'Bearer', 'Verify current authenticated admin user'],
    ['DELETE', '/api/auth.php',        'Bearer', 'Logout and revoke current Bearer token'],
    ['GET',    '/api/profile.php',     'Public', 'Get profile settings, visible socials & live DB counts'],
    ['PUT',    '/api/profile.php',     'Bearer', 'Update profile, bio, availability, theme & accent color'],
    ['GET',    '/api/socials.php',     'Public', 'List social links (?id= optional)'],
    ['POST',   '/api/socials.php',     'Bearer', 'Create a social link'],
    ['PUT',    '/api/socials.php?id=', 'Bearer', 'Update a social link'],
    ['DELETE', '/api/socials.php?id=', 'Bearer', 'Delete a social link'],
    ['GET',    '/api/projects.php',    'Public', 'List projects (?id=, ?slug=, ?category=)'],
    ['POST',   '/api/projects.php',    'Bearer', 'Create a project (JSON or multipart with thumbnail_file)'],
    ['PUT',    '/api/projects.php?id=','Bearer', 'Update a project'],
    ['DELETE', '/api/projects.php?id=','Bearer', 'Delete a project and cleanup uploaded thumbnail'],
    ['GET',    '/api/skills.php',      'Public', 'List skills (?id=, ?category=)'],
    ['POST',   '/api/skills.php',      'Bearer', 'Create a skill'],
    ['PUT',    '/api/skills.php?id=',  'Bearer', 'Update a skill'],
    ['DELETE', '/api/skills.php?id=',  'Bearer', 'Delete a skill'],
    ['GET',    '/api/experience.php',  'Public', 'List timeline entries (?id=, ?type=education|leadership|experience)'],
    ['POST',   '/api/experience.php',  'Bearer', 'Create a timeline entry'],
    ['PUT',    '/api/experience.php?id=','Bearer','Update a timeline entry'],
    ['DELETE', '/api/experience.php?id=','Bearer','Delete a timeline entry'],
    ['POST',   '/api/messages.php',    'Public', 'Submit a new contact message to MySQL inbox'],
    ['GET',    '/api/messages.php',    'Bearer', 'List inbox messages (?filter=unread, ?id=)'],
    ['PATCH',  '/api/messages.php?id=','Bearer', 'Toggle message is_read (or {"mark_all_read": true})'],
    ['DELETE', '/api/messages.php?id=','Bearer', 'Delete a contact message'],
];

render_admin_header('System API & Postman', 'api');
?>

<div class="admin-card">
  <div class="admin-card-head">
    <h2 class="admin-card-title">Postman Connection &amp; Collection Import</h2>
    <a class="btn btn-primary btn-sm" href="<?= e(url('postman/Portfolio_API.postman_collection.json')) ?>" download="Portfolio_API.postman_collection.json">
      <?= svg_icon('download', 'icon-sm') ?>
      <span>Download Postman Collection (.json)</span>
    </a>
  </div>

  <p class="help-text" style="margin-top:0; font-size:0.92rem;">
    Every form inside this CMS communicates directly with the same vanilla PHP REST API endpoints below via <code>fetch()</code>.
    Import the Postman Collection JSON above, set the collection variable <code>base_url</code> to the URL below, and run <strong>Auth &rarr; Login</strong> (or paste a Bearer token generated below) to test every CRUD endpoint in Postman.
  </p>

  <div class="form-group" style="margin-bottom:0;">
    <label for="apiBaseUrlField">Base URL for Postman (<code>{{base_url}}</code>)</label>
    <div class="code-copy-row">
      <input class="form-control" type="text" id="apiBaseUrlField" readonly value="<?= e($baseUrl) ?>">
      <button type="button" class="btn btn-secondary btn-sm" data-copy-target="apiBaseUrlField">Copy URL</button>
    </div>
  </div>
</div>

<!-- Bearer Token Generator -->
<div class="admin-card">
  <div class="admin-card-head">
    <h2 class="admin-card-title">Postman Bearer Tokens</h2>
  </div>

  <?php if ($newTokenPlain !== null): ?>
    <div class="alert alert-success">
      <strong>New Token Created!</strong> Copy and paste this into Postman's <code>{{token}}</code> variable (or <code>Authorization: Bearer &lt;token&gt;</code> header):
      <div class="code-copy-row" style="margin-top:0.6rem;">
        <input class="form-control" type="text" id="freshBearerToken" readonly value="<?= e($newTokenPlain) ?>">
        <button type="button" class="btn btn-primary btn-sm" data-copy-target="freshBearerToken">Copy Token</button>
      </div>
    </div>
  <?php endif; ?>

  <form method="POST" action="<?= e(url('admin/api.php')) ?>" style="margin-bottom:1.35rem;">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="generate_token">
    <div class="form-grid" style="align-items:end;">
      <div class="form-group" style="margin-bottom:0;">
        <label for="tok_label">Token Label</label>
        <input class="form-control" type="text" id="tok_label" name="label" maxlength="100" value="Postman Grading Client" required>
      </div>
      <div style="display:flex; flex-wrap:wrap; gap:0.65rem; align-items:end;">
        <div class="form-group" style="margin-bottom:0; max-width:130px; flex:1 1 110px;">
          <label for="tok_days">Valid (days)</label>
          <input class="form-control" type="number" id="tok_days" name="days_valid" min="1" max="365" value="30">
        </div>
        <button type="submit" class="btn btn-primary btn-sm">
          <?= svg_icon('plus', 'icon-sm') ?>
          <span>Generate Token</span>
        </button>
      </div>
    </div>
  </form>

  <?php if (empty($tokens)): ?>
    <p class="help-text">No active Bearer tokens yet. Generate one above or call <code>POST /api/auth.php</code> from Postman.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="admin-table mobile-cards">
        <thead>
          <tr>
            <th>Label</th>
            <th>Created</th>
            <th>Last Used</th>
            <th>Expires</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($tokens as $tok): ?>
            <tr>
              <td class="cell-primary" data-label="Label"><strong><?= e((string) $tok['label']) ?></strong></td>
              <td class="help-text" data-label="Created"><?= e(format_date((string) $tok['created_at'])) ?></td>
              <td class="help-text" data-label="Last Used"><?= $tok['last_used_at'] ? e(format_date((string) $tok['last_used_at'])) : 'Never' ?></td>
              <td class="help-text" data-label="Expires"><?= $tok['expires_at'] ? e(format_date((string) $tok['expires_at'])) : 'Never' ?></td>
              <td class="cell-actions" data-label="Action">
                <form method="POST" action="<?= e(url('admin/api.php')) ?>" data-confirm="Revoke API token '<?= e((string) $tok['label']) ?>'?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="revoke_token">
                  <input type="hidden" name="token_id" value="<?= (int) $tok['id'] ?>">
                  <button type="submit" class="btn btn-danger btn-sm">Revoke</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<!-- REST Endpoint Directory -->
<div class="admin-card">
  <div class="admin-card-head">
    <h2 class="admin-card-title">REST API Endpoint Reference</h2>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('api/index.php')) ?>" target="_blank">
      <?= svg_icon('external', 'icon-sm') ?>
      <span>Open /api/index.php</span>
    </a>
  </div>

  <div class="table-wrap">
    <table class="admin-table mobile-cards">
      <thead>
        <tr>
          <th>Method</th>
          <th>Endpoint</th>
          <th>Auth</th>
          <th>Description</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($endpoints as [$m, $ep, $authType, $desc]): ?>
          <tr>
            <td data-label="Method"><span class="http-badge http-<?= e(strtolower($m)) ?>"><?= e($m) ?></span></td>
            <td data-label="Endpoint"><code><?= e($ep) ?></code></td>
            <td data-label="Auth">
              <?php if ($authType === 'Public'): ?>
                <span class="badge badge-soft">Public</span>
              <?php else: ?>
                <span class="badge badge-accent">Bearer / Admin</span>
              <?php endif; ?>
            </td>
            <td class="help-text" data-label="Description"><?= e($desc) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php render_admin_footer(); ?>
