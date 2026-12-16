<?php
declare(strict_types=1);

/**
 * CLI-only database setup & verification script.
 * Usage: php database/setup.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo 'Forbidden: run this script from the command line (php database/setup.php).';
    exit(1);
}

require_once dirname(__DIR__) . '/config/config.php';

$sqlFile = __DIR__ . '/portfolio.sql';
if (!is_file($sqlFile)) {
    fwrite(STDERR, "ERROR: SQL file not found at {$sqlFile}\n");
    exit(1);
}

$dsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', DB_HOST, DB_PORT);

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    $sql = file_get_contents($sqlFile);
    if ($sql === false) {
        throw new RuntimeException('Failed to read portfolio.sql');
    }

    $pdo->exec($sql);

    // Ensure admin password hash is valid for the current PHP environment
    $pdo->exec('USE `' . str_replace('`', '``', DB_NAME) . '`');
    $freshHash = password_hash('Admin@2028', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE username = :username');
    $stmt->execute([
        ':hash' => $freshHash,
        ':username' => 'roziller',
    ]);

    echo "SUCCESS: Database `" . DB_NAME . "` created and seeded.\n";
    echo "Default Admin Login:\n";
    echo "  URL:      /admin/login.php\n";
    echo "  Username: roziller (or johnrozillergomisong@gmail.com)\n";
    echo "  Password: Admin@2028\n";
} catch (Throwable $e) {
    fwrite(STDERR, "SETUP FAILED: " . $e->getMessage() . "\n");
    exit(1);
}
