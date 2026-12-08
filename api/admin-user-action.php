<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    lb_json(['ok' => false, 'error' => 'Method not allowed'], 405);
}

lb_verify_same_origin();
$pdo = lb_db();
lb_require_master_admin($pdo);

$body = lb_read_json();
$userId = (int)($body['userId'] ?? 0);
$action = strtolower(trim((string)($body['action'] ?? '')));

if ($userId <= 0) {
    lb_json(['ok' => false, 'error' => 'Invalid user ID.'], 400);
}

$stmt = $pdo->prepare('SELECT id, email, name, plan FROM users WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $userId]);
$target = $stmt->fetch();
if (!$target) {
    lb_json(['ok' => false, 'error' => 'Member not found.'], 404);
}

$targetEmail = lb_normalize_email((string)$target['email']);
if ($targetEmail === LB_MASTER_ADMIN_EMAIL || ($target['plan'] ?? '') === 'admin') {
    lb_json(['ok' => false, 'error' => 'The Master Admin account cannot be modified or deleted here.'], 403);
}

if ($action === 'reset_password') {
    // Generate an easy-to-type 8-character temporary password (no ambiguous 0/O/1/I/l).
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $tempPassword = '';
    for ($i = 0; $i < 8; $i++) {
        $tempPassword .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }

    $pdo->prepare('UPDATE users SET password_hash = :ph, updated_at = :now WHERE id = :id')->execute([
        ':ph' => password_hash($tempPassword, PASSWORD_DEFAULT),
        ':now' => time(),
        ':id' => $userId,
    ]);
    $pdo->prepare('DELETE FROM login_attempts WHERE email = :email')->execute([':email' => $targetEmail]);
    $pdo->prepare('DELETE FROM sessions WHERE user_id = :id')->execute([':id' => $userId]);

    lb_json([
        'ok' => true,
        'tempPassword' => $tempPassword,
        'email' => (string)$target['email'],
        'name' => (string)($target['name'] ?: $target['email']),
        'message' => 'Temporary password generated. Share it with the member so they can log in and change it in Profile.',
    ]);
}

if ($action === 'delete_user') {
    $pdo->prepare('DELETE FROM users WHERE id = :id')->execute([':id' => $userId]);
    lb_json([
        'ok' => true,
        'message' => 'Member account deleted.',
    ]);
}

lb_json(['ok' => false, 'error' => 'Unknown action.'], 400);
