<?php

declare(strict_types=1);

/**
 * /procena — koliko vredi tvoj telefon, iz oglasa na KupiTelefon.
 * Forma ide preko GET-a, pa se procena može podeliti linkom.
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
$submitted = isset($_GET['proceni']) && ($in['model'] !== '' || $typed !== '');
$result = $submitted ? priceEstimate($in, $offersByModel[$in['model']] ?? []) : null;
if ($result !== null && empty($result['ok']) && ($result['reason'] ?? '') === 'model' && $typed !== '') {
    $result['message'] = 'Nismo našli „' . $typed . '“ među telefonima sa oglasima. Probaj kraće (npr. „iPhone 13“, „S23“) ili izaberi iz predloga.';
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

$selectedLabel = '';
foreach ($modelOptions as $opt) {
    if ($opt['id'] === $in['model']) {
        $selectedLabel = $opt['brand'] . ' ' . $opt['name'];
    }
}

$pageTitle = $selectedLabel !== '' && $result && !empty($result['ok'])
    ? 'Koliko vredi ' . $selectedLabel . ' polovan — procena | ' . seoSiteName()
    : 'Koliko vredi moj telefon? Besplatna procena polovnog telefona | ' . seoSiteName();
$pageDescription = 'Besplatna procena vrednosti polovnog telefona iz stvarnih oglasa na ' . seoSiteName()
    . ': model, memorija, stanje, baterija i oštećenja. Odmah vidi realnu cenu i postavi oglas.';
$canonicalUrl = absoluteUrl('/procena');
if ($submitted) {
    $robotsMeta = 'noindex,follow';
}
$activePage = 'procena';

require __DIR__ . '/partials/layout-start.php';
?>
<div class="main-wrap">
    <main class="content" style="max-width:980px;margin:0 auto;">
        <div class="breadcrumb"><a href="/index.php">Početna</a> › Procena telefona</div>

        <header class="form-card" style="margin-bottom:14px;">
            <h1 style="font-size:24px;margin:0 0 6px;">Koliko vredi tvoj telefon?</h1>
            <p style="margin:0;color:var(--text-muted);">Procena iz stvarnih oglasa na <?= h(seoSiteName()) ?>. Oštećenja, slaba baterija i slomljeno staklo se odbijaju od cene.</p>
        </header>

        <?php if ($result !== null): ?>
            <section class="form-card" id="rezultat" aria-live="polite" style="margin-bottom:14px;border:2px solid var(--kp-green-dark);scroll-margin-top:140px;">
                <?php if (empty($result['ok'])): ?>
                    <h2 style="font-size:18px;margin:0 0 8px;"><?= $result['reason'] === 'locked' ? 'Zaključan telefon' : 'Nema dovoljno podataka' ?></h2>
                    <p style="margin:0 0 12px;"><?= h((string)$result['message']) ?></p>
                    <?php if (!empty($result['model'])): ?>
                        <a style="display:inline-flex;align-items:center;justify-content:center;min-height:48px;padding:0 18px;border-radius:10px;background:var(--kp-green-dark);color:#fff;font-weight:bold;font-size:16px;text-decoration:none;" href="<?= h('/postavi-oglas?katalog=' . rawurlencode((string)$result['model']['id'])) ?>">Postavi oglas za <?= h($result['model']['brand'] . ' ' . $result['model']['name']) ?></a>
                    <?php endif; ?>
                <?php else: ?>
                    <?php
                    $label = $result['model']['brand'] . ' ' . $result['model']['name'] . ($result['storage'] !== '' ? ' ' . $result['storage'] : '');
                    $postUrl = '/postavi-oglas?katalog=' . rawurlencode((string)$result['model']['id'])
                        . '&cena=' . (int)$result['value']
                        . ($result['storage'] !== '' ? '&memorija=' . rawurlencode($result['storage']) : '');
                    ?>
                    <p style="margin:0 0 4px;color:var(--text-muted);"><?= h($label) ?> vredi otprilike</p>
                    <p style="margin:0 0 6px;font-size:34px;font-weight:bold;line-height:1.1;color:var(--price);"><?= h(priceEstimateFormatEur($result['low'])) ?> – <?= h(priceEstimateFormatEur($result['high'])) ?></p>
                    <p style="margin:0 0 4px;">Preporučena cena za oglas: <strong><?= h(priceEstimateFormatEur($result['value'])) ?></strong> · za brzu prodaju: <strong><?= h(priceEstimateFormatEur($result['quick_sale'])) ?></strong></p>
                    <p style="margin:0 0 12px;font-size:13px;color:var(--text-muted);">
                        Pouzdanost: <strong style="color:var(--text);"><?= h($result['confidence']) ?></strong>
                        · na osnovu <?= (int)$result['count'] ?> <?= (int)$result['count'] === 1 ? 'oglasa' : 'oglasa' ?><?= $result['mixed_storage'] ? ' (sve memorije, za ovu memoriju ima malo oglasa)' : '' ?>
                    </p>
                    <?php if ($result['defects'] !== []): ?>
                        <p style="margin:0 0 12px;font-size:13px;background:#fff8e1;border:1px solid #f0d58a;border-radius:8px;padding:8px 10px;">Ponekad se isplati popraviti telefon pre prodaje — proveri cenu popravke u servisu.</p>
                    <?php endif; ?>
                    <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px;">
                        <a style="display:inline-flex;align-items:center;justify-content:center;min-height:48px;padding:0 18px;border-radius:10px;background:var(--kp-green-dark);color:#fff;font-weight:bold;font-size:16px;text-decoration:none;" href="<?= h($postUrl) ?>">Postavi oglas za <?= h(priceEstimateFormatEur($result['value'])) ?></a>
                        <a style="display:inline-flex;align-items:center;justify-content:center;min-height:48px;padding:0 18px;border-radius:10px;border:1px solid var(--border);background:#fff;color:var(--text);font-size:15px;text-decoration:none;" href="<?= h(phoneCatalogUrl($result['model'])) ?>">Svi oglasi za ovaj model</a>
                    </div>
                    <details>
                        <summary style="cursor:pointer;font-weight:bold;">Kako smo izračunali</summary>
                        <table class="table" style="margin-top:8px;font-size:14px;">
                            <tbody>
                                <?php foreach ($result['lines'] as $line): ?>
                                    <tr>
                                        <td><?= h($line['label']) ?></td>
                                        <td style="text-align:right;white-space:nowrap;font-weight:bold;<?= $line['pct'] !== null && $line['pct'] < 0 ? 'color:#b71c1c;' : ($line['pct'] !== null && $line['pct'] > 0 ? 'color:var(--kp-green-dark);' : '') ?>">
                                            <?= $line['value'] !== null ? h((string)$line['value']) : ($line['pct'] == 0 ? '0%' : ($line['pct'] > 0 ? '+' : '−') . (int)round(abs($line['pct']) * 100) . '%') ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr><td><strong>Procena</strong></td><td style="text-align:right;"><strong><?= h(priceEstimateFormatEur($result['value'])) ?></strong></td></tr>
                            </tbody>
                        </table>
                        <p style="font-size:12px;color:var(--text-muted);margin:6px 0 0;">Računamo samo iz aktivnih oglasa sa cenom (bez „po dogovoru“, prodatih i „za delove“). To su tražene cene; stvarna prodajna je obično nešto niža. Nije ponuda za otkup.</p>
                    </details>
                    <?php if ($result['similar'] !== []): ?>
                        <h3 style="font-size:16px;margin:16px 0 8px;">Slični oglasi</h3>
                        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:10px;">
                            <?php foreach ($result['similar'] as $simAd): ?>
                                <?php $o = phoneCatalogPublicOffer($simAd); ?>
                                <a href="<?= h($o['href']) ?>" style="display:flex;flex-direction:column;gap:4px;border:1px solid var(--border);border-radius:10px;overflow:hidden;text-decoration:none;color:var(--text);background:#fff;">
                                    <?php if ($o['image'] !== ''): ?>
                                        <img src="<?= h($o['image']) ?>" alt="" loading="lazy" style="width:100%;height:120px;object-fit:cover;">
                                    <?php endif; ?>
                                    <span style="padding:0 10px;font-size:13px;"><?= h($o['title']) ?></span>
                                    <strong style="padding:0 10px 10px;color:var(--price);"><?= h($o['price_label']) ?></strong>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <form method="get" action="/procena" class="form-card" style="display:grid;gap:16px;">
            <input type="hidden" name="proceni" value="1">
            <?php if ($modelOptions === []): ?>
                <p style="margin:0;">Procena još nije dostupna — nema oglasa povezanih sa katalogom.</p>
            <?php else: ?>
            <div style="display:grid;gap:6px;">
                <label for="pr-q"><strong>1. Model</strong></label>
                <div style="position:relative;">
                    <input id="pr-q" name="q" type="search" value="<?= h($selectedLabel !== '' ? $selectedLabel : $typed) ?>" placeholder="Kucaj model, npr. iPhone 13 ili S23" autocomplete="off" spellcheck="false"
                        role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="pr-suggest" data-pr-q
                        style="width:100%;box-sizing:border-box;min-height:48px;padding:0 12px;font-size:16px;border:2px solid var(--kp-green-dark);border-radius:10px;font-family:inherit;">
                    <input type="hidden" name="model" value="<?= h($in['model']) ?>" data-pr-model>
                    <div id="pr-suggest" role="listbox" data-pr-suggest hidden
                        style="position:absolute;left:0;right:0;top:calc(100% + 4px);z-index:20;background:#fff;border:1px solid var(--border);border-radius:10px;box-shadow:0 6px 18px rgba(0,0,0,.12);max-height:320px;overflow:auto;"></div>
                </div>
                <span style="font-size:12px;color:var(--text-muted);">Predlažemo samo telefone za koje imamo oglase (broj oglasa piše desno). Nema tvog modela? Za njega još nema oglasa.</span>
            </div>

            <div style="display:grid;gap:6px;">
                <label for="pr-storage"><strong>2. Memorija</strong></label>
                <select id="pr-storage" name="memorija" data-pr-storage style="min-height:44px;font-size:16px;">
                    <option value="">Ne znam / sve</option>
                    <?php foreach ($currentStorages as $s): ?>
                        <option value="<?= h($s) ?>" <?= $s === phoneCatalogNormalizeStorage($in['storage']) ? 'selected' : '' ?>><?= h($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <fieldset style="border:none;margin:0;padding:0;display:grid;gap:8px;">
                <legend style="margin-bottom:6px;"><strong>3. Stanje</strong></legend>
                <?php foreach ($conditions as $key => $c): ?>
                    <label style="display:flex;gap:10px;align-items:flex-start;border:1px solid var(--border);border-radius:10px;padding:10px 12px;cursor:pointer;">
                        <input type="radio" name="stanje" value="<?= h($key) ?>" <?= $in['condition'] === $key ? 'checked' : '' ?> style="margin-top:3px;">
                        <span><strong><?= h($c['label']) ?></strong><br><span style="font-size:13px;color:var(--text-muted);"><?= h($c['hint']) ?></span></span>
                    </label>
                <?php endforeach; ?>
            </fieldset>

            <div style="display:grid;gap:6px;">
                <label for="pr-battery"><strong>4. Baterija (Battery health)</strong></label>
                <select id="pr-battery" name="baterija" style="min-height:44px;font-size:16px;">
                    <?php foreach ($bands as $key => $b): ?>
                        <option value="<?= h($key) ?>" <?= $in['battery'] === $key ? 'selected' : '' ?>><?= h($b['label']) ?><?= $b['factor'] < 1 ? ' (−' . (int)round((1 - $b['factor']) * 100) . '%)' : '' ?></option>
                    <?php endforeach; ?>
                </select>
                <span style="font-size:12px;color:var(--text-muted);">iPhone: Podešavanja → Baterija → Stanje baterije.</span>
            </div>

            <fieldset style="border:none;margin:0;padding:0;display:grid;gap:8px;">
                <legend style="margin-bottom:6px;"><strong>5. Oštećenja</strong> <span style="font-weight:normal;color:var(--text-muted);font-size:13px;">(odbija se od cene)</span></legend>
                <?php foreach ($adjustments as $key => $a): ?>
                    <?php if ($a['group'] !== 'defect') { continue; } ?>
                    <label style="display:flex;gap:10px;align-items:center;min-height:36px;cursor:pointer;">
                        <input type="checkbox" name="dodatno[]" value="<?= h($key) ?>" <?= in_array($key, $in['adj'], true) ? 'checked' : '' ?>>
                        <span><?= h($a['label']) ?> <span style="color:#b71c1c;font-size:13px;">−<?= (int)round(abs($a['pct']) * 100) ?>%</span></span>
                    </label>
                <?php endforeach; ?>
                <label style="display:flex;gap:10px;align-items:center;min-height:36px;cursor:pointer;">
                    <input type="checkbox" name="zakljucan" value="1" <?= $in['locked'] ? 'checked' : '' ?>>
                    <span>Zaključan na iCloud / Google nalog <span style="color:#b71c1c;font-size:13px;">(ne procenjuje se)</span></span>
                </label>
            </fieldset>

            <fieldset style="border:none;margin:0;padding:0;display:grid;gap:8px;">
                <legend style="margin-bottom:6px;"><strong>6. Uz telefon</strong></legend>
                <?php foreach ($adjustments as $key => $a): ?>
                    <?php if ($a['group'] !== 'extra') { continue; } ?>
                    <label style="display:flex;gap:10px;align-items:center;min-height:36px;cursor:pointer;">
                        <input type="checkbox" name="dodatno[]" value="<?= h($key) ?>" <?= in_array($key, $in['adj'], true) ? 'checked' : '' ?>>
                        <span><?= h($a['label']) ?> <span style="color:var(--kp-green-dark);font-size:13px;">+<?= (int)round($a['pct'] * 100) ?>%</span></span>
                    </label>
                <?php endforeach; ?>
            </fieldset>

            <button type="submit" style="min-height:48px;font-size:16px;font-weight:bold;border:none;border-radius:10px;background:var(--kp-green-dark);color:#fff;cursor:pointer;font-family:inherit;">Proceni vrednost</button>
            <?php endif; ?>
        </form>
        <?php
        $suggestData = [];
        foreach ($modelOptions as $opt) {
            $suggestData[] = ['id' => $opt['id'], 'label' => $opt['brand'] . ' ' . $opt['name'], 'count' => $opt['count'], 'storages' => $storageMap[$opt['id']] ?? []];
        }
        ?>
        <script type="application/json" id="pr-models"><?= json_encode($suggestData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
        <script>
        (function () {
            var q = document.querySelector('[data-pr-q]');
            var hidden = document.querySelector('[data-pr-model]');
            var box = document.querySelector('[data-pr-suggest]');
            var storage = document.querySelector('[data-pr-storage]');
            var models = [];
            try { models = JSON.parse(document.getElementById('pr-models').textContent || '[]'); } catch (e) {}
            if (!q || !hidden || !box) return;
            var fold = function (t) {
                return String(t || '').toLowerCase()
                    .replace(/š/g, 's').replace(/đ/g, 'dj').replace(/[čć]/g, 'c').replace(/ž/g, 'z')
                    .replace(/\+/g, ' plus ')
                    .replace(/(iphone|pixel|galaxy)(\d)/g, '$1 $2')
                    .replace(/[^a-z0-9]+/g, ' ').trim();
            };
            models.forEach(function (m) { m.key = fold(m.label); m.key2 = m.key.replace(/^(apple|samsung|xiaomi|google|huawei|honor|motorola|oneplus|nokia|oppo|realme|vivo) /, '').replace(/^(iphone|galaxy) /, ''); });
            var active = -1;
            var shown = [];
            var setStorages = function (list) {
                if (!storage) return;
                var keep = storage.value;
                while (storage.options.length > 1) storage.remove(1);
                (list || []).forEach(function (s) { var o = document.createElement('option'); o.value = s; o.textContent = s; if (s === keep) o.selected = true; storage.appendChild(o); });
            };
            var close = function () { box.hidden = true; q.setAttribute('aria-expanded', 'false'); active = -1; };
            var pick = function (m) {
                q.value = m.label;
                hidden.value = m.id;
                setStorages(m.storages);
                close();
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
            <?php if ($result !== null): ?>
            var r = document.getElementById('rezultat');
            if (r && r.scrollIntoView) r.scrollIntoView({ block: 'start' });
            <?php endif; ?>
        })();
        </script>
    </main>
</div>
<?php require __DIR__ . '/partials/layout-end.php'; ?>
