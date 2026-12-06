<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    lb_json(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$cfg = lb_config();
$webhookSecret = (string)($cfg['stripe']['webhook_secret'] ?? '');
$payload = file_get_contents('php://input');
if ($payload === false) {
    lb_json(['ok' => false, 'error' => 'Empty payload'], 400);
}

$sigHeader = (string)($_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '');
if (!lb_verify_stripe_signature($payload, $sigHeader, $webhookSecret)) {
    lb_json(['ok' => false, 'error' => 'Invalid signature'], 400);
}

$event = json_decode($payload, true);
if (!is_array($event) || empty($event['type'])) {
    lb_json(['ok' => false, 'error' => 'Invalid event payload'], 400);
}

$pdo = lb_db();
$type = (string)$event['type'];
$obj = is_array($event['data']['object'] ?? null) ? $event['data']['object'] : [];
$now = time();

function lb_plan_from_price(array $cfg, ?string $priceId): ?string
{
    if (!$priceId) {
        return null;
    }
    if ($priceId === ($cfg['stripe']['price_yearly'] ?? '')) {
        return 'yearly';
    }
    if ($priceId === ($cfg['stripe']['price_monthly'] ?? '')) {
        return 'monthly';
    }
    return null;
}

if ($type === 'checkout.session.completed') {
    $userId = (int)($obj['client_reference_id'] ?? ($obj['metadata']['user_id'] ?? 0));
    $customerId = (string)($obj['customer'] ?? '');
    $subscriptionId = (string)($obj['subscription'] ?? '');
    $plan = (string)($obj['metadata']['plan'] ?? '');
    $email = lb_normalize_email((string)($obj['customer_details']['email'] ?? ($obj['customer_email'] ?? '')));

    if ($userId > 0) {
        $stmt = $pdo->prepare('
            UPDATE users
            SET membership = :membership,
                plan = COALESCE(NULLIF(:plan, ""), plan),
                stripe_customer_id = COALESCE(NULLIF(:customer_id, ""), stripe_customer_id),
                stripe_subscription_id = COALESCE(NULLIF(:sub_id, ""), stripe_subscription_id),
                updated_at = :now
            WHERE id = :id
        ');
        $stmt->execute([
            ':membership' => 'pro',
            ':plan' => $plan,
            ':customer_id' => $customerId,
            ':sub_id' => $subscriptionId,
            ':now' => $now,
            ':id' => $userId,
        ]);
    } elseif ($email !== '') {
        $stmt = $pdo->prepare('
            UPDATE users
            SET membership = :membership,
                plan = COALESCE(NULLIF(:plan, ""), plan),
                stripe_customer_id = COALESCE(NULLIF(:customer_id, ""), stripe_customer_id),
                stripe_subscription_id = COALESCE(NULLIF(:sub_id, ""), stripe_subscription_id),
                updated_at = :now
            WHERE email = :email
        ');
        $stmt->execute([
            ':membership' => 'pro',
            ':plan' => $plan,
            ':customer_id' => $customerId,
            ':sub_id' => $subscriptionId,
            ':now' => $now,
            ':email' => $email,
        ]);
    }
} elseif ($type === 'customer.subscription.created' || $type === 'customer.subscription.updated') {
    $customerId = (string)($obj['customer'] ?? '');
    $subscriptionId = (string)($obj['id'] ?? '');
    $status = strtolower((string)($obj['status'] ?? ''));
    $isPro = in_array($status, ['active', 'trialing'], true);
    $periodEnd = isset($obj['current_period_end']) ? (int)$obj['current_period_end'] : null;
    $priceId = $obj['items']['data'][0]['price']['id'] ?? null;
    $plan = lb_plan_from_price($cfg, is_string($priceId) ? $priceId : null)
        ?? (is_string($obj['metadata']['plan'] ?? null) ? $obj['metadata']['plan'] : null);
    $userId = (int)($obj['metadata']['user_id'] ?? 0);

    if ($customerId !== '') {
        $stmt = $pdo->prepare('
            UPDATE users
            SET membership = :membership,
                plan = :plan,
                stripe_subscription_id = COALESCE(NULLIF(:sub_id, ""), stripe_subscription_id),
                current_period_end = :period_end,
                updated_at = :now
            WHERE stripe_customer_id = :customer_id OR (:user_id > 0 AND id = :user_id2)
        ');
        $stmt->execute([
            ':membership' => $isPro ? 'pro' : 'free',
            ':plan' => $isPro ? $plan : null,
            ':sub_id' => $subscriptionId,
            ':period_end' => $periodEnd,
            ':now' => $now,
            ':customer_id' => $customerId,
            ':user_id' => $userId,
            ':user_id2' => $userId,
        ]);
    }
} elseif ($type === 'customer.subscription.deleted') {
    $customerId = (string)($obj['customer'] ?? '');
    $subscriptionId = (string)($obj['id'] ?? '');
    if ($customerId !== '' || $subscriptionId !== '') {
        $stmt = $pdo->prepare('
            UPDATE users
            SET membership = :membership,
                plan = NULL,
                current_period_end = NULL,
                updated_at = :now
            WHERE stripe_customer_id = :customer_id OR stripe_subscription_id = :sub_id
        ');
        $stmt->execute([
            ':membership' => 'free',
            ':now' => $now,
            ':customer_id' => $customerId,
            ':sub_id' => $subscriptionId,
        ]);
    }
}

lb_json(['received' => true]);
