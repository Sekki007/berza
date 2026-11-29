<?php

declare(strict_types=1);

/**
 * Rezervna provera Instagram poruka preko Conversations API-ja (kad webhook ne stiže).
 * Prvo pokretanje samo zapamti postojeće poruke; posle toga odgovara na nove.
 *
 *   php tools/instagram_poll.php
 *   php tools/instagram_poll.php --debug   # šta API vraća (bez teksta poruka)
 *
 * Cron (svaki minut, kao web korisnik):
 *   crontab -u www-data -e
 *   * * * * * cd /var/www/berza && php tools/instagram_poll.php >> /tmp/instagram_poll.log 2>&1
 */

define('KT_SKIP_BACKGROUND', true);
require_once dirname(__DIR__) . '/config/bootstrap.php';

$r = igBotPollConversations();
if (in_array('--debug', $argv, true)) {
    echo 'Odgovor API-ja, ključevi: ' . implode(', ', (array)($r['raw_keys'] ?? [])) . "\n";
    echo 'Razgovora: ' . count((array)($r['conversations'] ?? [])) . ', pregledano poruka: ' . (int)($r['checked'] ?? 0) . "\n";
    foreach (array_slice((array)($r['conversations'] ?? []), 0, 10) as $i => $c) {
        echo '  ' . ($i + 1) . '. poruka ' . $c['messages'] . ', najnovija ' . $c['newest_at'] . ' od ' . $c['newest_from'] . ($c['newest_seen'] ? ' (već viđena)' : ' (NOVA)') . "\n";
    }
    $st = readJsonFile(igBotPollStateFilename());
    echo 'Odgovaram na poruke posle: ' . ($st['initialized_at'] ?? '?') . "\n";
}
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
