<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    lb_json(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$pdo = lb_db();
lb_require_master_admin($pdo);

$userId = (int)($_GET['id'] ?? 0);
if ($userId <= 0) {
    lb_json(['ok' => false, 'error' => 'Invalid member ID.'], 400);
}

$stmt = $pdo->prepare('
    SELECT
        u.id, u.email, u.name, u.membership, u.plan,
        u.stripe_customer_id, u.stripe_subscription_id, u.current_period_end,
        u.created_at, u.updated_at,
        us.state_json, us.updated_at AS state_updated_at
    FROM users u
    LEFT JOIN user_state us ON us.user_id = u.id
    WHERE u.id = :id
    LIMIT 1
');
$stmt->execute([':id' => $userId]);
$row = $stmt->fetch();
if (!$row) {
    lb_json(['ok' => false, 'error' => 'Member not found.'], 404);
}

$state = [];
if (!empty($row['state_json'])) {
    $decoded = json_decode((string)$row['state_json'], true);
    if (is_array($decoded)) {
        $state = $decoded;
    }
}

$savedIds = [];
if (isset($state['saved']) && is_array($state['saved'])) {
    foreach ($state['saved'] as $sid) {
        if (is_string($sid) && $sid !== '') {
            $savedIds[$sid] = true;
        }
    }
}

$bookMap = [];
$activeDays = [];

if (isset($state['logs']) && is_array($state['logs'])) {
    foreach ($state['logs'] as $dateIso => $dayEntries) {
        if (!is_string($dateIso) || !is_array($dayEntries)) {
            continue;
        }
        $dayHadActivity = false;
        foreach ($dayEntries as $bookId => $entry) {
            if (!is_string($bookId) || $bookId === '' || !is_array($entry)) {
                continue;
            }
            $didRead = !empty($entry['read']);
            $didPractice = !empty($entry['practice']);
            $hasNote = isset($entry['note']) && trim((string)$entry['note']) !== '';
            if (!$didRead && !$didPractice && !$hasNote) {
                continue;
            }
            $dayHadActivity = true;
            if (!isset($bookMap[$bookId])) {
                $bookMap[$bookId] = [
                    'bookId' => $bookId,
                    'dates' => [],
                    'lastDate' => $dateIso,
                    'read' => false,
                    'practiced' => false,
                    'hasNote' => false,
                    'saved' => isset($savedIds[$bookId]),
                ];
            }
            $bookMap[$bookId]['dates'][] = $dateIso;
            if ($dateIso > $bookMap[$bookId]['lastDate']) {
                $bookMap[$bookId]['lastDate'] = $dateIso;
            }
            if ($didRead) {
                $bookMap[$bookId]['read'] = true;
            }
            if ($didPractice) {
                $bookMap[$bookId]['practiced'] = true;
            }
            if ($hasNote) {
                $bookMap[$bookId]['hasNote'] = true;
            }
        }
        if ($dayHadActivity) {
            $activeDays[$dateIso] = true;
        }
    }
}

// Include any daily books recorded in unlocked[] even if no explicit log entry exists yet
if (isset($state['unlocked']) && is_array($state['unlocked'])) {
    foreach ($state['unlocked'] as $bookId) {
        if (!is_string($bookId) || $bookId === '') {
            continue;
        }
        if (!isset($bookMap[$bookId])) {
            $bookMap[$bookId] = [
                'bookId' => $bookId,
                'dates' => [],
                'lastDate' => '',
                'read' => true,
                'practiced' => false,
                'hasNote' => false,
                'saved' => isset($savedIds[$bookId]),
            ];
        }
    }
}

$readBooks = array_values($bookMap);
usort($readBooks, static function (array $a, array $b): int {
    return strcmp($b['lastDate'], $a['lastDate']);
});
foreach ($readBooks as &$rb) {
    $rb['dates'] = array_values(array_unique($rb['dates']));
    rsort($rb['dates']);
}
unset($rb);

$practicedCount = 0;
foreach ($readBooks as $rb) {
    if ($rb['practiced']) {
        $practicedCount++;
    }
}

lb_json([
    'ok' => true,
    'member' => [
        'id' => (int)$row['id'],
        'email' => (string)$row['email'],
        'name' => trim((string)($row['name'] ?? '')) ?: (explode('@', (string)$row['email'])[0] ?: 'Reader'),
        'membership' => ($row['membership'] ?? 'free') === 'pro' ? 'pro' : 'free',
        'plan' => $row['plan'] ?: null,
        'isMasterAdmin' => lb_normalize_email((string)$row['email']) === LB_MASTER_ADMIN_EMAIL,
        'hasActiveStripeSub' => !empty($row['stripe_subscription_id']),
        'currentPeriodEnd' => !empty($row['current_period_end']) ? (int)$row['current_period_end'] : null,
        'createdAt' => (int)$row['created_at'],
        'lastSyncedAt' => !empty($row['state_updated_at']) ? (int)$row['state_updated_at'] : null,
    ],
    'stats' => [
        'booksRead' => count($readBooks),
        'practicedCount' => $practicedCount,
        'activeDays' => count($activeDays),
        'savedCount' => count($savedIds),
    ],
    'readBooks' => $readBooks,
    'savedBookIds' => array_keys($savedIds),
]);
