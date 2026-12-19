<?php

declare(strict_types=1);

/**
 * /procena — koliko vredi tvoj telefon, iz oglasa na KupiTelefon.
 * Forma ide preko GET-a, pa se procena može podeliti linkom, a na klijentu
 * se rezultat ažurira uživo preko ?format=json bez ponovnog učitavanja stranice.
 */

require_once dirname(__DIR__) . '/config/bootstrap.php';

$offersByModel = phoneCatalogOffersByModel();
$modelOptions = priceEstimateModelOptions($offersByModel);
$conditions = priceEstimateConditions();
$bands = priceEstimateBatteryBands();
$adjustments = priceEstimateAdjustments();

$in = [
    'model' => trim((string)($_GET['model'] ?? '')),
    'storage' => trim((string)($_GET['memorija'] ?? '')),
    'condition' => (string)($_GET['stanje'] ?? 'like'),
    'battery' => (string)($_GET['baterija'] ?? 'unknown'),
    'adj' => array_values(array_map('strval', (array)($_GET['dodatno'] ?? []))),
    'locked' => !empty($_GET['zakljucan']),
];
if (!isset($conditions[$in['condition']])) {
    $in['condition'] = 'like';
}
if (!isset($bands[$in['battery']])) {
    $in['battery'] = 'unknown';
}
$typed = trim(mb_substr((string)($_GET['q'] ?? ''), 0, 80));
if ($in['model'] === '' && $typed !== '') {
    // Ukucano bez klika na predlog: nađi model po nazivu.
    $in['model'] = priceEstimateResolveQuery($typed, $modelOptions);
}

$selectedLabel = '';
foreach ($modelOptions as $opt) {
    if ($opt['id'] === $in['model']) {
        $selectedLabel = $opt['brand'] . ' ' . $opt['name'];
        break;
    }
}

$hasModelParam = $in['model'] !== '' && $selectedLabel !== '';
$submitted = (isset($_GET['proceni']) && ($in['model'] !== '' || $typed !== '')) || $hasModelParam;
$result = $submitted ? priceEstimate($in, $offersByModel[$in['model']] ?? []) : null;
if ($result !== null && empty($result['ok']) && ($result['reason'] ?? '') === 'model' && $typed !== '') {
    $result['message'] = 'Nismo našli „' . $typed . '“ među telefonima sa oglasima. Probaj kraće (npr. „iPhone 13“, „S23“) ili izaberi iz predloga.';
}

/**
 * Renderuje unutrašnji HTML kartice sa rezultatom procene (koristi se i za SSR i za live JSON).
 *
 * @param array<string,mixed> $result
 */
$renderResultInner = static function (array $result): string {
    ob_start();
    if (empty($result['ok'])): ?>
        <h2 class="pr-res-empty-title"><?= ($result['reason'] ?? '') === 'locked' ? 'Zaključan telefon' : 'Nema dovoljno podataka' ?></h2>
        <p class="pr-res-empty-msg"><?= h((string)$result['message']) ?></p>
        <div class="pr-res-actions">
            <?php if (!empty($result['model'])): ?>
                <a class="pr-btn-primary" href="<?= h('/postavi-oglas?katalog=' . rawurlencode((string)$result['model']['id'])) ?>">Postavi oglas za <?= h($result['model']['brand'] . ' ' . $result['model']['name']) ?></a>
                <a class="pr-btn-ghost" href="<?= h(phoneCatalogUrl($result['model'])) ?>">Pogledaj model u katalogu</a>
            <?php endif; ?>
            <?php if (($result['reason'] ?? '') === 'locked'): ?>
                <a class="pr-btn-ghost" href="/provera-imei">Besplatna IMEI provera →</a>
            <?php endif; ?>
        </div>
    <?php else:
        $label = $result['model']['brand'] . ' ' . $result['model']['name'] . ($result['storage'] !== '' ? ' ' . $result['storage'] : '');
        $postUrl = '/postavi-oglas?katalog=' . rawurlencode((string)$result['model']['id'])
            . '&cena=' . (int)$result['value']
            . ($result['storage'] !== '' ? '&memorija=' . rawurlencode($result['storage']) : '');
        ?>
        <p class="pr-res-kicker"><?= h($label) ?> vredi otprilike</p>
        <p class="pr-res-range"><?= h(priceEstimateFormatEur($result['low'])) ?> – <?= h(priceEstimateFormatEur($result['high'])) ?></p>
        <p class="pr-res-summary">
            Preporučena cena za oglas: <strong><?= h(priceEstimateFormatEur($result['value'])) ?></strong>
            · za brzu prodaju: <strong><?= h(priceEstimateFormatEur($result['quick_sale'])) ?></strong>
        </p>
        <p class="pr-res-confidence">
            Pouzdanost: <strong><?= h($result['confidence']) ?></strong>
            · na osnovu <?= (int)$result['count'] ?> <?= (int)$result['count'] === 1 ? 'oglasa' : 'oglasa' ?><?= !empty($result['mixed_storage']) ? ' (sve memorije, za ovu memoriju ima malo oglasa)' : '' ?>
        </p>
        <?php if (!empty($result['defects'])): ?>
            <p class="pr-repair-tip">
                Ponekad se isplati popraviti telefon pre prodaje — <a href="/servisi">proveri cenu popravke u servisu →</a>
            </p>
        <?php endif; ?>
        <div class="pr-res-actions">
            <a class="pr-btn-primary" href="<?= h($postUrl) ?>">Postavi oglas za <?= h(priceEstimateFormatEur($result['value'])) ?></a>
            <a class="pr-btn-ghost" href="<?= h(phoneCatalogUrl($result['model'])) ?>">Svi oglasi za ovaj model</a>
        </div>
        <details class="pr-breakdown">
            <summary>Kako smo izračunali</summary>
            <table class="table pr-breakdown-table">
                <tbody>
                    <?php foreach ($result['lines'] as $line): ?>
                        <tr>
                            <td><?= h($line['label']) ?></td>
                            <td class="is-num<?= $line['pct'] !== null && $line['pct'] < 0 ? ' is-neg' : ($line['pct'] !== null && $line['pct'] > 0 ? ' is-pos' : '') ?>">
                                <?= $line['value'] !== null ? h((string)$line['value']) : ($line['pct'] == 0 ? '0%' : ($line['pct'] > 0 ? '+' : '−') . (int)round(abs($line['pct']) * 100) . '%') ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="is-total">
                        <td><strong>Procena</strong></td>
                        <td class="is-num"><strong><?= h(priceEstimateFormatEur($result['value'])) ?></strong></td>
                    </tr>
                </tbody>
            </table>
            <p class="pr-breakdown-note">Računamo samo iz aktivnih oglasa sa cenom (bez „po dogovoru“, prodatih i „za delove“). To su tražene cene; stvarna prodajna je obično nešto niža. Nije ponuda za otkup.</p>
        </details>
        <?php if (!empty($result['similar'])): ?>
            <h3 class="pr-similar-title">Slični oglasi</h3>
            <div class="pr-similar-grid">
                <?php foreach ($result['similar'] as $simAd): ?>
                    <?php $o = phoneCatalogPublicOffer($simAd); ?>
                    <a class="pr-similar-card" href="<?= h($o['href']) ?>">
                        <?php if ($o['image'] !== ''): ?>
                            <img src="<?= h($o['image']) ?>" alt="<?= h($o['title']) ?>" width="64" height="64" loading="lazy" decoding="async">
                        <?php endif; ?>
                        <span class="pr-similar-copy">
                            <span class="pr-similar-name"><?= h($o['title']) ?></span>
                            <strong class="pr-similar-price"><?= h($o['price_label']) ?></strong>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif;
    endif;
    return (string)ob_get_clean();
};

// Live JSON odgovor za trenutno ažuriranje bez ponovnog učitavanja stranice.
if (($_GET['format'] ?? '') === 'json') {
    header('Content-Type: application/json; charset=UTF-8');
    header('X-Robots-Tag: noindex, follow');
    $liveTitle = $selectedLabel !== '' && $result && !empty($result['ok'])
        ? 'Koliko vredi ' . $selectedLabel . ' polovan? Procena | ' . seoSiteName()
        : 'Procena vrednosti telefona – koliko vredi polovan? | ' . seoSiteName();
    echo json_encode([
        'ok' => $result !== null && !empty($result['ok']),
        'has_result' => $result !== null,
        'title' => $liveTitle,
        'html' => $result !== null ? $renderResultInner($result) : '',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Memorije po modelu (za izbor u formi).
$storageMap = [];
foreach ($modelOptions as $opt) {
    $m = phoneCatalogModel($opt['id']);
    $list = [];
    foreach (($m['variants'] ?? []) as $v) {
        $list[$v['storage']] = true;
    }
    foreach (priceEstimateComparables($offersByModel[$opt['id']] ?? []) as $c) {
        if ($c['storage'] !== '') {
            $list[$c['storage']] = true;
        }
    }
    $keys = array_keys($list);
    usort($keys, static fn($a, $b) => phoneCatalogStorageBytes($a) <=> phoneCatalogStorageBytes($b));
    $storageMap[$opt['id']] = $keys;
}
$currentStorages = $storageMap[$in['model']] ?? [];

$popularModels = $modelOptions;
usort($popularModels, static function (array $a, array $b): int {
    return ((int)$b['count'] <=> (int)$a['count']) ?: strcmp((string)$a['name'], (string)$b['name']);
});
$popularModels = array_slice($popularModels, 0, 12);

$faqItems = [
    [
        'q' => 'Kako se računa procena vrednosti polovnog telefona?',
        'a' => 'Procena se izračunava iz srednje cene (medijane) aktivnih oglasa istog modela i memorije na ' . seoSiteName() . ', a zatim se koriguje prema stanju uređaja, zdravlju baterije, oštećenjima i dodatnoj opremi (kutija, račun/garancija).',
    ],
    [
        'q' => 'Da li je procena ponuda za otkup telefona?',
        'a' => 'Ne — procena služi kao realan orijentir za postavljanje oglasa ili kupovinu u Srbiji. Oglasi „po dogovoru“, prodati uređaji i telefoni za delove ne ulaze u obračun.',
    ],
    [
        'q' => 'Zašto zdravlje baterije (Battery Health) i oštećenja toliko utiču na cenu?',
        'a' => 'Zamena ekrana, zadnjeg stakla ili dotrajale baterije ispod 80% predstavlja realan trošak za kupca, pa tržišna vrednost telefona sa oštećenjima pada proporcionalno ceni popravke.',
    ],
    [
        'q' => 'Šta ako je telefon zaključan na iCloud ili Google nalog?',
        'a' => 'Zaključani uređaji se ne procenjuju kao ispravni telefoni jer se ne mogu normalno koristiti. Pre kupovine ili prodaje uvek proveri IMEI status i da li je nalog odjavljen.',
    ],
];

$pageTitle = $selectedLabel !== '' && $result && !empty($result['ok'])
    ? 'Koliko vredi ' . $selectedLabel . ' polovan? Procena | ' . seoSiteName()
    : 'Procena vrednosti telefona – koliko vredi polovan? | ' . seoSiteName();
$pageDescription = 'Besplatna procena vrednosti polovnog telefona iz stvarnih oglasa na ' . seoSiteName()
    . '. Izaberi model, stanje, bateriju i oštećenja i odmah vidi realnu cenu.';
$canonicalUrl = absoluteUrl('/procena');
if ($submitted || $in['model'] !== '' || $typed !== '') {
    $robotsMeta = 'noindex,follow';
}
$activePage = 'procena';
$bodyClass = 'page-procena';

$jsonLd = [
    [
        '@context' => 'https://schema.org',
        '@type' => 'WebApplication',
        'name' => 'Procena vrednosti polovnog telefona — ' . seoSiteName(),
        'url' => $canonicalUrl,
        'applicationCategory' => 'UtilitiesApplication',
        'operatingSystem' => 'All',
        'description' => $pageDescription,
        'offers' => [
            '@type' => 'Offer',
            'price' => '0',
            'priceCurrency' => 'EUR',
        ],
    ],
    [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Početna', 'item' => absoluteUrl('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Procena telefona', 'item' => $canonicalUrl],
        ],
    ],
    [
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
    ],
];

require __DIR__ . '/partials/layout-start.php';
?>
<div class="main-wrap">
    <main class="content pr-wrap">
        <nav class="breadcrumb" aria-label="Putanja"><a href="/">Početna</a> › <span>Procena telefona</span></nav>

        <header class="form-card pr-head">
            <h1>Koliko vredi tvoj telefon?</h1>
            <p>Procena iz stvarnih oglasa na <?= h(seoSiteName()) ?>. Oštećenja, slaba baterija i slomljeno staklo se odbijaju od cene.</p>
        </header>

        <section class="form-card pr-result" id="rezultat" aria-live="polite"<?= $result === null ? ' hidden' : '' ?>>
            <?= $result !== null ? $renderResultInner($result) : '' ?>
        </section>

        <form method="get" action="/procena" class="form-card pr-form" data-pr-form>
            <input type="hidden" name="proceni" value="1">
            <?php if ($modelOptions === []): ?>
                <p style="margin:0;">Procena još nije dostupna — nema oglasa povezanih sa katalogom.</p>
            <?php else: ?>
            <div class="pr-field">
                <label for="pr-q"><strong>1. Model</strong></label>
                <div class="pr-combo">
                    <input id="pr-q" name="q" type="search" value="<?= h($selectedLabel !== '' ? $selectedLabel : $typed) ?>" placeholder="Kucaj model, npr. iPhone 16 ili Galaxy S24" autocomplete="off" spellcheck="false"
                        role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="pr-suggest" data-pr-q>
                    <input type="hidden" name="model" value="<?= h($in['model']) ?>" data-pr-model>
                    <div id="pr-suggest" role="listbox" data-pr-suggest hidden></div>
                </div>
                <span class="pr-hint">Predlažemo telefone za koje imamo aktivne oglase. Nema tvog modela? <a href="/katalog">Pogledaj katalog telefona →</a></span>
            </div>

            <div class="pr-field">
                <label for="pr-storage"><strong>2. Memorija</strong></label>
                <select id="pr-storage" name="memorija" data-pr-storage>
                    <option value="">Ne znam / sve</option>
                    <?php foreach ($currentStorages as $s): ?>
                        <option value="<?= h($s) ?>" <?= $s === phoneCatalogNormalizeStorage($in['storage']) ? 'selected' : '' ?>><?= h($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <fieldset class="pr-fieldset">
                <legend><strong>3. Stanje</strong></legend>
                <div class="pr-cond-grid">
                    <?php foreach ($conditions as $key => $c): ?>
                        <label class="pr-radio-card">
                            <input type="radio" name="stanje" value="<?= h($key) ?>" <?= $in['condition'] === $key ? 'checked' : '' ?>>
                            <span><strong><?= h($c['label']) ?></strong><small><?= h($c['hint']) ?></small></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <div class="pr-field">
                <label for="pr-battery"><strong>4. Baterija (Battery health)</strong></label>
                <select id="pr-battery" name="baterija">
                    <?php foreach ($bands as $key => $b): ?>
                        <option value="<?= h($key) ?>" <?= $in['battery'] === $key ? 'selected' : '' ?>><?= h($b['label']) ?><?= $b['factor'] < 1 ? ' (−' . (int)round((1 - $b['factor']) * 100) . '%)' : '' ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="pr-hint">iPhone: Podešavanja → Baterija → Stanje baterije.</span>
            </div>

            <fieldset class="pr-fieldset">
                <legend><strong>5. Oštećenja</strong> <span class="pr-legend-sub">(odbija se od cene)</span></legend>
                <div class="pr-check-list">
                    <?php foreach ($adjustments as $key => $a): ?>
                        <?php if ($a['group'] !== 'defect') { continue; } ?>
                        <label class="pr-check-row">
                            <input type="checkbox" name="dodatno[]" value="<?= h($key) ?>" <?= in_array($key, $in['adj'], true) ? 'checked' : '' ?>>
                            <span><?= h($a['label']) ?> <em class="is-neg">−<?= (int)round(abs($a['pct']) * 100) ?>%</em></span>
                        </label>
                    <?php endforeach; ?>
                    <label class="pr-check-row">
                        <input type="checkbox" name="zakljucan" value="1" <?= $in['locked'] ? 'checked' : '' ?>>
                        <span>Zaključan na iCloud / Google nalog <em class="is-neg">(ne procenjuje se)</em> · <a href="/provera-imei">Proveri IMEI</a></span>
                    </label>
                </div>
            </fieldset>

            <fieldset class="pr-fieldset">
                <legend><strong>6. Uz telefon</strong></legend>
                <div class="pr-check-list">
                    <?php foreach ($adjustments as $key => $a): ?>
                        <?php if ($a['group'] !== 'extra') { continue; } ?>
                        <label class="pr-check-row">
                            <input type="checkbox" name="dodatno[]" value="<?= h($key) ?>" <?= in_array($key, $in['adj'], true) ? 'checked' : '' ?>>
                            <span><?= h($a['label']) ?> <em class="is-pos">+<?= (int)round($a['pct'] * 100) ?>%</em></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <button type="submit" class="pr-submit">Proceni vrednost</button>
            <?php endif; ?>
        </form>

        <section class="form-card pr-info" aria-labelledby="pr-how-title">
            <h2 id="pr-how-title">Kako funkcioniše procena vrednosti telefona?</h2>
            <div class="pr-info-grid">
                <div class="pr-info-card">
                    <strong>1. Stvarni oglasi u Srbiji</strong>
                    <p>Polazna cena se računa iz medijane aktivnih oglasa istog modela i memorije na <?= h(seoSiteName()) ?>, bez oglasa „po dogovoru“ i bez nerealnih odstupanja.</p>
                </div>
                <div class="pr-info-card">
                    <strong>2. Stanje, baterija i oštećenja</strong>
                    <p>Slaba baterija, napukao ekran ili neoriginalni delovi automatski koriguju procenu, dok originalna kutija i važeća garancija podižu vrednost.</p>
                </div>
                <div class="pr-info-card">
                    <strong>3. Oglas ili brza prodaja</strong>
                    <p>Dobijaš i preporučenu cenu za oglas i realnu cenu za brzu prodaju, sa direktnim linkom za postavljanje oglasa ili <a href="/servisi">proveru servisa →</a></p>
                </div>
            </div>
        </section>

        <?php if ($popularModels !== []): ?>
            <section class="form-card pr-popular" aria-labelledby="pr-popular-title">
                <h2 id="pr-popular-title">Najčešće procenjivani telefoni</h2>
                <div class="pr-popular-grid">
                    <?php foreach ($popularModels as $pm): ?>
                        <a class="pr-popular-chip<?= $pm['id'] === $in['model'] ? ' is-on' : '' ?>" href="<?= h('/procena?model=' . rawurlencode((string)$pm['id'])) ?>">
                            <strong><?= h($pm['brand'] . ' ' . $pm['name']) ?></strong>
                            <span><?= (int)$pm['count'] === 1 ? '1 oglas' : ((int)$pm['count'] . ' oglasa') ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <section class="form-card pr-faq" aria-labelledby="pr-faq-title">
            <h2 id="pr-faq-title">Česta pitanja o proceni telefona</h2>
            <?php foreach ($faqItems as $idx => $faq): ?>
                <details<?= $idx === 0 ? ' open' : '' ?>>
                    <summary><?= h($faq['q']) ?></summary>
                    <p><?= h($faq['a']) ?></p>
                </details>
            <?php endforeach; ?>
        </section>

        <?php
        $suggestData = [];
        foreach ($modelOptions as $opt) {
            $suggestData[] = ['id' => $opt['id'], 'label' => $opt['brand'] . ' ' . $opt['name'], 'count' => $opt['count'], 'storages' => $storageMap[$opt['id']] ?? []];
        }
        ?>
        <script type="application/json" id="pr-models"><?= json_encode($suggestData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
        <script>
        (function () {
            var form = document.querySelector('[data-pr-form]');
            var resultBox = document.getElementById('rezultat');
            var q = document.querySelector('[data-pr-q]');
            var hidden = document.querySelector('[data-pr-model]');
            var box = document.querySelector('[data-pr-suggest]');
            var storage = document.querySelector('[data-pr-storage]');
            var models = [];
            try { models = JSON.parse(document.getElementById('pr-models').textContent || '[]'); } catch (e) {}
            if (!q || !hidden || !box || !form) return;

            var fold = function (t) {
                return String(t || '').toLowerCase()
                    .replace(/š/g, 's').replace(/đ/g, 'dj').replace(/[čć]/g, 'c').replace(/ž/g, 'z')
                    .replace(/\+/g, ' plus ')
                    .replace(/(iphone|pixel|galaxy)(\d)/g, '$1 $2')
                    .replace(/[^a-z0-9]+/g, ' ').trim();
            };
            models.forEach(function (m) {
                m.key = fold(m.label);
                m.key2 = m.key.replace(/^(apple|samsung|xiaomi|google|huawei|honor|motorola|oneplus|nokia|oppo|realme|vivo) /, '').replace(/^(iphone|galaxy) /, '');
            });

            var liveTimer = null;
            var liveReqId = 0;
            var updateEstimateLive = function (scrollToResult) {
                if (!hidden.value || !resultBox || !window.fetch) return;
                clearTimeout(liveTimer);
                liveTimer = setTimeout(function () {
                    var reqId = ++liveReqId;
                    var params = new URLSearchParams(new FormData(form));
                    params.set('proceni', '1');
                    var shareQs = params.toString();
                    params.set('format', 'json');
                    resultBox.classList.add('is-loading');
                    fetch('/procena?' + params.toString(), { headers: { 'X-Requested-With': 'fetch' } })
                        .then(function (r) { return r.ok ? r.json() : null; })
                        .then(function (data) {
                            if (reqId !== liveReqId || !data) return;
                            resultBox.classList.remove('is-loading');
                            if (data.has_result && data.html) {
                                resultBox.innerHTML = data.html;
                                resultBox.hidden = false;
                                if (data.title) document.title = data.title;
                                if (window.history && window.history.replaceState) {
                                    window.history.replaceState(null, '', '/procena?' + shareQs);
                                }
                                if (scrollToResult && resultBox.scrollIntoView) {
                                    resultBox.scrollIntoView({ behavior: 'smooth', block: 'start' });
                                }
                            }
                        })
                        .catch(function () {
                            if (reqId === liveReqId) resultBox.classList.remove('is-loading');
                        });
                }, 140);
            };

            var active = -1;
            var shown = [];
            var setStorages = function (list) {
                if (!storage) return;
                var keep = storage.value;
                while (storage.options.length > 1) storage.remove(1);
                (list || []).forEach(function (s) {
                    var o = document.createElement('option');
                    o.value = s;
                    o.textContent = s;
                    if (s === keep) o.selected = true;
                    storage.appendChild(o);
                });
            };
            var close = function () { box.hidden = true; q.setAttribute('aria-expanded', 'false'); active = -1; };
            var pick = function (m) {
                q.value = m.label;
                hidden.value = m.id;
                setStorages(m.storages);
                close();
                updateEstimateLive(false);
            };
            var score = function (m, words, query) {
                for (var i = 0; i < words.length; i++) {
                    if (m.key.indexOf(words[i]) === -1) return -1;
                }
                var s = m.count;
                if (m.key === query || m.key2 === query) s += 1000;
                if (m.key2.indexOf(query) === 0) s += 500;
                if (m.key.indexOf(query) === 0) s += 400;
                return s;
            };
            var render = function () {
                var query = fold(q.value);
                hidden.value = '';
                box.innerHTML = '';
                if (query.length < 1) { close(); return; }
                var words = query.split(' ');
                shown = models.map(function (m) { return { m: m, s: score(m, words, query) }; })
                    .filter(function (x) { return x.s >= 0; })
                    .sort(function (a, b) { return b.s - a.s || a.m.label.localeCompare(b.m.label); })
                    .slice(0, 8).map(function (x) { return x.m; });
                if (!shown.length) {
                    var none = document.createElement('div');
                    none.textContent = 'Nema oglasa za taj model';
                    none.style.cssText = 'padding:12px;color:#666;font-size:14px;';
                    box.appendChild(none);
                } else {
                    shown.forEach(function (m, i) {
                        var opt = document.createElement('button');
                        opt.type = 'button';
                        opt.setAttribute('role', 'option');
                        opt.id = 'pr-opt-' + i;
                        opt.style.cssText = 'display:flex;justify-content:space-between;gap:10px;width:100%;min-height:44px;padding:8px 12px;border:none;border-bottom:1px solid #eee;background:#fff;font:inherit;font-size:15px;text-align:left;cursor:pointer;color:#333;';
                        var name = document.createElement('span');
                        name.textContent = m.label;
                        var cnt = document.createElement('span');
                        cnt.textContent = m.count + (m.count === 1 ? ' oglas' : ' oglasa');
                        cnt.style.cssText = 'color:#666;font-size:13px;white-space:nowrap;';
                        opt.appendChild(name);
                        opt.appendChild(cnt);
                        opt.addEventListener('mousedown', function (e) { e.preventDefault(); pick(m); });
                        box.appendChild(opt);
                    });
                }
                active = -1;
                box.hidden = false;
                q.setAttribute('aria-expanded', 'true');
            };
            var highlight = function () {
                Array.prototype.forEach.call(box.querySelectorAll('[role=option]'), function (el, i) {
                    el.style.background = i === active ? '#eaf5ec' : '#fff';
                    el.setAttribute('aria-selected', i === active ? 'true' : 'false');
                });
                if (active >= 0) q.setAttribute('aria-activedescendant', 'pr-opt-' + active); else q.removeAttribute('aria-activedescendant');
            };
            q.addEventListener('input', render);
            q.addEventListener('focus', function () { if (q.value && !hidden.value) render(); });
            q.addEventListener('blur', function () { setTimeout(close, 120); });
            q.addEventListener('keydown', function (e) {
                if (box.hidden || !shown.length) return;
                if (e.key === 'ArrowDown') { active = Math.min(active + 1, shown.length - 1); highlight(); e.preventDefault(); }
                else if (e.key === 'ArrowUp') { active = Math.max(active - 1, 0); highlight(); e.preventDefault(); }
                else if (e.key === 'Enter') { pick(shown[active >= 0 ? active : 0]); e.preventDefault(); }
                else if (e.key === 'Escape') { close(); }
            });

            form.addEventListener('change', function (e) {
                if (e.target === q) return;
                updateEstimateLive(false);
            });
            form.addEventListener('submit', function (e) {
                if (!hidden.value || !window.fetch) return;
                e.preventDefault();
                updateEstimateLive(true);
            });
        })();
        </script>
    </main>
</div>
<?php require __DIR__ . '/partials/layout-end.php'; ?>
