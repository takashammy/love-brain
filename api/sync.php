<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

$pdo = lb_db();
$user = lb_current_user($pdo);
if (!$user) {
    lb_json(['ok' => false, 'error' => 'Not signed in.'], 401);
}

$userId = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->prepare('SELECT state_json, updated_at FROM user_state WHERE user_id = :uid LIMIT 1');
    $stmt->execute([':uid' => $userId]);
    $row = $stmt->fetch();
    if (!$row) {
        lb_json(['ok' => true, 'state' => null, 'updatedAt' => 0]);
    }
    $decoded = json_decode((string)$row['state_json'], true);
    lb_json([
        'ok' => true,
        'state' => is_array($decoded) ? $decoded : null,
        'updatedAt' => (int)$row['updated_at'],
    ]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = lb_read_json();
    $state = $body['state'] ?? null;
    if (!is_array($state)) {
        lb_json(['ok' => false, 'error' => 'Invalid state payload.'], 400);
    }

    $clean = [
        'logs' => is_array($state['logs'] ?? null) ? $state['logs'] : [],
        'saved' => is_array($state['saved'] ?? null) ? array_values(array_unique($state['saved'])) : [],
        'unlocked' => is_array($state['unlocked'] ?? null) ? array_values(array_unique($state['unlocked'])) : [],
        'weeklyNote' => is_string($state['weeklyNote'] ?? null) ? $state['weeklyNote'] : '',
        'bilingual' => isset($state['bilingual']) ? (bool)$state['bilingual'] : true,
        'script' => ($state['script'] ?? 'tc') === 'sc' ? 'sc' : 'tc',
    ];

    $encoded = json_encode($clean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($encoded === false || strlen($encoded) > 524288) {
        lb_json(['ok' => false, 'error' => 'Sync payload is too large.'], 413);
    }

    $now = time();
    $exists = $pdo->prepare('SELECT 1 FROM user_state WHERE user_id = :uid LIMIT 1');
    $exists->execute([':uid' => $userId]);
    if ($exists->fetchColumn()) {
        $upd = $pdo->prepare('UPDATE user_state SET state_json = :json, updated_at = :now WHERE user_id = :uid');
        $upd->execute([':json' => $encoded, ':now' => $now, ':uid' => $userId]);
    } else {
        $ins = $pdo->prepare('INSERT INTO user_state (user_id, state_json, updated_at) VALUES (:uid, :json, :now)');
        $ins->execute([':uid' => $userId, ':json' => $encoded, ':now' => $now]);
    }

    lb_json(['ok' => true, 'updatedAt' => $now]);
}

lb_json(['ok' => false, 'error' => 'Method not allowed'], 405);
