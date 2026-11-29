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

// Duplikat: „17 pro max 256gb e-sim“ pored „iPhone 17 Pro Max“ (slučaj sa sajta).
check(phoneCatalogCleanModelName('Apple', '17 pro max 256gb e-sim') === 'iPhone 17 Pro Max', 'Apple bez „iPhone“ dobija pun naziv');
check(phoneCatalogModelKey('Apple', 'iPhone 17 Pro Max') === phoneCatalogModelKey('Apple', '17 Pro Max'), 'isti ključ za isti telefon');
$raw = phoneCatalogLoadRawDocument();
if (!in_array('site-ads', array_column($raw['sources'], 'id'), true)) {
    $raw['sources'][] = phoneCatalogSiteSource();
}
$raw['models'][] = ['id' => 'apple-iphone-17-pro-max', 'brand' => 'Apple', 'brand_slug' => 'apple', 'name' => 'iPhone 17 Pro Max', 'slug' => 'iphone-17-pro-max', 'source_ids' => ['site-ads'], 'aliases' => ['iphone 17 pro max']];
$raw['models'][] = ['id' => 'apple-17-pro-max-256gb-e-sim', 'brand' => 'Apple', 'brand_slug' => 'apple', 'name' => '17 pro max 256gb e-sim', 'slug' => '17-pro-max-256gb-e-sim', 'source_ids' => ['site-ads'], 'aliases' => ['17 pro max 256gb e-sim']];
phoneCatalogWriteBundle(phoneCatalogNormalizeBundle($raw));
$ads = readJsonFile('ads.json');
$base = ['ad_type' => 'telefon', 'category' => 'telefoni', 'category_group' => 'phones', 'device_type' => 'phone', 'currency' => 'eur', 'price_type' => 'fixed', 'is_active' => 1, 'is_sold' => 0, 'listing_type' => 'sell', 'created_at' => date('Y-m-d H:i:s'), 'created_by' => 1];
$ads[] = array_merge($base, ['id' => $dirtyAdId + 1, 'title' => 'iPhone 17 Pro Max 256GB', 'brand' => 'Apple', 'model' => 'iPhone 17 Pro Max', 'price' => 1100, 'phone_model_id' => 'apple-iphone-17-pro-max']);
$ads[] = array_merge($base, ['id' => $dirtyAdId + 2, 'title' => 'Apple 17 pro max 256gb e-sim', 'brand' => 'Apple', 'model' => '17 pro max 256gb e-sim', 'price' => 1130, 'phone_model_id' => 'apple-17-pro-max-256gb-e-sim']);
writeJsonFile('ads.json', $ads);
phoneCatalogResetCache();
$dupPlan = phoneCatalogCleanup(false, false);
$dupRow = null;
foreach ($dupPlan['fixed'] as $row) {
    if ($row['id'] === 'apple-17-pro-max-256gb-e-sim') {
        $dupRow = $row;
    }
}
check(is_array($dupRow) && $dupRow['fix_to'] === 'iPhone 17 Pro Max', 'pregled: duplikat se spaja u „iPhone 17 Pro Max“');
check(!in_array('apple-iphone-17-pro-max', array_column($dupPlan['fixed'], 'id'), true), 'pravi model ostaje');
phoneCatalogCleanup(true, false);
phoneCatalogResetCache();
check(phoneCatalogModel('apple-17-pro-max-256gb-e-sim') === null, 'duplikat je obrisan');
check((getAdById($dirtyAdId + 2)['phone_model_id'] ?? '') === 'apple-iphone-17-pro-max', 'oglas duplikata je prebačen na „iPhone 17 Pro Max“');
check((getAdById($dirtyAdId + 1)['phone_model_id'] ?? '') === 'apple-iphone-17-pro-max', 'postojeći oglas ostaje na modelu');

// Nov oglas: prodavac ručno ukuca model koji već postoji → veže se za njega.
$typed = phoneCatalogAssignmentFromPost(['phone_model_id' => ''], 'telefon', 'phone', '256GB', 'Apple', '17 pro max 256gb e-sim');
check(($typed['phone_model_id'] ?? '') === 'apple-iphone-17-pro-max' && ($typed['model'] ?? '') === 'iPhone 17 Pro Max' && ($typed['phone_model_link']['method'] ?? '') === 'auto', 'ručno ukucan postojeći model se veže za katalog');
$typed2 = phoneCatalogAssignmentFromPost(['phone_model_id' => ''], 'telefon', 'phone', '', 'Apple', 'Iphone 17 PRO MAX');
check(($typed2['phone_model_id'] ?? '') === 'apple-iphone-17-pro-max', 'drugačije napisan isti model se prepoznaje');
$typed3 = phoneCatalogAssignmentFromPost(['phone_model_id' => ''], 'telefon', 'phone', '', 'Apple', '17 Pro');
check(($typed3['phone_model_id'] ?? null) !== 'apple-iphone-17-pro-max', '„17 Pro“ se ne vezuje za „17 Pro Max“');

// „Redmi Note 17 Pro“ ne sme pasti pod „iPhone 17 Pro“ preko opšteg naziva „17 pro“.
$raw = phoneCatalogLoadRawDocument();
$raw['models'][] = ['id' => 'apple-iphone-17-pro', 'brand' => 'Apple', 'brand_slug' => 'apple', 'name' => 'iPhone 17 Pro', 'slug' => 'iphone-17-pro', 'source_ids' => ['site-ads'], 'aliases' => ['iphone 17 pro', '17 pro']];
phoneCatalogWriteBundle(phoneCatalogNormalizeBundle($raw));
phoneCatalogResetCache();
$redmi = array_merge($base, ['id' => $dirtyAdId + 10, 'title' => 'Xiaomi redmi note 17 pro 5g 6/256gb', 'brand' => 'Ostalo', 'model' => 'redmi note 17 pro 5g', 'price' => 300]);
check((phoneCatalogMatchAd($redmi)['model_id'] ?? null) !== 'apple-iphone-17-pro', 'Redmi Note 17 Pro se ne vezuje za iPhone 17 Pro');
$redmiApple = array_merge($redmi, ['brand' => 'Apple']);
check((phoneCatalogMatchAd($redmiApple)['model_id'] ?? null) !== 'apple-iphone-17-pro', 'ni kad je prodavac greškom izabrao marku Apple');
$iphoneShort = array_merge($base, ['id' => $dirtyAdId + 11, 'title' => 'Apple 17 Pro 256GB', 'brand' => 'Apple', 'model' => '17 Pro', 'price' => 1000]);
check((phoneCatalogMatchAd($iphoneShort)['model_id'] ?? null) === 'apple-iphone-17-pro', '„Apple 17 Pro“ i dalje se prepoznaje');
check(phoneCatalogAliasIsGeneric(['17', 'pro']) && !phoneCatalogAliasIsGeneric(['s25']) && !phoneCatalogAliasIsGeneric(['13t']), 'opšti naziv: „17 pro“ da, „s25“ i „13t“ ne');
// Postojeća pogrešna veza se ispravlja.
$ads = readJsonFile('ads.json');
$ads[] = array_merge($redmi, ['phone_model_id' => 'apple-iphone-17-pro', 'phone_model_link' => ['method' => 'auto']]);
writeJsonFile('ads.json', $ads);
$re = phoneCatalogRecheckLinks(true);
check($re['unlinked'] >= 1 && empty(getAdById($dirtyAdId + 10)['phone_model_id']), 'recheck skida pogrešnu vezu sa Xiaomi oglasa');

if ($failed > 0) {
    echo "\n{$failed} provera nije prošlo.\n";
    exit(1);
}
echo "\nSve provere su prošle.\n";
exit(0);
