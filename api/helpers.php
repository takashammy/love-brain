<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

const LB_SESSION_COOKIE = 'lb_session';
const LB_SESSION_TTL = 60 * 60 * 24 * 90; // 90 days
const LB_MAGIC_TTL = 60 * 15; // 15 minutes
const LB_MASTER_ADMIN_EMAIL = 'martinsham8888@msn.com';

function lb_json(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function lb_read_json(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function lb_normalize_email(string $email): string
{
    return strtolower(trim($email));
}

function lb_clean_name(string $name): string
{
    $name = trim(preg_replace('/\s+/', ' ', $name) ?? '');
    if (function_exists('mb_substr')) {
        return mb_substr($name, 0, 60, 'UTF-8');
    }
    return substr($name, 0, 60);
}

function lb_is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    if (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') {
        return true;
    }
    return false;
}

function lb_set_session_cookie(string $token, int $expiresTs): void
{
    setcookie(LB_SESSION_COOKIE, $token, [
        'expires' => $expiresTs,
        'path' => '/',
        'secure' => lb_is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function lb_clear_session_cookie(): void
{
    setcookie(LB_SESSION_COOKIE, '', [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => lb_is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function lb_public_user(array $row): array
{
    $name = trim((string)($row['name'] ?? ''));
    if ($name === '') {
        $email = (string)($row['email'] ?? '');
        $name = explode('@', $email)[0] ?: 'You';
    }
    return [
        'id' => (int)$row['id'],
        'email' => (string)$row['email'],
        'name' => $name,
        'membership' => ($row['membership'] ?? 'free') === 'pro' ? 'pro' : 'free',
        'plan' => $row['plan'] ?: null,
        'hasBillingPortal' => !empty($row['stripe_customer_id']),
        'currentPeriodEnd' => !empty($row['current_period_end']) ? (int)$row['current_period_end'] : null,
    ];
}

function lb_expire_promos(PDO $pdo): void
{
    $now = time();
    $pdo->prepare("
        UPDATE users
        SET membership = 'free', plan = NULL, current_period_end = NULL, updated_at = :now
        WHERE membership = 'pro' AND plan = 'promo' AND current_period_end IS NOT NULL AND current_period_end <= :now2
    ")->execute([':now' => $now, ':now2' => $now]);
}

function lb_current_user(PDO $pdo): ?array
{
    lb_expire_promos($pdo);
    $token = $_COOKIE[LB_SESSION_COOKIE] ?? '';
    if (!is_string($token) || strlen($token) < 32) {
        return null;
    }
    $hash = hash('sha256', $token);
    $stmt = $pdo->prepare('
        SELECT u.*
        FROM sessions s
        INNER JOIN users u ON u.id = s.user_id
        WHERE s.token_hash = :hash AND s.expires_at > :now
        LIMIT 1
    ');
    $stmt->execute([
        ':hash' => $hash,
        ':now' => time(),
    ]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function lb_is_master_admin(?array $user): bool
{
    if (!$user) {
        return false;
    }
    return lb_normalize_email((string)($user['email'] ?? '')) === LB_MASTER_ADMIN_EMAIL;
}

function lb_require_master_admin(PDO $pdo): array
{
    $user = lb_current_user($pdo);
    if (!$user) {
        lb_json(['ok' => false, 'error' => 'Authentication required.'], 401);
    }
    if (!lb_is_master_admin($user) || ($user['plan'] ?? '') !== 'admin') {
        lb_json(['ok' => false, 'error' => 'Master Admin access required.'], 403);
    }
    return $user;
}

function lb_verify_same_origin(): void
{
    $host = strtolower(trim((string)($_SERVER['HTTP_HOST'] ?? '')));
    if ($host === '') {
        return;
    }
    $hostNoPort = explode(':', $host)[0];
    $origin = trim((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
    if ($origin !== '') {
        $originHost = strtolower((string)(parse_url($origin, PHP_URL_HOST) ?? ''));
        if ($originHost === '' || $originHost !== $hostNoPort) {
            lb_json(['ok' => false, 'error' => 'Cross-origin request rejected.'], 403);
        }
        return;
    }
    $referer = trim((string)($_SERVER['HTTP_REFERER'] ?? ''));
    if ($referer !== '') {
        $refHost = strtolower((string)(parse_url($referer, PHP_URL_HOST) ?? ''));
        if ($refHost === '' || $refHost !== $hostNoPort) {
            lb_json(['ok' => false, 'error' => 'Cross-origin request rejected.'], 403);
        }
    }
}

function lb_summarize_user_state(?string $stateJson): array
{
    $summary = [
        'booksRead' => 0,
        'activeDays' => 0,
        'savedCount' => 0,
        'unlockedCount' => 0,
    ];
    if ($stateJson === null || trim($stateJson) === '') {
        return $summary;
    }
    $decoded = json_decode($stateJson, true);
    if (!is_array($decoded)) {
        return $summary;
    }

    if (isset($decoded['saved']) && is_array($decoded['saved'])) {
        $summary['savedCount'] = count(array_unique(array_filter($decoded['saved'], 'is_string')));
    }
    if (isset($decoded['unlocked']) && is_array($decoded['unlocked'])) {
        $summary['unlockedCount'] = count(array_unique(array_filter($decoded['unlocked'], 'is_string')));
    }

    $booksRead = [];
    $activeDays = 0;
    if (isset($decoded['logs']) && is_array($decoded['logs'])) {
        foreach ($decoded['logs'] as $dateKey => $dayLogs) {
            if (!is_array($dayLogs)) {
                continue;
            }
            $dayActive = false;
            foreach ($dayLogs as $bookId => $entry) {
                if (!is_array($entry)) {
                    continue;
                }
                $isRead = !empty($entry['read']);
                $isPractice = !empty($entry['practice']);
                $hasNote = isset($entry['note']) && is_string($entry['note']) && trim($entry['note']) !== '';
                if ($isRead || $isPractice || $hasNote) {
                    $dayActive = true;
                    $booksRead[(string)$bookId] = true;
                }
            }
            if ($dayActive) {
                $activeDays++;
            }
        }
    }
    $summary['booksRead'] = count($booksRead);
    $summary['activeDays'] = $activeDays;
    return $summary;
}

function lb_app_url(): string
{
    $cfg = lb_config();
    $configured = rtrim((string)($cfg['app_url'] ?? ''), '/');
    if (!empty($cfg['dev_mode']) && !empty($_SERVER['HTTP_HOST'])) {
        $scheme = lb_is_https() ? 'https' : 'http';
        return $scheme . '://' . $_SERVER['HTTP_HOST'];
    }
    return $configured;
}

function lb_stripe_request(string $method, string $path, array $params = []): array
{
    $cfg = lb_config();
    $secret = (string)($cfg['stripe']['secret_key'] ?? '');
    if ($secret === '' || str_contains($secret, 'REPLACE_ME')) {
        return [
            'ok' => false,
            'status' => 503,
            'error' => 'Stripe is not connected yet. Add your Stripe secret key in api/config.php.',
        ];
    }

    $url = 'https://api.stripe.com/v1/' . ltrim($path, '/');
    $ch = curl_init();
    $headers = [
        'Authorization: Bearer ' . $secret,
    ];

    if (strtoupper($method) === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
    } elseif (!empty($params)) {
        $url .= '?' . http_build_query($params);
    }

    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 20,
    ]);

    $body = curl_exec($ch);
    $curlErr = curl_error($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($body === false) {
        return ['ok' => false, 'status' => 502, 'error' => 'Could not reach Stripe: ' . $curlErr];
    }

    $decoded = json_decode($body, true);
    if (!is_array($decoded)) {
        return ['ok' => false, 'status' => $status ?: 502, 'error' => 'Unexpected response from Stripe.'];
    }

    if ($status >= 400) {
        $msg = $decoded['error']['message'] ?? 'Stripe request failed.';
        return ['ok' => false, 'status' => $status, 'error' => $msg, 'raw' => $decoded];
    }

    return ['ok' => true, 'status' => $status, 'data' => $decoded];
}

function lb_verify_stripe_signature(string $payload, string $sigHeader, string $secret, int $tolerance = 300): bool
{
    if ($sigHeader === '' || $secret === '') {
        return false;
    }
    $timestamp = null;
    $signatures = [];
    foreach (explode(',', $sigHeader) as $part) {
        $kv = explode('=', trim($part), 2);
        if (count($kv) !== 2) {
            continue;
        }
        if ($kv[0] === 't') {
            $timestamp = (int)$kv[1];
        } elseif ($kv[0] === 'v1') {
            $signatures[] = $kv[1];
        }
    }
    if ($timestamp === null || empty($signatures)) {
        return false;
    }
    if (abs(time() - $timestamp) > $tolerance) {
        return false;
    }
    $expected = hash_hmac('sha256', $timestamp . '.' . $payload, $secret);
    foreach ($signatures as $sig) {
        if (hash_equals($expected, $sig)) {
            return true;
        }
    }
    return false;
}

/**
 * Minimal zero-dependency SMTP sender for cPanel mailboxes (SSL port 465 or STARTTLS port 587).
 */
function lb_smtp_send(array $mailCfg, string $toEmail, string $subject, string $plainBody, string $htmlBody): array
{
    $host = trim((string)($mailCfg['smtp_host'] ?? ''));
    $port = (int)($mailCfg['smtp_port'] ?? 465);
    $secure = strtolower(trim((string)($mailCfg['smtp_secure'] ?? 'ssl')));
    $user = trim((string)($mailCfg['smtp_user'] ?? ''));
    $pass = (string)($mailCfg['smtp_pass'] ?? '');
    $fromEmail = trim((string)($mailCfg['from_email'] ?? $user));
    $fromName = (string)($mailCfg['from_name'] ?? 'Love Brain');

    if ($host === '' || $user === '' || $pass === '' || str_contains($pass, 'YOUR_CPANEL')) {
        return ['ok' => false, 'error' => 'SMTP email credentials are not configured in api/config.php.'];
    }

    $transport = ($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
    $fp = @stream_socket_client($transport, $errno, $errstr, 15);
    if (!$fp) {
        return ['ok' => false, 'error' => "Email connection failed: {$errstr} ({$errno})"];
    }
    stream_set_timeout($fp, 15);

    $read = static function () use ($fp): string {
        $resp = '';
        while (($line = fgets($fp, 515)) !== false) {
            $resp .= $line;
            if (strlen($line) >= 4 && $line[3] === ' ') {
                break;
            }
        }
        return $resp;
    };

    $cmd = static function (string $command, array $expectedCodes) use ($fp, $read): array {
        fwrite($fp, $command . "\r\n");
        $resp = $read();
        $code = (int)substr($resp, 0, 3);
        if (!in_array($code, $expectedCodes, true)) {
            return ['ok' => false, 'error' => trim($resp)];
        }
        return ['ok' => true, 'resp' => $resp];
    };

    $greeting = $read();
    if ((int)substr($greeting, 0, 3) !== 220) {
        fclose($fp);
        return ['ok' => false, 'error' => 'Unexpected mail server greeting.'];
    }

    $heloHost = $_SERVER['HTTP_HOST'] ?? 'lovebrainapp.havengrouphk.com';
    $r = $cmd('EHLO ' . preg_replace('/[^a-zA-Z0-9.-]/', '', $heloHost), [250]);
    if (!$r['ok']) {
        fclose($fp);
        return $r;
    }

    if ($secure === 'tls') {
        $r = $cmd('STARTTLS', [220]);
        if (!$r['ok']) {
            fclose($fp);
            return $r;
        }
        if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            fclose($fp);
            return ['ok' => false, 'error' => 'Could not start TLS with mail server.'];
        }
        $r = $cmd('EHLO ' . preg_replace('/[^a-zA-Z0-9.-]/', '', $heloHost), [250]);
        if (!$r['ok']) {
            fclose($fp);
            return $r;
        }
    }

    if ($user !== '' && $pass !== '') {
        $r = $cmd('AUTH LOGIN', [334]);
        if (!$r['ok']) { fclose($fp); return $r; }
        $r = $cmd(base64_encode($user), [334]);
        if (!$r['ok']) { fclose($fp); return $r; }
        $r = $cmd(base64_encode($pass), [235]);
        if (!$r['ok']) { fclose($fp); return $r; }
    }

    $r = $cmd('MAIL FROM:<' . $fromEmail . '>', [250]);
    if (!$r['ok']) { fclose($fp); return $r; }
    $r = $cmd('RCPT TO:<' . $toEmail . '>', [250, 251]);
    if (!$r['ok']) { fclose($fp); return $r; }
    $r = $cmd('DATA', [354]);
    if (!$r['ok']) { fclose($fp); return $r; }

    $domain = substr(strrchr($fromEmail, '@') ?: '@lovebrainapp.havengrouphk.com', 1);
    $messageId = '<' . bin2hex(random_bytes(12)) . '@' . $domain . '>';
    $boundary = 'lb_' . bin2hex(random_bytes(12));
    $headers = [
        'From: ' . sprintf('"%s" <%s>', str_replace(['"', "\r", "\n"], '', $fromName), $fromEmail),
        'To: <' . $toEmail . '>',
        'Subject: ' . $subject,
        'Date: ' . date(DATE_RFC2822),
        'Message-ID: ' . $messageId,
        'MIME-Version: 1.0',
        'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
    ];

    $normPlain = str_replace("\n", "\r\n", str_replace(["\r\n", "\r"], "\n", $plainBody));
    $normHtml = str_replace("\n", "\r\n", str_replace(["\r\n", "\r"], "\n", $htmlBody));

    $message = implode("\r\n", $headers) . "\r\n\r\n"
        . "--{$boundary}\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: 8bit\r\n\r\n"
        . $normPlain . "\r\n\r\n"
        . "--{$boundary}\r\n"
        . "Content-Type: text/html; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: 8bit\r\n\r\n"
        . $normHtml . "\r\n\r\n"
        . "--{$boundary}--\r\n";

    $message = preg_replace('/(?m)^\./', '..', $message);
    fwrite($fp, $message . ".\r\n");
    $resp = $read();
    $cmd('QUIT', [221]);
    fclose($fp);

    if ((int)substr($resp, 0, 3) !== 250) {
        return ['ok' => false, 'error' => 'Mail server rejected message: ' . trim($resp)];
    }
    return ['ok' => true];
}

function lb_send_magic_link_email(string $toEmail, string $name, string $magicUrl): array
{
    $cfg = lb_config();
    $mailCfg = $cfg['mail'] ?? [];
    $greeting = $name !== '' ? "Hi {$name}," : 'Hi there,';
    $subject = 'Your Love Brain sign-in link';

    $plain = "{$greeting}\n\n"
        . "Tap the link below to open your Love Brain account:\n\n"
        . "{$magicUrl}\n\n"
        . "This link expires in 15 minutes and can only be used once.\n"
        . "If you did not request this, you can safely ignore this email.\n\n"
        . "— Love Brain\n";

    $safeGreeting = htmlspecialchars($greeting, ENT_QUOTES, 'UTF-8');
    $safeUrl = htmlspecialchars($magicUrl, ENT_QUOTES, 'UTF-8');
    $html = <<<HTML
<!DOCTYPE html>
<html>
<body style="margin:0;padding:32px 16px;background:#0b0910;color:#f3e6d8;font-family:Georgia,serif;">
  <div style="max-width:440px;margin:0 auto;padding:32px 26px;background:#1a1528;border:1px solid rgba(243,230,216,0.28);border-radius:10px;">
    <p style="margin:0 0 18px;font-family:Inter,system-ui,sans-serif;font-size:11px;letter-spacing:0.2em;text-transform:uppercase;color:rgba(243,230,216,0.62);">Love Brain</p>
    <p style="margin:0 0 14px;font-size:17px;line-height:1.5;color:#f3e6d8;">{$safeGreeting}</p>
    <p style="margin:0 0 24px;font-size:15px;line-height:1.6;color:rgba(243,230,216,0.82);">Tap the button below to sign in to your Love Brain reading sanctuary.</p>
    <p style="margin:0 0 24px;">
      <a href="{$safeUrl}" style="display:inline-block;padding:12px 22px;background:#f3e6d8;color:#1a1528;text-decoration:none;border-radius:999px;font-family:Inter,system-ui,sans-serif;font-size:12px;font-weight:600;letter-spacing:0.14em;text-transform:uppercase;">Open Love Brain</a>
    </p>
    <p style="margin:0;font-family:Inter,system-ui,sans-serif;font-size:12px;line-height:1.5;color:rgba(243,230,216,0.5);">This sign-in link expires in 15 minutes and works once. If you didn’t request it, you can ignore this email.</p>
  </div>
</body>
</html>
HTML;

    $mode = strtolower((string)($mailCfg['mode'] ?? 'smtp'));
    if ($mode === 'smtp') {
        return lb_smtp_send($mailCfg, $toEmail, $subject, $plain, $html);
    }

    $fromEmail = (string)($mailCfg['from_email'] ?? 'noreply@lovebrainapp.havengrouphk.com');
    $fromName = str_replace(['"', "\r", "\n"], '', (string)($mailCfg['from_name'] ?? 'Love Brain'));
    $headers = "From: \"{$fromName}\" <{$fromEmail}>\r\n"
        . "MIME-Version: 1.0\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n";

    $sent = @mail($toEmail, $subject, $plain, $headers);
    return $sent ? ['ok' => true] : ['ok' => false, 'error' => 'Could not send sign-in email.'];
}


function lb_create_session(PDO $pdo, int $userId): void
{
    $now = time();
    $sessionToken = bin2hex(random_bytes(32));
    $sessionExpires = $now + LB_SESSION_TTL;
    $pdo->prepare('
        INSERT INTO sessions (token_hash, user_id, expires_at, created_at)
        VALUES (:hash, :user_id, :expires_at, :created_at)
    ')->execute([
        ':hash' => hash('sha256', $sessionToken),
        ':user_id' => $userId,
        ':expires_at' => $sessionExpires,
        ':created_at' => $now,
    ]);
    lb_set_session_cookie($sessionToken, $sessionExpires);
}

function lb_valid_password(string $password): bool
{
    return strlen($password) >= 8 && strlen($password) <= 200;
}

/** Block brute-force guessing: max 8 failed attempts per email per 15 minutes. */
function lb_login_throttled(PDO $pdo, string $email): bool
{
    $pdo->prepare('DELETE FROM login_attempts WHERE created_at < :old')->execute([':old' => time() - 3600]);
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE email = :email AND created_at > :since');
    $stmt->execute([':email' => $email, ':since' => time() - 900]);
    return (int)$stmt->fetchColumn() >= 8;
}

function lb_login_failed(PDO $pdo, string $email): void
{
    $pdo->prepare('INSERT INTO login_attempts (email, created_at) VALUES (:email, :now)')->execute([':email' => $email, ':now' => time()]);
}
