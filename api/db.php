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
        return $pdo;
    } catch (Throwable $e) {
        http_response_code(503);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => false,
            'error' => 'Database connection failed: ' . $e->getMessage(),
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
    ");
    $cols = $pdo->query('PRAGMA table_info(users)')->fetchAll();
    $has = false;
    foreach ($cols as $c) {
        if (($c['name'] ?? '') === 'password_hash') { $has = true; }
    }
    if (!$has) {
        $pdo->exec('ALTER TABLE users ADD COLUMN password_hash TEXT DEFAULT NULL');
    }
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

    $col = $pdo->query("SHOW COLUMNS FROM users LIKE 'password_hash'")->fetch();
    if (!$col) {
        $pdo->exec('ALTER TABLE users ADD COLUMN password_hash VARCHAR(255) DEFAULT NULL');
    }
}
