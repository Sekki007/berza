<?php

declare(strict_types=1);

/**
 * Shared helpers for KupiTelefon mobile JSON API.
 * Additive only — does not change website HTML flows.
 */

function mobileApiJson(array $payload, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function mobileApiCors(): void
{
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token, X-Requested-With');
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

function mobileFormatAdCard(array $ad): array
{
    $img = function_exists('adPrimaryListingThumb') ? adPrimaryListingThumb($ad) : null;
    $path = function_exists('adUrl') ? adUrl($ad) : ('/oglas.php?id=' . (int)($ad['id'] ?? 0));
    $price = function_exists('formatAdPrice') ? formatAdPrice($ad) : '';
    if (function_exists('adCardPriceMainLabel')) {
        $price = adCardPriceMainLabel($ad);
    }

    $sellerId = (int)($ad['created_by'] ?? 0);
    $seller = $sellerId > 0 ? findUserById($sellerId) : null;
    $sellerName = trim((string)($ad['shop_name'] ?? ''));
    if ($sellerName === '' && is_array($seller)) {
        $sellerName = trim((string)($seller['shop_name'] ?? $seller['full_name'] ?? $seller['username'] ?? ''));
    }
    $sellerSlug = is_array($seller) ? trim((string)($seller['shop_slug'] ?? $seller['username'] ?? '')) : '';
    $sellerVerified = is_array($seller) && (
        !empty($seller['is_verified'])
        || !empty($seller['verified_seller'])
        || (function_exists('isVerifiedBusiness') && isVerifiedBusiness($seller))
    );
    $imagesArr = is_array($ad['images'] ?? null) ? array_values(array_filter($ad['images'], static fn($v) => trim((string)$v) !== '')) : [];
    $bhRaw = $ad['battery_health'] ?? null;
    $batteryHealth = ($bhRaw !== null && $bhRaw !== '' && is_numeric($bhRaw)) ? (int)$bhRaw : null;
    $deal = isset($ad['_deal']) && is_array($ad['_deal'])
        ? $ad['_deal']
        : (function_exists('adPriceDealInfo') ? adPriceDealInfo($ad) : null);
    $adId = (int)($ad['id'] ?? 0);

    return [
        'id' => $adId,
        'title' => (string)(function_exists('adDisplayTitle') ? adDisplayTitle($ad) : ($ad['title'] ?? '')),
        'price' => (string)$price,
        'price_note' => function_exists('formatAdPriceRsd') ? (string)formatAdPriceRsd($ad) : '',
        'price_open' => function_exists('isAdPriceOpen') ? isAdPriceOpen($ad) : false,
        'location' => trim((string)($ad['location'] ?? '')),
        'brand' => trim((string)($ad['brand'] ?? '')),
        'model' => trim((string)($ad['model'] ?? '')),
        'storage' => trim((string)($ad['storage'] ?? '')),
        'condition_state' => trim((string)($ad['condition_state'] ?? '')),
        'battery_health' => $batteryHealth,
        'photo_count' => count($imagesArr),
        'image' => ($img !== null && $img !== '') ? absoluteUrl((string)$img) : null,
        'story_image_url' => $adId > 0 ? absoluteUrl('/oglas_story.php?id=' . $adId) : '',
        'deal_tier' => is_array($deal) ? (string)$deal['tier'] : '',
        'deal_label' => is_array($deal) ? (string)$deal['short_label'] : '',
        'deal_pct' => is_array($deal) ? (int)$deal['pct'] : 0,
        'deal_market_eur' => is_array($deal) ? (int)$deal['market_eur'] : 0,
        'path' => $path,
        'url' => absoluteUrl($path),
        'type' => function_exists('getAdType') ? getAdType($ad) : (string)($ad['ad_type'] ?? 'telefon'),
        'listing_type' => function_exists('getAdListingType') ? getAdListingType($ad) : 'sell',
        'is_top' => function_exists('isAdTopActive') ? isAdTopActive($ad) : !empty($ad['is_promoted']),
        'is_sold' => !empty($ad['is_sold']),
        'is_active' => (int)($ad['is_active'] ?? 0) === 1,
        'status' => !empty($ad['is_sold'])
            ? 'sold'
            : ((int)($ad['is_active'] ?? 0) === 1 ? 'active' : 'inactive'),
        'status_label' => !empty($ad['is_sold'])
            ? 'Prodato'
            : ((int)($ad['is_active'] ?? 0) === 1 ? 'Aktivan' : 'Neaktivan'),
        'views' => (int)($ad['views'] ?? 0),
        'created_at' => (string)($ad['created_at'] ?? ''),
        'relative' => function_exists('formatRelativeTime') ? formatRelativeTime((string)($ad['created_at'] ?? '')) : '',
        'favorite' => function_exists('isFavorite') ? isFavorite((int)($ad['id'] ?? 0)) : false,
        'seller_id' => $sellerId,
        'seller_name' => $sellerName,
        'seller_shop_slug' => $sellerSlug,
        'seller_verified' => $sellerVerified,
    ];
}

function mobileCsrfFromRequest(): string
{
    $token = (string)($_POST['_csrf'] ?? $_POST['csrf'] ?? '');
    if ($token === '') {
        $token = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    }
    return $token;
}

function mobileFormatAdDetail(array $ad): array
{
    $card = mobileFormatAdCard($ad);
    $images = [];
    if (is_array($ad['images'] ?? null)) {
        foreach ($ad['images'] as $img) {
            $img = (string)$img;
            if ($img === '') {
                continue;
            }
            $images[] = absoluteUrl($img);
        }
    }

    $seller = null;
    $partnerId = 0;
    if (!empty($ad['created_by'])) {
        $user = findUserById((int)$ad['created_by']);
        if (is_array($user)) {
            $partnerId = (int)($user['id'] ?? 0);
            $ratingSummary = function_exists('getSellerRatingSummary') ? getSellerRatingSummary($partnerId) : ['avg' => 0, 'count' => 0];
            $logoRaw = trim((string)($user['shop_logo'] ?? ''));
            $sellerLogoUrl = $logoRaw !== '' ? (str_starts_with($logoRaw, 'http') ? $logoRaw : absoluteUrl($logoRaw)) : null;
            $sellerPhoneRaw = trim((string)($user['phone'] ?? ''));
            $sellerPhoneDisplay = ($sellerPhoneRaw !== '' && function_exists('formatPhoneRsDisplay')) ? formatPhoneRsDisplay($sellerPhoneRaw) : $sellerPhoneRaw;
            $seller = [
                'id' => $partnerId,
                'name' => trim((string)($user['shop_name'] ?? $user['full_name'] ?? $user['username'] ?? 'Prodavac')),
                'username' => (string)($user['username'] ?? ''),
                'shop_slug' => trim((string)($user['shop_slug'] ?? $user['username'] ?? '')),
                'logo_url' => $sellerLogoUrl,
                'location' => trim((string)($user['location'] ?? '')),
                'bio' => trim((string)($user['shop_bio'] ?? '')),
                'phone_display' => $sellerPhoneDisplay,
                'verified_phone' => function_exists('isPhoneVerified') ? isPhoneVerified($user) : false,
                'verified_seller' => !empty($user['is_verified'])
                    || !empty($user['verified_seller'])
                    || (function_exists('isVerifiedBusiness') && isVerifiedBusiness($user)),
                'rating_avg' => (float)($ratingSummary['avg'] ?? 0),
                'rating_count' => (int)($ratingSummary['count'] ?? 0),
            ];
        }
    }

    $facts = [];
    if (!empty($ad['brand'])) {
        $facts[] = ['label' => 'Brend', 'value' => (string)$ad['brand']];
    }
    if (!empty($ad['model'])) {
        $facts[] = ['label' => 'Model', 'value' => (string)$ad['model']];
    }
    if (!empty($ad['storage'])) {
        $facts[] = ['label' => 'Memorija', 'value' => (string)$ad['storage']];
    }
    if (!empty($ad['ram'])) {
        $facts[] = ['label' => 'RAM', 'value' => (string)$ad['ram']];
    }
    if (isset($ad['battery_health']) && $ad['battery_health'] !== '' && $ad['battery_health'] !== null) {
        $facts[] = ['label' => 'Baterija (BH)', 'value' => ((int)$ad['battery_health']) . '%'];
    }
    if (!empty($ad['condition_state'])) {
        $facts[] = ['label' => 'Stanje', 'value' => (string)$ad['condition_state']];
    }
    if (!empty($ad['color'])) {
        $facts[] = ['label' => 'Boja', 'value' => (string)$ad['color']];
    }
    if (!empty($ad['warranty_months']) && (int)$ad['warranty_months'] > 0) {
        $facts[] = ['label' => 'Garancija', 'value' => ((int)$ad['warranty_months']) . ' mes.'];
    }
    if (!empty($ad['location'])) {
        $facts[] = ['label' => 'Grad', 'value' => (string)$ad['location']];
    }

    $contactPhoneRaw = trim((string)($ad['contact_phone'] ?? ''));
    if ($contactPhoneRaw === '' && isset($user) && is_array($user)) {
        $contactPhoneRaw = trim((string)($user['phone'] ?? ''));
    }
    $contactPhone = ($contactPhoneRaw !== '' && function_exists('formatPhoneRsDisplay'))
        ? formatPhoneRsDisplay($contactPhoneRaw)
        : $contactPhoneRaw;
    $callUrl = ($contactPhoneRaw !== '' && (!function_exists('adAllowsContactChannel') || adAllowsContactChannel($ad, 'phone')))
        ? (function_exists('adTelHref') ? adTelHref($contactPhoneRaw) : ('tel:' . preg_replace('/\s+/', '', $contactPhoneRaw)))
        : null;
    if ($callUrl === '') {
        $callUrl = null;
    }
    $viberUrl = ($contactPhoneRaw !== '' && function_exists('viberChatLink') && (!function_exists('adAllowsContactChannel') || adAllowsContactChannel($ad, 'viber')))
        ? (viberChatLink($contactPhoneRaw) ?: null)
        : null;
    $waMsg = 'Zdravo, zainteresovan/a sam za oglas: ' . $card['title'] . ' (' . $card['url'] . ')';
    $whatsappUrl = ($contactPhoneRaw !== '' && function_exists('whatsappLink') && (!function_exists('adAllowsContactChannel') || adAllowsContactChannel($ad, 'whatsapp')))
        ? (whatsappLink($contactPhoneRaw, $waMsg) ?: null)
        : null;

    $similar = [];
    if (function_exists('getSimilarAds')) {
        foreach (getSimilarAds($ad, 6) as $sim) {
            $similar[] = mobileFormatAdCard($sim);
        }
    }

    return array_merge($card, [
        'description' => (string)($ad['description'] ?? ''),
        'images' => $images !== [] ? $images : array_values(array_filter([$card['image']])),
        'facts' => $facts,
        'chips' => array_values(array_filter([
            $card['type'] === 'telefon' ? 'Telefon' : ($card['type'] === 'delovi' ? 'Delovi' : ($card['type'] === 'servis' ? 'Servis' : '')),
            (string)($ad['brand'] ?? ''),
            (string)($ad['storage'] ?? ''),
        ])),
        'seller' => $seller,
        'partner_id' => $partnerId,
        'contact_phone' => $contactPhone !== '' ? $contactPhone : null,
        'call_url' => $callUrl,
        'viber_url' => $viberUrl,
        'whatsapp_url' => $whatsappUrl,
        'similar' => $similar,
        'message_path' => $partnerId > 0
            ? ('/poruke.php?ad=' . (int)$ad['id'] . '&with=' . $partnerId)
            : '/poruke.php',
    ]);
}

function mobileBuildAdFiltersFromRequest(): array
{
    $type = trim((string)($_GET['type'] ?? ''));
    if (!in_array($type, ['telefon', 'delovi', 'servis', ''], true)) {
        $type = '';
    }
    $equipmentGroup = trim((string)($_GET['equipment_group'] ?? ''));
    if ($type === '' && trim((string)($_GET['category'] ?? '')) === 'oprema') {
        $type = 'delovi';
        $equipmentGroup = 'oprema';
    }

    $sort = trim((string)($_GET['sort'] ?? 'newest'));
    if (!in_array($sort, ['newest', 'price_asc', 'price_desc', 'relevance'], true)) {
        $sort = 'newest';
    }

    $filters = [
        'q' => trim((string)($_GET['q'] ?? '')),
        'brand' => trim((string)($_GET['brand'] ?? '')),
        'model' => trim((string)($_GET['model'] ?? '')),
        'location' => trim((string)($_GET['location'] ?? '')),
        'condition' => trim((string)($_GET['condition'] ?? '')),
        'listing_type' => trim((string)($_GET['listing_type'] ?? '')),
        'device_type' => trim((string)($_GET['device_type'] ?? '')),
        'equipment_group' => $equipmentGroup,
        'equipment_type' => trim((string)($_GET['equipment_type'] ?? '')),
        'min_battery' => trim((string)($_GET['min_battery'] ?? '')),
        'min_price' => trim((string)($_GET['min_price'] ?? '')),
        'max_price' => trim((string)($_GET['max_price'] ?? '')),
        'sort' => $sort,
        'types' => $type !== '' ? [$type] : [],
    ];

    return array_filter(
        $filters,
        static fn($v) => !(is_string($v) && $v === '') && !(is_array($v) && $v === [])
    );
}
