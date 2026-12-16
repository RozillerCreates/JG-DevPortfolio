<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$method = api_method();
$pdo = db();

if ($method === 'GET') {
    $id = api_id_param();
    if ($id > 0) {
        $stmt = $pdo->prepare('SELECT * FROM skills WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            api_error('Skill not found.', 404);
        }
        api_ok($row, 'Skill retrieved.');
    }

    $category = trim((string) ($_GET['category'] ?? ''));
    if ($category !== '') {
        $stmt = $pdo->prepare('SELECT * FROM skills WHERE category = :c ORDER BY sort_order ASC, proficiency DESC');
        $stmt->execute([':c' => $category]);
        api_ok($stmt->fetchAll(), 'Filtered skills retrieved.');
    }

    $rows = $pdo->query('SELECT * FROM skills ORDER BY category ASC, sort_order ASC, proficiency DESC')->fetchAll();
    api_ok($rows, 'Skills retrieved.');
}

if ($method === 'POST') {
    api_require_admin();
    $input = api_input();

    $name = trim((string) ($input['name'] ?? ''));
    $category = trim((string) ($input['category'] ?? ''));
    $proficiency = max(0, min(100, (int) ($input['proficiency'] ?? 80)));
    $levelLabel = trim((string) ($input['level_label'] ?? 'Proficient'));
    $sortOrder = (int) ($input['sort_order'] ?? 0);

    if ($name === '' || $category === '') {
        api_error('name and category are required.', 422);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO skills (name, category, proficiency, level_label, sort_order) VALUES (:n, :c, :p, :l, :s)'
    );
    $stmt->execute([
        ':n' => $name, ':c' => $category, ':p' => $proficiency,
        ':l' => $levelLabel !== '' ? $levelLabel : 'Proficient', ':s' => $sortOrder,
    ]);

    $newId = (int) $pdo->lastInsertId();
    $created = $pdo->query("SELECT * FROM skills WHERE id = {$newId}")->fetch();
    api_ok($created, 'Skill created.', 201);
}

if (in_array($method, ['PUT', 'PATCH'], true)) {
    api_require_admin();
    $input = api_input();
    $id = api_id_param($input);
    if ($id <= 0) {
        api_error('A valid skill id is required (?id=...).', 400);
    }

    $stmt = $pdo->prepare('SELECT * FROM skills WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $existing = $stmt->fetch();
    if (!$existing) {
        api_error('Skill not found.', 404);
    }

    $name = array_key_exists('name', $input) ? trim((string) $input['name']) : (string) $existing['name'];
    $category = array_key_exists('category', $input) ? trim((string) $input['category']) : (string) $existing['category'];
    $proficiency = array_key_exists('proficiency', $input) ? max(0, min(100, (int) $input['proficiency'])) : (int) $existing['proficiency'];
    $levelLabel = array_key_exists('level_label', $input) ? trim((string) $input['level_label']) : (string) $existing['level_label'];
    $sortOrder = array_key_exists('sort_order', $input) ? (int) $input['sort_order'] : (int) $existing['sort_order'];

    if ($name === '' || $category === '') {
        api_error('name and category are required.', 422);
    }

    $upd = $pdo->prepare(
        'UPDATE skills SET name = :n, category = :c, proficiency = :p, level_label = :l, sort_order = :s WHERE id = :id'
    );
    $upd->execute([
        ':n' => $name, ':c' => $category, ':p' => $proficiency,
        ':l' => $levelLabel !== '' ? $levelLabel : 'Proficient', ':s' => $sortOrder, ':id' => $id,
    ]);

    $updated = $pdo->query("SELECT * FROM skills WHERE id = {$id}")->fetch();
    api_ok($updated, 'Skill updated.');
}

if ($method === 'DELETE') {
    api_require_admin();
    $input = api_input();
    $id = api_id_param($input);
    if ($id <= 0) {
        api_error('A valid skill id is required (?id=...).', 400);
    }

    $del = $pdo->prepare('DELETE FROM skills WHERE id = :id');
    $del->execute([':id' => $id]);
    if ($del->rowCount() === 0) {
        api_error('Skill not found.', 404);
    }

    api_ok(['deleted_id' => $id], 'Skill deleted.');
}

api_error('Method not allowed.', 405);
