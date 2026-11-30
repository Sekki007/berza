<?php

declare(strict_types=1);

/**
 * Istorija cena po modelu.
 *
 *   php tools/snapshot_prices.php             # dnevni snimak aktivnih oglasa (za cron)
 *   php tools/snapshot_prices.php --backfill  # popuna unazad po mesecima iz postojećih oglasa
 *
 * Cron (jednom dnevno, kao web korisnik):
 *   crontab -u www-data -e
 *   7 3 * * * cd /var/www/berza && php tools/snapshot_prices.php >> /tmp/price_history.log 2>&1
 *
 * Bez crona snimak se pravi i pri prvom otvaranju stranice nekog modela tog dana.
 */

define('KT_SKIP_BACKGROUND', true);

require_once dirname(__DIR__) . '/config/bootstrap.php';

if (in_array('--backfill', $argv, true)) {
    $b = priceHistoryBackfill();
    echo date('Y-m-d H:i') . ' popuna unazad: modela ' . $b['models'] . ', mesečnih tačaka ' . $b['months'] . "\n";
}
$s = priceHistorySnapshot();
echo date('Y-m-d H:i') . ' snimak ' . $s['date'] . ': modela ' . $s['models'] . "\n";
