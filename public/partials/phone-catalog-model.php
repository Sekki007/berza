<?php

declare(strict_types=1);

/** @var array $model */

$offersByModel = phoneCatalogOffersByModel();
$offers = $offersByModel[$model['id']] ?? [];
usort($offers, static function (array $a, array $b): int {
    return strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? ''));
});
$stats = phoneCatalogPriceStats($offers);
$condStats = phoneCatalogConditionStats($offers);
$hasUsedAndNew = ((int)$condStats['used']['fixed'] > 0) && ((int)$condStats['new']['fixed'] > 0);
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
$activePage = 'katalog';
$bodyClass = 'page-phone-catalog page-phone-model';
$showSearch = true;
$ogType = 'product';
$label = $model['brand'] . ' ' . $model['name'];
$sources = phoneCatalogSourcesForModel($model);
$relatedModels = phoneCatalogRelatedModels($model, $offersByModel, 6);
$postHref = '/postavi-oglas?katalog=' . rawurlencode((string)$model['id']);
if (!isLoggedIn()) {
    $postHref = '/prijava?next=' . rawurlencode('/postavi-oglas?katalog=' . rawurlencode((string)$model['id']));
}

$thumb = '';
$thumbAlt = $label;
foreach ($offers as $offerAd) {
    $public = phoneCatalogPublicOffer($offerAd);
    if ($public['image'] !== '') {
        $thumb = $public['image'];
        $thumbAlt = $label . ' — ' . $public['title'];
        break;
    }
}
if ($thumb !== '') {
    $pageImage = absoluteUrl($thumb);
    $thumbPath = strtolower((string)(parse_url($thumb, PHP_URL_PATH) ?: ''));
    if (str_ends_with($thumbPath, '.webp')) {
        $ogImageType = 'image/webp';
    } elseif (str_ends_with($thumbPath, '.png')) {
        $ogImageType = 'image/png';
    } else {
        $ogImageType = 'image/jpeg';
    }
    $ogImageWidth = 640;
    $ogImageHeight = 640;
}

$isPhoneModel = !function_exists('phoneCatalogModelIsPhone') || phoneCatalogModelIsPhone($model);
$faqItems = [];
if ($isPhoneModel) {
    if ((int)$stats['fixed'] > 0) {
        $faqPriceAnswer = 'Trenutna medijana cene za ' . $label . ' na ' . seoSiteName() . ' iznosi '
            . phoneCatalogFormatEur((float)$stats['median']) . ', dok se fiksne cene u aktivnim oglasima kreću od '
            . phoneCatalogFormatEur((float)$stats['min']) . ' do ' . phoneCatalogFormatEur((float)$stats['max'])
            . ' u zavisnosti od memorije, stanja baterije i garancije.';
    } else {
        $faqPriceAnswer = 'Cena za ' . $label . ' zavisi od stanja, kapaciteta memorije i garancije. Kada se pojave oglasi sa fiksnom cenom, na ovoj stranici se automatski prikazuju najniža, srednja i najviša cena.';
    }
    $faqItems = [
        [
            'q' => 'Koja je realna cena za polovan ' . $label . ' u Srbiji?',
            'a' => $faqPriceAnswer,
        ],
        [
            'q' => 'Na šta treba paziti pri kupovini polovnog ' . $label . '?',
            'a' => 'Pre kupovine proveri stanje baterije (Battery Health), da li su svi delovi originalni, da li telefon radi sa SIM/eSIM karticom domaćih operatera i obavezno proveri IMEI broj i da li je nalog (iCloud / Google) odjavljen.',
        ],
        [
            'q' => 'Kako da procenim koliko vredi moj ' . $label . '?',
            'a' => 'Na stranici za procenu vrednosti telefona na ' . seoSiteName() . ' možeš besplatno da uporediš svoj uređaj sa aktivnim oglasima po memoriji, stanju i garanciji.',
        ],
    ];
}

$productSchema = [
    '@context' => 'https://schema.org',
    '@type' => 'Product',
    'name' => $label,
    'brand' => ['@type' => 'Brand', 'name' => $model['brand']],
    'url' => $canonicalUrl,
    'description' => $pageDescription,
    'category' => 'Telefon',
];
if ($thumb !== '') {
    $productSchema['image'] = absoluteUrl($thumb);
}
if ($stats['fixed'] > 0) {
    $productSchema['offers'] = [
        '@type' => 'AggregateOffer',
        'lowPrice' => $stats['min'],
        'highPrice' => $stats['max'],
        'offerCount' => $stats['fixed'],
        'priceCurrency' => 'EUR',
        'availability' => 'https://schema.org/InStock',
    ];
}

$breadcrumbSchema = [
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Početna', 'item' => absoluteUrl('/')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Katalog telefona', 'item' => absoluteUrl('/katalog')],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $model['brand'], 'item' => absoluteUrl('/katalog?' . http_build_query(['brand' => [$model['brand']]]))],
        ['@type' => 'ListItem', 'position' => 4, 'name' => $label, 'item' => $canonicalUrl],
    ],
];

$jsonLd = [$productSchema, $breadcrumbSchema];
if ($faqItems !== []) {
    $jsonLd[] = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => array_map(static fn(array $item): array => [
            '@type' => 'Question',
            'name' => $item['q'],
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => $item['a'],
            ],
        ], $faqItems),
    ];
}

$specGroups = [];
foreach ($model['specs'] as $row) {
    $specGroups[$row['group'] !== '' ? $row['group'] : 'Specifikacije'][] = $row;
}

$activeStorage = phoneCatalogNormalizeStorage((string)($_GET['storage'] ?? ''));
$modelBaseUrl = phoneCatalogUrl($model);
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
$activeFilterCount = 0;
foreach (['condition', 'storage', 'min_battery', 'garancija', 'grad', 'sim'] as $fk) {
    if (trim((string)($_GET[$fk] ?? '')) !== '') {
        $activeFilterCount++;
    }
}
if ($offerSort !== 'newest') {
    $activeFilterCount++;
}

$statsPayload = null;
if ($hasUsedAndNew) {
    $makeStatView = static function (array $s, string $labelPlural, string $labelSingle): array {
        $scale = 50;
        if ($s['min'] !== null && $s['max'] !== null && $s['min'] < $s['max'] && $s['median'] !== null) {
            $scale = max(0, min(100, (int)round(((float)$s['median'] - (float)$s['min']) / ((float)$s['max'] - (float)$s['min']) * 100)));
        }
        return [
            'active' => (int)$s['active'],
            'label' => (int)$s['active'] === 1 ? $labelSingle : $labelPlural,
            'min' => $s['min'] !== null ? phoneCatalogFormatEur((float)$s['min']) : '—',
            'median' => $s['median'] !== null ? phoneCatalogFormatEur((float)$s['median']) : '—',
            'max' => $s['max'] !== null ? phoneCatalogFormatEur((float)$s['max']) : '—',
            'scale' => $scale,
            'note' => phoneCatalogRecognitionNote((int)$s['active'], (int)$s['fixed']),
        ];
    };
    $statsPayload = [
        'all' => $makeStatView($stats, 'aktivnih oglasa', 'aktivan oglas'),
        'used' => $makeStatView($condStats['used'], 'polovnih oglasa', 'polovan oglas'),
        'new' => $makeStatView($condStats['new'], 'novih oglasa', 'nov oglas'),
    ];
}

require __DIR__ . '/layout-start.php';
?>
<div class="pcat pcat-model">
    <nav class="pcat-bc" aria-label="Putanja">
        <a href="/">Početna</a> · <a href="/katalog">Katalog telefona</a> · <a href="/katalog?<?= h(http_build_query(['brand' => [$model['brand']]])) ?>"><?= h($model['brand']) ?></a> · <span><?= h($model['name']) ?></span>
    </nav>

    <header class="pcat-model-head">
        <div class="pcat-model-top">
            <div class="pcat-model-photo">
                <?php if ($thumb !== ''): ?>
                    <img src="<?= h($thumb) ?>" alt="<?= h($thumbAlt) ?>" width="640" height="640" decoding="async">
                    <p>Fotografija je iz povezanog oglasa, nije službena slika proizvođača.</p>
                <?php else: ?>
                    <span class="pcat-placeholder pcat-placeholder-lg" aria-hidden="true"><?= h(mb_strtoupper(mb_substr($model['brand'], 0, 1))) ?></span>
                    <p>Nema službene slike ni fotografije iz oglasa.</p>
                <?php endif; ?>
            </div>
            <div class="pcat-model-info">
                <p class="pcat-kicker"><?= h($model['brand']) ?></p>
                <h1><?= h($label) ?></h1>
                <?php if ($model['colors'] !== []): ?>
                    <ul class="pcat-colors" aria-label="Boje modela">
                        <?php foreach ($model['colors'] as $color): ?>
                            <li><?= h($color) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <?php if ($model['variants'] !== []): ?>
                    <div class="pcat-mem pcat-mem-links" role="group" aria-label="Filtriraj po memoriji">
                        <?php if ($activeStorage !== ''): ?>
                            <a class="pcat-mem-chip" href="<?= h($modelBaseUrl) ?>#pcat-ads-title">Sve</a>
                        <?php endif; ?>
                        <?php foreach ($model['variants'] as $variant): ?>
                            <?php
                            $vStorage = (string)$variant['storage'];
                            $vNorm = phoneCatalogNormalizeStorage($vStorage);
                            $isClickable = in_array($vNorm, $facets['storages'], true);
                            $isOn = $activeStorage !== '' && $activeStorage === $vNorm;
                            ?>
                            <?php if ($isClickable): ?>
                                <a class="pcat-mem-chip<?= $isOn ? ' is-on' : '' ?>" href="<?= h($modelBaseUrl . '?' . http_build_query(['storage' => $vNorm]) . '#pcat-ads-title') ?>" title="Prikaži oglase sa <?= h($vStorage) ?>"><?= h($vStorage) ?></a>
                            <?php else: ?>
                                <span class="pcat-mem-chip is-static" title="Kapacitet iz specifikacije"><?= h($vStorage) ?></span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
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
                    <p class="pcat-missing">Specifikacije nisu unete. Za ovaj model imamo proveren identitet bez izmišljenih brojki.</p>
                <?php endif; ?>
            </div>
        </div>

        <aside class="pcat-stats" aria-label="Aktivni oglasi"<?= $statsPayload !== null ? ' data-pcat-stats="' . h((string)json_encode($statsPayload, JSON_UNESCAPED_UNICODE)) . '"' : '' ?>>
            <?php if ($stats['active'] < 1): ?>
                <p class="pcat-stats-empty"><?= h(phoneCatalogEmptyOffersText($label)) ?></p>
            <?php else: ?>
                <div class="pcat-stats-head">
                    <p class="pcat-stats-count"><strong data-stat-active><?= (int)$stats['active'] ?></strong> <span data-stat-label><?= $stats['active'] === 1 ? 'aktivan oglas' : 'aktivnih oglasa' ?></span></p>
                    <?php if ($hasUsedAndNew): ?>
                        <div class="pcat-cond-tabs" role="tablist" aria-label="Stanje uređaja">
                            <button type="button" class="is-on" data-stat-tab="all" role="tab" aria-selected="true">Svi</button>
                            <button type="button" data-stat-tab="used" role="tab" aria-selected="false">Polovan</button>
                            <button type="button" data-stat-tab="new" role="tab" aria-selected="false">Nov</button>
                        </div>
                    <?php endif; ?>
                </div>
                <p class="pcat-stats-sub"><?= h($label) ?> na <?= h(seoSiteName()) ?></p>
                <?php if ($stats['fixed'] > 0): ?>
                    <dl class="pcat-stats-grid">
                        <div><dt>Najniža</dt><dd data-stat-min><?= h(phoneCatalogFormatEur((float)$stats['min'])) ?></dd></div>
                        <div class="pcat-stats-median"><dt>Medijana</dt><dd data-stat-median><?= h(phoneCatalogFormatEur((float)$stats['median'])) ?></dd></div>
                        <div><dt>Najviša</dt><dd data-stat-max><?= h(phoneCatalogFormatEur((float)$stats['max'])) ?></dd></div>
                    </dl>
                    <?php if ($stats['min'] !== null && $stats['max'] !== null && $stats['min'] < $stats['max'] && $stats['median'] !== null): ?>
                        <?php $scale = (int)round(((float)$stats['median'] - (float)$stats['min']) / ((float)$stats['max'] - (float)$stats['min']) * 100); ?>
                        <div class="pcat-scale" aria-hidden="true"><i data-stat-scale style="left:<?= max(0, min(100, $scale)) ?>%"></i></div>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="pcat-price pcat-price-open">Po dogovoru</p>
                <?php endif; ?>
                <p class="pcat-stats-note" data-stat-note><?= h(phoneCatalogRecognitionNote((int)$stats['active'], (int)$stats['fixed'])) ?></p>
            <?php endif; ?>
            <div class="pcat-stats-actions">
                <?php if ($stats['active'] > 0): ?>
                    <a class="pcat-btn" href="#pcat-ads-title">Pogledaj <?= (int)$stats['active'] ?> <?= $stats['active'] === 1 ? 'oglas' : 'oglasa' ?></a>
                <?php endif; ?>
                <div class="pcat-stats-subactions">
                    <a class="pcat-btn<?= $stats['active'] > 0 ? ' pcat-btn-ghost' : '' ?>" href="<?= h($postHref) ?>">Prodaj svoj <?= h($model['name']) ?></a>
                    <?php if ((int)$stats['fixed'] > 0): ?>
                        <a class="pcat-btn pcat-btn-subtle" href="<?= h('/procena?model=' . rawurlencode((string)$model['id'])) ?>">Proceni vrednost →</a>
                    <?php endif; ?>
                </div>
            </div>
            <details class="pcat-method">
                <summary>ⓘ Kako računamo cene?</summary>
                <p><?= h(phoneCatalogPriceMethodology()) ?></p>
            </details>
        </aside>
    </header>

    <nav class="pcat-quick-tabs" aria-label="Sekcije modela">
        <a href="#pcat-ads-title" class="is-on">Oglasi<?= $stats['active'] > 0 ? ' (' . (int)$stats['active'] . ')' : '' ?></a>
        <a href="#pcat-spec-title">Specifikacije</a>
        <?php if (count($priceSeries) >= 2): ?>
            <a href="#pcat-history-title">Trend cena</a>
        <?php endif; ?>
        <?php if ($relatedModels !== []): ?>
            <a href="#pcat-related-title">Slični</a>
        <?php endif; ?>
        <?php if ($faqItems !== []): ?>
            <a href="#pcat-guide-title">Vodič</a>
        <?php endif; ?>
    </nav>

    <?php if (count($priceSeries) >= 2): ?>
    <?php
    $phNow = (int)end($priceSeries)['median'];
    $phPct = $priceSummary['pct'] ?? 0;
    $phChartTitle = 'Srednja tražena cena za ' . $label . ' po mesecima';
    ?>
    <section class="form-card pcat-history-card" aria-labelledby="pcat-history-title">
        <div class="ph-card">
            <div class="ph-side">
                <h2 id="pcat-history-title">Koliko vredi <?= h($label) ?> polovan?</h2>
                <span class="ph-kicker">Srednja cena u oglasima danas</span>
                <strong class="ph-now"><?= h(priceEstimateFormatEur($phNow)) ?></strong>
                <?php if ($priceSummary !== null): ?>
                    <span class="ph-badge<?= $phPct < 0 ? ' is-down' : ($phPct > 0 ? ' is-up' : '') ?>">
                        <?= $phPct < 0 ? '↓' : ($phPct > 0 ? '↑' : '→') ?> <?= $phPct === 0 ? 'bez promene' : (($phPct > 0 ? '+' : '−') . abs($phPct) . '%') ?> za <?= (int)$priceSummary['months_back'] === 1 ? 'mesec dana' : (int)$priceSummary['months_back'] . ' meseca' ?>
                    </span>
                    <?php
                    $phMonthNames = ['jan' => 'januaru', 'feb' => 'februaru', 'mar' => 'martu', 'apr' => 'aprilu', 'maj' => 'maju', 'jun' => 'junu', 'jul' => 'julu', 'avg' => 'avgustu', 'sep' => 'septembru', 'okt' => 'oktobru', 'nov' => 'novembru', 'dec' => 'decembru'];
                    [$phMon, $phYear] = array_pad(explode(' ', (string)$priceSummary['then_label']), 2, '');
                    ?>
                    <span class="ph-then">U <?= h(($phMonthNames[$phMon] ?? $phMon) . ' ' . $phYear) ?>: <strong><?= h(priceEstimateFormatEur((int)$priceSummary['then'])) ?></strong></span>
                <?php endif; ?>
                <?php if ((int)$stats['fixed'] > 0): ?>
                    <span class="ph-range"><?= (float)$stats['min'] === (float)$stats['max'] ? 'Danas ' . h(phoneCatalogFormatEur((float)$stats['min'])) : 'Danas od ' . h(phoneCatalogFormatEur((float)$stats['min'])) . ' do ' . h(phoneCatalogFormatEur((float)$stats['max'])) ?> · <?= (int)$stats['fixed'] ?> <?= (int)$stats['fixed'] === 1 ? 'oglas' : 'oglasa' ?></span>
                    <a class="ph-cta" href="<?= h('/procena?model=' . rawurlencode((string)$model['id'])) ?>">Proceni svoj telefon</a>
                <?php endif; ?>
            </div>
            <div class="ph-chart">
                <div class="ph-wide"><?= priceHistoryChartSvg($priceSeries, $phChartTitle, 760, 250) ?></div>
                <div class="ph-narrow"><?= priceHistoryChartSvg($priceSeries, $phChartTitle, 380, 200) ?></div>
                <details class="pcat-ph-details">
                    <summary>Tabela po mesecima</summary>
                    <div class="pcat-ph-table-wrap">
                        <table class="table pcat-ph-table">
                            <thead>
                                <tr>
                                    <th>Mesec</th>
                                    <th class="is-num">Srednja cena</th>
                                    <th class="is-num">Oglasa</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_reverse($priceSeries) as $pt): ?>
                                    <tr>
                                        <td><?= h($pt['label']) ?></td>
                                        <td class="is-num"><strong><?= h(priceEstimateFormatEur((int)$pt['median'])) ?></strong></td>
                                        <td class="is-num"><?= (int)$pt['n'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </details>
                <p class="ph-footnote">Srednja tražena cena u oglasima na <?= h(seoSiteName()) ?>, sve memorije i stanja, bez „po dogovoru“, „za delove“ i meseci sa samo jednim oglasom. Stvarne prodajne cene su obično nešto niže.</p>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <div class="pcat-model-main">
        <section class="pcat-ads" aria-labelledby="pcat-ads-title">
            <div class="pcat-results-bar">
                <h2 id="pcat-ads-title">Aktivni oglasi<?php if ($stats['active'] > 0): ?> <span><?= count($visibleOffers) ?><?= $filtersOn ? ' / ' . (int)$stats['active'] : '' ?></span><?php endif; ?></h2>
                <?php if ($filtersOn || $offerSort !== 'newest'): ?>
                    <a class="pcat-clear-filters" href="<?= h($modelBaseUrl) ?>#pcat-ads-title">Poništi filtere</a>
                <?php endif; ?>
            </div>
            <?php
            $showOfferFilters = $facets['storages'] !== [] || $facets['conditions'] !== [] || $facets['cities'] !== [] || $facets['sims'] !== [] || $facets['battery'] || $facets['warranty'] || $stats['active'] > 1;
            ?>
            <?php if ($showOfferFilters && $stats['active'] > 0): ?>
                <details class="pcat-offer-filters-box"<?= $activeFilterCount > 0 ? ' open' : '' ?>>
                    <summary>⚙ Filteri i sortiranje<?= $activeFilterCount > 0 ? ' (' . $activeFilterCount . ')' : '' ?></summary>
                    <form class="pcat-offer-filters" method="get" action="<?= h($modelBaseUrl) ?>#pcat-ads-title">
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
                                        <option value="<?= h($storage) ?>" <?= $activeStorage === $storage ? 'selected' : '' ?>><?= h($storage) ?></option>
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
                        <?php if ($filtersOn || $offerSort !== 'newest'): ?><a class="pcat-filter-reset" href="<?= h($modelBaseUrl) ?>#pcat-ads-title">Poništi</a><?php endif; ?>
                    </form>
                </details>
            <?php endif; ?>

            <?php if ($stats['active'] < 1): ?>
                <p class="pcat-empty">
                    <?= h(phoneCatalogEmptyOffersText($label)) ?> Možeš prvi da postaviš oglas za ovaj model
                    ili <a href="/oglasi?q=<?= rawurlencode($label) ?>">pretražiš sve oglase za „<?= h($label) ?>”</a>.
                </p>
            <?php elseif ($visibleOffers === []): ?>
                <p class="pcat-empty">Nema aktivnih oglasa za izabrane filtere. <a href="<?= h($modelBaseUrl) ?>#pcat-ads-title">Prikaži sve oglase</a>.</p>
            <?php else: ?>
                <ul class="pcat-ad-list">
                    <?php foreach ($visibleOffers as $offerAd): ?>
                        <?php $offer = phoneCatalogPublicOffer($offerAd); ?>
                        <li>
                            <a class="pcat-ad" href="<?= h($offer['href']) ?>">
                                <span class="pcat-ad-photo">
                                    <?php if ($offer['image'] !== ''): ?>
                                        <img src="<?= h($offer['image']) ?>" alt="<?= h($offer['title']) ?>" width="110" height="110" loading="lazy" decoding="async">
                                    <?php endif; ?>
                                </span>
                                <span class="pcat-ad-copy">
                                    <strong><?= h($offer['title']) ?></strong>
                                    <span class="pcat-tags">
                                        <?php if ($offer['condition'] !== ''): ?><span class="is-cond"><?= h($offer['condition']) ?></span><?php endif; ?>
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
                                    <span>Otvori oglas →</span>
                                </span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <aside class="pcat-model-side">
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
                    <?php if ($aiSpecSources !== []): ?>
                        <p class="pcat-ai-note">
                            Napomena: <?= $aiOnlySpecs ? 'specifikacije su' : 'deo specifikacija je' ?> <?= $aiOnlySpecs ? 'automatski popunjene veštačkom inteligencijom' : 'automatski popunjen veštačkom inteligencijom' ?> — pre kupovine potvrdi detalje sa prodavcem.
                        </p>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if ($sources !== []): ?>
                    <details class="pcat-sources-box">
                        <summary>Izvori podataka (<?= count($sources) ?>)</summary>
                        <ul class="pcat-sources">
                            <?php foreach ($sources as $source): ?>
                                <li>
                                    <a href="<?= h($source['url']) ?>" target="_blank" rel="noopener noreferrer"><?= h($source['publisher'] . ' — ' . $source['title']) ?></a>
                                    <?php if ($source['note'] !== ''): ?><span><?= h($source['note']) ?></span><?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </details>
                <?php endif; ?>
            </section>

            <?php if ($relatedModels !== []): ?>
                <section class="pcat-related" aria-labelledby="pcat-related-title">
                    <h2 id="pcat-related-title">Slični modeli</h2>
                    <ul class="pcat-related-list">
                        <?php foreach ($relatedModels as $rel): ?>
                            <?php
                            $rm = $rel['model'];
                            $rs = $rel['stats'];
                            ?>
                            <li>
                                <a href="<?= h(phoneCatalogUrl($rm)) ?>">
                                    <span class="pcat-related-name">
                                        <strong><?= h($rm['brand'] . ' ' . $rm['name']) ?></strong>
                                        <small><?= (int)$rs['active'] === 1 ? '1 oglas' : ((int)$rs['active'] . ' oglasa') ?></small>
                                    </span>
                                    <span class="pcat-related-price">
                                        <?php if ((int)$rs['fixed'] > 0 && $rs['median'] !== null): ?>
                                            <b>~<?= h(phoneCatalogFormatEur((float)$rs['median'])) ?></b>
                                            <small>medijana</small>
                                        <?php elseif ((int)$rs['active'] > 0): ?>
                                            <b>Po dogovoru</b>
                                        <?php else: ?>
                                            <small>Katalog →</small>
                                        <?php endif; ?>
                                    </span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endif; ?>
        </aside>
    </div>

    <?php if ($faqItems !== []): ?>
        <section class="pcat-guide" aria-labelledby="pcat-guide-title">
            <h2 id="pcat-guide-title">Vodič za kupovinu polovnog <?= h($label) ?></h2>
            <div class="pcat-guide-grid">
                <div class="pcat-guide-card">
                    <strong>1. Baterija i originalni delovi</strong>
                    <p>Proveri Battery Health i broj ciklusa punjenja, kao i da li telefon prijavljuje zamenjen ekran ili bateriju.</p>
                </div>
                <div class="pcat-guide-card">
                    <strong>2. Provera IMEI i naloga</strong>
                    <p>Uveri se da je uređaj odjavljen sa iCloud/Google naloga i uradi <a href="/provera-imei">besplatnu IMEI proveru →</a></p>
                </div>
                <div class="pcat-guide-card">
                    <strong>3. Uporedi realnu tržišnu cenu</strong>
                    <p>Pre dogovora uporedi traženu cenu sa medijanom na sajtu ili <a href="<?= h('/procena?model=' . rawurlencode((string)$model['id'])) ?>">proceni vrednost modela →</a></p>
                </div>
            </div>

            <div class="pcat-faq">
                <h3>Česta pitanja za <?= h($label) ?></h3>
                <?php foreach ($faqItems as $idx => $faq): ?>
                    <details<?= $idx === 0 ? ' open' : '' ?>>
                        <summary><?= h($faq['q']) ?></summary>
                        <p><?= h($faq['a']) ?></p>
                    </details>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>
<script>
(function () {
    // Otvori filtere automatski na desktopu, a na mobilnom ih drži sklopljene osim kad su aktivni.
    var filterBox = document.querySelector('.pcat-offer-filters-box');
    if (filterBox && window.matchMedia('(min-width: 720px)').matches) {
        filterBox.open = true;
    }

    // Prebacivanje Svi / Polovan / Nov u hero statistici cena.
    var statsEl = document.querySelector('.pcat-stats[data-pcat-stats]');
    if (statsEl) {
        try {
            var data = JSON.parse(statsEl.getAttribute('data-pcat-stats') || '{}');
            var tabs = statsEl.querySelectorAll('[data-stat-tab]');
            tabs.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var key = btn.getAttribute('data-stat-tab');
                    var item = data[key];
                    if (!item) return;
                    tabs.forEach(function (b) {
                        var on = b === btn;
                        b.classList.toggle('is-on', on);
                        b.setAttribute('aria-selected', on ? 'true' : 'false');
                    });
                    var setText = function (sel, val) {
                        var node = statsEl.querySelector(sel);
                        if (node) node.textContent = val;
                    };
                    setText('[data-stat-active]', String(item.active));
                    setText('[data-stat-label]', item.label);
                    setText('[data-stat-min]', item.min);
                    setText('[data-stat-median]', item.median);
                    setText('[data-stat-max]', item.max);
                    setText('[data-stat-note]', item.note);
                    var scaleNode = statsEl.querySelector('[data-stat-scale]');
                    if (scaleNode) scaleNode.style.left = item.scale + '%';
                });
            });
        } catch (e) {}
    }
})();
</script>
<?php require __DIR__ . '/layout-end.php'; ?>
