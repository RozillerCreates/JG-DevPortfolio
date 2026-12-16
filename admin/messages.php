<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/admin_layout.php';
require_admin();

$pdo = db();
$allowedPreferred = ['Email', 'Phone / SMS', 'Facebook / Messenger', 'Any'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save_message') {
        $id = (int) ($_POST['message_id'] ?? 0);
        $firstName = trim((string) ($_POST['first_name'] ?? ''));
        $middleName = trim((string) ($_POST['middle_name'] ?? ''));
        $lastName = trim((string) ($_POST['last_name'] ?? ''));
        $email = trim((string) ($_POST['sender_email'] ?? ''));
        $phone = trim((string) ($_POST['sender_phone'] ?? ''));
        $company = trim((string) ($_POST['sender_company'] ?? ''));
        $social = trim((string) ($_POST['sender_social'] ?? ''));
        $preferred = trim((string) ($_POST['preferred_contact'] ?? 'Email'));
        if (!in_array($preferred, $allowedPreferred, true)) {
            $preferred = 'Email';
        }
        $subject = trim((string) ($_POST['subject'] ?? ''));
        $body = trim((string) ($_POST['body'] ?? ''));

        if ($firstName === '' || $lastName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $subject === '' || $body === '') {
            set_flash('error', 'First name, last name, valid email, subject, and message are required.');
            redirect('admin/messages.php' . ($id > 0 ? '?edit=' . $id : '?new=1'));
        }

        $fullName = trim(preg_replace('/\s+/', ' ', $firstName . ' ' . $middleName . ' ' . $lastName) ?? '');

        if ($id > 0) {
            $stmt = $pdo->prepare(
                'UPDATE messages
                 SET first_name = :fn, middle_name = :mn, last_name = :ln, sender_name = :name,
                     sender_email = :email, sender_phone = :phone, sender_company = :company,
                     sender_social = :social, preferred_contact = :pref, subject = :subject, body = :body
                 WHERE id = :id'
            );
            $stmt->execute([
                ':fn' => $firstName, ':mn' => $middleName !== '' ? $middleName : null, ':ln' => $lastName,
                ':name' => $fullName, ':email' => $email, ':phone' => $phone !== '' ? $phone : null,
                ':company' => $company !== '' ? $company : null, ':social' => $social !== '' ? $social : null,
                ':pref' => $preferred, ':subject' => $subject, ':body' => $body, ':id' => $id,
            ]);
            set_flash('success', 'Contact inquiry updated.');
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO messages
                 (first_name, middle_name, last_name, sender_name, sender_email, sender_phone, sender_company, sender_social, preferred_contact, subject, body, ip_address)
                 VALUES (:fn, :mn, :ln, :name, :email, :phone, :company, :social, :pref, :subject, :body, :ip)'
            );
            $stmt->execute([
                ':fn' => $firstName, ':mn' => $middleName !== '' ? $middleName : null, ':ln' => $lastName,
                ':name' => $fullName, ':email' => $email, ':phone' => $phone !== '' ? $phone : null,
                ':company' => $company !== '' ? $company : null, ':social' => $social !== '' ? $social : null,
                ':pref' => $preferred, ':subject' => $subject, ':body' => $body,
                ':ip' => substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
            ]);
            set_flash('success', 'Contact inquiry saved to inbox.');
        }
        redirect('admin/messages.php');
    }

    if ($action === 'toggle_read') {
        $id = (int) ($_POST['message_id'] ?? 0);
        $nextVal = (int) ($_POST['is_read'] ?? 1) === 1 ? 1 : 0;
        if ($id > 0) {
            $stmt = $pdo->prepare('UPDATE messages SET is_read = :r WHERE id = :id');
            $stmt->execute([':r' => $nextVal, ':id' => $id]);
            set_flash('success', $nextVal === 1 ? 'Message marked as read.' : 'Message marked as unread.');
        }
        redirect('admin/messages.php' . (!empty($_GET['filter']) ? '?filter=' . urlencode((string) $_GET['filter']) : ''));
    }

    if ($action === 'mark_all_read') {
        $pdo->exec('UPDATE messages SET is_read = 1 WHERE is_read = 0');
        set_flash('success', 'All messages marked as read.');
        redirect('admin/messages.php');
    }

    if ($action === 'delete_message') {
        $id = (int) ($_POST['message_id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare('DELETE FROM messages WHERE id = :id');
            $stmt->execute([':id' => $id]);
            set_flash('success', 'Message deleted.');
        }
        redirect('admin/messages.php');
    }
}

$filter = (string) ($_GET['filter'] ?? 'all');
$where = $filter === 'unread' ? 'WHERE is_read = 0' : '';
$messages = $pdo->query("SELECT * FROM messages {$where} ORDER BY is_read ASC, created_at DESC")->fetchAll();
$unreadTotal = (int) $pdo->query('SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn();
$allTotal = (int) $pdo->query('SELECT COUNT(*) FROM messages')->fetchColumn();

$editMsg = null;
$showForm = isset($_GET['new']);
if (isset($_GET['edit'])) {
    $eid = (int) $_GET['edit'];
    $s = $pdo->prepare('SELECT * FROM messages WHERE id = :id LIMIT 1');
    $s->execute([':id' => $eid]);
    $editMsg = $s->fetch() ?: null;
    if ($editMsg) {
        $showForm = true;
    }
}

render_admin_header('Contact Messages & Senders', 'messages');
?>

<?php if ($showForm): ?>
  <div class="admin-card">
    <div class="admin-card-head">
      <h2 class="admin-card-title"><?= $editMsg ? 'Edit Sender Contact & Inquiry' : 'Log New Contact Inquiry' ?></h2>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/messages.php')) ?>">Cancel</a>
    </div>

    <form method="POST" action="<?= e(url('admin/messages.php')) ?>"
          data-api-endpoint="<?= e(url('api/messages.php' . ($editMsg ? '?id=' . (int) $editMsg['id'] : ''))) ?>"
          data-api-method="<?= $editMsg ? 'PUT' : 'POST' ?>"
          data-api-redirect="<?= e(url('admin/messages.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save_message">
      <input type="hidden" name="message_id" value="<?= (int) ($editMsg['id'] ?? 0) ?>">

      <div class="form-grid-3">
        <div class="form-group">
          <label for="m_first">First Name</label>
          <input class="form-control" type="text" id="m_first" name="first_name" required maxlength="60" value="<?= e((string) ($editMsg['first_name'] ?? '')) ?>" placeholder="Jane">
        </div>
        <div class="form-group">
          <label for="m_middle">Middle Name (Optional)</label>
          <input class="form-control" type="text" id="m_middle" name="middle_name" maxlength="60" value="<?= e((string) ($editMsg['middle_name'] ?? '')) ?>" placeholder="Marie">
        </div>
        <div class="form-group">
          <label for="m_last">Last Name</label>
          <input class="form-control" type="text" id="m_last" name="last_name" required maxlength="60" value="<?= e((string) ($editMsg['last_name'] ?? '')) ?>" placeholder="Doe">
        </div>
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label for="m_email">Email Address</label>
          <input class="form-control" type="email" id="m_email" name="sender_email" required maxlength="150" value="<?= e((string) ($editMsg['sender_email'] ?? '')) ?>" placeholder="jane@example.com">
        </div>
        <div class="form-group">
          <label for="m_phone">Phone / Mobile Number</label>
          <input class="form-control" type="tel" id="m_phone" name="sender_phone" maxlength="40" value="<?= e((string) ($editMsg['sender_phone'] ?? '')) ?>" placeholder="+63 912 345 6789">
        </div>
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label for="m_company">Company / Organization (Optional)</label>
          <input class="form-control" type="text" id="m_company" name="sender_company" maxlength="120" value="<?= e((string) ($editMsg['sender_company'] ?? '')) ?>" placeholder="WMSU / Studio / Company">
        </div>
        <div class="form-group">
          <label for="m_pref">Preferred Contact Method</label>
          <select class="form-control" id="m_pref" name="preferred_contact">
            <?php foreach ($allowedPreferred as $pref): ?>
              <option value="<?= e($pref) ?>" <?= ($editMsg['preferred_contact'] ?? 'Email') === $pref ? 'selected' : '' ?>><?= e($pref) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label for="m_social">Social / Website Link (Optional)</label>
          <input class="form-control" type="text" id="m_social" name="sender_social" maxlength="255" value="<?= e((string) ($editMsg['sender_social'] ?? '')) ?>" placeholder="https://facebook.com/... or @handle">
        </div>
        <div class="form-group">
          <label for="m_subject">Subject</label>
          <input class="form-control" type="text" id="m_subject" name="subject" required maxlength="180" value="<?= e((string) ($editMsg['subject'] ?? '')) ?>" placeholder="Project Inquiry">
        </div>
      </div>

      <div class="form-group">
        <label for="m_body">Message</label>
        <textarea class="form-control" id="m_body" name="body" rows="4" required maxlength="4000"><?= e((string) ($editMsg['body'] ?? '')) ?></textarea>
      </div>

      <div style="display:flex; gap:0.6rem;">
        <button type="submit" class="btn btn-primary btn-sm">
          <?= svg_icon('check', 'icon-sm') ?>
          <span><?= $editMsg ? 'Update Contact Inquiry' : 'Save Contact Inquiry' ?></span>
        </button>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/messages.php')) ?>">Cancel</a>
      </div>
    </form>
  </div>
<?php endif; ?>

<div class="admin-card">
  <div class="admin-card-head">
    <div class="filter-bar">
      <a class="filter-btn <?= $filter !== 'unread' ? 'active' : '' ?>" href="<?= e(url('admin/messages.php')) ?>">
        All (<?= $allTotal ?>)
      </a>
      <a class="filter-btn <?= $filter === 'unread' ? 'active' : '' ?>" href="<?= e(url('admin/messages.php?filter=unread')) ?>">
        Unread (<?= $unreadTotal ?>)
      </a>
    </div>

    <div class="row-actions">
      <a class="btn btn-primary btn-sm" href="<?= e(url('admin/messages.php?new=1')) ?>">
        <?= svg_icon('plus', 'icon-sm') ?>
        <span>Log Contact</span>
      </a>
      <?php if ($unreadTotal > 0): ?>
        <form method="POST" action="<?= e(url('admin/messages.php')) ?>"
              data-api-endpoint="<?= e(url('api/messages.php')) ?>"
              data-api-method="PATCH">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="mark_all_read">
          <input type="hidden" name="mark_all_read" value="1">
          <button type="submit" class="btn btn-secondary btn-sm">
            <?= svg_icon('check', 'icon-sm') ?>
            <span>Mark All Read</span>
          </button>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <?php if (empty($messages)): ?>
    <p class="help-text">
      <?= $filter === 'unread' ? 'All caught up! No unread messages.' : 'No messages received yet. Submissions from your public contact form appear here.' ?>
    </p>
  <?php else: ?>
    <?php foreach ($messages as $m): ?>
      <?php
        $isUnread = (int) $m['is_read'] === 0;
        $socialRaw = trim((string) ($m['sender_social'] ?? ''));
        $socialHref = sanitize_url($socialRaw);
      ?>
      <article class="message-item <?= $isUnread ? 'unread' : '' ?>">
        <div class="message-head">
          <div>
            <div style="display:flex; align-items:center; gap:0.5rem; flex-wrap:wrap;">
              <strong style="font-size:1.05rem;"><?= e((string) $m['subject']) ?></strong>
              <?php if ($isUnread): ?>
                <span class="badge badge-accent">Unread</span>
              <?php else: ?>
                <span class="badge badge-soft">Read</span>
              <?php endif; ?>
              <span class="tag">Preferred: <?= e((string) ($m['preferred_contact'] ?: 'Email')) ?></span>
            </div>
            <div class="help-text" style="margin-top:0.25rem;">
              Received <?= e(format_date((string) $m['created_at'])) ?>
            </div>
          </div>
        </div>

        <!-- Structured Sender Name & Contact Details Grid -->
        <div class="contact-meta-grid">
          <div class="contact-meta-box">
            <span class="contact-meta-k">First / Middle / Last Name</span>
            <span class="contact-meta-v">
              <?= e((string) ($m['first_name'] ?: $m['sender_name'])) ?>
              <?php if (!empty($m['middle_name'])): ?>
                &middot; <em><?= e((string) $m['middle_name']) ?></em>
              <?php endif; ?>
              <?php if (!empty($m['last_name'])): ?>
                &middot; <?= e((string) $m['last_name']) ?>
              <?php endif; ?>
            </span>
          </div>

          <div class="contact-meta-box">
            <span class="contact-meta-k">Email</span>
            <span class="contact-meta-v">
              <a class="text-link" href="mailto:<?= e((string) $m['sender_email']) ?>"><?= e((string) $m['sender_email']) ?></a>
            </span>
          </div>

          <div class="contact-meta-box">
            <span class="contact-meta-k">Phone / Mobile</span>
            <span class="contact-meta-v">
              <?php if (!empty($m['sender_phone'])): ?>
                <a class="text-link" href="tel:<?= e(preg_replace('/[^0-9+]/', '', (string) $m['sender_phone']) ?? '') ?>"><?= e((string) $m['sender_phone']) ?></a>
              <?php else: ?>
                <span class="help-text">Not provided</span>
              <?php endif; ?>
            </span>
          </div>

          <div class="contact-meta-box">
            <span class="contact-meta-k">Company / Organization</span>
            <span class="contact-meta-v">
              <?= !empty($m['sender_company']) ? e((string) $m['sender_company']) : '<span class="help-text">Not provided</span>' ?>
            </span>
          </div>

          <div class="contact-meta-box">
            <span class="contact-meta-k">Social / Website</span>
            <span class="contact-meta-v">
              <?php if ($socialHref !== null): ?>
                <a class="text-link" href="<?= e($socialHref) ?>" target="_blank" rel="noopener noreferrer"><?= e($socialRaw) ?></a>
              <?php elseif ($socialRaw !== ''): ?>
                <?= e($socialRaw) ?>
              <?php else: ?>
                <span class="help-text">Not provided</span>
              <?php endif; ?>
            </span>
          </div>
        </div>

        <div class="message-body"><?= e((string) $m['body']) ?></div>

        <div class="row-actions" style="flex-wrap:wrap;">
          <a class="btn btn-primary btn-sm" href="mailto:<?= e((string) $m['sender_email']) ?>?subject=<?= rawurlencode('Re: ' . (string) $m['subject']) ?>">
            <?= svg_icon('mail', 'icon-sm') ?>
            <span>Reply via Email</span>
          </a>

          <a class="btn btn-secondary btn-sm" href="<?= e(url('admin/messages.php?edit=' . (int) $m['id'])) ?>">
            <?= svg_icon('edit', 'icon-sm') ?>
            <span>Edit Contact</span>
          </a>

          <form method="POST" action="<?= e(url('admin/messages.php' . ($filter === 'unread' ? '?filter=unread' : ''))) ?>"
                data-api-endpoint="<?= e(url('api/messages.php?id=' . (int) $m['id'])) ?>"
                data-api-method="PATCH">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="toggle_read">
            <input type="hidden" name="message_id" value="<?= (int) $m['id'] ?>">
            <input type="hidden" name="is_read" value="<?= $isUnread ? '1' : '0' ?>">
            <button type="submit" class="btn btn-ghost btn-sm">
              <?= $isUnread ? 'Mark as Read' : 'Mark as Unread' ?>
            </button>
          </form>

          <form method="POST" action="<?= e(url('admin/messages.php')) ?>"
                data-api-endpoint="<?= e(url('api/messages.php?id=' . (int) $m['id'])) ?>"
                data-api-method="DELETE"
                data-confirm="Delete message from '<?= e((string) $m['sender_name']) ?>'?">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete_message">
            <input type="hidden" name="message_id" value="<?= (int) $m['id'] ?>">
            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
          </form>
        </div>
      </article>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php render_admin_footer(); ?>
