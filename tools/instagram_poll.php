<?php

declare(strict_types=1);

/**
 * Rezervna provera Instagram poruka preko Conversations API-ja (kad webhook ne stiže).
 * Prvo pokretanje samo zapamti postojeće poruke; posle toga odgovara na nove.
 *
 *   php tools/instagram_poll.php
 *
 * Cron (svaki minut, kao web korisnik):
 *   crontab -u www-data -e
 *   * * * * * cd /var/www/berza && php tools/instagram_poll.php >> /tmp/instagram_poll.log 2>&1
 */

define('KT_SKIP_BACKGROUND', true);
require_once dirname(__DIR__) . '/config/bootstrap.php';

$r = igBotPollConversations();
if (empty($r['ok'])) {
    fwrite(STDERR, date('Y-m-d H:i') . ' ' . ($r['error'] ?? 'greška') . "\n");
    exit(1);
}
if (!empty($r['baseline'])) {
    echo date('Y-m-d H:i') . ' prvo pokretanje: zapamćene postojeće poruke (' . $r['checked'] . '), od sada odgovaram na nove' . "\n";
    exit(0);
}
if ($r['new'] > 0) {
    echo date('Y-m-d H:i') . ' novih poruka ' . $r['new'] . ', obrađeno ' . $r['handled'] . "\n";
}
