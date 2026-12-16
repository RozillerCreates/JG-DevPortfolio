<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

$profile = get_profile();
$resumeRel = (string) ($profile['resume_path'] ?? '');

if ($resumeRel === '' || !str_starts_with($resumeRel, 'uploads/resume/')) {
    http_response_code(404);
    echo 'No resume PDF has been uploaded yet.';
    exit;
}

$fullPath = APP_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $resumeRel);
$realUploadRoot = realpath(UPLOAD_ROOT . DIRECTORY_SEPARATOR . 'resume');
$realFile = realpath($fullPath);

if ($realUploadRoot === false || $realFile === false || stripos($realFile, $realUploadRoot) !== 0 || !is_file($realFile)) {
    http_response_code(404);
    echo 'Resume file not found.';
    exit;
}

$downloadName = (string) ($profile['resume_filename'] ?: 'John-Roziller-Gomisong-Resume.pdf');
$downloadName = (string) preg_replace('/[^a-zA-Z0-9._ -]/', '', $downloadName);
if ($downloadName === '') {
    $downloadName = 'Resume.pdf';
}

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $downloadName . '"');
header('Content-Length: ' . filesize($realFile));
header('X-Content-Type-Options: nosniff');
readfile($realFile);
exit;
