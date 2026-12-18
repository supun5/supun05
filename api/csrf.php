<?php
define('APP', 1);
require __DIR__ . '/../includes/config.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') json_out(['ok' => false], 405);
start_session();
$_SESSION['t0'] = time();
json_out(['ok' => true, 'token' => csrf_token()]);
