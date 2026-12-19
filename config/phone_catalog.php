<?php

declare(strict_types=1);

/**
 * Katalog telefona.
 *
 * Izvor istine za modele je data/phone_catalog_seed.json, a posle uvoza i
 * dokument phone_models.json (isti sloj kao ostali JSON, uključujući MySQL
 * json_documents). Oglasi dobijaju samo dodatna polja veze. Javni tekst,
 * cena i telefon oglasa se ovde ne menjaju.
 */

function phoneCatalogSeedPath(): string
{
    return dirname(__DIR__) . '/data/phone_catalog_seed.json';
}

function phoneCatalogStoreFilename(): string
{
    return 'phone_models.json';
}

function phoneCatalogResetCache(): void
{
    phoneCatalogBundle(true);
}

/** @return array<string,mixed> */
function phoneCatalogBundle(bool $reset = false): array
{
    static $bundle = null;
    if ($reset) {
        $bundle = null;
        return ['ok' => false, 'errors' => [], 'models' => [], 'order' => [], 'sources' => [], 'coverage_note' => ''];
    }
    if (is_array($bundle)) {
        return $bundle;
    }

    $raw = null;
    if (function_exists('readJsonFile')) {
        $stored = readJsonFile(phoneCatalogStoreFilename());
        if (is_array($stored) && isset($stored['models']) && is_array($stored['models']) && $stored['models'] !== []) {
            $raw = $stored;
        }
    }
    if ($raw === null) {
        $path = phoneCatalogSeedPath();
        if (!is_file($path)) {
            $bundle = phoneCatalogEmptyBundle(['Nema data/phone_catalog_seed.json.']);
            return $bundle;
        }
        $decoded = json_decode((string)file_get_contents($path), true);
        $raw = is_array($decoded) ? $decoded : null;
    }
    if (!is_array($raw)) {
        $bundle = phoneCatalogEmptyBundle(['Katalog nije ispravan JSON.']);
        return $bundle;
    }
    $bundle = phoneCatalogNormalizeBundle($raw);
    return $bundle;
}

/** @param list<string> $errors
 *  @return array<string,mixed>
 */
function phoneCatalogEmptyBundle(array $errors): array
{
    return [
        'ok' => false,
        'errors' => $errors,
        'models' => [],
        'order' => [],
        'sources' => [],
        'coverage_note' => '',
    ];
}

/**
 * @return list<string>
 */
function phoneCatalogValidateBundle(array $raw): array
{
    $errors = [];
    $sources = $raw['sources'] ?? null;
    $models = $raw['models'] ?? null;
    if (!is_array($sources) || $sources === []) {
        $errors[] = 'Nema izvora.';
        $sources = [];
    }
    if (!is_array($models) || $models === []) {
        $errors[] = 'Nema modela.';
        $models = [];
    }

    $sourceIds = [];
    foreach ($sources as $i => $source) {
        if (!is_array($source)) {
            $errors[] = 'Izvor #' . $i . ' nije objekat.';
            continue;
        }
        $id = trim((string)($source['id'] ?? ''));
        $url = trim((string)($source['url'] ?? ''));
        $kind = trim((string)($source['kind'] ?? ''));
        if ($id === '' || isset($sourceIds[$id])) {
            $errors[] = 'Izvor ima prazan ili dupli id.';
            continue;
        }
        if (!in_array($kind, ['manufacturer', 'wikidata', 'licensed', 'public', 'ai'], true)) {
            $errors[] = 'Izvor ' . $id . ' ima nepoznat kind.';
        }
        if (preg_match('#^https://#', $url) !== 1) {
            $errors[] = 'Izvor ' . $id . ' nema https URL.';
        }
        if (trim((string)($source['publisher'] ?? '')) === '' || trim((string)($source['title'] ?? '')) === '') {
            $errors[] = 'Izvor ' . $id . ' nema publisher ili title.';
        }
        $sourceIds[$id] = true;
    }

    $seen = [];
    $paths = [];
    foreach ($models as $i => $model) {
        if (!is_array($model)) {
            $errors[] = 'Model #' . $i . ' nije objekat.';
            continue;
        }
        $id = trim((string)($model['id'] ?? ''));
        $brand = trim((string)($model['brand'] ?? ''));
        $name = trim((string)($model['name'] ?? ''));
        $brandSlug = trim((string)($model['brand_slug'] ?? ''));
        $slug = trim((string)($model['slug'] ?? ''));
        if ($id === '' || isset($seen[$id])) {
            $errors[] = 'Model ima prazan ili dupli id (' . $id . ').';
            continue;
        }
        $seen[$id] = true;
        if ($brand === '' || $name === '') {
            $errors[] = 'Model ' . $id . ' nema marku ili naziv.';
        }
        if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $brandSlug) !== 1 || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1) {
            $errors[] = 'Model ' . $id . ' ima neispravan slug.';
        }
        $path = $brandSlug . '/' . $slug;
        if (isset($paths[$path])) {
            $errors[] = 'Dupla putanja /katalog/' . $path;
        }
        $paths[$path] = true;
        $modelSources = $model['source_ids'] ?? [];
        if (!is_array($modelSources) || $modelSources === []) {
            $errors[] = 'Model ' . $id . ' nema izvor identiteta.';
            $modelSources = [];
        }
        foreach ($modelSources as $sourceId) {
            if (!isset($sourceIds[(string)$sourceId])) {
                $errors[] = 'Model ' . $id . ' cita nepoznat izvor ' . $sourceId;
            }
        }
        foreach (['specs', 'highlights', 'variants', 'colors', 'aliases'] as $listKey) {
            if (isset($model[$listKey]) && !is_array($model[$listKey])) {
                $errors[] = 'Model ' . $id . ' polje ' . $listKey . ' nije lista.';
            }
        }
        foreach (($model['variants'] ?? []) as $variant) {
            if (!is_array($variant)) {
                $errors[] = 'Model ' . $id . ' ima losu varijantu.';
                continue;
            }
            $storage = phoneCatalogNormalizeStorage((string)($variant['storage'] ?? ''));
            $variantId = trim((string)($variant['id'] ?? ''));
            $sourceId = trim((string)($variant['source_id'] ?? ''));
            if ($variantId === '' || $storage === '' || !isset($sourceIds[$sourceId])) {
                $errors[] = 'Model ' . $id . ' ima varijantu bez id, kapaciteta ili izvora.';
            }
        }
        foreach (['specs', 'highlights'] as $specKey) {
            foreach (($model[$specKey] ?? []) as $row) {
                if (!is_array($row)) {
                    $errors[] = 'Model ' . $id . ' ima prazan red specifikacije.';
                    continue;
                }
                $value = '';
                foreach (['value', 'detail', 'title'] as $valueKey) {
                    $value = trim((string)($row[$valueKey] ?? ''));
                    if ($value !== '') {
                        break;
                    }
                }
                $sourceId = trim((string)($row['source_id'] ?? ''));
                if ($value === '' || !isset($sourceIds[$sourceId])) {
                    $errors[] = 'Model ' . $id . ' ima specifikaciju bez vrednosti ili izvora.';
                }
            }
        }
        if (array_key_exists('image', $model) && $model['image'] !== null) {
            $image = $model['image'];
            $license = is_array($image) ? strtolower(trim((string)($image['license'] ?? ''))) : '';
            $imageUrl = is_array($image) ? trim((string)($image['url'] ?? '')) : '';
            if (!in_array($license, ['cc0', 'cc-by', 'cc-by-sa'], true) || preg_match('#^https://#', $imageUrl) !== 1) {
                $errors[] = 'Model ' . $id . ' ima sliku bez dozvoljene licence (cc0, cc-by, cc-by-sa) i https URL-a.';
            }
        }
    }

    return $errors;
}

/** @return array<string,mixed> */
function phoneCatalogNormalizeBundle(array $raw): array
{
    $errors = phoneCatalogValidateBundle($raw);
    if ($errors !== []) {
        return phoneCatalogEmptyBundle($errors);
    }

    $sources = [];
    foreach ($raw['sources'] as $source) {
        $id = trim((string)$source['id']);
        $sources[$id] = [
            'id' => $id,
            'kind' => (string)$source['kind'],
            'publisher' => trim((string)$source['publisher']),
            'title' => trim((string)$source['title']),
            'url' => trim((string)$source['url']),
            'retrieved_at' => trim((string)($source['retrieved_at'] ?? '')),
            'note' => trim((string)($source['note'] ?? '')),
        ];
    }

    $models = [];
    $order = [];
    foreach ($raw['models'] as $model) {
        $id = trim((string)$model['id']);
        $variants = [];
        foreach (($model['variants'] ?? []) as $variant) {
            $storage = phoneCatalogNormalizeStorage((string)$variant['storage']);
            $variants[(string)$variant['id']] = [
                'id' => (string)$variant['id'],
                'storage' => $storage,
                'source_id' => (string)$variant['source_id'],
            ];
        }
        $aliases = [];
        foreach (array_merge(
            [(string)$model['name'], (string)($model['official_name'] ?? ''), (string)$model['brand'] . ' ' . (string)$model['name']],
            is_array($model['aliases'] ?? null) ? $model['aliases'] : []
        ) as $alias) {
            $folded = phoneCatalogFold((string)$alias);
            if ($folded !== '') {
                $aliases[$folded] = phoneCatalogTokens($folded);
            }
        }
        $specs = [];
        foreach (($model['specs'] ?? []) as $row) {
            $specs[] = [
                'group' => trim((string)($row['group'] ?? '')),
                'label' => trim((string)($row['label'] ?? '')),
                'value' => trim((string)($row['value'] ?? '')),
                'source_id' => (string)$row['source_id'],
            ];
        }
        $highlights = [];
        foreach (($model['highlights'] ?? []) as $row) {
            $highlights[] = [
                'title' => trim((string)($row['title'] ?? '')),
                'detail' => trim((string)($row['detail'] ?? '')),
                'source_id' => (string)$row['source_id'],
            ];
        }
        $colors = [];
        foreach (($model['colors'] ?? []) as $color) {
            $color = trim((string)$color);
            if ($color !== '') {
                $colors[] = $color;
            }
        }
        $sourceIds = array_values(array_map('strval', $model['source_ids']));
        $deviceType = strtolower(trim((string)($model['device_type'] ?? '')));
        if (!in_array($deviceType, ['phone', 'watch'], true)) {
            $deviceType = '';
        }
        $models[$id] = [
            'id' => $id,
            'brand' => trim((string)$model['brand']),
            'brand_slug' => (string)$model['brand_slug'],
            'name' => trim((string)$model['name']),
            'official_name' => trim((string)($model['official_name'] ?? '')),
            'slug' => (string)$model['slug'],
            'device_type' => $deviceType,
            'source_ids' => $sourceIds,
            'aliases' => array_values($aliases),
            'variants' => $variants,
            'highlights' => $highlights,
            'specs' => $specs,
            'colors' => $colors,
            'image' => null,
        ];
        $order[] = $id;
    }

    return [
        'ok' => true,
        'errors' => [],
        'models' => $models,
        'order' => $order,
        'sources' => $sources,
        'coverage_note' => trim((string)($raw['coverage_note'] ?? '')),
    ];
}

/** @return list<array<string,mixed>> */
function phoneCatalogModels(): array
{
    $bundle = phoneCatalogBundle();
    $out = [];
    foreach ($bundle['order'] as $id) {
        if (isset($bundle['models'][$id])) {
            $out[] = $bundle['models'][$id];
        }
    }
    return $out;
}

/** Da li je katalog model sat (ne telefon). */
function phoneCatalogModelIsWatch(array $model): bool
{
    $deviceType = strtolower(trim((string)($model['device_type'] ?? '')));
    if ($deviceType === 'watch') {
        return true;
    }
    if ($deviceType === 'phone') {
        return false;
    }
    $blob = phoneCatalogFold(
        (string)($model['brand'] ?? '') . ' ' . (string)($model['name'] ?? '') . ' ' . (string)($model['official_name'] ?? '') . ' ' . (string)($model['slug'] ?? '')
    );
    if ($blob === '') {
        return false;
    }
    return (bool)preg_match('/\b(watch|smartwatch|galaxy watch|apple watch|pametni sat)\b/u', $blob);
}

function phoneCatalogModelIsPhone(array $model): bool
{
    return !phoneCatalogModelIsWatch($model);
}

/** @return list<array<string,mixed>> */
function phoneCatalogPhoneModels(): array
{
    $out = [];
    foreach (phoneCatalogModels() as $model) {
        if (phoneCatalogModelIsPhone($model)) {
            $out[] = $model;
        }
    }
    return $out;
}

/** Oglas koji ulazi u brojanje/filtere javnog kataloga telefona. */
function phoneCatalogAdIsPhoneOffer(array $ad): bool
{
    if (!phoneCatalogAdCountsAsOffer($ad)) {
        return false;
    }
    $device = strtolower(trim((string)($ad['device_type'] ?? '')));
    return $device === '' || $device === 'phone';
}

/** @param list<array<string,mixed>> $offers
 *  @return list<array<string,mixed>>
 */
function phoneCatalogPhoneOffersOnly(array $offers): array
{
    $out = [];
    foreach ($offers as $ad) {
        if (is_array($ad) && phoneCatalogAdIsPhoneOffer($ad)) {
            $out[] = $ad;
        }
    }
    return $out;
}

function phoneCatalogIndexPerPage(): int
{
    return 24;
}

function phoneCatalogModel(string $id): ?array
{
    $bundle = phoneCatalogBundle();
    return $bundle['models'][$id] ?? null;
}

/**
 * RAM iz kataloga (specifikacija), npr. "8GB". Prazno ako izvor ne navodi.
 */
function phoneCatalogModelRam(array $model): string
{
    foreach ($model['specs'] ?? [] as $row) {
        if (!is_array($row)) {
            continue;
        }
        $label = mb_strtolower(trim((string)($row['label'] ?? '')));
        if ($label === '' || (!str_contains($label, 'ram') && $label !== 'radna memorija')) {
            continue;
        }
        $value = trim((string)($row['value'] ?? ''));
        if ($value === '') {
            continue;
        }
        if (preg_match('/(\d+)\s*GB/i', $value, $m) === 1) {
            return $m[1] . 'GB';
        }
        return $value;
    }
    return '';
}

function phoneCatalogFindBySlug(string $brandSlug, string $modelSlug): ?array
{
    $brandSlug = strtolower(trim($brandSlug));
    $modelSlug = strtolower(trim($modelSlug));
    foreach (phoneCatalogModels() as $model) {
        if ($model['brand_slug'] === $brandSlug && $model['slug'] === $modelSlug) {
            return $model;
        }
    }
    return null;
}

function phoneCatalogFold(string $value): string
{
    $value = mb_strtolower(trim($value));
    // „S25+“ = „S25 Plus“, da se ne pomeša sa „S25“.
    $value = str_replace('+', ' plus ', $value);
    $value = strtr($value, [
        'š' => 's', 'đ' => 'dj', 'č' => 'c', 'ć' => 'c', 'ž' => 'z',
        'á' => 'a', 'à' => 'a', 'ä' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ö' => 'o', 'ú' => 'u', 'ü' => 'u',
    ]);
    $value = preg_replace('/\b(iphone|pixel)(\d)/u', '$1 $2', $value) ?? $value;
    $value = preg_replace('/[^a-z0-9]+/u', ' ', $value) ?? $value;
    return trim(preg_replace('/\s+/u', ' ', $value) ?? $value);
}

/** @return list<string> */
function phoneCatalogTokens(string $folded): array
{
    if ($folded === '') {
        return [];
    }
    return array_values(array_filter(explode(' ', $folded), static fn(string $token): bool => $token !== ''));
}

function phoneCatalogNormalizeStorage(string $raw): string
{
    $folded = phoneCatalogFold($raw);
    if (preg_match('/\b(16|32|64|128|256|512)\s*gb\b/', $folded, $match) === 1) {
        return $match[1] . 'GB';
    }
    if (preg_match('/\b(1|2)\s*tb\b/', $folded, $match) === 1) {
        return $match[1] . 'TB';
    }
    return '';
}

function phoneCatalogAdStorage(array $ad): string
{
    $fromField = phoneCatalogNormalizeStorage((string)($ad['storage'] ?? ''));
    if ($fromField !== '') {
        return $fromField;
    }
    $explicit = phoneCatalogNormalizeStorage((string)($ad['phone_storage_norm'] ?? ''));
    if ($explicit !== '') {
        return $explicit;
    }
    return phoneCatalogNormalizeStorage((string)($ad['title'] ?? '') . ' ' . (string)($ad['model'] ?? ''));
}

/**
 * Da li oglas sme u katalog (stub / veza / brojanje ponuda).
 * Ulaze: telefoni i satovi. Ne ulaze: delovi, oprema, servis, tableti, slušalice.
 */
function phoneCatalogAdIsCatalogEligible(array $ad): bool
{
    if (!function_exists('getAdType')) {
        return false;
    }
    $type = getAdType($ad);
    if ($type === 'delovi' || $type === 'servis') {
        return false;
    }
    if ($type !== 'telefon') {
        return false;
    }

    $equipment = trim((string)($ad['equipment_type'] ?? ''));
    if ($equipment !== '' && function_exists('equipmentOpremaTypes') && function_exists('equipmentPartsTypes')) {
        $known = array_merge(equipmentOpremaTypes(), equipmentPartsTypes());
        if (in_array($equipment, $known, true)) {
            return false;
        }
    }

    $device = strtolower(trim((string)($ad['device_type'] ?? '')));
    if ($device === '') {
        $device = 'phone';
    }
    if (!in_array($device, ['phone', 'watch'], true)) {
        return false;
    }

    $text = mb_strtolower(trim((string)($ad['title'] ?? '') . ' ' . (string)($ad['model'] ?? '')));
    if ($text === '') {
        return false;
    }

    // Delovi / servis u naslovu i kad je ad_type greškom „telefon“.
    if (preg_match('/\b(ekran|displej|lcd|flex|kućište|kuciste|matičn|maticn|rezervni|popravka)\b/u', $text) === 1) {
        return false;
    }
    if (preg_match('/\bservis\b/u', $text) === 1) {
        return false;
    }

    // Tableti.
    if (preg_match('/\b(ipad|galaxy\s+tab|tab\s+[as]\d+|tablet)\b/u', $text) === 1) {
        return false;
    }

    // Oprema / dodatna oprema.
    $accessory = preg_match('/\b(maska|futrola|punjač|punjac|kabl|kabel|powerbank|zaštitno\s+staklo|zastitno\s+staklo|slušalice|slusalice|airpods|airpod|earbuds)\b/u', $text) === 1;
    if ($accessory) {
        $phoneWithStorage = $device === 'phone'
            && preg_match('/\b(iphone|galaxy\s+[as]\d+|pixel\s+\d+|redmi|xiaomi)\b/u', $text) === 1
            && preg_match('/\b\d{2,4}\s*gb\b/u', $text) === 1;
        if (!$phoneWithStorage) {
            return false;
        }
    }

    return true;
}

/** @deprecated alias — koristi phoneCatalogAdIsCatalogEligible */
function phoneCatalogAdIsLinkablePhone(array $ad): bool
{
    return phoneCatalogAdIsCatalogEligible($ad);
}

/**
 * Najduži tačan naziv pobedi. Sledeća reč pro/max/plus/mini/ultra/... sprečava
 * da "iPhone 15" proguta "iPhone 15 Pro". Nema približnog poklapanja.
 *
 * @return array{status:string,model_id:?string,variant_id:?string,storage:?string,alias:?string,reason:string}
 */
function phoneCatalogMatchAd(array $ad): array
{
    $none = ['status' => 'unmatched', 'model_id' => null, 'variant_id' => null, 'storage' => null, 'alias' => null, 'reason' => 'nema_modela'];
    if (!phoneCatalogAdIsCatalogEligible($ad)) {
        $none['status'] = 'skip';
        $none['reason'] = 'nije_katalog_uredjaj';
        return $none;
    }

    $adBrand = phoneCatalogFold((string)($ad['brand'] ?? ''));
    $haystack = phoneCatalogTokens(phoneCatalogFold(
        (string)($ad['brand'] ?? '') . ' ' . (string)($ad['model'] ?? '') . ' ' . (string)($ad['title'] ?? '')
    ));
    if ($haystack === []) {
        return $none;
    }

    // Tekst oglasa bez polja marke (ako je prodavac izabrao pogrešnu marku).
    $textTokens = phoneCatalogTokens(phoneCatalogFold((string)($ad['model'] ?? '') . ' ' . (string)($ad['title'] ?? '')));

    $best = null;
    $bestLen = 0;
    $tie = false;
    $bestAlias = '';
    foreach (phoneCatalogModels() as $model) {
        $modelBrand = phoneCatalogFold((string)$model['brand']);
        if ($adBrand !== '' && $adBrand !== 'ostalo' && $adBrand !== $modelBrand) {
            continue;
        }
        foreach ($model['aliases'] as $aliasTokens) {
            if (!is_array($aliasTokens) || !phoneCatalogAliasMatches($aliasTokens, $haystack)) {
                continue;
            }
            // Opšti naziv („17 pro“) važi samo ako tekst oglasa pominje marku ili seriju
            // (iPhone/Apple), inače bi „Redmi Note 17 Pro“ pao pod „iPhone 17 Pro“.
            if (phoneCatalogAliasIsGeneric($aliasTokens) && !phoneCatalogTextMentionsBrand($modelBrand, $textTokens)) {
                continue;
            }
            $len = count($aliasTokens);
            if ($best === null || $len > $bestLen) {
                $best = $model;
                $bestLen = $len;
                $tie = false;
                $bestAlias = implode(' ', $aliasTokens);
            } elseif ($len === $bestLen && $best['id'] !== $model['id']) {
                $tie = true;
            }
        }
    }

    if ($tie || $best === null) {
        if ($tie) {
            $none['status'] = 'ambiguous';
            $none['reason'] = 'dva_modela';
        }
        return $none;
    }

    $storage = phoneCatalogAdStorage($ad);
    $variantId = null;
    if ($storage !== '') {
        foreach ($best['variants'] as $variant) {
            if ($variant['storage'] === $storage) {
                $variantId = (string)$variant['id'];
                break;
            }
        }
    }

    return [
        'status' => 'linked',
        'model_id' => (string)$best['id'],
        'variant_id' => $variantId,
        'storage' => $storage !== '' ? $storage : null,
        'alias' => $bestAlias,
        'reason' => 'tacan_naziv',
    ];
}

/** Naziv bez ijedne prepoznatljive reči: samo brojevi, memorija i pro/max/plus… */
function phoneCatalogAliasIsGeneric(array $aliasTokens): bool
{
    static $generic = ['pro', 'max', 'plus', 'mini', 'ultra', 'lite', 'fe', 'se', 'air', 'edge', 'neo', 'prime', 'note',
        '5g', '4g', 'lte', 'e', 'sim', 'esim', 'dual', 'free', 'novo', 'nov', 'nova', 'polovan', 'vakum', 'and', 'i'];
    foreach ($aliasTokens as $token) {
        $token = (string)$token;
        if (ctype_digit($token) || in_array($token, $generic, true) || preg_match('/^\d+(gb|tb|mb|bg|b)$/', $token) === 1) {
            continue;
        }
        return false;
    }
    return true;
}

/** Da li tekst oglasa (model + naslov) pominje marku ili njenu seriju. */
function phoneCatalogTextMentionsBrand(string $brandFolded, array $textTokens): bool
{
    $series = [
        'apple' => ['apple', 'iphone'],
        'samsung' => ['samsung', 'galaxy'],
        'google' => ['google', 'pixel'],
        'xiaomi' => ['xiaomi', 'redmi', 'poco', 'mi'],
        'huawei' => ['huawei', 'mate', 'nova'],
        'motorola' => ['motorola', 'moto', 'razr', 'edge'],
        'oneplus' => ['oneplus', 'nord'],
        'honor' => ['honor', 'magic'],
    ];
    $words = $series[$brandFolded] ?? [$brandFolded];
    foreach ($textTokens as $token) {
        if (in_array((string)$token, $words, true)) {
            return true;
        }
    }
    return false;
}

/**
 * Ponovo proveri automatske veze oglasa (posle izmene pravila poklapanja):
 * pogrešna veza se prebacuje na tačan model ili skida. Veze koje je prodavac
 * izabrao iz liste se ne diraju.
 *
 * @return array{checked:int,ok:int,relinked:int,unlinked:int,rows:list<array<string,mixed>>}
 */
function phoneCatalogRecheckLinks(bool $apply): array
{
    $ads = readJsonFile('ads.json');
    $report = ['checked' => 0, 'ok' => 0, 'relinked' => 0, 'unlinked' => 0, 'rows' => []];
    $changed = false;
    foreach ($ads as &$ad) {
        if (!is_array($ad)) {
            continue;
        }
        $current = trim((string)($ad['phone_model_id'] ?? ''));
        $method = is_array($ad['phone_model_link'] ?? null) ? (string)($ad['phone_model_link']['method'] ?? '') : '';
        if ($current === '' || !in_array($method, ['auto', 'migration'], true)) {
            continue;
        }
        $report['checked']++;
        $match = phoneCatalogMatchAd($ad);
        $target = ($match['status'] ?? '') === 'linked' ? (string)$match['model_id'] : '';
        if ($target === $current) {
            $report['ok']++;
            continue;
        }
        $row = ['id' => (int)($ad['id'] ?? 0), 'title' => (string)($ad['title'] ?? ''), 'from' => $current, 'to' => $target];
        if (count($report['rows']) < 100) {
            $report['rows'][] = $row;
        }
        if ($target !== '') {
            $report['relinked']++;
            if ($apply) {
                $ad['phone_model_id'] = $target;
                $ad['phone_variant_id'] = $match['variant_id'];
                $ad['phone_model_link'] = ['method' => 'auto', 'confidence' => 'exact', 'at' => date('Y-m-d H:i:s'), 'model_id' => $target, 'variant_id' => $match['variant_id'], 'alias' => $match['alias']];
                $changed = true;
            }
        } else {
            $report['unlinked']++;
            if ($apply) {
                $ad['phone_model_id'] = null;
                $ad['phone_variant_id'] = null;
                $ad['phone_model_link'] = ['method' => 'recheck', 'at' => date('Y-m-d H:i:s'), 'was' => $current];
                $changed = true;
            }
        }
    }
    unset($ad);
    if ($apply && $changed) {
        writeJsonFile('ads.json', $ads);
    }
    return $report;
}

/** @param list<string> $alias @param list<string> $haystack */
function phoneCatalogAliasMatches(array $alias, array $haystack): bool
{
    $size = count($alias);
    $total = count($haystack);
    if ($size === 0 || $size > $total) {
        return false;
    }
    $block = ['pro' => true, 'max' => true, 'plus' => true, 'mini' => true, 'ultra' => true, 'fe' => true, 'lite' => true, 'se' => true, 'air' => true, 'fold' => true, 'flip' => true, 'note' => true];
    $skip = ['5g' => true, '4g' => true, 'lte' => true];
    for ($i = 0; $i <= $total - $size; $i++) {
        $matches = true;
        for ($j = 0; $j < $size; $j++) {
            if ($haystack[$i + $j] !== $alias[$j]) {
                $matches = false;
                break;
            }
        }
        if (!$matches) {
            continue;
        }
        $next = $i + $size;
        while ($next < $total && isset($skip[$haystack[$next]])) {
            $next++;
        }
        if ($next < $total && isset($block[$haystack[$next]])) {
            continue;
        }
        return true;
    }
    return false;
}

function phoneCatalogAdCountsAsOffer(array $ad): bool
{
    if ((int)($ad['is_active'] ?? 0) !== 1 || !empty($ad['is_sold'])) {
        return false;
    }
    if (!phoneCatalogAdIsLinkablePhone($ad)) {
        return false;
    }
    $listing = function_exists('getAdListingType') ? getAdListingType($ad) : 'sell';
    return $listing === 'sell';
}

function phoneCatalogBattery(array $ad): ?int
{
    if (!isset($ad['battery_health']) || $ad['battery_health'] === '' || $ad['battery_health'] === null || !is_numeric($ad['battery_health'])) {
        return null;
    }
    $value = (int)$ad['battery_health'];
    if ($value < 1 || $value > 100) {
        return null;
    }
    return $value;
}

function phoneCatalogWarrantyKnown(array $ad): ?bool
{
    if (!array_key_exists('has_warranty', $ad) || $ad['has_warranty'] === '' || $ad['has_warranty'] === null) {
        return null;
    }
    return (int)$ad['has_warranty'] === 1;
}

/** @param list<array<string,mixed>>|null $ads
 *  @return array<string,list<array<string,mixed>>>
 */
function phoneCatalogOffersByModel(?array $ads = null): array
{
    $ads = $ads ?? (function_exists('getAllAds') ? getAllAds() : []);
    $grouped = [];
    foreach ($ads as $ad) {
        if (!is_array($ad) || !phoneCatalogAdCountsAsOffer($ad)) {
            continue;
        }
        $id = trim((string)($ad['phone_model_id'] ?? ''));
        if ($id === '' || phoneCatalogModel($id) === null) {
            continue;
        }
        $grouped[$id][] = $ad;
    }
    return $grouped;
}

/** @param list<array<string,mixed>> $offers
 *  @return array{active:int,fixed:int,negotiable:int,min:?float,max:?float,median:?float,prices:list<float>}
 */
function phoneCatalogPriceStats(array $offers): array
{
    $prices = [];
    $negotiable = 0;
    foreach ($offers as $ad) {
        if (!is_array($ad) || !phoneCatalogAdCountsAsOffer($ad)) {
            continue;
        }
        if (!function_exists('isAdPriceOpen') || isAdPriceOpen($ad)) {
            $negotiable++;
            continue;
        }
        $eur = function_exists('adPriceEur') ? adPriceEur($ad) : (float)($ad['price'] ?? 0);
        if ($eur <= 0) {
            $negotiable++;
            continue;
        }
        $prices[] = round($eur, 2);
    }
    sort($prices, SORT_NUMERIC);
    $count = count($prices);
    $median = null;
    if ($count === 1) {
        $median = $prices[0];
    } elseif ($count > 1) {
        $mid = intdiv($count, 2);
        $median = $count % 2 === 1 ? $prices[$mid] : round(($prices[$mid - 1] + $prices[$mid]) / 2, 2);
    }
    return [
        'active' => count($offers),
        'fixed' => $count,
        'negotiable' => $negotiable,
        'min' => $count > 0 ? $prices[0] : null,
        'max' => $count > 0 ? $prices[$count - 1] : null,
        'median' => $median,
        'prices' => $prices,
    ];
}

function phoneCatalogFormatEur(float $amount): string
{
    $rounded = round($amount, 2);
    if (abs($rounded - round($rounded)) < 0.001) {
        return number_format($rounded, 0, ',', '.') . ' €';
    }
    return number_format($rounded, 2, ',', '.') . ' €';
}

function phoneCatalogPriceMethodology(): string
{
    return 'Minimum, medijana i maksimum računaju se samo od aktivnih oglasa za prodaju ovog modela koji imaju fiksnu cenu. Oglasi „Po dogovoru“ i „Na kontakt“ ulaze u broj aktivnih oglasa, ali ne u cene. Kupovina, zamena, prodati i neaktivni oglasi se ne računaju. Iznos u dinarima prikazuje se u evrima po kursu koji sajt već koristi.';
}

function phoneCatalogRecognitionNote(int $active, int $fixed): string
{
    if ($active <= 0) {
        return 'Nema aktivnih oglasa za ovaj model.';
    }
    return 'Na osnovu ' . $fixed . ' od ' . $active . ' aktivnih oglasa sa fiksnom cenom.';
}

/**
 * Razdvaja statistiku cena na polovne i nove oglase za prikaz tabova u hero kartici.
 *
 * @param list<array<string,mixed>> $offers
 * @return array{used:array<string,mixed>,new:array<string,mixed>}
 */
function phoneCatalogConditionStats(array $offers): array
{
    $usedOffers = [];
    $newOffers = [];
    foreach ($offers as $ad) {
        if (!is_array($ad)) {
            continue;
        }
        $cond = mb_strtolower(trim((string)($ad['condition_state'] ?? '')), 'UTF-8');
        if ($cond === 'novo' || $cond === 'nov' || str_starts_with($cond, 'nov')) {
            $newOffers[] = $ad;
        } elseif ($cond !== '') {
            $usedOffers[] = $ad;
        }
    }
    return [
        'used' => phoneCatalogPriceStats($usedOffers),
        'new' => phoneCatalogPriceStats($newOffers),
    ];
}

function phoneCatalogEmptyOffersText(string $name): string
{
    return 'Trenutno nema aktivnih oglasa za ' . $name . '. Cena nije prikazana jer je nemamo iz oglasa.';
}

/** @param list<array<string,mixed>> $offers
 *  @return list<array{label:string,source:string}>
 */
function phoneCatalogMemoryChips(array $model, array $offers): array
{
    $chips = [];
    foreach ($model['variants'] as $variant) {
        $chips[$variant['storage']] = ['label' => $variant['storage'], 'source' => 'official'];
    }
    if ($chips === []) {
        foreach ($offers as $ad) {
            $storage = phoneCatalogAdStorage($ad);
            if ($storage !== '' && !isset($chips[$storage])) {
                $chips[$storage] = ['label' => $storage, 'source' => 'listing'];
            }
        }
    }
    return array_values($chips);
}

function phoneCatalogUrl(array $model): string
{
    return '/katalog/' . rawurlencode((string)$model['brand_slug']) . '/' . rawurlencode((string)$model['slug']);
}

function phoneCatalogIndexUrl(): string
{
    return '/katalog';
}

function phoneCatalogUrlForAd(array $ad): string
{
    $id = trim((string)($ad['phone_model_id'] ?? ''));
    if ($id === '') {
        return '';
    }
    $model = phoneCatalogModel($id);
    return $model ? phoneCatalogUrl($model) : '';
}

/** @return list<string> */
function phoneCatalogSitemapPaths(): array
{
    $paths = [phoneCatalogIndexUrl()];
    $offers = phoneCatalogOffersByModel();
    foreach (phoneCatalogModels() as $model) {
        // U sitemap samo modeli koje stvarno imamo u oglasima.
        if (phoneCatalogPriceStats(phoneCatalogPhoneOffersOnly($offers[$model['id']] ?? []))['active'] < 1) {
            continue;
        }
        $paths[] = phoneCatalogUrl($model);
    }
    return $paths;
}

function phoneCatalogNavKey(): string
{
    $path = parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
    $path = rtrim($path, '/') ?: '/';
    if ($path === '/katalog' || str_starts_with($path, '/katalog/')) {
        return 'katalog';
    }
    if ($path === '/oglasi/oprema') {
        return 'oprema';
    }
    if ($path === '/oglasi/delovi') {
        return 'delovi';
    }
    if ($path === '/oglasi/servis') {
        return 'servis';
    }
    if ($path === '/' || $path === '/oglasi' || str_starts_with($path, '/oglasi/')) {
        return 'oglasi';
    }
    return '';
}

function renderPhoneCatalogNav(): string
{
    $current = phoneCatalogNavKey();
    $items = [
        ['key' => 'oglasi', 'href' => '/', 'label' => 'Oglasi'],
        ['key' => 'katalog', 'href' => '/katalog', 'label' => 'Katalog telefona', 'badge' => 'Novo'],
        ['key' => 'delovi', 'href' => '/oglasi/delovi', 'label' => 'Delovi'],
        ['key' => 'oprema', 'href' => '/oglasi/oprema', 'label' => 'Oprema'],
        ['key' => 'servis', 'href' => '/oglasi/servis', 'label' => 'Servis'],
    ];
    $html = '<nav class="site-catnav" aria-label="Kategorije"><div class="site-catnav-inner">';
    foreach ($items as $item) {
        $on = $current === $item['key'];
        $html .= '<a href="' . h($item['href']) . '"' . ($on ? ' class="is-on" aria-current="page"' : '') . '>' . h($item['label']);
        if (!empty($item['badge'])) {
            $html .= ' <span class="site-catnav-new">' . h((string)$item['badge']) . '</span>';
        }
        $html .= '</a>';
    }
    $html .= '</div></nav>';
    return $html;
}

/**
 * Polja koja forma sme da upiše. Opis, naslov, cena, grad i stanje se ne diraju.
 *
 * @return array<string,mixed>
 */
function phoneCatalogAssignmentFromPost(array $post, string $adType, string $deviceType, string $storageRaw, string $brandRaw, string $modelRaw): array
{
    $manual = [
        'phone_model_id' => null,
        'phone_variant_id' => null,
        'phone_storage_norm' => null,
        'phone_model_link' => [
            'method' => 'manual',
            'at' => date('Y-m-d H:i:s'),
        ],
    ];
    if ($adType !== 'telefon' || normalizeDeviceType($deviceType) !== 'phone') {
        $manual['phone_model_link'] = null;
        return $manual;
    }

    $storageNorm = phoneCatalogNormalizeStorage($storageRaw);
    if ($storageNorm === '') {
        $storageNorm = phoneCatalogNormalizeStorage($modelRaw . ' ' . $storageRaw);
    }
    $manual['phone_storage_norm'] = $storageNorm !== '' ? $storageNorm : null;

    $id = trim((string)($post['phone_model_id'] ?? ''));
    $autoMatched = false;
    if ($id === '') {
        // Ručno ukucan model koji već postoji u katalogu → veži za njega,
        // da „17 pro max 256gb e-sim“ ne napravi novi model pored „iPhone 17 Pro Max“.
        $id = phoneCatalogFindExistingForTyped($brandRaw, $modelRaw, (string)($post['title'] ?? ''));
        if ($id === '') {
            return $manual;
        }
        $autoMatched = true;
    }
    $model = phoneCatalogModel($id);
    if ($model === null) {
        return $manual;
    }

    $variantPosted = trim((string)($post['phone_variant_id'] ?? ''));
    $variantId = null;
    if ($variantPosted !== '' && isset($model['variants'][$variantPosted])) {
        $variantId = $variantPosted;
        $storageNorm = (string)$model['variants'][$variantPosted]['storage'];
    } elseif ($storageNorm !== '') {
        foreach ($model['variants'] as $variant) {
            if ($variant['storage'] === $storageNorm) {
                $variantId = (string)$variant['id'];
                break;
            }
        }
    }

    $fields = [
        'phone_model_id' => (string)$model['id'],
        'phone_variant_id' => $variantId,
        'phone_storage_norm' => $storageNorm !== '' ? $storageNorm : null,
        'phone_model_link' => [
            'method' => $autoMatched ? 'auto' : 'seller',
            'confidence' => $autoMatched ? 'typed' : 'selected',
            'at' => date('Y-m-d H:i:s'),
            'model_id' => (string)$model['id'],
            'variant_id' => $variantId,
        ],
        'brand' => (string)$model['brand'],
        'model' => (string)$model['name'],
    ];
    if ($variantPosted !== '' && $variantId !== null) {
        $fields['storage'] = $storageNorm;
    }
    unset($brandRaw);
    return $fields;
}

/**
 * Nađi postojeći model za ručno ukucanu marku i model. Prazno ako nema.
 */
function phoneCatalogFindExistingForTyped(string $brand, string $model, string $title = ''): string
{
    $brand = trim($brand);
    $model = trim($model);
    if ($brand === '' || $model === '' || phoneCatalogFold($brand) === 'ostalo') {
        return '';
    }
    $probe = [
        'brand' => $brand,
        'model' => $model,
        'title' => $title !== '' ? $title : $brand . ' ' . $model,
        'ad_type' => 'telefon',
        'device_type' => 'phone',
        'category_group' => 'phones',
    ];
    $match = phoneCatalogMatchAd($probe);
    if (($match['status'] ?? '') === 'linked') {
        return (string)$match['model_id'];
    }
    if (!function_exists('phoneCatalogCleanModelName') || !function_exists('phoneCatalogModelKey')) {
        return '';
    }
    $clean = phoneCatalogCleanModelName($brand, $model);
    if ($clean === null) {
        return '';
    }
    $key = phoneCatalogModelKey($brand, $clean);
    $brandSlug = phoneCatalogBrandSlugFromName($brand);
    foreach (phoneCatalogModels() as $candidate) {
        if ($candidate['brand_slug'] === $brandSlug && phoneCatalogModelKey($candidate['brand'], $candidate['name']) === $key) {
            return (string)$candidate['id'];
        }
    }
    return '';
}

/**
 * @param list<array<string,mixed>> $ads
 * @return array{ads:list<array<string,mixed>>,summary:array<string,mixed>}
 */
function phoneCatalogPlanLinks(array $ads, bool $apply = false, bool $force = false): array
{
    $summary = [
        'total' => count($ads),
        'linked' => 0,
        'already' => 0,
        'skipped_not_phone' => 0,
        'skipped_manual' => 0,
        'skipped_seller' => 0,
        'conflict' => 0,
        'ambiguous' => 0,
        'unmatched' => 0,
        'rows' => [],
    ];
    $next = [];
    foreach ($ads as $ad) {
        if (!is_array($ad)) {
            continue;
        }
        $id = (int)($ad['id'] ?? 0);
        $match = phoneCatalogMatchAd($ad);
        $method = '';
        if (is_array($ad['phone_model_link'] ?? null)) {
            $method = (string)($ad['phone_model_link']['method'] ?? '');
        }
        $existing = trim((string)($ad['phone_model_id'] ?? ''));
        $row = [
            'id' => $id,
            'title' => trim((string)($ad['title'] ?? '')),
            'result' => $match['status'],
            'model_id' => $match['model_id'],
            'variant_id' => $match['variant_id'],
            'storage' => $match['storage'],
            'reason' => $match['reason'],
        ];

        $keep = $ad;
        if (!$force && $method === 'manual') {
            $summary['skipped_manual']++;
            $row['result'] = 'skipped_manual';
        } elseif (!$force && $method === 'seller' && $existing !== '') {
            $summary['skipped_seller']++;
            $row['result'] = 'skipped_seller';
        } elseif ($match['status'] === 'skip') {
            $summary['skipped_not_phone']++;
        } elseif ($match['status'] === 'ambiguous') {
            $summary['ambiguous']++;
        } elseif ($match['status'] !== 'linked') {
            $summary['unmatched']++;
        } elseif (
            $existing === (string)$match['model_id']
            && (string)($ad['phone_variant_id'] ?? '') === (string)($match['variant_id'] ?? '')
            && (string)($ad['phone_storage_norm'] ?? '') === (string)($match['storage'] ?? '')
        ) {
            $summary['already']++;
            $row['result'] = 'already';
        } elseif ($existing !== '' && $existing !== (string)$match['model_id'] && !$force) {
            $summary['conflict']++;
            $row['result'] = 'conflict';
            $row['existing'] = $existing;
        } else {
            $summary['linked']++;
            $row['result'] = 'linked';
            if ($apply) {
                $keep['phone_model_id'] = $match['model_id'];
                $keep['phone_variant_id'] = $match['variant_id'];
                $keep['phone_storage_norm'] = $match['storage'];
                $keep['phone_model_link'] = [
                    'method' => 'migration',
                    'confidence' => 'exact',
                    'at' => date('Y-m-d H:i:s'),
                    'model_id' => $match['model_id'],
                    'variant_id' => $match['variant_id'],
                    'alias' => $match['alias'],
                ];
            }
        }
        if (count($summary['rows']) < 80) {
            $summary['rows'][] = $row;
        }
        $next[] = $keep;
    }
    return ['ads' => $next, 'summary' => $summary];
}

/** @param array<string,mixed> $query
 *  @param array<string,list<array<string,mixed>>> $offersByModel
 *  @return array<string,mixed>
 */
function phoneCatalogSanitizeIndexQuery(array $query, array $offersByModel): array
{
    $facets = phoneCatalogIndexFacets($offersByModel);
    $brands = [];
    $wanted = $query['brand'] ?? [];
    if (!is_array($wanted)) {
        $wanted = $wanted === '' || $wanted === null ? [] : explode(',', (string)$wanted);
    }
    foreach ($wanted as $brand) {
        $brand = trim((string)$brand);
        if (in_array($brand, $facets['brands'], true) && !in_array($brand, $brands, true)) {
            $brands[] = $brand;
        }
    }
    $band = trim((string)($query['price_band'] ?? ''));
    if (!in_array($band, ['lt100', '100-300', '300-600', 'gt600'], true) || !$facets['price']) {
        $band = '';
    }
    $condition = trim((string)($query['condition'] ?? ''));
    if (!in_array($condition, $facets['conditions'], true)) {
        $condition = '';
    }
    $batteryRaw = trim((string)($query['min_battery'] ?? ''));
    $battery = in_array($batteryRaw, ['80', '85', '90', '95'], true) ? (int)$batteryRaw : 0;
    if (!$facets['battery']) {
        $battery = 0;
    }
    $storage = phoneCatalogNormalizeStorage((string)($query['storage'] ?? ''));
    if ($storage === '' || !in_array($storage, $facets['storages'], true)) {
        $storage = '';
    }
    $sort = trim((string)($query['sort'] ?? 'ads'));
    if (!in_array($sort, ['ads', 'price_asc', 'name'], true)) {
        $sort = 'ads';
    }
    $q = trim((string)preg_replace('/[^\p{L}\p{N} .+\/-]/u', '', (string)($query['q'] ?? '')) ?? '');
    $q = trim(mb_substr($q, 0, 80));
    $page = max(1, (int)($query['page'] ?? 1));
    return [
        'q' => $q,
        'brands' => $brands,
        'price_band' => $band,
        'condition' => $condition,
        'min_battery' => $battery,
        'storage' => $storage,
        // Podrazumevano: samo modeli sa aktivnim oglasima. with_ads=0 prikazuje sve.
        'with_ads' => (string)($query['with_ads'] ?? '1') !== '0',
        'sort' => $sort,
        'page' => $page,
        'facets' => $facets,
    ];
}

/**
 * Query string parametri za /katalog (bez praznih), za linkove filtera/paginacije.
 *
 * @param array<string,mixed> $filters
 * @return array<string,mixed>
 */
function phoneCatalogIndexQueryParams(array $filters, ?int $page = null): array
{
    $params = [];
    $q = trim((string)($filters['q'] ?? ''));
    if ($q !== '') {
        $params['q'] = $q;
    }
    $brands = $filters['brands'] ?? [];
    if (is_array($brands) && $brands !== []) {
        $params['brand'] = array_values($brands);
    }
    foreach (['price_band', 'condition', 'storage', 'sort'] as $key) {
        $value = trim((string)($filters[$key] ?? ''));
        if ($value === '' || ($key === 'sort' && $value === 'ads')) {
            continue;
        }
        $params[$key] = $value;
    }
    $minBattery = (int)($filters['min_battery'] ?? 0);
    if ($minBattery > 0) {
        $params['min_battery'] = $minBattery;
    }
    if (array_key_exists('with_ads', $filters) && empty($filters['with_ads'])) {
        $params['with_ads'] = 0;
    }
    $pageNum = $page ?? (int)($filters['page'] ?? 1);
    if ($pageNum > 1) {
        $params['page'] = $pageNum;
    }
    return $params;
}

/** @param array<string,list<array<string,mixed>>> $offersByModel
 *  @return array{brands:list<string>,conditions:list<string>,storages:list<string>,battery:bool,price:bool}
 */
function phoneCatalogIndexFacets(array $offersByModel): array
{
    $brands = [];
    $conditions = [];
    $storages = [];
    $battery = false;
    $price = false;
    foreach (phoneCatalogPhoneModels() as $model) {
        if (!in_array($model['brand'], $brands, true)) {
            $brands[] = $model['brand'];
        }
        foreach ($model['variants'] as $variant) {
            if (!in_array($variant['storage'], $storages, true)) {
                $storages[] = $variant['storage'];
            }
        }
        foreach (phoneCatalogPhoneOffersOnly($offersByModel[$model['id']] ?? []) as $ad) {
            $condition = trim((string)($ad['condition_state'] ?? ''));
            if ($condition !== '' && !in_array($condition, $conditions, true)) {
                $conditions[] = $condition;
            }
            $storage = phoneCatalogAdStorage($ad);
            if ($storage !== '' && !in_array($storage, $storages, true)) {
                $storages[] = $storage;
            }
            if (phoneCatalogBattery($ad) !== null) {
                $battery = true;
            }
            if (function_exists('isAdPriceOpen') && !isAdPriceOpen($ad)) {
                $price = true;
            }
        }
    }
    $rank = ['64GB' => 64, '128GB' => 128, '256GB' => 256, '512GB' => 512, '1TB' => 1024, '32GB' => 32];
    usort($storages, static function (string $a, string $b) use ($rank): int {
        return ($rank[$a] ?? 9999) <=> ($rank[$b] ?? 9999);
    });
    sort($conditions, SORT_STRING);
    return [
        'brands' => $brands,
        'conditions' => $conditions,
        'storages' => $storages,
        'battery' => $battery,
        'price' => $price,
    ];
}

function phoneCatalogPriceInBand(float $eur, string $band): bool
{
    return match ($band) {
        'lt100' => $eur < 100,
        '100-300' => $eur >= 100 && $eur <= 300,
        '300-600' => $eur >= 300 && $eur <= 600,
        'gt600' => $eur >= 600,
        default => true,
    };
}

/** @param array<string,mixed> $filters
 *  @param array<string,list<array<string,mixed>>> $offersByModel
 *  @return list<array<string,mixed>>
 */
function phoneCatalogFilterModels(array $filters, array $offersByModel): array
{
    $q = phoneCatalogFold((string)($filters['q'] ?? ''));
    $out = [];
    foreach (phoneCatalogPhoneModels() as $model) {
        $offers = phoneCatalogPhoneOffersOnly($offersByModel[$model['id']] ?? []);
        $stats = phoneCatalogPriceStats($offers);
        if (!empty($filters['with_ads']) && $stats['active'] < 1) {
            continue;
        }
        $brands = $filters['brands'] ?? [];
        if (is_array($brands) && $brands !== [] && !in_array($model['brand'], $brands, true)) {
            continue;
        }
        if ($q !== '') {
            $blob = phoneCatalogFold($model['brand'] . ' ' . $model['name'] . ' ' . $model['official_name']);
            if (!str_contains($blob, $q)) {
                continue;
            }
        }
        $band = (string)($filters['price_band'] ?? '');
        if ($band !== '') {
            $hit = false;
            foreach ($stats['prices'] as $eur) {
                if (phoneCatalogPriceInBand((float)$eur, $band)) {
                    $hit = true;
                    break;
                }
            }
            if (!$hit) {
                continue;
            }
        }
        $condition = (string)($filters['condition'] ?? '');
        if ($condition !== '') {
            $hit = false;
            foreach ($offers as $ad) {
                if ((string)($ad['condition_state'] ?? '') === $condition) {
                    $hit = true;
                    break;
                }
            }
            if (!$hit) {
                continue;
            }
        }
        $minBattery = (int)($filters['min_battery'] ?? 0);
        if ($minBattery > 0) {
            $hit = false;
            foreach ($offers as $ad) {
                $battery = phoneCatalogBattery($ad);
                if ($battery !== null && $battery >= $minBattery) {
                    $hit = true;
                    break;
                }
            }
            if (!$hit) {
                continue;
            }
        }
        $storage = (string)($filters['storage'] ?? '');
        if ($storage !== '') {
            $hit = false;
            foreach ($model['variants'] as $variant) {
                if ($variant['storage'] === $storage) {
                    $hit = true;
                    break;
                }
            }
            if (!$hit) {
                foreach ($offers as $ad) {
                    if (phoneCatalogAdStorage($ad) === $storage) {
                        $hit = true;
                        break;
                    }
                }
            }
            if (!$hit) {
                continue;
            }
        }
        $model['_offers'] = $offers;
        $model['_stats'] = $stats;
        $out[] = $model;
    }

    $sort = (string)($filters['sort'] ?? 'ads');
    usort($out, static function (array $a, array $b) use ($sort): int {
        if ($sort === 'name') {
            return strcmp($a['brand'] . ' ' . $a['name'], $b['brand'] . ' ' . $b['name']);
        }
        if ($sort === 'price_asc') {
            $ap = $a['_stats']['min'];
            $bp = $b['_stats']['min'];
            if ($ap === null && $bp !== null) {
                return 1;
            }
            if ($ap !== null && $bp === null) {
                return -1;
            }
            if ($ap !== null && $bp !== null && $ap !== $bp) {
                return $ap <=> $bp;
            }
        }
        $count = ($b['_stats']['active'] <=> $a['_stats']['active']);
        if ($count !== 0) {
            return $count;
        }
        return strcmp($a['brand'] . ' ' . $a['name'], $b['brand'] . ' ' . $b['name']);
    });
    return $out;
}

function phoneCatalogIndexFiltersActive(array $filters): bool
{
    return trim((string)($filters['q'] ?? '')) !== ''
        || ($filters['brands'] ?? []) !== []
        || (string)($filters['price_band'] ?? '') !== ''
        || (string)($filters['condition'] ?? '') !== ''
        || (int)($filters['min_battery'] ?? 0) > 0
        || (string)($filters['storage'] ?? '') !== ''
        || (array_key_exists('with_ads', $filters) && empty($filters['with_ads']))
        || (string)($filters['sort'] ?? 'ads') !== 'ads'
        || (int)($filters['page'] ?? 1) > 1;
}

/** @param list<array<string,mixed>> $offers
 *  @return array<string,mixed>
 */
function phoneCatalogModelFacets(array $offers): array
{
    $storage = [];
    $condition = [];
    $cities = [];
    $sim = [];
    $battery = false;
    $warranty = false;
    foreach ($offers as $ad) {
        $value = phoneCatalogAdStorage($ad);
        if ($value !== '' && !isset($storage[$value])) {
            $storage[$value] = true;
        }
        $state = trim((string)($ad['condition_state'] ?? ''));
        if ($state !== '' && !isset($condition[$state])) {
            $condition[$state] = true;
        }
        $city = trim((string)($ad['location'] ?? ''));
        if ($city !== '' && !isset($cities[$city])) {
            $cities[$city] = true;
        }
        $simStatus = trim((string)($ad['sim_status'] ?? ''));
        if ($simStatus !== '' && !isset($sim[$simStatus])) {
            $sim[$simStatus] = true;
        }
        if (phoneCatalogBattery($ad) !== null) {
            $battery = true;
        }
        if (phoneCatalogWarrantyKnown($ad) !== null) {
            $warranty = true;
        }
    }
    return [
        'storages' => array_keys($storage),
        'conditions' => array_keys($condition),
        'cities' => array_keys($cities),
        'sims' => array_keys($sim),
        'battery' => $battery,
        'warranty' => $warranty,
    ];
}

/** @param list<array<string,mixed>> $offers
 *  @return list<array<string,mixed>>
 */
function phoneCatalogFilterOffers(array $offers, array $query, array $facets): array
{
    $storage = phoneCatalogNormalizeStorage((string)($query['storage'] ?? ''));
    if ($storage !== '' && !in_array($storage, $facets['storages'], true)) {
        $storage = '';
    }
    $condition = trim((string)($query['condition'] ?? ''));
    if (!in_array($condition, $facets['conditions'], true)) {
        $condition = '';
    }
    $city = trim((string)($query['grad'] ?? ''));
    if (!in_array($city, $facets['cities'], true)) {
        $city = '';
    }
    $sim = trim((string)($query['sim'] ?? ''));
    if (!in_array($sim, $facets['sims'], true)) {
        $sim = '';
    }
    $battery = in_array((string)($query['min_battery'] ?? ''), ['80', '85', '90', '95'], true) ? (int)$query['min_battery'] : 0;
    if (!$facets['battery']) {
        $battery = 0;
    }
    $warranty = trim((string)($query['garancija'] ?? ''));
    if (!$facets['warranty'] || !in_array($warranty, ['1', '0'], true)) {
        $warranty = '';
    }
    $filtered = [];
    foreach ($offers as $ad) {
        if ($storage !== '' && phoneCatalogAdStorage($ad) !== $storage) {
            continue;
        }
        if ($condition !== '' && (string)($ad['condition_state'] ?? '') !== $condition) {
            continue;
        }
        if ($city !== '' && trim((string)($ad['location'] ?? '')) !== $city) {
            continue;
        }
        if ($sim !== '' && trim((string)($ad['sim_status'] ?? '')) !== $sim) {
            continue;
        }
        if ($battery > 0) {
            $value = phoneCatalogBattery($ad);
            if ($value === null || $value < $battery) {
                continue;
            }
        }
        if ($warranty !== '') {
            $known = phoneCatalogWarrantyKnown($ad);
            if ($known === null || ($warranty === '1') !== $known) {
                continue;
            }
        }
        $filtered[] = $ad;
    }
    return $filtered;
}

function phoneCatalogOfferFiltersActive(array $query, array $facets): bool
{
    $storage = phoneCatalogNormalizeStorage((string)($query['storage'] ?? ''));
    $condition = trim((string)($query['condition'] ?? ''));
    $city = trim((string)($query['grad'] ?? ''));
    $sim = trim((string)($query['sim'] ?? ''));
    $battery = (int)($query['min_battery'] ?? 0);
    $warranty = trim((string)($query['garancija'] ?? ''));
    return ($storage !== '' && in_array($storage, $facets['storages'], true))
        || ($condition !== '' && in_array($condition, $facets['conditions'], true))
        || ($city !== '' && in_array($city, $facets['cities'], true))
        || ($sim !== '' && in_array($sim, $facets['sims'], true))
        || ($battery > 0 && !empty($facets['battery']))
        || (($warranty === '1' || $warranty === '0') && !empty($facets['warranty']));
}

/** @return array<string,mixed> */
function phoneCatalogPublicOffer(array $ad): array
{
    $open = function_exists('isAdPriceOpen') ? isAdPriceOpen($ad) : ((float)($ad['price'] ?? 0) <= 0);
    $battery = phoneCatalogBattery($ad);
    $warranty = phoneCatalogWarrantyKnown($ad);
    $image = function_exists('adPrimaryListingThumb') ? (string)adPrimaryListingThumb($ad) : '';
    return [
        'id' => (int)($ad['id'] ?? 0),
        'title' => function_exists('adDisplayTitle') ? adDisplayTitle($ad) : trim((string)($ad['title'] ?? '')),
        'href' => function_exists('adUrl') ? adUrl($ad) : '/oglas/' . (int)($ad['id'] ?? 0),
        'image' => $image,
        'price_label' => $open ? 'Po dogovoru' : (function_exists('formatAdPrice') ? formatAdPrice($ad) : phoneCatalogFormatEur((float)($ad['price'] ?? 0))),
        'price_open' => $open,
        'condition' => trim((string)($ad['condition_state'] ?? '')),
        'battery' => $battery,
        'warranty' => $warranty,
        'city' => trim((string)($ad['location'] ?? '')),
        'storage' => phoneCatalogAdStorage($ad),
        'sim' => trim((string)($ad['sim_status'] ?? '')),
        'shop' => trim((string)($ad['shop_name'] ?? '')),
    ];
}

function phoneCatalogIndexMeta(): array
{
    $name = function_exists('seoSiteName') ? seoSiteName() : 'KupiTelefon';
    $count = count(phoneCatalogModels());
    return [
        'title' => 'Katalog telefona — ' . $name,
        'description' => 'Katalog od ' . $count . ' modela telefona na ' . $name . '. Broj oglasa i raspon cena računaju se iz aktivnih oglasa. Specifikacije su unete samo kada postoji proveren izvor.',
    ];
}

function phoneCatalogModelMeta(array $model, array $stats, ?array $priceSummary = null): array
{
    $name = function_exists('seoSiteName') ? seoSiteName() : 'KupiTelefon';
    $label = $model['brand'] . ' ' . $model['name'];
    $active = (int)($stats['active'] ?? 0);
    $fixed = (int)($stats['fixed'] ?? 0);
    $activeLabel = $active === 1 ? '1 aktivan oglas' : ($active . ' aktivnih oglasa');

    if ($active < 1) {
        $description = $label . ' u katalogu ' . $name . ': specifikacije i praćenje cena čim stignu novi oglasi.';
    } elseif ($fixed > 0) {
        $range = (float)$stats['min'] === (float)$stats['max']
            ? phoneCatalogFormatEur((float)$stats['min'])
            : (phoneCatalogFormatEur((float)$stats['min']) . ' – ' . phoneCatalogFormatEur((float)$stats['max']));
        if ($priceSummary !== null && !empty($priceSummary['now'])) {
            $trend = (int)($priceSummary['pct'] ?? 0);
            $trendPart = $trend === 0 ? '' : (' (' . ($trend > 0 ? '+' : '−') . abs($trend) . '% za ' . (int)$priceSummary['months_back'] . ' mes.)');
            $description = $label . ' cena u Srbiji: medijana ' . phoneCatalogFormatEur((float)$priceSummary['now'])
                . $trendPart . ', raspon ' . $range . '. ' . $activeLabel . ' i specifikacije.';
        } else {
            $description = $label . ' cena u Srbiji: ' . $activeLabel . ' od ' . $range
                . '. Uporedi ponude, cene i specifikacije na ' . $name . '.';
        }
    } else {
        $description = $label . ' oglasi u Srbiji: ' . $activeLabel . ' po dogovoru i specifikacije na ' . $name . '.';
    }

    $isPhone = !function_exists('phoneCatalogModelIsPhone') || phoneCatalogModelIsPhone($model);
    if ($isPhone && $fixed > 0) {
        $title = $label . ' cena (polovan i nov) – oglasi | ' . $name;
        if (mb_strlen($title, 'UTF-8') > 68) {
            $title = $label . ' cena i oglasi | ' . $name;
        }
    } else {
        $title = $label . ' – specifikacije i oglasi | ' . $name;
    }

    return [
        'title' => $title,
        'description' => function_exists('seoTruncate') ? seoTruncate($description, 158) : $description,
    ];
}

/**
 * Pronalazi srodne modele (isti brend i modeli sa aktivnim oglasima) za interno SEO linkovanje.
 *
 * @param array<string,mixed> $model
 * @param array<string,list<array<string,mixed>>> $offersByModel
 * @return list<array{model:array<string,mixed>,stats:array<string,mixed>}>
 */
function phoneCatalogRelatedModels(array $model, array $offersByModel, int $limit = 6): array
{
    $currentId = (string)($model['id'] ?? '');
    $currentBrand = strtolower(trim((string)($model['brand'] ?? '')));
    $currentStats = phoneCatalogPriceStats($offersByModel[$currentId] ?? []);
    $currentMedian = $currentStats['median'] ?? null;
    $candidates = [];

    foreach (phoneCatalogModels() as $other) {
        $otherId = (string)($other['id'] ?? '');
        if ($otherId === '' || $otherId === $currentId) {
            continue;
        }
        if (function_exists('phoneCatalogModelIsPhone') && !phoneCatalogModelIsPhone($other)) {
            continue;
        }
        $otherOffers = $offersByModel[$otherId] ?? [];
        $otherStats = phoneCatalogPriceStats($otherOffers);
        $sameBrand = strtolower(trim((string)($other['brand'] ?? ''))) === $currentBrand;
        if (!$sameBrand && (int)$otherStats['active'] < 1) {
            continue;
        }
        $score = 0;
        if ($sameBrand) {
            $score += 1000;
        }
        if ((int)$otherStats['active'] > 0) {
            $score += 300 + min(200, (int)$otherStats['active'] * 10);
        }
        if ($currentMedian !== null && $otherStats['median'] !== null) {
            $diff = abs((float)$otherStats['median'] - (float)$currentMedian);
            $score += max(0, 150 - (int)round($diff / 4));
        }
        $candidates[] = [
            'model' => $other,
            'stats' => $otherStats,
            'score' => $score,
        ];
    }

    usort($candidates, static function (array $a, array $b): int {
        return ($b['score'] <=> $a['score']) ?: strcmp((string)$a['model']['name'], (string)$b['model']['name']);
    });

    $out = [];
    foreach (array_slice($candidates, 0, $limit) as $item) {
        $out[] = ['model' => $item['model'], 'stats' => $item['stats']];
    }
    return $out;
}

/** @return list<array<string,mixed>> */
function phoneCatalogSourcesForModel(array $model): array
{
    $bundle = phoneCatalogBundle();
    $out = [];
    foreach ($model['source_ids'] as $sourceId) {
        if (isset($bundle['sources'][$sourceId])) {
            $out[] = $bundle['sources'][$sourceId];
        }
    }
    return $out;
}

/**
 * Učitaj sirovi katalog iz skladišta ili seeda.
 *
 * @return array<string,mixed>
 */
function phoneCatalogLoadRawDocument(): array
{
    if (function_exists('readJsonFile')) {
        $stored = readJsonFile(phoneCatalogStoreFilename());
        if (is_array($stored) && isset($stored['models']) && is_array($stored['models']) && $stored['models'] !== []) {
            return $stored;
        }
    }
    $decoded = json_decode((string)file_get_contents(phoneCatalogSeedPath()), true);
    return is_array($decoded) ? $decoded : ['version' => 1, 'coverage_note' => '', 'sources' => [], 'models' => []];
}

/**
 * @param array<string,mixed> $bundle normalizovan bundle (ok=true)
 * @return array<string,mixed>
 */
function phoneCatalogExportDocument(array $bundle): array
{
    return [
        'version' => 1,
        'coverage_note' => (string)($bundle['coverage_note'] ?? ''),
        'sources' => array_values($bundle['sources'] ?? []),
        'models' => array_map(static function (array $model): array {
            $row = [
                'id' => $model['id'],
                'brand' => $model['brand'],
                'brand_slug' => $model['brand_slug'],
                'name' => $model['name'],
                'official_name' => $model['official_name'],
                'slug' => $model['slug'],
                'source_ids' => $model['source_ids'],
                'aliases' => array_map(
                    static fn(array $tokens): string => implode(' ', $tokens),
                    $model['aliases']
                ),
                'colors' => $model['colors'],
                'variants' => array_values($model['variants']),
                'highlights' => $model['highlights'],
                'specs' => $model['specs'],
                'image' => null,
            ];
            $deviceType = strtolower(trim((string)($model['device_type'] ?? '')));
            if (in_array($deviceType, ['phone', 'watch'], true)) {
                $row['device_type'] = $deviceType;
            }
            return $row;
        }, array_values($bundle['models'] ?? [])),
    ];
}

/** @param array<string,mixed> $bundle normalizovan bundle (ok=true) */
function phoneCatalogWriteBundle(array $bundle): void
{
    if (empty($bundle['ok'])) {
        throw new InvalidArgumentException('Neispravan katalog bundle.');
    }
    writeJsonFile(phoneCatalogStoreFilename(), phoneCatalogExportDocument($bundle));
    phoneCatalogResetCache();
}

function phoneCatalogSiteSourceId(): string
{
    return 'site-ads';
}

/**
 * Izvor identiteta za stub modele nastale iz oglasa na sajtu.
 *
 * @return array<string,mixed>
 */
function phoneCatalogSiteSource(): array
{
    $base = function_exists('appBaseUrl') ? rtrim(appBaseUrl(), '/') : 'https://kupitelefon.rs';
    if (!str_starts_with($base, 'https://')) {
        $base = 'https://kupitelefon.rs';
    }
    return [
        'id' => phoneCatalogSiteSourceId(),
        'kind' => 'public',
        'publisher' => 'KupiTelefon',
        'title' => 'Identitet modela iz oglasa na sajtu',
        'url' => $base . '/katalog',
        'retrieved_at' => gmdate('Y-m-d'),
        'note' => 'Stub kreiran iz brand/model polja oglasa. Specifikacije nisu popunjene i ne smeju se pogađati.',
    ];
}

/**
 * Mapiranje naziva brenda → brand_slug.
 *
 * @return array<string,string> folded brand => slug
 */
function phoneCatalogBrandSlugMap(): array
{
    $map = [
        'apple' => 'apple',
        'samsung' => 'samsung',
        'xiaomi' => 'xiaomi',
        'huawei' => 'huawei',
        'google' => 'google',
        'motorola' => 'motorola',
        'nokia' => 'nokia',
        'oneplus' => 'oneplus',
        'honor' => 'honor',
        'oppo' => 'oppo',
        'realme' => 'realme',
        'vivo' => 'vivo',
        'asus' => 'asus',
        'sony' => 'sony',
        'lg' => 'lg',
        'zte' => 'zte',
        'meizu' => 'meizu',
        'lenovo' => 'lenovo',
        'htc' => 'htc',
        'blackberry' => 'blackberry',
        'infinix' => 'infinix',
        'tecno' => 'tecno',
        'nothing' => 'nothing',
    ];
    return $map;
}

function phoneCatalogBrandSlugFromName(string $brand): string
{
    $folded = phoneCatalogFold($brand);
    if ($folded === '' || $folded === 'ostalo') {
        return '';
    }
    $map = phoneCatalogBrandSlugMap();
    if (isset($map[$folded])) {
        return $map[$folded];
    }
    if (function_exists('slugifyTitle')) {
        return slugifyTitle($brand);
    }
    $slug = preg_replace('/[^a-z0-9]+/u', '-', mb_strtolower(trim($brand))) ?? '';
    return trim($slug, '-');
}

/** „Samsung Galaxy S23“ sa markom Samsung → „Galaxy S23“. */
function phoneCatalogModelNameWithoutBrand(string $brand, string $label): string
{
    $label = trim(preg_replace('/\s+/u', ' ', $label) ?? $label);
    $brand = trim($brand);
    if ($brand !== '' && preg_match('/^' . preg_quote($brand, '/') . '\s+/iu', $label) === 1) {
        $label = trim((string)preg_replace('/^' . preg_quote($brand, '/') . '\s+/iu', '', $label));
    }
    return $label !== '' ? $label : $brand;
}

function phoneCatalogModelSlugFromName(string $name): string
{
    // „Pro+“ ≠ „Pro“: plus mora ostati u slugu da se putanje ne sudare.
    $name = preg_replace('/\+/', ' plus ', $name) ?? $name;
    if (function_exists('slugifyTitle')) {
        return slugifyTitle($name);
    }
    $slug = preg_replace('/[^a-z0-9]+/u', '-', mb_strtolower(trim($name))) ?? '';
    return trim($slug, '-');
}

/**
 * Jedinstveni brand+model parovi sa sajta (telefon oglasi).
 *
 * @param list<array<string,mixed>>|null $ads
 * @return list<array{
 *   key:string,brand:string,model:string,brand_slug:string,name:string,slug:string,
 *   proposed_id:string,ad_count:int,offer_count:int,status:string,model_id:?string,
 *   has_specs:bool,reason:string
 * }>
 */
function phoneCatalogCollectAdModelGroups(?array $ads = null): array
{
    if ($ads === null) {
        $ads = function_exists('getAllAds') ? getAllAds() : [];
    }
    $groups = [];
    foreach ($ads as $ad) {
        if (!is_array($ad) || !phoneCatalogAdIsCatalogEligible($ad)) {
            continue;
        }
        $brand = trim((string)($ad['brand'] ?? ''));
        $model = trim((string)($ad['model'] ?? ''));
        if ($brand === '' || $model === '') {
            continue;
        }
        if (phoneCatalogFold($brand) === 'ostalo') {
            continue;
        }
        $device = strtolower(trim((string)($ad['device_type'] ?? '')));
        if ($device === '' || !in_array($device, ['phone', 'watch'], true)) {
            $device = 'phone';
        }
        $key = phoneCatalogFold($brand) . '|' . phoneCatalogFold($model);
        if (!isset($groups[$key])) {
            $name = phoneCatalogModelNameWithoutBrand($brand, $model);
            if (function_exists('phoneCatalogCleanModelName')) {
                $name = phoneCatalogCleanModelName($brand, $model) ?? $name;
            }
            $name = trim($name) !== '' ? trim($name) : $model;
            $brandSlug = phoneCatalogBrandSlugFromName($brand);
            $slug = phoneCatalogModelSlugFromName($name);
            $groups[$key] = [
                'key' => $key,
                'brand' => $brand,
                'model' => $model,
                'brand_slug' => $brandSlug,
                'name' => $name,
                'slug' => $slug,
                'proposed_id' => $brandSlug !== '' && $slug !== '' ? ($brandSlug . '-' . $slug) : '',
                'device_type' => $device,
                'ad_count' => 0,
                'offer_count' => 0,
                'status' => 'unmatched',
                'model_id' => null,
                'has_specs' => false,
                'reason' => '',
            ];
        } elseif ($device === 'watch') {
            $groups[$key]['device_type'] = 'watch';
        }
        $groups[$key]['ad_count']++;
        if (phoneCatalogAdCountsAsOffer($ad)) {
            $groups[$key]['offer_count']++;
        }
    }

    foreach ($groups as &$group) {
        $probe = [
            'brand' => $group['brand'],
            'model' => $group['model'],
            'title' => $group['brand'] . ' ' . $group['model'],
            'ad_type' => 'telefon',
            'device_type' => (string)($group['device_type'] ?? 'phone'),
            'category_group' => 'phones',
        ];
        $match = phoneCatalogMatchAd($probe);
        $group['status'] = (string)($match['status'] ?? 'unmatched');
        $group['reason'] = (string)($match['reason'] ?? '');
        $group['model_id'] = isset($match['model_id']) ? (string)$match['model_id'] : null;
        if ($group['model_id']) {
            $catalogModel = phoneCatalogModel($group['model_id']);
            $group['has_specs'] = is_array($catalogModel) && ($catalogModel['specs'] ?? []) !== [];
        }
    }
    unset($group);

    $list = array_values($groups);
    usort($list, static function (array $a, array $b): int {
        $offer = ((int)$b['offer_count']) <=> ((int)$a['offer_count']);
        if ($offer !== 0) {
            return $offer;
        }
        $adsCmp = ((int)$b['ad_count']) <=> ((int)$a['ad_count']);
        if ($adsCmp !== 0) {
            return $adsCmp;
        }
        $brand = strcmp((string)$a['brand'], (string)$b['brand']);
        if ($brand !== 0) {
            return $brand;
        }
        return strcmp((string)$a['model'], (string)$b['model']);
    });
    return $list;
}

/**
 * @param list<array<string,mixed>> $groups
 * @return array{total:int,linked:int,unmatched:int,ambiguous:int,linked_without_specs:int,missing:list<array<string,mixed>>}
 */
function phoneCatalogAdModelGapSummary(array $groups): array
{
    $summary = [
        'total' => count($groups),
        'linked' => 0,
        'unmatched' => 0,
        'ambiguous' => 0,
        'linked_without_specs' => 0,
        'missing' => [],
    ];
    foreach ($groups as $group) {
        $status = (string)($group['status'] ?? '');
        if ($status === 'linked') {
            $summary['linked']++;
            if (empty($group['has_specs'])) {
                $summary['linked_without_specs']++;
            }
            continue;
        }
        if ($status === 'ambiguous') {
            $summary['ambiguous']++;
            $summary['missing'][] = $group;
            continue;
        }
        if ($status === 'unmatched') {
            $summary['unmatched']++;
            $summary['missing'][] = $group;
        }
    }
    return $summary;
}

/**
 * Dodaj stub modele iz oglasa u katalog (identitet, bez spekova).
 *
 * @param list<string> $keys fold ključevi brand|model; prazno = svi missing
 * @return array{ok:bool,error?:string,summary:array<string,int|list<string>>,linked?:array<string,int>}
 */
function phoneCatalogAddModelsFromAds(array $keys = [], bool $apply = false, bool $linkAfter = true): array
{
    $groups = phoneCatalogCollectAdModelGroups();
    $gap = phoneCatalogAdModelGapSummary($groups);
    $wanted = [];
    $junkSkipped = 0;
    foreach ($gap['missing'] as $group) {
        $key = (string)$group['key'];
        if ($keys !== [] && !in_array($key, $keys, true)) {
            continue;
        }
        if ((string)($group['brand_slug'] ?? '') === '' || (string)($group['slug'] ?? '') === '' || (string)($group['proposed_id'] ?? '') === '') {
            continue;
        }
        // Smeće iz oglasa („Telefon“, „128GB“, „Prodajem hitno…“) ne ide u katalog.
        if (function_exists('phoneCatalogModelLooksJunk')
            && phoneCatalogModelLooksJunk((string)$group['brand'], (string)$group['name']) !== null) {
            $junkSkipped++;
            continue;
        }
        $wanted[$key] = $group;
    }

    $summary = [
        'candidates' => count($wanted),
        'added' => 0,
        'skipped_existing' => 0,
        'skipped_invalid' => $junkSkipped,
        'total' => 0,
        'added_ids' => [],
    ];

    if ($wanted === []) {
        return ['ok' => true, 'summary' => $summary];
    }

    $raw = phoneCatalogLoadRawDocument();
    $sources = [];
    foreach (($raw['sources'] ?? []) as $source) {
        if (!is_array($source)) {
            continue;
        }
        $id = trim((string)($source['id'] ?? ''));
        if ($id !== '') {
            $sources[$id] = $source;
        }
    }
    $siteSource = phoneCatalogSiteSource();
    $sources[phoneCatalogSiteSourceId()] = $siteSource;

    $modelsById = [];
    $paths = [];
    foreach (($raw['models'] ?? []) as $model) {
        if (!is_array($model)) {
            continue;
        }
        $id = trim((string)($model['id'] ?? ''));
        if ($id === '') {
            continue;
        }
        $modelsById[$id] = $model;
        $path = trim((string)($model['brand_slug'] ?? '')) . '/' . trim((string)($model['slug'] ?? ''));
        if ($path !== '/') {
            $paths[$path] = $id;
        }
    }

    $addedIds = [];
    foreach ($wanted as $group) {
        $id = (string)$group['proposed_id'];
        $path = (string)$group['brand_slug'] . '/' . (string)$group['slug'];
        if (isset($modelsById[$id]) || isset($paths[$path])) {
            $summary['skipped_existing']++;
            continue;
        }
        $probe = [
            'brand' => $group['brand'],
            'model' => $group['model'],
            'title' => $group['brand'] . ' ' . $group['model'],
            'ad_type' => 'telefon',
            'device_type' => (string)($group['device_type'] ?? 'phone'),
            'category_group' => 'phones',
        ];
        // Ponovo proveri match — možda je već pokriven aliasom pod drugim id.
        $match = phoneCatalogMatchAd($probe);
        if (($match['status'] ?? '') === 'linked') {
            $summary['skipped_existing']++;
            continue;
        }

        $aliases = function_exists('phoneCatalogAliasesFor')
            ? phoneCatalogAliasesFor((string)$group['brand'], (string)$group['name'], (string)$group['model'])
            : array_values(array_unique(array_filter([
                (string)$group['name'],
                (string)$group['model'],
                (string)$group['brand'] . ' ' . (string)$group['name'],
                (string)$group['brand'] . ' ' . (string)$group['model'],
            ])));

        $deviceType = strtolower(trim((string)($group['device_type'] ?? 'phone')));
        if (!in_array($deviceType, ['phone', 'watch'], true)) {
            $deviceType = 'phone';
        }
        $modelsById[$id] = [
            'id' => $id,
            'brand' => (string)$group['brand'],
            'brand_slug' => (string)$group['brand_slug'],
            'name' => (string)$group['name'],
            'official_name' => (string)$group['model'],
            'slug' => (string)$group['slug'],
            'device_type' => $deviceType,
            'source_ids' => [phoneCatalogSiteSourceId()],
            'aliases' => $aliases,
            'colors' => [],
            'variants' => [],
            'highlights' => [],
            'specs' => [],
            'image' => null,
        ];
        $paths[$path] = $id;
        $addedIds[] = $id;
        $summary['added']++;
    }

    $summary['added_ids'] = array_slice($addedIds, 0, 40);
    $document = [
        'version' => 1,
        'coverage_note' => (string)($raw['coverage_note'] ?? ''),
        'sources' => array_values($sources),
        'models' => array_values($modelsById),
    ];
    $summary['total'] = count($document['models']);

    $normalized = phoneCatalogNormalizeBundle($document);
    if (empty($normalized['ok'])) {
        return [
            'ok' => false,
            'error' => implode('; ', $normalized['errors'] ?? ['Neispravan katalog.']),
            'summary' => $summary,
        ];
    }

    if (!$apply) {
        return ['ok' => true, 'summary' => $summary];
    }

    phoneCatalogWriteBundle($normalized);

    $linked = null;
    if ($linkAfter && function_exists('getAllAds') && function_exists('writeJsonFile')) {
        $plan = phoneCatalogPlanLinks(getAllAds(), true, false);
        writeJsonFile('ads.json', $plan['ads']);
        $ls = $plan['summary'] ?? [];
        $linked = [
            'linked' => (int)($ls['linked'] ?? 0),
            'already' => (int)($ls['already'] ?? 0),
            'unmatched' => (int)($ls['unmatched'] ?? 0),
            'ambiguous' => (int)($ls['ambiguous'] ?? 0),
        ];
    }

    return ['ok' => true, 'summary' => $summary, 'linked' => $linked];
}
