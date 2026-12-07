<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    lb_json(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$pdo = lb_db();
lb_require_master_admin($pdo);
lb_verify_same_origin();

$body = lb_read_json();
$userId = (int)($body['userId'] ?? 0);
$action = strtolower(trim((string)($body['action'] ?? '')));

if ($userId <= 0 || !in_array($action, ['grant_pro', 'revoke_pro'], true)) {
    lb_json(['ok' => false, 'error' => 'Provide a valid userId and action (grant_pro or revoke_pro).'], 400);
}

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $userId]);
$target = $stmt->fetch();
if (!$target) {
    lb_json(['ok' => false, 'error' => 'Member not found.'], 404);
}

if (lb_is_master_admin($target) || ($target['plan'] ?? '') === 'admin') {
    lb_json(['ok' => false, 'error' => 'The Master Admin account cannot be modified or revoked.'], 403);
}

$now = time();
$warning = null;

if ($action === 'grant_pro') {
    $upd = $pdo->prepare("
        UPDATE users
        SET membership = 'pro',
            plan = 'manual',
            updated_at = :now
        WHERE id = :id
    ");
    $upd->execute([
        ':now' => $now,
        ':id' => $userId,
    ]);
} else {
    if (($target['membership'] ?? 'free') === 'pro' && !empty($target['stripe_subscription_id'])) {
        $warning = 'This member has a Stripe subscription on file. Revoking Premium here updates Love Brain immediately, but please also cancel their subscription in Stripe Dashboard so they are not billed again.';
    }
    $upd = $pdo->prepare("
        UPDATE users
        SET membership = 'free',
            plan = NULL,
            updated_at = :now
        WHERE id = :id
    ");
    $upd->execute([
        ':now' => $now,
        ':id' => $userId,
    ]);
}

$reload = $pdo->prepare('
    SELECT
        u.*,
        us.state_json,
        us.updated_at AS state_updated_at,
        (SELECT MAX(s.created_at) FROM sessions s WHERE s.user_id = u.id) AS last_session_at
    FROM users u
    LEFT JOIN user_state us ON us.user_id = u.id
    WHERE u.id = :id
    LIMIT 1
');
$reload->execute([':id' => $userId]);
$row = $reload->fetch() ?: $target;

$stateUpdated = !empty($row['state_updated_at']) ? (int)$row['state_updated_at'] : 0;
$lastSession = !empty($row['last_session_at']) ? (int)$row['last_session_at'] : 0;
$lastActive = max($stateUpdated, $lastSession);
$name = trim((string)($row['name'] ?? ''));
if ($name === '') {
    $name = explode('@', (string)$row['email'])[0] ?: 'Member';
}

lb_json([
    'ok' => true,
    'action' => $action,
    'warning' => $warning,
    'member' => [
        'id' => (int)$row['id'],
        'email' => (string)$row['email'],
        'name' => $name,
        'membership' => ($row['membership'] ?? 'free') === 'pro' ? 'pro' : 'free',
        'plan' => $row['plan'] ?: null,
        'isMasterAdmin' => lb_is_master_admin($row),
        'hasStripeBilling' => !empty($row['stripe_customer_id']),
        'hasActiveStripeSub' => (($row['membership'] ?? 'free') === 'pro' && !empty($row['stripe_subscription_id'])),
        'currentPeriodEnd' => !empty($row['current_period_end']) ? (int)$row['current_period_end'] : null,
        'createdAt' => (int)$row['created_at'],
        'updatedAt' => (int)$row['updated_at'],
        'lastActiveAt' => $lastActive > 0 ? $lastActive : null,
        'reading' => lb_summarize_user_state(isset($row['state_json']) ? (string)$row['state_json'] : null),
    ],
]);
