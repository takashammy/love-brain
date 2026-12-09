<?php
declare(strict_types=1);

require_once __DIR__ . '/push-lib.php';

$pdo = lb_db();
$user = lb_current_user($pdo);
if (!$user) {
    lb_json(['ok' => false, 'error' => 'Please log in first.'], 401);
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$userId = (int)$user['id'];

if ($method === 'GET') {
    $scope = strtolower(trim((string)($_GET['scope'] ?? 'app')));
    if ($scope === 'dash' && !lb_is_master_admin($user)) {
        lb_json(['ok' => false, 'error' => 'Master Admin required.'], 403);
    }
    if (!in_array($scope, ['app', 'dash'], true)) {
        $scope = 'app';
    }
    $vapid = lb_vapid_keys($pdo);
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM push_subscriptions WHERE user_id = :uid AND scope = :scope AND enabled = 1');
    $stmt->execute([':uid' => $userId, ':scope' => $scope]);
    $count = (int)$stmt->fetchColumn();

    lb_json([
        'ok' => true,
        'publicKey' => $vapid['publicKey'],
        'subscribed' => $count > 0,
    ]);
}

if ($method !== 'POST') {
    lb_json(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$body = lb_read_json();
$action = strtolower(trim((string)($body['action'] ?? 'subscribe')));
$scope = strtolower(trim((string)($body['scope'] ?? 'app')));
if ($scope === 'dash' && !lb_is_master_admin($user)) {
    lb_json(['ok' => false, 'error' => 'Master Admin required.'], 403);
}
if (!in_array($scope, ['app', 'dash'], true)) {
    $scope = 'app';
}

if ($action === 'unsubscribe') {
    $endpoint = trim((string)($body['endpoint'] ?? ''));
    if ($endpoint !== '') {
        $pdo->prepare('DELETE FROM push_subscriptions WHERE user_id = :uid AND endpoint = :ep')
            ->execute([':uid' => $userId, ':ep' => $endpoint]);
    } else {
        $pdo->prepare('DELETE FROM push_subscriptions WHERE user_id = :uid AND scope = :scope')
            ->execute([':uid' => $userId, ':scope' => $scope]);
    }
    lb_json(['ok' => true, 'subscribed' => false]);
}

$sub = is_array($body['subscription'] ?? null) ? $body['subscription'] : [];
$endpoint = trim((string)($sub['endpoint'] ?? ''));
$keys = is_array($sub['keys'] ?? null) ? $sub['keys'] : [];
$p256dh = trim((string)($keys['p256dh'] ?? ''));
$auth = trim((string)($keys['auth'] ?? ''));

if ($endpoint === '' || $p256dh === '' || $auth === '' || !str_starts_with($endpoint, 'https://')) {
    lb_json(['ok' => false, 'error' => 'Invalid push subscription data.'], 400);
}

$lang = strtolower(trim((string)($body['lang'] ?? 'en')));
if (!in_array($lang, ['en', 'tc', 'sc'], true)) {
    $lang = 'en';
}

$now = time();
$exists = $pdo->prepare('SELECT id FROM push_subscriptions WHERE endpoint = :ep LIMIT 1');
$exists->execute([':ep' => $endpoint]);
$row = $exists->fetch();

if ($row) {
    $pdo->prepare('
        UPDATE push_subscriptions
        SET user_id = :uid, scope = :scope, p256dh = :p256dh, auth = :auth, lang = :lang, enabled = 1, updated_at = :now
        WHERE id = :id
    ')->execute([
        ':uid' => $userId,
        ':scope' => $scope,
        ':p256dh' => $p256dh,
        ':auth' => $auth,
        ':lang' => $lang,
        ':now' => $now,
        ':id' => (int)$row['id'],
    ]);
} else {
    $pdo->prepare('
        INSERT INTO push_subscriptions (user_id, scope, endpoint, p256dh, auth, lang, enabled, created_at, updated_at)
        VALUES (:uid, :scope, :ep, :p256dh, :auth, :lang, 1, :now, :now2)
    ')->execute([
        ':uid' => $userId,
        ':scope' => $scope,
        ':ep' => $endpoint,
        ':p256dh' => $p256dh,
        ':auth' => $auth,
        ':lang' => $lang,
        ':now' => $now,
        ':now2' => $now,
    ]);
}

lb_json(['ok' => true, 'subscribed' => true]);
