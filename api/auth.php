<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$method = api_method();

if ($method === 'GET') {
    $user = api_current_user();
    if ($user === null) {
        api_error('Not authenticated.', 401);
    }
    api_ok([
        'id'       => (int) $user['id'],
        'username' => (string) $user['username'],
        'email'    => (string) $user['email'],
        'auth_via' => (string) ($user['auth_via'] ?? 'bearer'),
    ], 'Authenticated.');
}

if ($method === 'POST') {
    $input = api_input();
    $identifier = trim((string) ($input['identifier'] ?? $input['username'] ?? $input['email'] ?? ''));
    $password = (string) ($input['password'] ?? '');
    $label = trim((string) ($input['label'] ?? 'Postman Client'));

    if ($identifier === '' || $password === '') {
        api_error('Both identifier (username or email) and password are required.', 422);
    }

    if (!attempt_login($identifier, $password)) {
        api_error('Invalid username/email or password.', 401);
    }

    $admin = current_admin();
    if ($admin === null) {
        api_error('Login failed.', 500);
    }

    $token = api_create_token((int) $admin['id'], $label !== '' ? $label : 'Postman Client', 30);

    api_ok([
        'token'      => $token,
        'token_type' => 'Bearer',
        'expires_in' => '30 days',
        'user'       => [
            'id'       => (int) $admin['id'],
            'username' => (string) $admin['username'],
            'email'    => (string) $admin['email'],
        ],
    ], 'Login successful. Use this token in Authorization: Bearer <token>.', 200);
}

if ($method === 'DELETE') {
    $bearer = api_bearer_token();
    if ($bearer !== null) {
        $stmt = db()->prepare('DELETE FROM api_tokens WHERE token_hash = :hash');
        $stmt->execute([':hash' => hash('sha256', $bearer)]);
    }
    if (is_admin_logged_in()) {
        logout_admin();
    }
    api_ok(null, 'Logged out and token revoked.');
}

api_error('Method not allowed. Use POST (login), GET (me), or DELETE (logout).', 405);
