<?php

declare(strict_types=1);

/**
 * Istorija cena po modelu: popuna unazad, dnevni snimak, serija, sažetak, grafik.
 * Pokretanje: php tests/price_history_test.php
 */

define('KT_SKIP_BACKGROUND', true);

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/katalog';
$_SERVER['HTTPS'] = '';
$_GET = [];

$path = dirname(__DIR__) . '/data/phone_price_history.json';
$before = is_file($path) ? (string)file_get_contents($path) : null;
register_shutdown_function(static function () use ($path, $before): void {
    if ($before === null) {
        if (is_file($path)) {
            unlink($path);
        }
        return;
    }
    file_put_contents($path, $before);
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

writeJsonFile('phone_price_history.json', []);

$base = [
    'brand' => 'Apple', 'model' => 'iPhone 15', 'ad_type' => 'telefon', 'category' => 'telefoni', 'category_group' => 'phones',
    'device_type' => 'phone', 'currency' => 'eur', 'price_type' => 'fixed', 'is_active' => 0, 'is_sold' => 1, 'listing_type' => 'sell',
    'phone_model_id' => 'apple-iphone-15', 'condition_state' => 'Polovno', 'created_by' => 1, 'title' => 'iPhone 15',
];
$ads = [];
$id = 9000;
$months = ['2026-06' => [700, 720, 690], '2026-08' => [660, 650], '2026-09' => [640, 630, 650, 5000], '2026-11' => [600, 590]];
foreach ($months as $month => $prices) {
    foreach ($prices as $p) {
        $ads[] = array_merge($base, ['id' => ++$id, 'price' => $p, 'created_at' => $month . '-10 12:00:00']);
    }
}
$ads[] = array_merge($base, ['id' => ++$id, 'price' => 100, 'created_at' => '2026-07-10 12:00:00', 'condition_state' => 'Oštećeno/Za delove']);
$ads[] = array_merge($base, ['id' => ++$id, 'price' => 0, 'price_type' => 'negotiable', 'created_at' => '2026-07-11 12:00:00']);
$ads[] = array_merge($base, ['id' => ++$id, 'price' => 300, 'listing_type' => 'buy', 'created_at' => '2026-07-12 12:00:00']);

$b = priceHistoryBackfill($ads);
check($b['months'] === 4, 'popuna unazad: 4 meseca (jul preskočen: samo za delove, dogovor, kupujem)');
$doc = priceHistoryLoad();
check(($doc['posted']['apple-iphone-15']['2026-06'][0] ?? 0) === 700.0 || ($doc['posted']['apple-iphone-15']['2026-06'][0] ?? 0) == 700, 'jun: medijana 700 €');
check(($doc['posted']['apple-iphone-15']['2026-09'][0] ?? 0) <= 650, 'sep: pogrešna cena 5000 € ne kvari medijanu');

// Dnevni snimak aktivnih oglasa za novembar.
$active = [
    array_merge($base, ['id' => 1, 'price' => 580, 'is_active' => 1, 'is_sold' => 0, 'created_at' => '2026-11-20 10:00:00']),
    array_merge($base, ['id' => 2, 'price' => 570, 'is_active' => 1, 'is_sold' => 0, 'created_at' => '2026-11-21 10:00:00']),
];
$s = priceHistorySnapshot('2026-11-29', ['apple-iphone-15' => $active]);
check($s['models'] === 1, 'dnevni snimak upisuje model');
$series = priceHistorySeries('apple-iphone-15');
check(count($series) === 4 && end($series)['src'] === 'daily' && end($series)['median'] === 575, 'novembar uzima dnevni snimak (575 €)');
check($series[0]['label'] === 'jun 2026', 'nazivi meseci na srpskom');

$sum = priceHistorySummary($series);
check($sum !== null && $sum['months_back'] === 3 && $sum['then'] === 655 && $sum['now'] === 575, 'sažetak: pre 3 meseca 655 €, danas 575 €');
check($sum !== null && $sum['pct'] === -12 && str_contains($sum['text'], 'Pre 3 meseca') && str_contains($sum['text'], '−12%'), 'tekst: „Pre 3 meseca 655 €, danas 575 € (−12%)“');

$svg = priceHistoryChartSvg($series, 'test');
check(str_contains($svg, '<svg') && substr_count($svg, '<circle') === 4 && str_contains($svg, 'role="img"'), 'grafik: 4 tačke, pristupačan');
check(priceHistoryChartSvg([$series[0]], 'x') === '' && priceHistorySummary([$series[0]]) === null, 'jedna tačka: bez grafika');

$meta = phoneCatalogModelMeta(phoneCatalogModel('apple-iphone-15'), ['active' => 2, 'fixed' => 2, 'min' => 570, 'max' => 580], $sum);
check(str_starts_with($meta['title'], 'Apple iPhone 15 cena') && str_contains($meta['description'], 'medijana 575 €') && mb_strlen($meta['description'], 'UTF-8') <= 158 && !str_ends_with($meta['description'], '…'), 'naslov i opis za Google');

if ($failed > 0) {
    echo "\n{$failed} provera nije prošlo.\n";
    exit(1);
}
echo "\nSve provere su prošle.\n";
exit(0);
