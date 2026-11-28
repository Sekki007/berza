<?php

declare(strict_types=1);

/**
 * Čišćenje kataloga: smeće i modeli bez oglasa.
 * Pokretanje: php tests/phone_catalog_cleanup_test.php
 */

define('KT_SKIP_BACKGROUND', true);

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/katalog';
$_SERVER['HTTPS'] = '';
$_GET = [];

$dataDir = dirname(__DIR__) . '/data';
$restore = [];
foreach (['ads.json', 'phone_models.json', 'phone_catalog_ai.json'] as $file) {
    $path = $dataDir . '/' . $file;
    $restore[$path] = is_file($path) ? (string)file_get_contents($path) : null;
}
register_shutdown_function(static function () use ($restore): void {
    foreach ($restore as $path => $contents) {
        if ($contents === null) {
            if (is_file($path)) {
                unlink($path);
            }
            continue;
        }
        file_put_contents($path, $contents);
    }
});

require_once dirname(__DIR__) . '/config/bootstrap.php';

$failed = 0;
function check(bool $ok, string $message): void
{
    global $failed;
    echo ($ok ? 'OK  ' : 'FAIL ') . $message . "\n";
    if (!$ok) {
        $failed++;
    }
}

// Heuristika.
foreach ([['Apple', 'iPhone 15'], ['Apple', 'iPhone X'], ['Samsung', 'Galaxy S23 Ultra'], ['Xiaomi', 'Redmi Note 13 Pro+'], ['Nokia', '3310'], ['Motorola', 'Razr']] as [$b, $n]) {
    check(phoneCatalogModelLooksJunk($b, $n) === null, "pravi model nije smeće: {$b} {$n}");
}
foreach ([['Samsung', 'Telefon'], ['Apple', 'iPhone'], ['Xiaomi', '128GB'], ['Apple', 'Prodajem hitno iphone 11'], ['Apple', 'Apple'], ['Samsung', '0641234567'], ['Ostalo', 'Nešto']] as [$b, $n]) {
    check(phoneCatalogModelLooksJunk($b, $n) !== null, "smeće je prepoznato: {$b} {$n}");
}

// Oglas sa smeće-modelom ne pravi model u katalogu.
$ads = readJsonFile('ads.json');
$maxId = 0;
foreach ($ads as $ad) {
    $maxId = max($maxId, (int)($ad['id'] ?? 0));
}
$junkAdId = $maxId + 1;
$ads[] = [
    'id' => $junkAdId, 'title' => 'Telefon samsung', 'brand' => 'Samsung', 'model' => 'Telefon',
    'ad_type' => 'telefon', 'category' => 'telefoni', 'category_group' => 'phones', 'device_type' => 'phone',
    'price' => 50, 'currency' => 'eur', 'price_type' => 'fixed', 'is_active' => 1, 'is_sold' => 0,
    'listing_type' => 'sell', 'created_at' => date('Y-m-d H:i:s'), 'created_by' => 1,
];
writeJsonFile('ads.json', $ads);
phoneCatalogResetCache();
$add = phoneCatalogAddModelsFromAds([], true, false);
phoneCatalogResetCache();
check(phoneCatalogModel('samsung-telefon') === null && (int)$add['summary']['skipped_invalid'] >= 1, 'smeće iz oglasa ne ulazi u katalog');

// Ubaci smeće-stub direktno (kao stari podaci) i poveži oglas.
$raw = phoneCatalogLoadRawDocument();
$raw['sources'][] = phoneCatalogSiteSource();
$raw['models'][] = [
    'id' => 'samsung-telefon', 'brand' => 'Samsung', 'brand_slug' => 'samsung', 'name' => 'Telefon', 'slug' => 'telefon',
    'source_ids' => ['site-ads'], 'aliases' => ['telefon'],
];
$normalized = phoneCatalogNormalizeBundle($raw);
check(!empty($normalized['ok']), 'test katalog je ispravan');
phoneCatalogWriteBundle($normalized);
$ads = readJsonFile('ads.json');
foreach ($ads as &$ad) {
    if ((int)$ad['id'] === $junkAdId) {
        $ad['phone_model_id'] = 'samsung-telefon';
    }
}
unset($ad);
writeJsonFile('ads.json', $ads);

// Prljav model iz uvoza: pravi telefon, loš naziv.
$raw = phoneCatalogLoadRawDocument();
$raw['models'][] = [
    'id' => 'samsung-s25-12-256gb-dual-sim-novo-navy', 'brand' => 'Samsung', 'brand_slug' => 'samsung',
    'name' => 'S25 12/256gb Dual Sim Novo Navy', 'slug' => 's25-12-256gb-dual-sim-novo-navy',
    'source_ids' => ['site-ads'], 'aliases' => ['s25 12/256gb dual sim novo navy'],
];
phoneCatalogWriteBundle(phoneCatalogNormalizeBundle($raw));
$dirtyAdId = $junkAdId + 1;
$ads = readJsonFile('ads.json');
$ads[] = [
    'id' => $dirtyAdId, 'title' => 'Samsung S25 12/256gb Dual Sim Novo Navy', 'brand' => 'Samsung', 'model' => 'S25 12/256gb Dual Sim Novo Navy',
    'ad_type' => 'telefon', 'category' => 'telefoni', 'category_group' => 'phones', 'device_type' => 'phone',
    'price' => 700, 'currency' => 'eur', 'price_type' => 'fixed', 'is_active' => 1, 'is_sold' => 0,
    'listing_type' => 'sell', 'created_at' => date('Y-m-d H:i:s'), 'created_by' => 1,
    'phone_model_id' => 'samsung-s25-12-256gb-dual-sim-novo-navy',
];
writeJsonFile('ads.json', $ads);
phoneCatalogResetCache();

$plan = phoneCatalogCleanup(false, true);
$junkIds = array_column($plan['junk'], 'id');
$unusedIds = array_column($plan['unused'], 'id');
check(in_array('samsung-telefon', $junkIds, true), 'pregled: smeće-model je na listi');
check(in_array('apple-iphone-11', $unusedIds, true), 'pregled: model bez oglasa je na listi');
check(!in_array('apple-iphone-15', array_merge($junkIds, $unusedIds), true), 'model sa oglasima ostaje');
$fixedRows = array_column($plan['fixed'], 'fix_to', 'id');
check(($fixedRows['samsung-s25-12-256gb-dual-sim-novo-navy'] ?? '') === 'Galaxy S25', 'pregled: prljav naziv se pretvara u „Galaxy S25“');
check(phoneCatalogModel('samsung-telefon') !== null, 'pregled ništa ne briše');

$done = phoneCatalogCleanup(true, true);
phoneCatalogResetCache();
check(!empty($done['ok']) && $done['removed'] === count($junkIds) + count($unusedIds) + count($plan['fixed']), 'apply briše smeće, prljave i modele bez oglasa');
$dirtyAd = getAdById($dirtyAdId);
check(($dirtyAd['phone_model_id'] ?? '') === 'samsung-galaxy-s25' && phoneCatalogModel('samsung-galaxy-s25')['name'] === 'Galaxy S25', 'oglas prljavog modela je prebačen na čist „Galaxy S25“');
check(phoneCatalogModel('samsung-s25-12-256gb-dual-sim-novo-navy') === null, 'prljav model je obrisan');
check(phoneCatalogModel('samsung-telefon') === null && phoneCatalogModel('apple-iphone-11') === null, 'obrisani modeli više nisu u katalogu');
check(phoneCatalogModel('apple-iphone-15') !== null, 'iPhone 15 ostaje');
$junkAd = getAdById($junkAdId);
check(is_array($junkAd) && empty($junkAd['phone_model_id']) && $junkAd['title'] === 'Telefon samsung' && (float)$junkAd['price'] === 50.0, 'oglas ostaje, skinuta je samo veza');
check(!empty(phoneCatalogBundle()['ok']), 'katalog posle čišćenja prolazi proveru');

if ($failed > 0) {
    echo "\n{$failed} provera nije prošlo.\n";
    exit(1);
}
echo "\nSve provere su prošle.\n";
exit(0);
