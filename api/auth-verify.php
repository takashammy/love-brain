<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    lb_json(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$body = lb_read_json();
$token = trim((string)($body['token'] ?? ''));
if (strlen($token) < 32) {
    lb_json(['ok' => false, 'error' => 'That sign-in link is not valid.'], 400);
}

$pdo = lb_db();
$now = time();
$tokenHash = hash('sha256', $token);

$stmt = $pdo->prepare('
    SELECT id, email, name, expires_at, used_at
    FROM magic_links
    WHERE token_hash = :hash
    LIMIT 1
');
$stmt->execute([':hash' => $tokenHash]);
$link = $stmt->fetch();

if (!$link) {
    lb_json(['ok' => false, 'error' => 'That sign-in link is invalid or has expired.'], 400);
}
if (!empty($link['used_at'])) {
    lb_json(['ok' => false, 'error' => 'That sign-in link has already been used. Please request a fresh link.'], 400);
}
if ((int)$link['expires_at'] < $now) {
    lb_json(['ok' => false, 'error' => 'That sign-in link has expired. Please request a fresh link.'], 400);
}

$pdo->prepare('UPDATE magic_links SET used_at = :now WHERE id = :id')->execute([
    ':now' => $now,
    ':id' => (int)$link['id'],
]);

$email = lb_normalize_email((string)$link['email']);
$linkName = lb_clean_name((string)($link['name'] ?? ''));

$userStmt = $pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
$userStmt->execute([':email' => $email]);
$user = $userStmt->fetch();

$isMasterAdmin = ($email === LB_MASTER_ADMIN_EMAIL);

if (!$user) {
    $fallbackName = $isMasterAdmin ? 'Martin' : ($linkName !== '' ? $linkName : (explode('@', $email)[0] ?: 'You'));
    $ins = $pdo->prepare('
        INSERT INTO users (email, name, membership, plan, created_at, updated_at)
        VALUES (:email, :name, :membership, :plan, :created_at, :updated_at)
    ');
    $ins->execute([
        ':email' => $email,
        ':name' => $fallbackName,
        ':membership' => $isMasterAdmin ? 'pro' : 'free',
        ':plan' => $isMasterAdmin ? 'admin' : null,
        ':created_at' => $now,
        ':updated_at' => $now,
    ]);
    $userId = (int)$pdo->lastInsertId();
    $userStmt->execute([':email' => $email]);
    $user = $userStmt->fetch();
} else {
    $userId = (int)$user['id'];
    if ($isMasterAdmin) {
        $pdo->prepare('UPDATE users SET name = :name, membership = :membership, plan = :plan, updated_at = :now WHERE id = :id')->execute([
            ':name' => 'Martin',
            ':membership' => 'pro',
            ':plan' => 'admin',
            ':now' => $now,
            ':id' => $userId,
        ]);
        $user['name'] = 'Martin';
        $user['membership'] = 'pro';
        $user['plan'] = 'admin';
    } elseif ($linkName !== '' && trim((string)$user['name']) === '') {
        $pdo->prepare('UPDATE users SET name = :name, updated_at = :now WHERE id = :id')->execute([
            ':name' => $linkName,
            ':now' => $now,
            ':id' => $userId,
        ]);
        $user['name'] = $linkName;
    }
}

$sessionToken = bin2hex(random_bytes(32));
$sessionHash = hash('sha256', $sessionToken);
$sessionExpires = $now + LB_SESSION_TTL;

$pdo->prepare('
    INSERT INTO sessions (token_hash, user_id, expires_at, created_at)
    VALUES (:hash, :user_id, :expires_at, :created_at)
')->execute([
    ':hash' => $sessionHash,
    ':user_id' => $userId,
    ':expires_at' => $sessionExpires,
    ':created_at' => $now,
]);

lb_set_session_cookie($sessionToken, $sessionExpires);

lb_json([
    'ok' => true,
    'user' => lb_public_user($user),
]);
