<?php
/**
 * Love Brain — cPanel Server Configuration Template
 *
 * RECOMMENDED (Option A — GitHub Secrets):
 *   Save your SMTP, Stripe, and optional MySQL credentials as GitHub Actions
 *   Secrets and run the manual "Deploy Love Brain to cPanel" workflow in
 *   `deploy-full-app` mode. The workflow safely generates `api/config.php`
 *   on cPanel using PHP `var_export()` and automatically falls back to a
 *   private SQLite database (`api/lovebrain.sqlite`) if MySQL secrets are omitted.
 *
 * MANUAL ALTERNATIVE (Option B):
 *   Copy this file to `api/config.php` on your cPanel server and fill in your
 *   real values directly. Never commit `api/config.php` to GitHub.
 */

return [
    // Your live app URL (no trailing slash)
    'app_url' => 'https://lovebrainapp.havengrouphk.com',

    // Set to false on your live cPanel server.
    // Only true during local preview so magic links can be clicked without email setup.
    'dev_mode' => false,

    // Database settings (use 'mysql' on cPanel)
    'db' => [
        'driver' => 'mysql',
        'host' => 'localhost',
        'name' => 'YOUR_CPANEL_DB_NAME',
        'user' => 'YOUR_CPANEL_DB_USER',
        'pass' => 'YOUR_CPANEL_DB_PASSWORD',
        // Used only if driver is 'sqlite' (for local testing)
        'sqlite_path' => __DIR__ . '/dev.sqlite',
    ],

    // Stripe settings (start with Test Mode keys, then switch to Live keys when ready)
    'stripe' => [
        'secret_key' => 'sk_test_REPLACE_ME',
        'webhook_secret' => 'whsec_REPLACE_ME',
        'price_monthly' => 'price_REPLACE_HKD_30_MONTHLY',
        'price_yearly' => 'price_REPLACE_HKD_300_YEARLY',
    ],

    // cPanel Email settings for sending magic sign-in links
    'mail' => [
        'mode' => 'smtp', // 'smtp' (recommended on cPanel) or 'php_mail'
        'from_email' => 'noreply@lovebrainapp.havengrouphk.com',
        'from_name' => 'Love Brain',
        'smtp_host' => 'mail.havengrouphk.com',
        'smtp_port' => 465,
        'smtp_secure' => 'ssl', // 'ssl' for port 465, 'tls' for port 587
        'smtp_user' => 'noreply@lovebrainapp.havengrouphk.com',
        'smtp_pass' => 'YOUR_CPANEL_EMAIL_PASSWORD',
    ],
];
