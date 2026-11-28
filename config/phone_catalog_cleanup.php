<?php

declare(strict_types=1);

/**
 * Čišćenje kataloga telefona.
 *
 *  - smeće: modeli nastali iz loše upisanih oglasa („Telefon“, „Ostalo“,
 *    „128GB“, „Prodajem hitno…“, samo „iPhone“, model koji AI ne prepoznaje…)
 *  - nekorišćeni: modeli bez ijednog oglasa na sajtu
 *
 * Modeli sa proizvođačkim specifikacijama (kind=manufacturer) se ne brišu kao
 * nekorišćeni. Oglasi povezani sa obrisanim modelom ostaju isti; skida im se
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
        'unused' => [],
        'removed' => 0,
        'ads_unlinked' => 0,
        'total_before' => !empty($bundle['ok']) ? count($bundle['models']) : 0,
        'total_after' => 0,
    ];
    if (empty($bundle['ok'])) {
        return array_merge($report, ['ok' => false, 'error' => implode('; ', $bundle['errors'] ?? [])]);
    }

    $usage = phoneCatalogAdUsageByModel();
    $aiLog = function_exists('phoneCatalogAiLoadLog') ? phoneCatalogAiLoadLog()['models'] : [];
    $remove = [];
    foreach ($bundle['models'] as $id => $model) {
        $kinds = [];
        foreach ($model['source_ids'] as $sid) {
            $kinds[] = (string)($bundle['sources'][$sid]['kind'] ?? '');
        }
        $curated = in_array('manufacturer', $kinds, true) || in_array('licensed', $kinds, true);
        $onlySiteStub = $model['source_ids'] === [phoneCatalogSiteSourceId()];
        $used = $usage[$id] ?? ['all' => 0, 'active' => 0];
        $row = [
            'id' => $id,
            'label' => $model['brand'] . ' ' . $model['name'],
            'ads' => $used['all'],
            'active' => $used['active'],
            'reason' => '',
        ];

        $reason = $curated ? null : phoneCatalogModelLooksJunk((string)$model['brand'], (string)$model['name']);
        if ($reason === null && $onlySiteStub && (string)($aiLog[$id]['status'] ?? '') === 'unknown') {
            $reason = 'AI ne prepoznaje model';
        }
        if ($reason !== null) {
            $row['reason'] = $reason;
            $report['junk'][] = $row;
            $remove[$id] = true;
            continue;
        }
        if ($removeUnused && !$curated && $used['all'] === 0) {
            $row['reason'] = 'nema nijednog oglasa';
            $report['unused'][] = $row;
            $remove[$id] = true;
        }
    }

    $report['total_after'] = $report['total_before'] - count($remove);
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
        if (!is_array($ad) || !isset($remove[trim((string)($ad['phone_model_id'] ?? ''))])) {
            continue;
        }
        $ad['phone_model_id'] = null;
        $ad['phone_variant_id'] = null;
        $ad['phone_model_link'] = ['method' => 'cleanup', 'at' => date('Y-m-d H:i:s')];
        $report['ads_unlinked']++;
        $changed = true;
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
