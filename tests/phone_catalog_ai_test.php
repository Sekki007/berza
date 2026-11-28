<?php

declare(strict_types=1);

/**
 * AI specifikacije kataloga: novi oglas → model u katalogu → AI specifikacije.
 * OpenAI se ne poziva; koristi se lažni odgovor.
 * Pokretanje: php tests/phone_catalog_ai_test.php
 */

define('KT_SKIP_BACKGROUND', true);

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/katalog';
$_SERVER['HTTPS'] = '';
$_GET = [];

$dataDir = dirname(__DIR__) . '/data';
$restorePaths = [
    $dataDir . '/ads.json',
    $dataDir . '/phone_models.json',
    $dataDir . '/phone_catalog_ai.json',
    $dataDir . '/ai_settings.json',
];
$restore = [];
foreach ($restorePaths as $path) {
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

$calls = 0;
$fakeOk = static function (string $brand, string $name) use (&$calls): array {
    $calls++;
    return ['ok' => true, 'data' => [
        'known' => true,
        'official_name' => $brand . ' ' . $name,
        'release_year' => '2024',
        'specs' => [
            ['group' => 'Ekran', 'label' => 'Dijagonala', 'value' => '6,7 inča'],
            ['group' => 'Ekran', 'label' => 'Tip', 'value' => 'AMOLED <b>120 Hz</b>'],
            ['group' => 'Performanse', 'label' => 'Čipset', 'value' => 'Snapdragon 8s Gen 3'],
            ['group' => 'Performanse', 'label' => 'RAM', 'value' => 'nepoznato'],
            ['group' => 'Baterija i punjenje', 'label' => 'Kapacitet', 'value' => '5000 mAh'],
            ['group' => 'Izmišljena', 'label' => 'X', 'value' => 'Y'],
        ],
        'highlights' => [['title' => '200 MP kamera', 'detail' => '']],
        'storage_options' => ['256 GB', '512GB', '256GB'],
        'colors' => ['Black', 'Blue'],
    ]];
};
$fakeUnknown = static fn(string $b, string $n): array => ['ok' => true, 'data' => [
    'known' => false, 'official_name' => '', 'release_year' => '', 'specs' => [], 'highlights' => [], 'storage_options' => [], 'colors' => [],
]];

// Novi oglas za model koji nije u katalogu.
$ads = readJsonFile('ads.json');
$maxId = 0;
foreach ($ads as $ad) {
    $maxId = max($maxId, (int)($ad['id'] ?? 0));
}
$newId = $maxId + 1;
$ads[] = [
    'id' => $newId,
    'title' => 'Xiaomi Redmi Note 13 Pro+ 256GB',
    'brand' => 'Xiaomi',
    'model' => 'Redmi Note 13 Pro+',
    'storage' => '256GB',
    'ad_type' => 'telefon',
    'category' => 'telefoni',
    'category_group' => 'phones',
    'device_type' => 'phone',
    'price' => 300,
    'currency' => 'eur',
    'price_type' => 'fixed',
    'is_active' => 1,
    'is_sold' => 0,
    'listing_type' => 'sell',
    'created_at' => date('Y-m-d H:i:s'),
    'created_by' => 1,
    'phone_model_id' => null,
    'phone_model_link' => ['method' => 'manual', 'at' => date('Y-m-d H:i:s')],
];
writeJsonFile('ads.json', $ads);
phoneCatalogResetCache();

$result = phoneCatalogAutoHandleAd($newId, $fakeOk);
$modelId = (string)($result['model_id'] ?? '');
check($modelId !== '', 'novi oglas pravi model u katalogu: ' . $modelId);
$saved = getAdById($newId);
check(($saved['phone_model_id'] ?? '') === $modelId && ($saved['phone_model_link']['method'] ?? '') === 'auto', 'oglas je povezan sa modelom (auto)');
check($saved['title'] === 'Xiaomi Redmi Note 13 Pro+ 256GB' && (float)$saved['price'] === 300.0, 'javna polja oglasa ostaju ista');
check(($result['ai']['status'] ?? '') === 'ok' && $calls === 1, 'AI je pozvan jednom i popunio model');

phoneCatalogResetCache();
$model = phoneCatalogModel($modelId);
check(is_array($model) && count($model['specs']) === 5, 'specifikacije: loše grupe i „nepoznato“ su izbačeni, godina dodata');
$values = array_column($model['specs'] ?? [], 'value');
check(in_array('AMOLED 120 Hz', $values, true), 'HTML je očišćen iz vrednosti');
check(array_column($model['variants'] ?? [], 'storage') === ['256GB', '512GB'], 'varijante memorije bez duplikata');
$sources = phoneCatalogSourcesForModel($model);
$kinds = array_column($sources, 'kind');
check(in_array('ai', $kinds, true), 'model ima izvor kind=ai');

// Drugi poziv ne troši AI.
$again = phoneCatalogAutoHandleAd($newId, $fakeOk);
check($calls === 1 && ($again['ai']['status'] ?? '') === 'has_specs', 'model sa specifikacijama ne zove AI ponovo');

// iPhone 15 ima proizvođačke specifikacije — AI ih ne dira ni uz force.
$apple = phoneCatalogAiEnrichModel('apple-iphone-15', true, $fakeOk);
check(($apple['status'] ?? '') === 'has_specs' && $calls === 1, 'proizvođačke specifikacije se ne prepisuju');

// Model koji AI ne zna.
$unknown = phoneCatalogAiEnrichModel('apple-iphone-12', false, $fakeUnknown);
check(($unknown['status'] ?? '') === 'unknown', 'nepoznat model ostaje bez specifikacija');
check(phoneCatalogAiShouldTry('apple-iphone-12') === false, 'nepoznat model se ne pita ponovo odmah');
phoneCatalogResetCache();
check(phoneCatalogModel('apple-iphone-12')['specs'] === [], 'nema izmišljenih redova za nepoznat model');

// Stranica modela prikazuje AI napomenu.
$model = phoneCatalogModel($modelId);
$root = dirname(__DIR__);
$uri = phoneCatalogUrl($model);
$code = '$_SERVER["REQUEST_METHOD"]="GET";$_SERVER["HTTP_HOST"]="localhost";$_SERVER["HTTPS"]="";'
    . '$_SERVER["REQUEST_URI"]=' . var_export($uri, true) . ';$_GET=[];'
    . 'require ' . var_export($root . '/router.php', true) . ';';
$html = (string)shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($code) . ' 2>&1');
check(str_contains($html, 'generisan veštačkom inteligencijom') && str_contains($html, 'Snapdragon 8s Gen 3'), 'stranica modela prikazuje AI specifikacije sa napomenom');

// Odgovor Responses API-ja sa pretragom weba.
$sample = ['output' => [
    ['type' => 'web_search_call', 'status' => 'completed'],
    ['type' => 'message', 'content' => [[
        'type' => 'output_text',
        'text' => json_encode(['known' => true, 'official_name' => 'Samsung Galaxy S26', 'release_year' => '2026', 'specs' => [], 'highlights' => [], 'storage_options' => [], 'colors' => []]),
        'annotations' => [
            ['type' => 'url_citation', 'url' => 'https://www.samsung.com/rs/smartphones/galaxy-s26/'],
            ['type' => 'url_citation', 'url' => 'http://nesiguran.example/'],
        ],
    ]]],
]];
$parsed = phoneCatalogAiParseResponsesOutput($sample);
check(!empty($parsed['ok']) && ($parsed['data']['official_name'] ?? '') === 'Samsung Galaxy S26' && !empty($parsed['web']), 'pretraga weba: JSON iz odgovora se čita');
check(($parsed['citations'] ?? []) === ['https://www.samsung.com/rs/smartphones/galaxy-s26/'], 'pretraga weba: čuvaju se samo https izvori');
check(empty(phoneCatalogAiParseResponsesOutput(['output' => [['type' => 'message', 'content' => [['type' => 'refusal', 'refusal' => 'ne']]]]])['ok']), 'odbijen odgovor nije uspeh');

// Izvori pretrage se upisuju uz model.
$webFake = static fn(string $b, string $n): array => ['ok' => true, 'web' => true, 'citations' => ['https://www.apple.com/iphone-13/specs/'], 'data' => [
    'known' => true, 'official_name' => 'iPhone 13', 'release_year' => '2021',
    'specs' => [['group' => 'Ekran', 'label' => 'Dijagonala', 'value' => '6,1 inča'], ['group' => 'Performanse', 'label' => 'Čipset', 'value' => 'A15 Bionic'], ['group' => 'Baterija i punjenje', 'label' => 'Kapacitet', 'value' => '3240 mAh']],
    'highlights' => [], 'storage_options' => ['128GB'], 'colors' => [],
]];
$web13 = phoneCatalogAiEnrichModel('apple-iphone-13', false, $webFake);
phoneCatalogResetCache();
$src13 = array_values(array_filter(phoneCatalogSourcesForModel(phoneCatalogModel('apple-iphone-13')), static fn($s) => $s['kind'] === 'ai'));
check(($web13['status'] ?? '') === 'ok' && ($src13[0]['url'] ?? '') === 'https://www.apple.com/iphone-13/specs/' && str_contains($src13[0]['note'] ?? '', 'apple.com') && str_contains($src13[0]['publisher'] ?? '', 'pretraga weba'), 'izvor modela je link iz pretrage weba');

// Ponovo pitaj nepoznate.
check(count(phoneCatalogAiUnknownModels()) >= 1, 'spisak nepoznatih modela');
check(phoneCatalogAiResetUnknown() >= 1 && phoneCatalogAiShouldTry('apple-iphone-12') === true, 'posle resetovanja nepoznat model se ponovo pita');

// AI se ne pita za satove, narukvice, slušalice, tablete.
check(phoneCatalogAiModelIsPhone(['name' => 'Galaxy S25 Ultra', 'device_type' => 'phone']), 'telefon ide na AI');
check(!phoneCatalogAiModelIsPhone(['name' => 'Watch8 Classic 46mm', 'device_type' => 'phone']), 'sat upisan kao telefon ne ide na AI');
check(!phoneCatalogAiModelIsPhone(['name' => 'Mi Band 6', 'device_type' => '']) && !phoneCatalogAiModelIsPhone(['name' => 'Galaxy Tab S9', 'device_type' => '']), 'narukvica i tablet ne idu na AI');

// Podešavanja iz admin panela.
phoneCatalogAiSaveSettings(['api_key' => 'sk-test-1234567890abcd', 'model' => 'gpt-4o-mini', 'enabled' => true, 'daily_limit' => 77]);
check(phoneCatalogAiApiKey() === 'sk-test-1234567890abcd' && phoneCatalogAiKeySource() === 'admin', 'ključ iz admin panela se koristi');
check(phoneCatalogAiMaskedKey() === 'sk-…abcd' && !str_contains(phoneCatalogAiMaskedKey(), '1234567890'), 'ključ se prikazuje samo maskiran');
check(phoneCatalogAiEnabled() && phoneCatalogAiDailyLimit() === 77, 'uključeno i limit iz admina');
phoneCatalogAiSaveSettings(['api_key' => '', 'model' => 'gpt-4o-mini', 'enabled' => false, 'daily_limit' => 77]);
check(phoneCatalogAiApiKey() === 'sk-test-1234567890abcd' && !phoneCatalogAiEnabled(), 'prazno polje zadržava ključ; isključeno gasi AI');
phoneCatalogAiSaveSettings(['clear_key' => true, 'model' => 'bad model!', 'enabled' => true]);
check(phoneCatalogAiKeySource() !== 'admin' && phoneCatalogAiModelName() === 'gpt-4o-mini', 'brisanje ključa radi; neispravan model se ne upisuje');
check(phoneCatalogAiWebSearchEnabled() === true, 'pretraga weba je podrazumevano uključena');
phoneCatalogAiSaveSettings(['enabled' => true, 'web_search' => false]);
check(phoneCatalogAiWebSearchEnabled() === false, 'pretraga weba se gasi iz admina');

if ($failed > 0) {
    echo "\n{$failed} provera nije prošlo.\n";
    exit(1);
}
echo "\nSve provere su prošle.\n";
exit(0);
