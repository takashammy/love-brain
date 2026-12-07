<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    lb_json(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$pdo = lb_db();
$user = lb_current_user($pdo);
if (!$user) {
    lb_json(['ok' => false, 'error' => 'Please sign in first.'], 401);
}

$body = lb_read_json();
$sessionId = trim((string)($body['sessionId'] ?? ''));
if ($sessionId === '' || !str_starts_with($sessionId, 'cs_') || strlen($sessionId) > 200) {
    lb_json(['ok' => false, 'error' => 'Invalid checkout session ID.'], 400);
}

$res = lb_stripe_request('GET', 'checkout/sessions/' . rawurlencode($sessionId), [
    'expand[0]' => 'subscription',
]);
if (!$res['ok']) {
    lb_json([
        'ok' => false,
        'error' => $res['error'] ?? 'Could not verify checkout session with Stripe.',
    ], $res['status'] ?? 502);
}

$session = is_array($res['data'] ?? null) ? $res['data'] : [];
$currentUserId = (int)$user['id'];
$currentEmail = lb_normalize_email((string)$user['email']);

$refUserId = (int)($session['client_reference_id'] ?? 0);
$metaUserId = (int)($session['metadata']['user_id'] ?? 0);
$sessionEmail = lb_normalize_email((string)($session['customer_details']['email'] ?? ($session['customer_email'] ?? '')));

if ($refUserId > 0 || $metaUserId > 0) {
    $belongsToUser = ($refUserId === $currentUserId) || ($metaUserId === $currentUserId);
} else {
    $belongsToUser = ($sessionEmail !== '' && $sessionEmail === $currentEmail);
}

if (!$belongsToUser) {
    lb_json(['ok' => false, 'error' => 'Checkout session does not belong to this account.'], 403);
}

$sessionMode = strtolower((string)($session['mode'] ?? ''));
$sessionStatus = strtolower((string)($session['status'] ?? ''));
$paymentStatus = strtolower((string)($session['payment_status'] ?? ''));
if (
    $sessionMode !== 'subscription'
    || $sessionStatus !== 'complete'
    || !in_array($paymentStatus, ['paid', 'no_payment_required'], true)
) {
    lb_json([
        'ok' => false,
        'confirmed' => false,
        'error' => 'Payment is still processing. Please wait a moment and try again.',
    ], 409);
}

$cfg = lb_config();
$customerId = is_string($session['customer'] ?? null) && trim($session['customer']) !== ''
    ? trim($session['customer'])
    : null;

$subRaw = $session['subscription'] ?? null;
$subStatus = is_array($subRaw) ? strtolower((string)($subRaw['status'] ?? '')) : '';
if (!is_array($subRaw) || !in_array($subStatus, ['active', 'trialing'], true)) {
    lb_json([
        'ok' => false,
        'confirmed' => false,
        'error' => 'This subscription is no longer active.',
    ], 409);
}

$subscriptionId = is_string($subRaw['id'] ?? null) && trim($subRaw['id']) !== '' ? trim($subRaw['id']) : null;
$periodEnd = null;
if (isset($subRaw['current_period_end']) && is_numeric($subRaw['current_period_end'])) {
    $periodEnd = (int)$subRaw['current_period_end'];
} elseif (isset($subRaw['items']['data'][0]['current_period_end']) && is_numeric($subRaw['items']['data'][0]['current_period_end'])) {
    $periodEnd = (int)$subRaw['items']['data'][0]['current_period_end'];
}
$priceId = is_string($subRaw['items']['data'][0]['price']['id'] ?? null)
    ? $subRaw['items']['data'][0]['price']['id']
    : null;

$plan = null;
if ($priceId !== null) {
    if ($priceId === ($cfg['stripe']['price_yearly'] ?? '')) {
        $plan = 'yearly';
    } elseif ($priceId === ($cfg['stripe']['price_monthly'] ?? '')) {
        $plan = 'monthly';
    }
}
if ($plan === null && is_string($session['metadata']['plan'] ?? null)) {
    $metaPlan = strtolower(trim($session['metadata']['plan']));
    if (in_array($metaPlan, ['monthly', 'yearly'], true)) {
        $plan = $metaPlan;
    }
}

$stmt = $pdo->prepare("
    UPDATE users
    SET membership = 'pro',
        plan = CASE WHEN plan = 'admin' THEN 'admin' ELSE COALESCE(:plan, plan) END,
        stripe_customer_id = COALESCE(:customer_id, stripe_customer_id),
        stripe_subscription_id = COALESCE(:sub_id, stripe_subscription_id),
        current_period_end = COALESCE(:period_end, current_period_end),
        updated_at = :now
    WHERE id = :id
");
$stmt->execute([
    ':plan' => $plan,
    ':customer_id' => $customerId,
    ':sub_id' => $subscriptionId,
    ':period_end' => $periodEnd,
    ':now' => time(),
    ':id' => $currentUserId,
]);

$reload = $pdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
$reload->execute([':id' => $currentUserId]);
$updated = $reload->fetch() ?: $user;

lb_json([
    'ok' => true,
    'user' => lb_public_user($updated),
]);
