<?php

declare(strict_types=1);

/**
 * Očisti katalog telefona: smeće-modele iz loše upisanih oglasa i modele
 * bez ijednog oglasa. Oglasi ostaju isti (skida se samo veza).
 *
 *   php tools/cleanup_phone_catalog.php                # pregled
 *   php tools/cleanup_phone_catalog.php --apply        # smeće + bez oglasa
 *   php tools/cleanup_phone_catalog.php --apply --junk-only
 */

define('KT_SKIP_BACKGROUND', true);

require_once dirname(__DIR__) . '/config/bootstrap.php';

$apply = in_array('--apply', $argv, true);
$removeUnused = !in_array('--junk-only', $argv, true);
$report = phoneCatalogCleanup($apply, $removeUnused);
if (empty($report['ok'])) {
    fwrite(STDERR, 'Greška: ' . ($report['error'] ?? '') . "\n");
    exit(1);
}

echo 'Ispravlja se na čist model (' . count($report['fixed']) . "):\n";
foreach ($report['fixed'] as $row) {
    echo '  ~ ' . $row['label'] . '  →  ' . $row['brand'] . ' ' . $row['fix_to'] . ' (oglasa ' . $row['ads'] . ")\n";
}
echo 'Smeće (' . count($report['junk']) . "):\n";
foreach ($report['junk'] as $row) {
    echo '  - ' . $row['label'] . ' [' . $row['id'] . '] oglasa ' . $row['ads'] . ' — ' . $row['reason'] . "\n";
}
if ($removeUnused) {
    echo 'Bez oglasa (' . count($report['unused']) . "):\n";
    foreach (array_slice($report['unused'], 0, 200) as $row) {
        echo '  - ' . $row['label'] . ' [' . $row['id'] . "]\n";
    }
}
echo 'Modela: ' . $report['total_before'] . ' → ' . $report['total_after'] . "\n";
if ($apply) {
    echo 'Obrisano: ' . $report['removed'] . ', novih čistih modela: ' . $report['fixed_models']
        . ', oglasa prebačeno: ' . $report['ads_relinked'] . ', skinuta veza: ' . $report['ads_unlinked'] . "\n";
} else {
    echo "Pregled. Pokreni sa --apply da obrišeš.\n";
}
