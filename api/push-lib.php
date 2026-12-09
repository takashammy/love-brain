<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

function lb_b64url_encode(string $bin): string
{
    return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
}

function lb_b64url_decode(string $str): string
{
    $pad = strlen($str) % 4;
    if ($pad > 0) {
        $str .= str_repeat('=', 4 - $pad);
    }
    return (string)base64_decode(strtr($str, '-_', '+/'), true);
}

/**
 * Retrieve (or auto-generate once) the VAPID P-256 keypair stored in app_settings.
 */
function lb_vapid_keys(PDO $pdo): array
{
    $stmt = $pdo->prepare('SELECT k, v FROM app_settings WHERE k IN (:k1, :k2, :k3)');
    $stmt->execute([':k1' => 'vapid_public', ':k2' => 'vapid_private_pem', ':k3' => 'vapid_subject']);
    $map = [];
    foreach ($stmt->fetchAll() as $r) {
        $map[$r['k']] = $r['v'];
    }
    if (!empty($map['vapid_public']) && !empty($map['vapid_private_pem'])) {
        return [
            'publicKey' => $map['vapid_public'],
            'privatePem' => $map['vapid_private_pem'],
            'subject' => $map['vapid_subject'] ?: 'mailto:support@havengrouphk.com',
        ];
    }

    $res = openssl_pkey_new([
        'curve_name' => 'prime256v1',
        'private_key_type' => OPENSSL_KEYTYPE_EC,
    ]);
    if (!$res) {
        throw new RuntimeException('Could not generate VAPID keypair.');
    }
    $details = openssl_pkey_get_details($res);
    $x = str_pad($details['ec']['x'], 32, "\0", STR_PAD_LEFT);
    $y = str_pad($details['ec']['y'], 32, "\0", STR_PAD_LEFT);
    $rawPub = "\x04" . $x . $y;
    $pubB64 = lb_b64url_encode($rawPub);
    openssl_pkey_export($res, $privPem);
    $subject = 'mailto:support@havengrouphk.com';

    $ins = $pdo->prepare('INSERT INTO app_settings (k, v) VALUES (:k, :v)');
    foreach ([
        'vapid_public' => $pubB64,
        'vapid_private_pem' => $privPem,
        'vapid_subject' => $subject,
    ] as $k => $v) {
        try {
            $ins->execute([':k' => $k, ':v' => $v]);
        } catch (Throwable $e) {
            // Concurrent init; ignore duplicate key
        }
    }

    return [
        'publicKey' => $pubB64,
        'privatePem' => $privPem,
        'subject' => $subject,
    ];
}

/**
 * Convert DER-encoded ECDSA signature from openssl_sign into 64-byte raw R||S for JWT ES256.
 */
function lb_der_to_jose(string $der): string
{
    $offset = 0;
    if (ord($der[$offset++]) !== 0x30) {
        throw new RuntimeException('Invalid DER signature');
    }
    $len = ord($der[$offset++]);
    if ($len & 0x80) {
        $offset += ($len & 0x7f);
    }
    if (ord($der[$offset++]) !== 0x02) {
        throw new RuntimeException('Invalid DER R');
    }
    $rLen = ord($der[$offset++]);
    $r = substr($der, $offset, $rLen);
    $offset += $rLen;
    if (ord($der[$offset++]) !== 0x02) {
        throw new RuntimeException('Invalid DER S');
    }
    $sLen = ord($der[$offset++]);
    $s = substr($der, $offset, $sLen);

    $r = str_pad(ltrim($r, "\0"), 32, "\0", STR_PAD_LEFT);
    $s = str_pad(ltrim($s, "\0"), 32, "\0", STR_PAD_LEFT);
    return substr($r, -32) . substr($s, -32);
}

/**
 * Wrap a 65-byte uncompressed P-256 public key into SubjectPublicKeyInfo PEM for openssl_pkey_derive.
 */
function lb_p256_raw_pub_to_pem(string $raw65): string
{
    // ASN.1 SPKI header for id-ecPublicKey + prime256v1 (26 bytes)
    $prefix = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200');
    $der = $prefix . $raw65;
    return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
}

function lb_hkdf(string $salt, string $ikm, string $info, int $length): string
{
    $prk = hash_hmac('sha256', $ikm, $salt, true);
    return substr(hash_hmac('sha256', $info . "\x01", $prk, true), 0, $length);
}

/**
 * Encrypt Web Push payload using RFC 8291 (aes128gcm).
 */
function lb_webpush_encrypt(string $plaintext, string $userPubB64, string $userAuthB64): string
{
    $uaPub = lb_b64url_decode($userPubB64);
    $authSecret = lb_b64url_decode($userAuthB64);
    if (strlen($uaPub) !== 65 || strlen($authSecret) !== 16) {
        throw new RuntimeException('Invalid subscription keys');
    }

    $localKey = openssl_pkey_new([
        'curve_name' => 'prime256v1',
        'private_key_type' => OPENSSL_KEYTYPE_EC,
    ]);
    $localDetails = openssl_pkey_get_details($localKey);
    $asPub = "\x04"
        . str_pad($localDetails['ec']['x'], 32, "\0", STR_PAD_LEFT)
        . str_pad($localDetails['ec']['y'], 32, "\0", STR_PAD_LEFT);

    $peerKey = openssl_pkey_get_public(lb_p256_raw_pub_to_pem($uaPub));
    if (!$peerKey) {
        throw new RuntimeException('Invalid subscriber public key');
    }

    $sharedSecret = openssl_pkey_derive($peerKey, $localKey, 32);
    if ($sharedSecret === false) {
        throw new RuntimeException('ECDH key derivation failed');
    }

    $salt = random_bytes(16);
    $ikmInfo = "WebPush: info\x00" . $uaPub . $asPub;
    $ikm = lb_hkdf($authSecret, $sharedSecret, $ikmInfo, 32);

    $cek = lb_hkdf($salt, $ikm, "Content-Encoding: aes128gcm\x00", 16);
    $nonce = lb_hkdf($salt, $ikm, "Content-Encoding: nonce\x00", 12);

    $padded = $plaintext . "\x02"; // delimiter byte for final record
    $tag = '';
    $ciphertext = openssl_encrypt($padded, 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag);
    if ($ciphertext === false) {
        throw new RuntimeException('AES-128-GCM encryption failed');
    }

    // RFC 8188 header: salt(16) || rs(4, 4096) || idlen(1, 65) || keyid(65)
    $header = $salt . pack('N', 4096) . chr(65) . $asPub;
    return $header . $ciphertext . $tag;
}

/**
 * Send one encrypted Web Push notification. Automatically deletes expired (404/410) subscriptions.
 */
function lb_webpush_send(PDO $pdo, array $sub, array $payload): array
{
    $endpoint = (string)($sub['endpoint'] ?? '');
    if ($endpoint === '' || !str_starts_with($endpoint, 'https://')) {
        return ['ok' => false, 'status' => 0, 'error' => 'Invalid endpoint'];
    }

    try {
        $vapid = lb_vapid_keys($pdo);
        $parts = parse_url($endpoint);
        $aud = ($parts['scheme'] ?? 'https') . '://' . ($parts['host'] ?? '') . (isset($parts['port']) ? ':' . $parts['port'] : '');

        $jwtHeader = lb_b64url_encode(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
        $jwtClaims = lb_b64url_encode(json_encode([
            'aud' => $aud,
            'exp' => time() + 43200,
            'sub' => $vapid['subject'],
        ]));
        $signingInput = $jwtHeader . '.' . $jwtClaims;

        $privKey = openssl_pkey_get_private($vapid['privatePem']);
        if (!$privKey || !openssl_sign($signingInput, $derSig, $privKey, OPENSSL_ALGO_SHA256)) {
            return ['ok' => false, 'status' => 0, 'error' => 'VAPID sign failed'];
        }
        $jwt = $signingInput . '.' . lb_b64url_encode(lb_der_to_jose($derSig));

        $bodyJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $encrypted = lb_webpush_encrypt($bodyJson, (string)$sub['p256dh'], (string)$sub['auth']);

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $encrypted,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/octet-stream',
                'Content-Encoding: aes128gcm',
                'TTL: 86400',
                'Urgency: normal',
                'Authorization: vapid t=' . $jwt . ', k=' . $vapid['publicKey'],
                'Content-Length: ' . strlen($encrypted),
            ],
        ]);
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($code === 404 || $code === 410) {
            $pdo->prepare('DELETE FROM push_subscriptions WHERE endpoint = :ep')->execute([':ep' => $endpoint]);
            return ['ok' => false, 'status' => $code, 'expired' => true];
        }
        return ['ok' => ($code >= 200 && $code < 300), 'status' => $code, 'error' => $err ?: (string)$resp];
    } catch (Throwable $e) {
        error_log('Love Brain webpush error: ' . $e->getMessage());
        return ['ok' => false, 'status' => 0, 'error' => $e->getMessage()];
    }
}

/**
 * Push an instant lock-screen alert to all subscribed LB dash (admin) devices.
 */
function lb_notify_admins(PDO $pdo, string $title, string $body, string $url = '/dash'): void
{
    try {
        $rows = $pdo->query("
            SELECT endpoint, p256dh, auth
            FROM push_subscriptions
            WHERE scope = 'dash' AND enabled = 1
        ")->fetchAll();
        foreach ($rows as $sub) {
            lb_webpush_send($pdo, $sub, [
                'title' => $title,
                'body' => $body,
                'url' => $url,
                'icon' => '/icon-192.png',
                'badge' => '/icon-192.png',
            ]);
        }
    } catch (Throwable $e) {
        error_log('Love Brain admin push failed: ' . $e->getMessage());
    }
}
