<?php
declare(strict_types=1);
/**
 * Shared listing filters (sidebar + mobile drawer).
 * Expects: $cfg, $schema, $type, $listingType, $deviceType, $brand, $location, $condition,
 * $minPrice, $maxPrice, $model, $categoryGroup, $sort, $search, $filterLayout, $equipmentGroup
 * $filterLayout: 'sidebar' | 'drawer'
 */
$filterLayout = $filterLayout ?? 'sidebar';
$equipmentGroup = $equipmentGroup ?? '';
$browseCat = browseCategoryKey((string)$type, (string)$equipmentGroup);
$browseCatOptions = [
    '' => 'Sve',
    'telefon' => 'Telefoni',
    'parts' => 'Delovi',
    'oprema' => 'Oprema',
    'servis' => 'Servis',
];
$listingTypeOptions = [
    '' => 'Sve',
    'sell' => 'Prodajem',
    'buy' => 'Tražim',
    'trade' => 'Zamena',
];
$listingType = $listingType ?? '';
$showDeviceType = $browseCat === '' || $browseCat === 'telefon';
$showListingIntent = $browseCat !== 'servis';
$showCondition = $browseCat !== 'servis';
$pricePresets = [
    ['label' => 'do 100€', 'min' => '', 'max' => '100'],
    ['label' => '100–300€', 'min' => '100', 'max' => '300'],
    ['label' => '300–600€', 'min' => '300', 'max' => '600'],
    ['label' => '600€+', 'min' => '600', 'max' => ''],
];
$uid = $filterLayout === 'drawer' ? 'm' : 'd';
?>
<?php if ($search !== ''): ?>
    <input type="hidden" name="q" value="<?= h($search) ?>">
<?php endif; ?>
<?php if ($sort !== '' && $sort !== 'newest'): ?>
    <input type="hidden" name="sort" value="<?= h($sort) ?>">
<?php endif; ?>
<?php if ($categoryGroup !== ''): ?>
    <input type="hidden" name="category_group" value="<?= h($categoryGroup) ?>">
<?php endif; ?>

<div class="filter-field">
    <span class="filter-label" id="filter-type-<?= h($uid) ?>">Kategorija</span>
    <div class="filter-chips" role="radiogroup" aria-labelledby="filter-type-<?= h($uid) ?>" data-browse-cat-group>
        <?php foreach ($browseCatOptions as $val => $label): ?>
            <label class="filter-chip<?= $browseCat === $val ? ' is-active' : '' ?>">
                <input type="radio" name="browse_cat" value="<?= h($val) ?>" <?= $browseCat === $val ? 'checked' : '' ?>>
                <span><?= h($label) ?></span>
            </label>
        <?php endforeach; ?>
    </div>
</div>

<div class="filter-field" data-cat-scope="all,telefon,parts,oprema"<?= !$showListingIntent ? ' hidden' : '' ?>>
    <span class="filter-label" id="filter-listing-<?= h($uid) ?>">Namera</span>
    <div class="filter-chips" role="radiogroup" aria-labelledby="filter-listing-<?= h($uid) ?>">
        <?php foreach ($listingTypeOptions as $val => $label): ?>
            <label class="filter-chip<?= $listingType === $val ? ' is-active' : '' ?>">
                <input type="radio" name="listing_type" value="<?= h($val) ?>" <?= $listingType === $val ? 'checked' : '' ?>>
                <span><?= h($label) ?></span>
            </label>
        <?php endforeach; ?>
    </div>
</div>

<div class="filter-field" data-cat-scope="all,telefon"<?= !$showDeviceType ? ' hidden' : '' ?>>
    <label class="filter-label" for="filter-device-<?= h($uid) ?>">Tip uređaja</label>
    <select class="filter-select" id="filter-device-<?= h($uid) ?>" name="device_type">
        <option value="">Svi tipovi</option>
        <?php foreach ($schema['device_types'] as $dtKey => $dtLabel): ?>
            <option value="<?= h($dtKey) ?>" <?= $deviceType === $dtKey ? 'selected' : '' ?>><?= h($dtLabel) ?></option>
        <?php endforeach; ?>
    </select>
</div>

<div class="filter-field">
    <label class="filter-label" for="filter-brand-<?= h($uid) ?>">Brend</label>
    <select class="filter-select" id="filter-brand-<?= h($uid) ?>" name="brand">
        <option value="">Svi brendovi</option>
        <?php foreach ($cfg['brands'] as $b): ?>
            <option value="<?= h($b) ?>" <?= $brand === $b ? 'selected' : '' ?>><?= h($b) ?></option>
        <?php endforeach; ?>
    </select>
</div>

<?php if ($categoryGroup !== '' && !empty($cfg['groups'][$categoryGroup]['models'])): ?>
<div class="filter-field">
    <label class="filter-label" for="filter-model-<?= h($uid) ?>">Model</label>
    <select class="filter-select" id="filter-model-<?= h($uid) ?>" name="model">
        <option value="">Svi modeli</option>
        <?php foreach ($cfg['groups'][$categoryGroup]['models'] as $m): ?>
            <option value="<?= h($m) ?>" <?= $model === $m ? 'selected' : '' ?>><?= h($m) ?></option>
        <?php endforeach; ?>
    </select>
</div>
<?php endif; ?>

<div class="filter-field">
    <label class="filter-label" for="filter-city-<?= h($uid) ?>">Grad</label>
    <select class="filter-select" id="filter-city-<?= h($uid) ?>" name="location">
        <option value="">Svi gradovi</option>
        <?php foreach ($cfg['cities'] as $city): ?>
            <option value="<?= h($city) ?>" <?= $location === $city ? 'selected' : '' ?>><?= h($city) ?></option>
        <?php endforeach; ?>
    </select>
</div>

<div class="filter-field" data-cat-scope="all,telefon,parts,oprema"<?= !$showCondition ? ' hidden' : '' ?>>
    <span class="filter-label" id="filter-cond-<?= h($uid) ?>">Stanje</span>
    <div class="filter-chips filter-chips-wrap" role="radiogroup" aria-labelledby="filter-cond-<?= h($uid) ?>">
        <label class="filter-chip<?= $condition === '' ? ' is-active' : '' ?>">
            <input type="radio" name="condition" value="" <?= $condition === '' ? 'checked' : '' ?>>
            <span>Sve</span>
        </label>
        <?php
        $conditionOptions = ['Novo', 'Kao novo', 'Polovno', 'Oštećeno/Za delove'];
        foreach ($conditionOptions as $st):
            ?>
            <label class="filter-chip<?= $condition === $st ? ' is-active' : '' ?>">
                <input type="radio" name="condition" value="<?= h($st) ?>" <?= $condition === $st ? 'checked' : '' ?>>
                <span><?= h($st) ?></span>
            </label>
        <?php endforeach; ?>
    </div>
</div>

<?php
$equipmentType = $equipmentType ?? '';
$minBattery = $minBattery ?? '';
$showPartsEquip = $browseCat === 'parts' || ($browseCat === '' && $equipmentGroup === 'parts');
$showBatteryFilter = $browseCat === '' || $browseCat === 'telefon';
$partsEquipOptions = $schema['parts_equipment_types'] ?? [];
?>

<?php if ($partsEquipOptions !== []): ?>
<div class="filter-field" data-cat-scope="parts"<?= !$showPartsEquip ? ' hidden' : '' ?>>
    <span class="filter-label" id="filter-equip-<?= h($uid) ?>">Vrsta dela</span>
    <div class="filter-chips filter-chips-wrap" role="radiogroup" aria-labelledby="filter-equip-<?= h($uid) ?>">
        <label class="filter-chip<?= $equipmentType === '' ? ' is-active' : '' ?>">
            <input type="radio" name="equipment_type" value="" <?= $equipmentType === '' ? 'checked' : '' ?>>
            <span>Sve</span>
        </label>
        <?php foreach ($partsEquipOptions as $eq): ?>
            <?php if ($eq === 'Rezervni delovi') {
                continue;
            } ?>
            <label class="filter-chip<?= $equipmentType === $eq ? ' is-active' : '' ?>">
                <input type="radio" name="equipment_type" value="<?= h($eq) ?>" <?= $equipmentType === $eq ? 'checked' : '' ?>>
                <span><?= h($eq) ?></span>
            </label>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<div class="filter-field" data-cat-scope="all,telefon"<?= !$showBatteryFilter ? ' hidden' : '' ?>>
    <span class="filter-label" id="filter-bh-<?= h($uid) ?>">Battery Health</span>
    <div class="filter-chips filter-chips-wrap" role="radiogroup" aria-labelledby="filter-bh-<?= h($uid) ?>">
        <?php
        $bhOptions = ['' => 'Sve', '85' => '85%+', '90' => '90%+', '95' => '95%+', '100' => '100%'];
        foreach ($bhOptions as $val => $label):
            ?>
            <label class="filter-chip<?= (string)$minBattery === (string)$val ? ' is-active' : '' ?>">
                <input type="radio" name="min_battery" value="<?= h((string)$val) ?>" <?= (string)$minBattery === (string)$val ? 'checked' : '' ?>>
                <span><?= h($label) ?></span>
            </label>
        <?php endforeach; ?>
    </div>
</div>

<div class="filter-field">
    <span class="filter-label">Cena (€)</span>
    <div class="filter-price-row">
        <input class="filter-select filter-price-input" type="number" name="min_price" inputmode="numeric" min="0" step="1" placeholder="Od" value="<?= h($minPrice) ?>" aria-label="Cena od">
        <span class="filter-price-sep" aria-hidden="true">–</span>
        <input class="filter-select filter-price-input" type="number" name="max_price" inputmode="numeric" min="0" step="1" placeholder="Do" value="<?= h($maxPrice) ?>" aria-label="Cena do">
    </div>
    <div class="filter-price-presets" data-price-presets>
        <?php foreach ($pricePresets as $preset):
            $isActive = (string)$minPrice === (string)$preset['min'] && (string)$maxPrice === (string)$preset['max'];
            ?>
            <button type="button" class="filter-preset<?= $isActive ? ' is-active' : '' ?>"
                    data-min="<?= h($preset['min']) ?>"
                    data-max="<?= h($preset['max']) ?>"
                    aria-pressed="<?= $isActive ? 'true' : 'false' ?>"><?= h($preset['label']) ?></button>
        <?php endforeach; ?>
    </div>
</div>
