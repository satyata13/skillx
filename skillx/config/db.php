<?php
// ---------------------------------------------------------------
// Database connection (PDO). Default XAMPP credentials.
// ---------------------------------------------------------------
define('DB_HOST', 'localhost');
define('DB_NAME', getenv('SKILLX_DB') ?: 'skillx');   // tests switch this to skillx_test
define('DB_USER', 'root');
define('DB_PASS', '');          // XAMPP default: empty password

date_default_timezone_set('Asia/Kolkata');

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
    $pdo->exec("SET time_zone = '+05:30'");   // keep MySQL NOW() in sync with PHP time
} catch (PDOException $e) {
    die('<h2 style="font-family:sans-serif;color:#b91c1c">Database connection failed</h2>'
      . '<p style="font-family:sans-serif">Start MySQL in XAMPP and import <code>database/skillx.sql</code>.<br>'
      . htmlspecialchars($e->getMessage()) . '</p>');
}
