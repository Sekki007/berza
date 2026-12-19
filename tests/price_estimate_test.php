<?php

declare(strict_types=1);

/**
 * Procena vrednosti telefona: samo naši oglasi, odbici za oštećenja.
 * Pokretanje: php tests/price_estimate_test.php
 */

define('KT_SKIP_BACKGROUND', true);

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/procena';
$_SERVER['HTTPS'] = '';
$_GET = [];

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

$base = [
    'brand' => 'Apple', 'model' => 'iPhone 15', 'ad_type' => 'telefon', 'category' => 'telefoni', 'category_group' => 'phones',
    'device_type' => 'phone', 'currency' => 'eur', 'price_type' => 'fixed', 'is_active' => 1, 'is_sold' => 0, 'listing_type' => 'sell',
    'phone_model_id' => 'apple-iphone-15', 'created_at' => date('Y-m-d H:i:s'), 'created_by' => 1,
];
$mk = static function (int $id, int $price, string $storage, string $cond, ?int $battery = null, array $extra = []) use ($base): array {
    return array_merge($base, ['id' => $id, 'title' => 'iPhone 15 ' . $storage, 'price' => $price, 'storage' => $storage, 'condition_state' => $cond, 'battery_health' => $battery], $extra);
};
$offers = [
    $mk(1, 600, '128GB', 'Kao novo', 96),
    $mk(2, 620, '128GB', 'Kao novo', 98),
    $mk(3, 580, '128GB', 'Polovno', 88),
    $mk(4, 640, '128GB', 'Novo', 100),
    $mk(5, 610, '128GB', 'Odlično', 92),
    $mk(6, 590, '128GB', 'Kao novo'),
    $mk(7, 3000, '128GB', 'Kao novo', 99),                     // greška u ceni → odbacuje se
    $mk(8, 150, '128GB', 'Oštećeno/Za delove'),                // za delove → ne računa se
    $mk(9, 0, '128GB', 'Kao novo', null, ['price_type' => 'negotiable']), // po dogovoru → ne računa se
    $mk(10, 700, '256GB', 'Kao novo', 95),
    $mk(11, 500, '128GB', 'Kao novo', 95, ['listing_type' => 'buy']),     // kupujem → ne računa se
];

$r = priceEstimate(['model' => 'apple-iphone-15', 'storage' => '128GB', 'condition' => 'like', 'battery' => 'b95', 'adj' => []], $offers);
check(!empty($r['ok']) && $r['count'] === 6, 'računa samo 6 ispravnih oglasa iste memorije (bez greške, delova, dogovora, kupujem)');
check($r['value'] >= 580 && $r['value'] <= 650, 'procena „kao novo, 95%+“ je u realnom rasponu (' . $r['value'] . ' €)');
check($r['low'] < $r['value'] && $r['high'] > $r['value'], 'raspon oko procene');
$clean = $r['value'];

$bad = priceEstimate(['model' => 'apple-iphone-15', 'storage' => '128GB', 'condition' => 'like', 'battery' => 'b0', 'adj' => []], $offers);
check($bad['value'] < $clean * 0.82 && $bad['value'] > $clean * 0.74, 'loša baterija (ispod 80%) odbija oko 22%');

$back = priceEstimate(['model' => 'apple-iphone-15', 'storage' => '128GB', 'condition' => 'like', 'battery' => 'b95', 'adj' => ['back']], $offers);
check(abs($back['value'] - $clean * 0.90) <= 10, 'slomljeno staklo pozadi (kapak) odbija 10%');

$many = priceEstimate(['model' => 'apple-iphone-15', 'storage' => '128GB', 'condition' => 'used', 'battery' => 'b80', 'adj' => ['screen', 'back', 'faceid', 'water']], $offers);
check($many['value'] > 0 && $many['value'] < $clean * 0.35, 'više oštećenja zajedno jako obara cenu, ali ne ispod nule');
check(count($many['defects']) === 4 && count($many['lines']) === 3 + 4, 'obračun navodi svako oštećenje');

$box = priceEstimate(['model' => 'apple-iphone-15', 'storage' => '128GB', 'condition' => 'like', 'battery' => 'b95', 'adj' => ['box', 'warranty']], $offers);
check($box['value'] > $clean, 'kutija i račun podižu cenu');

$new = priceEstimate(['model' => 'apple-iphone-15', 'storage' => '128GB', 'condition' => 'new', 'battery' => 'b95', 'adj' => []], $offers);
check($new['value'] > $clean, 'novo zapakovano vredi više od „kao novo“');

$locked = priceEstimate(['model' => 'apple-iphone-15', 'storage' => '128GB', 'locked' => true], $offers);
check(empty($locked['ok']) && $locked['reason'] === 'locked', 'zaključan telefon se ne procenjuje');

$mixed = priceEstimate(['model' => 'apple-iphone-15', 'storage' => '512GB', 'condition' => 'like', 'battery' => 'b95'], $offers);
check(!empty($mixed['ok']) && $mixed['mixed_storage'] && $mixed['confidence'] !== 'visoka', 'retka memorija: sve memorije uz nižu pouzdanost');

$few = priceEstimate(['model' => 'apple-iphone-15', 'storage' => '', 'condition' => 'like', 'battery' => 'b95'], [$mk(1, 600, '128GB', 'Kao novo', 96)]);
check(!empty($few['ok']) && $few['confidence'] === 'niska' && ($few['high'] - $few['low']) > ($r['high'] - $r['low']), 'jedan oglas: niska pouzdanost i širi raspon');

$none = priceEstimate(['model' => 'apple-iphone-15'], []);
check(empty($none['ok']) && $none['reason'] === 'no_data', 'bez oglasa nema procene (ne izmišlja)');
check(empty(priceEstimate(['model' => 'nepostoji'], $offers)['ok']), 'nepoznat model se odbija');

check(phoneCatalogStorageBytes('64GB') < phoneCatalogStorageBytes('256GB') && phoneCatalogStorageBytes('256GB') < phoneCatalogStorageBytes('1TB'), 'memorije se sortiraju 64GB < 256GB < 1TB');

// Kucanje naziva umesto biranja iz liste.
$opts = [
    ['id' => 'apple-iphone-15', 'brand' => 'Apple', 'name' => 'iPhone 15', 'count' => 9],
    ['id' => 'apple-iphone-15-pro', 'brand' => 'Apple', 'name' => 'iPhone 15 Pro', 'count' => 4],
    ['id' => 'apple-iphone-15-pro-max', 'brand' => 'Apple', 'name' => 'iPhone 15 Pro Max', 'count' => 7],
    ['id' => 'samsung-galaxy-s23', 'brand' => 'Samsung', 'name' => 'Galaxy S23', 'count' => 3],
    ['id' => 'samsung-galaxy-s23-ultra', 'brand' => 'Samsung', 'name' => 'Galaxy S23 Ultra', 'count' => 5],
];
check(priceEstimateResolveQuery('iphone15', $opts) === 'apple-iphone-15', '„iphone15“ → iPhone 15');
check(priceEstimateResolveQuery('15 pro', $opts) === 'apple-iphone-15-pro', '„15 pro“ → iPhone 15 Pro (ne Pro Max)');
check(priceEstimateResolveQuery('15 pro max', $opts) === 'apple-iphone-15-pro-max', '„15 pro max“ → iPhone 15 Pro Max');
check(priceEstimateResolveQuery('S23', $opts) === 'samsung-galaxy-s23' && priceEstimateResolveQuery('s23 ultra', $opts) === 'samsung-galaxy-s23-ultra', '„S23“ i „s23 ultra“');
check(priceEstimateResolveQuery('nokia 3310', $opts) === '', 'nepostojeći model → prazno');

// Stranica radi i bez parametara i sa njima.
$root = dirname(__DIR__);
$render = static function (array $get) use ($root): string {
    $code = '$_SERVER["REQUEST_METHOD"]="GET";$_SERVER["HTTP_HOST"]="localhost";$_SERVER["HTTPS"]="";'
        . '$_SERVER["REQUEST_URI"]="/procena";$_GET=' . var_export($get, true) . ';'
        . 'require ' . var_export($root . '/router.php', true) . ';';
    return (string)shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($code) . ' 2>&1');
};
$page = $render([]);
check(str_contains($page, 'Koliko vredi tvoj telefon?') && str_contains($page, 'Slomljeno staklo pozadi') && !str_contains($page, 'Fatal'), 'stranica /procena se otvara');
check(str_contains($page, '"@type":"WebApplication"') && str_contains($page, '"@type":"BreadcrumbList"') && str_contains($page, '"@type":"FAQPage"'), 'stranica /procena ima WebApplication, BreadcrumbList i FAQPage JSON-LD');
check(str_contains($page, 'href="/">Početna</a>') && str_contains($page, 'href="/provera-imei"'), 'stranica /procena ima čist breadcrumb i link ka IMEI proveri');
$jsonResp = $render(['format' => 'json', 'model' => 'apple-iphone-15', 'proceni' => '1']);
$decodedJson = json_decode($jsonResp, true);
check(is_array($decodedJson) && array_key_exists('has_result', $decodedJson), 'live JSON odgovor za /procena radi');

if ($failed > 0) {
    echo "\n{$failed} provera nije prošlo.\n";
    exit(1);
}
echo "\nSve provere su prošle.\n";
exit(0);
