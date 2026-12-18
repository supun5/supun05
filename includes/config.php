<?php
if (!defined('APP')) { http_response_code(403); exit; }

// ===== EDIT THESE (InfinityFree control panel > MySQL Databases) =====
const DB_HOST   = 'sqlXXX.infinityfree.com';
const DB_NAME   = 'if0_XXXXXXXX_portfolio';
const DB_USER   = 'if0_XXXXXXXX';
const DB_PASS   = 'CHANGE_ME';
const SETUP_KEY = 'CHANGE_ME_long_random_text';   // used once, to create the admin login
const IP_SALT   = 'CHANGE_ME_other_random_text';  // keeps visitor IPs hashed in the database
// =====================================================================

ini_set('display_errors', '0');
set_exception_handler(function ($e) {
    error_log((string)$e);
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Server error.';
});

function start_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Strict']);
    ini_set('session.use_strict_mode', '1');
    session_name('sd_sess');
    session_start();
}

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec("CREATE TABLE IF NOT EXISTS messages (
        id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(80) NOT NULL, email VARCHAR(120) NOT NULL,
        message TEXT NOT NULL, ip_hash CHAR(64) NOT NULL, is_read TINYINT(1) NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP) CHARACTER SET utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS admins (
        id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(40) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL) CHARACTER SET utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS attempts (
        id INT AUTO_INCREMENT PRIMARY KEY, kind VARCHAR(12) NOT NULL, ip_hash CHAR(64) NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX (kind, ip_hash, created_at)) CHARACTER SET utf8mb4");
    return $pdo;
}

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function client_hash(): string { return hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . IP_SALT); }

function too_many(string $kind, int $max, int $minutes): bool {
    $s = db()->prepare("SELECT COUNT(*) FROM attempts WHERE kind = ? AND ip_hash = ? AND created_at > (NOW() - INTERVAL $minutes MINUTE)");
    $s->execute([$kind, client_hash()]);
    return (int)$s->fetchColumn() >= $max;
}
function log_attempt(string $kind): void {
    db()->prepare("INSERT INTO attempts (kind, ip_hash) VALUES (?, ?)")->execute([$kind, client_hash()]);
    db()->exec("DELETE FROM attempts WHERE created_at < (NOW() - INTERVAL 2 DAY)");
}

function csrf_token(): string {
    start_session();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_ok($t): bool {
    start_session();
    return !empty($_SESSION['csrf']) && is_string($t) && hash_equals($_SESSION['csrf'], $t);
}

function json_out(array $d, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($d);
    exit;
}
