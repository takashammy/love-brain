<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    lb_json(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$pdo = lb_db();
$user = lb_current_user($pdo);
if (!$user) {
    lb_json(['ok' => false, 'error' => 'Please log in first.'], 401);
}

$body = lb_read_json();
$current = (string)($body['currentPassword'] ?? '');
$next = (string)($body['newPassword'] ?? '');

$row = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id');
$row->execute([':id' => (int)$user['id']]);
$hash = (string)($row->fetchColumn() ?: '');

if ($hash === '' || !password_verify($current, $hash)) {
    lb_json(['ok' => false, 'error' => 'Your current password is incorrect.'], 400);
}
if (!lb_valid_password($next)) {
    lb_json(['ok' => false, 'error' => 'Your new password must be at least 8 characters.'], 400);
}

$pdo->prepare('UPDATE users SET password_hash = :ph, updated_at = :now WHERE id = :id')->execute([
    ':ph' => password_hash($next, PASSWORD_DEFAULT),
    ':now' => time(),
    ':id' => (int)$user['id'],
]);

lb_json(['ok' => true, 'message' => 'Password updated.']);
