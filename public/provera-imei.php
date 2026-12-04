<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/bootstrap.php';

$error = '';
$errorDetail = '';
$billingInfo = '';
$extendedError = '';
$checkedImei = '';
$selectedServiceKeys = [];
$result = null;
$extended = null;
$extendedCached = false;
$chargedCredits = 0;
$chargedDin = 0;
$usedFree = false;
$services = imeiEnabledServices();
$allServices = imeiServiceCatalog();
$enabledServiceMap = [];
foreach ($services as $enabledService) {
    $enabledServiceMap[(string)$enabledService['key']] = true;
}
$serviceLabels = [];
foreach ($services as $service) {
    $serviceLabels[(string)$service['key']] = (string)$service['label'];
}
$extendedRemaining = isLoggedIn() ? chargeableImeiFreeChecksRemaining((int)(currentUser()['id'] ?? 0)) : 0;
$isInstantReady = isLoggedIn() && imeiCheckDhruConfigured();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf('/provera-imei');
    $checkedImei = normalizeImei((string)($_POST['imei'] ?? ''));
    $selectedServiceKeys = normalizeRequestedImeiServiceKeys((array)($_POST['services'] ?? []));
    if (!isValidImei($checkedImei)) {
        $error = 'Unesi ispravan IMEI od 15 cifara.';
    } else {
        $check = checkImeiModel($checkedImei);
        if (!empty($check['ok']) && is_array($check['result'] ?? null)) {
            $result = $check['result'];
            if ($selectedServiceKeys !== []) {
                $brand = trim((string)($result['brand'] ?? ''));
                $name = trim((string)($result['name'] ?? ''));
                $ext = checkImeiExtended($checkedImei, $selectedServiceKeys, $brand, $name);
                if (!empty($ext['ok']) && is_array($ext['extended'] ?? null)) {
                    $extended = $ext['extended'];
                    $extendedCached = !empty($ext['cached']);
                    $chargedCredits = (int)($ext['charged_credits'] ?? 0);
                    $chargedDin = (int)($ext['charged_din'] ?? 0);
                    $usedFree = !empty($ext['used_free']);
                    if (!$extendedCached && $usedFree) {
                        $billingInfo = 'Provera je uračunata u besplatni dnevni limit.';
                    } elseif (!$extendedCached && $chargedCredits > 0) {
                        $billingInfo = 'Naplaćeno: ' . $chargedCredits . ' kredita (' . number_format($chargedDin, 0, ',', '.') . ' din).';
                    }
                } else {
                    $extendedError = (string)($ext['error'] ?? 'Proširena provera trenutno nije uspela.');
                    $errorDetail = (string)($ext['detail'] ?? '');
                }
            }
        } else {
            $error = (string)($check['error'] ?? 'Provera trenutno nije uspela. Pokušaj ponovo.');
            $errorDetail = (string)($check['detail'] ?? '');
        }
    }
    $extendedRemaining = isLoggedIn() ? chargeableImeiFreeChecksRemaining((int)(currentUser()['id'] ?? 0)) : 0;
}

$pageTitle = 'Besplatna IMEI provera telefona — KupiTelefon';
$pageDescription = 'Besplatno proveri brend i model telefona pomoću IMEI broja pre kupovine polovnog uređaja.';
$canonicalUrl = absoluteUrl('/provera-imei');
$activePage = 'imei';
$showSearch = false;
$imeiFaq = seoImeiFaq();
$jsonLd = [
    [
        '@context' => 'https://schema.org',
        '@type' => 'WebApplication',
        'name' => 'KupiTelefon IMEI provera',
        'url' => $canonicalUrl,
        'applicationCategory' => 'UtilitiesApplication',
        'operatingSystem' => 'Web',
        'offers' => [
            '@type' => 'Offer',
            'price' => '0',
            'priceCurrency' => 'RSD',
        ],
    ],
    seoBreadcrumbJsonLd([
        ['name' => 'Početna', 'url' => '/'],
        ['name' => 'Provera IMEI', 'url' => '/provera-imei'],
    ]),
    seoFaqJsonLd($imeiFaq),
];

require __DIR__ . '/partials/layout-start.php';
?>
<div class="main-wrap imei-page">
    <main class="content">
        <div class="breadcrumb"><a href="/">Početna</a> › Provera IMEI-ja</div>

        <section class="imei-hero">
            <div class="imei-hero-icon" aria-hidden="true">#</div>
            <div>
                <span class="imei-kicker">Besplatna provera</span>
                <h1>Proveri telefon pomoću IMEI broja</h1>
                <p>Pre kupovine proveri da li IMEI odgovara brendu i modelu uređaja koji ti prodavac nudi.</p>
            </div>
        </section>

        <?php
        $imeiUserCredits = isLoggedIn() && function_exists('getUserCredits') ? getUserCredits((int)(currentUser()['id'] ?? 0)) : 0;
        ?>
        <section class="form-card imei-check-card">
            <form method="POST" action="/provera-imei" autocomplete="off" id="imei-check-form">
                <?= csrfField() ?>
                <div class="imei-label-row" style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:7px;">
                    <label class="imei-label" for="imei" style="margin:0;">IMEI broj telefona</label>
                    <span id="imei-digit-count" class="form-hint" style="margin:0;font-weight:700;" aria-live="polite">0 / 15 cifara</span>
                </div>
                <div class="imei-input-row">
                    <input
                        id="imei"
                        class="imei-input"
                        type="text"
                        name="imei"
                        inputmode="numeric"
                        minlength="15"
                        maxlength="24"
                        placeholder="Unesi ili nalepi 15 cifara"
                        aria-describedby="imei-help"
                        value="<?= h($checkedImei) ?>"
                        required
                    >
                    <button class="btn-call imei-submit" id="imei-submit-btn" type="submit">Proveri besplatno</button>
                </div>
                <p id="imei-help" class="form-hint">IMEI možeš pronaći pozivom na <strong>*#06#</strong>, na Androidu (Podešavanja → O telefonu), iPhone-u (Settings → General → About), na SIM fioci ili kutiji. Crtice i razmaci se automatski uklanjaju.</p>
                <div class="imei-services-public">
                    <label class="imei-label" for="imei-service-preview">Dodatna (proširena) provera — lista servisa i cena</label>
                    <select id="imei-service-preview" class="imei-service-preview" aria-label="Lista servisa i cena"<?= $isInstantReady ? ' name="services[]"' : '' ?>>
                        <option value="" data-price="0" data-free-daily="0">Samo besplatna osnovna provera (brend i model)</option>
                        <?php foreach ($allServices as $service): ?>
                            <?php
                            $serviceKey = (string)$service['key'];
                            $serviceName = (string)$service['label'];
                            $price = (int)$service['price'];
                            $appleOnly = !empty($service['apple_only']);
                            $enabled = !empty($enabledServiceMap[$serviceKey]);
                            $freeDaily = !empty($service['free_daily']);
                            $selected = $isInstantReady && in_array($serviceKey, $selectedServiceKeys, true);
                            ?>
                            <option
                                value="<?= h($serviceKey) ?>"
                                data-price="<?= $price ?>"
                                data-free-daily="<?= $freeDaily ? '1' : '0' ?>"
                                data-label="<?= h($serviceName) ?>"
                                <?= $selected ? ' selected' : '' ?>
                                <?= !$enabled ? ' disabled' : '' ?>
                            >
                                <?= h($serviceName) ?> — <?= $price ?> kredita (<?= $price * 100 ?> din)<?= $freeDaily ? ' · besplatno do ' . (int)imeiExtendedDailyLimit() . '/dan' : '' ?><?= $appleOnly ? ' · samo Apple' : '' ?><?= $enabled ? '' : ' · trenutno nedostupno' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="imei-credit-note">Obračun: <strong>1 kredit = 100 din</strong>.<?php if (isLoggedIn()): ?> Trenutni saldo: <strong><?= formatCredits($imeiUserCredits) ?></strong> · <a href="/nalog.php?tab=krediti">Dopuni kredit</a><?php endif; ?></p>
                </div>

                <?php if (!isLoggedIn()): ?>
                    <p class="imei-extended-login">
                        <a href="/prijava?next=<?= rawurlencode('/provera-imei') ?>">Prijavi se</a> da pokreneš proširene servise iz liste (osnovna provera je besplatna i bez prijave).
                    </p>
                <?php else: ?>
                    <p class="imei-extended-login">
                        Za proširenu proveru izaberi servis iz liste iznad pa klikni dugme za proveru.
                        Besplatno dnevno: <strong><?= (int)$extendedRemaining ?> / <?= imeiExtendedDailyLimit() ?></strong>.
                    </p>
                <?php endif; ?>
            </form>
            <script>
            (function () {
              var form = document.getElementById('imei-check-form');
              var input = document.getElementById('imei');
              var counter = document.getElementById('imei-digit-count');
              var select = document.getElementById('imei-service-preview');
              var btn = document.getElementById('imei-submit-btn');
              var isLoggedIn = <?= isLoggedIn() ? 'true' : 'false' ?>;
              var freeRemaining = <?= (int)$extendedRemaining ?>;

              function updateCount() {
                if (!input || !counter) return;
                var digits = (input.value || '').replace(/\D+/g, '');
                counter.textContent = digits.length + ' / 15 cifara' + (digits.length === 15 ? ' ✓' : '');
                counter.style.color = digits.length === 15 ? 'var(--kp-green)' : 'var(--text-muted)';
              }

              function updateBtn() {
                if (!select || !btn) return;
                var opt = select.options[select.selectedIndex];
                var val = select.value || '';
                if (!val || !opt) {
                  btn.textContent = 'Proveri besplatno';
                  btn.dataset.paidConfirm = '';
                  return;
                }
                if (!isLoggedIn) {
                  btn.textContent = 'Proveri osnovno (besplatno)';
                  btn.dataset.paidConfirm = '';
                  return;
                }
                var price = parseInt(opt.getAttribute('data-price') || '0', 10);
                var freeDaily = opt.getAttribute('data-free-daily') === '1';
                var label = opt.getAttribute('data-label') || 'proširenu proveru';
                if (price > 0 && !(freeDaily && freeRemaining > 0)) {
                  var rsd = price * 100;
                  btn.textContent = 'Proveri (' + price + ' kr · ' + rsd + ' din)';
                  btn.dataset.paidConfirm = 'Pokrenuti „' + label + '“? Sa salda će biti skinuto ' + price + ' kredita (' + rsd + ' din).';
                } else {
                  btn.textContent = 'Proveri besplatno';
                  btn.dataset.paidConfirm = '';
                }
              }

              if (input) {
                input.addEventListener('input', updateCount);
                updateCount();
              }
              if (select) {
                select.addEventListener('change', updateBtn);
                updateBtn();
              }
              if (form && btn) {
                form.addEventListener('submit', function (e) {
                  if (input) {
                    var digits = (input.value || '').replace(/\D+/g, '');
                    if (digits.length !== 15) {
                      e.preventDefault();
                      input.setCustomValidity('IMEI mora sadržati tačno 15 cifara.');
                      input.reportValidity();
                      return;
                    }
                    input.setCustomValidity('');
                    input.value = digits;
                  }
                  var confirmMsg = btn.dataset.paidConfirm || '';
                  if (confirmMsg && !window.confirm(confirmMsg)) {
                    e.preventDefault();
                    return;
                  }
                  btn.disabled = true;
                  btn.textContent = 'Proveravam…';
                });
                window.addEventListener('pageshow', function () {
                  btn.disabled = false;
                  updateBtn();
                });
              }
            })();
            </script>

            <?php if ($error !== ''): ?>
                <div class="imei-message imei-message--error" role="alert">
                    <strong>Provera nije uspela</strong>
                    <span><?= h($error) ?></span>
                    <?php if ($errorDetail !== '' && isAdmin()): ?>
                        <span class="imei-admin-detail">Detalj (vidi samo admin): <?= h($errorDetail) ?></span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (is_array($result)): ?>
                <?php
                $brand = trim((string)($result['brand'] ?? ''));
                $model = trim((string)($result['model'] ?? ''));
                $name = trim((string)($result['name'] ?? ''));
                $modelQuery = trim($brand . ' ' . ($model !== '' ? $model : $name));
                ?>
                <div class="imei-result" aria-live="polite">
                    <div class="imei-result-head">
                        <span class="imei-result-check" aria-hidden="true">✓</span>
                        <div>
                            <strong>Uređaj je pronađen</strong>
                            <span><?= h(maskedImei($checkedImei)) ?></span>
                        </div>
                    </div>
                    <dl class="imei-result-grid">
                        <div>
                            <dt>Brend</dt>
                            <dd><?= h($brand !== '' ? $brand : 'Nije navedeno') ?></dd>
                        </div>
                        <div>
                            <dt>Model</dt>
                            <dd><?= h($model !== '' ? $model : ($name !== '' ? $name : 'Nije navedeno')) ?></dd>
                        </div>
                        <?php if ($name !== '' && $name !== $model): ?>
                            <div>
                                <dt>Naziv uređaja</dt>
                                <dd><?= h($name) ?></dd>
                            </div>
                        <?php endif; ?>
                    </dl>
                    <div class="form-actions-row" style="margin-top:12px;">
                        <?php if ($modelQuery !== ''): ?>
                            <a class="btn-sm btn-sm-primary" href="/oglasi?q=<?= rawurlencode($modelQuery) ?>">Oglasi za ovaj model</a>
                            <a class="btn-sm" href="/katalog?q=<?= rawurlencode($modelQuery) ?>">Specifikacije u katalogu</a>
                        <?php elseif ($brand !== ''): ?>
                            <a class="btn-sm btn-sm-primary" href="<?= h(listingLandingPath(['brand' => $brand])) ?>">Pogledaj <?= h($brand) ?> oglase</a>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($extendedError !== ''): ?>
                    <div class="imei-message imei-message--error" role="alert">
                        <strong>Proširena provera nije uspela</strong>
                        <span><?= h($extendedError) ?></span>
                        <?php if ($errorDetail !== '' && isAdmin()): ?>
                            <span class="imei-admin-detail">Detalj (vidi samo admin): <?= h($errorDetail) ?></span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if (is_array($extended)): ?>
                    <div class="imei-extended-result" aria-live="polite">
                        <div class="imei-extended-head">
                            <strong>Proširena provera</strong>
                            <?php if ($extendedCached): ?>
                                <span class="imei-extended-note">Iz keša (ne troši dnevni limit)</span>
                            <?php elseif ($billingInfo !== ''): ?>
                                <span class="imei-extended-note"><?= h($billingInfo) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="imei-extended-grid">
                            <?php
                            $serviceResults = is_array($extended['services'] ?? null) ? $extended['services'] : [];
                            foreach ($serviceResults as $serviceKey => $serviceData):
                                $level = (string)($serviceData['level'] ?? 'unknown');
                                $label = (string)($serviceData['label'] ?? 'Nepoznato');
                                $detail = (string)($serviceData['detail'] ?? '');
                                $fields = imeiServiceDisplayFields(is_array($serviceData) ? $serviceData : []);
                                $isRich = count($fields) >= 3;
                            ?>
                                <article class="imei-extended-item<?= $isRich ? ' imei-extended-item--rich' : '' ?>">
                                    <h3><?= h((string)($serviceLabels[(string)$serviceKey] ?? $serviceKey)) ?></h3>
                                    <span class="imei-badge imei-badge--<?= h($level) ?>"><?= h($label) ?></span>
                                    <?php if ($fields !== []): ?>
                                        <dl class="imei-extended-fields">
                                            <?php foreach ($fields as $field): ?>
                                                <div>
                                                    <dt><?= h((string)$field['label']) ?></dt>
                                                    <dd><?= nl2br(h((string)$field['value']), false) ?></dd>
                                                </div>
                                            <?php endforeach; ?>
                                        </dl>
                                    <?php elseif ($detail !== ''): ?>
                                        <p class="imei-extended-detail"><?= nl2br(h($detail), false) ?></p>
                                    <?php endif; ?>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </section>

        <section class="imei-info-grid">
            <article class="form-card">
                <h2>Šta besplatna provera pokazuje?</h2>
                <ul>
                    <li>brend telefona</li>
                    <li>model i naziv uređaja</li>
                    <li>da li format IMEI broja prolazi matematičku proveru</li>
                </ul>
            </article>
            <article class="form-card">
                <h2>Proširena provera (prijavljeni korisnici)</h2>
                <ul>
                    <li>biraš dodatni servis iz liste iznad (npr. iCloud, crna lista, garancija)</li>
                    <li>jasna cena u kreditima je prikazana pre pokretanja provere</li>
                    <li>posle besplatnog dnevnog limita naplaćuje se sa tvog kredit salda</li>
                </ul>
                <?php if (!isLoggedIn()): ?>
                    <a href="/prijava?next=<?= rawurlencode('/provera-imei') ?>">Prijavi se za proširenu proveru →</a>
                <?php endif; ?>
            </article>
        </section>

        <p class="imei-disclaimer">
            Osnovna provera prikazuje brend i model. Proširena provera koristi spoljne servise i ne garantuje 100% tačnost niti pravnu validnost. Uvek uporedi rezultat sa stanjem telefona i traži objašnjenje ako se podaci ne poklapaju.
        </p>
    </main>
</div>
<?php seoRenderFaq($imeiFaq); ?>
<?php require __DIR__ . '/partials/layout-end.php'; ?>
