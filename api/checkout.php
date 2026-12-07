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

if (($user['plan'] ?? '') === 'admin' || lb_is_master_admin($user)) {
    lb_json(['ok' => false, 'error' => 'Master Admin accounts already have full Premium access.'], 400);
}

if (
    ($user['membership'] ?? '') === 'pro'
    && ($user['plan'] ?? '') !== 'manual'
    && !empty($user['stripe_customer_id'])
    && !empty($user['stripe_subscription_id'])
) {
    lb_json([
        'ok' => false,
        'error' => 'You already have an active Premium subscription. Use Manage on your profile to switch plans.',
    ], 409);
}

$body = lb_read_json();
$plan = strtolower(trim((string)($body['plan'] ?? 'monthly')));
if (!in_array($plan, ['monthly', 'yearly'], true)) {
    lb_json(['ok' => false, 'error' => 'Please choose either the Monthly or Yearly plan.'], 400);
}

$cfg = lb_config();
$stripeCfg = $cfg['stripe'] ?? [];
$priceKey = $plan === 'yearly' ? 'price_yearly' : 'price_monthly';
$priceId = (string)($stripeCfg[$priceKey] ?? '');

if ($priceId === '' || str_contains($priceId, 'REPLACE')) {
    lb_json([
        'ok' => false,
        'error' => 'Stripe checkout is not connected yet. Add your Stripe keys and price IDs in api/config.php to enable payments.',
    ], 503);
}

$appUrl = lb_app_url();
$params = [
    'mode' => 'subscription',
    'line_items[0][price]' => $priceId,
    'line_items[0][quantity]' => 1,
    'success_url' => $appUrl . '/app?checkout=success&session_id={CHECKOUT_SESSION_ID}',
    'cancel_url' => $appUrl . '/app?checkout=cancel',
    'client_reference_id' => (string)$user['id'],
    'allow_promotion_codes' => 'true',
    'metadata[user_id]' => (string)$user['id'],
    'metadata[plan]' => $plan,
    'subscription_data[metadata][user_id]' => (string)$user['id'],
    'subscription_data[metadata][plan]' => $plan,
];

if (!empty($user['stripe_customer_id'])) {
    $params['customer'] = (string)$user['stripe_customer_id'];
} else {
    $params['customer_email'] = (string)$user['email'];
}

$res = lb_stripe_request('POST', 'checkout/sessions', $params);
if (!$res['ok']) {
    lb_json(['ok' => false, 'error' => $res['error'] ?? 'Could not start Stripe checkout.'], $res['status'] ?? 502);
}

$url = $res['data']['url'] ?? '';
if ($url === '') {
    lb_json(['ok' => false, 'error' => 'Stripe did not return a checkout link.'], 502);
}

lb_json([
    'ok' => true,
    'url' => $url,
]);
