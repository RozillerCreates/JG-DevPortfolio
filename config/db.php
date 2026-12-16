<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Returns the shared PDO connection instance.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        DB_HOST,
        DB_PORT,
        DB_NAME
    );

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        if (PHP_SAPI === 'cli') {
            throw $e;
        }
        http_response_code(500);
        $safeMsg = htmlspecialchars($e->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Database Setup Required</title>
<style>
  body { font-family: system-ui, -apple-system, sans-serif; background: #0b0e14; color: #e2e8f0; display: grid; place-items: center; min-height: 100vh; margin: 0; padding: 24px; }
  .card { max-width: 560px; background: #131823; border: 1px solid #263043; border-radius: 18px; padding: 28px; }
  h1 { margin-top: 0; font-size: 1.35rem; color: #f8fafc; }
  code, pre { background: #0b0e14; padding: 2px 6px; border-radius: 6px; color: #93c5fd; font-family: ui-monospace, Consolas, monospace; }
  pre { padding: 12px; overflow-x: auto; }
  p { color: #94a3b8; line-height: 1.6; }
</style>
</head>
<body>
  <div class="card">
    <h1>Database Connection Error</h1>
    <p>Could not connect to MySQL database <code>portfolio_db</code>. Make sure MySQL is running and import <code>database/portfolio.sql</code> via phpMyAdmin, or run:</p>
    <pre>php database/setup.php</pre>
    <p><small>Details: {$safeMsg}</small></p>
  </div>
</body>
</html>
HTML;
        exit;
    }

    return $pdo;
}
