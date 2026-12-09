<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    lb_json(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$t0 = microtime(true);
$pdo = lb_db();
lb_require_master_admin($pdo);

$cfg = lb_config();
$now = time();

// 1. Database health check (never exposes db.pass or db.user)
$dbDriver = strtolower((string)($cfg['db']['driver'] ?? 'mysql'));
$dbStatus = 'ok';
$tables = [
    'users' => 0,
    'sessions' => 0,
    'activeSessions' => 0,
    'magicLinks' => 0,
    'userState' => 0,
];
try {
    $tables['users'] = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $tables['sessions'] = (int)$pdo->query('SELECT COUNT(*) FROM sessions')->fetchColumn();
    $activeStmt = $pdo->prepare('SELECT COUNT(*) FROM sessions WHERE expires_at > :now');
    $activeStmt->execute([':now' => $now]);
    $tables['activeSessions'] = (int)$activeStmt->fetchColumn();
    $tables['magicLinks'] = (int)$pdo->query('SELECT COUNT(*) FROM magic_links')->fetchColumn();
    $tables['userState'] = (int)$pdo->query('SELECT COUNT(*) FROM user_state')->fetchColumn();
} catch (Throwable $e) {
    $dbStatus = 'error';
}
$latencyMs = round((microtime(true) - $t0) * 1000, 1);

$databaseCheck = [
    'status' => $dbStatus,
    'driver' => $dbDriver,
    'latencyMs' => $latencyMs,
    'tables' => $tables,
];

// 2. Email health check (never exposes smtp_pass)
$mailCfg = is_array($cfg['mail'] ?? null) ? $cfg['mail'] : [];
$mailMode = strtolower(trim((string)($mailCfg['mode'] ?? 'smtp')));
$devMode = !empty($cfg['dev_mode']);
$fromEmail = trim((string)($mailCfg['from_email'] ?? ''));
$fromEmailValid = (bool)filter_var($fromEmail, FILTER_VALIDATE_EMAIL);
$smtpHost = trim((string)($mailCfg['smtp_host'] ?? ''));
$smtpPort = (int)($mailCfg['smtp_port'] ?? 465);
$smtpSecure = strtolower(trim((string)($mailCfg['smtp_secure'] ?? 'ssl')));
$smtpUser = trim((string)($mailCfg['smtp_user'] ?? ''));
$smtpPass = (string)($mailCfg['smtp_pass'] ?? '');
$smtpCredsConfigured = $smtpHost !== '' && $smtpUser !== '' && $smtpPass !== '' && !str_contains($smtpPass, 'YOUR_CPANEL');

if ($devMode) {
    $emailStatus = 'warning';
    $emailNote = 'Local preview mode (dev_mode) is enabled; sign-in links are returned on screen instead of emailed.';
} elseif ($mailMode === 'smtp') {
    if ($smtpCredsConfigured && $fromEmailValid) {
        $emailStatus = 'ok';
        $emailNote = 'SMTP mailbox credentials are configured for automatic sign-in emails.';
    } else {
        $emailStatus = 'not_configured';
        $emailNote = 'SMTP credentials are missing or still using placeholder values.';
    }
} else {
    $emailStatus = $fromEmailValid ? 'warning' : 'not_configured';
    $emailNote = $fromEmailValid
        ? 'Using PHP mail() fallback; SMTP is recommended on cPanel for reliable inbox delivery.'
        : 'From email address is not configured.';
}

$emailCheck = [
    'status' => $emailStatus,
    'mode' => $mailMode,
    'devMode' => $devMode,
    'fromEmailValid' => $fromEmailValid,
    'fromEmail' => $fromEmailValid ? $fromEmail : '',
    'smtpHost' => $smtpHost,
    'smtpPort' => $smtpPort,
    'smtpSecure' => $smtpSecure,
    'credentialsConfigured' => $smtpCredsConfigured,
    'note' => $emailNote,
];

// 3. Stripe health check (never exposes secret_key, webhook_secret, or raw IDs)
$stripeCfg = is_array($cfg['stripe'] ?? null) ? $cfg['stripe'] : [];
$secretKey = trim((string)($stripeCfg['secret_key'] ?? ''));
$webhookSecret = trim((string)($stripeCfg['webhook_secret'] ?? ''));
$priceMonthly = trim((string)($stripeCfg['price_monthly'] ?? ''));
$priceYearly = trim((string)($stripeCfg['price_yearly'] ?? ''));

$secretKeyConfigured = $secretKey !== '' && !str_contains($secretKey, 'REPLACE') && (
    str_starts_with($secretKey, 'sk_live_') || str_starts_with($secretKey, 'sk_test_') ||
    str_starts_with($secretKey, 'rk_live_') || str_starts_with($secretKey, 'rk_test_')
);
$webhookSecretConfigured = $webhookSecret !== '' && !str_contains($webhookSecret, 'REPLACE') && str_starts_with($webhookSecret, 'whsec_');
$priceMonthlyConfigured = $priceMonthly !== '' && !str_contains($priceMonthly, 'REPLACE') && str_starts_with($priceMonthly, 'price_');
$priceYearlyConfigured = $priceYearly !== '' && !str_contains($priceYearly, 'REPLACE') && str_starts_with($priceYearly, 'price_');

$stripeMode = 'missing';
if ($secretKeyConfigured) {
    $stripeMode = (str_starts_with($secretKey, 'sk_live_') || str_starts_with($secretKey, 'rk_live_')) ? 'live' : 'test';
}

$allStripeConfigured = $secretKeyConfigured && $webhookSecretConfigured && $priceMonthlyConfigured && $priceYearlyConfigured;
if ($allStripeConfigured && $stripeMode === 'live') {
    $stripeStatus = 'ok';
    $stripeNote = 'Stripe Live mode is fully configured (API key, webhook secret, and both HKD price IDs).';
} elseif ($allStripeConfigured && $stripeMode === 'test') {
    $stripeStatus = 'test_mode';
    $stripeNote = 'Stripe Test mode is fully configured. Switch to live keys when ready to accept real payments.';
} elseif ($secretKeyConfigured) {
    $stripeStatus = 'warning';
    $stripeNote = 'Stripe API key is set, but one or more price IDs or the webhook secret still need to be added.';
} else {
    $stripeStatus = 'not_configured';
    $stripeNote = 'Stripe keys and price IDs have not been added yet.';
}

$stripeCheck = [
    'status' => $stripeStatus,
    'mode' => $stripeMode,
    'secretKeyConfigured' => $secretKeyConfigured,
    'webhookSecretConfigured' => $webhookSecretConfigured,
    'priceMonthlyConfigured' => $priceMonthlyConfigured,
    'priceYearlyConfigured' => $priceYearlyConfigured,
    'note' => $stripeNote,
];

// 4. Runtime check
$runtimeCheck = [
    'phpVersion' => PHP_VERSION,
    'https' => lb_is_https(),
    'appUrl' => lb_app_url(),
    'extensions' => [
        'pdo_mysql' => extension_loaded('pdo_mysql'),
        'pdo_sqlite' => extension_loaded('pdo_sqlite'),
        'curl' => extension_loaded('curl'),
        'openssl' => extension_loaded('openssl'),
        'mbstring' => extension_loaded('mbstring'),
    ],
];

$overall = 'healthy';
if ($dbStatus !== 'ok') {
    $overall = 'degraded';
} elseif ($emailStatus !== 'ok' || $stripeStatus !== 'ok') {
    $overall = 'attention';
}

lb_json([
    'ok' => true,
    'checkedAt' => $now,
    'overall' => $overall,
    'checks' => [
        'database' => $databaseCheck,
        'email' => $emailCheck,
        'stripe' => $stripeCheck,
        'runtime' => $runtimeCheck,
    ],
]);
