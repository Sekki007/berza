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
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = min(48, max(1, (int)($_GET['per_page'] ?? 24)));

$counts = function_exists('shopAdTypeCounts')
    ? shopAdTypeCounts($allSellerAds)
    : ['all' => count($allSellerAds), 'telefon' => 0, 'delovi' => 0, 'servis' => 0];

$filtered = function_exists('filterShopAds')
    ? filterShopAds($allSellerAds, ['type' => $type, 'q' => $q])
    : $allSellerAds;

$paged = paginateAds($filtered, $page, $perPage);
$items = [];
foreach ($paged['items'] as $ad) {
    $items[] = mobileFormatAdCard($ad);
}

$ratingSummary = function_exists('getSellerRatingSummary') ? getSellerRatingSummary($uid) : ['avg' => 0, 'count' => 0];
$phone = trim((string)($seller['phone'] ?? ''));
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

$totalPages = (int)($paged['pages'] ?? 1);
$currentPage = (int)($paged['page'] ?? $page);

mobileApiJson([
    'ok' => true,
    'seller' => [
        'id' => $uid,
        'name' => trim((string)($seller['shop_name'] ?? $seller['full_name'] ?? $seller['username'] ?? 'Prodavac')),
        'username' => (string)($seller['username'] ?? ''),
        'shop_slug' => trim((string)($seller['shop_slug'] ?? $seller['username'] ?? '')),
        'location' => trim((string)($seller['location'] ?? '')),
        'bio' => trim((string)($seller['shop_bio'] ?? '')),
        'verified_phone' => function_exists('isPhoneVerified') ? isPhoneVerified($seller) : false,
        'verified_seller' => !empty($seller['is_verified'])
            || !empty($seller['verified_seller'])
            || (function_exists('isVerifiedBusiness') && isVerifiedBusiness($seller)),
        'rating_avg' => (float)($ratingSummary['avg'] ?? 0),
        'rating_count' => (int)($ratingSummary['count'] ?? 0),
        'call_url' => $callUrl,
        'viber_url' => $viberUrl !== '' ? $viberUrl : null,
        'whatsapp_url' => $whatsappUrl !== '' ? $whatsappUrl : null,
    ],
    'counts' => $counts,
    'items' => $items,
    'page' => $currentPage,
    'total' => (int)($paged['total'] ?? count($filtered)),
    'total_pages' => $totalPages,
    'has_more' => $currentPage < $totalPages,
    'csrf' => csrfToken(),
]);
