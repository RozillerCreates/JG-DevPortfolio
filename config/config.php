<?php
declare(strict_types=1);

/**
 * Core application configuration (100% Vanilla PHP — zero frameworks).
 */

define('APP_ROOT', dirname(__DIR__));
define('UPLOAD_ROOT', APP_ROOT . DIRECTORY_SEPARATOR . 'uploads');
define('MAX_UPLOAD_BYTES', 5 * 1024 * 1024); // 5 MB

// Database configuration (standard XAMPP / local MySQL defaults)
define('DB_HOST', getenv('PORTFOLIO_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('PORTFOLIO_DB_PORT') ?: '3306');
define('DB_NAME', getenv('PORTFOLIO_DB_NAME') ?: 'portfolio_db');
define('DB_USER', getenv('PORTFOLIO_DB_USER') ?: 'root');
define('DB_PASS', getenv('PORTFOLIO_DB_PASS') !== false ? (string) getenv('PORTFOLIO_DB_PASS') : '');

/**
 * Dynamically detect BASE_URL so the app works identically in:
 * - PHP built-in server: http://localhost:8000/
 * - XAMPP subdirectory:  http://localhost/ADS%20PORTFOLIO/
 */
function detect_base_url(): string
{
    if (PHP_SAPI === 'cli') {
        return '';
    }

    $docRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
    if ($docRoot !== '') {
        $realDocRoot = str_replace('\\', '/', (string) realpath($docRoot));
        $realAppRoot = str_replace('\\', '/', (string) realpath(APP_ROOT));

        if ($realDocRoot !== '' && $realAppRoot !== '') {
            $realDocRoot = rtrim($realDocRoot, '/');
            $realAppRoot = rtrim($realAppRoot, '/');

            if (stripos($realAppRoot, $realDocRoot) === 0) {
                $relative = substr($realAppRoot, strlen($realDocRoot));
                $relative = '/' . ltrim($relative, '/');
                if ($relative === '/') {
                    return '';
                }
                $segments = array_map('rawurlencode', array_filter(explode('/', trim($relative, '/')), static fn($s) => $s !== ''));
                return '/' . implode('/', $segments);
            }
        }
    }

    return '';
}

define('BASE_URL', detect_base_url());

// Ensure upload subdirectories exist
foreach (['avatars', 'projects', 'experience', 'resume'] as $subDir) {
    $dirPath = UPLOAD_ROOT . DIRECTORY_SEPARATOR . $subDir;
    if (!is_dir($dirPath)) {
        @mkdir($dirPath, 0755, true);
    }
}
