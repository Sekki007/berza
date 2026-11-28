<?php

declare(strict_types=1);

/**
 * Popuni katalog za SVE oglase na sajtu: napravi modele koji nedostaju,
 * poveži oglase i povuci specifikacije preko OpenAI (ChatGPT) API-ja.
 *
 *   php tools/ai_fill_phone_specs.php                 # pregled, ništa ne upisuje
 *   php tools/ai_fill_phone_specs.php --apply         # do 25 modela
 *   php tools/ai_fill_phone_specs.php --apply --limit=500
 *   php tools/ai_fill_phone_specs.php --apply --force # ponovo i za AI modele
 *   php tools/ai_fill_phone_specs.php --apply --retry-unknown --limit=500  # ponovo nepoznate
 *
 * Traži OpenAI ključ (admin → Katalog telefona → AI, ili OPENAI_API_KEY u .env). Postojeće specifikacije se ne diraju.
 */

define('KT_SKIP_BACKGROUND', true);

require_once dirname(__DIR__) . '/config/bootstrap.php';

$apply = in_array('--apply', $argv, true);
$retryUnknown = in_array('--retry-unknown', $argv, true);
$force = in_array('--force', $argv, true);
$limit = 25;
foreach ($argv as $arg) {
    if (preg_match('/^--limit=(\d+)$/', $arg, $m) === 1) {
        $limit = max(1, (int)$m[1]);
    }
}

if ($apply && !phoneCatalogAiEnabled()) {
    fwrite(STDERR, "AI nije uključen: unesi OpenAI ključ u admin → Katalog telefona → AI specifikacije (ili OPENAI_API_KEY u .env) i uključi AI.\n");
    exit(1);
}

if ($apply && $retryUnknown) {
    echo 'Ponovo se pitaju nepoznati: ' . phoneCatalogAiResetUnknown() . "\n";
}
echo 'AI model: ' . phoneCatalogAiModelName() . (phoneCatalogAiWebSearchEnabled() ? ' + pretraga weba' : ' (bez pretrage weba)') . ($apply ? '' : ' (pregled, bez --apply)') . "\n";
$report = phoneCatalogAiBackfill($limit, $apply, $force);

if (!$apply) {
    echo 'Modela bez specifikacija: ' . $report['candidates'] . "\n";
    foreach ($report['preview'] ?? [] as $id) {
        echo '  - ' . $id . "\n";
    }
    echo "Pokreni sa --apply da upišeš.\n";
    exit(0);
}

echo 'Novih modela iz oglasa: ' . $report['models_added'] . "\n";
echo 'Povezano oglasa: ' . $report['ads_linked'] . "\n";
echo 'Popunjeno AI: ' . $report['filled'] . "\n";
echo 'AI ne prepoznaje: ' . $report['unknown'] . "\n";
echo 'Greške: ' . $report['failed'] . "\n";
foreach ($report['errors'] as $error) {
    echo '  ! ' . $error . "\n";
}
echo 'Bez specifikacija ostalo: ' . $report['remaining'] . "\n";
