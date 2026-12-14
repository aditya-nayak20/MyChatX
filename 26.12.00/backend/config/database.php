<?php
declare(strict_types=1);
// Set environment variables in Apache/PHP server configuration, never commit credentials.
function mychatx_db(): PDO {
    static $db = null;
    if ($db instanceof PDO) return $db;
    $host = getenv('MYCHATX_DB_HOST') ?: '127.0.0.1';
    $port = getenv('MYCHATX_DB_PORT') ?: '3306';
    $name = getenv('MYCHATX_DB_NAME') ?: 'mychatx';
    $user = getenv('MYCHATX_DB_USER');
    $pass = getenv('MYCHATX_DB_PASSWORD');
    if ($user === false || $pass === false) throw new RuntimeException('Database credentials missing');
    $db = new PDO("mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $db;
}
