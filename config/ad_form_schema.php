<?php

declare(strict_types=1);

/**
 * Opcije i pomoćne funkcije za dinamičku formu oglasa.
 */
function adPhoneBrands(): array
{
    $fromSettings = siteSettings()['brands'] ?? [];
    $fallback = ['Apple', 'Samsung', 'Xiaomi', 'Huawei', 'Google', 'Motorola', 'Nokia', 'OnePlus', 'Honor', 'Oppo', 'Realme', 'Ostalo'];
    $list = [];
    foreach ((is_array($fromSettings) && $fromSettings !== [] ? $fromSettings : $fallback) as $b) {
        $b = trim((string)$b);
        if ($b !== '' && !in_array($b, $list, true)) {
            $list[] = $b;
        }
    }
    if (!in_array('Ostalo', $list, true)) {
        $list[] = 'Ostalo';
    }
    return $list;
}

function adFormSchema(): array
{
    return [
        'listing_types' => [
            'sell' => 'Prodaja',
            'buy' => 'Tražim / Kupovina',
            'trade' => 'Zamena',
            'service' => 'Nudim uslugu',
        ],
        'phone_brands' => adPhoneBrands(),
        'phone_conditions' => ['Novo', 'Kao novo', 'Polovno', 'Oštećeno/Za delove'],
        'storage_options' => ['64GB', '128GB', '256GB', '512GB', '1TB'],
        'ram_options' => ['4GB', '6GB', '8GB', '12GB', '16GB'],
        'sim_statuses' => ['SIM Free', 'Zaključan na mrežu', 'Dual SIM/eSIM'],
        'phone_accessories' => [
            'box' => 'Originalna kutija',
            'charger' => 'Punjač',
            'cable' => 'Kabl',
            'glass' => 'Zaštitno staklo',
            'case' => 'Maska',
        ],
        'equipment_types' => [
            // Rezervni delovi
            'Displej/LCD',
            'Baterija',
            'Kućište/Staklo',
            'Matična ploča',
            'Kamera',
            'Konektor/Flex',
            'Zvučnik/Mikrofon',
            'Alati za servis',
            'Rezervni delovi',
            // Oprema
            'Maska/Futrola',
            'Zaštitno staklo',
            'Punjač/Kabl',
            'Slušalice',
            'PowerBank',
            'Ostalo',
        ],
        'parts_equipment_types' => [
            'Displej/LCD',
            'Baterija',
            'Kućište/Staklo',
            'Matična ploča',
            'Kamera',
            'Konektor/Flex',
            'Zvučnik/Mikrofon',
            'Alati za servis',
            'Rezervni delovi',
        ],
        'oprema_equipment_types' => [
            'Maska/Futrola',
            'Zaštitno staklo',
            'Punjač/Kabl',
            'Slušalice',
            'PowerBank',
            'Ostalo',
        ],
        'device_types' => [
            'phone' => 'Telefon',
            'tablet' => 'Tablet',
            'watch' => 'Pametni sat',
            'earbuds' => 'Slušalice / AirPods',
            'other' => 'Ostalo',
        ],
        'parts_conditions' => ['Novo', 'Skinuto (Pulled)', 'Reparirano', 'Polovno'],
        'oprema_conditions' => ['Novo', 'Polovno'],
        'originality_options' => ['Original', 'Kopija/A klasa', 'Univerzalno', 'Ne znam'],
        'part_quality_screen' => ['Original Service Pack', 'Original (Pulled)', 'Soft OLED', 'Hard OLED', 'Incell / LCD', 'TFT'],
        'part_quality_battery' => ['Original Service Pack', 'Original (Skinuta)', 'Zamenska (Zero Cycle)', 'Pojačana'],
        'part_quality_general' => ['Original Service Pack', 'Original (Skinut)', 'Zamenski (AAA)'],
        'part_frame_options' => ['Sa ramom', 'Bez rama'],
        'part_stock_options' => ['1 kom', 'Više komada', 'Po porudžbini'],
        'part_battery_health_options' => ['100% (Nova)', '90%+', '85%+'],
        'part_glass_types' => ['Samo zadnje staklo', 'Kompletno kućište', 'Srednji ram'],
        'part_board_locks' => ['Čista (bez iCloud/FRP)', 'Zaključana / Za delove'],
        'parts_only_chips' => [
            'screen' => ['label' => 'Ekran/LCD', 'icon' => '📱', 'category_group' => 'other_parts', 'equipment_type' => 'Displej/LCD'],
            'battery' => ['label' => 'Baterija', 'icon' => '🔋', 'category_group' => 'other_parts', 'equipment_type' => 'Baterija'],
            'housing' => ['label' => 'Staklo / Kućište', 'icon' => '🧱', 'category_group' => 'other_parts', 'equipment_type' => 'Kućište/Staklo'],
            'board' => ['label' => 'Matična ploča', 'icon' => '🧩', 'category_group' => 'other_parts', 'equipment_type' => 'Matična ploča'],
            'camera' => ['label' => 'Kamera', 'icon' => '📷', 'category_group' => 'other_parts', 'equipment_type' => 'Kamera'],
            'connector' => ['label' => 'Konektor / Flex', 'icon' => '🔌', 'category_group' => 'other_parts', 'equipment_type' => 'Konektor/Flex'],
            'audio_part' => ['label' => 'Zvučnik / Mik.', 'icon' => '🔊', 'category_group' => 'other_parts', 'equipment_type' => 'Zvučnik/Mikrofon'],
            'other_part' => ['label' => 'Ostali delovi', 'icon' => '⚙️', 'category_group' => 'other_parts', 'equipment_type' => 'Rezervni delovi'],
        ],
        'oprema_only_chips' => [
            'maska' => ['label' => 'Maska', 'category_group' => 'cases_protection', 'equipment_type' => 'Maska/Futrola'],
            'glass' => ['label' => 'Zaštitno staklo', 'category_group' => 'cases_protection', 'equipment_type' => 'Zaštitno staklo'],
            'charger' => ['label' => 'Punjač/kabl', 'category_group' => 'chargers_cables', 'equipment_type' => 'Punjač/Kabl'],
            'audio' => ['label' => 'Slušalice', 'category_group' => 'audio_accessories', 'equipment_type' => 'Slušalice'],
            'powerbank' => ['label' => 'PowerBank', 'category_group' => 'chargers_cables', 'equipment_type' => 'PowerBank'],
            'other' => ['label' => 'Ostalo', 'category_group' => 'other_parts', 'equipment_type' => 'Ostalo'],
        ],
        'parts_kind_chips' => [
            'screen' => ['label' => 'Ekran/LCD', 'category_group' => 'other_parts', 'equipment_type' => 'Displej/LCD'],
            'battery' => ['label' => 'Baterija', 'category_group' => 'other_parts', 'equipment_type' => 'Baterija'],
            'housing' => ['label' => 'Staklo/Kućište', 'category_group' => 'other_parts', 'equipment_type' => 'Kućište/Staklo'],
            'board' => ['label' => 'Matična ploča', 'category_group' => 'other_parts', 'equipment_type' => 'Matična ploča'],
            'camera' => ['label' => 'Kamera', 'category_group' => 'other_parts', 'equipment_type' => 'Kamera'],
            'connector' => ['label' => 'Konektor/Flex', 'category_group' => 'other_parts', 'equipment_type' => 'Konektor/Flex'],
            'audio_part' => ['label' => 'Zvučnik/Mikrofon', 'category_group' => 'other_parts', 'equipment_type' => 'Zvučnik/Mikrofon'],
            'other_part' => ['label' => 'Delovi', 'category_group' => 'other_parts', 'equipment_type' => 'Rezervni delovi'],
            'maska' => ['label' => 'Maska', 'category_group' => 'cases_protection', 'equipment_type' => 'Maska/Futrola'],
            'glass' => ['label' => 'Zaštitno staklo', 'category_group' => 'cases_protection', 'equipment_type' => 'Zaštitno staklo'],
            'charger' => ['label' => 'Punjač/kabl', 'category_group' => 'chargers_cables', 'equipment_type' => 'Punjač/Kabl'],
            'audio' => ['label' => 'Slušalice', 'category_group' => 'audio_accessories', 'equipment_type' => 'Slušalice'],
            'powerbank' => ['label' => 'PowerBank', 'category_group' => 'chargers_cables', 'equipment_type' => 'PowerBank'],
            'other' => ['label' => 'Ostalo', 'category_group' => 'other_parts', 'equipment_type' => 'Ostalo'],
        ],
        'service_types' => [
            'screen' => 'Zamena ekrana',
            'battery' => 'Zamena baterije',
            'unlock' => 'Dekodiranje',
            'board' => 'Popravka ploče',
            'water' => 'Čišćenje od vode',
            'software' => 'Softver',
            'diag' => 'Dijagnostika',
        ],
        'service_extras' => [
            'onsite' => 'Dolazak na adresu',
            'mail' => 'Slanje poštom',
            'loaner' => 'Zamenski telefon',
            'invoice' => 'Račun/Faktura',
        ],
        'contact_methods' => [
            'call' => 'Poziv',
            'message' => 'Poruke na platformi',
            'viber' => 'Viber',
            'whatsapp' => 'WhatsApp',
        ],
        'pickup_methods' => [
            'pickup' => 'Lično preuzimanje',
            'courier' => 'Slanje kurirskom službom',
        ],
    ];
}

function normalizeListingType(string $type, string $adType = 'telefon'): string
{
    $type = strtolower(trim($type));
    $allowed = ['sell', 'buy', 'trade', 'service'];
    if (!in_array($type, $allowed, true)) {
        $type = $adType === 'servis' ? 'service' : 'sell';
    }
    if ($adType === 'servis') {
        return 'service';
    }
    if ($type === 'service' && $adType !== 'servis') {
        return 'sell';
    }
    return $type;
}

function listingTypeLabel(array $ad): string
{
    $schema = adFormSchema();
    $key = getAdListingType($ad);
    return (string)($schema['listing_types'][$key] ?? 'Prodaja');
}

function getAdListingType(array $ad): string
{
    return normalizeListingType((string)($ad['listing_type'] ?? 'sell'), getAdType($ad));
}

function isBuyListing(array $ad): bool
{
    return getAdListingType($ad) === 'buy';
}

function isTradeListing(array $ad): bool
{
    return getAdListingType($ad) === 'trade';
}

/** Kratki bedž za listu/detalj (prazno za običnu prodaju). */
function adIntentBadgeLabel(array $ad): string
{
    return match (getAdListingType($ad)) {
        'buy' => 'Tražim',
        'trade' => 'Zamena',
        'service' => 'Usluga',
        default => '',
    };
}

/** Naslov sa jasnim prefiksom namere (Tražim / Zamena). */
function adDisplayTitle(array $ad): string
{
    $title = trim((string)($ad['title'] ?? ''));
    if ($title === '') {
        return $title;
    }
    $title = (string)preg_replace_callback(
        '/\b(\d+\s*(?:GB|TB))\s+\1\b/iu',
        static fn(array $m): string => strtoupper((string)preg_replace('/\s+/', '', $m[1])),
        $title
    );
    $lower = mb_strtolower($title);
    $type = getAdListingType($ad);
    if ($type === 'buy') {
        if (
            !str_starts_with($lower, 'tražim')
            && !str_starts_with($lower, 'trazim')
            && !str_starts_with($lower, 'kupujem')
        ) {
            return 'Tražim: ' . $title;
        }
    } elseif ($type === 'trade') {
        if (
            !str_starts_with($lower, 'zamena')
            && !str_starts_with($lower, 'menjam')
        ) {
            return 'Zamena: ' . $title;
        }
    }
    return $title;
}

/** Glavni tekst u ceni/status bloku na kartici. */
function adCardPriceMainLabel(array $ad): string
{
    if (isBuyListing($ad)) {
        if (!isAdPriceOpen($ad) && (float)($ad['price'] ?? 0) > 0) {
            return 'Do ' . formatAdPrice($ad);
        }
        return 'Traži se';
    }
    if (isTradeListing($ad) && isAdPriceOpen($ad)) {
        return 'Zamena';
    }
    return isAdPriceOpen($ad) ? 'Po dogovoru' : formatAdPrice($ad);
}

/**
 * @return list<string>
 */
function allowedDeviceTypes(): array
{
    return array_keys(adFormSchema()['device_types']);
}

function normalizeDeviceType(string $type): string
{
    $type = strtolower(trim($type));
    return in_array($type, allowedDeviceTypes(), true) ? $type : 'phone';
}

function getAdDeviceType(array $ad): string
{
    if (getAdType($ad) !== 'telefon') {
        return '';
    }
    return normalizeDeviceType((string)($ad['device_type'] ?? 'phone'));
}

function deviceTypeLabel(string $type): string
{
    $schema = adFormSchema();
    $key = normalizeDeviceType($type);
    return (string)($schema['device_types'][$key] ?? 'Telefon');
}

/** Javni label kategorije (Tablet, Deo, Servis…). */
function adCategoryLabel(array $ad): string
{
    $type = getAdType($ad);
    if ($type === 'telefon') {
        return deviceTypeLabel(getAdDeviceType($ad));
    }
    return adTypeLabel($type);
}

/** @return list<string> */
function normalizeStringList($value, array $allowed = []): array
{
    if (!is_array($value)) {
        return [];
    }
    $out = [];
    foreach ($value as $item) {
        $item = trim((string)$item);
        if ($item === '') {
            continue;
        }
        if ($allowed !== [] && !in_array($item, $allowed, true)) {
            continue;
        }
        if (!in_array($item, $out, true)) {
            $out[] = $item;
        }
    }
    return $out;
}

/**
 * Parsira dodatna polja forme u payload oglasa.
 *
 * @return array<string, mixed>
 */
function parseAdFormExtras(array $post, string $adType): array
{
    $schema = adFormSchema();
    $listingType = normalizeListingType((string)($post['listing_type'] ?? 'sell'), $adType);

    $contactMethods = normalizeStringList($post['contact_methods'] ?? [], array_keys($schema['contact_methods']));
    if ($contactMethods === []) {
        $contactMethods = ['call', 'message'];
    }
    $pickupMethods = normalizeStringList($post['pickup_methods'] ?? [], array_keys($schema['pickup_methods']));
    if ($pickupMethods === []) {
        $pickupMethods = ['pickup'];
    }

    $extras = [
        'listing_type' => $listingType,
        'contact_methods' => $contactMethods,
        'pickup_methods' => $pickupMethods,
        'device_type' => '',
        'ram' => '',
        'color' => '',
        'sim_status' => '',
        'battery_health' => null,
        'has_warranty' => 0,
        'warranty_months' => null,
        'accessories' => [],
        'equipment_type' => '',
        'compatible_models' => '',
        'originality' => '',
        'part_quality' => '',
        'part_frame' => '',
        'part_color' => '',
        'part_sku' => '',
        'part_stock' => '',
        'part_tested' => 0,
        'part_install' => 0,
        'part_install_price' => '',
        'part_battery_health' => '',
        'part_adhesive' => 0,
        'part_glass_type' => '',
        'part_board_storage' => '',
        'part_board_lock' => '',
        'part_face_id' => 0,
        'trade_for' => '',
        'service_types' => [],
        'supported_brands' => [],
        'has_work_warranty' => 0,
        'work_warranty_months' => null,
        'service_extras' => [],
    ];

    if ($adType === 'telefon') {
        $extras['device_type'] = normalizeDeviceType((string)($post['device_type'] ?? 'phone'));
        $extras['ram'] = in_array((string)($post['ram'] ?? ''), $schema['ram_options'], true)
            ? (string)$post['ram'] : trim((string)($post['ram'] ?? ''));
        $extras['color'] = trim((string)($post['color'] ?? ''));
        $sim = trim((string)($post['sim_status'] ?? ''));
        $extras['sim_status'] = in_array($sim, $schema['sim_statuses'], true) ? $sim : '';
        $bhRaw = trim((string)($post['battery_health'] ?? ''));
        if ($bhRaw === 'lt85' || $bhRaw === 'below85' || $bhRaw === 'ispod85') {
            $extras['battery_health'] = 84;
        } elseif ($bhRaw !== '' && is_numeric($bhRaw)) {
            $extras['battery_health'] = max(0, min(100, (int)$bhRaw));
        }
        $extras['has_warranty'] = isset($post['has_warranty']) ? 1 : 0;
        if ($extras['has_warranty']) {
            $wm = (int)($post['warranty_months'] ?? 0);
            $extras['warranty_months'] = $wm > 0 ? $wm : null;
        }
        $extras['accessories'] = normalizeStringList($post['accessories'] ?? [], array_keys($schema['phone_accessories']));
        if ($listingType === 'trade') {
            $extras['trade_for'] = mb_substr(trim((string)($post['trade_for'] ?? '')), 0, 120);
        }
    }

    if ($adType === 'delovi') {
        $eq = trim((string)($post['equipment_type'] ?? ''));
        $extras['equipment_type'] = in_array($eq, $schema['equipment_types'], true) ? $eq : $eq;
        $extras['compatible_models'] = mb_substr(trim((string)($post['compatible_models'] ?? '')), 0, 240);
        $orig = trim((string)($post['originality'] ?? ''));
        $extras['originality'] = in_array($orig, $schema['originality_options'], true) ? $orig : '';

        $allowedQualities = array_values(array_unique(array_merge(
            $schema['part_quality_screen'] ?? [],
            $schema['part_quality_battery'] ?? [],
            $schema['part_quality_general'] ?? []
        )));
        $pq = trim((string)($post['part_quality'] ?? ''));
        $extras['part_quality'] = in_array($pq, $allowedQualities, true) ? $pq : mb_substr($pq, 0, 60);

        $pf = trim((string)($post['part_frame'] ?? ''));
        $extras['part_frame'] = in_array($pf, $schema['part_frame_options'] ?? [], true) ? $pf : '';
        $extras['part_color'] = mb_substr(trim((string)($post['part_color'] ?? '')), 0, 40);
        $extras['part_sku'] = mb_substr(trim((string)($post['part_sku'] ?? '')), 0, 60);

        $ps = trim((string)($post['part_stock'] ?? ''));
        $extras['part_stock'] = in_array($ps, $schema['part_stock_options'] ?? [], true) ? $ps : '';
        $extras['part_tested'] = !empty($post['part_tested']) ? 1 : 0;
        $extras['part_install'] = !empty($post['part_install']) ? 1 : 0;
        $extras['part_install_price'] = $extras['part_install']
            ? mb_substr(trim((string)($post['part_install_price'] ?? '')), 0, 40)
            : '';

        $pbh = trim((string)($post['part_battery_health'] ?? ''));
        $extras['part_battery_health'] = in_array($pbh, $schema['part_battery_health_options'] ?? [], true) ? $pbh : '';
        $extras['part_adhesive'] = !empty($post['part_adhesive']) ? 1 : 0;

        $pgt = trim((string)($post['part_glass_type'] ?? ''));
        $extras['part_glass_type'] = in_array($pgt, $schema['part_glass_types'] ?? [], true) ? $pgt : '';

        $pbs = trim((string)($post['part_board_storage'] ?? ''));
        $extras['part_board_storage'] = in_array($pbs, $schema['storage_options'] ?? [], true) ? $pbs : '';
        $pbl = trim((string)($post['part_board_lock'] ?? ''));
        $extras['part_board_lock'] = in_array($pbl, $schema['part_board_locks'] ?? [], true) ? $pbl : '';
        $extras['part_face_id'] = !empty($post['part_face_id']) ? 1 : 0;

        // Ako korisnik izabere klasu dela bez ručnog polja Originalnost, automatski popuni Originalnost radi kompatibilnosti filtera.
        if (($extras['originality'] === '' || $extras['originality'] === 'Ne znam') && $extras['part_quality'] !== '') {
            if (stripos($extras['part_quality'], 'Original') === 0) {
                $extras['originality'] = 'Original';
            } else {
                $extras['originality'] = 'Kopija/A klasa';
            }
        }
    }

    if ($adType === 'servis') {
        $extras['service_types'] = normalizeStringList($post['service_types'] ?? [], array_keys($schema['service_types']));
        $extras['supported_brands'] = normalizeStringList($post['supported_brands'] ?? [], $schema['phone_brands']);
        $extras['has_work_warranty'] = isset($post['has_work_warranty']) ? 1 : 0;
        if ($extras['has_work_warranty']) {
            $wm = (int)($post['work_warranty_months'] ?? 0);
            $extras['work_warranty_months'] = $wm > 0 ? $wm : null;
        }
        $extras['service_extras'] = normalizeStringList($post['service_extras'] ?? [], array_keys($schema['service_extras']));
    }

    return $extras;
}

/**
 * Lista atributa za prikaz na detalju oglasa.
 *
 * @return list<array{label:string,value:string}>
 */
function adAttributeRows(array $ad): array
{
    $schema = adFormSchema();
    $type = getAdType($ad);
    $rows = [];

    $add = static function (string $label, $value) use (&$rows): void {
        $value = trim((string)$value);
        if ($value === '') {
            return;
        }
        $rows[] = ['label' => $label, 'value' => $value];
    };

    $add('Tip oglasa', listingTypeLabel($ad));

    if ($type === 'telefon') {
        $add('Tip uređaja', deviceTypeLabel(getAdDeviceType($ad)));
        $add('Brend', $ad['brand'] ?? '');
        $add('Model', $ad['model'] ?? '');
        $add('Stanje', $ad['condition_state'] ?? '');
        $add('Memorija', $ad['storage'] ?? '');
        $add('RAM', $ad['ram'] ?? '');
        $add('Boja', $ad['color'] ?? '');
        $add('SIM', $ad['sim_status'] ?? '');
        if (isset($ad['battery_health']) && $ad['battery_health'] !== null && $ad['battery_health'] !== '' && is_numeric($ad['battery_health'])) {
            $bh = max(0, min(100, (int)$ad['battery_health']));
            $add('Battery Health', $bh . '%');
        }
        if (isTradeListing($ad)) {
            $add('Menjam za', $ad['trade_for'] ?? '');
        }
        if (!empty($ad['has_warranty'])) {
            $months = (int)($ad['warranty_months'] ?? 0);
            $add('Garancija', $months > 0 ? $months . ' mes.' : 'Da');
        }
        $acc = is_array($ad['accessories'] ?? null) ? $ad['accessories'] : [];
        if ($acc !== []) {
            $labels = [];
            foreach ($acc as $key) {
                $labels[] = $schema['phone_accessories'][$key] ?? $key;
            }
            $add('Prateća oprema', implode(', ', $labels));
        }
    } elseif ($type === 'delovi') {
        $isPart = function_exists('adEquipmentGroup') && adEquipmentGroup($ad) === 'parts';
        $add($isPart ? 'Vrsta dela' : 'Tip opreme', $ad['equipment_type'] ?? '');
        $add('Kompatibilno', $ad['compatible_models'] ?? '');
        $add('Stanje', $ad['condition_state'] ?? '');
        $add('Klasa / Kvalitet', $ad['part_quality'] ?? '');
        $add('Ram', $ad['part_frame'] ?? '');
        $add('Tip kućišta', $ad['part_glass_type'] ?? '');
        $add('Memorija ploče', $ad['part_board_storage'] ?? '');
        $add('Status naloga', $ad['part_board_lock'] ?? '');
        if (!empty($ad['part_face_id'])) {
            $add('Face ID / Touch ID', 'Uključen');
        }
        $add('Kapacitet baterije', $ad['part_battery_health'] ?? '');
        if (!empty($ad['part_adhesive'])) {
            $add('Lepilo / stikeri', 'Uključeno');
        }
        $add('Boja', $ad['part_color'] ?? '');
        if (trim((string)($ad['part_quality'] ?? '')) === '') {
            $add('Originalnost', $ad['originality'] ?? '');
        }
        $add('Šifra dela', $ad['part_sku'] ?? '');
        $add('Dostupnost', $ad['part_stock'] ?? '');
        if (!empty($ad['part_tested'])) {
            $add('Testiran', 'Ispitan pre slanja');
        }
        if (!empty($ad['part_install'])) {
            $ip = trim((string)($ad['part_install_price'] ?? ''));
            $add('Ugradnja u servisu', $ip !== '' ? 'Moguća (' . $ip . ')' : 'Moguća');
        }
        $add('Brend', $ad['brand'] ?? '');
    } else {
        $svc = is_array($ad['service_types'] ?? null) ? $ad['service_types'] : [];
        if ($svc !== []) {
            $labels = [];
            foreach ($svc as $key) {
                $labels[] = $schema['service_types'][$key] ?? $key;
            }
            $add('Usluge', implode(', ', $labels));
        }
        $brands = is_array($ad['supported_brands'] ?? null) ? $ad['supported_brands'] : [];
        if ($brands !== []) {
            $add('Brendovi', implode(', ', $brands));
        }
        if (!empty($ad['has_work_warranty'])) {
            $months = (int)($ad['work_warranty_months'] ?? 0);
            $add('Garancija na rad', $months > 0 ? $months . ' mes.' : 'Da');
        }
        $extra = is_array($ad['service_extras'] ?? null) ? $ad['service_extras'] : [];
        if ($extra !== []) {
            $labels = [];
            foreach ($extra as $key) {
                $labels[] = $schema['service_extras'][$key] ?? $key;
            }
            $add('Dodatno', implode(', ', $labels));
        }
    }

    $contact = is_array($ad['contact_methods'] ?? null) ? $ad['contact_methods'] : [];
    if ($contact !== []) {
        $labels = [];
        foreach ($contact as $key) {
            $labels[] = $schema['contact_methods'][$key] ?? $key;
        }
        $add('Kontakt', implode(', ', $labels));
    }

    $pickup = is_array($ad['pickup_methods'] ?? null) ? $ad['pickup_methods'] : [];
    if ($pickup !== []) {
        $labels = [];
        foreach ($pickup as $key) {
            $labels[] = $schema['pickup_methods'][$key] ?? $key;
        }
        $add('Preuzimanje', implode(', ', $labels));
    }

    return $rows;
}

/**
 * Predloži SEO naslov iz polja forme (bez AI).
 */
function suggestAdTitle(array $ad): string
{
    $type = getAdType($ad);

    if ($type === 'delovi') {
        $eq = trim((string)($ad['equipment_type'] ?? ''));
        $compat = trim((string)($ad['compatible_models'] ?? ''));
        $model = trim((string)($ad['model'] ?? ''));
        $orig = trim((string)($ad['originality'] ?? ''));
        $partQuality = trim((string)($ad['part_quality'] ?? ''));
        $partFrame = trim((string)($ad['part_frame'] ?? ''));
        $boardStorage = trim((string)($ad['part_board_storage'] ?? ''));
        $glassType = trim((string)($ad['part_glass_type'] ?? ''));
        if ($orig === 'Ne znam') {
            $orig = '';
        }
        // Prikazni naziv chipa (npr. Ekran/LCD) umesto internog equipment_type.
        $head = $eq;
        foreach ((adFormSchema()['parts_kind_chips'] ?? []) as $chip) {
            if (($chip['equipment_type'] ?? '') === $eq && ($chip['label'] ?? '') !== '') {
                $head = (string)$chip['label'];
                break;
            }
        }
        if ($eq === 'Kućište/Staklo' && $glassType !== '') {
            $head = match ($glassType) {
                'Kompletno kućište' => 'Kućište',
                'Samo zadnje staklo' => 'Zadnje staklo',
                'Srednji ram' => 'Srednji ram',
                default => $head,
            };
        } elseif ($eq === 'Rezervni delovi') {
            $head = 'Delovi';
        } elseif ($eq === '' || $eq === 'Ostalo') {
            $head = 'Oprema';
        }
        $for = $compat !== '' ? $compat : $model;
        $title = $head;
        if ($for !== '') {
            $title .= ' za ' . $for;
        }
        if ($eq === 'Matična ploča' && $boardStorage !== '') {
            $title .= ' ' . $boardStorage;
        }
        if ($partQuality !== '') {
            $title .= ' – ' . $partQuality;
            if ($eq === 'Displej/LCD' && $partFrame !== '') {
                $title .= ' (' . mb_strtolower($partFrame) . ')';
            }
        } elseif ($orig !== '') {
            $title .= ' – ' . $orig;
        }
        return mb_strimwidth(trim($title), 0, 120, '');
    }

    if ($type === 'servis') {
        $parts = ['Servis'];
        $types = is_array($ad['service_types'] ?? null) ? $ad['service_types'] : [];
        $schema = adFormSchema();
        foreach ($types as $key) {
            $label = (string)($schema['service_types'][$key] ?? '');
            if ($label !== '') {
                $parts[] = $label;
                break;
            }
        }
        $title = trim(implode(' — ', array_unique($parts)));
        $existing = trim((string)($ad['title'] ?? ''));
        if ($title === 'Servis' && $existing !== '') {
            return mb_strimwidth($existing, 0, 120, '');
        }
        return mb_strimwidth($title, 0, 120, '');
    }

    $brand = trim((string)($ad['brand'] ?? ''));
    $model = trim((string)($ad['model'] ?? ''));
    $storage = trim((string)($ad['storage'] ?? ''));
    $condition = trim((string)($ad['condition_state'] ?? ''));
    $parts = [];
    $modelHasBrandCue = $model !== '' && preg_match('/^(iphone|galaxy|pixel|redmi|poco|xiaomi|huawei|honor|nothing)\b/iu', $model) === 1;
    if ($brand !== '' && $brand !== 'Ostalo' && $model !== '' && (str_starts_with(mb_strtolower($model), mb_strtolower($brand)) || $modelHasBrandCue)) {
        $parts[] = $model;
    } else {
        if ($brand !== '' && $brand !== 'Ostalo') {
            $parts[] = $brand;
        }
        if ($model !== '') {
            $parts[] = $model;
        }
    }
    if ($storage !== '' && ($model === '' || preg_match('/\b' . preg_quote($storage, '/') . '\b/iu', $model) !== 1)) {
        $parts[] = $storage;
    }
    $batteryRaw = $ad['battery_health'] ?? null;
    if ($batteryRaw !== null && $batteryRaw !== '' && is_numeric($batteryRaw)) {
        $parts[] = 'BH ' . max(0, min(100, (int)$batteryRaw)) . '%';
    }
    $title = trim(implode(' ', $parts));
    if ($condition !== '') {
        $title = trim($title . ($title !== '' ? ' – ' : '') . $condition);
    }
    if (isTradeListing($ad)) {
        $tradeFor = trim((string)($ad['trade_for'] ?? ''));
        if ($tradeFor !== '') {
            $title = trim($title . ($title !== '' ? ' ' : '') . 'za ' . $tradeFor);
        }
    }
    return mb_strimwidth($title, 0, 120, '');
}
