<?php
/**
 * Test bootstrap: builds a fresh copy of the database called skillx_test from
 * database/skillx.sql, so tests never touch your real data.
 */
require_once __DIR__ . '/TestCase.php';

const TEST_DB = 'skillx_test';

function reset_test_db(): void {
    $sql = file_get_contents(__DIR__ . '/../database/skillx.sql');
    $sql = str_replace(['DROP DATABASE IF EXISTS skillx;', 'CREATE DATABASE skillx ', 'USE skillx;'],
                       ['DROP DATABASE IF EXISTS ' . TEST_DB . ';', 'CREATE DATABASE ' . TEST_DB . ' ', 'USE ' . TEST_DB . ';'], $sql);
    $root = new PDO('mysql:host=localhost;charset=utf8mb4', 'root', getenv('SKILLX_DB_PASS') ?: '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $root->exec($sql);
}

reset_test_db();
putenv('SKILLX_DB=' . TEST_DB);
$_SERVER['SCRIPT_FILENAME'] = __FILE__;
$_SERVER['SCRIPT_NAME'] = '/skillx/tests/bootstrap.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/matching.php';
require_once __DIR__ . '/../includes/ai.php';

/** Fetch a seeded user by email */
function user_by_email(string $email): array {
    global $pdo;
    $st = $pdo->prepare('SELECT * FROM users WHERE email = ?');
    $st->execute([$email]);
    return $st->fetch();
}
