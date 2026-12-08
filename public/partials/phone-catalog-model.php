<?php

declare(strict_types=1);

/** @var array $model */

$offers = phoneCatalogOffersByModel()[$model['id']] ?? [];
$citySlugFilter = strtolower(trim((string)($_GET['city_slug'] ?? '')));
if ($citySlugFilter !== '') {
    $cityNameFilter = function_exists('listingFindCityBySlug') ? listingFindCityBySlug($citySlugFilter) : null;
    $cityOffers = [];
    if ($cityNameFilter !== null) {
        foreach ($offers as $offerAd) {
            $offerCity = function_exists('normalizeCity') ? normalizeCity((string)($offerAd['location'] ?? ''))['city'] : trim((string)($offerAd['location'] ?? ''));
            if (function_exists('citySlug') && citySlug($offerCity) === $citySlugFilter) {
                $cityOffers[] = $offerAd;
            }
        }
    }
    if ($cityNameFilter === null || count($cityOffers) < 3) {
        header('Location: ' . phoneCatalogUrl($model), true, 301);
        exit;
    }
    $offers = $cityOffers;
}
usort($offers, static function (array $a, array $b): int {
    return strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? ''));
});
$stats = phoneCatalogPriceStats($offers);
if (function_exists('priceHistoryEnsureToday')) {
    priceHistoryEnsureToday();
}
$priceSeries = function_exists('priceHistorySeries') ? priceHistorySeries((string)$model['id']) : [];
$priceSummary = $priceSeries !== [] ? priceHistorySummary($priceSeries) : null;
$facets = phoneCatalogModelFacets($offers);
$visibleOffers = phoneCatalogFilterOffers($offers, $_GET, $facets);
$filtersOn = phoneCatalogOfferFiltersActive($_GET, $facets);
$meta = phoneCatalogModelMeta($model, $stats, $priceSummary);
$pageTitle = $meta['title'];
$pageDescription = $meta['description'];
$canonicalUrl = absoluteUrl(phoneCatalogUrl($model));
$robotsMeta = $filtersOn ? 'noindex,follow' : '';
if (!$filtersOn && (int)($stats['active'] ?? 0) < 1 && ($model['specs'] ?? []) === []) {
    $robotsMeta = 'noindex,follow';
}
$activePage = 'katalog';
$bodyClass = 'page-phone-catalog page-phone-model';
$showSearch = true;
$label = $model['brand'] . ' ' . $model['name'];
$sources = phoneCatalogSourcesForModel($model);
$postHref = '/postavi-oglas?katalog=' . rawurlencode((string)$model['id']);
if (!isLoggedIn()) {
    $postHref = '/prijava?next=' . rawurlencode('/postavi-oglas?katalog=' . rawurlencode((string)$model['id']));
}

$jsonLd = [
    '@context' => 'https://schema.org',
    '@type' => 'Product',
    'name' => $label,
    'brand' => ['@type' => 'Brand', 'name' => $model['brand']],
    'url' => $canonicalUrl,
    'description' => $pageDescription,
    'category' => 'Telefon',
];
if ($stats['fixed'] > 0) {
    $jsonLd['offers'] = [
        '@type' => 'AggregateOffer',
        'lowPrice' => $stats['min'],
        'highPrice' => $stats['max'],
        'offerCount' => $stats['fixed'],
        'priceCurrency' => 'EUR',
        'availability' => 'https://schema.org/InStock',
    ];
}
$modelFaq = seoModelFaq($model, $stats);
$jsonLd = [
    $jsonLd,
    seoBreadcrumbJsonLd([
        ['name' => 'Početna', 'url' => '/'],
        ['name' => 'Katalog', 'url' => '/katalog'],
        ['name' => (string)$model['brand'], 'url' => listingLandingPath(['brand' => (string)$model['brand']])],
        ['name' => (string)$model['name'], 'url' => phoneCatalogUrl($model)],
    ]),
    seoFaqJsonLd($modelFaq),
];

$thumb = '';
$thumbAlt = $label;
foreach ($offers as $offerAd) {
    $public = phoneCatalogPublicOffer($offerAd);
    if ($public['image'] !== '') {
        $thumb = $public['image'];
        $thumbAlt = 'Fotografija iz oglasa: ' . $public['title'];
        break;
    }
}

$specGroups = [];
foreach ($model['specs'] as $row) {
    $specGroups[$row['group'] !== '' ? $row['group'] : 'Specifikacije'][] = $row;
}

require __DIR__ . '/layout-start.php';
?>
<div class="pcat pcat-model">
    <p class="pcat-bc"><a href="/">Početna</a> · <a href="/katalog">Katalog telefona</a> · <a href="/katalog?<?= h(http_build_query(['brand' => [$model['brand']]])) ?>"><?= h($model['brand']) ?></a> · <?= h($model['name']) ?></p>

    <?php if ((int)($_GET['prodat'] ?? 0) > 0): ?>
        <p class="listing-intro" role="status">Oglas koji si tražio je prodat. Evo sličnih.</p>
    <?php endif; ?>
    <header class="pcat-model-head">
        <div class="pcat-model-photo">
            <?php if ($thumb !== ''): ?>
                <img src="<?= h($thumb) ?>" alt="<?= h($thumbAlt) ?>" width="640" height="640">
                <p>Fotografija je iz povezanog oglasa, nije službena slika proizvođača.</p>
            <?php else: ?>
                <span class="pcat-placeholder pcat-placeholder-lg" aria-hidden="true"><?= h(mb_strtoupper(mb_substr($model['brand'], 0, 1))) ?></span>
                <p>Nema službene slike ni fotografije iz oglasa.</p>
            <?php endif; ?>
        </div>
        <div class="pcat-model-info">
            <p class="pcat-kicker"><?= h($model['brand']) ?></p>
            <h1><?= h($model['name']) ?> – polovni i novi, cene i oglasi</h1>
            <p class="listing-intro"><?= (int)($stats['active'] ?? 0) ?> aktivnih oglasa<?php if (($stats['fixed'] ?? 0) > 0): ?>, cene od <?= h(phoneCatalogFormatEur((float)$stats['min'])) ?> do <?= h(phoneCatalogFormatEur((float)$stats['max'])) ?><?php endif; ?>.</p>
            <?php if ($model['official_name'] !== '' && $model['official_name'] !== $model['name']): ?>
                <p class="pcat-official">Naziv izvora: <?= h($model['official_name']) ?></p>
            <?php endif; ?>
            <?php if ($model['colors'] !== []): ?>
                <ul class="pcat-colors">
                    <?php foreach ($model['colors'] as $color): ?>
                        <li><?= h($color) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <?php if ($model['variants'] !== []): ?>
                <ul class="pcat-mem">
                    <?php foreach ($model['variants'] as $variant): ?>
                        <li title="Kapacitet iz navedenog izvora"><?= h($variant['storage']) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <?php if ($model['highlights'] !== []): ?>
                <ul class="pcat-keys">
                    <?php foreach ($model['highlights'] as $highlight): ?>
                        <li>
                            <strong><?= h($highlight['title']) ?></strong>
                            <?php if ($highlight['detail'] !== ''): ?><span><?= h($highlight['detail']) ?></span><?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php elseif ($model['specs'] === []): ?>
                <p class="pcat-missing">Specifikacije nisu unete. U ovoj verziji za ovaj model imamo samo proveren identitet, bez izmišljenih brojki.</p>
            <?php endif; ?>
        </div>
        <aside class="pcat-stats" aria-label="Aktivni oglasi">
            <?php if ($stats['active'] < 1): ?>
                <p class="pcat-stats-empty"><?= h(phoneCatalogEmptyOffersText($label)) ?></p>
            <?php else: ?>
                <p class="pcat-stats-count"><strong><?= (int)$stats['active'] ?></strong> <span><?= $stats['active'] === 1 ? 'aktivan oglas' : 'aktivnih oglasa' ?></span></p>
                <p class="pcat-stats-sub"><?= h($label) ?> na <?= h(seoSiteName()) ?></p>
                <?php if ($stats['fixed'] > 0): ?>
                    <dl class="pcat-stats-grid">
                        <div><dt>Najniža</dt><dd><?= h(phoneCatalogFormatEur((float)$stats['min'])) ?></dd></div>
                        <div><dt>Medijana</dt><dd><?= h(phoneCatalogFormatEur((float)$stats['median'])) ?></dd></div>
                        <div><dt>Najviša</dt><dd><?= h(phoneCatalogFormatEur((float)$stats['max'])) ?></dd></div>
                    </dl>
                    <?php if ($stats['min'] !== null && $stats['max'] !== null && $stats['min'] < $stats['max'] && $stats['median'] !== null): ?>
                        <?php $scale = (int)round(((float)$stats['median'] - (float)$stats['min']) / ((float)$stats['max'] - (float)$stats['min']) * 100); ?>
                        <div class="pcat-scale" aria-hidden="true"><i style="left:<?= max(0, min(100, $scale)) ?>%"></i></div>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="pcat-price pcat-price-open">Po dogovoru</p>
                <?php endif; ?>
                <p class="pcat-stats-note"><?= h(phoneCatalogRecognitionNote((int)$stats['active'], (int)$stats['fixed'])) ?></p>
            <?php endif; ?>
            <?php if ($stats['active'] > 0): ?>
                <a class="pcat-btn" href="#pcat-ads-title">Pogledaj <?= (int)$stats['active'] ?> <?= $stats['active'] === 1 ? 'oglas' : 'oglasa' ?></a>
            <?php endif; ?>
            <a class="pcat-btn<?= $stats['active'] > 0 ? ' pcat-btn-ghost' : '' ?>" href="<?= h($postHref) ?>">Prodaj svoj <?= h($model['name']) ?></a>
            <?php if ((int)$stats['fixed'] > 0): ?>
                <p style="margin:8px 0 0;font-size:14px;"><a href="<?= h('/procena?model=' . rawurlencode((string)$model['id'])) ?>">Koliko vredi tvoj <?= h($model['name']) ?>? Proceni →</a></p>
            <?php endif; ?>
            <p class="pcat-stats-note"><?= h(phoneCatalogPriceMethodology()) ?></p>
        </aside>
    </header>

    <?php if (count($priceSeries) >= 2): ?>
    <?php
    $phNow = (int)end($priceSeries)['median'];
    $phPct = $priceSummary['pct'] ?? 0;
    $phChartTitle = 'Srednja tražena cena za ' . $label . ' po mesecima';
    ?>
    <style>
        .ph-card{display:flex;flex-wrap:wrap;gap:20px 28px;align-items:stretch}
        .ph-side{flex:1 1 240px;max-width:340px;display:flex;flex-direction:column;gap:8px}
        .ph-chart{flex:999 1 420px;min-width:0}
        .ph-narrow{display:none}
        @media (max-width:700px){.ph-wide{display:none}.ph-narrow{display:block}.ph-side{max-width:none}}
    </style>
    <section class="form-card" aria-labelledby="pcat-history-title" style="margin:18px 0 0;">
        <div class="ph-card">
            <div class="ph-side">
                <h2 id="pcat-history-title" style="font-size:18px;margin:0;line-height:1.3;">Koliko vredi <?= h($label) ?> polovan?</h2>
                <span style="font-size:13px;color:var(--text-muted);">Srednja cena u oglasima danas</span>
                <strong style="font-size:34px;line-height:1.1;color:var(--price);"><?= h(priceEstimateFormatEur($phNow)) ?></strong>
                <?php if ($priceSummary !== null): ?>
                    <span style="align-self:flex-start;font-size:14px;font-weight:bold;padding:4px 10px;border-radius:14px;background:#f1f1f1;color:#333;">
                        <?= $phPct < 0 ? '↓' : ($phPct > 0 ? '↑' : '→') ?> <?= $phPct === 0 ? 'bez promene' : (($phPct > 0 ? '+' : '−') . abs($phPct) . '%') ?> za <?= (int)$priceSummary['months_back'] === 1 ? 'mesec dana' : (int)$priceSummary['months_back'] . ' meseca' ?>
                    </span>
                    <?php
                    $phMonthNames = ['jan' => 'januaru', 'feb' => 'februaru', 'mar' => 'martu', 'apr' => 'aprilu', 'maj' => 'maju', 'jun' => 'junu', 'jul' => 'julu', 'avg' => 'avgustu', 'sep' => 'septembru', 'okt' => 'oktobru', 'nov' => 'novembru', 'dec' => 'decembru'];
                    [$phMon, $phYear] = array_pad(explode(' ', (string)$priceSummary['then_label']), 2, '');
                    ?>
                    <span style="font-size:14px;">U <?= h(($phMonthNames[$phMon] ?? $phMon) . ' ' . $phYear) ?>: <strong><?= h(priceEstimateFormatEur((int)$priceSummary['then'])) ?></strong></span>
                <?php endif; ?>
                <?php if ((int)$stats['fixed'] > 0): ?>
                    <span style="font-size:14px;color:var(--text-muted);"><?= (float)$stats['min'] === (float)$stats['max'] ? 'Danas ' . h(phoneCatalogFormatEur((float)$stats['min'])) : 'Danas od ' . h(phoneCatalogFormatEur((float)$stats['min'])) . ' do ' . h(phoneCatalogFormatEur((float)$stats['max'])) ?> · <?= (int)$stats['fixed'] ?> <?= (int)$stats['fixed'] === 1 ? 'oglas' : 'oglasa' ?></span>
                    <a href="<?= h('/procena?model=' . rawurlencode((string)$model['id'])) ?>" style="margin-top:auto;align-self:flex-start;display:inline-flex;align-items:center;min-height:44px;padding:0 16px;border-radius:10px;background:var(--kp-green-dark);color:#fff;font-weight:bold;text-decoration:none;">Proceni svoj telefon</a>
                <?php endif; ?>
            </div>
            <div class="ph-chart">
                <div class="ph-wide"><?= priceHistoryChartSvg($priceSeries, $phChartTitle, 760, 260) ?></div>
                <div class="ph-narrow"><?= priceHistoryChartSvg($priceSeries, $phChartTitle, 380, 210) ?></div>
                <details style="margin-top:6px;font-size:14px;">
                    <summary style="cursor:pointer;">Tabela po mesecima</summary>
                    <table class="table" style="margin-top:6px;">
                        <thead><tr><th>Mesec</th><th style="text-align:right;">Srednja cena</th><th style="text-align:right;">Oglasa</th></tr></thead>
                        <tbody>
                            <?php foreach (array_reverse($priceSeries) as $pt): ?>
                                <tr><td><?= h($pt['label']) ?></td><td style="text-align:right;"><?= h(priceEstimateFormatEur((int)$pt['median'])) ?></td><td style="text-align:right;"><?= (int)$pt['n'] ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </details>
                <p style="margin:6px 0 0;font-size:12px;color:var(--text-muted);">Srednja tražena cena u oglasima na <?= h(seoSiteName()) ?>, sve memorije i stanja, bez „po dogovoru“, „za delove“ i meseci sa samo jednim oglasom. Stvarne prodajne cene su obično nešto niže.</p>
            </div>
        </div>
    </section>
<?php endif; ?>

    <div class="pcat-model-main">
        <section class="pcat-ads" aria-labelledby="pcat-ads-title">
            <div class="pcat-results-bar">
                <h2 id="pcat-ads-title">Aktivni oglasi<?php if ($stats['active'] > 0): ?> <span><?= (int)$stats['active'] ?></span><?php endif; ?></h2>
            </div>
            <?php
            $offerSort = trim((string)($_GET['sort'] ?? 'newest'));
            if (!in_array($offerSort, ['newest', 'price_asc', 'price_desc'], true)) {
                $offerSort = 'newest';
            }
            if ($offerSort === 'price_asc' || $offerSort === 'price_desc') {
                usort($visibleOffers, static function (array $a, array $b) use ($offerSort): int {
                    $pa = isAdPriceOpen($a) ? null : (float)($a['price'] ?? 0);
                    $pb = isAdPriceOpen($b) ? null : (float)($b['price'] ?? 0);
                    if ($pa === null && $pb === null) return 0;
                    if ($pa === null) return 1;
                    if ($pb === null) return -1;
                    return $offerSort === 'price_asc' ? ($pa <=> $pb) : ($pb <=> $pa);
                });
            }
            $showOfferFilters = $facets['storages'] !== [] || $facets['conditions'] !== [] || $facets['cities'] !== [] || $facets['sims'] !== [] || $facets['battery'] || $facets['warranty'] || $stats['active'] > 1;
            ?>
            <?php if ($showOfferFilters && $stats['active'] > 0): ?>
                <form class="pcat-offer-filters" method="get" action="<?= h(phoneCatalogUrl($model)) ?>#pcat-ads-title">
                    <label>Sortiraj
                        <select name="sort">
                            <option value="newest" <?= $offerSort === 'newest' ? 'selected' : '' ?>>Najnovije</option>
                            <option value="price_asc" <?= $offerSort === 'price_asc' ? 'selected' : '' ?>>Cena rastuće</option>
                            <option value="price_desc" <?= $offerSort === 'price_desc' ? 'selected' : '' ?>>Cena opadajuće</option>
                        </select>
                    </label>
                    <?php if ($facets['conditions'] !== []): ?>
                        <label>Stanje
                            <select name="condition">
                                <option value="">Sve</option>
                                <?php foreach ($facets['conditions'] as $condition): ?>
                                    <option value="<?= h($condition) ?>" <?= (($_GET['condition'] ?? '') === $condition) ? 'selected' : '' ?>><?= h($condition) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    <?php endif; ?>
                    <?php if ($facets['storages'] !== []): ?>
                        <label>Memorija
                            <select name="storage">
                                <option value="">Sve</option>
                                <?php foreach ($facets['storages'] as $storage): ?>
                                    <option value="<?= h($storage) ?>" <?= phoneCatalogNormalizeStorage((string)($_GET['storage'] ?? '')) === $storage ? 'selected' : '' ?>><?= h($storage) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    <?php endif; ?>
                    <?php if ($facets['battery']): ?>
                        <label>Battery health
                            <select name="min_battery">
                                <option value="">Sve</option>
                                <?php foreach (['80', '85', '90', '95'] as $value): ?>
                                    <option value="<?= $value ?>" <?= (string)($_GET['min_battery'] ?? '') === $value ? 'selected' : '' ?>>od <?= $value ?>%</option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    <?php endif; ?>
                    <?php if ($facets['warranty']): ?>
                        <label>Garancija
                            <select name="garancija">
                                <option value="">Sve</option>
                                <option value="1" <?= (($_GET['garancija'] ?? '') === '1') ? 'selected' : '' ?>>Sa garancijom</option>
                                <option value="0" <?= (($_GET['garancija'] ?? '') === '0') ? 'selected' : '' ?>>Bez garancije</option>
                            </select>
                        </label>
                    <?php endif; ?>
                    <?php if ($facets['cities'] !== []): ?>
                        <label>Grad
                            <select name="grad">
                                <option value="">Svi</option>
                                <?php foreach ($facets['cities'] as $city): ?>
                                    <option value="<?= h($city) ?>" <?= (($_GET['grad'] ?? '') === $city) ? 'selected' : '' ?>><?= h($city) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    <?php endif; ?>
                    <?php if ($facets['sims'] !== []): ?>
                        <label>SIM
                            <select name="sim">
                                <option value="">Sve</option>
                                <?php foreach ($facets['sims'] as $sim): ?>
                                    <option value="<?= h($sim) ?>" <?= (($_GET['sim'] ?? '') === $sim) ? 'selected' : '' ?>><?= h($sim) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    <?php endif; ?>
                    <button type="submit">Prikaži</button>
                    <?php if ($filtersOn || $offerSort !== 'newest'): ?><a href="<?= h(phoneCatalogUrl($model)) ?>#pcat-ads-title">Poništi</a><?php endif; ?>
                </form>
            <?php endif; ?>

            <?php if ($stats['active'] < 1): ?>
                <p class="pcat-empty">
                    <?= h(phoneCatalogEmptyOffersText($label)) ?> Možeš prvi da postaviš oglas za ovaj model
                    ili <a href="/oglasi?q=<?= rawurlencode($label) ?>">pretražiš sve oglase za „<?= h($label) ?>”</a>.
                </p>
            <?php elseif ($visibleOffers === []): ?>
                <p class="pcat-empty">Nema aktivnih oglasa za izabrane filtere.</p>
            <?php else: ?>
                <ul class="pcat-ad-list">
                    <?php foreach ($visibleOffers as $offerAd): ?>
                        <?php $offer = phoneCatalogPublicOffer($offerAd); ?>
                        <li>
                            <a class="pcat-ad" href="<?= h($offer['href']) ?>">
                                <span class="pcat-ad-photo">
                                    <?php if ($offer['image'] !== ''): ?>
                                        <img src="<?= h($offer['image']) ?>" alt="" width="110" height="110" loading="lazy" decoding="async">
                                    <?php endif; ?>
                                </span>
                                <span class="pcat-ad-copy">
                                    <strong><?= h($offer['title']) ?></strong>
                                    <span class="pcat-tags">
                                        <?php if ($offer['condition'] !== ''): ?><span><?= h($offer['condition']) ?></span><?php endif; ?>
                                        <?php if ($offer['battery'] !== null): ?><span>BH <?= (int)$offer['battery'] ?>%</span><?php endif; ?>
                                        <?php if ($offer['warranty'] === true): ?><span>Garancija</span><?php endif; ?>
                                        <?php if ($offer['storage'] !== ''): ?><span><?= h($offer['storage']) ?></span><?php endif; ?>
                                        <?php if ($offer['sim'] !== ''): ?><span><?= h($offer['sim']) ?></span><?php endif; ?>
                                    </span>
                                    <span class="pcat-ad-meta">
                                        <?php if ($offer['city'] !== ''): ?><?= h($offer['city']) ?><?php endif; ?>
                                        <?php if ($offer['shop'] !== ''): ?> · <?= h($offer['shop']) ?><?php endif; ?>
                                    </span>
                                </span>
                                <span class="pcat-ad-price">
                                    <b><?= h($offer['price_label']) ?></b>
                                    <span>Otvori oglas</span>
                                </span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <section class="pcat-spec" aria-labelledby="pcat-spec-title">
            <h2 id="pcat-spec-title">Specifikacije</h2>
            <?php if ($specGroups === []): ?>
                <p>Za <?= h($label) ?> nema unetih specifikacija. Identitet modela je proveren, a ekran, memorija i ostale brojke nisu pogađane.</p>
            <?php else: ?>
                <?php
                $aiSpecSources = [];
                foreach ($sources as $specSource) {
                    if (($specSource['kind'] ?? '') === 'ai') {
                        $aiSpecSources[(string)$specSource['id']] = true;
                    }
                }
                $aiOnlySpecs = $aiSpecSources !== [];
                foreach ($model['specs'] as $specRow) {
                    if (!isset($aiSpecSources[(string)$specRow['source_id']])) {
                        $aiOnlySpecs = false;
                        break;
                    }
                }
                ?>
                <?php if ($aiSpecSources !== []): ?>
                    <p class="pcat-ai-note" style="background:#fff8e1;border:1px solid #f0d58a;border-radius:10px;padding:10px 12px;font-size:14px;line-height:1.45;">
                        <?= $aiOnlySpecs ? 'Specifikacije su' : 'Deo specifikacija je' ?> <?= $aiOnlySpecs ? 'automatski generisane veštačkom inteligencijom i nisu ručno proverene' : 'automatski generisan veštačkom inteligencijom i nije ručno proveren' ?>. Moguće su greške — proveri sa prodavcem pre kupovine.
                    </p>
                <?php endif; ?>
                <?php foreach ($specGroups as $group => $rows): ?>
                    <h3><?= h($group) ?></h3>
                    <dl>
                        <?php foreach ($rows as $row): ?>
                            <div>
                                <dt><?= h($row['label']) ?></dt>
                                <dd><?= h($row['value']) ?></dd>
                            </div>
                        <?php endforeach; ?>
                    </dl>
                <?php endforeach; ?>
            <?php endif; ?>
            <?php if ($sources !== []): ?>
                <h3>Izvor</h3>
                <ul class="pcat-sources">
                    <?php foreach ($sources as $source): ?>
                        <li>
                            <a href="<?= h($source['url']) ?>" target="_blank" rel="noopener noreferrer"><?= h($source['publisher'] . ' — ' . $source['title']) ?></a>
                            <?php if ($source['note'] !== ''): ?><span><?= h($source['note']) ?></span><?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
        <?php
        $hubRows = modelHubCache('prices-' . (string)$model['id'], static fn() => modelHubPriceRows($offers));
        $hubCities = modelHubCityLinks($model, $offers);
        $hubRelated = modelHubRelated($model);
        $hubTips = modelHubBuyingTips((string)$model['brand']);
        $postPrefill = '/postavi-oglas?' . http_build_query(['brand' => $model['brand'], 'model' => $model['name']]);
        if (!isLoggedIn()) {
            $postPrefill = '/prijava?next=' . rawurlencode($postPrefill);
        }
        ?>
        <section class="pcat-spec" aria-labelledby="pcat-price-title">
            <h2 id="pcat-price-title">Cene po memoriji</h2>
            <p>Računa se iz oglasa na KupiTelefon.rs. Uzorak manji od 3 oglasa nije prikazan kao raspon.</p>
            <?php if ($hubRows === []): ?>
                <p>Premalo podataka.</p>
            <?php else: ?>
                <ul>
                    <?php foreach ($hubRows as $row): ?>
                        <li>
                            <?= h($row['storage']) ?> · <?= h($row['condition']) ?> · <?= (int)$row['count'] ?> oglasa
                            <?php if ($row['min'] === null): ?>
                                — premalo podataka
                            <?php else: ?>
                                — od <?= h(number_format((float)$row['min'], 0, ',', '.')) ?> € do <?= h(number_format((float)$row['max'], 0, ',', '.')) ?> €, medijana <?= h(number_format((float)$row['median'], 0, ',', '.')) ?> €
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
        <?php if ($hubCities !== []): ?>
            <section class="pcat-spec"><h2>Gradovi</h2><ul>
                <?php foreach ($hubCities as $cityLink): ?>
                    <li><a href="<?= h($cityLink['url']) ?>"><?= h($cityLink['name']) ?></a> (<?= (int)$cityLink['count'] ?>)</li>
                <?php endforeach; ?>
            </ul></section>
        <?php endif; ?>
        <section class="pcat-spec"><h2>Na šta da pazim pri kupovini polovnog <?= h((string)$model['name']) ?></h2>
            <ul><?php foreach ($hubTips as $tip): ?><li><?= h($tip) ?></li><?php endforeach; ?></ul>
            <p><a href="/provera-imei">Provera IMEI</a></p>
        </section>
        <?php if ($hubRelated !== []): ?>
            <section class="pcat-spec"><h2>Povezani modeli</h2><ul>
                <?php foreach ($hubRelated as $rel): ?><li><a href="<?= h($rel['url']) ?>"><?= h($rel['name']) ?></a></li><?php endforeach; ?>
            </ul></section>
        <?php endif; ?>
        <p><a class="btn-sm btn-sm-primary" href="<?= h($postPrefill) ?>">Prodaješ <?= h((string)$model['name']) ?>? Postavi oglas besplatno</a></p>
        <?php seoRenderFaq($modelFaq, 'Pitanja o modelu ' . (string)$model['name']); ?>
    </div>
</div>
<?php require __DIR__ . '/layout-end.php'; ?>
