<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    lb_json(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$pdo = lb_db();
$token = $_COOKIE[LB_SESSION_COOKIE] ?? '';
if (is_string($token) && strlen($token) >= 32) {
    $hash = hash('sha256', $token);
    $pdo->prepare('DELETE FROM sessions WHERE token_hash = :hash')->execute([':hash' => $hash]);
}

lb_clear_session_cookie();
lb_json(['ok' => true]);
