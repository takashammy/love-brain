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
    $stmt = $pdo->prepare('
        SELECT id, service_type, format, whatsapp, preferred_time, notes, promo_code, promo_offer, status, created_at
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
            'whatsapp' => (string)($r['whatsapp'] ?? ''),
            'preferredTime' => (string)$r['preferred_time'],
            'notes' => (string)$r['notes'],
            'promoCode' => (string)($r['promo_code'] ?? ''),
            'promoOffer' => (string)($r['promo_offer'] ?? ''),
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

$serviceType = trim((string)($body['serviceType'] ?? ''));
if (!in_array($serviceType, $allowedServices, true)) {
    lb_json(['ok' => false, 'error' => 'Please choose a coaching service.'], 400);
}

// All coaching sessions are in-person in Hong Kong.
$format = 'In-Person (Hong Kong)';

$whatsapp = trim((string)($body['whatsapp'] ?? ''));
$digits = preg_replace('/\D+/', '', $whatsapp);
if ($whatsapp === '' || strlen($digits) < 7 || strlen($whatsapp) > 40) {
    lb_json(['ok' => false, 'error' => 'Please enter a valid WhatsApp number.'], 400);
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
$appliedPromoCode = '';
$appliedPromoOffer = '';
$appliedPromoId = null;

$rawPromo = strtoupper(trim((string)($body['promoCode'] ?? '')));
if ($rawPromo !== '') {
    $pStmt = $pdo->prepare('SELECT * FROM promo_codes WHERE code = :code LIMIT 1');
    $pStmt->execute([':code' => $rawPromo]);
    $promo = $pStmt->fetch();
    if (!$promo || (int)($promo['active'] ?? 0) !== 1) {
        lb_json(['ok' => false, 'error' => 'That promo code is not valid.'], 400);
    }
    if (($promo['promo_type'] ?? 'app_pro') !== 'coaching') {
        lb_json(['ok' => false, 'error' => 'That promo code is for app Premium membership — enter it under Profile instead.'], 400);
    }
    if (!empty($promo['expires_at']) && (int)$promo['expires_at'] < $now) {
        lb_json(['ok' => false, 'error' => 'That promo code has expired.'], 400);
    }
    if ($promo['max_uses'] !== null && (int)$promo['used_count'] >= (int)$promo['max_uses']) {
        lb_json(['ok' => false, 'error' => 'That promo code has reached its redemption limit.'], 400);
    }
    $appliedPromoId = (int)$promo['id'];
    $appliedPromoCode = (string)$promo['code'];
    $appliedPromoOffer = (string)($promo['offer_label'] ?: $promo['discount_value'] ?: 'Coaching offer');
}

$pdo->beginTransaction();
try {
    $pdo->prepare("
        INSERT INTO service_bookings (user_id, user_name, user_email, service_type, format, whatsapp, preferred_time, notes, promo_code, promo_offer, status, admin_notes, created_at, updated_at)
        VALUES (:uid, :uname, :uemail, :stype, :fmt, :wa, :ptime, :notes, :pcode, :poffer, 'pending', '', :now, :now2)
    ")->execute([
        ':uid' => $userId,
        ':uname' => (string)($user['name'] ?? ''),
        ':uemail' => (string)($user['email'] ?? ''),
        ':stype' => $serviceType,
        ':fmt' => $format,
        ':wa' => $whatsapp,
        ':ptime' => $preferredTime,
        ':notes' => $notes,
        ':pcode' => $appliedPromoCode,
        ':poffer' => $appliedPromoOffer,
        ':now' => $now,
        ':now2' => $now,
    ]);
    $id = (int)$pdo->lastInsertId();

    if ($appliedPromoId !== null) {
        $pdo->prepare('UPDATE promo_codes SET used_count = used_count + 1 WHERE id = :pid')
            ->execute([':pid' => $appliedPromoId]);
    }
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    lb_json(['ok' => false, 'error' => 'Could not submit your booking request right now.'], 500);
}

lb_notify_admins($pdo, 'New Coaching Booking', ((string)($user['name'] ?: $user['email'])) . ' requested ' . $serviceType . ' (' . $preferredTime . ')', '/dash');

$msg = $appliedPromoCode !== ''
    ? "Booking request received with promo {$appliedPromoCode} ({$appliedPromoOffer}). We will reach out via WhatsApp to confirm your session."
    : 'Booking request received. We will reach out via WhatsApp to confirm your session.';

lb_json([
    'ok' => true,
    'message' => $msg,
    'booking' => [
        'id' => $id,
        'serviceType' => $serviceType,
        'format' => $format,
        'whatsapp' => $whatsapp,
        'preferredTime' => $preferredTime,
        'notes' => $notes,
        'promoCode' => $appliedPromoCode,
        'promoOffer' => $appliedPromoOffer,
        'status' => 'pending',
        'createdAt' => $now,
    ],
]);
