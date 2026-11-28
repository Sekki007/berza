<?php

declare(strict_types=1);

/**
 * Čišćenje kataloga telefona.
 *
 *  - smeće: modeli nastali iz loše upisanih oglasa („Telefon“, „Ostalo“,
 *    „128GB“, „Prodajem hitno…“, samo „iPhone“…)
 *  - nekorišćeni: modeli bez ijednog oglasa na sajtu
 *
 * Briše se svaki model bez ijednog povezanog oglasa. Kao smeće se ne
 * označavaju modeli sa proizvođačkim izvorom. Oglasi povezani sa obrisanim modelom ostaju isti; skida im se
 * samo veza (phone_model_*).
 */

/** @return list<string> */
function phoneCatalogJunkWords(): array
{
    return [
        'telefon', 'telefoni', 'mobilni', 'mobilni telefon', 'mobitel', 'smartphone', 'smart phone', 'phone',
        'ostalo', 'drugo', 'razno', 'nepoznato', 'nepoznat', 'model', 'bilo koji', 'svi', 'sve',
        'nov', 'novo', 'nova', 'polovan', 'polovno', 'ispravan', 'neispravan', 'test', 'proba',
        'asdf', 'qwerty', 'xxx', 'aaa', 'nema', 'n/a', 'na', '-', 'x',
    ];
}

/** @return list<string> serije koje same (bez broja) nisu model */
function phoneCatalogBareSeriesWords(): array
{
    return [
        'iphone', 'galaxy', 'redmi', 'note', 'poco', 'mi', 'pixel', 'mate', 'nova', 'honor', 'xperia',
        'moto', 'oneplus', 'reno', 'find', 'realme', 'nokia', 'lumia', 'pro', 'max', 'plus', 'ultra',
        'lite', 'mini', 'samsung', 'xiaomi', 'huawei', 'apple',
    ];
}

/**
 * Da li je brand + naziv očigledno smeće (nije stvaran model telefona).
 */
function phoneCatalogModelLooksJunk(string $brand, string $name): ?string
{
    $folded = phoneCatalogFold($name);
    $brandFolded = phoneCatalogFold($brand);
    if ($folded === '' || mb_strlen($folded) < 2) {
        return 'prazan naziv';
    }
    if ($brandFolded === '' || $brandFolded === 'ostalo') {
        return 'nema marke';
    }
    $withoutBrand = trim(preg_replace('/^' . preg_quote($brandFolded, '/') . '\s*/u', '', $folded) ?? $folded);
    if ($withoutBrand === '') {
        return 'naziv je samo marka';
    }
    if (in_array($withoutBrand, phoneCatalogJunkWords(), true) || in_array($folded, phoneCatalogJunkWords(), true)) {
        return 'opšta reč, nije model';
    }
    if (preg_match('/^\d+\s*(gb|tb|mb)$/u', $withoutBrand) === 1) {
        return 'samo memorija';
    }
    if (preg_match('/\b(prodajem|prodaja|hitno|menjam|zamena|kupujem|kupovina|garancij\w*|kutij\w*|punjac\w*|ispravan|neispravan|ocuvan|odlicn\w*|extra|povoljno|akcija|cena|din|eur|evra|kontakt)\b/u', $withoutBrand) === 1) {
        return 'opis oglasa umesto modela';
    }
    if (preg_match('/\d{6,}|@|https?:|www\./u', $name . ' ' . $withoutBrand) === 1) {
        return 'telefon/link u nazivu';
    }
    $words = preg_split('/\s+/u', $withoutBrand) ?: [];
    if (count($words) > 6 || mb_strlen($withoutBrand) > 40) {
        return 'predugačak naziv';
    }
    if (preg_match('/\d/u', $withoutBrand) !== 1) {
        $bare = phoneCatalogBareSeriesWords();
        $allSeries = true;
        foreach ($words as $word) {
            if (!in_array($word, $bare, true)) {
                $allSeries = false;
                break;
            }
        }
        if ($allSeries) {
            return 'samo serija bez modela';
        }
    }
    if (preg_match('/[a-z0-9]/u', $withoutBrand) !== 1) {
        return 'nema slova ni brojeva';
    }
    return null;
}

/** Reči koje jasno znače da oglas nije telefon (delovi trotineta, kućni aparati, otkup…). */
function phoneCatalogNotPhonePattern(): string
{
    return '/\b(trotinet\w*|elektricn\w* trotinet\w*|kamera|vaga|fen|mis|preciscivac\w*|usisivac\w*|narukvic\w*|strap|tempered|staklo|stiker\w*|guma|gume|airtag|blatobran\w*|osovin\w*|kocion\w*|kocnic\w*|retrovizor|sraf\w*|otkup|o t k u p|kupujem|kupujemo)\b/u';
}

/** Reči sa kraja naziva koje nisu deo modela (stanje, boja, SIM…). */
function phoneCatalogNameStopWords(): array
{
    return [
        'novo', 'nov', 'nova', 'novi', 'polovan', 'polovno', 'polovni', 'vakum', 'original', 'org', 'odlican', 'odlicno', 'ocuvan',
        'akcija', 'garancija', 'fiskalni', 'citaj', 'opis', 'dual', 'sim', 'free', 'e', 'esim', 'nano',
        'crni', 'crna', 'beli', 'bela', 'plavi', 'plava', 'zeleni', 'zelena', 'sivi', 'siva', 'zuti', 'zuta', 'lila',
        'ljubicasti', 'ljubicasta', 'braon', 'roze', 'pink', 'gold', 'zlatni', 'zlatna', 'silver', 'sliver', 'srebrni',
        'grey', 'gray', 'navy', 'olive', 'lime', 'violet', 'lavander', 'lavender', 'lavanda', 'orange', 'blue', 'black',
        'white', 'titanium', 'titanijum', 'mint', 'red', 'crveni', 'crvena', 'green', 'purple', 'yellow', 'natural',
        'desert', 'cream', 'graphite', 'midnight', 'starlight', 'nov', 'no', 'boja', 'komada', 'kom',
    ];
}

/**
 * Napravi čist naziv modela iz prljavog („S25 12/256gb Dual Sim Novo Navy“ → „Galaxy S25“).
 * Vraća null ako to nije telefon ili ne ostane ništa upotrebljivo.
 */
function phoneCatalogCleanModelName(string $brand, string $raw): ?string
{
    $name = phoneCatalogModelNameWithoutBrand($brand, $raw);
    $name = preg_replace('/\[[^\]]*\]\([^)]*\)|https?:\S+|www\.\S+/u', ' ', $name) ?? $name;
    $folded = phoneCatalogFold($name);
    if ($folded === '' || preg_match(phoneCatalogNotPhonePattern(), $folded) === 1) {
        return null;
    }

    // Odseci na prvom mestu gde počinje memorija ili opis: „12/256gb“, „128gb“, „/Novo“, „94%“.
    $cut = mb_strlen($name);
    foreach ([
        '/\d+\s*\/\s*\d+/u',
        '/\b\d+\s*(gb|bg|tb|b)\b/iu',
        '/\s*\/\s*\p{L}/u',
        '/\d+\s*%/u',
        '/\s\(/u',
    ] as $pattern) {
        if (preg_match($pattern, $name, $m, PREG_OFFSET_CAPTURE) === 1) {
            $cut = min($cut, mb_strlen(substr($name, 0, (int)$m[0][1])));
        }
    }
    $name = trim(mb_substr($name, 0, $cut), " \t-/,.");
    // „13T12“ posle odsecanja „12/256“ → „13T“ već je odsečeno; zalepljen broj bez razmaka ostaje kakav jeste.

    $words = preg_split('/\s+/u', $name) ?: [];
    $stop = array_flip(phoneCatalogNameStopWords());
    while ($words !== [] && isset($stop[phoneCatalogFold((string)end($words))])) {
        array_pop($words);
    }
    $words = array_values(array_filter($words, static fn($w): bool => trim((string)$w) !== ''));
    if ($words === []) {
        return null;
    }

    $nice = [];
    $upper = ['fe' => 'FE', '5g' => '5G', '4g' => '4G', 'se' => 'SE', 'xr' => 'XR', 'xs' => 'XS', 'lte' => 'LTE'];
    $title = ['pro', 'max', 'plus', 'mini', 'ultra', 'air', 'lite', 'edge', 'neo', 'prime', 'note', 'galaxy', 'redmi', 'poco', 'pixel', 'mate', 'nova', 'magic', 'classic'];
    foreach ($words as $word) {
        $low = mb_strtolower($word);
        if ($low === 'iphone') {
            $nice[] = 'iPhone';
        } elseif (isset($upper[$low])) {
            $nice[] = $upper[$low];
        } elseif (in_array($low, $title, true)) {
            $nice[] = mb_strtoupper(mb_substr($low, 0, 1)) . mb_substr($low, 1);
        } elseif (preg_match('/^\d+(mm|mah|w|hz)$/u', $low) === 1) {
            $nice[] = $low;
        } elseif (preg_match('/^[a-z]{1,2}\d+[a-z]{0,2}$/u', $low) === 1 || preg_match('/^\d+[a-z]{1,2}$/u', $low) === 1) {
            $nice[] = mb_strtoupper($low); // a36 → A36, 13t → 13T, 6a → 6A
        } else {
            $nice[] = $word;
        }
    }
    $name = implode(' ', $nice);
    $name = str_replace('+', ' Plus', $name);
    $name = trim(preg_replace('/\s+/u', ' ', $name) ?? $name);

    if (phoneCatalogFold($brand) === 'samsung' && preg_match('/^[SAMZFJ]\d/u', $name) === 1) {
        $name = 'Galaxy ' . $name;
    }
    // „17 Pro Max“ kod Apple-a = „iPhone 17 Pro Max“.
    if (phoneCatalogFold($brand) === 'apple' && preg_match('/^(\d|SE\b|XR\b|XS\b|X\b)/u', $name) === 1) {
        $name = 'iPhone ' . $name;
    }
    if (phoneCatalogModelLooksJunk($brand, $name) !== null) {
        return null;
    }
    return $name;
}

/**
 * Ključ za prepoznavanje istog telefona pod različitim imenom:
 * „Apple iPhone 17 Pro Max“, „17 pro max“ i „Iphone 17 Pro Max“ → „17 pro max“.
 */
function phoneCatalogModelKey(string $brand, string $name): string
{
    $key = phoneCatalogFold($name);
    $brandFolded = phoneCatalogFold($brand);
    if ($brandFolded !== '' && str_starts_with($key . ' ', $brandFolded . ' ')) {
        $key = trim(substr($key, strlen($brandFolded)));
    }
    $key = preg_replace('/^(iphone|galaxy)\s+/u', '', $key) ?? $key;
    return trim($key);
}

/** Aliasi za model: pun naziv, bez „Galaxy“, sa markom i prljav naziv iz oglasa. */
function phoneCatalogAliasesFor(string $brand, string $name, string $raw = ''): array
{
    $short = preg_replace('/^galaxy\s+/iu', '', $name) ?? $name;
    $list = [$name, $brand . ' ' . $name, $short, $brand . ' ' . $short];
    $raw = trim($raw);
    if ($raw !== '' && mb_strlen($raw) <= 80) {
        $list[] = $raw;
        $list[] = $brand . ' ' . $raw;
    }
    $out = [];
    foreach ($list as $alias) {
        $folded = phoneCatalogFold((string)$alias);
        if ($folded !== '' && !isset($out[$folded])) {
            $out[$folded] = trim((string)$alias);
        }
    }
    return array_values($out);
}

/**
 * Nađi ili napravi model u sirovom dokumentu i dodaj mu aliase. Vraća id.
 *
 * @param array<string,mixed> $raw
 */
function phoneCatalogEnsureModelInRaw(array &$raw, string $brand, string $name, string $rawModel = '', string $deviceType = 'phone'): ?string
{
    $brandSlug = phoneCatalogBrandSlugFromName($brand);
    $slug = phoneCatalogModelSlugFromName($name);
    if ($brandSlug === '' || $slug === '') {
        return null;
    }
    $aliases = phoneCatalogAliasesFor($brand, $name, $rawModel);
    foreach ($raw['models'] as &$model) {
        if (!is_array($model)) {
            continue;
        }
        $sameBrand = (string)($model['brand_slug'] ?? '') === $brandSlug;
        $samePath = $sameBrand && (string)($model['slug'] ?? '') === $slug;
        $sameKey = $sameBrand && phoneCatalogModelKey((string)($model['brand'] ?? ''), (string)($model['name'] ?? '')) === phoneCatalogModelKey($brand, $name);
        if ($samePath || $sameKey) {
            $existing = (array)($model['aliases'] ?? []);
            $seen = [];
            foreach ($existing as $a) {
                $seen[phoneCatalogFold((string)$a)] = true;
            }
            foreach ($aliases as $a) {
                if (!isset($seen[phoneCatalogFold($a)])) {
                    $existing[] = $a;
                    $seen[phoneCatalogFold($a)] = true;
                }
            }
            $model['aliases'] = array_values($existing);
            $id = (string)$model['id'];
            unset($model);
            return $id;
        }
    }
    unset($model);

    $id = $brandSlug . '-' . $slug;
    foreach ($raw['models'] as $model) {
        if (is_array($model) && (string)($model['id'] ?? '') === $id) {
            $id .= '-' . substr(md5($name), 0, 4);
            break;
        }
    }
    $hasSite = false;
    foreach ((array)($raw['sources'] ?? []) as $source) {
        if (is_array($source) && (string)($source['id'] ?? '') === phoneCatalogSiteSourceId()) {
            $hasSite = true;
        }
    }
    if (!$hasSite) {
        $raw['sources'][] = phoneCatalogSiteSource();
    }
    $raw['models'][] = [
        'id' => $id,
        'brand' => trim($brand),
        'brand_slug' => $brandSlug,
        'name' => $name,
        'official_name' => '',
        'slug' => $slug,
        'device_type' => in_array($deviceType, ['phone', 'watch'], true) ? $deviceType : 'phone',
        'source_ids' => [phoneCatalogSiteSourceId()],
        'aliases' => $aliases,
        'colors' => [],
        'variants' => [],
        'highlights' => [],
        'specs' => [],
        'image' => null,
    ];
    return $id;
}

/**
 * Broj oglasa (svih, ne samo aktivnih) po modelu: veza ili tačno poklapanje.
 *
 * @param list<array<string,mixed>>|null $ads
 * @return array<string,array{all:int,active:int}>
 */
function phoneCatalogAdUsageByModel(?array $ads = null): array
{
    $ads = $ads ?? getAllAds();
    $usage = [];
    foreach ($ads as $ad) {
        if (!is_array($ad)) {
            continue;
        }
        $id = trim((string)($ad['phone_model_id'] ?? ''));
        if ($id === '') {
            $match = phoneCatalogMatchAd($ad);
            $id = ($match['status'] ?? '') === 'linked' ? (string)$match['model_id'] : '';
        }
        if ($id === '') {
            continue;
        }
        $usage[$id] ??= ['all' => 0, 'active' => 0];
        $usage[$id]['all']++;
        if (phoneCatalogAdCountsAsOffer($ad)) {
            $usage[$id]['active']++;
        }
    }
    return $usage;
}

/**
 * Plan ili izvršenje čišćenja.
 *
 * @param bool $removeUnused obriši i modele bez ijednog oglasa
 * @return array{ok:bool,error?:string,junk:list<array<string,mixed>>,unused:list<array<string,mixed>>,removed:int,ads_unlinked:int,total_before:int,total_after:int}
 */
function phoneCatalogCleanup(bool $apply = false, bool $removeUnused = true): array
{
    $bundle = phoneCatalogBundle();
    $report = [
        'ok' => true,
        'junk' => [],
        'fixed' => [],
        'unused' => [],
        'fixed_models' => 0,
        'ads_relinked' => 0,
        'removed' => 0,
        'ads_unlinked' => 0,
        'total_before' => !empty($bundle['ok']) ? count($bundle['models']) : 0,
        'total_after' => 0,
    ];
    if (empty($bundle['ok'])) {
        return array_merge($report, ['ok' => false, 'error' => implode('; ', $bundle['errors'] ?? [])]);
    }

    $usage = phoneCatalogAdUsageByModel();
    $remove = [];

    // Isti telefon pod više imena („iPhone 17 Pro Max“ i „17 pro max 256gb e-sim“): zadrži jedan.
    $groups = [];
    $cleanNames = [];
    foreach ($bundle['models'] as $id => $model) {
        $clean = phoneCatalogCleanModelName((string)$model['brand'], (string)$model['name']);
        if ($clean === null) {
            continue;
        }
        $cleanNames[$id] = $clean;
        $groups[$model['brand_slug'] . '|' . phoneCatalogModelKey((string)$model['brand'], $clean)][] = $id;
    }
    $duplicateOf = [];
    $keepers = [];
    foreach ($groups as $ids) {
        if (count($ids) < 2) {
            continue;
        }
        usort($ids, static function (string $a, string $b) use ($bundle, $usage, $cleanNames): int {
            $score = static function (string $id) use ($bundle, $usage, $cleanNames): array {
                $m = $bundle['models'][$id];
                $siteOnly = $m['source_ids'] === [phoneCatalogSiteSourceId()];
                return [
                    $m['specs'] !== [] ? 1 : 0,
                    $siteOnly ? 0 : 1,
                    phoneCatalogFold((string)$m['name']) === phoneCatalogFold((string)($cleanNames[$id] ?? '')) ? 1 : 0,
                    (int)($usage[$id]['all'] ?? 0),
                    -strlen($id),
                ];
            };
            return $score($b) <=> $score($a);
        });
        $keeper = array_shift($ids);
        $keepers[$keeper] = true;
        foreach ($ids as $dup) {
            $duplicateOf[$dup] = $keeper;
        }
    }

    foreach ($bundle['models'] as $id => $model) {
        $kinds = [];
        foreach ($model['source_ids'] as $sid) {
            $kinds[] = (string)($bundle['sources'][$sid]['kind'] ?? '');
        }
        $curated = in_array('manufacturer', $kinds, true) || in_array('licensed', $kinds, true);
        $used = $usage[$id] ?? ['all' => 0, 'active' => 0];
        $row = [
            'id' => $id,
            'label' => $model['brand'] . ' ' . $model['name'],
            'ads' => $used['all'],
            'active' => $used['active'],
            'reason' => '',
        ];

        $reason = $curated ? null : phoneCatalogModelLooksJunk((string)$model['brand'], (string)$model['name']);
        $fixTo = null;
        if (isset($duplicateOf[$id]) && !$curated) {
            $keeperModel = $bundle['models'][$duplicateOf[$id]];
            $reason = 'duplikat od „' . $keeperModel['brand'] . ' ' . $keeperModel['name'] . '“';
            $fixTo = (string)$keeperModel['name'];
        } elseif ($reason === null && !$curated && isset($cleanNames[$id])
            && $model['source_ids'] === [phoneCatalogSiteSourceId()]
            && phoneCatalogModelSlugFromName($cleanNames[$id]) !== (string)$model['slug']) {
            $reason = 'prljav naziv';
            $fixTo = $cleanNames[$id];
        }
        if ($reason !== null) {
            $row['reason'] = $reason;
            $row['fix_to'] = $fixTo ?? phoneCatalogCleanModelName((string)$model['brand'], (string)$model['name']);
            $row['brand'] = (string)$model['brand'];
            $row['raw_name'] = (string)$model['name'];
            $row['device_type'] = (string)($model['device_type'] ?? '') ?: 'phone';
            if ($row['fix_to'] !== null) {
                $report['fixed'][] = $row;
            } else {
                $report['junk'][] = $row;
            }
            $remove[$id] = true;
            continue;
        }
        if ($removeUnused && $used['all'] === 0 && !isset($keepers[$id])) {
            $row['reason'] = 'nema nijednog oglasa';
            $report['unused'][] = $row;
            $remove[$id] = true;
        }
    }

    $report['total_after'] = $report['total_before'] - count($remove);
    $fixTargets = [];
    foreach ($report['fixed'] as $row) {
        $fixTargets[phoneCatalogBrandSlugFromName((string)$row['brand']) . '/' . phoneCatalogModelSlugFromName((string)$row['fix_to'])] = true;
    }
    foreach ($bundle['models'] as $m) {
        unset($fixTargets[$m['brand_slug'] . '/' . $m['slug']]);
    }
    // Novi čisti modeli koji će nastati (pregled).
    $report['total_after'] += count($fixTargets);
    if (!$apply || $remove === []) {
        return $report;
    }
    if ($report['total_after'] < 1) {
        return array_merge($report, ['ok' => false, 'error' => 'Čišćenje bi obrisalo sve modele; prekinuto.']);
    }

    $raw = phoneCatalogLoadRawDocument();
    $keptModels = [];
    $usedSources = [];
    foreach ((array)($raw['models'] ?? []) as $model) {
        if (!is_array($model) || isset($remove[(string)($model['id'] ?? '')])) {
            continue;
        }
        $keptModels[] = $model;
        foreach ((array)($model['source_ids'] ?? []) as $sid) {
            $usedSources[(string)$sid] = true;
        }
        foreach (['specs', 'highlights', 'variants'] as $key) {
            foreach ((array)($model[$key] ?? []) as $row) {
                if (is_array($row) && isset($row['source_id'])) {
                    $usedSources[(string)$row['source_id']] = true;
                }
            }
        }
    }
    $raw['models'] = $keptModels;
    $fixedIds = [];
    foreach ($report['fixed'] as $row) {
        $before = count($raw['models']);
        $newId = phoneCatalogEnsureModelInRaw($raw, (string)$row['brand'], (string)$row['fix_to'], (string)$row['raw_name'], (string)$row['device_type']);
        if ($newId !== null) {
            $fixedIds[$newId] = true;
            if (count($raw['models']) > $before) {
                $report['fixed_models']++;
            }
            foreach ($raw['models'] as $m) {
                if (is_array($m) && (string)($m['id'] ?? '') === $newId) {
                    foreach ((array)($m['source_ids'] ?? []) as $sid) {
                        $usedSources[(string)$sid] = true;
                    }
                }
            }
        }
    }
    $usedSources[phoneCatalogSiteSourceId()] = true;
    $raw['sources'] = array_values(array_filter(
        (array)($raw['sources'] ?? []),
        static fn($s): bool => is_array($s) && isset($usedSources[(string)($s['id'] ?? '')])
    ));

    $normalized = phoneCatalogNormalizeBundle($raw);
    if (empty($normalized['ok'])) {
        return array_merge($report, ['ok' => false, 'error' => implode('; ', array_slice($normalized['errors'] ?? [], 0, 3))]);
    }
    phoneCatalogWriteBundle($normalized);
    $report['removed'] = count($remove);

    // Skini vezu sa oglasa čiji model je obrisan (ostalo na oglasu ostaje).
    $ads = readJsonFile('ads.json');
    $changed = false;
    foreach ($ads as &$ad) {
        if (!is_array($ad)) {
            continue;
        }
        $current = trim((string)($ad['phone_model_id'] ?? ''));
        $method = is_array($ad['phone_model_link'] ?? null) ? (string)($ad['phone_model_link']['method'] ?? '') : '';
        $wasRemoved = $current !== '' && isset($remove[$current]);
        $unlinked = $current === '' && in_array($method, ['', 'manual', 'cleanup'], true);
        if (!$wasRemoved && !$unlinked) {
            continue;
        }
        $match = phoneCatalogMatchAd($ad);
        if (($match['status'] ?? '') === 'linked' && !isset($remove[(string)$match['model_id']])) {
            $ad['phone_model_id'] = $match['model_id'];
            $ad['phone_variant_id'] = $match['variant_id'];
            $ad['phone_storage_norm'] = $match['storage'] ?? ($ad['phone_storage_norm'] ?? null);
            $ad['phone_model_link'] = [
                'method' => 'auto',
                'confidence' => 'exact',
                'at' => date('Y-m-d H:i:s'),
                'model_id' => $match['model_id'],
                'variant_id' => $match['variant_id'],
                'alias' => $match['alias'],
            ];
            $report['ads_relinked']++;
            $changed = true;
            continue;
        }
        if ($wasRemoved) {
            $ad['phone_model_id'] = null;
            $ad['phone_variant_id'] = null;
            $ad['phone_model_link'] = ['method' => 'cleanup', 'at' => date('Y-m-d H:i:s')];
            $report['ads_unlinked']++;
            $changed = true;
        }
    }
    unset($ad);
    if ($changed) {
        writeJsonFile('ads.json', $ads);
    }

    if (function_exists('phoneCatalogAiLoadLog') && function_exists('phoneCatalogAiLogFilename')) {
        $log = phoneCatalogAiLoadLog();
        foreach (array_keys($remove) as $id) {
            unset($log['models'][$id]);
        }
        writeJsonFile(phoneCatalogAiLogFilename(), $log);
    }

    return $report;
}
