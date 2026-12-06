<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

$pdo = lb_db();
$user = lb_current_user($pdo);

if (!$user) {
    lb_json([
        'ok' => true,
        'authenticated' => false,
        'user' => null,
    ]);
}

lb_json([
    'ok' => true,
    'authenticated' => true,
    'user' => lb_public_user($user),
]);
