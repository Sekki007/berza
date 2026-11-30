<?php

declare(strict_types=1);

/**
 * Procena vrednosti polovnog telefona — SAMO iz oglasa na KupiTelefon.
 *
 * 1. Uporedivi oglasi: aktivni oglasi istog modela iz kataloga, sa fiksnom cenom,
 *    bez „za delove“. Prvo ista memorija; ako ih je manje od 3, sve memorije.
 * 2. Svaka cena se svodi na „kao novo, baterija 95%+“ (deli se faktorom stanja
 *    i baterije iz tog oglasa), pa se uzima medijana (otporna na ekstremne cene).
 * 3. Na medijanu se primenjuje stanje, baterija i ODBICI za oštećenja koje je
 *    korisnik označio (ekran, staklo pozadi, Face ID…), plus dodaci (kutija, račun).
 * 4. Raspon je širi kad ima malo oglasa. Bez oglasa nema procene.
 *
 * Procenti su na jednom mestu (funkcije ispod), da se lako podese.
 */

/** @return array<string,array{label:string,hint:string,factor:float}> */
function priceEstimateConditions(): array
{
    return [
        'new' => ['label' => 'Novo, zapakovano', 'hint' => 'Nekorišćen, u celofanu', 'factor' => 1.08],
        'like' => ['label' => 'Kao novo', 'hint' => 'Bez ogrebotina, nošen u maski', 'factor' => 1.00],
        'good' => ['label' => 'Odlično', 'hint' => 'Sitni tragovi korišćenja', 'factor' => 0.94],
        'used' => ['label' => 'Polovno', 'hint' => 'Vidljive ogrebotine, udarci na ivicama', 'factor' => 0.85],
    ];
}

/** @return array<string,array{label:string,factor:float}> */
function priceEstimateBatteryBands(): array
{
    return [
        'b95' => ['label' => '95–100%', 'factor' => 1.00],
        'b90' => ['label' => '90–94%', 'factor' => 0.96],
        'b85' => ['label' => '85–89%', 'factor' => 0.91],
        'b80' => ['label' => '80–84%', 'factor' => 0.85],
        'b0' => ['label' => 'ispod 80% (za zamenu)', 'factor' => 0.78],
        'unknown' => ['label' => 'Ne znam', 'factor' => 0.95],
    ];
}

/**
 * Oštećenja = ODBICI od cene (negativni procenti). Dodaci = pozitivni.
 *
 * @return array<string,array{label:string,pct:float,group:string}>
 */
function priceEstimateAdjustments(): array
{
    return [
        'screen' => ['label' => 'Ekran napukao ili oštećen (linije, fleke)', 'pct' => -0.20, 'group' => 'defect'],
        'back' => ['label' => 'Slomljeno staklo pozadi (kapak)', 'pct' => -0.10, 'group' => 'defect'],
        'faceid' => ['label' => 'Face ID / otisak prsta ne radi', 'pct' => -0.25, 'group' => 'defect'],
        'camera' => ['label' => 'Kamera ne radi ispravno', 'pct' => -0.15, 'group' => 'defect'],
        'body' => ['label' => 'Udubljenja ili jače ogrebotine na kućištu', 'pct' => -0.05, 'group' => 'defect'],
        'parts' => ['label' => 'Menjan ekran ili baterija (neoriginalni deo)', 'pct' => -0.10, 'group' => 'defect'],
        'water' => ['label' => 'Bio u vodi / vlazi', 'pct' => -0.30, 'group' => 'defect'],
        'box' => ['label' => 'Ima kutiju', 'pct' => 0.02, 'group' => 'extra'],
        'warranty' => ['label' => 'Ima račun ili garanciju', 'pct' => 0.03, 'group' => 'extra'],
    ];
}

/** Faktor stanja iz oglasa (za svođenje cene oglasa na „kao novo“). Null = ne uzimaj oglas. */
function priceEstimateAdConditionFactor(array $ad): ?float
{
    $c = mb_strtolower(trim((string)($ad['condition_state'] ?? '')));
    if ($c === '') {
        return 0.92;
    }
    if (str_contains($c, 'delove') || str_contains($c, 'oštećen') || str_contains($c, 'ostecen')) {
        return null;
    }
    return match (true) {
        str_starts_with($c, 'novo') => 1.08,
        str_contains($c, 'kao novo') => 1.00,
        str_contains($c, 'odlič') || str_contains($c, 'odlic') => 0.94,
        str_contains($c, 'servisiran') => 0.88,
        default => 0.88, // Polovno
    };
}

function priceEstimateBatteryFactorFromPercent(?int $pct): float
{
    if ($pct === null) {
        return 1.0; // nepoznato u oglasu: ne svodi
    }
    $bands = priceEstimateBatteryBands();
    return match (true) {
        $pct >= 95 => $bands['b95']['factor'],
        $pct >= 90 => $bands['b90']['factor'],
        $pct >= 85 => $bands['b85']['factor'],
        $pct >= 80 => $bands['b80']['factor'],
        default => $bands['b0']['factor'],
    };
}

function priceEstimateMedian(array $values): ?float
{
    $values = array_values($values);
    sort($values, SORT_NUMERIC);
    $n = count($values);
    if ($n === 0) {
        return null;
    }
    $mid = intdiv($n, 2);
    return $n % 2 === 1 ? (float)$values[$mid] : ((float)$values[$mid - 1] + (float)$values[$mid]) / 2;
}

function priceEstimateRound(float $eur): int
{
    return $eur >= 200 ? (int)(round($eur / 10) * 10) : (int)(round($eur / 5) * 5);
}

/**
 * Modeli za izbor u formi: samo telefoni koji imaju bar jedan oglas sa cenom.
 *
 * @return list<array{id:string,brand:string,name:string,count:int}>
 */
function priceEstimateModelOptions(?array $offersByModel = null): array
{
    $offersByModel = $offersByModel ?? phoneCatalogOffersByModel();
    $out = [];
    foreach (phoneCatalogPhoneModels() as $model) {
        $count = count(priceEstimateComparables($offersByModel[$model['id']] ?? []));
        if ($count < 1) {
            continue;
        }
        $out[] = ['id' => $model['id'], 'brand' => $model['brand'], 'name' => $model['name'], 'count' => $count];
    }
    usort($out, static fn(array $a, array $b): int => strcasecmp($a['brand'], $b['brand']) ?: strnatcasecmp($a['name'], $b['name']));
    return $out;
}

/**
 * Uporedivi oglasi sa cenom svedenom na „kao novo, baterija 95%+“.
 *
 * @param list<array<string,mixed>> $offers
 * @return list<array{ad:array<string,mixed>,eur:float,base:float,storage:string}>
 */
function priceEstimateComparables(array $offers): array
{
    $out = [];
    foreach ($offers as $ad) {
        if (!is_array($ad) || !phoneCatalogAdIsPhoneOffer($ad) || isAdPriceOpen($ad)) {
            continue;
        }
        if ((string)($ad['listing_type'] ?? 'sell') === 'buy') {
            continue;
        }
        $cond = priceEstimateAdConditionFactor($ad);
        $eur = adPriceEur($ad);
        if ($cond === null || $eur <= 0) {
            continue;
        }
        $base = $eur / $cond / priceEstimateBatteryFactorFromPercent(phoneCatalogBattery($ad));
        $out[] = ['ad' => $ad, 'eur' => $eur, 'base' => $base, 'storage' => phoneCatalogAdStorage($ad)];
    }
    return $out;
}

/**
 * Glavna procena.
 *
 * @param array{model?:string,storage?:string,condition?:string,battery?:string,adj?:list<string>,locked?:bool} $input
 * @param list<array<string,mixed>>|null $offers test zamena za oglase modela
 * @return array<string,mixed>
 */
function priceEstimate(array $input, ?array $offers = null): array
{
    $model = phoneCatalogModel((string)($input['model'] ?? ''));
    if ($model === null) {
        return ['ok' => false, 'reason' => 'model', 'message' => 'Izaberi model iz liste.'];
    }
    if (!empty($input['locked'])) {
        return ['ok' => false, 'reason' => 'locked', 'model' => $model,
            'message' => 'Telefon zaključan na iCloud / Google nalog ne možemo da procenimo kao ispravan — takav telefon vredi samo za delove. Otključaj ga kod prvog vlasnika ili prodaj kao „za delove“.'];
    }
    $conditions = priceEstimateConditions();
    $bands = priceEstimateBatteryBands();
    $adjList = priceEstimateAdjustments();
    $condKey = isset($conditions[$input['condition'] ?? '']) ? (string)$input['condition'] : 'like';
    $batKey = isset($bands[$input['battery'] ?? '']) ? (string)$input['battery'] : 'unknown';
    $chosen = array_values(array_filter((array)($input['adj'] ?? []), static fn($k) => isset($adjList[(string)$k])));
    $storage = phoneCatalogNormalizeStorage((string)($input['storage'] ?? ''));

    $offers = $offers ?? (phoneCatalogOffersByModel()[$model['id']] ?? []);
    $all = priceEstimateComparables($offers);
    $same = $storage !== '' ? array_values(array_filter($all, static fn($c) => $c['storage'] === $storage)) : [];
    $pool = count($same) >= 3 ? $same : $all;
    $mixedStorage = $storage !== '' && count($same) < 3 && $pool !== [];
    if ($pool === []) {
        return ['ok' => false, 'reason' => 'no_data', 'model' => $model,
            'message' => 'Za ovaj model još nema oglasa sa cenom, pa ne možemo pošteno da procenimo. Postavi oglas, a cenu možeš kasnije da promeniš.'];
    }

    // Odbaci ekstremne cene (pogrešan unos, „za delove“ bez oznake) kad ima dovoljno oglasa.
    $median = (float)priceEstimateMedian(array_column($pool, 'base'));
    if (count($pool) >= 5) {
        $trimmed = array_values(array_filter($pool, static fn($c) => $c['base'] >= $median * 0.6 && $c['base'] <= $median * 1.6));
        if (count($trimmed) >= 3) {
            $pool = $trimmed;
            $median = (float)priceEstimateMedian(array_column($pool, 'base'));
        }
    }

    $lines = [];
    $lines[] = ['label' => 'Srednja cena u oglasima (svedeno na „kao novo“)', 'value' => priceEstimateRound($median) . ' €', 'pct' => null];
    $factor = $conditions[$condKey]['factor'];
    $lines[] = ['label' => 'Stanje: ' . $conditions[$condKey]['label'], 'value' => null, 'pct' => $factor - 1];
    $bf = $bands[$batKey]['factor'];
    $lines[] = ['label' => 'Baterija: ' . $bands[$batKey]['label'], 'value' => null, 'pct' => $bf - 1];
    $factor *= $bf;
    $adjSum = 0.0;
    foreach ($chosen as $key) {
        $adjSum += $adjList[$key]['pct'];
        $lines[] = ['label' => $adjList[$key]['label'], 'value' => null, 'pct' => $adjList[$key]['pct']];
    }
    $factor *= max(0.3, 1 + $adjSum);
    $value = $median * $factor;

    $n = count($pool);
    $spread = $n >= 8 ? 0.06 : ($n >= 4 ? 0.09 : 0.15);
    $confidence = $n >= 8 ? 'visoka' : ($n >= 4 ? 'srednja' : 'niska');
    if ($mixedStorage) {
        $spread += 0.04;
        $confidence = $confidence === 'visoka' ? 'srednja' : 'niska';
    }

    // Najbliži oglasi po ceni (za „slični oglasi“).
    usort($pool, static fn($a, $b) => abs($a['eur'] - $value) <=> abs($b['eur'] - $value));

    return [
        'ok' => true,
        'model' => $model,
        'storage' => $storage,
        'mixed_storage' => $mixedStorage,
        'value' => priceEstimateRound($value),
        'low' => priceEstimateRound($value * (1 - $spread)),
        'high' => priceEstimateRound($value * (1 + $spread)),
        'quick_sale' => priceEstimateRound($value * 0.93),
        'count' => $n,
        'confidence' => $confidence,
        'lines' => $lines,
        'similar' => array_slice(array_column($pool, 'ad'), 0, 6),
        'defects' => array_values(array_filter($chosen, static fn($k) => $adjList[$k]['group'] === 'defect')),
    ];
}

/**
 * Ukucan naziv („15 pro“, „iphone13“, „S23 Ultra“) → id modela sa oglasima. Prazno ako nema.
 *
 * @param list<array{id:string,brand:string,name:string,count:int}> $options
 */
function priceEstimateResolveQuery(string $query, array $options): string
{
    $q = phoneCatalogFold($query);
    if ($q === '') {
        return '';
    }
    $words = explode(' ', $q);
    $best = '';
    $bestScore = PHP_INT_MIN;
    foreach ($options as $opt) {
        $key = phoneCatalogFold($opt['brand'] . ' ' . $opt['name']);
        $short = function_exists('phoneCatalogModelKey') ? phoneCatalogModelKey($opt['brand'], $opt['name']) : phoneCatalogFold($opt['name']);
        $keyWords = explode(' ', $key);
        $all = true;
        foreach ($words as $w) {
            if (!in_array($w, $keyWords, true)) {
                $all = false;
                break;
            }
        }
        if (!$all) {
            continue;
        }
        // Tačan pogodak pobeđuje; inače kraći naziv (iPhone 15 pre iPhone 15 Pro), pa više oglasa.
        $score = ($key === $q || $short === $q ? 100000 : 0) - count($keyWords) * 100 + (int)$opt['count'];
        if ($score > $bestScore) {
            $bestScore = $score;
            $best = (string)$opt['id'];
        }
    }
    return $best;
}

/** Za sortiranje memorija: „64GB“ < „256GB“ < „1TB“. */
function phoneCatalogStorageBytes(string $storage): int
{
    if (preg_match('/^(\d+)\s*(GB|TB)$/i', trim($storage), $m) !== 1) {
        return PHP_INT_MAX;
    }
    return (int)$m[1] * (strtoupper($m[2]) === 'TB' ? 1024 : 1);
}

function priceEstimateFormatEur(int $eur): string
{
    return number_format($eur, 0, ',', '.') . ' €';
}
