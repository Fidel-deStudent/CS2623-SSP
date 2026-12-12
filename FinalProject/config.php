<?php
declare(strict_types=1);

/*
 * config.php - CS2623 Final Project (Task Tracker) - Author: Fraire, Fidel
 * Opens the PDO connection used by every page as $pdo.
 * Local XAMPP: database cs2623_final (sql/setup_local.sql, sql/schema.sql).
 * Apollo: the instructor-issued account in config_apollo.php, which is
 * git-ignored and uploaded by FTP only.
 */
$host   = "localhost";
$dbname = "cs2623_final";
$user   = "final_user";
$pass   = "final_password";

$serverName = $_SERVER['HTTP_HOST'] ?? '';
$isLocal    = $serverName === 'localhost'
    || str_starts_with($serverName, 'localhost:')
    || $serverName === '127.0.0.1';

if (!$isLocal && is_file(__DIR__ . '/config_apollo.php')) {
    [
        'host'     => $host,
        'dbname'   => $dbname,
        'user'     => $user,
        'password' => $pass,
    ] = require __DIR__ . '/config_apollo.php';
}

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $user,
        $pass
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE,            PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES,   false);
} catch (PDOException $e) {
    error_log("DB connection failed: " . $e->getMessage());
    die("Database unavailable. Please try again later.");
}
