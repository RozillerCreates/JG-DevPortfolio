<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

if (api_method() !== 'GET') {
    api_error('Method not allowed. Use GET.', 405);
}

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
$apiBase = $scheme . '://' . $host . url('api');

api_ok([
    'name'        => 'Personal Coding Portfolio REST API',
    'owner'       => (string) (get_profile()['full_name'] ?? 'John Roziller T. Gomisong'),
    'stack'       => 'Vanilla PHP 8, MySQL (PDO), Vanilla JS, CSS3, HTML5 — Zero Frameworks',
    'auth_header' => 'Authorization: Bearer <token>',
    'base_url'    => $apiBase,
    'endpoints'   => [
        'auth'       => ['url' => $apiBase . '/auth.php',       'methods' => ['POST (login)', 'GET (me)', 'DELETE (logout)']],
        'profile'    => ['url' => $apiBase . '/profile.php',    'methods' => ['GET (public)', 'PUT/PATCH (admin)']],
        'socials'    => ['url' => $apiBase . '/socials.php',    'methods' => ['GET (public)', 'POST (admin)', 'PUT/PATCH (admin)', 'DELETE (admin)']],
        'projects'   => ['url' => $apiBase . '/projects.php',   'methods' => ['GET (public)', 'POST (admin)', 'PUT/PATCH (admin)', 'DELETE (admin)']],
        'skills'     => ['url' => $apiBase . '/skills.php',     'methods' => ['GET (public)', 'POST (admin)', 'PUT/PATCH (admin)', 'DELETE (admin)']],
        'experience' => ['url' => $apiBase . '/experience.php', 'methods' => ['GET (public)', 'POST (admin)', 'PUT/PATCH (admin)', 'DELETE (admin)']],
        'messages'   => ['url' => $apiBase . '/messages.php',   'methods' => ['POST (public submit)', 'GET (admin inbox)', 'PATCH/PUT (admin read status)', 'DELETE (admin)']],
        'contact'    => ['url' => $apiBase . '/contact.php',    'methods' => ['POST (public contact form)']],
    ],
], 'Portfolio REST API is online.');
