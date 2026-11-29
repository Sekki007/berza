<?php

declare(strict_types=1);

/**
 * Uvoz servisa i prodavnica telefona sa OpenStreetMap-a, grad po grad.
 * Nove firme čekaju odobrenje u adminu (Imenik firmi).
 *
 *   php tools/import_firms_city.php --next              # pregled sledećeg grada
 *   php tools/import_firms_city.php --next --apply      # uvezi sledeći grad (za cron, 1 dnevno)
 *   php tools/import_firms_city.php --city="Novi Sad" --apply
 *   php tools/import_firms_city.php --list              # redosled gradova i šta je urađeno
 *
 * Cron (jednom dnevno, kao web korisnik):
 *   crontab -u www-data -e
 *   23 6 * * * cd /var/www/berza && php tools/import_firms_city.php --next --apply >> /tmp/firm_import.log 2>&1
 */

define('KT_SKIP_BACKGROUND', true);

require_once dirname(__DIR__) . '/config/bootstrap.php';

$apply = in_array('--apply', $argv, true);
$city = '';
foreach ($argv as $arg) {
    if (preg_match('/^--city=(.+)$/u', $arg, $m) === 1) {
        $city = trim($m[1], " \"'");
    }
}

if (in_array('--list', $argv, true)) {
    $done = firmImportState()['done'];
    foreach (firmImportCityQueue() as $i => $c) {
        $d = $done[$c] ?? null;
        echo str_pad((string)($i + 1), 3, ' ', STR_PAD_LEFT) . '. ' . $c
            . ($d ? '  ✓ ' . $d['at'] . ' (telefoni ' . $d['relevant'] . ', novih ' . $d['added'] . ')' : '') . "\n";
    }
    exit(0);
}

if ($city === '' && in_array('--next', $argv, true)) {
    $city = (string)(firmImportNextCity() ?? '');
    if ($city === '') {
        echo date('Y-m-d H:i') . " Svi gradovi su uvezeni.\n";
        exit(0);
    }
}
if ($city === '') {
    fwrite(STDERR, "Navedi --next ili --city=\"Grad\".\n");
    exit(1);
}

$r = firmImportCity($city, $apply);
if (!$r['ok']) {
    fwrite(STDERR, date('Y-m-d H:i') . ' ' . $city . ': ' . $r['error'] . "\n");
    exit(1);
}
echo date('Y-m-d H:i') . ' ' . $city . ($apply ? '' : ' (pregled)') . ': na mapi ' . $r['found'] . ', telefoni ' . $r['relevant']
    . ', novih ' . $r['added'] . ', već postoji ' . $r['duplicates'] . "\n";
if (!$apply) {
    foreach ($r['preview'] as $row) {
        echo '  - ' . $row['name'] . ' [' . firmListingKindLabel($row['kind']) . '] ' . $row['address'] . ' ' . $row['phone'] . "\n";
    }
    echo "Pokreni sa --apply da upišeš (čekaju odobrenje u adminu).\n";
}
