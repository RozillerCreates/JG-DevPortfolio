<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';
require_once dirname(__DIR__) . '/includes/upload.php';
require_once dirname(__DIR__) . '/includes/markdown.php';

$method = api_method();
$pdo = db();
$isAdmin = api_current_user() !== null;

if ($method === 'GET') {
    $id = api_id_param();
    $slug = trim((string) ($_GET['slug'] ?? ''));

    if ($id > 0 || $slug !== '') {
        $cond = $id > 0 ? 'id = :val' : 'slug = :val';
        $pubClause = $isAdmin ? '' : ' AND is_published = 1';
        $stmt = $pdo->prepare("SELECT * FROM projects WHERE {$cond}{$pubClause} LIMIT 1");
        $stmt->execute([':val' => $id > 0 ? $id : $slug]);
        $row = $stmt->fetch();
        if (!$row) {
            api_error('Project not found.', 404);
        }
        $row['thumbnail_url'] = media_url($row['thumbnail_path'] ?? null);
        $row['description_html'] = render_markdown((string) $row['description_md']);
        $row['tags'] = parse_tags((string) $row['tech_stack']);
        api_ok($row, 'Project retrieved.');
    }

    $where = $isAdmin ? [] : ['is_published = 1'];
    $params = [];

    $category = trim((string) ($_GET['category'] ?? ''));
    if ($category !== '') {
        $where[] = 'category = :cat';
        $params[':cat'] = $category;
    }

    $sql = 'SELECT * FROM projects'
        . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
        . ' ORDER BY is_featured DESC, sort_order ASC, created_at DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    foreach ($rows as &$r) {
        $r['thumbnail_url'] = media_url($r['thumbnail_path'] ?? null);
        $r['tags'] = parse_tags((string) $r['tech_stack']);
    }
    unset($r);

    api_ok($rows, 'Projects retrieved.');
}

if ($method === 'POST') {
    api_require_admin();
    $input = api_input();

    $title = trim((string) ($input['title'] ?? ''));
    $rawSlug = trim((string) ($input['slug'] ?? ''));
    $summary = trim((string) ($input['summary'] ?? ''));
    $descMd = trim((string) ($input['description_md'] ?? ''));
    $techStack = trim((string) ($input['tech_stack'] ?? ''));
    $category = trim((string) ($input['category'] ?? 'Web App'));
    $githubUrl = sanitize_url((string) ($input['github_url'] ?? ''));
    $liveUrl = sanitize_url((string) ($input['live_url'] ?? ''));
    $bentoSize = (string) ($input['bento_size'] ?? 'normal');
    if (!in_array($bentoSize, ['normal', 'wide', 'featured'], true)) {
        $bentoSize = 'normal';
    }
    $isFeatured = array_key_exists('is_featured', $input) ? (int) filter_var($input['is_featured'], FILTER_VALIDATE_BOOLEAN) : 0;
    $isPublished = array_key_exists('is_published', $input) ? (int) filter_var($input['is_published'], FILTER_VALIDATE_BOOLEAN) : 1;
    $sortOrder = (int) ($input['sort_order'] ?? 0);

    if ($title === '' || $summary === '' || $descMd === '' || $techStack === '') {
        api_error('title, summary, tech_stack, and description_md are required.', 422);
    }

    $thumbPath = null;
    if (!empty($_FILES['thumbnail_file']) && (int) ($_FILES['thumbnail_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $up = handle_image_upload($_FILES['thumbnail_file'], 'projects');
        if (!$up['ok']) {
            api_error((string) $up['error'], 422);
        }
        $thumbPath = $up['path'];
    } elseif (!empty($input['thumbnail_url'])) {
        $thumbPath = sanitize_url((string) $input['thumbnail_url']);
    }

    $slug = unique_slug('projects', $rawSlug !== '' ? $rawSlug : $title);

    $stmt = $pdo->prepare(
        'INSERT INTO projects
         (title, slug, summary, description_md, tech_stack, category, thumbnail_path, github_url, live_url, bento_size, is_featured, is_published, sort_order)
         VALUES (:title, :slug, :summary, :desc_md, :tech, :cat, :thumb, :github, :live, :bsize, :feat, :pub, :sort)'
    );
    $stmt->execute([
        ':title' => $title, ':slug' => $slug, ':summary' => $summary, ':desc_md' => $descMd,
        ':tech' => $techStack, ':cat' => $category !== '' ? $category : 'Web App',
        ':thumb' => $thumbPath, ':github' => $githubUrl, ':live' => $liveUrl,
        ':bsize' => $bentoSize, ':feat' => $isFeatured, ':pub' => $isPublished, ':sort' => $sortOrder,
    ]);

    $newId = (int) $pdo->lastInsertId();
    $created = $pdo->query("SELECT * FROM projects WHERE id = {$newId}")->fetch();
    api_ok($created, 'Project created.', 201);
}

if (in_array($method, ['PUT', 'PATCH'], true)) {
    api_require_admin();
    $input = api_input();
    $id = api_id_param($input);
    if ($id <= 0) {
        api_error('A valid project id is required (?id=...).', 400);
    }

    $s = $pdo->prepare('SELECT * FROM projects WHERE id = :id LIMIT 1');
    $s->execute([':id' => $id]);
    $existing = $s->fetch();
    if (!$existing) {
        api_error('Project not found.', 404);
    }

    $title = array_key_exists('title', $input) ? trim((string) $input['title']) : (string) $existing['title'];
    $rawSlug = array_key_exists('slug', $input) ? trim((string) $input['slug']) : (string) $existing['slug'];
    $summary = array_key_exists('summary', $input) ? trim((string) $input['summary']) : (string) $existing['summary'];
    $descMd = array_key_exists('description_md', $input) ? trim((string) $input['description_md']) : (string) $existing['description_md'];
    $techStack = array_key_exists('tech_stack', $input) ? trim((string) $input['tech_stack']) : (string) $existing['tech_stack'];
    $category = array_key_exists('category', $input) ? trim((string) $input['category']) : (string) $existing['category'];
    $githubUrl = array_key_exists('github_url', $input) ? sanitize_url((string) $input['github_url']) : $existing['github_url'];
    $liveUrl = array_key_exists('live_url', $input) ? sanitize_url((string) $input['live_url']) : $existing['live_url'];

    $bentoSize = array_key_exists('bento_size', $input) ? (string) $input['bento_size'] : (string) $existing['bento_size'];
    if (!in_array($bentoSize, ['normal', 'wide', 'featured'], true)) {
        $bentoSize = (string) $existing['bento_size'];
    }
    $isFeatured = array_key_exists('is_featured', $input) ? (int) filter_var($input['is_featured'], FILTER_VALIDATE_BOOLEAN) : (int) $existing['is_featured'];
    $isPublished = array_key_exists('is_published', $input) ? (int) filter_var($input['is_published'], FILTER_VALIDATE_BOOLEAN) : (int) $existing['is_published'];
    $sortOrder = array_key_exists('sort_order', $input) ? (int) $input['sort_order'] : (int) $existing['sort_order'];

    if ($title === '' || $summary === '' || $descMd === '' || $techStack === '') {
        api_error('title, summary, tech_stack, and description_md cannot be empty.', 422);
    }

    $thumbPath = $existing['thumbnail_path'];
    if (!empty($input['remove_thumb'])) {
        delete_local_upload($thumbPath);
        $thumbPath = null;
    } elseif (!empty($_FILES['thumbnail_file']) && (int) ($_FILES['thumbnail_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $up = handle_image_upload($_FILES['thumbnail_file'], 'projects');
        if (!$up['ok']) {
            api_error((string) $up['error'], 422);
        }
        delete_local_upload($thumbPath);
        $thumbPath = $up['path'];
    } elseif (array_key_exists('thumbnail_url', $input) && trim((string) $input['thumbnail_url']) !== '') {
        $safeExt = sanitize_url((string) $input['thumbnail_url']);
        if ($safeExt !== null) {
            delete_local_upload($thumbPath);
            $thumbPath = $safeExt;
        }
    }

    $slug = unique_slug('projects', $rawSlug !== '' ? $rawSlug : $title, $id);

    $upd = $pdo->prepare(
        'UPDATE projects
         SET title = :title, slug = :slug, summary = :summary, description_md = :desc_md,
             tech_stack = :tech, category = :cat, thumbnail_path = :thumb,
             github_url = :github, live_url = :live, bento_size = :bsize,
             is_featured = :feat, is_published = :pub, sort_order = :sort
         WHERE id = :id'
    );
    $upd->execute([
        ':title' => $title, ':slug' => $slug, ':summary' => $summary, ':desc_md' => $descMd,
        ':tech' => $techStack, ':cat' => $category !== '' ? $category : 'Web App',
        ':thumb' => $thumbPath, ':github' => $githubUrl, ':live' => $liveUrl,
        ':bsize' => $bentoSize, ':feat' => $isFeatured, ':pub' => $isPublished,
        ':sort' => $sortOrder, ':id' => $id,
    ]);

    $updated = $pdo->query("SELECT * FROM projects WHERE id = {$id}")->fetch();
    api_ok($updated, 'Project updated.');
}

if ($method === 'DELETE') {
    api_require_admin();
    $input = api_input();
    $id = api_id_param($input);
    if ($id <= 0) {
        api_error('A valid project id is required (?id=...).', 400);
    }

    $s = $pdo->prepare('SELECT thumbnail_path FROM projects WHERE id = :id LIMIT 1');
    $s->execute([':id' => $id]);
    $row = $s->fetch();
    if (!$row) {
        api_error('Project not found.', 404);
    }

    delete_local_upload($row['thumbnail_path'] ?? null);
    $del = $pdo->prepare('DELETE FROM projects WHERE id = :id');
    $del->execute([':id' => $id]);

    api_ok(['deleted_id' => $id], 'Project deleted.');
}

api_error('Method not allowed.', 405);
