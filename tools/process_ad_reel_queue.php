<?php

declare(strict_types=1);

/**
 * Cron worker: generiše reel + šalje u Telegram inbox (Grokbot).
 * Primer: * * * * * php /var/www/berza/tools/process_ad_reel_queue.php
 */

define('KT_SKIP_BACKGROUND', true);

require_once dirname(__DIR__) . '/config/bootstrap.php';

$limit = 2;
foreach ($argv ?? [] as $arg) {
    if (preg_match('/^--limit=(\d+)$/', (string)$arg, $m)) {
        $limit = max(1, (int)$m[1]);
    }
}

$result = processAdReelQueue($limit);
echo json_encode([
    'reel_queue' => $result,
    'ran_at' => date('c'),
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . PHP_EOL;
