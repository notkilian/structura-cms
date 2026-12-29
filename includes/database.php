<?php
declare(strict_types=1);

/**
 * Structura CMS – Datenbankverbindung (PDO / MySQL bzw. MariaDB)
 *
 * Alle Zugriffe in Structura laufen über diese Verbindung und ausschließlich
 * über Prepared Statements.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $credentials = config('db');
    if (!is_array($credentials)) {
        throw new RuntimeException('Structura ist nicht installiert.');
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        (string) ($credentials['host'] ?? 'localhost'),
        (int) ($credentials['port'] ?? 3306),
        (string) ($credentials['name'] ?? ''),
        (string) ($credentials['charset'] ?? 'utf8mb4')
    );

    $pdo = new PDO(
        $dsn,
        (string) ($credentials['user'] ?? ''),
        (string) ($credentials['pass'] ?? ''),
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    return $pdo;
}
