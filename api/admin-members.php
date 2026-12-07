<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    lb_json(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$pdo = lb_db();
lb_require_master_admin($pdo);

$q = trim((string)($_GET['q'] ?? ''));
$filter = strtolower(trim((string)($_GET['filter'] ?? 'all')));
$allowedFilters = ['all', 'pro', 'free', 'monthly', 'yearly', 'manual', 'promo', 'admin', 'active7d'];
if (!in_array($filter, $allowedFilters, true)) {
    $filter = 'all';
}

$page = max(1, (int)($_GET['page'] ?? 1));
$limit = (int)($_GET['limit'] ?? 25);
if ($limit < 1) {
    $limit = 25;
} elseif ($limit > 100) {
    $limit = 100;
}
$offset = ($page - 1) * $limit;

$where = [];
$params = [];

if ($q !== '') {
    $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], strtolower($q));
    $like = '%' . $escaped . '%';
    $where[] = "(LOWER(u.email) LIKE :q_email ESCAPE '!' OR LOWER(u.name) LIKE :q_name ESCAPE '!')";
    $params[':q_email'] = $like;
    $params[':q_name'] = $like;
}

if ($filter === 'pro') {
    $where[] = "u.membership = 'pro'";
} elseif ($filter === 'free') {
    $where[] = "(u.membership != 'pro' OR u.membership IS NULL)";
} elseif ($filter === 'monthly') {
    $where[] = "u.membership = 'pro' AND u.plan = 'monthly'";
} elseif ($filter === 'yearly') {
    $where[] = "u.membership = 'pro' AND u.plan = 'yearly'";
} elseif ($filter === 'manual') {
    $where[] = "u.membership = 'pro' AND u.plan = 'manual'";
} elseif ($filter === 'promo') {
    $where[] = "u.membership = 'pro' AND u.plan = 'promo'";
} elseif ($filter === 'admin') {
    $where[] = "u.plan = 'admin'";
} elseif ($filter === 'active7d') {
    $where[] = 'us.updated_at >= :cutoff7d';
    $params[':cutoff7d'] = time() - (7 * 86400);
}

$whereSql = empty($where) ? '' : ('WHERE ' . implode(' AND ', $where));

$countSql = "
    SELECT COUNT(*)
    FROM users u
    LEFT JOIN user_state us ON us.user_id = u.id
    {$whereSql}
";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$total = (int)($countStmt->fetchColumn() ?: 0);
$pages = max(1, (int)ceil($total / $limit));

$listSql = "
    SELECT
        u.id,
        u.email,
        u.name,
        u.membership,
        u.plan,
        u.stripe_customer_id,
        u.stripe_subscription_id,
        u.current_period_end,
        u.created_at,
        u.updated_at,
        us.state_json,
        us.updated_at AS state_updated_at,
        (SELECT MAX(s.created_at) FROM sessions s WHERE s.user_id = u.id) AS last_session_at
    FROM users u
    LEFT JOIN user_state us ON us.user_id = u.id
    {$whereSql}
    ORDER BY
        CASE WHEN u.plan = 'admin' THEN 0 ELSE 1 END ASC,
        u.created_at DESC,
        u.id DESC
    LIMIT :limit OFFSET :offset
";
$listStmt = $pdo->prepare($listSql);
foreach ($params as $key => $val) {
    $listStmt->bindValue($key, $val);
}
$listStmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$listStmt->execute();
$rows = $listStmt->fetchAll();

$members = [];
foreach ($rows as $row) {
    $stateUpdated = !empty($row['state_updated_at']) ? (int)$row['state_updated_at'] : 0;
    $lastSession = !empty($row['last_session_at']) ? (int)$row['last_session_at'] : 0;
    $lastActive = max($stateUpdated, $lastSession);

    $name = trim((string)($row['name'] ?? ''));
    if ($name === '') {
        $name = explode('@', (string)$row['email'])[0] ?: 'Member';
    }

    $members[] = [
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
    ];
}

lb_json([
    'ok' => true,
    'total' => $total,
    'page' => $page,
    'limit' => $limit,
    'pages' => $pages,
    'members' => $members,
]);
