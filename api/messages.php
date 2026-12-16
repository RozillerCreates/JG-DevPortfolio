<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$method = api_method();
$pdo = db();
$allowedPreferred = ['Email', 'Phone / SMS', 'Facebook / Messenger', 'Any'];

// Public endpoint: submit a contact message via Postman or CMS/web form
if ($method === 'POST') {
    $input = api_input();
    $firstName = trim((string) ($input['first_name'] ?? ''));
    $middleName = trim((string) ($input['middle_name'] ?? ''));
    $lastName = trim((string) ($input['last_name'] ?? ''));
    $legacyName = trim((string) ($input['sender_name'] ?? ''));

    // Graceful fallback if an external caller only sends sender_name
    if ($firstName === '' && $lastName === '' && $legacyName !== '') {
        $parts = preg_split('/\s+/', $legacyName) ?: [$legacyName];
        $firstName = (string) array_shift($parts);
        $lastName = count($parts) > 0 ? (string) array_pop($parts) : $firstName;
        $middleName = count($parts) > 0 ? implode(' ', $parts) : '';
    }

    $email = trim((string) ($input['sender_email'] ?? ''));
    $phone = trim((string) ($input['sender_phone'] ?? ''));
    $company = trim((string) ($input['sender_company'] ?? ''));
    $social = trim((string) ($input['sender_social'] ?? ''));
    $preferred = trim((string) ($input['preferred_contact'] ?? 'Email'));
    if (!in_array($preferred, $allowedPreferred, true)) {
        $preferred = 'Email';
    }
    $subject = trim((string) ($input['subject'] ?? ''));
    $body = trim((string) ($input['body'] ?? ''));

    if ($firstName === '' || mb_strlen($firstName) > 60) {
        api_error('first_name is required (max 60 chars).', 422);
    }
    if ($middleName !== '' && mb_strlen($middleName) > 60) {
        api_error('middle_name must be 60 chars or fewer.', 422);
    }
    if ($lastName === '' || mb_strlen($lastName) > 60) {
        api_error('last_name is required (max 60 chars).', 422);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
        api_error('A valid sender_email is required.', 422);
    }
    if ($phone !== '' && mb_strlen($phone) > 40) {
        api_error('sender_phone must be 40 chars or fewer.', 422);
    }
    if (mb_strlen($company) > 120) {
        api_error('sender_company must be 120 chars or fewer.', 422);
    }
    if (mb_strlen($social) > 255) {
        api_error('sender_social must be 255 chars or fewer.', 422);
    }
    if ($subject === '' || mb_strlen($subject) > 180) {
        api_error('subject is required (max 180 chars).', 422);
    }
    if ($body === '' || mb_strlen($body) < 5 || mb_strlen($body) > 4000) {
        api_error('body must be between 5 and 4000 characters.', 422);
    }

    $fullName = trim(preg_replace('/\s+/', ' ', $firstName . ' ' . $middleName . ' ' . $lastName) ?? '');
    $ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);

    $stmt = $pdo->prepare(
        'INSERT INTO messages
         (first_name, middle_name, last_name, sender_name, sender_email, sender_phone, sender_company, sender_social, preferred_contact, subject, body, ip_address)
         VALUES (:fn, :mn, :ln, :name, :email, :phone, :company, :social, :pref, :subject, :body, :ip)'
    );
    $stmt->execute([
        ':fn'      => $firstName,
        ':mn'      => $middleName !== '' ? $middleName : null,
        ':ln'      => $lastName,
        ':name'    => $fullName,
        ':email'   => $email,
        ':phone'   => $phone !== '' ? $phone : null,
        ':company' => $company !== '' ? $company : null,
        ':social'  => $social !== '' ? $social : null,
        ':pref'    => $preferred,
        ':subject' => $subject,
        ':body'    => $body,
        ':ip'      => $ip,
    ]);

    $newId = (int) $pdo->lastInsertId();
    $created = $pdo->query("SELECT * FROM messages WHERE id = {$newId}")->fetch();
    api_ok($created, 'Message submitted to inbox.', 201);
}

// All read / update / delete inbox actions require Admin auth
if ($method === 'GET') {
    api_require_admin();
    $id = api_id_param();
    if ($id > 0) {
        $stmt = $pdo->prepare('SELECT * FROM messages WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            api_error('Message not found.', 404);
        }
        api_ok($row, 'Message retrieved.');
    }

    $filter = (string) ($_GET['filter'] ?? 'all');
    $where = $filter === 'unread' ? 'WHERE is_read = 0' : '';
    $rows = $pdo->query("SELECT * FROM messages {$where} ORDER BY is_read ASC, created_at DESC")->fetchAll();
    $unreadCount = (int) $pdo->query('SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn();

    api_ok([
        'unread_count' => $unreadCount,
        'total_count'  => count($rows),
        'messages'     => $rows,
    ], 'Inbox retrieved.');
}

if (in_array($method, ['PATCH', 'PUT'], true)) {
    api_require_admin();
    $input = api_input();

    if (!empty($input['mark_all_read'])) {
        $pdo->exec('UPDATE messages SET is_read = 1 WHERE is_read = 0');
        api_ok(['marked_all_read' => true], 'All messages marked as read.');
    }

    $id = api_id_param($input);
    if ($id <= 0) {
        api_error('A valid message id is required (?id=...), or pass {"mark_all_read": true}.', 400);
    }

    $stmt = $pdo->prepare('SELECT * FROM messages WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $existing = $stmt->fetch();
    if (!$existing) {
        api_error('Message not found.', 404);
    }

    $firstName = array_key_exists('first_name', $input) ? trim((string) $input['first_name']) : (string) $existing['first_name'];
    $middleName = array_key_exists('middle_name', $input) ? trim((string) $input['middle_name']) : (string) ($existing['middle_name'] ?? '');
    $lastName = array_key_exists('last_name', $input) ? trim((string) $input['last_name']) : (string) $existing['last_name'];
    $email = array_key_exists('sender_email', $input) ? trim((string) $input['sender_email']) : (string) $existing['sender_email'];
    $phone = array_key_exists('sender_phone', $input) ? trim((string) $input['sender_phone']) : (string) ($existing['sender_phone'] ?? '');
    $company = array_key_exists('sender_company', $input) ? trim((string) $input['sender_company']) : (string) ($existing['sender_company'] ?? '');
    $social = array_key_exists('sender_social', $input) ? trim((string) $input['sender_social']) : (string) ($existing['sender_social'] ?? '');
    $preferred = array_key_exists('preferred_contact', $input) ? trim((string) $input['preferred_contact']) : (string) $existing['preferred_contact'];
    if (!in_array($preferred, $allowedPreferred, true)) {
        $preferred = (string) $existing['preferred_contact'];
    }
    $subject = array_key_exists('subject', $input) ? trim((string) $input['subject']) : (string) $existing['subject'];
    $body = array_key_exists('body', $input) ? trim((string) $input['body']) : (string) $existing['body'];
    $isRead = array_key_exists('is_read', $input) ? (int) filter_var($input['is_read'], FILTER_VALIDATE_BOOLEAN) : (int) $existing['is_read'];

    if ($firstName === '' || $lastName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $subject === '' || $body === '') {
        api_error('first_name, last_name, valid sender_email, subject, and body cannot be empty.', 422);
    }

    $fullName = trim(preg_replace('/\s+/', ' ', $firstName . ' ' . $middleName . ' ' . $lastName) ?? '');

    $upd = $pdo->prepare(
        'UPDATE messages
         SET first_name = :fn, middle_name = :mn, last_name = :ln, sender_name = :name,
             sender_email = :email, sender_phone = :phone, sender_company = :company,
             sender_social = :social, preferred_contact = :pref,
             subject = :subject, body = :body, is_read = :r
         WHERE id = :id'
    );
    $upd->execute([
        ':fn'      => $firstName,
        ':mn'      => $middleName !== '' ? $middleName : null,
        ':ln'      => $lastName,
        ':name'    => $fullName,
        ':email'   => $email,
        ':phone'   => $phone !== '' ? $phone : null,
        ':company' => $company !== '' ? $company : null,
        ':social'  => $social !== '' ? $social : null,
        ':pref'    => $preferred,
        ':subject' => $subject,
        ':body'    => $body,
        ':r'       => $isRead,
        ':id'      => $id,
    ]);

    $updated = $pdo->query("SELECT * FROM messages WHERE id = {$id}")->fetch();
    api_ok($updated, 'Message updated.');
}

if ($method === 'DELETE') {
    api_require_admin();
    $input = api_input();
    $id = api_id_param($input);
    if ($id <= 0) {
        api_error('A valid message id is required (?id=...).', 400);
    }

    $del = $pdo->prepare('DELETE FROM messages WHERE id = :id');
    $del->execute([':id' => $id]);
    if ($del->rowCount() === 0) {
        api_error('Message not found.', 404);
    }

    api_ok(['deleted_id' => $id], 'Message deleted.');
}

api_error('Method not allowed.', 405);
