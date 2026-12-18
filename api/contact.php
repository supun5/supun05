<?php
define('APP', 1);
require __DIR__ . '/../includes/config.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') json_out(['ok' => false, 'error' => 'Method not allowed.'], 405);

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '' && parse_url($origin, PHP_URL_HOST) !== strtok($_SERVER['HTTP_HOST'] ?? '', ':')) {
    json_out(['ok' => false, 'error' => 'Request blocked.'], 403);
}
if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) json_out(['ok' => false, 'error' => 'Unsupported request.'], 415);

$in = json_decode((string)file_get_contents('php://input', false, null, 0, 8192), true);
if (!is_array($in)) json_out(['ok' => false, 'error' => 'Invalid request.'], 400);

start_session();
if (!csrf_ok($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) json_out(['ok' => false, 'error' => 'Session expired. Refresh the page and try again.'], 403);
if (!empty($in['website'])) json_out(['ok' => true]);                       // honeypot: bots think it worked
if (time() - (int)($_SESSION['t0'] ?? time()) < 3) json_out(['ok' => false, 'error' => 'Please wait a moment, then send again.'], 429);

$name  = trim((string)preg_replace('/[\x00-\x1F\x7F]/u', '', (string)($in['name'] ?? '')));
$email = trim((string)($in['email'] ?? ''));
$msg   = trim((string)preg_replace('/[^\P{C}\n\r\t]/u', '', (string)($in['message'] ?? '')));

if (mb_strlen($name) < 2 || mb_strlen($name) > 80)        json_out(['ok' => false, 'error' => 'Please enter your name.'], 422);
if (strlen($email) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)) json_out(['ok' => false, 'error' => 'Please enter a valid email.'], 422);
if (mb_strlen($msg) < 10 || mb_strlen($msg) > 2000)       json_out(['ok' => false, 'error' => 'Message must be 10 to 2000 characters.'], 422);

try {
    if (too_many('msg', 5, 60)) json_out(['ok' => false, 'error' => 'Too many messages. Please try again later.'], 429);
    log_attempt('msg');
    db()->prepare('INSERT INTO messages (name, email, message, ip_hash) VALUES (?, ?, ?, ?)')
        ->execute([$name, $email, $msg, client_hash()]);
} catch (Throwable $e) {
    error_log((string)$e);
    json_out(['ok' => false, 'error' => 'Could not save your message. Please email me directly.'], 500);
}

unset($_SESSION['csrf'], $_SESSION['t0']);
json_out(['ok' => true]);
