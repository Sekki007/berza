<?php

declare(strict_types=1);

if (!defined('KT_SKIP_BACKGROUND')) {
    define('KT_SKIP_BACKGROUND', true);
}

require_once dirname(__DIR__, 2) . '/config/bootstrap.php';
require_once dirname(__DIR__, 2) . '/config/api_mobile.php';

mobileApiCors();

$slug = trim((string)($_GET['u'] ?? $_GET['slug'] ?? ''));
$sellerId = (int)($_GET['seller_id'] ?? $_GET['id'] ?? 0);

$seller = null;
if ($sellerId > 0) {
    $seller = findUserById($sellerId);
} elseif ($slug !== '') {
    if (function_exists('findUserByShopSlug')) {
        $seller = findUserByShopSlug($slug);
    }
    if (!$seller) {
        $seller = findUserByUsername($slug);
    }
}

if (!is_array($seller) || empty($seller['id'])) {
    mobileApiJson(['ok' => false, 'error' => 'not_found'], 404);
}

$uid = (int)$seller['id'];
$allSellerAds = array_values(array_filter(
    getAdsByUserId($uid),
    static fn(array $a): bool => (int)($a['is_active'] ?? 0) === 1 && empty($a['is_sold'])
));
usort($allSellerAds, static fn(array $a, array $b): int => strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? '')));

$type = trim((string)($_GET['type'] ?? ''));
$q = trim((string)($_GET['q'] ?? ''));
$brand = trim((string)($_GET['brand'] ?? ''));
$cat = trim((string)($_GET['cat'] ?? ''));
$sort = trim((string)($_GET['sort'] ?? 'newest'));
if (!in_array($sort, ['newest', 'price_asc', 'price_desc'], true)) {
    $sort = 'newest';
}
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = min(48, max(1, (int)($_GET['per_page'] ?? 24)));

$counts = function_exists('shopAdTypeCounts')
    ? shopAdTypeCounts($allSellerAds)
    : ['all' => count($allSellerAds), 'telefon' => 0, 'delovi' => 0, 'servis' => 0];

// Prilagođene kategorije izloga sa brojem aktivnih oglasa
$shopCatsRaw = function_exists('getShopCategories') ? getShopCategories($seller) : [];
$catCounts = function_exists('shopCategoryCounts') ? shopCategoryCounts($allSellerAds, $shopCatsRaw) : [];
$shopCategoriesOut = [];
foreach ($shopCatsRaw as $sc) {
    $scId = (string)($sc['id'] ?? '');
    $scSlug = (string)($sc['slug'] ?? $scId);
    $scName = trim((string)($sc['name'] ?? ''));
    if ($scName === '') {
        continue;
    }
    $cnt = (int)($catCounts[$scId] ?? $catCounts[$scSlug] ?? 0);
    if ($cnt > 0) {
        $shopCategoriesOut[] = [
            'id' => $scId,
            'slug' => $scSlug,
            'name' => $scName,
            'count' => $cnt,
        ];
    }
}

// Dostupni brendovi u ponudi ovog prodavca
$brandsOut = function_exists('shopCatalogBrandOptions') ? array_values(shopCatalogBrandOptions($allSellerAds)) : [];

$filtered = function_exists('filterShopAds')
    ? filterShopAds($allSellerAds, [
        'type' => $type,
        'q' => $q,
        'brand' => $brand,
        'shop_category' => $cat,
        'sort' => $sort,
        'hide_sold' => true,
    ])
    : $allSellerAds;

$paged = paginateAds($filtered, $page, $perPage);
$items = [];
foreach ($paged['items'] as $ad) {
    $items[] = mobileFormatAdCard($ad);
}

$ratingSummary = function_exists('getSellerRatingSummary') ? getSellerRatingSummary($uid) : ['avg' => 0, 'count' => 0];
$phone = function_exists('shopSellerCallPhone')
    ? trim((string)shopSellerCallPhone($seller, $allSellerAds))
    : trim((string)($seller['phone'] ?? ''));
$phoneDisplay = ($phone !== '' && function_exists('formatPhoneRsDisplay')) ? formatPhoneRsDisplay($phone) : $phone;
$callUrl = ($phone !== '' && function_exists('adTelHref')) ? (adTelHref($phone) ?: null) : null;
$extraLinks = function_exists('shopSellerExtraContactLinks') ? shopSellerExtraContactLinks($seller) : [];
$viberUrl = null;
$whatsappUrl = null;
foreach ($extraLinks as $lnk) {
    if (($lnk['key'] ?? '') === 'viber') {
        $viberUrl = (string)($lnk['href'] ?? '');
    } elseif (($lnk['key'] ?? '') === 'whatsapp') {
        $whatsappUrl = (string)($lnk['href'] ?? '');
    }
}

$shopName = function_exists('getSellerShopName')
    ? getSellerShopName($seller, $allSellerAds)
    : trim((string)($seller['shop_name'] ?? $seller['full_name'] ?? $seller['username'] ?? 'Prodavac'));
$shopSlug = function_exists('userShopSlug')
    ? userShopSlug($seller)
    : trim((string)($seller['shop_slug'] ?? $seller['username'] ?? ''));
$shopUrl = function_exists('shopUrlForUser')
    ? absoluteUrl(shopUrlForUser($seller))
    : absoluteUrl('/izlog/' . rawurlencode($shopSlug));

$logoRaw = trim((string)($seller['shop_logo'] ?? ''));
$logoUrl = $logoRaw !== '' ? (str_starts_with($logoRaw, 'http') ? $logoRaw : absoluteUrl($logoRaw)) : null;
$coverRaw = trim((string)($seller['shop_page_cover'] ?? ''));
$coverUrl = $coverRaw !== '' ? (str_starts_with($coverRaw, 'http') ? $coverRaw : absoluteUrl($coverRaw)) : null;

$isBusiness = function_exists('isVerifiedBusiness') && isVerifiedBusiness($seller);

$totalPages = (int)($paged['pages'] ?? 1);
$currentPage = (int)($paged['page'] ?? $page);

mobileApiJson([
    'ok' => true,
    'seller' => [
        'id' => $uid,
        'name' => $shopName,
        'username' => (string)($seller['username'] ?? ''),
        'shop_slug' => $shopSlug,
        'shop_url' => $shopUrl,
        'logo_url' => $logoUrl,
        'cover_url' => $coverUrl,
        'location' => trim((string)($seller['location'] ?? '')),
        'bio' => trim((string)($seller['shop_bio'] ?? '')),
        'phone_display' => $phoneDisplay,
        'verified_phone' => function_exists('isPhoneVerified') ? isPhoneVerified($seller) : false,
        'verified_seller' => !empty($seller['is_verified'])
            || !empty($seller['verified_seller'])
            || $isBusiness,
        'is_business' => $isBusiness,
        'rating_avg' => (float)($ratingSummary['avg'] ?? 0),
        'rating_count' => (int)($ratingSummary['count'] ?? 0),
        'call_url' => $callUrl,
        'viber_url' => $viberUrl !== '' ? $viberUrl : null,
        'whatsapp_url' => $whatsappUrl !== '' ? $whatsappUrl : null,
    ],
    'counts' => $counts,
    'brands' => $brandsOut,
    'shop_categories' => $shopCategoriesOut,
    'items' => $items,
    'page' => $currentPage,
    'total' => (int)($paged['total'] ?? count($filtered)),
    'total_pages' => $totalPages,
    'has_more' => $currentPage < $totalPages,
    'csrf' => csrfToken(),
]);
