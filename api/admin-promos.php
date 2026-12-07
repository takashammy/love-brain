<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

$pdo = lb_db();
lb_require_master_admin($pdo);

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $codes = $pdo->query('
        SELECT id, code, promo_type, days, discount_type, discount_value, offer_label, max_uses, used_count, active, expires_at, created_at
        FROM promo_codes
        ORDER BY active DESC, created_at DESC, id DESC
    ')->fetchAll();

    $redemptions = $pdo->query('
        SELECT
            r.id,
            r.code,
            r.days,
            r.redeemed_at,
            r.expires_at,
            u.id AS user_id,
            u.name AS user_name,
            u.email AS user_email,
            u.membership AS user_membership,
            u.plan AS user_plan
        FROM promo_redemptions r
        INNER JOIN users u ON u.id = r.user_id
        ORDER BY r.redeemed_at DESC, r.id DESC
        LIMIT 100
    ')->fetchAll();

    $now = time();
    $codeList = [];
    foreach ($codes as $c) {
        $ptype = (string)($c['promo_type'] ?? 'app_pro');
        $days = (int)($c['days'] ?? 0);
        $offerLabel = trim((string)($c['offer_label'] ?? ''));
        if ($offerLabel === '') {
            $offerLabel = $ptype === 'coaching'
                ? (trim((string)($c['discount_value'] ?? '')) ?: 'Coaching offer')
                : ($days . ($days === 1 ? ' day Premium' : ' days Premium'));
        }
        $codeList[] = [
            'id' => (int)$c['id'],
            'code' => (string)$c['code'],
            'promoType' => $ptype,
            'days' => $days,
            'discountType' => $c['discount_type'] ?: null,
            'discountValue' => (string)($c['discount_value'] ?? ''),
            'offerLabel' => $offerLabel,
            'maxUses' => $c['max_uses'] !== null ? (int)$c['max_uses'] : null,
            'usedCount' => (int)$c['used_count'],
            'active' => (int)$c['active'] === 1,
            'expiresAt' => $c['expires_at'] !== null ? (int)$c['expires_at'] : null,
            'createdAt' => (int)$c['created_at'],
        ];
    }

    $redemptionList = [];
    foreach ($redemptions as $r) {
        $exp = (int)$r['expires_at'];
        $redemptionList[] = [
            'id' => (int)$r['id'],
            'code' => (string)$r['code'],
            'days' => (int)$r['days'],
            'redeemedAt' => (int)$r['redeemed_at'],
            'expiresAt' => $exp,
            'isActive' => $exp > $now && ($r['user_membership'] ?? '') === 'pro',
            'userId' => (int)$r['user_id'],
            'userName' => trim((string)($r['user_name'] ?? '')) ?: 'Reader',
            'userEmail' => (string)$r['user_email'],
        ];
    }

    lb_json([
        'ok' => true,
        'codes' => $codeList,
        'redemptions' => $redemptionList,
    ]);
}

if ($method !== 'POST') {
    lb_json(['ok' => false, 'error' => 'Method not allowed'], 405);
}

lb_verify_same_origin();
$body = lb_read_json();
$action = strtolower(trim((string)($body['action'] ?? '')));

if ($action === 'create') {
    $code = strtoupper(trim((string)($body['code'] ?? '')));
    if ($code === '' || !preg_match('/^[A-Z0-9_-]{2,40}$/', $code)) {
        lb_json(['ok' => false, 'error' => 'Promo code must be 2–40 letters, numbers, dashes, or underscores.'], 400);
    }

    $promoType = strtolower(trim((string)($body['promoType'] ?? 'app_pro')));
    if (!in_array($promoType, ['app_pro', 'coaching'], true)) {
        $promoType = 'app_pro';
    }

    $days = 0;
    $discountType = null;
    $discountValue = '';
    $offerLabel = '';

    if ($promoType === 'app_pro') {
        $days = (int)($body['days'] ?? 7);
        if ($days < 1 || $days > 3650) {
            lb_json(['ok' => false, 'error' => 'Premium days must be between 1 and 3650.'], 400);
        }
        $offerLabel = $days . ($days === 1 ? ' day Premium' : ' days Premium');
    } else {
        $discountType = strtolower(trim((string)($body['discountType'] ?? 'percent')));
        if (!in_array($discountType, ['percent', 'fixed_hkd', 'custom'], true)) {
            $discountType = 'percent';
        }
        $discountValue = trim((string)($body['discountValue'] ?? ''));
        if ($discountType === 'percent') {
            $pct = (int)$discountValue;
            if ($pct < 1 || $pct > 100) {
                lb_json(['ok' => false, 'error' => 'Percentage discount must be between 1% and 100%.'], 400);
            }
            $discountValue = (string)$pct;
            $offerLabel = $pct . '% off';
        } elseif ($discountType === 'fixed_hkd') {
            $amt = (int)$discountValue;
            if ($amt < 1 || $amt > 100000) {
                lb_json(['ok' => false, 'error' => 'Please enter a valid HK$ discount amount.'], 400);
            }
            $discountValue = (string)$amt;
            $offerLabel = 'HK$' . $amt . ' off';
        } else {
            if ($discountValue === '' || strlen($discountValue) > 120) {
                lb_json(['ok' => false, 'error' => 'Please enter a short offer description (e.g. First session HK$300).'], 400);
            }
            $offerLabel = $discountValue;
        }
    }

    $maxUsesRaw = $body['maxUses'] ?? null;
    $maxUses = null;
    if ($maxUsesRaw !== null && $maxUsesRaw !== '') {
        $maxUses = (int)$maxUsesRaw;
        if ($maxUses < 1) {
            lb_json(['ok' => false, 'error' => 'Max uses must be at least 1 (or leave blank for unlimited).'], 400);
        }
    }

    $expiresAt = null;
    $expiresDate = trim((string)($body['expiresDate'] ?? ''));
    if ($expiresDate !== '') {
        $ts = strtotime($expiresDate . ' 23:59:59');
        if ($ts === false) {
            lb_json(['ok' => false, 'error' => 'Invalid expiry date.'], 400);
        }
        $expiresAt = $ts;
    }

    $exists = $pdo->prepare('SELECT id FROM promo_codes WHERE code = :code LIMIT 1');
    $exists->execute([':code' => $code]);
    if ($exists->fetch()) {
        lb_json(['ok' => false, 'error' => "Promo code {$code} already exists."], 409);
    }

    $pdo->prepare('
        INSERT INTO promo_codes (code, promo_type, days, discount_type, discount_value, offer_label, max_uses, used_count, active, expires_at, created_at)
        VALUES (:code, :ptype, :days, :dtype, :dval, :olabel, :max_uses, 0, 1, :expires_at, :now)
    ')->execute([
        ':code' => $code,
        ':ptype' => $promoType,
        ':days' => $days,
        ':dtype' => $discountType,
        ':dval' => $discountValue,
        ':olabel' => $offerLabel,
        ':max_uses' => $maxUses,
        ':expires_at' => $expiresAt,
        ':now' => time(),
    ]);

    lb_json(['ok' => true, 'message' => "Created promo code {$code} ({$offerLabel})."]);
}

if ($action === 'toggle') {
    $id = (int)($body['id'] ?? 0);
    $active = !empty($body['active']) ? 1 : 0;
    if ($id <= 0) {
        lb_json(['ok' => false, 'error' => 'Invalid promo code ID.'], 400);
    }
    $pdo->prepare('UPDATE promo_codes SET active = :active WHERE id = :id')->execute([
        ':active' => $active,
        ':id' => $id,
    ]);
    lb_json(['ok' => true, 'message' => $active ? 'Promo code enabled.' : 'Promo code disabled.']);
}

if ($action === 'delete') {
    $id = (int)($body['id'] ?? 0);
    if ($id <= 0) {
        lb_json(['ok' => false, 'error' => 'Invalid promo code ID.'], 400);
    }
    $pdo->prepare('DELETE FROM promo_codes WHERE id = :id')->execute([':id' => $id]);
    lb_json(['ok' => true, 'message' => 'Promo code deleted.']);
}

lb_json(['ok' => false, 'error' => 'Unknown action.'], 400);
