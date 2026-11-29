<?php

declare(strict_types=1);

/**
 * Imenik firmi: OSM uvoz (lažni Overpass odgovor), odobrenje, prikaz, zahtevi, CSV.
 * Pokretanje: php tests/firm_listings_test.php
 */

define('KT_SKIP_BACKGROUND', true);

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/servisi';
$_SERVER['HTTPS'] = '';
$_GET = [];

$dataDir = dirname(__DIR__) . '/data';
$restore = [];
foreach (['firm_listings.json', 'firm_import_state.json'] as $file) {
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

function servisiPage(string $uri, array $get): string
{
    $root = dirname(__DIR__);
    $code = '$_SERVER["REQUEST_METHOD"]="GET";$_SERVER["HTTP_HOST"]="localhost";$_SERVER["HTTPS"]="";'
        . '$_SERVER["REQUEST_URI"]=' . var_export($uri, true) . ';$_GET=' . var_export($get, true) . ';'
        . 'require ' . var_export($root . '/public/servisi.php', true) . ';';
    return (string)shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($code) . ' 2>&1');
}

writeJsonFile('firm_listings.json', []);
writeJsonFile('firm_import_state.json', []);

check(firmToCyrillic('Novi Sad') === 'Нови Сад' && firmToCyrillic('Čačak') === 'Чачак' && firmToCyrillic('Ljubovija') === 'Љубовија', 'latinica → ćirilica za grad');
check(firmToLatin('Мобилни сервис Ђоković') === 'Mobilni servis Đoković', 'ćirilica → latinica za naziv');
check(str_contains(firmOverpassQuery('Niš'), '"Ниш"') && str_contains(firmOverpassQuery('Niš'), 'shop"="mobile_phone'), 'Overpass upit traži grad i prodavnice telefona');

$elements = [
    ['type' => 'node', 'id' => 101, 'lat' => 43.32, 'lon' => 21.89, 'tags' => ['shop' => 'mobile_phone', 'name' => 'Мобилни Центар', 'addr:street' => 'Обреновићева', 'addr:housenumber' => '12', 'phone' => '+381 18 123 456;+381 60 1', 'website' => 'mobilnicentar.rs', 'opening_hours' => 'Mo-Sa 09:00-20:00']],
    ['type' => 'way', 'id' => 202, 'center' => ['lat' => 43.31, 'lon' => 21.9], 'tags' => ['craft' => 'electronics_repair', 'name' => 'GSM Servis Fix', 'electronics_repair' => 'mobile_phone']],
    ['type' => 'node', 'id' => 303, 'lat' => 43.3, 'lon' => 21.8, 'tags' => ['craft' => 'electronics_repair', 'name' => 'TV i bela tehnika servis']],
    ['type' => 'node', 'id' => 404, 'lat' => 43.3, 'lon' => 21.8, 'tags' => ['shop' => 'mobile_phone']],
    ['type' => 'node', 'id' => 505, 'lat' => 43.3, 'lon' => 21.8, 'tags' => ['shop' => 'mobile_phone', 'name' => 'Phone Doctor', 'repair' => 'mobile_phone']],
];
$first = firmListingFromOsm($elements[0], 'Niš');
check($first !== null && $first['name'] === 'Mobilni Centar' && $first['kind'] === 'shop' && $first['address'] === 'Obrenovićeva 12', 'OSM prodavnica: naziv i adresa latinicom');
check($first['phone'] === '+381 18 123 456' && $first['website'] === 'https://mobilnicentar.rs' && $first['source_ref'] === 'node/101', 'telefon, sajt i OSM referenca');
check((firmListingFromOsm($elements[1], 'Niš')['kind'] ?? '') === 'service', 'servis telefona je „servis“');
check(firmListingFromOsm($elements[2], 'Niš') === null, 'servis televizora nije u imeniku');
check(firmListingFromOsm($elements[3], 'Niš') === null, 'bez naziva se preskače');
check((firmListingFromOsm($elements[4], 'Niš')['kind'] ?? '') === 'both', 'prodaja + popravka = oba');

$preview = firmImportCity('Niš', false, $elements);
check($preview['relevant'] === 3 && $preview['added'] === 3 && firmListingsAll() === [], 'pregled ništa ne upisuje');
$import = firmImportCity('Niš', true, $elements);
check($import['added'] === 3 && count(firmListingsAll()) === 3, 'uvoz upisuje 3 firme');
check(firmListingStatusCounts()['pending'] === 3 && firmListingsForCity('Niš') === [], 'nove firme čekaju odobrenje i nisu javne');
check(isset(firmImportState()['done']['Niš']) && firmImportNextCity() !== 'Niš', 'grad je označen kao urađen');
$again = firmImportCity('Niš', true, $elements);
check($again['added'] === 0 && $again['duplicates'] === 3, 'ponovni uvoz ne pravi duplikate');

$ids = array_map(static fn($r) => (int)$r['id'], firmListingsAll());
firmListingsSetStatus($ids, 'approved');
check(count(firmListingsForCity('Niš')) === 3 && count(firmListingsForCity('Niš', 'shop')) === 2 && count(firmListingsForCity('Niš', 'service')) === 2, 'odobrene firme i filter tipa');
$stats = array_column(directoryCityStats(), 'count', 'city');
check(($stats['Niš'] ?? 0) >= 3, 'grad ima firme u statistici imenika');

$page = servisiPage('/servisi/nis', ['city' => 'nis']);
check(str_contains($page, 'Mobilni Centar') && str_contains($page, 'nepotvrđeno') && str_contains($page, 'OpenStreetMap'), 'stranica grada prikazuje firme i navod OSM');
check(str_contains($page, '/firma_zahtev.php?id=') && !str_contains($page, 'noindex'), 'linkovi za preuzimanje/uklanjanje; 3 firme = indeksira se');

// Uklanjanje: odmah se sakriva, admin može da vrati.
$fixId = $ids[0];
firmListingAddRequest($fixId, 'remove', ['reason' => 'closed', 'contact' => '', 'message' => 'zatvoreno']);
check((firmListingById($fixId)['status'] ?? '') === 'removal_requested' && count(firmListingsForCity('Niš')) === 2, 'zahtev za uklanjanje odmah sakriva firmu');
$page2 = servisiPage('/servisi/nis', ['city' => 'nis']);
check(str_contains($page2, 'noindex'), 'grad sa manje od 3 nepotvrđene firme ne ide u Google');
$open = firmListingOpenRequests();
check(count($open) === 1 && firmListingResolveRequest($fixId, $open[0]['index'], false) && (firmListingById($fixId)['status'] ?? '') === 'approved', 'odbijen zahtev vraća firmu na sajt');
firmListingAddRequest($fixId, 'remove', ['reason' => 'owner']);
$open = firmListingOpenRequests();
firmListingResolveRequest($fixId, $open[0]['index'], true);
check(firmListingById($fixId) === null, 'prihvaćen zahtev briše zapis');

// Preuzimanje profila.
$claimId = $ids[1];
firmListingAddRequest($claimId, 'claim', ['user_id' => 5, 'username' => 'gsmfix', 'contact' => '060', 'message' => '']);
$open = firmListingOpenRequests();
firmListingResolveRequest($claimId, $open[0]['index'], true);
check((firmListingById($claimId)['status'] ?? '') === 'claimed' && (int)(firmListingById($claimId)['claimed_user_id'] ?? 0) === 5, 'potvrđeno preuzimanje vezuje nalog i sklanja zapis');

// CSV.
$csv = "naziv;grad;tip;adresa;telefon;sajt\nServis Mobi;Novi Sad;servis;Bulevar 1;021111;mobi.rs\n;Novi Sad;servis;;;\nPhone Doctor;Niš;oba;;;\n";
$c = firmImportCsv($csv, true);
check($c['ok'] && $c['added'] === 1 && $c['skipped'] === 1 && $c['duplicates'] === 1, 'CSV: dodaje novo, preskače prazno i duplikat');
check(firmImportCsv("ime,telefon\nX,1\n", false)['ok'] === false, 'CSV bez kolone grad se odbija');

check(firmNameKey('GSM Servis Mobi-Fix d.o.o.') === firmNameKey('gsm servis mobi fix'), 'ključ naziva ignoriše d.o.o. i znakove');

if ($failed > 0) {
    echo "\n{$failed} provera nije prošlo.\n";
    exit(1);
}
echo "\nSve provere su prošle.\n";
exit(0);
