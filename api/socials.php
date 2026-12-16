<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$method = api_method();
$pdo = db();
$allowedIcons = ['github', 'facebook', 'linkedin', 'mail', 'globe', 'code', 'link'];

if ($method === 'GET') {
    $id = api_id_param();
    $isAdmin = api_current_user() !== null;

    if ($id > 0) {
        $sql = $isAdmin
            ? 'SELECT * FROM social_links WHERE id = :id LIMIT 1'
            : 'SELECT * FROM social_links WHERE id = :id AND is_visible = 1 LIMIT 1';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            api_error('Social link not found.', 404);
        }
        api_ok($row, 'Social link retrieved.');
    }

    $rows = get_social_links(!$isAdmin);
    api_ok($rows, 'Social links retrieved.');
}

if ($method === 'POST') {
    api_require_admin();
    $input = api_input();

    $platform = trim((string) ($input['platform'] ?? ''));
    $label = trim((string) ($input['label'] ?? ''));
    $urlVal = sanitize_url((string) ($input['url'] ?? ''));
    $iconKey = trim((string) ($input['icon_key'] ?? 'link'));
    if (!in_array($iconKey, $allowedIcons, true)) {
        $iconKey = 'link';
    }
    $sortOrder = (int) ($input['sort_order'] ?? 0);
    $isVisible = array_key_exists('is_visible', $input) ? (int) filter_var($input['is_visible'], FILTER_VALIDATE_BOOLEAN) : 1;

    if ($platform === '' || $label === '' || $urlVal === null) {
        api_error('platform, label, and a valid url (https:// or mailto:) are required.', 422);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO social_links (platform, label, url, icon_key, sort_order, is_visible)
         VALUES (:p, :l, :u, :i, :s, :v)'
    );
    $stmt->execute([':p' => $platform, ':l' => $label, ':u' => $urlVal, ':i' => $iconKey, ':s' => $sortOrder, ':v' => $isVisible]);

    $newId = (int) $pdo->lastInsertId();
    $created = $pdo->query("SELECT * FROM social_links WHERE id = {$newId}")->fetch();
    api_ok($created, 'Social link created.', 201);
}

if (in_array($method, ['PUT', 'PATCH'], true)) {
    api_require_admin();
    $input = api_input();
    $id = api_id_param($input);
    if ($id <= 0) {
        api_error('A valid social link id is required (?id=...).', 400);
    }

    $stmt = $pdo->prepare('SELECT * FROM social_links WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $existing = $stmt->fetch();
    if (!$existing) {
        api_error('Social link not found.', 404);
    }

    $platform = array_key_exists('platform', $input) ? trim((string) $input['platform']) : (string) $existing['platform'];
    $label = array_key_exists('label', $input) ? trim((string) $input['label']) : (string) $existing['label'];
    $urlVal = array_key_exists('url', $input) ? sanitize_url((string) $input['url']) : (string) $existing['url'];
    $iconKey = array_key_exists('icon_key', $input) ? trim((string) $input['icon_key']) : (string) $existing['icon_key'];
    if (!in_array($iconKey, $allowedIcons, true)) {
        $iconKey = (string) $existing['icon_key'];
    }
    $sortOrder = array_key_exists('sort_order', $input) ? (int) $input['sort_order'] : (int) $existing['sort_order'];
    $isVisible = array_key_exists('is_visible', $input)
        ? (int) filter_var($input['is_visible'], FILTER_VALIDATE_BOOLEAN)
        : (int) $existing['is_visible'];

    if ($platform === '' || $label === '' || $urlVal === null) {
        api_error('platform, label, and a valid url are required.', 422);
    }

    $upd = $pdo->prepare(
        'UPDATE social_links SET platform = :p, label = :l, url = :u, icon_key = :i, sort_order = :s, is_visible = :v WHERE id = :id'
    );
    $upd->execute([':p' => $platform, ':l' => $label, ':u' => $urlVal, ':i' => $iconKey, ':s' => $sortOrder, ':v' => $isVisible, ':id' => $id]);

    $updated = $pdo->query("SELECT * FROM social_links WHERE id = {$id}")->fetch();
    api_ok($updated, 'Social link updated.');
}

if ($method === 'DELETE') {
    api_require_admin();
    $input = api_input();
    $id = api_id_param($input);
    if ($id <= 0) {
        api_error('A valid social link id is required (?id=...).', 400);
    }

    $del = $pdo->prepare('DELETE FROM social_links WHERE id = :id');
    $del->execute([':id' => $id]);
    if ($del->rowCount() === 0) {
        api_error('Social link not found.', 404);
    }

    api_ok(['deleted_id' => $id], 'Social link deleted.');
}

api_error('Method not allowed.', 405);
