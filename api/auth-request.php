<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    lb_json(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$body = lb_read_json();
$email = lb_normalize_email((string)($body['email'] ?? ''));
$name = lb_clean_name((string)($body['name'] ?? ''));
$mode = (string)($body['mode'] ?? 'signup');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    lb_json(['ok' => false, 'error' => 'Please enter a valid email address.'], 400);
}

$pdo = lb_db();
$stmt = $pdo->prepare('SELECT id, name FROM users WHERE email = :email LIMIT 1');
$stmt->execute([':email' => $email]);
$existing = $stmt->fetch();

if (!$existing && $mode === 'signup' && $name === '') {
    lb_json(['ok' => false, 'error' => 'Please enter your first name.'], 400);
}

$displayName = $name !== '' ? $name : (string)($existing['name'] ?? '');

$token = bin2hex(random_bytes(32));
$tokenHash = hash('sha256', $token);
$now = time();
$expiresAt = $now + LB_MAGIC_TTL;

$ins = $pdo->prepare('
    INSERT INTO magic_links (token_hash, email, name, expires_at, created_at)
    VALUES (:hash, :email, :name, :expires_at, :created_at)
');
$ins->execute([
    ':hash' => $tokenHash,
    ':email' => $email,
    ':name' => $displayName,
    ':expires_at' => $expiresAt,
    ':created_at' => $now,
]);

$redirect = strtolower(trim((string)($body['redirect'] ?? 'app')));
$targetPath = ($redirect === 'dash' && $email === LB_MASTER_ADMIN_EMAIL) ? '/dash' : '/app';
$magicUrl = lb_app_url() . $targetPath . '?magic=' . urlencode($token);
$cfg = lb_config();

if (!empty($cfg['dev_mode'])) {
    lb_json([
        'ok' => true,
        'existingUser' => (bool)$existing,
        'devMagicLink' => $magicUrl,
        'message' => 'Magic link created (local preview mode).',
    ]);
}

$sent = lb_send_magic_link_email($email, $displayName, $magicUrl);
if (!$sent['ok']) {
    $mailErr = (string)($sent['error'] ?? 'unknown error');
    error_log('Love Brain magic-link email failed: ' . $mailErr);
    lb_json([
        'ok' => false,
        'error' => 'We could not send your sign-in email right now. Please try again in a moment.',
    ], 500);
}

lb_json([
    'ok' => true,
    'existingUser' => (bool)$existing,
    'message' => 'Check your inbox for your sign-in link.',
]);
