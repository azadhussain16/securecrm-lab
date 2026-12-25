<?php

/**
 * Minimal database probe used by docker/entrypoint.sh (no framework boot).
 *
 *   php docker/db-check.php ping   exit 0 when MySQL accepts connections
 *   php docker/db-check.php users  print the number of users (0 if table missing)
 */
$dsn = sprintf('mysql:host=%s;port=%s;dbname=%s', getenv('DB_HOST') ?: '127.0.0.1', getenv('DB_PORT') ?: '3306', getenv('DB_DATABASE') ?: 'securecrm');

try {
    $pdo = new PDO($dsn, getenv('DB_USERNAME') ?: 'securecrm', getenv('DB_PASSWORD') ?: '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3]);
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage().PHP_EOL);
    exit(1);
}

if (($argv[1] ?? 'ping') === 'users') {
    try {
        echo (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    } catch (Throwable) {
        echo 0;
    }
}

exit(0);
