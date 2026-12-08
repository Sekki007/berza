<?php
/** @var array $ad */
/** @var array $schema */
/** @var array $cfg */
/** @var array $phoneBrands */
/** @var array $existingImages */
/** @var array $accessoriesSel */
/** @var array $serviceTypesSel */
/** @var array $supportedBrandsSel */
/** @var array $serviceExtrasSel */
/** @var string $currentType */
/** @var string $currentPartsBucket */
/** @var string $currentUiType */
/** @var string $currentPriceType */
/** @var string $currentCurrency */
/** @var string $currentListing */
/** @var string $formError */
/** @var array $formErrors */
/** @var bool $isEdit */
/** @var bool $canPostService */
/** @var bool $allowServiceType */
/** @var bool $editingOwnService */
/** @var string $bizStatus */
/** @var string $titlePreview */

$formErrors = is_array($formErrors ?? null) ? $formErrors : [];
$titlePreview = trim((string)($titlePreview ?? $ad['title'] ?? ''));
$currentDeviceType = getAdDeviceType($ad) ?: 'phone';
$currentPartsBucket = ($currentPartsBucket ?? 'parts') === 'oprema' ? 'oprema' : 'parts';
$currentUiType = $currentUiType ?? ($currentType === 'delovi' ? ($currentPartsBucket === 'oprema' ? 'oprema' : 'delovi') : $currentType);

$catalogModels = function_exists('phoneCatalogModels') ? phoneCatalogModels() : [];
$selectedCatalogId = trim((string)($ad['phone_model_id'] ?? ''));
$selectedCatalog = ($selectedCatalogId !== '' && function_exists('phoneCatalogModel')) ? phoneCatalogModel($selectedCatalogId) : null;
$catalogJson = [];
foreach ($catalogModels as $catalogModel) {
    $variants = [];
    foreach ($catalogModel['variants'] as $variant) {
        $variants[] = ['id' => $variant['id'], 'storage' => $variant['storage']];
    }
    $catalogJson[] = [
        'id' => $catalogModel['id'],
        'brand' => $catalogModel['brand'],
        'name' => $catalogModel['name'],
        'label' => trim($catalogModel['brand'] . ' ' . $catalogModel['name']),
        'variants' => $variants,
        'colors' => array_values($catalogModel['colors'] ?? []),
        'ram' => function_exists('phoneCatalogModelRam') ? phoneCatalogModelRam($catalogModel) : '',
    ];
}
$selectedCatalogRam = ($selectedCatalog && function_exists('phoneCatalogModelRam')) ? phoneCatalogModelRam($selectedCatalog) : '';
$selectedCatalogColors = ($selectedCatalog && is_array($selectedCatalog['colors'] ?? null)) ? $selectedCatalog['colors'] : [];
$storageOptions = array_values($schema['storage_options'] ?? ['64GB', '128GB', '256GB', '512GB', '1TB']);
$storageChipVariants = [];
if ($selectedCatalog && ($selectedCatalog['variants'] ?? []) !== []) {
    foreach ($selectedCatalog['variants'] as $variant) {
        $storageChipVariants[] = [
            'id' => (string)$variant['id'],
            'storage' => (string)$variant['storage'],
        ];
    }
} else {
    foreach ($storageOptions as $stOpt) {
        $storageChipVariants[] = [
            'id' => '',
            'storage' => (string)$stOpt,
        ];
    }
}
$storageNow = trim((string)($ad['storage'] ?? ''));
$variantNow = trim((string)($ad['phone_variant_id'] ?? ''));
$phoneModelLabel = match ($currentListing) {
    'buy' => 'Koji telefon tražiš?',
    'trade' => 'Koji telefon menjaš?',
    default => 'Koji telefon prodaješ?',
};
$contactPhoneDisplay = function_exists('formatPhoneRsDisplay')
    ? formatPhoneRsDisplay((string)($ad['contact_phone'] ?? ''))
    : (string)($ad['contact_phone'] ?? '');
$batteryNow = isset($ad['battery_health']) && $ad['battery_health'] !== null && $ad['battery_health'] !== '' && is_numeric($ad['battery_health'])
    ? max(0, min(100, (int)$ad['battery_health']))
    : null;
$batteryUnknown = $batteryNow === null;
$batterySlider = $batteryNow ?? 100;
$batteryColor = $batterySlider >= 85 ? '#3d9a50' : ($batterySlider >= 70 ? '#d97706' : '#dc2626');
$colorNow = trim((string)($ad['color'] ?? ''));
$colorIsOther = $colorNow !== '' && !in_array($colorNow, $selectedCatalogColors, true);
$phoneExtraOpen = trim((string)($ad['ram'] ?? '')) !== ''
    || $colorNow !== ''
    || trim((string)($ad['sim_status'] ?? '')) !== ''
    || !empty($ad['has_warranty'])
    || (is_array($ad['accessories'] ?? null) && $ad['accessories'] !== [])
    || $currentDeviceType !== 'phone';

$partsOnlyChips = $schema['parts_only_chips'] ?? [];
$opremaOnlyChips = $schema['oprema_only_chips'] ?? [];
$eqNow = trim((string)($ad['equipment_type'] ?? ''));
$cgNow = trim((string)($ad['category_group'] ?? ''));

$currentPartKind = '';
foreach ($partsOnlyChips as $k => $meta) {
    if ($eqNow !== '' && $eqNow === ($meta['equipment_type'] ?? '')) {
        $currentPartKind = $k;
        break;
    }
}
if ($currentPartKind === '' && $currentUiType === 'delovi') {
    $currentPartKind = 'screen';
    if ($eqNow === '') {
        $eqNow = 'Displej/LCD';
    }
}

$currentOpremaKind = '';
foreach ($opremaOnlyChips as $k => $meta) {
    if (($eqNow !== '' && $eqNow === ($meta['equipment_type'] ?? '')) || ($eqNow === '' && $cgNow === ($meta['category_group'] ?? ''))) {
        $currentOpremaKind = $k;
        break;
    }
}
if ($currentOpremaKind === '' && $currentUiType === 'oprema') {
    $currentOpremaKind = 'maska';
    if ($eqNow === '') {
        $eqNow = 'Maska/Futrola';
    }
}

$manualPhoneOpen = $selectedCatalogId === '' && (trim((string)($ad['brand'] ?? '')) !== '' || trim((string)($ad['model'] ?? '')) !== '');
$isBuy = $currentListing === 'buy';
$photosRequired = $currentType === 'telefon' && !$isBuy;
$priceWarnEur = warnAdPriceEur();
$priceEurNow = ($currentPriceType === 'fixed' && (float)($ad['price'] ?? 0) > 0)
    ? amountToEur((float)$ad['price'], $currentCurrency)
    : 0.0;
$showPriceConfirm = $priceEurNow > $priceWarnEur && $priceEurNow <= maxAdPriceEur($currentType);

$partQualityNow = trim((string)($ad['part_quality'] ?? ''));
$partFrameNow = trim((string)($ad['part_frame'] ?? ''));
$partColorNow = trim((string)($ad['part_color'] ?? ''));
$partSkuNow = trim((string)($ad['part_sku'] ?? ''));
$partStockNow = trim((string)($ad['part_stock'] ?? ''));
$partTestedNow = !empty($ad['part_tested']);
$partInstallNow = !empty($ad['part_install']);
$partInstallPriceNow = trim((string)($ad['part_install_price'] ?? ''));
$partBatteryHealthNow = trim((string)($ad['part_battery_health'] ?? ''));
$partAdhesiveNow = !empty($ad['part_adhesive']);
$partGlassTypeNow = trim((string)($ad['part_glass_type'] ?? ''));
$partBoardStorageNow = trim((string)($ad['part_board_storage'] ?? ''));
$partBoardLockNow = trim((string)($ad['part_board_lock'] ?? ''));
$partFaceIdNow = !empty($ad['part_face_id']);

$contactPrefilled = trim((string)$ad['location']) !== '' && trim($contactPhoneDisplay) !== '' && empty($formErrors['location']) && empty($formErrors['contact_phone']);
$initialWizardStep = 1;
if (!empty($formErrors['images'])) {
    $initialWizardStep = 2;
} elseif (!empty($formErrors['price']) || !empty($formErrors['location']) || !empty($formErrors['contact_phone'])) {
    $initialWizardStep = 3;
}

$step1Label = match ($currentUiType) {
    'delovi' => 'Deo',
    'oprema' => 'Oprema',
    'servis' => 'Usluga',
    default => 'Uređaj',
};
$step2Label = $currentUiType === 'delovi' ? 'Detalji' : 'Slike';
$descHintText = match ($currentUiType) {
    'delovi' => 'Predlog se sklapa iz vrste dela, klase, kompatibilnih modela, stanja i opcija ugradnje/slanja.',
    'oprema' => 'Predlog se sklapa iz vrste opreme, kompatibilnih modela, originalnosti, stanja i grada.',
    'servis' => 'Predlog se sklapa iz vrste servisnih usluga, podržanih brendova i lokacije.',
    default => 'Predlog se sklapa iz brenda, modela, memorije, stanja, BH i grada. Možeš da ga izmeniš.',
};
$sellerDisplayName = trim((string)(($ownerProfile['shop_name'] ?? '') ?: ($ownerProfile['full_name'] ?? '')));
$categoryChosen = $isEdit
    || (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST')
    || isset($_GET['more'])
    || trim((string)($_GET['katalog'] ?? '')) !== ''
    || trim((string)($_GET['tip'] ?? '')) !== ''
    || trim((string)($_GET['model'] ?? '')) !== '';
$chosenCatLabel = match ($currentUiType) {
    'delovi' => 'Delovi',
    'oprema' => 'Oprema',
    'servis' => 'Servis',
    default => 'Telefon',
};
$partsCondNow = $currentType === 'delovi' ? trim((string)($ad['condition_state'] ?? 'Novo')) : 'Novo';
if ($partsCondNow === '' || !in_array($partsCondNow, $schema['parts_conditions'] ?? ['Novo', 'Skinuto (Pulled)', 'Reparirano', 'Polovno'], true)) {
    $partsCondNow = 'Novo';
}
?>
<div class="main-wrap">
    <main class="content ad-form-page ad-form-page--v2 ad-form-page--wizard">
        <div class="breadcrumb"><a href="/index.php">Početna</a> › <?= $isEdit ? 'Izmena oglasa' : 'Postavi oglas' ?></div>

        <div class="ad-form-layout<?= $categoryChosen ? '' : ' is-picking-category' ?>" data-ad-form-layout>
            <div class="ad-form-main">
                <form method="POST" enctype="multipart/form-data" class="form-card ad-form-card" data-ad-form data-wizard-form data-category-chosen="<?= $categoryChosen ? '1' : '0' ?>" data-initial-step="<?= (int)$initialWizardStep ?>" data-is-edit="<?= $isEdit ? '1' : '0' ?>" data-draft-key="kt-ad-draft-v2">
                    <?= csrfField() ?>
                    <?php if (!$isEdit && $adSubmitToken !== ''): ?>
                        <input type="hidden" name="ad_submit_token" value="<?= h($adSubmitToken) ?>">
                    <?php endif; ?>
                    <input type="hidden" name="device_type" value="<?= h($currentDeviceType) ?>" data-device-type-hidden>
                    <input type="hidden" name="phone_model_id" value="<?= h($selectedCatalogId) ?>" data-phone-model-id>
                    <input type="hidden" name="phone_variant_id" value="<?= h((string)($ad['phone_variant_id'] ?? '')) ?>" data-phone-variant-id>
                    <input type="hidden" name="category_group" id="ad-category" value="<?= h((string)($ad['category_group'] ?? ($currentType === 'delovi' ? 'other_parts' : ($currentType === 'servis' ? 'service' : 'phones')))) ?>">
                    <input type="hidden" name="equipment_type" value="<?= h($eqNow) ?>" data-equipment-type>
                    <input type="hidden" name="parts_bucket" value="<?= h($currentPartsBucket) ?>" data-parts-bucket>
                    <script type="application/json" id="phone-catalog-data"><?= json_encode($catalogJson, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>

                    <div class="ad-form-head">
                        <div class="ad-form-head-row">
                            <div>
                                <h1 class="ad-form-title"><?= $isEdit ? 'Izmeni oglas' : 'Novi oglas' ?></h1>
                                <p class="ad-form-sub" data-form-subtitle><?= $isEdit ? 'Izmeni detalje oglasa u 3 pregledna koraka.' : ($categoryChosen ? 'Brza objava u 3 koraka — naslov i opis se sklapaju automatski.' : 'Izaberi šta postavljaš da otvorimo odgovarajuću formu.') ?></p>
                            </div>
                            <div class="ad-form-draft-bar" data-draft-status hidden role="status" aria-live="polite">
                                <span data-draft-text>Nacrt sačuvan</span>
                                <button type="button" class="ad-draft-clear-btn" data-draft-resume hidden>Nastavi</button>
                                <button type="button" class="ad-draft-clear-btn" data-draft-clear>Obriši</button>
                            </div>
                        </div>

                        <ol class="ad-form-progress" role="tablist" aria-label="Koraci objave" data-wizard-tabs <?= $categoryChosen ? '' : 'hidden' ?>>
                            <li class="<?= $initialWizardStep === 1 ? 'is-active' : ($initialWizardStep > 1 ? 'is-done' : '') ?>" data-wizard-tab-item="1">
                                <button type="button" class="ad-progress-btn" data-wizard-go="1" role="tab" aria-selected="<?= $initialWizardStep === 1 ? 'true' : 'false' ?>">
                                    <span class="ad-progress-num">1</span>
                                    <span class="ad-progress-label" data-step1-label><?= h($step1Label) ?></span>
                                </button>
                            </li>
                            <li class="<?= $initialWizardStep === 2 ? 'is-active' : ($initialWizardStep > 2 ? 'is-done' : '') ?>" data-wizard-tab-item="2">
                                <button type="button" class="ad-progress-btn" data-wizard-go="2" role="tab" aria-selected="<?= $initialWizardStep === 2 ? 'true' : 'false' ?>">
                                    <span class="ad-progress-num">2</span>
                                    <span class="ad-progress-label" data-step2-label><?= h($step2Label) ?></span>
                                </button>
                            </li>
                            <li class="<?= $initialWizardStep === 3 ? 'is-active' : '' ?>" data-wizard-tab-item="3">
                                <button type="button" class="ad-progress-btn" data-wizard-go="3" role="tab" aria-selected="<?= $initialWizardStep === 3 ? 'true' : 'false' ?>">
                                    <span class="ad-progress-num">3</span>
                                    <span class="ad-progress-label">Cena</span>
                                </button>
                            </li>
                        </ol>
                    </div>

                    <?php if ($formError !== ''): ?>
                        <p class="form-hint ad-form-error" data-form-error role="alert"><?= h($formError) ?></p>
                    <?php endif; ?>

                    <!-- KOMPAKTNA TRAKA IZABRANE KATEGORIJE (vidljiva tek kad se izabere kategorija) -->
                    <div class="ad-chosen-cat-bar" data-chosen-category-bar <?= $categoryChosen ? '' : 'hidden' ?>>
                        <div class="ad-chosen-cat-info">
                            <span class="ad-chosen-cat-muted">Kategorija:</span>
                            <strong data-chosen-cat-text><?= h($chosenCatLabel) ?></strong>
                        </div>
                        <button type="button" class="linkish" data-change-category-btn>Promeni kategoriju</button>
                    </div>

                    <!-- IZBOR KATEGORIJE (otvoren na ulazu; sklapa se kad se izabere kategorija) -->
                    <section class="ad-form-section ad-form-section--core ad-category-picker" data-category-picker <?= $categoryChosen ? 'hidden' : '' ?>>
                        <h3 class="ad-form-section-title">Šta postavljaš?</h3>
                        <div class="ad-type-tiles ad-type-tiles--four" role="radiogroup" aria-label="Kategorija">
                            <label class="ad-type-tile <?= $categoryChosen && $currentUiType === 'telefon' ? 'is-on' : '' ?>">
                                <input data-form-type type="radio" name="ad_type" value="telefon" <?= $categoryChosen && $currentUiType === 'telefon' ? 'checked' : '' ?>>
                                <span class="ad-type-tile-icon ad-type-tile-icon--phone" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="7" y="2.5" width="10" height="19" rx="2.2"/><path d="M11 18.5h2"/></svg>
                                </span>
                                <strong>Telefon</strong>
                                <small>Telefoni, tableti, satovi</small>
                            </label>
                            <label class="ad-type-tile <?= $categoryChosen && $currentUiType === 'delovi' ? 'is-on is-parts' : '' ?>">
                                <input data-form-type data-parts-bucket-opt="parts" type="radio" name="ad_type" value="delovi" <?= $categoryChosen && $currentUiType === 'delovi' ? 'checked' : '' ?>>
                                <span class="ad-type-tile-icon ad-type-tile-icon--parts" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="4" width="16" height="16" rx="2"/><rect x="9" y="9" width="6" height="6"/><path d="M9 1v3M15 1v3M9 20v3M15 20v3M20 9h3M20 14h3M1 9h3M1 14h3"/></svg>
                                </span>
                                <strong>Delovi</strong>
                                <small>Ekrani, baterije, ploče</small>
                            </label>
                            <label class="ad-type-tile <?= $categoryChosen && $currentUiType === 'oprema' ? 'is-on is-oprema' : '' ?>">
                                <input data-form-type data-parts-bucket-opt="oprema" type="radio" name="ad_type" value="delovi" <?= $categoryChosen && $currentUiType === 'oprema' ? 'checked' : '' ?>>
                                <span class="ad-type-tile-icon ad-type-tile-icon--oprema" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 13a8 8 0 0 1 16 0"/><rect x="3" y="13" width="4" height="7" rx="1.5"/><rect x="17" y="13" width="4" height="7" rx="1.5"/></svg>
                                </span>
                                <strong>Oprema</strong>
                                <small>Maske, punjači, stakla</small>
                            </label>
                            <label class="ad-type-tile <?= $categoryChosen && $currentUiType === 'servis' ? 'is-on is-service' : '' ?><?= !$allowServiceType ? ' is-locked' : '' ?>">
                                <input data-form-type type="radio" name="ad_type" value="servis" <?= $categoryChosen && $currentUiType === 'servis' ? 'checked' : '' ?> <?= !$allowServiceType ? 'disabled' : '' ?>>
                                <span class="ad-type-tile-icon ad-type-tile-icon--service" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a4 4 0 0 0-5.4 5.4l-5.6 5.6a1.6 1.6 0 0 0 2.3 2.3l5.6-5.6a4 4 0 0 0 5.4-5.4l-2.3 2.3-2.3-2.3 2.3-2.3z"/></svg>
                                </span>
                                <strong>Servis</strong>
                                <small><?= $allowServiceType ? 'Popravke i usluge' : 'Verifikovani servisi' ?></small>
                            </label>
                        </div>
                        <?php if (!$canPostService): ?>
                            <p class="form-hint ad-form-service-note">
                                Servis objavljuju firme sa <strong>potvrđenim PIB-om</strong>.
                                <?php if ($editingOwnService): ?> Možeš izmeniti postojeći servis oglas.
                                <?php elseif ($bizStatus === 'pending'): ?> Zahtev čeka potvrdu admina.
                                <?php elseif ($bizStatus === 'rejected'): ?> Zahtev odbijen — <a href="/nalog.php?tab=profil">Nalog</a>.
                                <?php else: ?> <a href="/nalog.php?tab=profil">Registruj firmu</a>.
                                <?php endif; ?>
                            </p>
                        <?php endif; ?>
                    </section>

                    <!-- FORMA U 3 KORAKA (otvara se čim korisnik izabere kategoriju) -->
                    <div class="ad-wizard-body" data-wizard-body <?= $categoryChosen ? '' : 'hidden' ?>>

                    <!-- ==================== KORAK 1: KATEGORIJA I MODEL ==================== -->
                    <div class="ad-wizard-step" data-wizard-step="1" <?= $initialWizardStep !== 1 ? 'hidden' : '' ?>>

                        <section class="ad-form-section" data-listing-types>
                            <h3 class="ad-form-section-title">Šta želiš?</h3>
                            <div class="chip-grid chip-grid-intent">
                                <label class="chip-option <?= $currentListing === 'sell' ? 'is-on' : '' ?>" data-listing-opt="sell" data-for-types="telefon,delovi" <?= $currentType === 'servis' ? 'hidden' : '' ?>>
                                    <input type="radio" name="listing_type" value="sell" data-listing-type <?= $currentListing === 'sell' ? 'checked' : '' ?>><span>Prodajem</span>
                                </label>
                                <label class="chip-option <?= $currentListing === 'buy' ? 'is-on' : '' ?>" data-listing-opt="buy" data-for-types="telefon,delovi" <?= $currentType === 'servis' ? 'hidden' : '' ?>>
                                    <input type="radio" name="listing_type" value="buy" data-listing-type <?= $currentListing === 'buy' ? 'checked' : '' ?>><span>Tražim</span>
                                </label>
                                <label class="chip-option <?= $currentListing === 'trade' ? 'is-on' : '' ?>" data-listing-opt="trade" data-for-types="telefon" <?= $currentType !== 'telefon' ? 'hidden' : '' ?>>
                                    <input type="radio" name="listing_type" value="trade" data-listing-type <?= $currentListing === 'trade' ? 'checked' : '' ?>><span>Menjam</span>
                                </label>
                                <label class="chip-option <?= $currentListing === 'service' ? 'is-on' : '' ?>" data-listing-opt="service" data-for-types="servis" <?= $currentType !== 'servis' ? 'hidden' : '' ?>>
                                    <input type="radio" name="listing_type" value="service" data-listing-type <?= $currentListing === 'service' ? 'checked' : '' ?>><span>Nudim uslugu</span>
                                </label>
                            </div>
                        </section>

                        <!-- TELEFON (Korak 1) -->
                        <section class="ad-form-section" data-panel="telefon" <?= $currentType !== 'telefon' ? 'hidden' : '' ?>>
                            <div class="form-group">
                                <label for="phone-search" data-phone-model-label><?= h($phoneModelLabel) ?></label>
                                <input type="search" id="phone-search" data-phone-search autocomplete="off" placeholder="npr. iPhone 15, Galaxy S24…" value="<?= h($selectedCatalog ? ($selectedCatalog['brand'] . ' ' . $selectedCatalog['name']) : trim(($ad['brand'] ?? '') . ' ' . ($ad['model'] ?? ''))) ?>">
                                <div class="ad-typeahead-list" data-phone-suggestions hidden role="listbox"></div>
                                <div class="form-group" data-storage-chips-wrap style="margin-top:10px;margin-bottom:0;">
                                    <label>Memorija</label>
                                    <div class="chip-grid" data-phone-variant-chips data-default-storage="<?= h(json_encode($storageOptions, JSON_UNESCAPED_UNICODE)) ?>">
                                        <?php foreach ($storageChipVariants as $variant): ?>
                                            <button type="button" class="chip-option <?= ($variantNow !== '' && $variantNow === $variant['id']) || ($storageNow !== '' && $storageNow === $variant['storage']) ? 'is-on' : '' ?>" data-variant-chip data-variant-id="<?= h($variant['id']) ?>" data-storage="<?= h($variant['storage']) ?>"><?= h($variant['storage']) ?></button>
                                        <?php endforeach; ?>
                                    </div>
                                    <select name="storage" data-title-source data-storage-select hidden aria-hidden="true" tabindex="-1">
                                        <option value="">—</option>
                                        <?php foreach ($storageOptions as $st): ?>
                                            <option value="<?= h($st) ?>" <?= $storageNow === $st ? 'selected' : '' ?>><?= h($st) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group" data-battery-field style="margin-top:12px;margin-bottom:0;" <?= $currentType !== 'telefon' ? 'hidden' : '' ?>>
                                    <label for="ad-battery-range">Baterija %</label>
                                    <div class="battery-scale<?= $batteryUnknown ? ' is-unknown' : '' ?>" data-battery-scale style="--bh-pct: <?= (int)$batterySlider ?>%; --bh-color: <?= h($batteryColor) ?>;">
                                        <div class="battery-scale-track">
                                            <input type="range" id="ad-battery-range" min="0" max="100" step="1" value="<?= (int)$batterySlider ?>" data-battery-range aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int)$batterySlider ?>" aria-valuetext="<?= $batteryUnknown ? 'nepoznato' : ((int)$batterySlider . '%') ?>" aria-label="Zdravlje baterije u procentima">
                                            <div class="battery-scale-ticks" aria-hidden="true"><span>0%</span><span>50%</span><span>100%</span></div>
                                        </div>
                                        <output class="battery-readout" data-battery-readout for="ad-battery-range"><?= $batteryUnknown ? '—' : ((int)$batterySlider . '%') ?></output>
                                    </div>
                                    <label class="check-inline battery-unknown-label">
                                        <input type="checkbox" data-battery-unknown <?= $batteryUnknown ? 'checked' : '' ?>>
                                        <span>Ne znam</span>
                                    </label>
                                    <input type="hidden" name="battery_health" data-battery-input data-title-source value="<?= $batteryUnknown ? '' : (int)$batterySlider ?>">
                                </div>
                                <p class="form-hint"><button type="button" class="linkish" data-manual-phone-toggle>Ne vidim model – ručni unos</button></p>
                            </div>
                            <div class="ad-form-more" data-manual-phone <?= $manualPhoneOpen ? '' : 'hidden' ?>>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label>Brend</label>
                                        <select name="brand" data-phone-brand data-title-source>
                                            <option value="">—</option>
                                            <?php foreach ($phoneBrands as $brand): ?>
                                                <option value="<?= h($brand) ?>" <?= ($ad['brand'] ?? '') === $brand ? 'selected' : '' ?>><?= h($brand) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label>Model</label>
                                        <input name="model" id="ad-model" data-title-source value="<?= h((string)$ad['model']) ?>" placeholder="npr. iPhone 13 Pro Max" autocomplete="off">
                                    </div>
                                </div>
                            </div>
                            <div class="form-group" data-trade-for-wrap <?= $currentListing === 'trade' ? '' : 'hidden' ?>>
                                <label for="trade-for">Menjam za…</label>
                                <input name="trade_for" id="trade-for" data-trade-for data-title-source value="<?= h((string)($ad['trade_for'] ?? '')) ?>" placeholder="npr. iPhone 14 Pro" maxlength="120" autocomplete="off">
                            </div>
                        </section>

                        <!-- DELOVI / OPREMA (Korak 1) -->
                        <section class="ad-form-section" data-panel="delovi" <?= $currentType !== 'delovi' ? 'hidden' : '' ?>>
                            <!-- Vrsta dela (samo za Delovi) -->
                            <div class="form-group" data-bucket-only="parts" <?= $currentPartsBucket !== 'parts' ? 'hidden' : '' ?>>
                                <label>Vrsta dela</label>
                                <div class="chip-grid chip-grid--parts">
                                    <?php foreach ($partsOnlyChips as $kindKey => $kindMeta): ?>
                                        <label class="chip-option chip-option--part <?= $currentPartsBucket === 'parts' && $currentPartKind === $kindKey ? 'is-on' : '' ?>">
                                            <input type="radio" name="parts_kind" value="<?= h($kindKey) ?>" data-parts-kind data-bucket-kind="parts" data-category-group="<?= h((string)$kindMeta['category_group']) ?>" data-equipment-value="<?= h((string)$kindMeta['equipment_type']) ?>" <?= $currentPartsBucket === 'parts' && $currentPartKind === $kindKey ? 'checked' : '' ?> <?= $currentPartsBucket !== 'parts' ? 'disabled' : '' ?>>
                                            <span><?= h((string)($kindMeta['icon'] ?? '')) ?> <?= h((string)$kindMeta['label']) ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- Vrsta opreme (samo za Oprema) -->
                            <div class="form-group" data-bucket-only="oprema" <?= $currentPartsBucket !== 'oprema' ? 'hidden' : '' ?>>
                                <label>Vrsta opreme</label>
                                <div class="chip-grid">
                                    <?php foreach ($opremaOnlyChips as $kindKey => $kindMeta): ?>
                                        <label class="chip-option <?= $currentPartsBucket === 'oprema' && $currentOpremaKind === $kindKey ? 'is-on' : '' ?>">
                                            <input type="radio" name="parts_kind" value="<?= h($kindKey) ?>" data-parts-kind data-bucket-kind="oprema" data-category-group="<?= h((string)$kindMeta['category_group']) ?>" data-equipment-value="<?= h((string)$kindMeta['equipment_type']) ?>" <?= $currentPartsBucket === 'oprema' && $currentOpremaKind === $kindKey ? 'checked' : '' ?> <?= $currentPartsBucket !== 'oprema' ? 'disabled' : '' ?>>
                                            <span><?= h((string)$kindMeta['label']) ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label for="parts-brand">Brend</label>
                                    <select name="brand_parts" id="parts-brand" data-parts-brand data-title-source>
                                        <option value="">—</option>
                                        <?php foreach ($phoneBrands as $brand): ?>
                                            <option value="<?= h($brand) ?>" <?= ($ad['brand'] ?? '') === $brand ? 'selected' : '' ?>><?= h($brand) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group" data-bucket-only="parts" <?= $currentPartsBucket !== 'parts' ? 'hidden' : '' ?>>
                                    <label for="part-sku">Šifra dela / Oznaka <span class="label-opt">(opciono)</span></label>
                                    <input type="text" name="part_sku" id="part-sku" data-part-sku maxlength="60" value="<?= h($partSkuNow) ?>" placeholder="npr. GH82-30464A ili A2482" autocomplete="off">
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="compat-search">Za koji model? <span class="label-opt">(možeš dodati više)</span></label>
                                <div class="ad-compat-input-row">
                                    <input type="search" id="compat-search" data-compat-search autocomplete="off" placeholder="Ukucaj model (npr. iPhone 13, Galaxy S23)…">
                                    <button type="button" class="btn-sm" data-compat-add-btn>+ Dodaj</button>
                                </div>
                                <div class="ad-typeahead-list" data-compat-suggestions hidden></div>
                                <div class="chip-grid ad-compat-chips" data-compat-chips></div>
                                <div class="ad-quick-models" data-quick-models hidden></div>
                                <input type="hidden" name="compatible_models" data-compat-value data-title-source value="<?= h((string)($ad['compatible_models'] ?? '')) ?>">
                            </div>

                            <!-- Oprema: Originalnost + Stanje ostaju kompaktno ovde -->
                            <div data-bucket-only="oprema" <?= $currentPartsBucket !== 'oprema' ? 'hidden' : '' ?>>
                                <div class="form-group">
                                    <label>Originalnost</label>
                                    <div class="chip-grid">
                                        <?php foreach (['Original' => 'Original', 'Kopija/A klasa' => 'Kopija', 'Univerzalno' => 'Univerzalno', 'Ne znam' => 'Ne znam'] as $val => $label): ?>
                                            <label class="chip-option <?= (string)($ad['originality'] ?? 'Ne znam') === $val ? 'is-on' : '' ?>">
                                                <input type="radio" name="originality" value="<?= h($val) ?>" data-title-source <?= (string)($ad['originality'] ?? 'Ne znam') === $val ? 'checked' : '' ?>><span><?= h($label) ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Stanje</label>
                                    <div class="chip-grid">
                                        <?php foreach (($schema['oprema_conditions'] ?? ['Novo', 'Polovno']) as $st): ?>
                                            <label class="chip-option <?= ($ad['condition_state'] ?? 'Novo') === $st ? 'is-on' : '' ?>">
                                                <input type="radio" name="condition_state_parts" value="<?= h($st) ?>" data-cond-parts data-cond-bucket="oprema" <?= ($ad['condition_state'] ?? 'Novo') === $st ? 'checked' : '' ?> <?= $currentPartsBucket !== 'oprema' ? 'disabled' : '' ?>><span><?= h($st) ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <!-- SERVIS (Korak 1) -->
                        <section class="ad-form-section" data-panel="servis" <?= $currentType !== 'servis' ? 'hidden' : '' ?>>
                            <div class="form-group"><label>Vrste usluga</label><?php renderChipGroup('service_types', $schema['service_types'], $serviceTypesSel); ?></div>
                            <div class="form-group"><label>Brendovi</label><?php renderChipGroupList('supported_brands', $phoneBrands, $supportedBrandsSel); ?></div>
                            <div class="form-group">
                                <div class="warranty-row">
                                    <label class="check-inline"><input type="checkbox" name="has_work_warranty" value="1" data-work-warranty-toggle <?= !empty($ad['has_work_warranty']) ? 'checked' : '' ?>><span>Garancija na rad</span></label>
                                    <div class="warranty-months" data-work-warranty-months <?= empty($ad['has_work_warranty']) ? 'hidden' : '' ?>>
                                        <input type="number" name="work_warranty_months" min="1" max="60" value="<?= !empty($ad['work_warranty_months']) ? (int)$ad['work_warranty_months'] : '' ?>" placeholder="Meseci">
                                    </div>
                                </div>
                            </div>
                            <div class="form-group"><label>Dodatno</label><?php renderChipGroup('service_extras', $schema['service_extras'], $serviceExtrasSel); ?></div>
                        </section>

                        <!-- Kategorija u izlogu (premeštena u Korak 1 gde logički pripada!) -->
                        <?php if (!empty($shopCategoriesForForm)): ?>
                            <section class="ad-form-section ad-form-section--compact" data-shop-category-wrap>
                                <div class="form-group" style="margin-bottom:0;">
                                    <label for="shop-category-id">Kategorija u tvom izlogu <span class="label-opt">(opciono)</span></label>
                                    <select name="shop_category_id" id="shop-category-id" data-shop-category>
                                        <option value="">Bez kategorije</option>
                                        <?php foreach ($shopCategoriesForForm as $sc): ?>
                                            <option value="<?= h($sc['id']) ?>" <?= ($currentShopCategoryId ?? '') === $sc['id'] ? 'selected' : '' ?>><?= h($sc['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </section>
                        <?php endif; ?>

                        <div class="ad-wizard-nav ad-wizard-nav--end">
                            <button type="button" class="btn-call ad-wizard-next-btn" data-wizard-next="2">
                                <span data-step1-next-text><?= $currentUiType === 'delovi' ? 'Dalje: Kvalitet i slike →' : 'Dalje: Fotografije →' ?></span>
                            </button>
                        </div>
                    </div>

                    <!-- ==================== KORAK 2: SPECIFIKACIJE I FOTOGRAFIJE ==================== -->
                    <div class="ad-wizard-step" data-wizard-step="2" <?= $initialWizardStep !== 2 ? 'hidden' : '' ?>>

                        <!-- Specifikacije dela (dinamički po vrsti dela, samo za Delovi) -->
                        <section class="ad-form-section" data-parts-specs-wrap <?= $currentUiType !== 'delovi' ? 'hidden' : '' ?>>
                            <div class="ad-spec-head">
                                <h3 class="ad-form-section-title" style="margin:0;">Specifikacije dela</h3>
                                <span class="ad-spec-badge" data-parts-spec-badge><?= h($eqNow ?: 'Displej/LCD') ?></span>
                            </div>

                            <!-- 2A: Ekran / LCD -->
                            <div class="ad-spec-group" data-spec-group="Displej/LCD" <?= $eqNow !== 'Displej/LCD' ? 'hidden' : '' ?>>
                                <div class="form-group">
                                    <label>Klasa / Kvalitet panela</label>
                                    <div class="chip-grid">
                                        <?php foreach (($schema['part_quality_screen'] ?? []) as $q): ?>
                                            <label class="chip-option <?= $partQualityNow === $q ? 'is-on' : '' ?>">
                                                <input type="radio" name="part_quality" value="<?= h($q) ?>" data-part-quality data-title-source <?= $partQualityNow === $q ? 'checked' : '' ?> <?= $eqNow !== 'Displej/LCD' ? 'disabled' : '' ?>>
                                                <span><?= h($q) ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label>Ram (okvir)</label>
                                        <div class="chip-grid">
                                            <?php foreach (($schema['part_frame_options'] ?? ['Sa ramom', 'Bez rama']) as $fr): ?>
                                                <label class="chip-option <?= $partFrameNow === $fr ? 'is-on' : '' ?>">
                                                    <input type="radio" name="part_frame" value="<?= h($fr) ?>" data-part-frame data-title-source <?= $partFrameNow === $fr ? 'checked' : '' ?> <?= $eqNow !== 'Displej/LCD' ? 'disabled' : '' ?>>
                                                    <span><?= h($fr) ?></span>
                                                </label>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label for="part-color-lcd">Boja okvira <span class="label-opt">(opciono)</span></label>
                                        <input type="text" id="part-color-lcd" name="part_color" data-part-color value="<?= h($partColorNow) ?>" maxlength="40" placeholder="npr. Crna, Bela, Plava" <?= $eqNow !== 'Displej/LCD' ? 'disabled' : '' ?>>
                                    </div>
                                </div>
                            </div>

                            <!-- 2B: Baterija -->
                            <div class="ad-spec-group" data-spec-group="Baterija" <?= $eqNow !== 'Baterija' ? 'hidden' : '' ?>>
                                <div class="form-group">
                                    <label>Klasa baterije</label>
                                    <div class="chip-grid">
                                        <?php foreach (($schema['part_quality_battery'] ?? []) as $q): ?>
                                            <label class="chip-option <?= $partQualityNow === $q ? 'is-on' : '' ?>">
                                                <input type="radio" name="part_quality" value="<?= h($q) ?>" data-part-quality data-title-source <?= $partQualityNow === $q ? 'checked' : '' ?> <?= $eqNow !== 'Baterija' ? 'disabled' : '' ?>>
                                                <span><?= h($q) ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Kapacitet / Zdravlje</label>
                                    <div class="chip-grid">
                                        <?php foreach (($schema['part_battery_health_options'] ?? ['100% (Nova)', '90%+', '85%+']) as $bhOpt): ?>
                                            <label class="chip-option <?= $partBatteryHealthNow === $bhOpt ? 'is-on' : '' ?>">
                                                <input type="radio" name="part_battery_health" value="<?= h($bhOpt) ?>" data-part-bh <?= $partBatteryHealthNow === $bhOpt ? 'checked' : '' ?> <?= $eqNow !== 'Baterija' ? 'disabled' : '' ?>>
                                                <span><?= h($bhOpt) ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <label class="check-inline">
                                    <input type="checkbox" name="part_adhesive" value="1" data-part-adhesive <?= $partAdhesiveNow ? 'checked' : '' ?> <?= $eqNow !== 'Baterija' ? 'disabled' : '' ?>>
                                    <span>Uključeno lepilo (stikeri za montažu)</span>
                                </label>
                            </div>

                            <!-- 2C: Staklo / Kućište -->
                            <div class="ad-spec-group" data-spec-group="Kućište/Staklo" <?= $eqNow !== 'Kućište/Staklo' ? 'hidden' : '' ?>>
                                <div class="form-group">
                                    <label>Tip kućišta / stakla</label>
                                    <div class="chip-grid">
                                        <?php foreach (($schema['part_glass_types'] ?? []) as $gt): ?>
                                            <label class="chip-option <?= $partGlassTypeNow === $gt ? 'is-on' : '' ?>">
                                                <input type="radio" name="part_glass_type" value="<?= h($gt) ?>" data-part-glass data-title-source <?= $partGlassTypeNow === $gt ? 'checked' : '' ?> <?= $eqNow !== 'Kućište/Staklo' ? 'disabled' : '' ?>>
                                                <span><?= h($gt) ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="part-color-housing">Boja <span class="label-opt">(opciono)</span></label>
                                    <input type="text" id="part-color-housing" name="part_color" data-part-color value="<?= h($partColorNow) ?>" maxlength="40" placeholder="npr. Midnight, Graphite, Zelena" <?= $eqNow !== 'Kućište/Staklo' ? 'disabled' : '' ?>>
                                </div>
                            </div>

                            <!-- 2D: Matična ploča -->
                            <div class="ad-spec-group" data-spec-group="Matična ploča" <?= $eqNow !== 'Matična ploča' ? 'hidden' : '' ?>>
                                <div class="form-group">
                                    <label>Memorija ploče</label>
                                    <div class="chip-grid">
                                        <?php foreach ($storageOptions as $st): ?>
                                            <label class="chip-option <?= $partBoardStorageNow === $st ? 'is-on' : '' ?>">
                                                <input type="radio" name="part_board_storage" value="<?= h($st) ?>" data-part-board-storage data-title-source <?= $partBoardStorageNow === $st ? 'checked' : '' ?> <?= $eqNow !== 'Matična ploča' ? 'disabled' : '' ?>>
                                                <span><?= h($st) ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Status naloga</label>
                                    <div class="chip-grid">
                                        <?php foreach (($schema['part_board_locks'] ?? []) as $lk): ?>
                                            <label class="chip-option <?= $partBoardLockNow === $lk ? 'is-on' : '' ?>">
                                                <input type="radio" name="part_board_lock" value="<?= h($lk) ?>" data-part-board-lock <?= $partBoardLockNow === $lk ? 'checked' : '' ?> <?= $eqNow !== 'Matična ploča' ? 'disabled' : '' ?>>
                                                <span><?= h($lk) ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <label class="check-inline">
                                    <input type="checkbox" name="part_face_id" value="1" data-part-face-id <?= $partFaceIdNow ? 'checked' : '' ?> <?= $eqNow !== 'Matična ploča' ? 'disabled' : '' ?>>
                                    <span>Uparen Face ID / Touch ID modul uključen</span>
                                </label>
                            </div>

                            <!-- 2E: Ostali delovi (Kamera, Konektor, Zvučnik, Ostalo) -->
                            <?php $isGeneralPartSpec = !in_array($eqNow, ['Displej/LCD', 'Baterija', 'Kućište/Staklo', 'Matična ploča'], true); ?>
                            <div class="ad-spec-group" data-spec-group="general" <?= !$isGeneralPartSpec ? 'hidden' : '' ?>>
                                <div class="form-group">
                                    <label>Klasa / Originalnost dela</label>
                                    <div class="chip-grid">
                                        <?php foreach (($schema['part_quality_general'] ?? []) as $q): ?>
                                            <label class="chip-option <?= $partQualityNow === $q ? 'is-on' : '' ?>">
                                                <input type="radio" name="part_quality" value="<?= h($q) ?>" data-part-quality data-title-source <?= $partQualityNow === $q ? 'checked' : '' ?> <?= !$isGeneralPartSpec ? 'disabled' : '' ?>>
                                                <span><?= h($q) ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Stanje dela -->
                            <div class="form-group" style="margin-top:14px;margin-bottom:0;">
                                <label>Stanje dela</label>
                                <div class="chip-grid">
                                    <?php foreach (($schema['parts_conditions'] ?? ['Novo', 'Skinuto (Pulled)', 'Reparirano', 'Polovno']) as $st): ?>
                                        <label class="chip-option <?= $partsCondNow === $st ? 'is-on' : '' ?>">
                                            <input type="radio" name="condition_state_parts" value="<?= h($st) ?>" data-cond-parts data-cond-bucket="parts" <?= $partsCondNow === $st ? 'checked' : '' ?> <?= $currentUiType !== 'delovi' ? 'disabled' : '' ?>>
                                            <span><?= h($st) ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </section>

                        <!-- Stanje telefona (u Koraku 2 pre slika) -->
                        <section class="ad-form-section" data-phone-condition-block <?= $currentType !== 'telefon' ? 'hidden' : '' ?>>
                            <div class="form-group" style="margin-bottom:0;">
                                <label>Stanje uređaja</label>
                                <div class="chip-grid">
                                    <?php foreach ($schema['phone_conditions'] as $st): ?>
                                        <label class="chip-option <?= ($ad['condition_state'] ?? 'Polovno') === $st ? 'is-on' : '' ?>">
                                            <input type="radio" name="condition_state" value="<?= h($st) ?>" data-cond-phone data-title-source <?= ($ad['condition_state'] ?? 'Polovno') === $st ? 'checked' : '' ?>><span><?= h($st) ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </section>

                        <!-- Fotografije -->
                        <section class="ad-form-section" data-shared-media>
                            <h3 class="ad-form-section-title">Fotografije <span data-photo-required <?= !$photosRequired ? 'hidden' : '' ?>>*</span></h3>
                            <div class="form-group" data-photo-block style="margin-bottom:0;">
                                <?php if (!empty($formErrors['images'])): ?><p class="field-error" role="alert"><?= h($formErrors['images']) ?></p><?php endif; ?>
                                <p class="form-hint" style="margin-top:0;">
                                    <span data-phone-photo-hint <?= !$photosRequired ? 'hidden' : '' ?>>Za prodaju telefona obavezna je bar jedna. </span>
                                    <span data-buy-photo-hint <?= $photosRequired ? 'hidden' : '' ?>>Fotografije su opcione (1 jasna slika ubrzava prodaju). </span>
                                    Do 20 — prva slika je naslovna.
                                </p>
                                <div class="photo-existing" data-photo-existing>
                                    <?php foreach ($existingImages as $idx => $img): ?>
                                        <div class="photo-existing-item" data-photo-item>
                                            <button type="button" class="photo-slot-remove" data-photo-remove aria-label="Ukloni sliku">×</button>
                                            <img src="<?= h((string)$img) ?>" alt="">
                                            <input type="hidden" name="image_order[]" value="<?= h((string)$img) ?>">
                                            <input type="hidden" name="keep_images[]" value="<?= h((string)$img) ?>">
                                            <label class="photo-cover"><input type="radio" name="cover_image" value="<?= h((string)$img) ?>" <?= $idx === 0 ? 'checked' : '' ?>> Naslovna</label>
                                            <div class="photo-reorder">
                                                <button type="button" class="btn-sm" data-photo-up aria-label="Pomeri sliku napred" title="Pomeri napred">↑</button>
                                                <button type="button" class="btn-sm" data-photo-down aria-label="Pomeri sliku nazad" title="Pomeri nazad">↓</button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <label class="ad-photo-add" data-photo-drop>
                                    <input type="file" name="images[]" accept="image/*,.heic,.heif" multiple data-photo-input <?= $photosRequired && $existingImages === [] ? 'required' : '' ?>>
                                    <span>+ Dodaj fotografije<br><small>Galerija, kamera ili prevuci slike ovde</small></span>
                                </label>
                                <label class="ad-photo-camera-link">
                                    <input type="file" accept="image/*,.heic,.heif" capture="environment" data-photo-camera>
                                    <span>Samo kamera</span>
                                </label>
                                <div data-photo-status-host aria-live="polite"></div>
                                <div class="photo-upload" data-photo-preview></div>
                            </div>
                        </section>

                        <!-- Više detalja za Telefon -->
                        <section class="ad-form-section ad-form-section--compact" data-panel-more="telefon" <?= $currentType !== 'telefon' ? 'hidden' : '' ?>>
                            <button type="button" class="ad-form-more-toggle" data-phone-more-toggle aria-expanded="<?= $phoneExtraOpen ? 'true' : 'false' ?>"><?= $phoneExtraOpen ? 'Manje detalja ▴' : 'Više detalja (RAM, boja, SIM, oprema…) ▾' ?></button>
                            <div class="ad-form-more" data-phone-more <?= $phoneExtraOpen ? '' : 'hidden' ?>>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label>Tip uređaja</label>
                                        <select data-device-type-select>
                                            <?php foreach ($schema['device_types'] as $dtKey => $dtLabel): ?>
                                                <option value="<?= h($dtKey) ?>" <?= $currentDeviceType === $dtKey ? 'selected' : '' ?>><?= h($dtLabel) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="form-group"><label>RAM</label>
                                        <select name="ram" data-ram-select><option value="">—</option>
                                            <?php
                                            $ramValue = trim((string)($ad['ram'] ?? ''));
                                            if ($ramValue === '' && $selectedCatalogRam !== '') {
                                                $ramValue = $selectedCatalogRam;
                                            }
                                            foreach ($schema['ram_options'] as $ram): ?>
                                                <option value="<?= h($ram) ?>" <?= $ramValue === $ram ? 'selected' : '' ?>><?= h($ram) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-group" data-color-field>
                                    <label>Boja</label>
                                    <div class="chip-grid" data-color-chips <?= $selectedCatalogColors === [] ? 'hidden' : '' ?>>
                                        <?php foreach ($selectedCatalogColors as $colorOpt): ?>
                                            <button type="button" class="chip-option <?= $colorNow === $colorOpt ? 'is-on' : '' ?>" data-color-chip="<?= h($colorOpt) ?>"><?= h($colorOpt) ?></button>
                                        <?php endforeach; ?>
                                        <button type="button" class="chip-option <?= $colorIsOther ? 'is-on' : '' ?>" data-color-chip="__other__">Ostalo</button>
                                    </div>
                                    <input name="color" data-color-input data-title-source value="<?= h($colorNow) ?>" placeholder="npr. Graphite" autocomplete="off" <?= ($selectedCatalogColors !== [] && !$colorIsOther) ? 'hidden' : '' ?>>
                                </div>
                                <div class="form-group"><label>SIM</label>
                                    <div class="chip-grid" data-sim-chips>
                                        <?php foreach ($schema['sim_statuses'] as $sim): ?>
                                            <label class="chip-option <?= (string)($ad['sim_status'] ?? '') === $sim ? 'is-on' : '' ?>">
                                                <input type="radio" name="sim_status" value="<?= h($sim) ?>" <?= (string)($ad['sim_status'] ?? '') === $sim ? 'checked' : '' ?>><span><?= h($sim) ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                        <label class="chip-option <?= (string)($ad['sim_status'] ?? '') === '' ? 'is-on' : '' ?>">
                                            <input type="radio" name="sim_status" value="" <?= (string)($ad['sim_status'] ?? '') === '' ? 'checked' : '' ?>><span>Ne znam</span>
                                        </label>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <div class="warranty-row">
                                        <label class="check-inline"><input type="checkbox" name="has_warranty" value="1" data-warranty-toggle data-title-source <?= !empty($ad['has_warranty']) ? 'checked' : '' ?>><span>Garancija</span></label>
                                        <div class="warranty-months" data-warranty-months <?= empty($ad['has_warranty']) ? 'hidden' : '' ?>>
                                            <input type="number" name="warranty_months" min="1" max="60" inputmode="numeric" value="<?= !empty($ad['warranty_months']) ? (int)$ad['warranty_months'] : '' ?>" placeholder="Meseci">
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group" style="margin-bottom:0;"><label>Oprema</label><?php renderChipGroup('accessories', $schema['phone_accessories'], $accessoriesSel); ?></div>
                            </div>
                        </section>

                        <div class="ad-wizard-nav">
                            <button type="button" class="btn-outline ad-wizard-prev-btn" data-wizard-prev="1">← Nazad</button>
                            <button type="button" class="btn-call ad-wizard-next-btn" data-wizard-next="3">Dalje: Cena i objava →</button>
                        </div>
                    </div>

                    <!-- ==================== KORAK 3: CENA, OPIS, KONTAKT I OBJAVA ==================== -->
                    <div class="ad-wizard-step" data-wizard-step="3" <?= $initialWizardStep !== 3 ? 'hidden' : '' ?>>
                        <section class="ad-form-section">
                            <h3 class="ad-form-section-title">Cena i dostupnost</h3>

                            <div class="form-group" data-title-price-block>
                                <label data-price-label><?= $isBuy ? 'Budžet do' : ($currentType === 'servis' ? 'Cena od' : 'Cena') ?></label>
                                <?php if (!empty($formErrors['price'])): ?><p class="field-error"><?= h($formErrors['price']) ?></p><?php endif; ?>
                                <div class="price-type-row" data-price-type-row>
                                    <label class="price-type-option <?= $currentPriceType === 'fixed' ? 'is-on' : '' ?>">
                                        <input type="radio" name="price_type" value="fixed" data-price-type <?= $currentPriceType === 'fixed' ? 'checked' : '' ?>><span data-price-fixed-label><?= $isBuy ? 'Budžet' : ($currentType === 'servis' ? 'Od' : 'Iznos') ?></span>
                                    </label>
                                    <label class="price-type-option <?= $currentPriceType !== 'fixed' ? 'is-on' : '' ?>">
                                        <input type="radio" name="price_type" value="negotiable" data-price-type <?= $currentPriceType !== 'fixed' ? 'checked' : '' ?>><span>Po dogovoru</span>
                                    </label>
                                </div>
                                <div class="price-amount-row" data-price-amount-row <?= $currentPriceType !== 'fixed' ? 'hidden' : '' ?>
                                     data-eur-rsd-rate="<?= h((string)eurRsdRate()) ?>"
                                     data-price-warn-eur="<?= h((string)$priceWarnEur) ?>"
                                     data-price-max-telefon="<?= h((string)maxAdPriceEur('telefon')) ?>"
                                     data-price-max-delovi="<?= h((string)maxAdPriceEur('delovi')) ?>"
                                     data-price-max-servis="<?= h((string)maxAdPriceEur('servis')) ?>">
                                    <input type="number" step="1" min="1" name="price" inputmode="numeric" data-price-input value="<?= $currentPriceType === 'fixed' ? h((string)$ad['price']) : '' ?>" placeholder="Iznos" <?= $currentPriceType === 'fixed' ? ($currentType === 'servis' ? '' : 'required') : 'disabled' ?>>
                                    <div class="price-currency-toggle">
                                        <label class="price-cur-option <?= $currentCurrency === 'eur' ? 'is-on' : '' ?>"><input type="radio" name="currency" value="eur" data-price-currency <?= $currentCurrency === 'eur' ? 'checked' : '' ?>><span>EUR</span></label>
                                        <label class="price-cur-option <?= $currentCurrency === 'rsd' ? 'is-on' : '' ?>"><input type="radio" name="currency" value="rsd" data-price-currency <?= $currentCurrency === 'rsd' ? 'checked' : '' ?>><span>RSD</span></label>
                                    </div>
                                </div>
                                <p class="form-hint price-convert-hint" data-price-convert hidden></p>
                                <p class="form-hint price-sanity-hint" data-price-sanity hidden></p>
                                <label class="price-confirm-label" data-price-confirm-wrap <?= $showPriceConfirm ? '' : 'hidden' ?>>
                                    <input type="checkbox" name="price_confirmed" value="1" data-price-confirm <?= $showPriceConfirm && !empty($_POST['price_confirmed']) ? 'checked' : '' ?>>
                                    <span>Potvrđujem da je cena tačna</span>
                                </label>
                            </div>

                            <!-- Dostupnost i opcije specifične za delove -->
                            <div class="ad-parts-step3-extras" data-parts-step3-extras <?= $currentUiType !== 'delovi' ? 'hidden' : '' ?>>
                                <div class="form-group">
                                    <label>Dostupnost / Količina</label>
                                    <div class="chip-grid">
                                        <?php foreach (($schema['part_stock_options'] ?? ['1 kom', 'Više komada', 'Po porudžbini']) as $stOpt): ?>
                                            <label class="chip-option <?= $partStockNow === $stOpt ? 'is-on' : '' ?>">
                                                <input type="radio" name="part_stock" value="<?= h($stOpt) ?>" data-part-stock <?= $partStockNow === $stOpt ? 'checked' : '' ?> <?= $currentUiType !== 'delovi' ? 'disabled' : '' ?>>
                                                <span><?= h($stOpt) ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <div class="ad-parts-checks">
                                    <label class="check-inline">
                                        <input type="checkbox" name="part_tested" value="1" data-part-tested <?= $partTestedNow ? 'checked' : '' ?> <?= $currentUiType !== 'delovi' ? 'disabled' : '' ?>>
                                        <span>Testiran pre slanja</span>
                                    </label>
                                    <label class="check-inline">
                                        <input type="checkbox" name="part_install" value="1" data-part-install-toggle <?= $partInstallNow ? 'checked' : '' ?> <?= $currentUiType !== 'delovi' ? 'disabled' : '' ?>>
                                        <span>Moguća ugradnja u servisu</span>
                                    </label>
                                    <div class="ad-install-price-wrap" data-part-install-price-wrap <?= !$partInstallNow ? 'hidden' : '' ?>>
                                        <input type="text" name="part_install_price" data-part-install-price value="<?= h($partInstallPriceNow) ?>" maxlength="40" placeholder="npr. +20€ ugradnja" <?= $currentUiType !== 'delovi' ? 'disabled' : '' ?>>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <!-- Jedinstven blok za Naslov i Opis -->
                        <section class="ad-form-section">
                            <div class="ad-title-box" data-title-preview-block>
                                <div class="ad-title-box-head">
                                    <span class="ad-title-box-label">Naslov oglasa</span>
                                    <button type="button" class="linkish" data-title-edit-toggle>Izmeni ručno</button>
                                </div>
                                <p class="ad-title-preview-inline" data-title-preview><?= h($titlePreview !== '' ? $titlePreview : 'Biće napravljen automatski') ?></p>
                                <div class="ad-title-edit-row" data-title-edit <?= trim((string)($ad['title'] ?? '')) !== '' && $isEdit ? '' : 'hidden' ?>>
                                    <input name="title" id="ad-title" data-ad-title data-keep-enabled="1" maxlength="120" autocomplete="off" value="<?= h((string)$ad['title']) ?>" placeholder="Ručni naslov oglasa">
                                    <button type="button" class="btn-sm" data-suggest-title>Osveži</button>
                                </div>
                            </div>

                            <div class="form-group" style="margin-top:14px;margin-bottom:0;">
                                <div class="ad-desc-head">
                                    <label for="ad-description">Opis <span class="label-opt">(opciono)</span></label>
                                    <button type="button" class="btn-sm" data-suggest-description>✨ Predloži opis</button>
                                </div>
                                <textarea id="ad-description" name="description" rows="4" data-ad-description placeholder="Stanje, napomena o konektoru, slanju ili garanciji…"><?= h((string)$ad['description']) ?></textarea>
                                <p class="form-hint" data-description-hint><?= h($descHintText) ?></p>
                            </div>
                        </section>

                        <!-- Kontakt i lokacija (kompaktan bar ako su već popunjeni iz profila) -->
                        <section class="ad-form-section">
                            <?php if ($contactPrefilled): ?>
                                <div class="ad-contact-summary" data-contact-summary>
                                    <div class="ad-contact-summary-info">
                                        <span>📍 <strong data-contact-city-readout><?= h((string)$ad['location']) ?></strong></span>
                                        <span class="ad-contact-sep">·</span>
                                        <span>📞 <strong data-contact-phone-readout><?= h($contactPhoneDisplay) ?></strong></span>
                                        <?php if ($sellerDisplayName !== ''): ?>
                                            <span class="ad-contact-pill"><?= h($sellerDisplayName) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <button type="button" class="linkish" data-contact-edit-toggle>Promeni</button>
                                </div>
                            <?php endif; ?>

                            <div class="form-row ad-contact-fields" data-contact-fields <?= $contactPrefilled ? 'hidden' : '' ?>>
                                <div class="form-group" style="margin-bottom:0;">
                                    <label for="ad-location" data-location-label><?= $currentType === 'servis' ? 'Adresa / grad *' : 'Grad *' ?></label>
                                    <?php if (!empty($formErrors['location'])): ?><p class="field-error"><?= h($formErrors['location']) ?></p><?php endif; ?>
                                    <input name="location" id="ad-location" data-location-input list="city-suggestions" value="<?= h((string)$ad['location']) ?>" placeholder="npr. Beograd" required autocomplete="address-level2">
                                </div>
                                <div class="form-group" style="margin-bottom:0;">
                                    <label for="ad-contact-phone">Telefon *</label>
                                    <?php if (!empty($formErrors['contact_phone'])): ?><p class="field-error"><?= h($formErrors['contact_phone']) ?></p><?php endif; ?>
                                    <input name="contact_phone" id="ad-contact-phone" data-phone-input type="tel" inputmode="tel" placeholder="06x xxx xxxx" value="<?= h($contactPhoneDisplay) ?>" required autocomplete="tel">
                                </div>
                            </div>
                        </section>

                        <?php if ($isEdit || isAdmin()): ?>
                            <section class="ad-form-section">
                                <h3 class="ad-form-section-title">Status</h3>
                                <div class="form-group form-checks" style="margin-bottom:0;">
                                    <?php if ($isEdit): ?>
                                        <label class="type-chip" style="min-width:auto;flex:none;"><input type="checkbox" name="is_active" <?= (int)($ad['is_active'] ?? 1) === 1 ? 'checked' : '' ?>> Aktivan</label>
                                        <label class="type-chip" style="min-width:auto;flex:none;"><input type="checkbox" name="is_sold" <?= !empty($ad['is_sold']) ? 'checked' : '' ?>> Prodato</label>
                                    <?php endif; ?>
                                    <?php if (isAdmin()): ?>
                                        <label class="type-chip" style="min-width:auto;flex:none;"><input type="checkbox" name="is_promoted" <?= !empty($ad['is_promoted']) ? 'checked' : '' ?>> TOP (admin)</label>
                                    <?php endif; ?>
                                </div>
                            </section>
                        <?php endif; ?>

                        <div class="ad-wizard-nav ad-wizard-nav--submit">
                            <button type="button" class="btn-outline ad-wizard-prev-btn" data-wizard-prev="2">← Nazad</button>
                            <div class="ad-form-submit">
                                <button class="btn-call" type="submit"><?= $isEdit ? 'Sačuvaj izmene' : 'Objavi oglas' ?></button>
                                <?php if (!$isEdit): ?>
                                    <button class="btn-outline btn-outline--green" type="submit" name="save_and_add_another" value="1" data-add-another-btn>
                                        <?= $currentUiType === 'delovi' ? 'Objavi i dodaj sledeći deo ↻' : 'Objavi i dodaj još' ?>
                                    </button>
                                <?php else: ?>
                                    <a href="/nalog.php?tab=oglasi" class="btn-outline">Odustani</a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php if (!$isEdit): ?>
                            <p class="form-hint" style="margin-top:10px;text-align:center;">
                                <span data-add-another-hint <?= $currentUiType !== 'delovi' ? 'hidden' : '' ?>>„Objavi i dodaj sledeći deo“ zadržava brend, izlog, grad i telefon za brz unos više delova. · </span>
                                TOP isticanje možeš aktivirati odmah posle objave u sekciji Moji oglasi.
                            </p>
                        <?php endif; ?>
                    </div>
                    </div><!-- /[data-wizard-body] -->

                    <datalist id="city-suggestions">
                        <?php foreach ($cfg['cities'] as $city): ?><option value="<?= h($city) ?>"></option><?php endforeach; ?>
                    </datalist>
                </form>
            </div>

            <!-- DESNA KOLONA (Desktop): Pregled oglasa uživo -->
            <aside class="ad-form-preview-aside" aria-label="Pregled oglasa uživo" data-ad-live-preview>
                <div class="ad-preview-card">
                    <div class="ad-preview-head">
                        <span>Pregled oglasa uživo</span>
                        <span class="ad-preview-score" data-preview-score>—</span>
                    </div>
                    <div class="ad-preview-media" data-preview-media>
                        <img src="" alt="" data-preview-img hidden>
                        <div class="ad-preview-placeholder" data-preview-placeholder>
                            <span class="ad-preview-emoji" data-preview-emoji>📱</span>
                            <span data-preview-photo-hint>Prva dodata slika će se videti ovde</span>
                        </div>
                        <span class="ad-preview-badge-intent" data-preview-intent>PRODAJEM</span>
                        <span class="ad-preview-badge-cat" data-preview-cat><?= h(ucfirst($currentUiType)) ?></span>
                    </div>
                    <div class="ad-preview-body">
                        <div class="ad-preview-title" data-preview-title><?= h($titlePreview !== '' ? $titlePreview : 'Naslov oglasa') ?></div>
                        <div class="ad-preview-price" data-preview-price>—</div>
                        <div class="ad-preview-chips" data-preview-chips></div>
                        <div class="ad-preview-compat" data-preview-compat hidden></div>
                        <div class="ad-preview-desc" data-preview-desc>Opis oglasa će se prikazati ovde.</div>
                        <div class="ad-preview-foot">
                            <span data-preview-city>📍 <?= h((string)$ad['location'] ?: 'Grad') ?></span>
                            <span data-preview-meta></span>
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    </main>
</div>
