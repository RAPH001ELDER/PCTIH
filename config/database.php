<?php
function database(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;

    $databaseUrl = getenv('DATABASE_URL');
    if ($databaseUrl !== false && $databaseUrl !== '') {
        $connection = parse_url($databaseUrl);
        if (
            $connection === false
            || ($connection['scheme'] ?? '') !== 'mysql'
            || empty($connection['host'])
            || empty($connection['user'])
            || empty($connection['path'])
        ) {
            throw new RuntimeException('DATABASE_URL must be a valid MySQL connection URL.');
        }

        $host = $connection['host'];
        $port = (string)($connection['port'] ?? 3306);
        $name = rawurldecode(ltrim($connection['path'], '/'));
        $user = rawurldecode($connection['user']);
        $pass = rawurldecode($connection['pass'] ?? '');
    } else {
        $host = getenv('DB_HOST') ?: '127.0.0.1';
        $port = getenv('DB_PORT') ?: '3306';
        $name = getenv('DB_NAME') ?: 'pctih';
        $user = getenv('DB_USER') ?: 'root';
        $pass = getenv('DB_PASS') ?: '';
    }

    try {
        $pdo = new PDO("mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    } catch (PDOException $e) {
        if (getenv('VERCEL') || getenv('VERCEL_ENV')) {
            throw $e;
        }
        $dataDir = dirname(__DIR__) . '/data';
        if (!is_dir($dataDir)) mkdir($dataDir, 0777, true);
        $pdo = new PDO('sqlite:' . $dataDir . '/djangogirls.sqlite', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');
    }
    return $pdo;
}
