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

if (empty($user['stripe_customer_id'])) {
    lb_json(['ok' => false, 'error' => 'No active Stripe billing profile found for this account yet.'], 400);
}

$appUrl = lb_app_url();
$res = lb_stripe_request('POST', 'billing_portal/sessions', [
    'customer' => (string)$user['stripe_customer_id'],
    'return_url' => $appUrl . '/app#/profile',
]);

if (!$res['ok']) {
    lb_json(['ok' => false, 'error' => $res['error'] ?? 'Could not open billing portal.'], $res['status'] ?? 502);
}

$url = $res['data']['url'] ?? '';
if ($url === '') {
    lb_json(['ok' => false, 'error' => 'Stripe did not return a portal link.'], 502);
}

lb_json([
    'ok' => true,
    'url' => $url,
]);
