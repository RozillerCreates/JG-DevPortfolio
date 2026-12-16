<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

/**
 * Start a hardened PHP session.
 */
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443');

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => BASE_URL === '' ? '/' : BASE_URL,
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_name('PORTFOLIOSESSID');
    session_start();
}

/**
 * Return true if an admin user is authenticated.
 */
function is_admin_logged_in(): bool
{
    start_secure_session();
    return !empty($_SESSION['admin_user_id']) && is_int($_SESSION['admin_user_id']);
}

/**
 * Fetch current authenticated admin user record.
 * @return array<string, mixed>|null
 */
function current_admin(): ?array
{
    if (!is_admin_logged_in()) {
        return null;
    }

    static $adminCache = null;
    if ($adminCache !== null && (int) $adminCache['id'] === $_SESSION['admin_user_id']) {
        return $adminCache;
    }

    $stmt = db()->prepare('SELECT id, username, email, created_at, updated_at FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $_SESSION['admin_user_id']]);
    $user = $stmt->fetch();

    if (!$user) {
        logout_admin();
        return null;
    }

    $adminCache = $user;
    return $user;
}

/**
 * Guard admin-only routes.
 */
function require_admin(): void
{
    if (!is_admin_logged_in() || current_admin() === null) {
        set_flash('warning', 'Please sign in to access the admin dashboard.');
        redirect('admin/login.php');
    }
}

/**
 * Attempt admin login using username or email + password.
 */
function attempt_login(string $identifier, string $password): bool
{
    start_secure_session();
    $identifier = trim($identifier);
    if ($identifier === '' || $password === '') {
        return false;
    }

    $stmt = db()->prepare(
        'SELECT id, username, email, password_hash FROM users WHERE username = :u OR email = :e LIMIT 1'
    );
    $stmt->execute([
        ':u' => $identifier,
        ':e' => $identifier,
    ]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, (string) $user['password_hash'])) {
        return false;
    }

    // Rehash automatically if PHP default algorithm/cost changes
    if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        $upd = db()->prepare('UPDATE users SET password_hash = :h WHERE id = :id');
        $upd->execute([':h' => $newHash, ':id' => $user['id']]);
    }

    session_regenerate_id(true);
    $_SESSION['admin_user_id'] = (int) $user['id'];
    $_SESSION['admin_username'] = (string) $user['username'];
    $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));

    return true;
}

/**
 * Destroy admin session safely.
 */
function logout_admin(): void
{
    start_secure_session();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
    }

    session_destroy();
}

/**
 * Get or generate the per-session CSRF token.
 */
function csrf_token(): string
{
    start_secure_session();
    if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

/**
 * Render a hidden CSRF input field.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Verify submitted CSRF token (form field or X-CSRF-Token header).
 */
function verify_csrf(?string $token = null): bool
{
    start_secure_session();
    $submitted = $token ?? ($_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    $expected = $_SESSION['_csrf_token'] ?? '';
    return is_string($submitted) && is_string($expected) && $expected !== '' && hash_equals($expected, $submitted);
}

/**
 * Enforce CSRF on admin POST handlers.
 */
function require_csrf(): void
{
    if (!verify_csrf()) {
        http_response_code(403);
        set_flash('error', 'Security token expired or invalid. Please try again.');
        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        if ($referer !== '' && str_starts_with($referer, (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? ''))) {
            header('Location: ' . $referer);
            exit;
        }
        redirect('admin/index.php');
    }
}
