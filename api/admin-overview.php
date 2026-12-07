<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    lb_json(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$pdo = lb_db();
$admin = lb_require_master_admin($pdo);

$now = time();
$cutoff7d = $now - (7 * 86400);
$cutoff30d = $now - (30 * 86400);

$userStatsStmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total_users,
        SUM(CASE WHEN membership = 'pro' THEN 1 ELSE 0 END) AS pro_users,
        SUM(CASE WHEN membership != 'pro' OR membership IS NULL THEN 1 ELSE 0 END) AS free_users,
        SUM(CASE WHEN membership = 'pro' AND plan = 'monthly' THEN 1 ELSE 0 END) AS monthly_users,
        SUM(CASE WHEN membership = 'pro' AND plan = 'yearly' THEN 1 ELSE 0 END) AS yearly_users,
        SUM(CASE WHEN membership = 'pro' AND plan = 'manual' THEN 1 ELSE 0 END) AS manual_pro_users,
        SUM(CASE WHEN membership = 'pro' AND plan = 'promo' THEN 1 ELSE 0 END) AS promo_pro_users,
        SUM(CASE WHEN plan = 'admin' THEN 1 ELSE 0 END) AS admin_users,
        SUM(CASE WHEN created_at >= :cutoff7d THEN 1 ELSE 0 END) AS new_users_7d,
        SUM(CASE WHEN created_at >= :cutoff30d THEN 1 ELSE 0 END) AS new_users_30d
    FROM users
");
$userStatsStmt->execute([
    ':cutoff7d' => $cutoff7d,
    ':cutoff30d' => $cutoff30d,
]);
$u = $userStatsStmt->fetch() ?: [];

$stateStatsStmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total_synced,
        SUM(CASE WHEN updated_at >= :cutoff7d THEN 1 ELSE 0 END) AS active_7d,
        SUM(CASE WHEN updated_at >= :cutoff30d THEN 1 ELSE 0 END) AS active_30d
    FROM user_state
");
$stateStatsStmt->execute([
    ':cutoff7d' => $cutoff7d,
    ':cutoff30d' => $cutoff30d,
]);
$s = $stateStatsStmt->fetch() ?: [];

$sessionStmt = $pdo->prepare('SELECT COUNT(*) AS cnt FROM sessions WHERE expires_at > :now');
$sessionStmt->execute([':now' => $now]);
$activeSessions = (int)($sessionStmt->fetchColumn() ?: 0);

$totalUsers = (int)($u['total_users'] ?? 0);
$proUsers = (int)($u['pro_users'] ?? 0);
$freeUsers = (int)($u['free_users'] ?? 0);
$monthlyUsers = (int)($u['monthly_users'] ?? 0);
$yearlyUsers = (int)($u['yearly_users'] ?? 0);
$manualProUsers = (int)($u['manual_pro_users'] ?? 0);
$adminUsers = (int)($u['admin_users'] ?? 0);

$monthlyRevenueHkd = $monthlyUsers * 30;
$yearlyRevenueHkd = $yearlyUsers * 300;
$estimatedMrrHkd = ($monthlyUsers * 30) + ($yearlyUsers * 25);
$estimatedArrHkd = ($monthlyUsers * 360) + ($yearlyUsers * 300);

lb_json([
    'ok' => true,
    'admin' => lb_public_user($admin),
    'stats' => [
        'totalUsers' => $totalUsers,
        'freeUsers' => $freeUsers,
        'proUsers' => $proUsers,
        'monthlyUsers' => $monthlyUsers,
        'yearlyUsers' => $yearlyUsers,
        'manualProUsers' => $manualProUsers,
        'promoProUsers' => (int)($u['promo_pro_users'] ?? 0),
        'adminUsers' => $adminUsers,
        'estimatedMrrHkd' => $estimatedMrrHkd,
        'estimatedArrHkd' => $estimatedArrHkd,
        'monthlyRevenueHkd' => $monthlyRevenueHkd,
        'yearlyRevenueHkd' => $yearlyRevenueHkd,
        'activeReaders7d' => (int)($s['active_7d'] ?? 0),
        'activeReaders30d' => (int)($s['active_30d'] ?? 0),
        'totalSyncedUsers' => (int)($s['total_synced'] ?? 0),
        'newUsers7d' => (int)($u['new_users_7d'] ?? 0),
        'newUsers30d' => (int)($u['new_users_30d'] ?? 0),
        'totalActiveSessions' => $activeSessions,
    ],
]);
