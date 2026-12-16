<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';
require_once dirname(__DIR__) . '/includes/upload.php';

$method = api_method();
$pdo = db();
$validTypes = ['experience', 'education', 'leadership'];

if ($method === 'GET') {
    $id = api_id_param();
    if ($id > 0) {
        $stmt = $pdo->prepare('SELECT * FROM experiences WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            api_error('Timeline entry not found.', 404);
        }
        api_ok($row, 'Timeline entry retrieved.');
    }

    $type = trim((string) ($_GET['type'] ?? ''));
    if ($type !== '' && in_array($type, $validTypes, true)) {
        $stmt = $pdo->prepare('SELECT * FROM experiences WHERE entry_type = :t ORDER BY sort_order ASC, id DESC');
        $stmt->execute([':t' => $type]);
        api_ok($stmt->fetchAll(), 'Filtered timeline entries retrieved.');
    }

    $rows = $pdo->query('SELECT * FROM experiences ORDER BY sort_order ASC, id DESC')->fetchAll();
    api_ok($rows, 'Timeline entries retrieved.');
}

if ($method === 'POST') {
    api_require_admin();
    $input = api_input();

    $entryType = (string) ($input['entry_type'] ?? 'experience');
    if (!in_array($entryType, $validTypes, true)) {
        $entryType = 'experience';
    }
    $roleTitle = trim((string) ($input['role_title'] ?? ''));
    $organization = trim((string) ($input['organization'] ?? ''));
    $location = trim((string) ($input['location'] ?? ''));
    $startDate = trim((string) ($input['start_date'] ?? ''));
    $endDate = trim((string) ($input['end_date'] ?? 'Present'));
    $description = trim((string) ($input['description'] ?? ''));
    $sortOrder = (int) ($input['sort_order'] ?? 0);

    if ($roleTitle === '' || $organization === '' || $startDate === '' || $description === '') {
        api_error('role_title, organization, start_date, and description are required.', 422);
    }

    $logoPath = null;
    if (!empty($_FILES['logo_file']) && (int) ($_FILES['logo_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $up = handle_image_upload($_FILES['logo_file'], 'experience');
        if (!$up['ok']) {
            api_error((string) $up['error'], 422);
        }
        $logoPath = $up['path'];
    } elseif (!empty($input['logo_url'])) {
        $logoPath = sanitize_url((string) $input['logo_url']);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO experiences (entry_type, role_title, organization, location, logo_path, start_date, end_date, description, sort_order)
         VALUES (:type, :role, :org, :loc, :logo, :sd, :ed, :desc, :sort)'
    );
    $stmt->execute([
        ':type' => $entryType, ':role' => $roleTitle, ':org' => $organization, ':loc' => $location,
        ':logo' => $logoPath, ':sd' => $startDate, ':ed' => $endDate !== '' ? $endDate : 'Present',
        ':desc' => $description, ':sort' => $sortOrder,
    ]);

    $newId = (int) $pdo->lastInsertId();
    $created = $pdo->query("SELECT * FROM experiences WHERE id = {$newId}")->fetch();
    api_ok($created, 'Timeline entry created.', 201);
}

if (in_array($method, ['PUT', 'PATCH'], true)) {
    api_require_admin();
    $input = api_input();
    $id = api_id_param($input);
    if ($id <= 0) {
        api_error('A valid experience id is required (?id=...).', 400);
    }

    $s = $pdo->prepare('SELECT * FROM experiences WHERE id = :id LIMIT 1');
    $s->execute([':id' => $id]);
    $existing = $s->fetch();
    if (!$existing) {
        api_error('Timeline entry not found.', 404);
    }

    $entryType = array_key_exists('entry_type', $input) ? (string) $input['entry_type'] : (string) $existing['entry_type'];
    if (!in_array($entryType, $validTypes, true)) {
        $entryType = (string) $existing['entry_type'];
    }
    $roleTitle = array_key_exists('role_title', $input) ? trim((string) $input['role_title']) : (string) $existing['role_title'];
    $organization = array_key_exists('organization', $input) ? trim((string) $input['organization']) : (string) $existing['organization'];
    $location = array_key_exists('location', $input) ? trim((string) $input['location']) : (string) ($existing['location'] ?? '');
    $startDate = array_key_exists('start_date', $input) ? trim((string) $input['start_date']) : (string) $existing['start_date'];
    $endDate = array_key_exists('end_date', $input) ? trim((string) $input['end_date']) : (string) $existing['end_date'];
    $description = array_key_exists('description', $input) ? trim((string) $input['description']) : (string) $existing['description'];
    $sortOrder = array_key_exists('sort_order', $input) ? (int) $input['sort_order'] : (int) $existing['sort_order'];

    if ($roleTitle === '' || $organization === '' || $startDate === '' || $description === '') {
        api_error('role_title, organization, start_date, and description cannot be empty.', 422);
    }

    $logoPath = $existing['logo_path'] ?? null;
    if (!empty($input['remove_logo'])) {
        delete_local_upload($logoPath);
        $logoPath = null;
    } elseif (!empty($_FILES['logo_file']) && (int) ($_FILES['logo_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $up = handle_image_upload($_FILES['logo_file'], 'experience');
        if (!$up['ok']) {
            api_error((string) $up['error'], 422);
        }
        delete_local_upload($logoPath);
        $logoPath = $up['path'];
    } elseif (!empty($input['logo_url'])) {
        $safeLogo = sanitize_url((string) $input['logo_url']);
        if ($safeLogo !== null) {
            delete_local_upload($logoPath);
            $logoPath = $safeLogo;
        }
    }

    $upd = $pdo->prepare(
        'UPDATE experiences
         SET entry_type = :type, role_title = :role, organization = :org, location = :loc,
             logo_path = :logo, start_date = :sd, end_date = :ed, description = :desc, sort_order = :sort
         WHERE id = :id'
    );
    $upd->execute([
        ':type' => $entryType, ':role' => $roleTitle, ':org' => $organization, ':loc' => $location,
        ':logo' => $logoPath, ':sd' => $startDate, ':ed' => $endDate !== '' ? $endDate : 'Present',
        ':desc' => $description, ':sort' => $sortOrder, ':id' => $id,
    ]);

    $updated = $pdo->query("SELECT * FROM experiences WHERE id = {$id}")->fetch();
    api_ok($updated, 'Timeline entry updated.');
}

if ($method === 'DELETE') {
    api_require_admin();
    $input = api_input();
    $id = api_id_param($input);
    if ($id <= 0) {
        api_error('A valid experience id is required (?id=...).', 400);
    }

    $del = $pdo->prepare('DELETE FROM experiences WHERE id = :id');
    $del->execute([':id' => $id]);
    if ($del->rowCount() === 0) {
        api_error('Timeline entry not found.', 404);
    }

    api_ok(['deleted_id' => $id], 'Timeline entry deleted.');
}

api_error('Method not allowed.', 405);
