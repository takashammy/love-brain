<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

$pdo = lb_db();
lb_require_master_admin($pdo);

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $status = strtolower(trim((string)($_GET['status'] ?? 'all')));
    $allowed = ['all', 'pending', 'confirmed', 'completed', 'cancelled'];
    if (!in_array($status, $allowed, true)) {
        $status = 'all';
    }

    $where = $status === 'all' ? '' : 'WHERE status = :status';
    $stmt = $pdo->prepare("
        SELECT id, user_id, user_name, user_email, service_type, format, whatsapp, preferred_time, notes, promo_code, promo_offer, status, admin_notes, created_at, updated_at
        FROM service_bookings
        {$where}
        ORDER BY
            CASE WHEN status = 'pending' THEN 0 WHEN status = 'confirmed' THEN 1 ELSE 2 END ASC,
            created_at DESC,
            id DESC
        LIMIT 200
    ");
    if ($status !== 'all') {
        $stmt->execute([':status' => $status]);
    } else {
        $stmt->execute();
    }
    $rows = $stmt->fetchAll();

    $countsRow = $pdo->query("
        SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending,
            SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) AS confirmed,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed,
            SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled
        FROM service_bookings
    ")->fetch() ?: [];

    $list = [];
    foreach ($rows as $r) {
        $list[] = [
            'id' => (int)$r['id'],
            'userId' => (int)$r['user_id'],
            'userName' => trim((string)($r['user_name'] ?? '')) ?: 'Reader',
            'userEmail' => (string)$r['user_email'],
            'serviceType' => (string)$r['service_type'],
            'format' => (string)$r['format'],
            'whatsapp' => (string)($r['whatsapp'] ?? ''),
            'preferredTime' => (string)$r['preferred_time'],
            'notes' => (string)$r['notes'],
            'promoCode' => (string)($r['promo_code'] ?? ''),
            'promoOffer' => (string)($r['promo_offer'] ?? ''),
            'status' => (string)$r['status'],
            'adminNotes' => (string)$r['admin_notes'],
            'createdAt' => (int)$r['created_at'],
            'updatedAt' => (int)$r['updated_at'],
        ];
    }

    lb_json([
        'ok' => true,
        'counts' => [
            'total' => (int)($countsRow['total'] ?? 0),
            'pending' => (int)($countsRow['pending'] ?? 0),
            'confirmed' => (int)($countsRow['confirmed'] ?? 0),
            'completed' => (int)($countsRow['completed'] ?? 0),
            'cancelled' => (int)($countsRow['cancelled'] ?? 0),
        ],
        'bookings' => $list,
    ]);
}

if ($method !== 'POST') {
    lb_json(['ok' => false, 'error' => 'Method not allowed'], 405);
}

lb_verify_same_origin();
$body = lb_read_json();
$action = strtolower(trim((string)($body['action'] ?? 'update')));
$id = (int)($body['id'] ?? 0);
if ($id <= 0) {
    lb_json(['ok' => false, 'error' => 'Invalid booking ID.'], 400);
}

if ($action === 'delete') {
    $pdo->prepare('DELETE FROM service_bookings WHERE id = :id')->execute([':id' => $id]);
    lb_json(['ok' => true, 'message' => 'Booking removed.']);
}

$status = strtolower(trim((string)($body['status'] ?? '')));
$allowedStatuses = ['pending', 'confirmed', 'completed', 'cancelled'];
if (!in_array($status, $allowedStatuses, true)) {
    lb_json(['ok' => false, 'error' => 'Invalid booking status.'], 400);
}

$adminNotes = trim((string)($body['adminNotes'] ?? ''));
if (strlen($adminNotes) > 2000) {
    $adminNotes = substr($adminNotes, 0, 2000);
}

$pdo->prepare('
    UPDATE service_bookings
    SET status = :status, admin_notes = :notes, updated_at = :now
    WHERE id = :id
')->execute([
    ':status' => $status,
    ':notes' => $adminNotes,
    ':now' => time(),
    ':id' => $id,
]);

lb_json(['ok' => true, 'message' => 'Booking updated.']);
