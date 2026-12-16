<?php
declare(strict_types=1);

/**
 * Shared REST API Bootstrap (100% Vanilla PHP — zero frameworks).
 * Supports both:
 *  - Authorization: Bearer <token> (for Postman / external REST clients)
 *  - PHP Admin Session Cookie + CSRF header/token (for the in-site /admin/ CMS)
 */

require_once dirname(__DIR__) . '/includes/auth.php';

// Standard JSON & CORS headers for Postman / same-origin AJAX
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-CSRF-Token, X-Requested-With');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

/**
 * Send a consistent JSON success response and exit.
 * @param mixed $data
 */
function api_ok(mixed $data = null, string $message = 'OK', int $status = 200): never
{
    http_response_code($status);
    echo json_encode([
        'ok'      => true,
        'status'  => $status,
        'message' => $message,
        'data'    => $data,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}

/**
 * Send a consistent JSON error response and exit.
 * @param array<string, mixed>|null $errors
 */
function api_error(string $message, int $status = 400, ?array $errors = null): never
{
    http_response_code($status);
    $payload = [
        'ok'      => false,
        'status'  => $status,
        'message' => $message,
    ];
    if ($errors !== null) {
        $payload['errors'] = $errors;
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}

/**
 * Parse incoming request payload from JSON body, $_POST, or urlencoded PUT/PATCH body.
 * @return array<string, mixed>
 */
function api_input(): array
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
    $raw = file_get_contents('php://input');

    if (str_contains($contentType, 'application/json') && is_string($raw) && trim($raw) !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $cached = $decoded;
            return $cached;
        }
        api_error('Invalid JSON request body.', 400);
    }

    if (!empty($_POST)) {
        $cached = $_POST;
        return $cached;
    }

    if (is_string($raw) && trim($raw) !== '') {
        // Try JSON even if Postman forgot Content-Type: application/json
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $cached = $decoded;
            return $cached;
        }
        $parsed = [];
        parse_str($raw, $parsed);
        $cached = $parsed;
        return $cached;
    }

    $cached = [];
    return $cached;
}

/**
 * Determine effective HTTP method (supports _method override for multipart/form-data PUT/DELETE).
 */
function api_method(): string
{
    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    if ($method === 'POST') {
        $override = strtoupper(trim((string) ($_POST['_method'] ?? ($_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'] ?? ''))));
        if (in_array($override, ['PUT', 'PATCH', 'DELETE'], true)) {
            return $override;
        }
    }
    return $method;
}

/**
 * Extract Authorization: Bearer <token> header reliably across Apache/XAMPP and PHP built-in server.
 */
function api_bearer_token(): ?string
{
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if ($header === '' && function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        if (is_array($headers)) {
            foreach ($headers as $k => $v) {
                if (strtolower((string) $k) === 'authorization') {
                    $header = (string) $v;
                    break;
                }
            }
        }
    }
    if (preg_match('/^Bearer\s+([a-fA-F0-9]{32,128})$/', trim($header), $m) === 1) {
        return $m[1];
    }
    return null;
}

/**
 * Create a new Bearer API token stored hashed (SHA-256) in api_tokens.
 * Returns the raw plaintext token once so the client (Postman) can copy/save it.
 */
function api_create_token(int $userId, string $label = 'Postman Client', int $daysValid = 30): string
{
    $plainToken = bin2hex(random_bytes(32)); // 64 hex chars
    $hash = hash('sha256', $plainToken);
    $expiresAt = date('Y-m-d H:i:s', time() + ($daysValid * 86400));

    $stmt = db()->prepare(
        'INSERT INTO api_tokens (user_id, label, token_hash, expires_at) VALUES (:uid, :label, :hash, :exp)'
    );
    $stmt->execute([
        ':uid'   => $userId,
        ':label' => substr(trim($label) !== '' ? trim($label) : 'Postman Client', 0, 100),
        ':hash'  => $hash,
        ':exp'   => $expiresAt,
    ]);

    return $plainToken;
}

/**
 * Authenticate the current API request via Bearer token OR active admin PHP session.
 * @return array<string, mixed>|null
 */
function api_current_user(): ?array
{
    static $resolved = false;
    static $user = null;

    if ($resolved) {
        return $user;
    }
    $resolved = true;

    // 1. Check Bearer token first (Postman / REST client)
    $bearer = api_bearer_token();
    if ($bearer !== null) {
        $hash = hash('sha256', $bearer);
        $stmt = db()->prepare(
            'SELECT u.id, u.username, u.email, t.id AS token_id
             FROM api_tokens t
             JOIN users u ON u.id = t.user_id
             WHERE t.token_hash = :hash
               AND (t.expires_at IS NULL OR t.expires_at > NOW())
             LIMIT 1'
        );
        $stmt->execute([':hash' => $hash]);
        $row = $stmt->fetch();
        if ($row) {
            $upd = db()->prepare('UPDATE api_tokens SET last_used_at = NOW() WHERE id = :tid');
            $upd->execute([':tid' => $row['token_id']]);
            $row['auth_via'] = 'bearer';
            $user = $row;
            return $user;
        }
        return null;
    }

    // 2. Fallback to active PHP Admin Session (in-site CMS AJAX calls)
    if (is_admin_logged_in()) {
        $adm = current_admin();
        if ($adm !== null) {
            $adm['auth_via'] = 'session';
            $user = $adm;
            return $user;
        }
    }

    return null;
}

/**
 * Enforce Admin authentication for write/protected API endpoints.
 * If authenticated via browser Session cookie, also verifies CSRF header/token on mutations.
 * @return array<string, mixed>
 */
function api_require_admin(): array
{
    $user = api_current_user();
    if ($user === null) {
        api_error('Unauthorized. Sign in via POST /api/auth.php and send Authorization: Bearer <token> (or use an active admin session).', 401);
    }

    $method = api_method();
    if (($user['auth_via'] ?? '') === 'session' && in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
        $input = api_input();
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($input['csrf_token'] ?? ($_POST['csrf_token'] ?? ''));
        if (!verify_csrf(is_string($token) ? $token : '')) {
            api_error('Invalid or missing CSRF token.', 403);
        }
    }

    return $user;
}

/**
 * Helper to fetch integer ?id= from query string or JSON body.
 */
function api_id_param(array $input = []): int
{
    if (isset($_GET['id']) && (int) $_GET['id'] > 0) {
        return (int) $_GET['id'];
    }
    if (isset($input['id']) && (int) $input['id'] > 0) {
        return (int) $input['id'];
    }
    return 0;
}
