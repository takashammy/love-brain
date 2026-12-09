<?php
declare(strict_types=1);

require_once __DIR__ . '/push-lib.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    lb_json(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$body = lb_read_json();
$email = lb_normalize_email((string)($body['email'] ?? ''));
$name = lb_clean_name((string)($body['name'] ?? ''));
$password = (string)($body['password'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    lb_json(['ok' => false, 'error' => 'Please enter a valid email address.'], 400);
}
if ($name === '') {
    lb_json(['ok' => false, 'error' => 'Please enter your first name.'], 400);
}
if (!lb_valid_password($password)) {
    lb_json(['ok' => false, 'error' => 'Your password must be at least 8 characters.'], 400);
}

$pdo = lb_db();
$stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
$stmt->execute([':email' => $email]);
if ($stmt->fetch()) {
    lb_json(['ok' => false, 'error' => 'An account with this email already exists. Please log in instead.'], 409);
}

$now = time();
$pdo->prepare('
    INSERT INTO users (email, name, membership, plan, password_hash, created_at, updated_at)
    VALUES (:email, :name, :membership, :plan, :ph, :created_at, :updated_at)
')->execute([
    ':email' => $email,
    ':name' => $name,
    ':membership' => 'free',
    ':plan' => null,
    ':ph' => password_hash($password, PASSWORD_DEFAULT),
    ':created_at' => $now,
    ':updated_at' => $now,
]);
$userId = (int)$pdo->lastInsertId();

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $userId]);
$user = $stmt->fetch();

lb_create_session($pdo, $userId);
lb_notify_admins($pdo, 'New Love Brain Member', $name . ' (' . $email . ') just signed up.', '/dash');
lb_json(['ok' => true, 'user' => lb_public_user($user)]);
