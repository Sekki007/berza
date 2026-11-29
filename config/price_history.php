<?php

declare(strict_types=1);

/**
 * Istorija cena po modelu (samo oglasi na KupiTelefon).
 *
 * Dokument phone_price_history.json:
 *   daily[modelId][YYYY-MM-DD] = [medijana, min, max, broj]   — dnevni snimak AKTIVNIH oglasa
 *   posted[modelId][YYYY-MM]   = [medijana, broj]             — oglasi OBJAVLJENI tog meseca
 *                                                              (popuna unazad iz postojećih oglasa,
 *                                                              uključujući prodate i neaktivne)
 *
 * Grafik na stranici modela: po mesecu; gde postoji dnevni snimak koristi se on,
 * inače mesečna popuna unazad. Računaju se samo fiksne cene, bez „po dogovoru“,
 * „za delove“ i „kupujem“. Sve memorije i stanja zajedno (tražene cene).
 */

function priceHistoryFilename(): string
{
    return 'phone_price_history.json';
}

/** @return array{daily:array<string,array<string,list<float|int>>>,posted:array<string,array<string,list<float|int>>>,last_snapshot?:string,backfilled_at?:string} */
function priceHistoryLoad(): array
{
    $doc = readJsonFile(priceHistoryFilename());
    foreach (['daily', 'posted'] as $key) {
        if (!isset($doc[$key]) || !is_array($doc[$key])) {
            $doc[$key] = [];
        }
    }
    return $doc;
}

function priceHistorySave(array $doc): void
{
    writeJsonFile(priceHistoryFilename(), $doc);
}

/** @param list<float> $values @return array{0:float,1:float,2:float,3:int}|null */
function priceHistoryStats(array $values): ?array
{
    $values = array_values(array_filter($values, static fn($v) => is_numeric($v) && $v > 0));
    if ($values === []) {
        return null;
    }
    sort($values, SORT_NUMERIC);
    $n = count($values);
    // Bez ekstremnih cena kad ih ima dovoljno.
    if ($n >= 5) {
        $mid = (float)priceEstimateMedian($values);
        $trim = array_values(array_filter($values, static fn($v) => $v >= $mid * 0.5 && $v <= $mid * 1.8));
        if (count($trim) >= 3) {
            $values = $trim;
            $n = count($values);
        }
    }
    return [round((float)priceEstimateMedian($values)), round($values[0]), round($values[$n - 1]), $n];
}

/** Da li oglas ulazi u istoriju (fiksna cena, prodaja, ne „za delove“). */
function priceHistoryAdPrice(array $ad): ?float
{
    if ((string)($ad['listing_type'] ?? 'sell') === 'buy' || isAdPriceOpen($ad)) {
        return null;
    }
    $device = strtolower(trim((string)($ad['device_type'] ?? '')));
    if ($device !== '' && $device !== 'phone') {
        return null;
    }
    if (priceEstimateAdConditionFactor($ad) === null) {
        return null;
    }
    $eur = adPriceEur($ad);
    return $eur > 0 ? $eur : null;
}

/**
 * Dnevni snimak aktivnih oglasa za sve modele.
 *
 * @return array{date:string,models:int}
 */
function priceHistorySnapshot(?string $date = null, ?array $offersByModel = null): array
{
    $date = $date ?? date('Y-m-d');
    $offersByModel = $offersByModel ?? phoneCatalogOffersByModel();
    $doc = priceHistoryLoad();
    $count = 0;
    foreach ($offersByModel as $modelId => $offers) {
        $prices = [];
        foreach ($offers as $ad) {
            if (is_array($ad) && phoneCatalogAdCountsAsOffer($ad) && ($p = priceHistoryAdPrice($ad)) !== null) {
                $prices[] = $p;
            }
        }
        $stats = priceHistoryStats($prices);
        if ($stats === null) {
            continue;
        }
        $doc['daily'][$modelId][$date] = $stats;
        // Čuvaj najviše ~3 godine dnevnih tačaka.
        if (count($doc['daily'][$modelId]) > 1100) {
            ksort($doc['daily'][$modelId]);
            $doc['daily'][$modelId] = array_slice($doc['daily'][$modelId], -1100, null, true);
        }
        $count++;
    }
    $doc['last_snapshot'] = $date;
    priceHistorySave($doc);
    return ['date' => $date, 'models' => $count];
}

/** Snimi današnji dan ako još nije (poziva se i sa stranice modela, pa radi i bez crona). */
function priceHistoryEnsureToday(): void
{
    $doc = priceHistoryLoad();
    if (($doc['last_snapshot'] ?? '') === date('Y-m-d')) {
        return;
    }
    try {
        priceHistorySnapshot();
        if (empty($doc['backfilled_at'])) {
            priceHistoryBackfill();
        }
    } catch (Throwable $e) {
        error_log('price_history: ' . $e->getMessage());
    }
}

/**
 * Popuna unazad: medijana cena oglasa po mesecu objave (svi oglasi u bazi, i prodati).
 *
 * @return array{models:int,months:int}
 */
function priceHistoryBackfill(?array $ads = null): array
{
    $ads = $ads ?? getAllAds();
    $byModel = [];
    foreach ($ads as $ad) {
        if (!is_array($ad)) {
            continue;
        }
        $modelId = trim((string)($ad['phone_model_id'] ?? ''));
        if ($modelId === '') {
            $match = phoneCatalogMatchAd($ad);
            $modelId = ($match['status'] ?? '') === 'linked' ? (string)$match['model_id'] : '';
        }
        $month = substr((string)($ad['created_at'] ?? ''), 0, 7);
        if ($modelId === '' || preg_match('/^\d{4}-\d{2}$/', $month) !== 1) {
            continue;
        }
        $price = priceHistoryAdPrice($ad);
        if ($price === null) {
            continue;
        }
        $byModel[$modelId][$month][] = $price;
    }
    $doc = priceHistoryLoad();
    $doc['posted'] = [];
    $months = 0;
    foreach ($byModel as $modelId => $perMonth) {
        ksort($perMonth);
        foreach ($perMonth as $month => $prices) {
            $stats = priceHistoryStats($prices);
            if ($stats !== null) {
                $doc['posted'][$modelId][$month] = [$stats[0], $stats[3]];
                $months++;
            }
        }
    }
    $doc['backfilled_at'] = date('Y-m-d H:i:s');
    priceHistorySave($doc);
    return ['models' => count($doc['posted']), 'months' => $months];
}

/**
 * Mesečna serija za grafik (najviše $months poslednjih meseci sa podacima).
 *
 * @return list<array{month:string,label:string,median:int,n:int,src:string}>
 */
function priceHistorySeries(string $modelId, int $months = 12, ?array $doc = null): array
{
    $doc = $doc ?? priceHistoryLoad();
    $out = [];
    foreach ((array)($doc['posted'][$modelId] ?? []) as $month => $row) {
        $out[$month] = ['median' => (int)$row[0], 'n' => (int)$row[1], 'src' => 'posted'];
    }
    // Dnevni snimci imaju prednost: poslednji snimak u mesecu.
    $daily = (array)($doc['daily'][$modelId] ?? []);
    ksort($daily);
    foreach ($daily as $day => $row) {
        $month = substr((string)$day, 0, 7);
        $out[$month] = ['median' => (int)$row[0], 'n' => (int)$row[3], 'src' => 'daily'];
    }
    ksort($out);
    // Mesec sa jednim oglasom je šum (jedan prodavac ne pravi cenu): ne crtaj ga,
    // osim ako bi ostala manje od 2 tačke. Poslednji (današnji) mesec ostaje uvek.
    $lastMonth = array_key_last($out);
    $solid = array_filter($out, static fn($row, $month) => $row['n'] >= 2 || $month === $lastMonth, ARRAY_FILTER_USE_BOTH);
    if (count($solid) >= 2) {
        $out = $solid;
    }
    $out = array_slice($out, -$months, null, true);
    $names = ['jan', 'feb', 'mar', 'apr', 'maj', 'jun', 'jul', 'avg', 'sep', 'okt', 'nov', 'dec'];
    $series = [];
    foreach ($out as $month => $row) {
        [$y, $m] = array_map('intval', explode('-', (string)$month));
        $series[] = ['month' => (string)$month, 'label' => $names[$m - 1] . ' ' . $y, 'median' => $row['median'], 'n' => $row['n'], 'src' => $row['src']];
    }
    return $series;
}

/**
 * „Pre 3 meseca 420 €, danas 380 € (−10%)“.
 *
 * @param list<array{month:string,label:string,median:int,n:int,src:string}> $series
 * @return array{now:int,then:int,then_label:string,months_back:int,pct:int,text:string}|null
 */
function priceHistorySummary(array $series): ?array
{
    if (count($series) < 2) {
        return null;
    }
    $last = $series[count($series) - 1];
    [$ly, $lm] = array_map('intval', explode('-', $last['month']));
    $target = null;
    // Najbliža tačka 3 meseca unazad (ili najstarija ako nema toliko).
    foreach ($series as $point) {
        [$y, $m] = array_map('intval', explode('-', $point['month']));
        $back = ($ly - $y) * 12 + ($lm - $m);
        if ($back < 1) {
            continue;
        }
        if ($target === null || abs($back - 3) < abs($target['back'] - 3)) {
            $target = $point + ['back' => $back];
        }
    }
    if ($target === null || $target['median'] <= 0) {
        return null;
    }
    $pct = (int)round(($last['median'] - $target['median']) / $target['median'] * 100);
    $when = $target['back'] === 1 ? 'pre mesec dana' : 'pre ' . $target['back'] . ' meseca';
    if ($target['back'] >= 5) {
        $when = 'pre ' . $target['back'] . ' meseci';
    }
    $trend = $pct === 0 ? 'bez promene' : (($pct > 0 ? '+' : '−') . abs($pct) . '%');
    return [
        'now' => $last['median'],
        'then' => $target['median'],
        'then_label' => $target['label'],
        'months_back' => $target['back'],
        'pct' => $pct,
        'text' => ucfirst($when) . ' ' . priceEstimateFormatEur($target['median']) . ', danas ' . priceEstimateFormatEur($last['median']) . ' (' . $trend . ')',
    ];
}

/**
 * Jednostavan SVG linijski grafik (bez JS i spoljnih biblioteka).
 *
 * @param list<array{month:string,label:string,median:int,n:int,src:string}> $series
 */
function priceHistoryChartSvg(array $series, string $title, int $w = 460, int $h = 210): string
{
    $n = count($series);
    if ($n < 2) {
        return '';
    }
    // Uži viewBox: na telefonu se manje smanjuje, pa natpisi ostaju čitljivi.
    $padL = 58;
    $padR = 14;
    $padT = 16;
    $padB = 34;
    $values = array_column($series, 'median');
    $min = min($values);
    $max = max($values);
    $range = max(1, $max - $min);
    $lo = max(0, $min - $range * 0.25);
    $hi = $max + $range * 0.25;
    $x = static fn(int $i): float => $padL + ($w - $padL - $padR) * ($n === 1 ? 0.5 : $i / ($n - 1));
    $y = static fn(float $v): float => $padT + ($h - $padT - $padB) * (1 - ($v - $lo) / max(1, $hi - $lo));

    $out = '<svg viewBox="0 0 ' . $w . ' ' . $h . '" width="100%" role="img" aria-label="' . h($title) . '" style="display:block;width:100%;height:auto;">';
    // Mreža i vrednosti na osi.
    foreach ([0, 0.5, 1] as $t) {
        $v = $lo + ($hi - $lo) * $t;
        $yy = round($y($v), 1);
        $out .= '<line x1="' . $padL . '" x2="' . ($w - $padR) . '" y1="' . $yy . '" y2="' . $yy . '" stroke="#e5e5e5" stroke-width="1"/>';
        $out .= '<text x="' . ($padL - 8) . '" y="' . ($yy + 4) . '" text-anchor="end" font-size="13" fill="#555">' . h(number_format((int)(round($v / 10) * 10), 0, ',', '.')) . ' €</text>';
    }
    $points = [];
    foreach ($series as $i => $p) {
        $points[] = round($x($i), 1) . ',' . round($y((float)$p['median']), 1);
    }
    $area = 'M' . round($x(0), 1) . ',' . ($h - $padB) . ' L' . implode(' L', $points) . ' L' . round($x($n - 1), 1) . ',' . ($h - $padB) . ' Z';
    $out .= '<path d="' . $area . '" fill="#2d7a3e" fill-opacity="0.08"/>';
    $out .= '<polyline points="' . implode(' ', $points) . '" fill="none" stroke="#2d7a3e" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"/>';
    $step = max(1, (int)ceil($n / max(3, (int)floor($w / 110))));
    foreach ($series as $i => $p) {
        $cx = round($x($i), 1);
        $cy = round($y((float)$p['median']), 1);
        $last = $i === $n - 1;
        $out .= '<circle cx="' . $cx . '" cy="' . $cy . '" r="' . ($last ? 5 : 3.5) . '" fill="' . ($last ? '#2d7a3e' : '#fff') . '" stroke="#2d7a3e" stroke-width="2">'
            . '<title>' . h($p['label'] . ': ' . priceEstimateFormatEur((int)$p['median']) . ' (' . $p['n'] . ' ' . ($p['n'] === 1 ? 'oglas' : 'oglasa') . ')') . '</title></circle>';
        $nearLast = !$last && ($n - 1 - $i) < $step;
        if (($i % $step === 0 && !$nearLast) || $last) {
            $anchor = $i === 0 ? 'start' : ($last ? 'end' : 'middle');
            $tx = $i === 0 ? $cx - 4 : ($last ? $cx + 4 : $cx);
            $out .= '<text x="' . $tx . '" y="' . ($h - 8) . '" text-anchor="' . $anchor . '" font-size="13" fill="#555">' . h($p['label']) . '</text>';
        }
    }
    $out .= '</svg>';
    return $out;
}
