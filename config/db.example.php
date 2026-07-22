<?php
/**
 * Database Configuration Template — Inam-Vitran Balika
 * Copy this file to `config/db.php` and set your credentials.
 */

// ─── Auto-detect: Local (XAMPP) or Live ───────────────────────
$isLocal = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1', '::1'])
           || str_starts_with($_SERVER['HTTP_HOST'] ?? '', 'localhost');

if ($isLocal) {
    // ── Local XAMPP config ──
    $host    = 'localhost';
    $db      = 'inam_vitran_balika';
    $user    = 'root';
    $pass    = '';
} else {
    // ── Live Server config ──
    $host    = getenv('DB_HOST') ?: 'YOUR_DB_HOST';
    $db      = getenv('DB_NAME') ?: 'YOUR_DB_NAME';
    $user    = getenv('DB_USER') ?: 'YOUR_DB_USER';
    $pass    = getenv('DB_PASS') ?: 'YOUR_DB_PASSWORD';
}

$charset = 'utf8mb4';

// ─── Singleton PDO connection ─────────────────────────────────────────────────
if (!isset($GLOBALS['_pdo_instance'])) {
    try {
        $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => true,
            PDO::ATTR_PERSISTENT         => false,
        ];

        if ($isLocal) {
            $options[PDO::MYSQL_ATTR_INIT_COMMAND] = "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci";
            try {
                $pdo = new PDO($dsn, $user, $pass, $options);
            } catch (\PDOException $e) {
                $pdoBase = new PDO("mysql:host=$host;charset=$charset", $user, $pass, $options);
                $pdoBase->exec("CREATE DATABASE IF NOT EXISTS `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                unset($pdoBase);
                $pdo = new PDO($dsn, $user, $pass, $options);
            }
        } else {
            $options[PDO::MYSQL_ATTR_INIT_COMMAND] = "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci";
            $pdo = new PDO($dsn, $user, $pass, $options);
        }

        $GLOBALS['_pdo_instance'] = $pdo;

    } catch (\PDOException $e) {
        http_response_code(503);
        error_log("[DB ERROR] " . $e->getMessage());
        die(json_encode(['success' => false, 'message' => 'Database connection failed. Please try again later.']));
    }
} else {
    $pdo = $GLOBALS['_pdo_instance'];
}
