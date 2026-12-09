<?php

declare(strict_types=1);

if (!defined('KT_SKIP_BACKGROUND')) {
    define('KT_SKIP_BACKGROUND', true);
}

require_once dirname(__DIR__, 2) . '/config/bootstrap.php';
require_once dirname(__DIR__, 2) . '/config/api_mobile.php';

mobileApiCors();

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));

function mobileNormalizeImagesUpload(): void
{
    if (!isset($_FILES['images'])) {
        return;
    }
    if (is_array($_FILES['images']['name'] ?? null)) {
        return;
    }
    if (trim((string)($_FILES['images']['name'] ?? '')) === '') {
        return;
    }
    $_FILES['images'] = [
        'name' => [$_FILES['images']['name']],
        'type' => [$_FILES['images']['type'] ?? ''],
        'tmp_name' => [$_FILES['images']['tmp_name'] ?? ''],
        'error' => [$_FILES['images']['error'] ?? UPLOAD_ERR_NO_FILE],
        'size' => [$_FILES['images']['size'] ?? 0],
    ];
}

/**
 * Normalizuje vrednost koja iz mobilne forme može doći kao niz ili zarezom odvojen string.
 *
 * @return list<string>
 */
function mobileNormalizeListPost($raw): array
{
    if (is_array($raw)) {
        $items = $raw;
    } else {
        $str = trim((string)$raw);
        if ($str === '') {
            return [];
        }
        $items = explode(',', $str);
    }
    $out = [];
    foreach ($items as $item) {
        $item = trim((string)$item);
        if ($item !== '' && !in_array($item, $out, true)) {
            $out[] = $item;
        }
    }
    return $out;
}

/**
 * Gradi listu katalog + realnih modela iz aktivnih oglasa u bazi za autocomplete.
 *
 * @return array{catalog:list<array<string,mixed>>,db_models:list<array<string,mixed>>,brands:list<string>}
 */
function mobileBuildCatalogAutocomplete(): array
{
    $catalogOut = [];
    $seenKeys = [];

    if (function_exists('phoneCatalogModels')) {
        foreach (phoneCatalogModels() as $m) {
            $brand = trim((string)($m['brand'] ?? ''));
            $name = trim((string)($m['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $label = trim($brand !== '' && !str_starts_with(mb_strtolower($name), mb_strtolower($brand))
                ? ($brand . ' ' . $name)
                : $name);
            $variants = [];
            foreach ((array)($m['variants'] ?? []) as $v) {
                $st = trim((string)($v['storage'] ?? ''));
                if ($st !== '') {
                    $variants[] = [
                        'id' => (string)($v['id'] ?? ''),
                        'storage' => $st,
                    ];
                }
            }
            $catalogOut[] = [
                'id' => (string)($m['id'] ?? ''),
                'brand' => $brand,
                'name' => $name,
                'label' => $label,
                'variants' => $variants,
                'colors' => array_values(array_filter(array_map('strval', (array)($m['colors'] ?? [])))),
                'ram' => function_exists('phoneCatalogModelRam') ? phoneCatalogModelRam($m) : '',
                'device_type' => trim((string)($m['device_type'] ?? 'phone')) ?: 'phone',
                'source' => 'catalog',
            ];
            $seenKeys[mb_strtolower($brand . '|' . $name)] = true;
            $seenKeys[mb_strtolower($label)] = true;
        }
    }

    // Izvuci stvarne modele iz baze oglasa (npr. najnoviji modeli koji još nisu u seed katalogu)
    $dbStats = [];
    $extraBrands = [];
    if (function_exists('getPublicAds')) {
        $ads = getPublicAds(['type' => 'telefon', 'sort' => 'newest']);
        foreach ($ads as $ad) {
            $brand = trim((string)($ad['brand'] ?? ''));
            $model = trim((string)($ad['model'] ?? ''));
            $storage = trim((string)($ad['storage'] ?? ''));
            $deviceType = trim((string)($ad['device_type'] ?? 'phone')) ?: 'phone';
            if ($brand !== '') {
                $extraBrands[mb_strtolower($brand)] = $brand;
            }
            if ($model === '' || mb_strlen($model) < 2 || mb_strlen($model) > 70) {
                continue;
            }
            // Očisti suvišnu memoriju na kraju modela za čistiji predlog
            $cleanModel = trim((string)preg_replace('/\b\d+\s*(?:GB|TB)\b/iu', '', $model));
            $cleanModel = trim((string)preg_replace('/\s+/', ' ', $cleanModel));
            if ($cleanModel === '' || mb_strlen($cleanModel) < 2) {
                continue;
            }
            $label = trim($brand !== '' && !str_starts_with(mb_strtolower($cleanModel), mb_strtolower($brand))
                ? ($brand . ' ' . $cleanModel)
                : $cleanModel);
            $k1 = mb_strtolower($brand . '|' . $cleanModel);
            $k2 = mb_strtolower($label);
            if (isset($seenKeys[$k1]) || isset($seenKeys[$k2])) {
                continue;
            }
            if (!isset($dbStats[$k2])) {
                $dbStats[$k2] = [
                    'brand' => $brand,
                    'name' => $cleanModel,
                    'label' => $label,
                    'device_type' => $deviceType,
                    'storages' => [],
                    'count' => 0,
                ];
            }
            $dbStats[$k2]['count']++;
            if ($storage !== '' && !in_array($storage, $dbStats[$k2]['storages'], true)) {
                $dbStats[$k2]['storages'][] = $storage;
            }
        }
    }

    usort($dbStats, static fn(array $a, array $b): int => ($b['count'] <=> $a['count']) ?: strcasecmp($a['label'], $b['label']));
    $dbModelsOut = [];
    foreach (array_slice($dbStats, 0, 250) as $row) {
        $variants = [];
        foreach ($row['storages'] as $st) {
            $variants[] = ['id' => '', 'storage' => $st];
        }
        $dbModelsOut[] = [
            'id' => '',
            'brand' => $row['brand'],
            'name' => $row['name'],
            'label' => $row['label'],
            'variants' => $variants,
            'colors' => [],
            'ram' => '',
            'device_type' => $row['device_type'],
            'source' => 'db',
        ];
    }

    $brands = function_exists('adPhoneBrands') ? adPhoneBrands() : getBrands();
    $brandsSeen = [];
    $brandsOut = [];
    foreach ($brands as $b) {
        $b = trim((string)$b);
        if ($b !== '' && !isset($brandsSeen[mb_strtolower($b)])) {
            $brandsSeen[mb_strtolower($b)] = true;
            $brandsOut[] = $b;
        }
    }
    foreach ($extraBrands as $b) {
        if (!isset($brandsSeen[mb_strtolower($b)])) {
            $brandsSeen[mb_strtolower($b)] = true;
            $brandsOut[] = $b;
        }
    }

    return [
        'catalog' => $catalogOut,
        'db_models' => $dbModelsOut,
        'brands' => $brandsOut,
    ];
}

if ($method === 'GET') {
    if (!isLoggedIn()) {
        mobileApiJson(['ok' => false, 'error' => 'auth_required', 'csrf' => csrfToken()], 401);
    }

    $userId = (int)(currentUser()['id'] ?? 0);
    $profile = ($userId > 0 && function_exists('findUserById')) ? (findUserById($userId) ?? currentUser()) : currentUser();
    $cfg = function_exists('categoriesConfig') ? categoriesConfig() : [];
    $schema = function_exists('adFormSchema') ? adFormSchema() : [];
    $catalogBundle = mobileBuildCatalogAutocomplete();

    // Gradovi: settings + svi aktivni gradovi iz baze oglasa
    $cityCandidates = [];
    foreach ((array)($cfg['cities'] ?? []) as $c) {
        $cityCandidates[] = trim((string)$c);
    }
    if (function_exists('getCitiesWithActiveAds')) {
        foreach (getCitiesWithActiveAds(100) as $c) {
            $cityCandidates[] = trim((string)$c);
        }
    }
    $citiesSeen = [];
    $cities = [];
    foreach ($cityCandidates as $c) {
        if ($c !== '' && !isset($citiesSeen[mb_strtolower($c)])) {
            $citiesSeen[mb_strtolower($c)] = true;
            $cities[] = $c;
        }
    }

    // Podrazumevana lokacija i telefon korisnika
    $userPhoneRaw = trim((string)($profile['phone'] ?? ''));
    $userPhone = ($userPhoneRaw !== '' && function_exists('formatPhoneRsDisplay'))
        ? formatPhoneRsDisplay($userPhoneRaw)
        : $userPhoneRaw;
    $userLocation = trim((string)($profile['location'] ?? ''));
    if ($userLocation === '' && $userId > 0 && function_exists('getAdsByUserId')) {
        foreach (getAdsByUserId($userId) as $prevAd) {
            $loc = trim((string)($prevAd['location'] ?? ''));
            if ($loc !== '') {
                $userLocation = $loc;
                break;
            }
        }
    }

    $kvMap = static function (array $assoc): array {
        $out = [];
        foreach ($assoc as $k => $v) {
            $out[] = ['key' => (string)$k, 'label' => (string)$v];
        }
        return $out;
    };

    $mapKindChips = static function (array $chips): array {
        $out = [];
        foreach ($chips as $kindKey => $meta) {
            $out[] = [
                'key' => (string)$kindKey,
                'label' => (string)($meta['label'] ?? $kindKey),
                'category_group' => (string)($meta['category_group'] ?? 'other_parts'),
                'equipment_type' => (string)($meta['equipment_type'] ?? ''),
            ];
        }
        return $out;
    };

    $partsKindsOut = $mapKindChips((array)($schema['parts_kind_chips'] ?? []));
    $partsOnlyOut = $mapKindChips((array)($schema['parts_only_chips'] ?? []));
    $opremaOnlyOut = $mapKindChips((array)($schema['oprema_only_chips'] ?? []));

    $shopCatsOut = [];
    if (is_array($profile) && function_exists('getShopCategories')) {
        foreach (getShopCategories($profile) as $sc) {
            $shopCatsOut[] = [
                'key' => (string)($sc['id'] ?? ''),
                'label' => (string)($sc['name'] ?? ''),
            ];
        }
    }

    $storages = array_values((array)($schema['storage_options'] ?? $schema['storage'] ?? ['64GB', '128GB', '256GB', '512GB', '1TB']));
    $conditions = array_values((array)($schema['phone_conditions'] ?? ['Novo', 'Kao novo', 'Polovno', 'Oštećeno/Za delove']));

    mobileApiJson([
        'ok' => true,
        'csrf' => csrfToken(),
        'ad_submit_token' => issueAdSubmitToken(),
        'brands' => $catalogBundle['brands'],
        'cities' => $cities,
        'storages' => $storages,
        'ram_options' => array_values((array)($schema['ram_options'] ?? ['4GB', '6GB', '8GB', '12GB', '16GB'])),
        'conditions' => $conditions,
        'parts_conditions' => array_values((array)($schema['parts_conditions'] ?? ['Novo', 'Skinuto (Pulled)', 'Reparirano', 'Polovno'])),
        'oprema_conditions' => array_values((array)($schema['oprema_conditions'] ?? ['Novo', 'Polovno'])),
        'sim_statuses' => array_values((array)($schema['sim_statuses'] ?? ['SIM Free', 'Zaključan na mrežu', 'Dual SIM/eSIM'])),
        'originality_options' => array_values((array)($schema['originality_options'] ?? ['Original', 'Kopija/A klasa', 'Univerzalno', 'Ne znam'])),
        'part_quality_screen' => array_values((array)($schema['part_quality_screen'] ?? [])),
        'part_quality_battery' => array_values((array)($schema['part_quality_battery'] ?? [])),
        'part_quality_general' => array_values((array)($schema['part_quality_general'] ?? [])),
        'part_frame_options' => array_values((array)($schema['part_frame_options'] ?? ['Sa ramom', 'Bez rama'])),
        'part_stock_options' => array_values((array)($schema['part_stock_options'] ?? ['1 kom', 'Više komada', 'Po porudžbini'])),
        'part_battery_health_options' => array_values((array)($schema['part_battery_health_options'] ?? ['100% (Nova)', '90%+', '85%+'])),
        'part_glass_types' => array_values((array)($schema['part_glass_types'] ?? ['Samo zadnje staklo', 'Kompletno kućište', 'Srednji ram'])),
        'part_board_locks' => array_values((array)($schema['part_board_locks'] ?? ['Čista (bez iCloud/FRP)', 'Zaključana / Za delove'])),
        'device_types' => $kvMap((array)($schema['device_types'] ?? ['phone' => 'Telefon', 'tablet' => 'Tablet', 'watch' => 'Pametni sat', 'earbuds' => 'Slušalice / AirPods', 'other' => 'Ostalo'])),
        'accessories' => $kvMap((array)($schema['phone_accessories'] ?? [])),
        'parts_kinds' => $partsKindsOut,
        'parts_only_chips' => $partsOnlyOut,
        'oprema_only_chips' => $opremaOnlyOut,
        'service_types' => $kvMap((array)($schema['service_types'] ?? [])),
        'service_extras' => $kvMap((array)($schema['service_extras'] ?? [])),
        'catalog' => $catalogBundle['catalog'],
        'db_models' => $catalogBundle['db_models'],
        'eur_rsd_rate' => function_exists('eurRsdRate') ? eurRsdRate() : 117.0,
        'user_phone' => $userPhone,
        'user_location' => $userLocation,
        'can_post_service' => function_exists('canPostServiceAds') ? canPostServiceAds($profile) : true,
        'shop_categories' => $shopCatsOut,
    ]);
}

if ($method !== 'POST') {
    mobileApiJson(['ok' => false, 'error' => 'method_not_allowed'], 405);
}

if (!isLoggedIn()) {
    mobileApiJson(['ok' => false, 'error' => 'auth_required', 'csrf' => csrfToken()], 401);
}

if (!verifyCsrf(mobileCsrfFromRequest())) {
    mobileApiJson(['ok' => false, 'error' => 'csrf', 'csrf' => csrfToken()], 403);
}

mobileNormalizeImagesUpload();

$submitToken = trim((string)($_POST['ad_submit_token'] ?? ''));
$tokenState = consumeAdSubmitToken($submitToken);
if ($tokenState === 'missing') {
    mobileApiJson([
        'ok' => false,
        'error' => 'submit_token',
        'message' => 'Sesija za objavu je istekla. Probaj ponovo.',
        'csrf' => csrfToken(),
        'ad_submit_token' => issueAdSubmitToken(),
    ], 422);
}
if ($tokenState === 'bound') {
    $existingId = (int)(($_SESSION['ad_submit_tokens'][$submitToken]['ad_id'] ?? 0));
    if ($existingId > 0) {
        $existing = getAdById($existingId);
        mobileApiJson([
            'ok' => true,
            'duplicate' => true,
            'ad_id' => $existingId,
            'ad' => $existing ? mobileFormatAdCard($existing) : null,
            'csrf' => csrfToken(),
        ]);
    }
}

$adType = trim((string)($_POST['ad_type'] ?? 'telefon'));
if (!in_array($adType, ['telefon', 'delovi', 'servis'], true)) {
    $adType = 'telefon';
}

$userId = (int)(currentUser()['id'] ?? 0);
$profile = ($userId > 0 && function_exists('findUserById')) ? (findUserById($userId) ?? currentUser()) : currentUser();
if ($adType === 'servis' && function_exists('canPostServiceAds') && !canPostServiceAds($profile)) {
    mobileApiJson([
        'ok' => false,
        'error' => 'service_not_allowed',
        'message' => 'Servisne usluge mogu da objavljuju samo registrovane firme sa potvrđenim PIB-om.',
        'csrf' => csrfToken(),
        'ad_submit_token' => issueAdSubmitToken(),
    ], 403);
}

$listingType = trim((string)($_POST['listing_type'] ?? ($adType === 'servis' ? 'service' : 'sell')));
if ($adType === 'servis') {
    $listingType = 'service';
} elseif (!in_array($listingType, ['sell', 'buy', 'trade'], true)) {
    $listingType = 'sell';
}

$title = trim((string)($_POST['title'] ?? ''));
$description = trim((string)($_POST['description'] ?? ''));
$location = trim((string)($_POST['location'] ?? ''));
$brand = trim((string)($_POST['brand'] ?? ''));
$model = trim((string)($_POST['model'] ?? ''));
$storage = trim((string)($_POST['storage'] ?? ''));
$condition = trim((string)($_POST['condition_state'] ?? $_POST['condition'] ?? ''));
$contactPhone = trim((string)($_POST['contact_phone'] ?? ''));
$currency = strtolower(trim((string)($_POST['currency'] ?? 'eur')));
if (!in_array($currency, ['eur', 'rsd'], true)) {
    $currency = 'eur';
}

$priceRaw = trim((string)($_POST['price'] ?? ''));
$priceType = trim((string)($_POST['price_type'] ?? ''));
$price = $priceRaw === '' ? null : (int)preg_replace('/[^\d]/', '', $priceRaw);
if ($priceType === '' || $priceType === 'open') {
    $priceType = ($price === null || $price <= 0) ? 'negotiable' : 'fixed';
}
if ($priceType !== 'fixed') {
    $price = null;
}

if ($title === '' || mb_strlen($title) < 3) {
    mobileApiJson(['ok' => false, 'error' => 'validation', 'message' => 'Naslov je obavezan (min. 3 karaktera).', 'csrf' => csrfToken(), 'ad_submit_token' => issueAdSubmitToken()], 422);
}
if ($description === '' || mb_strlen($description) < 10) {
    mobileApiJson(['ok' => false, 'error' => 'validation', 'message' => 'Opis mora imati bar 10 karaktera.', 'csrf' => csrfToken(), 'ad_submit_token' => issueAdSubmitToken()], 422);
}
if ($location === '') {
    mobileApiJson(['ok' => false, 'error' => 'validation', 'message' => 'Unesi grad / lokaciju.', 'csrf' => csrfToken(), 'ad_submit_token' => issueAdSubmitToken()], 422);
}

// Normalizuj zarezom odvojene liste iz mobilne aplikacije pre parseAdFormExtras
$postForExtras = $_POST;
foreach (['accessories', 'service_types', 'supported_brands', 'service_extras', 'contact_methods', 'pickup_methods'] as $listKey) {
    if (isset($postForExtras[$listKey]) && !is_array($postForExtras[$listKey])) {
        $postForExtras[$listKey] = mobileNormalizeListPost($postForExtras[$listKey]);
    }
}
foreach (['has_warranty', 'has_work_warranty', 'part_tested', 'part_install', 'part_adhesive', 'part_face_id'] as $boolKey) {
    if (isset($postForExtras[$boolKey]) && in_array(strtolower(trim((string)$postForExtras[$boolKey])), ['', '0', 'false'], true)) {
        unset($postForExtras[$boolKey]);
    }
}

$extras = function_exists('parseAdFormExtras') ? parseAdFormExtras($postForExtras, $adType) : [];

$categoryGroup = trim((string)($_POST['category_group'] ?? ''));
if ($adType === 'telefon') {
    $categoryGroup = 'phones';
} elseif ($adType === 'servis') {
    $categoryGroup = 'service';
} else {
    $partsBucket = trim((string)($_POST['parts_bucket'] ?? ''));
    if (!in_array($partsBucket, ['parts', 'oprema'], true)) {
        $partsBucket = '';
    }
    $partsKind = trim((string)($_POST['parts_kind'] ?? ''));
    $schemaNow = function_exists('adFormSchema') ? adFormSchema() : [];
    $kindMap = array_merge(
        $schemaNow['parts_kind_chips'] ?? [],
        $schemaNow['parts_only_chips'] ?? [],
        $schemaNow['oprema_only_chips'] ?? []
    );
    if ($partsKind !== '' && isset($kindMap[$partsKind])) {
        $categoryGroup = (string)$kindMap[$partsKind]['category_group'];
        if (trim((string)($extras['equipment_type'] ?? '')) === '') {
            $extras['equipment_type'] = (string)$kindMap[$partsKind]['equipment_type'];
        }
    }
    if (trim((string)($extras['equipment_type'] ?? '')) === '') {
        $extras['equipment_type'] = $partsBucket === 'parts' ? 'Rezervni delovi' : 'Ostalo';
    }
    if ($categoryGroup === '') {
        $categoryGroup = 'other_parts';
    }
}

$phoneModelId = trim((string)($_POST['phone_model_id'] ?? ''));
$phoneVariantId = trim((string)($_POST['phone_variant_id'] ?? ''));
$shopCategoryId = trim((string)($_POST['shop_category_id'] ?? ''));

$payload = array_merge([
    'title' => $title,
    'description' => $description,
    'location' => $location,
    'brand' => $adType === 'servis' ? '' : $brand,
    'model' => $adType === 'servis' ? '' : $model,
    'storage' => $adType === 'telefon' ? $storage : '',
    'condition_state' => $adType === 'servis' ? '' : $condition,
    'contact_phone' => $contactPhone,
    'price' => $price,
    'price_type' => $priceType,
    'currency' => $currency,
    'ad_type' => $adType,
    'listing_type' => $listingType,
    'category_group' => $categoryGroup,
    'device_type' => trim((string)($_POST['device_type'] ?? 'phone')) ?: 'phone',
    'is_active' => 1,
    'is_sold' => 0,
    'images' => [],
], $extras);

if ($adType === 'telefon' && $phoneModelId !== '') {
    $payload['phone_model_id'] = $phoneModelId;
    if ($phoneVariantId !== '') {
        $payload['phone_variant_id'] = $phoneVariantId;
    }
}
if ($shopCategoryId !== '') {
    $payload['shop_category_id'] = $shopCategoryId;
}

try {
    $adId = saveAd($payload);
    if ($adId <= 0) {
        mobileApiJson(['ok' => false, 'error' => 'save_failed', 'message' => 'Čuvanje nije uspelo.', 'csrf' => csrfToken(), 'ad_submit_token' => issueAdSubmitToken()], 500);
    }
    if ($submitToken !== '') {
        bindAdSubmitToken($submitToken, $adId);
    }
    if (function_exists('phoneCatalogAutoDefer')) {
        phoneCatalogAutoDefer($adId);
    }
    $saved = getAdById($adId);
    mobileApiJson([
        'ok' => true,
        'ad_id' => $adId,
        'ad' => $saved ? mobileFormatAdCard($saved) : null,
        'path' => $saved && function_exists('adUrl') ? adUrl($saved) : ('/oglas.php?id=' . $adId),
        'csrf' => csrfToken(),
        'note' => empty($saved['images'] ?? []) ? 'Oglas je objavljen bez fotografija.' : null,
    ]);
} catch (Throwable $e) {
    mobileApiJson([
        'ok' => false,
        'error' => 'exception',
        'message' => 'Greška pri čuvanju oglasa.',
        'csrf' => csrfToken(),
        'ad_submit_token' => issueAdSubmitToken(),
    ], 500);
}
