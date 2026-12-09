<?php
declare(strict_types=1);

/**
 * Loads api/config.php, opens a PDO database connection (MySQL on cPanel,
 * SQLite locally), and ensures the required tables exist.
 */

function lb_config(): array
{
    static $cfg = null;
    if ($cfg !== null) {
        return $cfg;
    }
    $path = __DIR__ . '/config.php';
    if (!is_file($path)) {
        http_response_code(503);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => false,
            'error' => 'Server not configured yet. Copy api/config.example.php to api/config.php on cPanel.',
        ]);
        exit;
    }
    $loaded = require $path;
    if (!is_array($loaded)) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'Invalid api/config.php']);
        exit;
    }
    $cfg = $loaded;
    return $cfg;
}

if (!function_exists('str_contains')) {
    function str_contains(string $haystack, string $needle): bool
    {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}
if (!function_exists('str_starts_with')) {
    function str_starts_with(string $haystack, string $needle): bool
    {
        return $needle === '' || strncmp($haystack, $needle, strlen($needle)) === 0;
    }
}

function lb_db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $cfg = lb_config();
    $db = $cfg['db'] ?? [];
    $driver = strtolower((string)($db['driver'] ?? 'mysql'));

    try {
        if ($driver === 'sqlite') {
            $sqlitePath = (string)($db['sqlite_path'] ?? (__DIR__ . '/dev.sqlite'));
            $pdo = new PDO('sqlite:' . $sqlitePath);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $pdo->exec('PRAGMA foreign_keys = ON');
            lb_ensure_schema_sqlite($pdo);
            lb_ensure_master_admin($pdo);
            lb_ensure_default_promo($pdo);
            return $pdo;
        }

        $host = (string)($db['host'] ?? 'localhost');
        $name = (string)($db['name'] ?? '');
        $user = (string)($db['user'] ?? '');
        $pass = (string)($db['pass'] ?? '');
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $host, $name);

        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        lb_ensure_schema_mysql($pdo);
        lb_ensure_master_admin($pdo);
        lb_ensure_default_promo($pdo);
        return $pdo;
    } catch (Throwable $e) {
        error_log('Love Brain DB error: ' . $e->getMessage());
        http_response_code(503);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => false,
            'error' => 'Service temporarily unavailable. Please try again in a moment.',
        ]);
        exit;
    }
}

function lb_ensure_master_admin(PDO $pdo): void
{
    $email = 'martinsham8888@msn.com';
    $now = time();
    $stmt = $pdo->prepare('SELECT id, membership, name, plan, password_hash FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    $row = $stmt->fetch();
    if (!$row) {
        $ins = $pdo->prepare('
            INSERT INTO users (email, name, membership, plan, password_hash, created_at, updated_at)
            VALUES (:email, :name, :membership, :plan, :ph, :created_at, :updated_at)
        ');
        $ins->execute([
            ':email' => $email,
            ':name' => 'Martin',
            ':membership' => 'pro',
            ':plan' => 'admin',
            ':ph' => password_hash('88888888', PASSWORD_DEFAULT),
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);
        return;
    }
    // Seed the starter password ONLY when none exists yet, so a changed password is never overwritten.
    if (empty($row['password_hash'])) {
        $pdo->prepare('UPDATE users SET password_hash = :ph WHERE id = :id')->execute([
            ':ph' => password_hash('88888888', PASSWORD_DEFAULT),
            ':id' => (int)$row['id'],
        ]);
    }
    if (($row['membership'] ?? '') !== 'pro' || ($row['plan'] ?? '') !== 'admin' || trim((string)($row['name'] ?? '')) === '') {
        $upd = $pdo->prepare('
            UPDATE users
            SET name = :name, membership = :membership, plan = :plan, updated_at = :now
            WHERE id = :id
        ');
        $upd->execute([
            ':name' => 'Martin',
            ':membership' => 'pro',
            ':plan' => 'admin',
            ':now' => $now,
            ':id' => (int)$row['id'],
        ]);
    }
}

function lb_ensure_default_promo(PDO $pdo): void
{
    $stmt = $pdo->prepare('SELECT id FROM promo_codes WHERE code = :code LIMIT 1');
    $stmt->execute([':code' => 'HAVEN']);
    if (!$stmt->fetch()) {
        $pdo->prepare('
            INSERT INTO promo_codes (code, days, max_uses, used_count, active, expires_at, created_at)
            VALUES (:code, :days, NULL, 0, 1, NULL, :now)
        ')->execute([
            ':code' => 'HAVEN',
            ':days' => 7,
            ':now' => time(),
        ]);
    }
}

function lb_ensure_schema_sqlite(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            email TEXT NOT NULL UNIQUE,
            name TEXT NOT NULL DEFAULT '',
            membership TEXT NOT NULL DEFAULT 'free',
            plan TEXT DEFAULT NULL,
            stripe_customer_id TEXT DEFAULT NULL,
            stripe_subscription_id TEXT DEFAULT NULL,
            current_period_end INTEGER DEFAULT NULL,
            created_at INTEGER NOT NULL,
            updated_at INTEGER NOT NULL
        );
        CREATE TABLE IF NOT EXISTS magic_links (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            token_hash TEXT NOT NULL UNIQUE,
            email TEXT NOT NULL,
            name TEXT NOT NULL DEFAULT '',
            expires_at INTEGER NOT NULL,
            used_at INTEGER DEFAULT NULL,
            created_at INTEGER NOT NULL
        );
        CREATE TABLE IF NOT EXISTS sessions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            token_hash TEXT NOT NULL UNIQUE,
            user_id INTEGER NOT NULL,
            expires_at INTEGER NOT NULL,
            created_at INTEGER NOT NULL,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        );
        CREATE TABLE IF NOT EXISTS user_state (
            user_id INTEGER PRIMARY KEY,
            state_json TEXT NOT NULL,
            updated_at INTEGER NOT NULL,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        );
        CREATE TABLE IF NOT EXISTS login_attempts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            email TEXT NOT NULL,
            created_at INTEGER NOT NULL
        );
        CREATE TABLE IF NOT EXISTS promo_codes (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            code TEXT NOT NULL UNIQUE,
            days INTEGER NOT NULL DEFAULT 7,
            max_uses INTEGER DEFAULT NULL,
            used_count INTEGER NOT NULL DEFAULT 0,
            active INTEGER NOT NULL DEFAULT 1,
            expires_at INTEGER DEFAULT NULL,
            created_at INTEGER NOT NULL
        );
        CREATE TABLE IF NOT EXISTS promo_redemptions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            promo_code_id INTEGER NOT NULL,
            user_id INTEGER NOT NULL,
            code TEXT NOT NULL,
            days INTEGER NOT NULL,
            redeemed_at INTEGER NOT NULL,
            expires_at INTEGER NOT NULL,
            UNIQUE (promo_code_id, user_id),
            FOREIGN KEY (promo_code_id) REFERENCES promo_codes(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        );
        CREATE TABLE IF NOT EXISTS service_bookings (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            user_name TEXT NOT NULL DEFAULT '',
            user_email TEXT NOT NULL DEFAULT '',
            service_type TEXT NOT NULL,
            format TEXT NOT NULL DEFAULT 'Online',
            preferred_time TEXT NOT NULL DEFAULT '',
            notes TEXT NOT NULL DEFAULT '',
            status TEXT NOT NULL DEFAULT 'pending',
            admin_notes TEXT NOT NULL DEFAULT '',
            created_at INTEGER NOT NULL,
            updated_at INTEGER NOT NULL,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        );
        CREATE TABLE IF NOT EXISTS app_settings (
            k TEXT PRIMARY KEY,
            v TEXT NOT NULL
        );
        CREATE TABLE IF NOT EXISTS push_subscriptions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            scope TEXT NOT NULL DEFAULT 'app',
            endpoint TEXT NOT NULL UNIQUE,
            p256dh TEXT NOT NULL,
            auth TEXT NOT NULL,
            lang TEXT NOT NULL DEFAULT 'en',
            enabled INTEGER NOT NULL DEFAULT 1,
            last_sent_date TEXT DEFAULT NULL,
            created_at INTEGER NOT NULL,
            updated_at INTEGER NOT NULL,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        );
    ");
    $cols = $pdo->query('PRAGMA table_info(users)')->fetchAll();
    $has = false;
    foreach ($cols as $c) {
        if (($c['name'] ?? '') === 'password_hash') { $has = true; }
    }
    if (!$has) {
        $pdo->exec('ALTER TABLE users ADD COLUMN password_hash TEXT DEFAULT NULL');
    }
    $addCol = static function (PDO $db, string $table, string $col, string $def): void {
        $rows = $db->query("PRAGMA table_info({$table})")->fetchAll();
        foreach ($rows as $r) {
            if (($r['name'] ?? '') === $col) {
                return;
            }
        }
        $db->exec("ALTER TABLE {$table} ADD COLUMN {$col} {$def}");
    };
    $addCol($pdo, 'promo_codes', 'promo_type', "TEXT NOT NULL DEFAULT 'app_pro'");
    $addCol($pdo, 'promo_codes', 'discount_type', 'TEXT DEFAULT NULL');
    $addCol($pdo, 'promo_codes', 'discount_value', "TEXT NOT NULL DEFAULT ''");
    $addCol($pdo, 'promo_codes', 'offer_label', "TEXT NOT NULL DEFAULT ''");
    $addCol($pdo, 'service_bookings', 'whatsapp', "TEXT NOT NULL DEFAULT ''");
    $addCol($pdo, 'service_bookings', 'promo_code', "TEXT NOT NULL DEFAULT ''");
    $addCol($pdo, 'service_bookings', 'promo_offer', "TEXT NOT NULL DEFAULT ''");
}

function lb_ensure_schema_mysql(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(255) NOT NULL UNIQUE,
            name VARCHAR(120) NOT NULL DEFAULT '',
            membership VARCHAR(20) NOT NULL DEFAULT 'free',
            plan VARCHAR(20) DEFAULT NULL,
            stripe_customer_id VARCHAR(120) DEFAULT NULL,
            stripe_subscription_id VARCHAR(120) DEFAULT NULL,
            current_period_end BIGINT DEFAULT NULL,
            created_at BIGINT NOT NULL,
            updated_at BIGINT NOT NULL,
            INDEX idx_stripe_customer (stripe_customer_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS magic_links (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            token_hash CHAR(64) NOT NULL UNIQUE,
            email VARCHAR(255) NOT NULL,
            name VARCHAR(120) NOT NULL DEFAULT '',
            expires_at BIGINT NOT NULL,
            used_at BIGINT DEFAULT NULL,
            created_at BIGINT NOT NULL,
            INDEX idx_magic_email (email)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS sessions (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            token_hash CHAR(64) NOT NULL UNIQUE,
            user_id INT UNSIGNED NOT NULL,
            expires_at BIGINT NOT NULL,
            created_at BIGINT NOT NULL,
            INDEX idx_sessions_user (user_id),
            CONSTRAINT fk_sessions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS user_state (
            user_id INT UNSIGNED NOT NULL PRIMARY KEY,
            state_json LONGTEXT NOT NULL,
            updated_at BIGINT NOT NULL,
            CONSTRAINT fk_user_state_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS login_attempts (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(255) NOT NULL,
            created_at BIGINT NOT NULL,
            INDEX idx_login_email (email, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS promo_codes (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            code VARCHAR(64) NOT NULL UNIQUE,
            days INT UNSIGNED NOT NULL DEFAULT 7,
            max_uses INT UNSIGNED DEFAULT NULL,
            used_count INT UNSIGNED NOT NULL DEFAULT 0,
            active TINYINT(1) NOT NULL DEFAULT 1,
            expires_at BIGINT DEFAULT NULL,
            created_at BIGINT NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS promo_redemptions (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            promo_code_id INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            code VARCHAR(64) NOT NULL,
            days INT UNSIGNED NOT NULL,
            redeemed_at BIGINT NOT NULL,
            expires_at BIGINT NOT NULL,
            UNIQUE KEY uq_promo_user (promo_code_id, user_id),
            INDEX idx_redemption_user (user_id),
            CONSTRAINT fk_redemption_promo FOREIGN KEY (promo_code_id) REFERENCES promo_codes(id) ON DELETE CASCADE,
            CONSTRAINT fk_redemption_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS service_bookings (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            user_name VARCHAR(120) NOT NULL DEFAULT '',
            user_email VARCHAR(255) NOT NULL DEFAULT '',
            service_type VARCHAR(80) NOT NULL,
            format VARCHAR(40) NOT NULL DEFAULT 'Online',
            preferred_time VARCHAR(160) NOT NULL DEFAULT '',
            notes TEXT NOT NULL,
            status VARCHAR(24) NOT NULL DEFAULT 'pending',
            admin_notes TEXT NOT NULL,
            created_at BIGINT NOT NULL,
            updated_at BIGINT NOT NULL,
            INDEX idx_bookings_status (status, created_at),
            INDEX idx_bookings_user (user_id),
            CONSTRAINT fk_bookings_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS app_settings (
            k VARCHAR(80) NOT NULL PRIMARY KEY,
            v TEXT NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS push_subscriptions (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            scope VARCHAR(16) NOT NULL DEFAULT 'app',
            endpoint VARCHAR(512) NOT NULL UNIQUE,
            p256dh VARCHAR(255) NOT NULL,
            auth VARCHAR(255) NOT NULL,
            lang VARCHAR(8) NOT NULL DEFAULT 'en',
            enabled TINYINT(1) NOT NULL DEFAULT 1,
            last_sent_date VARCHAR(16) DEFAULT NULL,
            created_at BIGINT NOT NULL,
            updated_at BIGINT NOT NULL,
            INDEX idx_push_scope (scope, enabled),
            INDEX idx_push_user (user_id),
            CONSTRAINT fk_push_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $col = $pdo->query("SHOW COLUMNS FROM users LIKE 'password_hash'")->fetch();
    if (!$col) {
        $pdo->exec('ALTER TABLE users ADD COLUMN password_hash VARCHAR(255) DEFAULT NULL');
    }
    $addColMysql = static function (PDO $db, string $table, string $colName, string $def): void {
        $exists = $db->query("SHOW COLUMNS FROM {$table} LIKE '{$colName}'")->fetch();
        if (!$exists) {
            $db->exec("ALTER TABLE {$table} ADD COLUMN {$colName} {$def}");
        }
    };
    $addColMysql($pdo, 'promo_codes', 'promo_type', "VARCHAR(24) NOT NULL DEFAULT 'app_pro'");
    $addColMysql($pdo, 'promo_codes', 'discount_type', 'VARCHAR(24) DEFAULT NULL');
    $addColMysql($pdo, 'promo_codes', 'discount_value', "VARCHAR(120) NOT NULL DEFAULT ''");
    $addColMysql($pdo, 'promo_codes', 'offer_label', "VARCHAR(160) NOT NULL DEFAULT ''");
    $addColMysql($pdo, 'service_bookings', 'whatsapp', "VARCHAR(40) NOT NULL DEFAULT ''");
    $addColMysql($pdo, 'service_bookings', 'promo_code', "VARCHAR(64) NOT NULL DEFAULT ''");
    $addColMysql($pdo, 'service_bookings', 'promo_offer', "VARCHAR(160) NOT NULL DEFAULT ''");
}
