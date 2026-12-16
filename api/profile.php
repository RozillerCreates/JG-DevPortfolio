<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';
require_once dirname(__DIR__) . '/includes/upload.php';

$method = api_method();
$pdo = db();

if ($method === 'GET') {
    $profile = get_profile(true);
    $socials = get_social_links(true);
    $stats = [
        'projects'    => (int) $pdo->query('SELECT COUNT(*) FROM projects WHERE is_published = 1')->fetchColumn(),
        'skills'      => (int) $pdo->query('SELECT COUNT(*) FROM skills')->fetchColumn(),
        'experiences' => (int) $pdo->query('SELECT COUNT(*) FROM experiences')->fetchColumn(),
    ];

    $profile['avatar_url'] = media_url($profile['avatar_path'] ?? null);
    $profile['resume_download_url'] = !empty($profile['resume_path']) ? url('download_resume.php') : null;

    api_ok([
        'profile' => $profile,
        'socials' => $socials,
        'stats'   => $stats,
    ], 'Profile loaded.');
}

if (in_array($method, ['PUT', 'PATCH', 'POST'], true)) {
    api_require_admin();
    $input = api_input();
    $current = get_profile(true);

    $fullName = array_key_exists('full_name', $input) ? trim((string) $input['full_name']) : (string) $current['full_name'];
    $headline = array_key_exists('headline', $input) ? trim((string) $input['headline']) : (string) $current['headline'];
    $tagline = array_key_exists('tagline', $input) ? trim((string) $input['tagline']) : (string) ($current['tagline'] ?? '');
    $bio = array_key_exists('bio', $input) ? trim((string) $input['bio']) : (string) $current['bio'];
    $location = array_key_exists('location', $input) ? trim((string) $input['location']) : (string) ($current['location'] ?? '');
    $email = array_key_exists('email', $input) ? trim((string) $input['email']) : (string) $current['email'];
    $availabilityText = array_key_exists('availability_text', $input) ? trim((string) $input['availability_text']) : (string) $current['availability_text'];
    $isAvailable = array_key_exists('is_available', $input)
        ? ((int) filter_var($input['is_available'], FILTER_VALIDATE_BOOLEAN))
        : (int) $current['is_available'];

    $defaultTheme = array_key_exists('default_theme', $input) ? (string) $input['default_theme'] : (string) $current['default_theme'];
    if (!in_array($defaultTheme, ['dark', 'light'], true)) {
        $defaultTheme = (string) $current['default_theme'];
    }
    $accentColor = array_key_exists('accent_color', $input)
        ? sanitize_hex_color((string) $input['accent_color'], (string) $current['accent_color'])
        : (string) $current['accent_color'];

    if ($fullName === '' || $headline === '' || $bio === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        api_error('full_name, headline, bio, and a valid email are required.', 422);
    }

    // Optional avatar upload or URL update
    $avatarPath = $current['avatar_path'];
    if (!empty($input['remove_avatar'])) {
        delete_local_upload($avatarPath);
        $avatarPath = null;
    } elseif (!empty($_FILES['avatar_file']) && (int) ($_FILES['avatar_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $up = handle_image_upload($_FILES['avatar_file'], 'avatars');
        if (!$up['ok']) {
            api_error((string) $up['error'], 422);
        }
        delete_local_upload($avatarPath);
        $avatarPath = $up['path'];
    } elseif (array_key_exists('avatar_url', $input) && trim((string) $input['avatar_url']) !== '') {
        $safeUrl = sanitize_url((string) $input['avatar_url']);
        if ($safeUrl === null) {
            api_error('avatar_url must be a valid http(s) URL.', 422);
        }
        delete_local_upload($avatarPath);
        $avatarPath = $safeUrl;
    }

    // Optional resume upload or removal
    $resumePath = $current['resume_path'];
    $resumeFilename = $current['resume_filename'];
    if (!empty($input['remove_resume'])) {
        delete_local_upload($resumePath);
        $resumePath = null;
        $resumeFilename = null;
    } elseif (!empty($_FILES['resume_file']) && (int) ($_FILES['resume_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $ru = handle_resume_upload($_FILES['resume_file']);
        if (!$ru['ok']) {
            api_error((string) $ru['error'], 422);
        }
        delete_local_upload($resumePath);
        $resumePath = $ru['path'];
        $resumeFilename = $ru['original_name'] ?? 'Resume.pdf';
    }

    $stmt = $pdo->prepare(
        'UPDATE profile_settings
         SET full_name = :full_name, headline = :headline, tagline = :tagline, bio = :bio,
             location = :location, email = :email, availability_text = :availability_text,
             is_available = :is_available, avatar_path = :avatar_path,
             resume_path = :resume_path, resume_filename = :resume_filename,
             default_theme = :default_theme, accent_color = :accent_color
         WHERE id = 1'
    );
    $stmt->execute([
        ':full_name'         => $fullName,
        ':headline'          => $headline,
        ':tagline'           => $tagline,
        ':bio'               => $bio,
        ':location'          => $location,
        ':email'             => $email,
        ':availability_text' => $availabilityText !== '' ? $availabilityText : 'Open to collaborations',
        ':is_available'      => $isAvailable,
        ':avatar_path'       => $avatarPath,
        ':resume_path'       => $resumePath,
        ':resume_filename'   => $resumeFilename,
        ':default_theme'     => $defaultTheme,
        ':accent_color'      => $accentColor,
    ]);

    $updated = get_profile(true);
    api_ok($updated, 'Profile updated successfully.');
}

api_error('Method not allowed.', 405);
