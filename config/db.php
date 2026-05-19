<?php
declare(strict_types=1);

/**
 * PostgreSQL connection for NYC TaxiTrack (PRD §4.3).
 * Update credentials for your environment.
 */
$host = 'localhost';
$port = '5432';
$dbname = 'taxitrack';
$user = 'postgres';
$password = 'MaAb2006$$&&';

$dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $host, $port, $dbname);

try {
    $pdo = new PDO($dsn, $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Database error</title></head><body>';
    echo '<p>Could not connect to PostgreSQL. Check <code>config/db.php</code> and that the server is running.</p>';
    echo '<p><small>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</small></p>';
    echo '</body></html>';
    exit;
}
