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
$rawCode = trim((string)($body['code'] ?? ''));
$code = strtoupper($rawCode);
if ($code === '' || strlen($code) > 64) {
    lb_json(['ok' => false, 'error' => 'Please enter a valid promo code.'], 400);
}

// Don't overwrite existing Premium access (paid, admin, complimentary, or active promo)
if (($user['membership'] ?? 'free') === 'pro') {
    lb_json(['ok' => false, 'error' => 'Your account already has Premium access.'], 400);
}

$now = time();
$stmt = $pdo->prepare('SELECT * FROM promo_codes WHERE code = :code LIMIT 1');
$stmt->execute([':code' => $code]);
$promo = $stmt->fetch();

if (!$promo || (int)($promo['active'] ?? 0) !== 1) {
    lb_json(['ok' => false, 'error' => 'That promo code is not valid.'], 404);
}
if (($promo['promo_type'] ?? 'app_pro') === 'coaching') {
    lb_json(['ok' => false, 'error' => 'That promo code is for Coaching Services — enter it on the Services tab.'], 400);
}

if (!empty($promo['expires_at']) && (int)$promo['expires_at'] < $now) {
    lb_json(['ok' => false, 'error' => 'That promo code has expired.'], 400);
}

if ($promo['max_uses'] !== null && (int)$promo['used_count'] >= (int)$promo['max_uses']) {
    lb_json(['ok' => false, 'error' => 'That promo code has reached its redemption limit.'], 400);
}

$promoId = (int)$promo['id'];
$userId = (int)$user['id'];
$days = max(1, (int)($promo['days'] ?? 7));

$usedStmt = $pdo->prepare('
    SELECT id FROM promo_redemptions
    WHERE promo_code_id = :pid AND user_id = :uid
    LIMIT 1
');
$usedStmt->execute([':pid' => $promoId, ':uid' => $userId]);
if ($usedStmt->fetch()) {
    lb_json(['ok' => false, 'error' => 'You have already used this promo code.'], 400);
}

$expiresAt = $now + ($days * 86400);

$pdo->beginTransaction();
try {
    $pdo->prepare('
        INSERT INTO promo_redemptions (promo_code_id, user_id, code, days, redeemed_at, expires_at)
        VALUES (:pid, :uid, :code, :days, :now, :exp)
    ')->execute([
        ':pid' => $promoId,
        ':uid' => $userId,
        ':code' => (string)$promo['code'],
        ':days' => $days,
        ':now' => $now,
        ':exp' => $expiresAt,
    ]);

    $pdo->prepare('
        UPDATE promo_codes
        SET used_count = used_count + 1
        WHERE id = :pid
    ')->execute([':pid' => $promoId]);

    $pdo->prepare("
        UPDATE users
        SET membership = 'pro', plan = 'promo', current_period_end = :exp, updated_at = :now
        WHERE id = :uid
    ")->execute([
        ':exp' => $expiresAt,
        ':now' => $now,
        ':uid' => $userId,
    ]);

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    lb_json(['ok' => false, 'error' => 'Could not apply that promo code right now. Please try again.'], 500);
}

$uStmt = $pdo->prepare('SELECT * FROM users WHERE id = :uid LIMIT 1');
$uStmt->execute([':uid' => $userId]);
$updatedUser = $uStmt->fetch() ?: $user;

$dayLabel = $days === 1 ? '1 day' : ($days . ' days');
lb_json([
    'ok' => true,
    'user' => lb_public_user($updatedUser),
    'code' => (string)$promo['code'],
    'days' => $days,
    'expiresAt' => $expiresAt,
    'message' => "Promo code applied — you now have Premium access for {$dayLabel}.",
]);
