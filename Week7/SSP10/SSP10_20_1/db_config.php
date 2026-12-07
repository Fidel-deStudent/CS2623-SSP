<?php
declare(strict_types=1);

/*
 * db_config.php - CS2623 SSP10 Exercise 20-01 - Author: Fraire, Fidel
 * Database settings, kept out of ex20-01.php so the page code holds no
 * credentials. Requesting this file in a browser prints nothing; it only
 * returns an array to the page that loads it with require. On a production server
 * this file would live outside the web root (Ch14 Copilot security slide).
 *
 * Local XAMPP: the testdb database and least-privilege dbuser account
 * created by setup.sql.
 * Apollo: the MySQL account the instructor issued. Those credentials live in
 * db_config_apollo.php, which is git-ignored (never pushed to GitHub) and
 * uploaded to Apollo by FTP only. It returns an array with the same keys.
 */
$host = $_SERVER['HTTP_HOST'] ?? '';

if ($host === 'localhost' || str_starts_with($host, 'localhost:') || $host === '127.0.0.1') {
    return [
        'host'     => 'localhost',
        'port'     => 3306,
        'dbname'   => 'testdb',
        'user'     => 'dbuser',
        'password' => 'dbpassword',
    ];
}

$apolloFile = __DIR__ . '/db_config_apollo.php';
if (is_file($apolloFile)) {
    return require $apolloFile;
}

// No Apollo settings on this server: ex20-01.php's connection fails, logs it
// with error_log() and shows the generic database message
return [
    'host'     => 'localhost',
    'port'     => 3306,
    'dbname'   => '',
    'user'     => '',
    'password' => '',
];
