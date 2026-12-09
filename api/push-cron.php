<?php
declare(strict_types=1);

/**
 * Daily 9:30 PM HKT reading reminder sender.
 * Run via cPanel Cron Job at 21:30 HKT (13:30 UTC):
 *   30 13 * * * /usr/local/bin/php /home/<cpanel_user>/public_html/lovebrainapp.havengrouphk.com/api/push-cron.php
 *
 * Skips any user who has ALREADY read a book today (HKT).
 */

require_once __DIR__ . '/push-lib.php';

$isCli = (PHP_SAPI === 'cli');
$pdo = lb_db();

// Allow CLI execution directly, or authenticated Master Admin manual trigger via POST
if (!$isCli) {
    lb_require_master_admin($pdo);
}

$tz = new DateTimeZone('Asia/Hong_Kong');
$nowDt = new DateTimeImmutable('now', $tz);
$todayHkt = $nowDt->format('Y-m-d');
$dayIndex = (int)$nowDt->format('z'); // 0..365 for rotating copy

// Curated, warm, non-generic daily reminders (EN / Traditional Chinese / Simplified Chinese)
$messages = [
    [
        'en' => ['Love Brain', '5 quiet minutes before bed — tonight’s relationship read is waiting.'],
        'tc' => ['戀愛腦', '睡前 5 分鐘，放下手機雜訊——今晚的愛情好書等你翻開。'],
        'sc' => ['恋爱脑', '睡前 5 分钟，放下手机杂讯——今晚的爱情好书等你翻开。'],
    ],
    [
        'en' => ['Love Brain', 'Don’t overthink tonight. One calm idea can shift how you love tomorrow.'],
        'tc' => ['戀愛腦', '今晚別再胡思亂想，讀一個讓心安定的愛情觀念吧。'],
        'sc' => ['恋爱脑', '今晚别再胡思乱想，读一个让心安定的爱情观念吧。'],
    ],
    [
        'en' => ['Love Brain', 'Today’s free read disappears at midnight — open it once to keep it forever.'],
        'tc' => ['戀愛腦', '今日免費精選午夜就換新——現在點開就能永久保留。'],
        'sc' => ['恋爱脑', '今日免费精选午夜就换新——现在点开就能永久保留。'],
    ],
    [
        'en' => ['Love Brain', 'Your future self (and your relationships) will thank you for these 5 minutes.'],
        'tc' => ['戀愛腦', '花 5 分鐘升級你的戀愛腦，未來的你會感謝今晚的自己。'],
        'sc' => ['恋爱脑', '花 5 分钟升级你的恋爱脑，未来的你会感谢今晚的自己。'],
    ],
    [
        'en' => ['Love Brain', 'A small daily step toward calmer communication and deeper closeness.'],
        'tc' => ['戀愛腦', '每天一小步，走向更安心、更有默契的親密關係。'],
        'sc' => ['恋爱脑', '每天一小步，走向更安心、更有默契的亲密关系。'],
    ],
    [
        'en' => ['Love Brain', 'Before you scroll for an hour, spend 5 minutes on something that stays with you.'],
        'tc' => ['戀愛腦', '在滑手機之前，先花 5 分鐘讀一點真正留得下來的東西。'],
        'sc' => ['恋爱脑', '在刷手机之前，先花 5 分钟读一点真正留得下来的东西。'],
    ],
    [
        'en' => ['Love Brain', 'Keep your gentle reading rhythm alive — tonight’s page is open for you.'],
        'tc' => ['戀愛腦', '延續你的溫柔閱讀節奏——今晚這一頁已經為你翻開。'],
        'sc' => ['恋爱脑', '延续你的温柔阅读节奏——今晚这一页已经为你翻开。'],
    ],
];

$pick = $messages[$dayIndex % count($messages)];

$subs = $pdo->query("
    SELECT ps.id, ps.user_id, ps.endpoint, ps.p256dh, ps.auth, ps.lang, ps.last_sent_date, us.state_json
    FROM push_subscriptions ps
    LEFT JOIN user_state us ON us.user_id = ps.user_id
    WHERE ps.scope = 'app' AND ps.enabled = 1
")->fetchAll();

$sentCount = 0;
$skippedRead = 0;
$skippedDup = 0;
$failedCount = 0;

foreach ($subs as $sub) {
    if (($sub['last_sent_date'] ?? '') === $todayHkt) {
        $skippedDup++;
        continue;
    }

    // Check if the user has ALREADY read a book today (HKT) & read their latest Profile language
    $alreadyReadToday = false;
    $lang = in_array(($sub['lang'] ?? 'en'), ['en', 'tc', 'sc'], true) ? $sub['lang'] : 'en';
    if (!empty($sub['state_json'])) {
        $state = json_decode((string)$sub['state_json'], true);
        if (is_array($state)) {
            if (array_key_exists('bilingual', $state)) {
                if (!empty($state['bilingual'])) {
                    $lang = (($state['script'] ?? 'tc') === 'sc') ? 'sc' : 'tc';
                } else {
                    $lang = 'en';
                }
            }
            if (isset($state['logs'][$todayHkt]) && is_array($state['logs'][$todayHkt])) {
                foreach ($state['logs'][$todayHkt] as $entry) {
                    if (is_array($entry) && !empty($entry['read'])) {
                        $alreadyReadToday = true;
                        break;
                    }
                }
            }
        }
    }

    if ($alreadyReadToday) {
        $skippedRead++;
        continue;
    }

    [$title, $bodyText] = $pick[$lang];

    $res = lb_webpush_send($pdo, $sub, [
        'title' => $title,
        'body' => $bodyText,
        'url' => '/app',
        'icon' => '/icon-192.png',
        'badge' => '/icon-192.png',
    ]);

    if ($res['ok']) {
        $sentCount++;
        $pdo->prepare('UPDATE push_subscriptions SET last_sent_date = :d WHERE id = :id')
            ->execute([':d' => $todayHkt, ':id' => (int)$sub['id']]);
    } else {
        $failedCount++;
    }
}

$summary = [
    'ok' => true,
    'dateHkt' => $todayHkt,
    'sent' => $sentCount,
    'skippedAlreadyRead' => $skippedRead,
    'skippedAlreadySent' => $skippedDup,
    'failed' => $failedCount,
];

if ($isCli) {
    echo json_encode($summary) . "\n";
} else {
    lb_json($summary);
}
