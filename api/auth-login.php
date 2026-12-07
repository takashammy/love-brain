<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    lb_json(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$body = lb_read_json();
$email = lb_normalize_email((string)($body['email'] ?? ''));
$password = (string)($body['password'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
    lb_json(['ok' => false, 'error' => 'Please enter your email and password.'], 400);
}

$pdo = lb_db();

if (lb_login_throttled($pdo, $email)) {
    lb_json(['ok' => false, 'error' => 'Too many attempts. Please wait 15 minutes and try again.'], 429);
}

$stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
$stmt->execute([':email' => $email]);
$user = $stmt->fetch();

$hash = $user ? (string)($user['password_hash'] ?? '') : '';
if (!$user || $hash === '' || !password_verify($password, $hash)) {
    lb_login_failed($pdo, $email);
    lb_json(['ok' => false, 'error' => 'Incorrect email or password.'], 401);
}

if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
    $pdo->prepare('UPDATE users SET password_hash = :ph WHERE id = :id')->execute([
        ':ph' => password_hash($password, PASSWORD_DEFAULT),
        ':id' => (int)$user['id'],
    ]);
}

$pdo->prepare('DELETE FROM login_attempts WHERE email = :email')->execute([':email' => $email]);
lb_create_session($pdo, (int)$user['id']);

lb_json(['ok' => true, 'user' => lb_public_user($user)]);
