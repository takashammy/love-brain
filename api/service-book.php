<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

$pdo = lb_db();
$user = lb_current_user($pdo);
if (!$user) {
    lb_json(['ok' => false, 'error' => 'Please log in first.'], 401);
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$userId = (int)$user['id'];

if ($method === 'GET') {
    $stmt = $pdo->prepare('
        SELECT id, service_type, format, preferred_time, notes, status, created_at
        FROM service_bookings
        WHERE user_id = :uid
        ORDER BY created_at DESC, id DESC
        LIMIT 25
    ');
    $stmt->execute([':uid' => $userId]);
    $rows = $stmt->fetchAll();

    $list = [];
    foreach ($rows as $r) {
        $list[] = [
            'id' => (int)$r['id'],
            'serviceType' => (string)$r['service_type'],
            'format' => (string)$r['format'],
            'preferredTime' => (string)$r['preferred_time'],
            'notes' => (string)$r['notes'],
            'status' => (string)$r['status'],
            'createdAt' => (int)$r['created_at'],
        ];
    }
    lb_json(['ok' => true, 'bookings' => $list]);
}

if ($method !== 'POST') {
    lb_json(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$body = lb_read_json();
$allowedServices = [
    'Relationship Coaching',
    'Life Coaching',
    'Couples Session',
    'Breakup & Healing Support',
];
$allowedFormats = ['Online (Video / Voice)', 'In-Person (Hong Kong)'];

$serviceType = trim((string)($body['serviceType'] ?? ''));
if (!in_array($serviceType, $allowedServices, true)) {
    lb_json(['ok' => false, 'error' => 'Please choose a coaching service.'], 400);
}

$format = trim((string)($body['format'] ?? 'Online (Video / Voice)'));
if (!in_array($format, $allowedFormats, true)) {
    $format = 'Online (Video / Voice)';
}

$preferredTime = trim((string)($body['preferredTime'] ?? ''));
if ($preferredTime === '') {
    lb_json(['ok' => false, 'error' => 'Please share your preferred day or time.'], 400);
}
if (strlen($preferredTime) > 160) {
    $preferredTime = substr($preferredTime, 0, 160);
}

$notes = trim((string)($body['notes'] ?? ''));
if (strlen($notes) > 2000) {
    $notes = substr($notes, 0, 2000);
}

$now = time();
$pdo->prepare("
    INSERT INTO service_bookings (user_id, user_name, user_email, service_type, format, preferred_time, notes, status, admin_notes, created_at, updated_at)
    VALUES (:uid, :uname, :uemail, :stype, :fmt, :ptime, :notes, 'pending', '', :now, :now2)
")->execute([
    ':uid' => $userId,
    ':uname' => (string)($user['name'] ?? ''),
    ':uemail' => (string)($user['email'] ?? ''),
    ':stype' => $serviceType,
    ':fmt' => $format,
    ':ptime' => $preferredTime,
    ':notes' => $notes,
    ':now' => $now,
    ':now2' => $now,
]);

$id = (int)$pdo->lastInsertId();
lb_json([
    'ok' => true,
    'message' => 'Booking request received. We will reach out as soon as coaching opens.',
    'booking' => [
        'id' => $id,
        'serviceType' => $serviceType,
        'format' => $format,
        'preferredTime' => $preferredTime,
        'notes' => $notes,
        'status' => 'pending',
        'createdAt' => $now,
    ],
]);
