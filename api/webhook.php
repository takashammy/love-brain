<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    lb_json(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$cfg = lb_config();
$webhookSecret = trim((string)($cfg['stripe']['webhook_secret'] ?? ''));
if ($webhookSecret === '' || str_contains($webhookSecret, 'REPLACE')) {
    lb_json(['ok' => false, 'error' => 'Stripe webhook secret not configured.'], 503);
}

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

function lb_null_if_empty(?string $val): ?string
{
    if ($val === null) {
        return null;
    }
    $trimmed = trim($val);
    return $trimmed === '' ? null : $trimmed;
}

function lb_extract_period_end(array $subObj): ?int
{
    if (isset($subObj['current_period_end']) && is_numeric($subObj['current_period_end'])) {
        return (int)$subObj['current_period_end'];
    }
    $itemEnd = $subObj['items']['data'][0]['current_period_end'] ?? null;
    if (isset($itemEnd) && is_numeric($itemEnd)) {
        return (int)$itemEnd;
    }
    return null;
}

if ($type === 'checkout.session.completed') {
    $paymentStatus = strtolower((string)($obj['payment_status'] ?? ''));
    $isPaid = in_array($paymentStatus, ['paid', 'no_payment_required'], true);

    if ($isPaid) {
        $userId = (int)($obj['client_reference_id'] ?? ($obj['metadata']['user_id'] ?? 0));
        $customerId = lb_null_if_empty(is_string($obj['customer'] ?? null) ? $obj['customer'] : null);
        $subscriptionId = lb_null_if_empty(is_string($obj['subscription'] ?? null) ? $obj['subscription'] : null);
        $plan = lb_null_if_empty(is_string($obj['metadata']['plan'] ?? null) ? $obj['metadata']['plan'] : null);
        $email = lb_normalize_email((string)($obj['customer_details']['email'] ?? ($obj['customer_email'] ?? '')));

        if ($userId > 0) {
            $stmt = $pdo->prepare("
                UPDATE users
                SET membership = :membership,
                    plan = CASE WHEN plan = 'admin' THEN 'admin' ELSE COALESCE(:plan, plan) END,
                    stripe_customer_id = COALESCE(:customer_id, stripe_customer_id),
                    stripe_subscription_id = COALESCE(:sub_id, stripe_subscription_id),
                    updated_at = :now
                WHERE id = :id
            ");
            $stmt->execute([
                ':membership' => 'pro',
                ':plan' => $plan,
                ':customer_id' => $customerId,
                ':sub_id' => $subscriptionId,
                ':now' => $now,
                ':id' => $userId,
            ]);
        } elseif ($email !== '') {
            $stmt = $pdo->prepare("
                UPDATE users
                SET membership = :membership,
                    plan = CASE WHEN plan = 'admin' THEN 'admin' ELSE COALESCE(:plan, plan) END,
                    stripe_customer_id = COALESCE(:customer_id, stripe_customer_id),
                    stripe_subscription_id = COALESCE(:sub_id, stripe_subscription_id),
                    updated_at = :now
                WHERE email = :email
            ");
            $stmt->execute([
                ':membership' => 'pro',
                ':plan' => $plan,
                ':customer_id' => $customerId,
                ':sub_id' => $subscriptionId,
                ':now' => $now,
                ':email' => $email,
            ]);
        }
    }
} elseif ($type === 'customer.subscription.created' || $type === 'customer.subscription.updated') {
    $customerId = lb_null_if_empty(is_string($obj['customer'] ?? null) ? $obj['customer'] : null);
    $subscriptionId = lb_null_if_empty(is_string($obj['id'] ?? null) ? $obj['id'] : null);
    $status = strtolower((string)($obj['status'] ?? ''));
    $periodEnd = lb_extract_period_end($obj);
    $priceId = $obj['items']['data'][0]['price']['id'] ?? null;
    $plan = lb_plan_from_price($cfg, is_string($priceId) ? $priceId : null)
        ?? lb_null_if_empty(is_string($obj['metadata']['plan'] ?? null) ? $obj['metadata']['plan'] : null);
    $userId = (int)($obj['metadata']['user_id'] ?? 0);

    $matchClauses = [];
    $matchParams = [];
    if ($subscriptionId !== null) {
        $matchClauses[] = 'stripe_subscription_id = :match_sub_id';
        $matchParams[':match_sub_id'] = $subscriptionId;
    }
    if ($customerId !== null) {
        $matchClauses[] = 'stripe_customer_id = :match_customer_id';
        $matchParams[':match_customer_id'] = $customerId;
    }
    if ($userId > 0) {
        $matchClauses[] = 'id = :match_user_id';
        $matchParams[':match_user_id'] = $userId;
    }

    if (!empty($matchClauses)) {
        $whereMatch = '(' . implode(' OR ', $matchClauses) . ')';

        if (in_array($status, ['active', 'trialing'], true)) {
            $stmt = $pdo->prepare("
                UPDATE users
                SET membership = 'pro',
                    plan = CASE WHEN plan = 'admin' THEN 'admin' ELSE COALESCE(:plan, plan) END,
                    stripe_customer_id = COALESCE(:customer_id, stripe_customer_id),
                    stripe_subscription_id = COALESCE(:sub_id, stripe_subscription_id),
                    current_period_end = COALESCE(:period_end, current_period_end),
                    updated_at = :now
                WHERE {$whereMatch}
            ");
            $stmt->execute(array_merge([
                ':plan' => $plan,
                ':customer_id' => $customerId,
                ':sub_id' => $subscriptionId,
                ':period_end' => $periodEnd,
                ':now' => $now,
            ], $matchParams));
        } elseif ($status === 'incomplete') {
            // Out-of-order incomplete event must never downgrade an already-paid user;
            // only backfill missing Stripe IDs.
            $stmt = $pdo->prepare("
                UPDATE users
                SET stripe_customer_id = COALESCE(stripe_customer_id, :customer_id),
                    stripe_subscription_id = COALESCE(stripe_subscription_id, :sub_id),
                    updated_at = :now
                WHERE {$whereMatch}
            ");
            $stmt->execute(array_merge([
                ':customer_id' => $customerId,
                ':sub_id' => $subscriptionId,
                ':now' => $now,
            ], $matchParams));
        } elseif ($status === 'past_due') {
            // Keep Pro access during Stripe Smart Retries grace period without letting
            // an older subscription clobber a newer active stripe_subscription_id.
            if ($subscriptionId !== null) {
                $stmt = $pdo->prepare("
                    UPDATE users
                    SET stripe_customer_id = COALESCE(:customer_id, stripe_customer_id),
                        stripe_subscription_id = COALESCE(stripe_subscription_id, :sub_id),
                        current_period_end = COALESCE(:period_end, current_period_end),
                        updated_at = :now
                    WHERE {$whereMatch}
                      AND (stripe_subscription_id = :active_sub_id OR stripe_subscription_id IS NULL)
                ");
                $stmt->execute(array_merge([
                    ':customer_id' => $customerId,
                    ':sub_id' => $subscriptionId,
                    ':period_end' => $periodEnd,
                    ':now' => $now,
                    ':active_sub_id' => $subscriptionId,
                ], $matchParams));
            } else {
                $stmt = $pdo->prepare("
                    UPDATE users
                    SET stripe_customer_id = COALESCE(:customer_id, stripe_customer_id),
                        current_period_end = COALESCE(:period_end, current_period_end),
                        updated_at = :now
                    WHERE {$whereMatch}
                ");
                $stmt->execute(array_merge([
                    ':customer_id' => $customerId,
                    ':period_end' => $periodEnd,
                    ':now' => $now,
                ], $matchParams));
            }
        } elseif (in_array($status, ['canceled', 'unpaid', 'incomplete_expired'], true)) {
            // Downgrade only non-admin/non-manual users and only when this is their active subscription.
            if ($subscriptionId !== null) {
                $stmt = $pdo->prepare("
                    UPDATE users
                    SET membership = 'free',
                        plan = NULL,
                        stripe_subscription_id = NULL,
                        current_period_end = NULL,
                        updated_at = :now
                    WHERE {$whereMatch}
                      AND (stripe_subscription_id = :active_sub_id OR stripe_subscription_id IS NULL)
                      AND COALESCE(plan, '') NOT IN ('admin', 'manual')
                ");
                $stmt->execute(array_merge([
                    ':now' => $now,
                    ':active_sub_id' => $subscriptionId,
                ], $matchParams));
            } else {
                $stmt = $pdo->prepare("
                    UPDATE users
                    SET membership = 'free',
                        plan = NULL,
                        stripe_subscription_id = NULL,
                        current_period_end = NULL,
                        updated_at = :now
                    WHERE {$whereMatch}
                      AND COALESCE(plan, '') NOT IN ('admin', 'manual')
                ");
                $stmt->execute(array_merge([
                    ':now' => $now,
                ], $matchParams));
            }
        }
    }
} elseif ($type === 'customer.subscription.deleted') {
    $customerId = lb_null_if_empty(is_string($obj['customer'] ?? null) ? $obj['customer'] : null);
    $subscriptionId = lb_null_if_empty(is_string($obj['id'] ?? null) ? $obj['id'] : null);

    if ($subscriptionId !== null) {
        $stmt = $pdo->prepare("
            UPDATE users
            SET membership = 'free',
                plan = NULL,
                stripe_subscription_id = NULL,
                current_period_end = NULL,
                updated_at = :now
            WHERE stripe_subscription_id = :sub_id
              AND COALESCE(plan, '') NOT IN ('admin', 'manual')
        ");
        $stmt->execute([
            ':now' => $now,
            ':sub_id' => $subscriptionId,
        ]);
    } elseif ($customerId !== null) {
        $stmt = $pdo->prepare("
            UPDATE users
            SET membership = 'free',
                plan = NULL,
                stripe_subscription_id = NULL,
                current_period_end = NULL,
                updated_at = :now
            WHERE stripe_customer_id = :customer_id
              AND COALESCE(plan, '') NOT IN ('admin', 'manual')
        ");
        $stmt->execute([
            ':now' => $now,
            ':customer_id' => $customerId,
        ]);
    }
} elseif ($type === 'invoice.paid') {
    $subscriptionId = lb_null_if_empty(
        is_string($obj['subscription'] ?? null)
            ? $obj['subscription']
            : (is_string($obj['parent']['subscription_details']['subscription'] ?? null)
                ? $obj['parent']['subscription_details']['subscription']
                : null)
    );
    $customerId = lb_null_if_empty(is_string($obj['customer'] ?? null) ? $obj['customer'] : null);
    $linePeriodEnd = $obj['lines']['data'][0]['period']['end'] ?? null;
    $periodEnd = is_numeric($linePeriodEnd) ? (int)$linePeriodEnd : null;

    if ($subscriptionId !== null) {
        $stmt = $pdo->prepare("
            UPDATE users
            SET membership = 'pro',
                stripe_customer_id = COALESCE(:customer_id, stripe_customer_id),
                current_period_end = COALESCE(:period_end, current_period_end),
                updated_at = :now
            WHERE stripe_subscription_id = :sub_id
        ");
        $stmt->execute([
            ':customer_id' => $customerId,
            ':period_end' => $periodEnd,
            ':now' => $now,
            ':sub_id' => $subscriptionId,
        ]);
    }
} elseif ($type === 'invoice.payment_failed') {
    $customerId = (string)($obj['customer'] ?? '');
    $subscriptionId = (string)($obj['subscription'] ?? ($obj['parent']['subscription_details']['subscription'] ?? ''));
    error_log(sprintf(
        'Love Brain Stripe invoice.payment_failed (customer=%s, subscription=%s)',
        $customerId !== '' ? $customerId : 'unknown',
        $subscriptionId !== '' ? $subscriptionId : 'unknown'
    ));
}

lb_json(['received' => true]);
