<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';

/**
 * Safely delete an existing local file inside uploads/.
 */
function delete_local_upload(?string $relativePath): void
{
    if ($relativePath === null || trim($relativePath) === '') {
        return;
    }
    // Never delete external URLs or paths outside uploads/
    if (!str_starts_with($relativePath, 'uploads/')) {
        return;
    }

    $fullPath = APP_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
    $realUploadRoot = realpath(UPLOAD_ROOT);
    $realTarget = realpath($fullPath);

    if ($realUploadRoot !== false && $realTarget !== false && stripos($realTarget, $realUploadRoot) === 0 && is_file($realTarget)) {
        @unlink($realTarget);
    }
}

/**
 * Handle a validated image upload (JPEG, PNG, WebP).
 *
 * @param array<string, mixed> $file $_FILES['field']
 * @param string $subDir avatars|projects|posts
 * @return array{ok: bool, path?: string, error?: string}
 */
function handle_image_upload(array $file, string $subDir): array
{
    if (!in_array($subDir, ['avatars', 'projects', 'experience', 'posts'], true)) {
        return ['ok' => false, 'error' => 'Invalid upload directory.'];
    }

    $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => ''];
    }
    if ($err !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'File upload failed (code ' . $err . ').'];
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > MAX_UPLOAD_BYTES) {
        return ['ok' => false, 'error' => 'Image must be smaller than 5 MB.'];
    }

    $tmpName = (string) ($file['tmp_name'] ?? '');
    if (!is_uploaded_file($tmpName)) {
        return ['ok' => false, 'error' => 'Invalid uploaded file source.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file($tmpName);

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowed[$mime])) {
        return ['ok' => false, 'error' => 'Only JPG, PNG, and WebP images are allowed.'];
    }

    $ext = $allowed[$mime];
    $filename = bin2hex(random_bytes(16)) . '.' . $ext;
    $targetDir = UPLOAD_ROOT . DIRECTORY_SEPARATOR . $subDir;
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $destPath = $targetDir . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($tmpName, $destPath)) {
        return ['ok' => false, 'error' => 'Failed to save uploaded image.'];
    }

    return ['ok' => true, 'path' => 'uploads/' . $subDir . '/' . $filename];
}

/**
 * Handle a validated Resume PDF upload.
 *
 * @param array<string, mixed> $file $_FILES['resume_file']
 * @return array{ok: bool, path?: string, original_name?: string, error?: string}
 */
function handle_resume_upload(array $file): array
{
    $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => ''];
    }
    if ($err !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Resume upload failed (code ' . $err . ').'];
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > MAX_UPLOAD_BYTES) {
        return ['ok' => false, 'error' => 'Resume PDF must be smaller than 5 MB.'];
    }

    $tmpName = (string) ($file['tmp_name'] ?? '');
    if (!is_uploaded_file($tmpName)) {
        return ['ok' => false, 'error' => 'Invalid uploaded file source.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file($tmpName);
    if ($mime !== 'application/pdf') {
        return ['ok' => false, 'error' => 'Only PDF files are accepted for your resume.'];
    }

    $original = basename((string) ($file['name'] ?? 'resume.pdf'));
    $safeOriginal = (string) preg_replace('/[^a-zA-Z0-9._ -]/', '', $original);
    if ($safeOriginal === '' || !str_ends_with(strtolower($safeOriginal), '.pdf')) {
        $safeOriginal = 'Resume.pdf';
    }

    $filename = 'resume-' . bin2hex(random_bytes(12)) . '.pdf';
    $targetDir = UPLOAD_ROOT . DIRECTORY_SEPARATOR . 'resume';
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $destPath = $targetDir . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($tmpName, $destPath)) {
        return ['ok' => false, 'error' => 'Failed to save uploaded resume PDF.'];
    }

    return [
        'ok'            => true,
        'path'          => 'uploads/resume/' . $filename,
        'original_name' => $safeOriginal,
    ];
}
